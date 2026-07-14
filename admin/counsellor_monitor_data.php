<?php
/**
 * Admin live-monitor JSON feed (auto-refresh backend).
 * Admin-only, JSON-only, no-store. Reuses the Stage-2 activity backend read
 * functions — no new tables, no heartbeat, no secrets/hashes exposed.
 */

declare(strict_types=1);

require_once __DIR__ . '/include/config.php';               // admin config: session + $conn
require_once __DIR__ . '/../include/lead_counsellor_crm.php';
require_once __DIR__ . '/../include/counsellor_activity.php';

header('Content-Type: application/json; charset=UTF-8', true);
header('Cache-Control: no-store, no-cache, must-revalidate, private, max-age=0', true);
header('Pragma: no-cache', true);
header('Expires: 0', true);
header('X-Content-Type-Options: nosniff', true);

function cmd_send(int $code, array $payload): void
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

// Admin authentication (same gate as the admin CRM bootstrap).
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    cmd_send(401, ['ok' => false, 'error' => 'unauthenticated']);
}
if (!$conn) {
    cmd_send(503, ['ok' => false, 'error' => 'db_unavailable']);
}
if (!lead_crm_module_ready($conn) || !caf_tables_ready($conn)) {
    cmd_send(200, ['ok' => true, 'tracking' => false, 'rows' => []]);
}

try {
    caf_sweep_stale($conn, null); // reconcile stale sessions once

    $counsellors = lead_crm_prepared_all(
        $conn,
        "SELECT id, full_name FROM counsellors ORDER BY full_name ASC",
        '',
        []
    );

    $rows = [];
    foreach ($counsellors as $cc) {
        $cid = (int) $cc['id'];
        $st = caf_current_status($conn, $cid);
        $d = caf_daily_distinct($conn, $cid);
        $s = caf_daily_summary($conn, $cid);
        $sess = $st['session'] ?? null;
        $lastAct = $sess ? (string) ($sess['last_active_at'] ?? $sess['last_heartbeat_at'] ?? '') : '';
        $lastKnownUtc = caf_last_known_utc(caf_last_session($conn, $cid));
        $sessions = (int) $s['session_count'];
        $hasToday = $sessions > 0 || !empty($s['first_login_utc']);
        $rows[] = [
            'id'            => $cid,
            'state'         => (string) $st['state'],           // active|idle|offline|logged_out
            'has_today'     => $hasToday,
            'active'        => $hasToday || (int) $d['distinct_active'] > 0 ? caf_fmt_hms((int) $d['distinct_active']) : 'No login today',
            'idle'          => caf_fmt_hms((int) $d['distinct_idle']),
            'total'         => caf_fmt_hms((int) $d['distinct_session']),
            'sessions'      => $sessions,
            'sessions_label' => $sessions > 0 ? (string) $sessions : 'No sessions today',
            'first_login'   => !empty($s['first_login_utc']) ? caf_utc_to_ist((string) $s['first_login_utc'], 'h:i A') : 'No login today',
            'last_activity' => $lastAct !== '' ? caf_utc_to_ist($lastAct, 'h:i A') : 'No activity today',
            'last_known'    => $lastKnownUtc ? caf_utc_to_ist((string) $lastKnownUtc, 'd M, h:i A') : 'None',
            'open'          => (int) ($s['open_sessions'] ?? 0),
            'has_overlap'   => (bool) $d['has_overlap'],
        ];
    }

    cmd_send(200, [
        'ok'          => true,
        'tracking'    => true,
        'server_time' => caf_utc_to_ist(caf_now_utc(), 'h:i:s A'),
        'rows'        => $rows,
    ]);
} catch (Throwable $e) {
    error_log('[counsellor_monitor_data] ' . $e->getMessage());
    cmd_send(500, ['ok' => false, 'error' => 'monitor_failed']);
}
