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
     *   open_sessions:int
     * }
     */
    function caf_daily_summary(mysqli $conn, int $counsellorId, ?string $dateIst = null): array
    {
        $out = [
            'active_seconds' => 0, 'idle_seconds' => 0, 'offline_seconds' => 0,
            'session_seconds' => 0, 'session_count' => 0,
            'first_login_utc' => null, 'last_logout_utc' => null, 'open_sessions' => 0,
        ];
        if (!caf_tables_ready($conn) || $counsellorId < 1) {
            return $out;
        }
        $dateIst = $dateIst ?? caf_today_ist();
        [$winStart, $winEnd] = caf_day_window_utc($dateIst);
        $now = caf_now_utc();

        // Active/idle/offline via clamped interval overlap (handles midnight + open periods).
        $rows = lead_crm_prepared_all(
            $conn,
            'SELECT state,
                SUM(GREATEST(0, TIMESTAMPDIFF(SECOND,
                    GREATEST(started_at, ?),
                    LEAST(COALESCE(ended_at, ?), ?)))) AS secs
             FROM counsellor_activity_periods
             WHERE counsellor_id = ?
               AND started_at < ?
               AND COALESCE(ended_at, ?) > ?
             GROUP BY state',
            'sssisss',
            [$winStart, $now, $winEnd, $counsellorId, $winEnd, $now, $winStart]
        );
        foreach ($rows as $r) {
            $secs = (int) ($r['secs'] ?? 0);
            if ($r['state'] === 'active') $out['active_seconds'] = $secs;
            elseif ($r['state'] === 'idle') $out['idle_seconds'] = $secs;
            elseif ($r['state'] === 'offline') $out['offline_seconds'] = $secs;
        }
        // Working time = active + idle. Offline gaps are tracked separately and
        // are NOT counted as session/working time.
        $out['session_seconds'] = $out['active_seconds'] + $out['idle_seconds'];

        // Sessions overlapping the window.
        $sess = lead_crm_fetch_one_prepared(
            $conn,
            'SELECT COUNT(*) AS cnt,
                    MIN(login_at) AS first_login,
                    MAX(COALESCE(logout_at, ended_at)) AS last_logout,
                    SUM(CASE WHEN ended_at IS NULL THEN 1 ELSE 0 END) AS open_cnt
             FROM counsellor_work_sessions
             WHERE counsellor_id = ?
               AND login_at < ?
               AND COALESCE(ended_at, ?) > ?',
            'isss',
            [$counsellorId, $winEnd, $now, $winStart]
        );
        if ($sess) {
            $out['session_count'] = (int) ($sess['cnt'] ?? 0);
            $out['first_login_utc'] = $sess['first_login'] ?? null;
            $out['last_logout_utc'] = $sess['last_logout'] ?? null;
            $out['open_sessions'] = (int) ($sess['open_cnt'] ?? 0);
        }
        return $out;
    }
}

if (!function_exists('caf_merge_intervals')) {
    /**
     * Union of [start,end] second-intervals -> total distinct seconds.
     * @param list<array{0:int,1:int}> $intervals
     */
    function caf_merge_intervals(array $intervals): int
    {
        if (empty($intervals)) {
            return 0;
        }
        usort($intervals, static fn($a, $b) => $a[0] <=> $b[0]);
        $total = 0;
        $curStart = $intervals[0][0];
        $curEnd = $intervals[0][1];
        foreach ($intervals as $iv) {
            if ($iv[0] > $curEnd) {
                $total += max(0, $curEnd - $curStart);
                $curStart = $iv[0];
                $curEnd = $iv[1];
            } elseif ($iv[1] > $curEnd) {
                $curEnd = $iv[1];
            }
        }
        $total += max(0, $curEnd - $curStart);
        return $total;
    }
}

