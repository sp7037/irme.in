<?php
/**
 * Counsellor activity — stale work-session sweep.
 *
 * Closes any open work session with no heartbeat for longer than the offline
 * threshold (default 10 min), ending its last interval at the last-known time
 * and marking ended_reason = 'timed_out'. Idempotent and safe to run often.
 *
 * Usage:
 *   CLI (recommended, e.g. cPanel cron):
 *     php /home/USER/public_html/tools/counsellor_session_sweep.php
 *
 *   HTTP (only if a token is configured; otherwise CLI-only):
 *     /tools/counsellor_session_sweep.php?token=SECRET
 *     Set the token via env COUNSELLOR_SWEEP_TOKEN or a constant of the same name.
 *
 * This script does NOT deploy or schedule anything. See the deployment notes
 * for the exact cPanel cron command to add later.
 */

declare(strict_types=1);

$isCli = (PHP_SAPI === 'cli');

require_once __DIR__ . '/../include/config.php';
require_once __DIR__ . '/../include/counsellor_activity.php';

// Access control for non-CLI invocation: require a matching secret token.
if (!$isCli) {
    header('Content-Type: application/json; charset=UTF-8');
    $configured = getenv('COUNSELLOR_SWEEP_TOKEN');
    if ($configured === false && defined('COUNSELLOR_SWEEP_TOKEN')) {
        $configured = constant('COUNSELLOR_SWEEP_TOKEN');
    }
    $provided = (string) ($_GET['token'] ?? '');
    if (!is_string($configured) || $configured === '' || !hash_equals((string) $configured, $provided)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'forbidden']);
        exit;
    }
}

if (!$conn) {
    if ($isCli) {
        fwrite(STDERR, "DB unavailable\n");
        exit(1);
    }
    http_response_code(503);
    echo json_encode(['ok' => false, 'error' => 'db_unavailable']);
    exit;
}

if (!caf_tables_ready($conn)) {
    $msg = 'Tracking tables not migrated yet; nothing to do.';
    if ($isCli) {
        echo $msg . "\n";
        exit(0);
    }
    echo json_encode(['ok' => true, 'reconciled' => 0, 'note' => $msg]);
    exit;
}

$n = caf_sweep_stale($conn, null);

if ($isCli) {
    echo '[' . gmdate('Y-m-d H:i:s') . " UTC] Reconciled {$n} stale counsellor session(s).\n";
    exit(0);
}
echo json_encode(['ok' => true, 'reconciled' => $n]);
