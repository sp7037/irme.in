<?php
/**
 * IRME Counsellor Activity / Work-Session tracking engine.
 *
 * Design principles:
 *  - The SERVER is authoritative for all durations. The browser only reports
 *    facts: tab visible/hidden, recent-interaction yes/no, page id, and a
 *    diagnostic client timestamp. Durations sent by the browser are ignored.
 *  - All tracking timestamps are stored in UTC (written via gmdate) and are
 *    converted to Asia/Kolkata only for display.
 *  - Everything is prepared-statement based and degrades gracefully if the
 *    tracking tables have not been migrated yet (returns null / no-ops).
 *
 * Depends on include/lead_counsellor_crm.php for session + helper functions.
 */

declare(strict_types=1);

require_once __DIR__ . '/lead_counsellor_crm.php';

// ---------------------------------------------------------------------------
// Configuration (override via constants in config, or CAF_* env vars, for tests)
// ---------------------------------------------------------------------------
if (!function_exists('caf_cfg')) {
    function caf_cfg(string $name, int $default): int
    {
        $const = 'CAF_' . $name;
        if (defined($const)) {
            return (int) constant($const);
        }
        $env = getenv($const);
        if ($env !== false && $env !== '' && is_numeric($env)) {
            return (int) $env;
        }
        return $default;
    }
}

// ---- Centralized thresholds (production defaults; override via CAF_* consts/env for tests) ----
//   Heartbeat interval ....... 60 s   CAF_HEARTBEAT_INTERVAL_SECONDS
//   Recent-interaction window  75 s   CAF_INTERACTION_WINDOW_SECONDS  (client "interacted recently")
//   Idle threshold ........... 300 s  CAF_IDLE_AFTER_SECONDS          (5 min, server)
//   Offline/stale threshold .. 600 s  CAF_OFFLINE_AFTER_SECONDS       (10 min, server)
//   Auth inactivity timeout .. 1800 s CAF_AUTH_TIMEOUT_SECONDS        (30 min, session)
//   Min heartbeat floor ...... 15 s   CAF_HEARTBEAT_MIN_SECONDS       (ignore accounting churn)
//   Stale grace .............. 0 s    CAF_STALE_GRACE_SECONDS         (close AT last heartbeat)
if (!function_exists('caf_idle_after'))    { function caf_idle_after(): int    { return max(30, caf_cfg('IDLE_AFTER_SECONDS', 300)); } }
if (!function_exists('caf_offline_after')) { function caf_offline_after(): int { return max(60, caf_cfg('OFFLINE_AFTER_SECONDS', 600)); } }
if (!function_exists('caf_heartbeat_min')) { function caf_heartbeat_min(): int { return max(5,  caf_cfg('HEARTBEAT_MIN_SECONDS', 15)); } }
if (!function_exists('caf_heartbeat_interval')) { function caf_heartbeat_interval(): int { return max(15, caf_cfg('HEARTBEAT_INTERVAL_SECONDS', 60)); } }
if (!function_exists('caf_interaction_window')) { function caf_interaction_window(): int { return max(30, caf_cfg('INTERACTION_WINDOW_SECONDS', 75)); } }
if (!function_exists('caf_auth_timeout')) { function caf_auth_timeout(): int { return max(300, caf_cfg('AUTH_TIMEOUT_SECONDS', 1800)); } }
if (!function_exists('caf_stale_grace')) { function caf_stale_grace(): int { return max(0, caf_cfg('STALE_GRACE_SECONDS', 0)); } }

// Salt for hashing the PHP session id (so raw ids are never stored).
if (!defined('CAF_SESSION_HASH_SALT')) {
    define('CAF_SESSION_HASH_SALT', 'irme_counsellor_activity_v1');
}

// ---------------------------------------------------------------------------
// Time helpers
// ---------------------------------------------------------------------------
if (!function_exists('caf_now_utc')) {
    function caf_now_utc(): string
    {
        return gmdate('Y-m-d H:i:s');
    }
}

