<?php
/**
 * Counsellor activity heartbeat endpoint.
 *
 * Accepts ~1 authenticated POST/minute from the counsellor dashboard.
 * The browser reports only FACTS (tab visible/hidden, recent-interaction
 * yes/no, page id, diagnostic client timestamp). The SERVER is authoritative
 * for all time accounting — any duration values in the POST body are ignored.
 *
 * Always returns application/json. Never leaks stack traces, file paths, SQL,
 * session values, DB errors or secrets to the browser; technical details go to
 * the PHP error log only. HTTP codes: 200 ok, 401 unauthenticated,
 * 403 CSRF/disabled, 405 method, 422 invalid input, 500 unexpected, 503 db.
 */

declare(strict_types=1);

// Strict no-cache for a dynamic endpoint. Set BEFORE including config (whose
// generic caching block would otherwise apply) and use replace=true so these
// override any inherited "Cache-Control: public, max-age=3600".
header('Content-Type: application/json; charset=UTF-8', true);
header('X-Content-Type-Options: nosniff', true);
header('Cache-Control: no-store, no-cache, must-revalidate, private, max-age=0', true);
header('Pragma: no-cache', true);
header('Expires: 0', true);

function caf_hb_send(int $httpCode, array $payload): void
{
    // Re-assert the no-cache + JSON headers in case an include re-sent caching headers.
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8', true);
        header('Cache-Control: no-store, no-cache, must-revalidate, private, max-age=0', true);
        header('Pragma: no-cache', true);
        header('Expires: 0', true);
    }
    http_response_code($httpCode);
    // Include both "ok" (used by the tracker JS) and "success" (explicit contract).
    if (!array_key_exists('ok', $payload) && array_key_exists('success', $payload)) {
        $payload['ok'] = $payload['success'];
    } elseif (!array_key_exists('success', $payload) && array_key_exists('ok', $payload)) {
        $payload['success'] = $payload['ok'];
    }
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

require_once __DIR__ . '/../include/config.php';
require_once __DIR__ . '/../include/counsellor_activity.php';

/** Build the "today" widget payload using DISTINCT (interval-union) totals. */
function caf_hb_today(mysqli $conn, int $cid, array $session): array
{
    $d = caf_daily_distinct($conn, $cid);
    $s = caf_daily_summary($conn, $cid);
    return [
        'active_seconds' => (int) $d['distinct_active'],
        'idle_seconds' => (int) $d['distinct_idle'],
        'session_seconds' => (int) $d['distinct_session'],
        'active_hms' => caf_fmt_hms((int) $d['distinct_active']),
        'idle_hms' => caf_fmt_hms((int) $d['distinct_idle']),
        'session_hms' => caf_fmt_hms((int) $d['distinct_session']),
        'login_at_ist' => caf_utc_to_ist((string) ($s['first_login_utc'] ?? $session['login_at'] ?? ''), 'h:i A'),
        'last_sync_ist' => caf_utc_to_ist(caf_now_utc(), 'h:i:s A'),
    ];
}

try {
    // POST only.
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        caf_hb_send(405, ['ok' => false, 'error' => 'method_not_allowed']);
    }

    if (!$conn) {
        error_log('[heartbeat] DB connection unavailable');
        caf_hb_send(503, ['ok' => false, 'error' => 'db_unavailable']);
    }

    // Authenticated counsellor only (no redirect — JSON status instead).
    $authReason = '';
    $c = caf_authenticate_counsellor($conn, $authReason);
    if (!$c) {
        // Disabled/expired mid-session: close its open work sessions so tracking
        // stops accumulating and a fresh login is required.
        if (caf_tables_ready($conn) && in_array($authReason, ['expired', 'disabled'], true)) {
            $sessCid = (int) ($_SESSION['counsellor_id'] ?? 0);
            if ($sessCid > 0) {
                caf_close_all_open_sessions($conn, $sessCid, $authReason === 'disabled' ? 'admin_revoked' : 'expired');
            }
        }
        // 403 for a disabled account, 401 for missing/expired session.
        $code = ($authReason === 'disabled') ? 403 : 401;
        caf_hb_send($code, ['ok' => false, 'error' => $authReason === 'disabled' ? 'account_disabled' : 'unauthenticated', 'reason' => $authReason]);
    }
    $cid = (int) $c['id'];

    // CSRF: token must match the counsellor session token (body field or header).
    $token = (string) ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if (!counsellor_csrf_ok($token)) {
        caf_hb_send(403, ['ok' => false, 'error' => 'csrf']);
    }

    if (!caf_tables_ready($conn)) {
        caf_hb_send(200, ['ok' => true, 'tracking' => false, 'state' => 'unknown']);
    }

    // Parse reported facts only. Duration fields, if present, are NEVER read.
    $visible = filter_var($_POST['visible'] ?? 'true', FILTER_VALIDATE_BOOLEAN);
    $interacted = filter_var($_POST['interacted'] ?? 'false', FILTER_VALIDATE_BOOLEAN);
    $page = isset($_POST['page']) ? substr(preg_replace('/[^a-zA-Z0-9_\-\/.]/', '', (string) $_PO