if (!function_exists('caf_daily_distinct')) {
    /**
     * DISTINCT (interval-union) daily totals across ALL of a counsellor's
     * sessions/devices, so simultaneous laptop+phone active time is counted
     * once. Also returns the naive per-session SUM and the overlap so admin
     * reports can show both and warn about concurrency.
     *
     * @return array{
     *   distinct_active:int, distinct_idle:int, distinct_session:int,
     *   sum_active:int, sum_idle:int, overlap_active:int, has_overlap:bool
     * }
     */
    function caf_daily_distinct(mysqli $conn, int $counsellorId, ?string $dateIst = null): array
    {
        $out = ['distinct_active' => 0, 'distinct_idle' => 0, 'distinct_session' => 0,
                'sum_active' => 0, 'sum_idle' => 0, 'overlap_active' => 0, 'has_overlap' => false];
        if (!caf_tables_ready($conn) || $counsellorId < 1) {
            return $out;
        }
        $dateIst = $dateIst ?? caf_today_ist();
        [$winStart, $winEnd] = caf_day_window_utc($dateIst);
        $now = caf_now_utc();

        $rows = lead_crm_prepared_all(
            $conn,
            'SELECT state, started_at, COALESCE(ended_at, ?) AS ended_at
             FROM counsellor_activity_periods
             WHERE counsellor_id = ? AND started_at < ? AND COALESCE(ended_at, ?) > ?',
            'sisss',
            [$now, $counsellorId, $winEnd, $now, $winStart]
        );

        $ws = strtotime($winStart . ' UTC');
        $we = strtotime($winEnd . ' UTC');
        $activeIv = [];
        $idleIv = [];
        $allIv = [];
        foreach ($rows as $r) {
            $st = max($ws, (int) strtotime((string) $r['started_at'] . ' UTC'));
            $en = min($we, (int) strtotime((string) $r['ended_at'] . ' UTC'));
            if ($en <= $st) {
                continue;
            }
            $dur = $en - $st;
            if ($r['state'] === 'active') {
                $activeIv[] = [$st, $en];
                $allIv[] = [$st, $en];
                $out['sum_active'] += $dur;
            } elseif ($r['state'] === 'idle') {
                $idleIv[] = [$st, $en];
                $allIv[] = [$st, $en];
                $out['sum_idle'] += $dur;
            }
        }
        $out['distinct_active'] = caf_merge_intervals($activeIv);
        $out['distinct_session'] = caf_merge_intervals($allIv);
        // distinct idle = time present-but-not-active anywhere = union(all) - union(active)
        $out['distinct_idle'] = max(0, $out['distinct_session'] - $out['distinct_active']);
        $out['overlap_active'] = max(0, $out['sum_active'] - $out['distinct_active']);
        $out['has_overlap'] = $out['overlap_active'] > 0;
        return $out;
    }
}

// ---------------------------------------------------------------------------
// PHASE 4: non-redirecting auth for the JSON heartbeat endpoint
// ---------------------------------------------------------------------------
// ---------------------------------------------------------------------------
// PHASE 8: admin reporting helpers
// ---------------------------------------------------------------------------
if (!function_exists('caf_current_status')) {
    /**
     * Derive a counsellor's current work status from their latest session.
     * @return array{state:string, session:?array, stale:bool}
     *   state ∈ active|idle|offline|logged_out
     */
    function caf_current_status(mysqli $conn, int $counsellorId): array
    {
        $out = ['state' => 'logged_out', 'session' => null, 'stale' => false];
        if (!caf_tables_ready($conn) || $counsellorId < 1) {
            return $out;
        }
        $s = lead_crm_fetch_one_prepared(
            $conn,
            'SELECT * FROM counsellor_work_sessions WHERE counsellor_id = ? AND ended_at IS NULL ORDER BY last_heartbeat_at DESC, id DESC LIMIT 1',
            'i',
            [$counsellorId]
        );
        if (!$s) {
            return $out;
        }
        $out['session'] = $s;
        $lastHb = (string) ($s['last_heartbeat_at'] ?? $s['login_at']);
        $age = caf_utc_seconds($lastHb, caf_now_utc());
        if ($age > caf_offline_after()) {
            $out['state'] = 'offline';
            $out['stale'] = true;
        } else {
            $out['state'] = (string) $s['current_state'];
        }
        return $out;
    }
}

if (!function_exists('caf_open_session_count')) {
    function caf_open_session_count(mysqli $conn, int $counsellorId): int
    {
        if (!caf_tables_ready($conn) || $counsellorId < 1) {
            return 0;
        }
        $r = lead_crm_fetch_one_prepared($conn, 'SELECT COUNT(*) AS c FROM counsellor_work_sessions WHERE counsellor_id = ? AND ended_at IS NULL', 'i', [$counsellorId]);
        return (int) ($r['c'] ?? 0);
    }
}

if (!function_exists('caf_last_session')) {
    /**
     * Most recent work session for a counsellor, ANY date (read-only).
     * Used only for "Last known activity" display — never mixed into today's totals.
     */
    function caf_last_session(mysqli $conn, int $counsellorId): ?array
    {
        if (!caf_tables_ready($conn) || $counsellorId < 1) {
            return null;
        }
        return lead_crm_fetch_one_prepared(
            $conn,
            'SELECT * FROM counsellor_work_sessions WHERE counsellor_id = ? ORDER BY login_at DESC, id DESC LIMIT 1',
            'i',
            [$counsellorId]
        );
    }
}