if (!function_exists('caf_utc_seconds')) {
    /** Seconds between two 'Y-m-d H:i:s' UTC strings (b - a). */
    function caf_utc_seconds(?string $a, ?string $b): int
    {
        if ($a === null || $a === '' || $b === null || $b === '') {
            return 0;
        }
        $ta = strtotime($a . ' UTC');
        $tb = strtotime($b . ' UTC');
        if ($ta === false || $tb === false) {
            return 0;
        }
        return (int) ($tb - $ta);
    }
}

if (!function_exists('caf_utc_to_ist')) {
    function caf_utc_to_ist(?string $utc, string $format = 'Y-m-d h:i A'): string
    {
        if ($utc === null || $utc === '' || $utc === '0000-00-00 00:00:00') {
            return '';
        }
        try {
            $dt = new DateTime($utc, new DateTimeZone('UTC'));
            $dt->setTimezone(new DateTimeZone('Asia/Kolkata'));
            return $dt->format($format);
        } catch (Exception $e) {
            return '';
        }
    }
}

if (!function_exists('caf_day_window_utc')) {
    /**
     * Given an IST calendar date (Y-m-d), return [startUtc, endUtc] covering
     * that full IST day expressed in UTC. Used so "today" splits correctly at
     * IST midnight even though storage is UTC.
     *
     * @return array{0:string,1:string}
     */
    function caf_day_window_utc(string $dateIst): array
    {
        try {
            $ist = new DateTimeZone('Asia/Kolkata');
            $utc = new DateTimeZone('UTC');
            $start = new DateTime($dateIst . ' 00:00:00', $ist);
            $end = clone $start;
            $end->modify('+1 day');
            $start->setTimezone($utc);
            $end->setTimezone($utc);
            return [$start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')];
        } catch (Exception $e) {
            return [gmdate('Y-m-d 00:00:00'), gmdate('Y-m-d 23:59:59')];
        }
    }
}

if (!function_exists('caf_today_ist')) {
    function caf_today_ist(): string
    {
        try {
            $dt = new DateTime('now', new DateTimeZone('Asia/Kolkata'));
            return $dt->format('Y-m-d');
        } catch (Exception $e) {
            return date('Y-m-d');
        }
    }
}

if (!function_exists('caf_fmt_hms')) {
    function caf_fmt_hms(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        if ($h > 0) {
            return $h . 'h ' . $m . 'm';
        }
        if ($m > 0) {
            return $m . 'm ' . ($seconds % 60) . 's';
        }
        return $seconds . 's';
    }
}

// ---------------------------------------------------------------------------
// Small utilities
// ---------------------------------------------------------------------------
if (!function_exists('caf_tables_ready')) {
    function caf_tables_ready(mysqli $conn): bool
    {
        static $ready = null;
        if ($ready !== null) {
            return $ready;
        }
        $ready = lead_crm_table_exists($conn, 'counsellor_work_sessions')
            && lead_crm_table_exists($conn, 'counsellor_activity_periods');
        return $ready;
    }
}

if (!function_exists('caf_uuid')) {
    function caf_uuid(): string
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }
}

if (!function_exists('caf_session_lookup_hash')) {
    function caf_session_lookup_hash(string $phpSessionId): string
    {
        return hash('sha256', CAF_SESSION_HASH_SALT . '|' . $phpSessionId);
    }
}

if (!function_exists('caf_device_label')) {
    /** Coarse browser/OS label only. No versions, no fingerprinting. */
    function caf_device_label(string $ua): string
    {
        $ua = substr($ua, 0, 255);
        $browser = 'Browser';
        if (stripos($ua, 'Edg') !== false) $browser = 'Edge';
        elseif (stripos($ua, 'OPR') !== false || stripos($ua, 'Opera') !== false) $browser = 'Opera';
        elseif (stripos($ua, 'Chrome') !== false) $browser = 'Chrome';
        elseif (stripos($ua, 'Firefox') !== false) $browser = 'Firefox';
        elseif (stripos($ua, 'Safari') !== false) $browser = 'Safari';

        $os = 'Unknown OS';
        if (stripos($ua, 'Android') !== false) $os = 'Android';
        elseif (stripos($ua, 'iPhone') !== false || stripos($ua, 'iPad') !== false) $os = 'iOS';
        elseif (stripos($ua, 'Windows') !== false) $os = 'Windows';
        elseif (stripos($ua, 'Mac OS') !== false || stripos($ua, 'Macintosh') !== false) $os = 'macOS';
        elseif (stripos($ua, 'Linux') !== false) $os = 'Linux';

        $form = (stripos($ua, 'Mobile') !== false || stripos($ua, 'Android') !== false || stripos($ua, 'iPhone') !== false) ? 'Mobile' : 'Desktop';

        return $browser . ' · ' . $os . ' · ' . $form;
    }
}

