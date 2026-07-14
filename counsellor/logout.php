<?php
declare(strict_types=1);

require_once __DIR__ . '/includes.php';

counsellor_secure_session_start();
if ($conn && isset($_SESSION['counsellor_id'])) {
    $cid = (int) $_SESSION['counsellor_id'];
    $sid = session_id();
    // Close the activity work-session server-side (computes final durations).
    if (function_exists('caf_close_session_by_php_session')) {
        caf_close_session_by_php_session($conn, $cid, $sid, 'manual_logout');
    }
    if (lead_crm_table_exists($conn, 'counsellor_sessions')) {
        $stmt = mysqli_prepare($conn, 'UPDATE counsellor_sessions SET revoked_at = NOW() WHERE session_id = ? LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $sid);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool) $params['secure'], (bool) $params['httponly']);
}
session_destroy();
header('Location: ' . counsellor_base_path() . '/login.php', true, 302);
exit;