if (!function_exists('caf_last_known_utc')) {
    /** Best-known "last activity" UTC timestamp from a session row (or null). */
    function caf_last_known_utc(?array $session): ?string
    {
        if (!$session) {
            return null;
        }
        foreach (['last_active_at', 'last_heartbeat_at', 'logout_at', 'ended_at', 'login_at'] as $k) {
            if (!empty($session[$k])) {
                return (string) $session[$k];
            }
        }
        return null;
    }
}

if (!function_exists('caf_list_sessions')) {
    /**
     * Sessions overlapping an IST date range (inclusive), newest first, paginated.
     * @return array{rows:list<array>, total:int}
     */
    function caf_list_sessions(mysqli $conn, int $counsellorId, string $fromIst, string $toIst, int $limit = 25, int $offset = 0): array
    {
        if (!caf_tables_ready($conn) || $counsellorId < 1) {
            return ['rows' => [], 'total' => 0];
        }
        [$winStart] = caf_day_window_utc($fromIst);
        [, $winEnd] = caf_day_window_utc($toIst);
        $now = caf_now_utc();

        $countRow = lead_crm_fetch_one_prepared(
            $conn,
            'SELECT COUNT(*) AS c FROM counsellor_work_sessions
             WHERE counsellor_id = ? AND login_at < ? AND COALESCE(ended_at, ?) > ?',
            'isss',
            [$counsellorId, $winEnd, $now, $winStart]
        );
        $total = (int) ($countRow['c'] ?? 0);

        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);
        $rows = lead_crm_prepared_all(
            $conn,
            'SELECT * FROM counsellor_work_sessions
             WHERE counsellor_id = ? AND login_at < ? AND COALESCE(ended_at, ?) > ?
             ORDER BY login_at DESC, id DESC
             LIMIT ' . $limit . ' OFFSET ' . $offset,
            'isss',
            [$counsellorId, $winEnd, $now, $winStart]
        );
        return ['rows' => $rows, 'total' => $total];
    }
}

if (!function_exists('caf_session_periods')) {
    /** Activity intervals for one work session, chronological. */
    function caf_session_periods(mysqli $conn, int $workSessionId): array
    {
        if (!caf_tables_ready($conn) || $workSessionId < 1) {
            return [];
        }
        return lead_crm_prepared_all(
            $conn,
            'SELECT * FROM counsellor_activity_periods WHERE work_session_id = ? ORDER BY started_at ASC, id ASC LIMIT 1000',
            'i',
            [$workSessionId]
        );
    }
}

if (!function_exists('caf_status_badge_class')) {
    function caf_status_badge_class(string $state): string
    {
        switch ($state) {
            case 'active': return 'success';
            case 'idle': return 'warning';
            case 'offline': return 'secondary';
            case 'reconnecting': return 'danger';
            default: return 'light';
        }
    }
}

if (!function_exists('caf_status_label')) {
    function caf_status_label(string $state): string
    {
        switch ($state) {
            case 'active': return 'Active';
            case 'idle': return 'Idle';
            case 'offline': return 'Offline';
            case 'logged_out': return 'Logged out';
            case 'reconnecting': return 'Reconnecting';
            default: return ucfirst($state);
        }
    }
}

if (!function_exists('caf_authenticate_counsellor')) {
    /**
     * Like counsellor_require_login() but returns null instead of redirecting,
     * so JSON endpoints can respond with proper status codes.
     *
     * IMPORTANT: this does NOT refresh the auth inactivity timer. A background
     * heartbeat must not keep the login alive forever — only REAL interaction
     * extends it (the heartbeat endpoint calls caf_touch_auth() when the
     * counsellor genuinely interacted on a visible tab). This preserves the
     * counsellor authentication inactivity timeout.
     *
     * @param string $reason (out) 'ok' | 'no_session' | 'expired' | 'disabled'
     */
    function caf_authenticate_counsellor(mysqli $conn, ?string &$reason = null): ?array
    {
        counsellor_secure_session_start();
        $id = (int) ($_SESSION['counsellor_id'] ?? 0);
        $last = (int) ($_SESSION['counsellor_last_seen'] ?? 0);
        if ($id < 1) {
            $reason = 'no_session';
            return null;
        }
        if ($last > 0 && time() - $last > caf_auth_timeout()) {
            $reason = 'expired';
            return null;
        }
        $c = lead_crm_fetch_one_prepared($conn, "SELECT * FROM counsellors WHERE id = ? AND status = 'active' LIMIT 1", 'i', [$id]);
        if (!$c) {
            $reason = 'disabled';
            return null;
        }
        $reason = 'ok';
        return $c;
    }
}

if (!function_exists('caf_touch_auth')) {
    /** Extend the auth inactivity timer — ONLY on genuine counsellor interaction. */
    function caf_touch_auth(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['counsellor_last_seen'] = time();
        }
    }
}