if (!function_exists('caf_client_ip')) {
    function caf_client_ip(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    }
}

// ---------------------------------------------------------------------------
// Session lookups
// ---------------------------------------------------------------------------
if (!function_exists('caf_get_open_session_by_hash')) {
    function caf_get_open_session_by_hash(mysqli $conn, int $counsellorId, string $hash): ?array
    {
        return lead_crm_fetch_one_prepared(
            $conn,
            'SELECT * FROM counsellor_work_sessions WHERE counsellor_id = ? AND session_lookup_hash = ? AND ended_at IS NULL ORDER BY id DESC LIMIT 1',
            'is',
            [$counsellorId, $hash]
        );
    }
}

if (!function_exists('caf_get_session_by_id')) {
    function caf_get_session_by_id(mysqli $conn, int $id): ?array
    {
        return lead_crm_fetch_one_prepared($conn, 'SELECT * FROM counsellor_work_sessions WHERE id = ? LIMIT 1', 'i', [$id]);
    }
}

if (!function_exists('caf_get_open_period')) {
    function caf_get_open_period(mysqli $conn, int $workSessionId): ?array
    {
        return lead_crm_fetch_one_prepared(
            $conn,
            'SELECT * FROM counsellor_activity_periods WHERE work_session_id = ? AND ended_at IS NULL ORDER BY id DESC LIMIT 1',
            'i',
            [$workSessionId]
        );
    }
}

