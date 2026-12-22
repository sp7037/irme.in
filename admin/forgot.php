<?php
declare(strict_types=1);

@session_start();
require_once __DIR__ . '/include/config.php';
require_once dirname(__DIR__) . '/include/irme_auth.php';

if ($conn) {
    irme_auth_ensure_schema($conn);
}

$error = '';
$success = '';
$csrf = irme_auth_csrf();
$step = 'request';
$pending = $_SESSION['irme_reset_pending'] ?? null;
if (is_array($pending) && ($pending['role'] ?? '') === 'admin') {
    $step = 'verify';
}

if ($conn && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!irme_auth_csrf_ok((string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'Request expired. Please try again.';
    } elseif (isset($_POST['send_reset'])) {
        $identifier = strtolower(trim((string) ($_POST['identifier'] ?? '')));
        $admin = null;
        if ($identifier !== '') {
            $stmt = mysqli_prepare($conn, 'SELECT * FROM admin WHERE LOWER(username) = ? OR LOWER(email) = ? LIMIT 1');
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ss', $identifier, $identifier);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                $admin = $res ? mysqli_fetch_assoc($res) : null;
                mysqli_stmt_close($stmt);
            }
        }
        if ($admin && (int) ($admin['status'] ?? 1) === 1) {
            $created = irme_auth_create_reset($conn, 'admin', (int) $admin['id'], (string) ($admin['email'] ?? ''), (string) $admin['username']);
            if (!$created['ok']) {
                $error = $created['error'] === 'This account does not have a valid email for password reset.'
                    ? 'This admin account needs a valid email before a reset code can be sent. Ask another admin to add it in Users.'
                    : $created['error'];
            } else {
                $success = 'If that account exists, a reset code was sent to the admin email.';
                $step = 'verify';
            }
        } else {
            $success = 'If that account exists, a reset code was sent to the admin email.';
            $step = 'verify';
            $_SESSION['irme_reset_pending'] = ['role' => 'admin', 'email' => $identifier, 'user_id' => 0];
        }
    } elseif (isset($_POST['reset_password'])) {
        $pending = $_SESSION['irme_reset_pending'] ?? [];
        $email = strtolower(trim((string) ($pending['email'] ?? '')));
        $otp = (string) ($_POST['otp'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        if (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
            $step = 'verify';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
            $step = 'verify';
        } else {
            $verified = irme_auth_verify_reset($conn, 'admin', $email, $otp);
            if (!$verified['ok'] || $verified['user_id'] < 1) {
                $error = $verified['error'];
                $step = 'verify';
            } else {
                $hash = irme_auth_hash_password($password);
                $id = $verified['user_id'];
                $stmt = mysqli_prepare($conn, 'UPDATE admin SET password = ? WHERE id = ? LIMIT 1');
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'si', $hash, $id);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
                unset($_SESSION['irme_reset_pending']);
                irme_auth_forget_device('admin');
                $success = 'Password updated. You can log in now.';
                $step = 'done';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin password reset · IRME</title>
    <link rel="stylesheet" href="../css/irme-login.css?v=1">
</head>
<body class="irme-login-body">
    <div class="irme-login-card">
        <div class="irme-login-brand">
            <h1>Reset admin password</h1>
            <p>We email a 6-digit code. No authenticator app is needed.</p>
        </div>
        <?php if ($error !== ''): ?><div class="irme-login-alert error"><?= irme_auth_h($error) ?></div><?php endif; ?>
        <?php if ($success !== ''): ?><div class="irme-login-alert success"><?= irme_auth_h($success) ?></div><?php endif; ?>

        <?php if ($step === 'request'): ?>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= irme_auth_h($csrf) ?>">
                <div class="irme-login-field">
                    <label for="identifier">Username or admin email</label>
                    <input type="text" id="identifier" name="identifier" required autofocus>
                </div>
                <button class="irme-login-btn" type="submit" name="send_reset" value="1">Send reset code</button>
            </form>
        <?php elseif ($step === 'verify'): ?>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= irme_auth_h($csrf) ?>">
                <div class="irme-login-field">
                    <label for="otp">Reset code</label>
                    <input class="irme-login-otp" type="text" id="otp" name="otp" maxlength="6" inputmode="numeric" required>
                </div>
                <div class="irme-login-field">
                    <label for="password">New password</label>
                    <input type="password" id="password" name="password" minlength="8" required>
                </div>
                <div class="irme-login-field">
                    <label for="confirm_password">Confirm password</label>
                    <input type="password" id="confirm_password" name="confirm_password" minlength="8" required>
                </div>
                <button class="irme-login-btn" type="submit" name="reset_password" value="1">Save new password</button>
            </form>
        <?php endif; ?>

        <div class="irme-login-links">
            <a href="index.php">Back to login</a>
        </div>
        <?php $localOtp = irme_auth_local_otp_hint(); if ($localOtp !== ''): ?>
            <div class="irme-login-local">Local test code: <?= irme_auth_h($localOtp) ?></div>
        <?php endif; ?>
    </div>
</body>
</html>
