<?php
declare(strict_types=1);

require_once __DIR__ . '/includes.php';

counsellor_secure_session_start();
$base = counsellor_base_path();
$error = '';

if ($conn) {
    counsellor_require_ready($conn);
}

if (isset($_SESSION['counsellor_id'])) {
    header('Location: ' . $base . '/dashboard.php', true, 302);
    exit;
}

$csrf = counsellor_csrf();
if ($conn && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!counsellor_csrf_ok((string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'Login failed. Please try again.';
    } else {
        $identifier = strtolower(trim((string) ($_POST['identifier'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $mobile = preg_replace('/\D+/', '', $identifier);
        $stmt = mysqli_prepare($conn, "SELECT * FROM counsellors WHERE (LOWER(email)=? OR mobile=?) LIMIT 1");
        $row = null;
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ss', $identifier, $mobile);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $row = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
        }
        $locked = $row && !empty($row['locked_until']) && strtotime((string) $row['locked_until']) > time();
        if (!$row || $locked || (string) ($row['status'] ?? '') !== 'active' || !password_verify($password, (string) ($row['password_hash'] ?? ''))) {
            if ($row && !$locked) {
                $id = (int) $row['id'];
                $stmt = mysqli_prepare($conn, 'UPDATE counsellors SET failed_login_count = failed_login_count + 1, locked_until = CASE WHEN failed_login_count + 1 >= 5 THEN DATE_ADD(NOW(), INTERVAL 15 MINUTE) ELSE locked_until END WHERE id = ? LIMIT 1');
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'i', $id);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            }
            $error = 'Invalid login credentials.';
        } else {
            session_regenerate_id(true);
            $_SESSION['counsellor_id'] = (int) $row['id'];
            $_SESSION['counsellor_last_seen'] = time();
            $_SESSION['counsellor_csrf'] = bin2hex(random_bytes(32));
            $sid = session_id();
            $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
            $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
            $id = (int) $row['id'];
            $stmt = mysqli_prepare($conn, 'UPDATE counsellors SET last_login_at = NOW(), failed_login_count = 0, locked_until = NULL WHERE id = ? LIMIT 1');
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'i', $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            if (lead_crm_table_exists($conn, 'counsellor_sessions')) {
                $stmt = mysqli_prepare($conn, 'INSERT INTO counsellor_sessions (counsellor_id, session_id, ip_address, user_agent, last_seen_at, created_at) VALUES (?, ?, ?, ?, NOW(), NOW()) ON DUPLICATE KEY UPDATE last_seen_at = NOW(), revoked_at = NULL');
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'isss', $id, $sid, $ip, $ua);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
            }
            header('Location: ' . $base . '/dashboard.php', true, 302);
            exit;
        }
    }
}

counsellor_layout_top('Counsellor Login');
?>
<div class="row justify-content-center">
    <div class="col-md-5 col-lg-4">
        <div class="card app-card">
            <div class="card-body">
                <h4 class="mb-3">Counsellor Login</h4>
                <?php if ($error): ?><div class="alert alert-danger"><?= counsellor_h($error) ?></div><?php endif; ?>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= counsellor_h($csrf) ?>">
                    <div class="form-group"><label>Email or mobile</label><input name="identifier" class="form-control" required></div>
                    <div class="form-group"><label>Password</label><input type="password" name="password" class="form-control" required></div>
                    <button class="btn btn-primary btn-block" type="submit">Login</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php counsellor_layout_bottom(); ?>