// ---------------------------------------------------------------------------
// Period management
// ---------------------------------------------------------------------------
if (!function_exists('caf_open_period')) {
    function caf_open_period(mysqli $conn, int $workSessionId, int $counsellorId, string $state, string $startUtc, string $reason, ?string $page): void
    {
        $stmt = mysqli_prepare($conn, 'INSERT INTO counsellor_activity_periods (work_session_id, counsellor_id, state, started_at, transition_reason, page_identifier, created_at) VALUES (?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())');
        if (!$stmt) {
            return;
        }
        $page = $page !== null ? substr($page, 0, 120) : null;
        mysqli_stmt_bind_param($stmt, 'iissss', $workSessionId, $counsellorId, $state, $startUtc, $reason, $page);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

if (!function_exists('caf_close_period')) {
    function caf_close_period(mysqli $conn, int $periodId, string $startUtc, string $endUtc): void
    {
        $dur = max(0, caf_utc_seconds($startUtc, $endUtc));
        $stmt = mysqli_prepare($conn, 'UPDATE counsellor_activity_periods SET ended_at = ?, duration_seconds = ? WHERE id = ? AND ended_at IS NULL LIMIT 1');
        if (!$stmt) {
            return;
        }
        mysqli_stmt_bind_param($stmt, 'sii', $endUtc, $dur, $periodId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

// ---------------------------------------------------------------------------
// PHASE 3: open a work session on login (dedup-safe)
// ---------------------------------------------------------------------------
if (!function_exists('caf_open_work_session')) {
    /**
     * Idempotent per PHP session: repeated calls (redirect/refresh after login)
     * return the SAME open session instead of creating duplicates.
     *
     * @return array|null the work session row, or null if unavailable.
     */
    function caf_open_work_session(mysqli $conn, int $counsellorId, string $phpSessionId, ?string $ip = null, ?string $ua = null): ?array
    {
        if ($counsellorId < 1 || $phpSessionId === '' || !caf_tables_ready($conn)) {
            return null;
        }
        $hash = caf_session_lookup_hash($phpSessionId);

        // Fast path: an open session already exists for this device/login.
        $existing = caf_get_open_session_by_hash($conn, $counsellorId, $hash);
        if ($existing) {
            return $existing; // prevent duplicate creation on redirect/refresh
        }

        $now = caf_now_utc();
        $uuid = caf_uuid();
        $ip = substr((string) ($ip ?? caf_client_ip()), 0, 45);
        $ua = substr((string) ($ua ?? ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 255);
        $device = caf_device_label($ua);

        // active_lookup_hash = hash while open. The UNIQUE KEY (counsellor_id,
        // active_lookup_hash) makes concurrent post-login hooks race-safe: only
        // one INSERT wins; the loser catches errno 1062 and re-reads the winner.
        $stmt = mysqli_prepare($conn, 'INSERT INTO counsellor_work_sessions
            (counsellor_id, work_session_uuid, session_lookup_hash, active_lookup_hash, login_at, last_heartbeat_at, last_active_at, current_state, ip_address, user_agent, device_label, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, \'active\', ?, ?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())');
        if (!$stmt) {
            return null;
        }
        mysqli_stmt_bind_param($stmt, 'isssssssss', $counsellorId, $uuid, $hash, $hash, $now, $now, $now, $ip, $ua, $device);
        $ok = mysqli_stmt_execute($stmt);
        $errno = mysqli_stmt_errno($stmt);
        $newId = (int) mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        if (!$ok) {
            if ($errno === 1062) {
                // A concurrent request already opened the session — return it.
                return caf_get_open_session_by_hash($conn, $counsellorId, $hash);
            }
            return null;
        }
        if ($newId < 1) {
            return null;
        }
        caf_open_period($conn, $newId, $counsellorId, 'active', $now, 'login', null);

        return caf_get_session_by_id($conn, $newId);
    }
}

// ---------------------------------------------------------------------------
// PHASE 4/9: apply a heartbeat and compute server-side transitions
// ---------------------------------------------------------------------------
if (!function_exists('caf_apply_heartbeat')) {
    /**
     * @param array $session open work session row
     * @param bool  $visible client reports the dashboard tab is visible
     * @param bool  $interacted client reports interaction within its local window
     * @param string|null $page coarse page identifier
     * @return array{state:string} the new server-known state
     */
    function caf_apply_heartbeat(mysqli $conn, array $session, bool $visible, bool $interacted, ?string $page): array
    {
        $now = caf_now_utc();
        $sid = (int) $session['id'];
        $cid = (int) $session['counsellor_id'];
        $priorState = (string) ($session['current_state'] ?? 'active');
        $lastHb = (string) ($session['last_heartbeat_at'] ?? $session['login_at']);
        $lastActive = (string) ($session['last_active_at'] ?? $session['login_at']);

        $delta = max(0, caf_utc_seconds($lastHb, $now));
        $idleAfter = caf_idle_after();
        $offlineAfter = caf_offline_after();

        // Determine new state from reported facts + server clock.
        if (!$visible) {
            $newState = 'idle'; // hidden tab is never "actively working"
        } elseif ($interacted) {
            $newState = 'active';
            $lastActive = $now;
        } else {
            $sinceActive = caf_utc_seconds($lastActive, $now);
            $newState = ($sinceActive >= $idleAfter) ? 'idle' : 'active';
        }

        $addActive = 0;
        $addIdle = 0;
        $bigGap = ($delta > $offlineAfter);

        $open = caf_get_open_period($conn, $sid);

        if ($bigGap) {
            // Session was effectively away between beats (sleep / lost connection).
            // Close the prior period at last-known time, record an offline gap, restart.
            $lastKnown = $lastHb;
            if ($open) {
                caf_close_period($conn, (int) $open['id'], (string) $open['started_at'], $lastKnown);
            }
            caf_open_period($conn, $sid, $cid, 'offline', $lastKnown, 'stale_gap', $page);
            $gapOpen = caf_get_open_period($conn, $sid);
            if ($gapOpen) {
                caf_close_period($conn, (int) $gapOpen['id'], $lastKnown, $now);
            }
            caf_open_period($conn, $sid, $cid, $newState, $now, 'heartbeat', $page);
            // No active/idle accrual for the dead gap.
        } else {
            // Attribute the elapsed delta to the PRIOR state bucket.
            if ($priorState === 'active') {
                $addActive = $delta;
            } elseif ($priorState === 'idle') {
                $addIdle = $delta;
            }
            if ($newState !== $priorState) {
                if ($open) {
                    caf_close_period($conn, (int) $open['id'], (string) $open['started_at'], $now);
                }
                caf_open_period($conn, $sid, $cid, $newState, $now, ($visible ? 'interaction' : 'visibility'), $page);
            } elseif (!$open) {
                // Safety: no open period (shouldn't happen) — start one.
                caf_open_period($conn, $sid, $cid, $newState, $now, 'heartbeat', $page);
            }
        }

        // total_session = active + idle only. Offline gaps are NOT working time.
        $addSession = $addActive + $addIdle;

        $stmt = mysqli_prepare($conn, 'UPDATE counsellor_work_sessions SET
            last_heartbeat_at = ?, last_active_at = ?, current_state = ?,
            total_active_seconds = total_active_seconds + ?,
            total_idle_seconds = total_idle_seconds + ?,
            total_session_seconds = total_session_seconds + ?,
            updated_at = UTC_TIMESTAMP()
            WHERE id = ? AND ended_at IS NULL LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'sssiiii', $now, $lastActive, $newState, $addActive, $addIdle, $addSession, $sid);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        return ['state' => $newState];
    }
}

// ---------------------------------------------------------------------------
// PHASE 3: close a work session (logout / stale / etc.)
// ---------------------------------------------------------------------------
if (!function_exists('caf_close_session')) {
    /**
     * @param string $reason one of the ended_reason enum values
     * @param string|null $endUtc explicit end time (UTC); defaults to now
     */
    function caf_close_session(mysqli $conn, array $session, string $reason, ?string $endUtc = null, ?string $detectedAtUtc = null): void
    {
        $sid = (int) $session['id'];
        if (!empty($session['ended_at'])) {
            return; // already closed — idempotent
        }
        $end = $endUtc ?? caf_now_utc();
        $priorState = (string) ($session['current_state'] ?? 'active');
        $lastHb = (string) ($session['last_heartbeat_at'] ?? $session['login_at']);

        // Attribute the final delta (capped) to the current state bucket. When a
        // stale sweep passes end = last_heartbeat_at, this delta is 0 (no dead
        // time credited between the last heartbeat and detection).
        $delta = min(max(0, caf_utc_seconds($lastHb, $end)), caf_offline_after());
        $addActive = ($priorState === 'active') ? $delta : 0;
        $addIdle = ($priorState === 'idle') ? $delta : 0;
        $addSession = $addActive + $addIdle; // offline excluded from working time

        $open = caf_get_open_period($conn, $sid);
        if ($open) {
            caf_close_period($conn, (int) $open['id'], (string) $open['started_at'], $end);
        }

        $logoutAt = ($reason === 'manual_logout') ? $end : null;
        $validReasons = ['manual_logout','timed_out','stale','browser_close','admin_revoked','replaced','expired'];
        if (!in_array($reason, $validReasons, true)) {
            $reason = 'expired';
        }

        // active_lookup_hash -> NULL frees the (counsellor, hash) unique slot so a
        // fresh login can open a new session; stale_detected_at records WHEN we
        // noticed (distinct from ended_at, which is the attributable end time).
        $stmt = mysqli_prepare($conn, 'UPDATE counsellor_work_sessions SET
            logout_at = ?, ended_at = ?, stale_detected_at = ?, ended_reason = ?, current_state = \'ended\',
            active_lookup_hash = NULL,
            total_active_seconds = total_active_seconds + ?,
            total_idle_seconds = total_idle_seconds + ?,
            total_session_seconds = total_session_seconds + ?,
            updated_at = UTC_TIMESTAMP()
            WHERE id = ? AND ended_at IS NULL LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ssssiiii', $logoutAt, $end, $detectedAtUtc, $reason, $addActive, $addIdle, $addSession, $sid);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}

if (!function_exists('caf_close_session_by_php_session')) {
    /** Used on manual logout: close the open work session for this PHP session. */
    function caf_close_session_by_php_session(mysqli $conn, int $counsellorId, string $phpSessionId, string $reason = 'manual_logout'): void
    {
        if (!caf_tables_ready($conn) || $counsellorId < 1 || $phpSessionId === '') {
            return;
        }
        $hash = caf_session_lookup_hash($phpSessionId);
        $session = caf_get_open_session_by_hash($conn, $counsellorId, $hash);
        if ($session) {
            caf_close_session($conn, $session, $reason);
        }
    }
}

// ---------------------------------------------------------------------------
// PHASE 6: stale-session reconciliation
// ---------------------------------------------------------------------------
if (!function_exists('caf_sweep_stale')) {
    /**
     * Close any open session whose last heartbeat is older than the offline
     * threshold. Ends the last interval at the last-known time (no dead-time
     * accrual). Safe to call from cron, admin report load, or heartbeat.
     *
     * @return int number of sessions reconciled
     */
    function caf_sweep_stale(mysqli $conn, ?int $counsellorId = null): int
    {
        if (!caf_tables_ready($conn)) {
            return 0;
        }
        $offlineAfter = caf_offline_after();
        $cutoff = gmdate('Y-m-d H:i:s', time() - $offlineAfter);

        $sql = 'SELECT * FROM counsellor_work_sessions
                WHERE ended_at IS NULL
                  AND COALESCE(last_heartbeat_at, login_at) < ?';
        $types = 's';
        $values = [$cutoff];
        if ($counsellorId !== null && $counsellorId > 0) {
            $sql .= ' AND counsellor_id = ?';
            $types .= 'i';
            $values[] = $counsellorId;
        }
        $sql .= ' LIMIT 500';

        $rows = lead_crm_prepared_all($conn, $sql, $types, $values);
        $now = caf_now_utc();
        $grace = caf_stale_grace();
        $n = 0;
        foreach ($rows as $s) {
            // End at the last time we knew the counsellor was present (+ optional
            // small grace, default 0). detected-at = now (when the sweep noticed).
            $lastKnown = (string) ($s['last_heartbeat_at'] ?? $s['login_at']);
            $end = $grace > 0 ? gmdate('Y-m-d H:i:s', strtotime($lastKnown . ' UTC') + $grace) : $lastKnown;
            caf_close_session($conn, $s, 'timed_out', $end, $now);
            $n++;
        }
        return $n;
    }
}

if (!function_exists('caf_close_all_open_sessions')) {
    /**
     * Close every OPEN work session for a counsellor immediately (used when an
     * account is disabled mid-session, or auth expired). Ends at last heartbeat
     * so no dead time is credited.
     * @return int number closed
     */
    function caf_close_all_open_sessions(mysqli $conn, int $counsellorId, string $reason): int
    {
        if (!caf_tables_ready($conn) || $counsellorId < 1) {
            return 0;
        }
        $rows = lead_crm_prepared_all($conn, 'SELECT * FROM counsellor_work_sessions WHERE counsellor_id = ? AND ended_at IS NULL LIMIT 100', 'i', [$counsellorId]);
        $now = caf_now_utc();
        $n = 0;
        foreach ($rows as $s) {
            $lastKnown = (string) ($s['last_heartbeat_at'] ?? $s['login_at']);
            caf_close_session($conn, $s, $reason, $lastKnown, $now);
            $n++;
        }
        return $n;
    }
}

// ---------------------------------------------------------------------------
// PHASE 9: daily aggregation (IST day, midnight-accurate via interval overlap)
// ---------------------------------------------------------------------------
if (!function_exists('caf_daily_summary')) {
    /**
     * @return array{
     *   active_seconds:int, idle_seconds:int, offline_seconds:int,
     *   session_seconds:int, session_count:int,
     *   first_login_utc:?string, last_logout_utc:?string,
   