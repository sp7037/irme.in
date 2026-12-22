<?php
declare(strict_types=1);

@ob_start();
@session_start();

require_once __DIR__ . '/include/config.php';
require_once dirname(__DIR__) . '/include/irme_auth.php';

if (isset($conn) && $conn) {
    irme_auth_ensure_schema($conn);
}

$error = '';
$success = '';
$csrf = irme_auth_csrf();
$challenge = irme_auth_challenge();
$otpStep = is_array($challenge) && ($challenge['role'] ?? '') === 'admin' && ($challenge['purpose'] ?? '') === 'login';
$emailStep = is_array($challenge) && ($challenge['role'] ?? '') === 'admin' && ($challenge['purpose'] ?? '') === 'email';

function irme_admin_finish_login(array $admin): void
{
    session_regenerate_id(true);
    $_SESSION['aid'] = (int) $admin['id'];
    $_SESSION['type'] = (string) ($admin['type'] ?? '1');
    $_SESSION['userid'] = (int) $admin['id'];
    $_SESSION['username'] = (string) $admin['username'];
    irme_auth_clear_challenge();
    header('Location: dashboard.php');
    exit;
}

function irme_admin_load_by_id(mysqli $conn, int $id): ?array
{
    $stmt = irme_auth_prepare($conn, 'SELECT * FROM admin WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }
    try {
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        return $row ?: null;
    } catch (Throwable $e) {
        error_log('[admin login] load admin failed: ' . $e->getMessage());
        return null;
    }
}

if (!empty($_SESSION['aid'])) {
    header('Location: dashboard.php');
    exit;
}

if (!$conn) {
    $error = 'Database connection failed. Please check DB config and credentials.';
} elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    try {
    if (!irme_auth_csrf_ok((string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'Login expired. Please try again.';
    } elseif (isset($_POST['save_email'])) {
        $pending = irme_auth_challenge();
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        if (!$pending || ($pending['purpose'] ?? '') !== 'email' || ($pending['role'] ?? '') !== 'admin') {
            $error = 'Please start login again.';
        } elseif (!irme_auth_valid_email($email)) {
            $error = 'Please enter a valid email address.';
            $emailStep = true;
        } else {
            $adminId = (int) ($pending['user_id'] ?? 0);
            $stmt = irme_auth_prepare($conn, 'UPDATE admin SET email = ? WHERE id = ? LIMIT 1');
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'si', $email, $adminId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
            $issued = irme_auth_issue_otp([
                'role' => 'admin',
                'user_id' => $adminId,
                'email' => $email,
                'name' => (string) ($pending['name'] ?? 'Admin'),
                'remember' => !empty($pending['remember']) ? 1 : 0,
                'username' => (string) ($pending['username'] ?? ''),
                'type' => (string) ($pending['type'] ?? '1'),
            ]);
            if ($issued['ok']) {
                $otpStep = true;
                $emailStep = false;
                $success = 'Login code sent to ' . irme_auth_mask_email($email) . '.';
            } else {
                $error = $issued['error'];
                $emailStep = true;
            }
        }
    } elseif (isset($_POST['verify_otp'])) {
        $verified = irme_auth_verify_otp((string) ($_POST['otp'] ?? ''), 'admin', 'login');
        if (!$verified['ok']) {
            $error = $verified['error'];
            $otpStep = irme_auth_challenge() !== null;
        } else {
            $admin = irme_admin_load_by_id($conn, (int) ($verified['challenge']['user_id'] ?? 0));
            if (!$admin || (int) ($admin['status'] ?? 1) !== 1) {
                irme_auth_clear_challenge();
                $error = 'This admin account is inactive.';
                $otpStep = false;
            } else {
                if (!empty($verified['challenge']['remember'])) {
                    try {
                        irme_auth_remember_device($conn, 'admin', (int) $admin['id']);
                    } catch (Throwable $e) {
                        error_log('[admin login] remember device skipped: ' . $e->getMessage());
                    }
                }
                irme_admin_finish_login($admin);
            }
        }
    } elseif (isset($_POST['resend_otp'])) {
        $pending = irme_auth_challenge();
        if (!$pending || ($pending['role'] ?? '') !== 'admin') {
            $error = 'Please start login again.';
        } else {
            $issued = irme_auth_issue_otp($pending);
            if ($issued['ok']) {
                $success = 'A new login code was sent to ' . irme_auth_mask_email((string) $pending['email']) . '.';
                $otpStep = true;
            } else {
                $error = $issued['error'];
                $otpStep = true;
            }
        }
    } elseif (isset($_POST['login'])) {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $remember = !empty($_POST['remember_device']);
        if ($username === '' || $password === '') {
            $error = 'Please enter username and password.';
        } elseif (!irme_auth_rate_ok('admin_login_' . strtolower($username), 8, 900)) {
            $error = 'Too many login attempts. Please wait a few minutes.';
        } else {
            $stmt = irme_auth_prepare($conn, 'SELECT * FROM admin WHERE username = ? LIMIT 1');
            $admin = null;
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 's', $username);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                $admin = $res ? mysqli_fetch_assoc($res) : null;
                mysqli_stmt_close($stmt);
            }
            $stored = (string) ($admin['password'] ?? '');
            if (!$admin || !irme_auth_password_matches($password, $stored)) {
                $error = 'Incorrect username or password.';
            } elseif ((int) ($admin['status'] ?? 1) !== 1) {
                $error = 'This admin account is inactive.';
            } else {
                irme_auth_upgrade_admin_password($conn, (int) $admin['id'], $password, $stored);
                $adminId = (int) $admin['id'];
                if (irme_auth_device_trusted($conn, 'admin', $adminId)) {
                    irme_admin_finish_login($admin);
                }
                $email = strtolower(trim((string) ($admin['email'] ?? '')));
                if (!irme_auth_valid_email($email)) {
                    irme_auth_ensure_session();
                    $_SESSION['irme_auth_challenge'] = [
                        'role' => 'admin',
                        'purpose' => 'email',
                        'user_id' => $adminId,
                        'name' => (string) $admin['username'],
                        'username' => (string) $admin['username'],
                        'type' => (string) ($admin['type'] ?? '1'),
                        'remember' => $remember ? 1 : 0,
                    ];
                    $emailStep = true;
                    $success = 'Password accepted. Add the admin email that should receive login codes.';
                } else {
                    $issued = irme_auth_issue_otp([
                        'role' => 'admin',
                        'user_id' => $adminId,
                        'email' => $email,
                        'name' => (string) $admin['username'],
                        'remember' => $remember ? 1 : 0,
                        'username' => (string) $admin['username'],
                        'type' => (string) ($admin['type'] ?? '1'),
                    ]);
                    if ($issued['ok']) {
                        $otpStep = true;
                        $success = 'Login code sent to ' . irme_auth_mask_email($email) . '.';
                    } else {
                        $error = $issued['error'];
                    }
                }
            }
        }
    }
    } catch (Throwable $e) {
        error_log('[admin login] request failed: ' . $e->getMessage());
        $error = 'Login could not be completed. Please try again.';
        $challenge = irme_auth_challenge();
        $otpStep = is_array($challenge) && ($challenge['role'] ?? '') === 'admin' && ($challenge['purpose'] ?? '') === 'login';
        $emailStep = is_array($challenge) && ($challenge['role'] ?? '') === 'admin' && ($challenge['purpose'] ?? '') === 'email';
    }
}

$challenge = irme_auth_challenge();
$logo = '../images/Irme_New_Logo.png';
if (!is_file(dirname(__DIR__) . '/images/Irme_New_Logo.png')) {
    $logo = '../images/favicon.webp';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login · IRME</title>
    <link rel="stylesheet" href="../css/irme-login.css?v=1">
</head>
<body class="irme-login-body">
    <div class="irme-login-card">
        <div class="irme-login-brand">
            <img src="<?= irme_auth_h($logo) ?>" alt="IRME Institute">
            <h1>Admin Login</h1>
            <p>Sign in with your password. A 6-digit code is emailed only on a new device.</p>
        </div>

        <?php if ($error !== ''): ?><div class="irme-login-alert error" role="alert"><?= irme_auth_h($error) ?></div><?php endif; ?>
        <?php if ($success !== ''): ?><div class="irme-login-alert success"><?= irme_auth_h($success) ?></div><?php endif; ?>

        <?php if ($emailStep): ?>
            <p class="irme-login-note">This admin account needs a real email address so login codes can be delivered.</p>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= irme_auth_h($csrf) ?>">
                <div class="irme-login-field">
                    <label for="email">Admin email</label>
                    <input type="email" id="email" name="email" required autocomplete="email" autofocus>
                </div>
                <button class="irme-login-btn" type="submit" name="save_email" value="1">Save email and send code</button>
            </form>
        <?php elseif ($otpStep): ?>
            <p class="irme-login-note">Enter the 6-digit code sent to <?= irme_auth_h(irme_auth_mask_email((string) ($challenge['email'] ?? ''))) ?>. It expires in 10 minutes.</p>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= irme_auth_h($csrf) ?>">
                <div class="irme-login-field">
                    <label for="otp">Login code</label>
                    <input class="irme-login-otp" type="text" id="otp" name="otp" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required autofocus>
                </div>
                <button class="irme-login-btn" type="submit" name="verify_otp" value="1">Verify and continue</button>
            </form>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= irme_auth_h($csrf) ?>">
                <button class="irme-login-btn secondary" type="submit" name="resend_otp" value="1">Resend code</button>
            </form>
        <?php else: ?>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= irme_auth_h($csrf) ?>">
                <div class="irme-login-field">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required autocomplete="username" autofocus>
                </div>
                <div class="irme-login-field">
                    <label for="password">Password</label>
                    <div class="irme-login-password">
                        <input type="password" id="password" name="password" required autocomplete="current-password">
                        <button type="button" id="togglePassword">Show</button>
                    </div>
                </div>
                <label class="irme-login-check">
                    <input type="checkbox" name="remember_device" value="1" checked>
                    Remember this device for 30 days
                </label>
                <button class="irme-login-btn" type="submit" name="login" value="1">Continue</button>
            </form>
            <div class="irme-login-links">
                <a href="forgot.php">Forgot password?</a>
                <a href="../">Back to website</a>
            </div>
        <?php endif; ?>

        <?php $localOtp = irme_auth_local_otp_hint(); if ($localOtp !== '' && ($otpStep || $emailStep)): ?>
            <div class="irme-login-local">Local test code: <?= irme_auth_h($localOtp) ?></div>
        <?php endif; ?>
    </div>
    <script>
        const togglePassword = document.getElementById('togglePassword');
        const passwordField = document.getElementById('password');
        if (togglePassword && passwordField) {
            togglePassword.addEventListener('click', function () {
                const show = passwordField.type === 'password';
                passwordField.type = show ? 'text' : 'password';
                togglePassword.textContent = show ? 'Hide' : 'Show';
            });
        }
    </script>
</body>
</html>
