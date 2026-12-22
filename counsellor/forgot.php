<?php
declare(strict_types=1);

require_once __DIR__ . '/includes.php';
require_once dirname(__DIR__) . '/include/irme_auth.php';

counsellor_secure_session_start();
$base = counsellor_base_path();
$error = '';
$success = '';

if ($conn) {
    counsellor_require_ready($conn);
    irme_auth_ensure_schema($conn);
}

$csrf = counsellor_csrf();
$step = 'request';
$pending = $_SESSION['irme_reset_pending'] ?? null;
if (is_array($pending) && ($pending['role'] ?? '') === 'counsellor') {
    $step = 'verify';
}

if ($conn && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!counsellor_csrf_ok((string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'Request expired. Please try again.';
    } elseif (isset($_POST['send_reset'])) {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $row = null;
        if (irme_auth_valid_email($email)) {
            $stmt = mysqli_prepare($conn, 'SELECT * FROM counsellors WHERE LOWER(email) = ? LIMIT 1');
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 's', $email);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                $row = $res ? mysqli_fetch_assoc($res) : null;
                mysqli_stmt_close($stmt);
            }
        }
        if ($row && (string) ($row['status'] ?? '') === 'active') {
            irme_auth_create_reset($conn, 'counsellor', (int) $row['id'], (string) $row['email'], (string) $row['full_name']);
        } else {
            $_SESSION['irme_reset_pending'] = ['role' => 'counsellor', 'email' => $email, 'user_id' => 0];
        }
        $success = 'If that counsellor email exists, a reset code was sent.';
        $step = 'verify';
    } elseif (isset($_POST['reset_password'])) {
        $pending = $_SESSION['irme_reset_pending'] ?? [];
        $email = strtolower(trim((string) ($pending['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        if (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
            $step = 'verify';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
            $step = 'verify';
        } else {
            $verified = irme_auth_verify_reset($conn, 'counsellor', $email, (string) ($_POST['otp'] ?? ''));
            if (!$verified['ok'] || $verified['user_id'] < 1) {
                $error = $verified['error'];
                $step = 'verify';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $id = $verified['user_id'];
                $stmt = mysqli_prepare($conn, 'UPDATE counsellors SET password_hash = ?, failed_login_count = 0, locked_until = NULL, updated_at = NOW() WHERE id = ? LIMIT 1');
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'si', $hash, $id);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
                unset($_SESSION['irme_reset_pending']);
                irme_auth_forget_device('counsellor');
                $success = 'Password updated. You can log in now.';
                $step = 'done';
            }
        }
    }
}

counsellor_layout_top('Reset Counsellor Password');
?>
<div class="c-card">
    <div class="c-card-body">
        <h1 style="margin:0 0 8px;font-size:1.2rem;">Reset counsellor password</h1>
        <p class="text-muted">We email a 6-digit code to the counsellor email.</p>
        <?php if ($error): ?><div class="c-alert c-alert-danger c-mb-3"><?= counsellor_h($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="c-alert c-alert-success c-mb-3"><?= counsellor_h($success) ?></div><?php endif; ?>
        <?php if ($step === 'request'): ?>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= counsellor_h($csrf) ?>">
                <div class="c-field"><label for="email">Counsellor email</label><input id="email" type="email" name="email" class="form-control" required></div>
                <button class="c-btn c-btn-primary" type="submit" name="send_reset" value="1" style="width:100%;">Send reset code</button>
            </form>
        <?php elseif ($step === 'verify'): ?>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= counsellor_h($csrf) ?>">
                <div class="c-field"><label for="otp">Reset code</label><input id="otp" name="otp" class="form-control" maxlength="6" required></div>
                <div class="c-field"><label for="password">New password</label><input id="password" type="password" name="password" class="form-control" minlength="8" required></div>
                <div class="c-field"><label for="confirm_password">Confirm password</label><input id="confirm_password" type="password" name="confirm_password" class="form-control" minlength="8" required></div>
                <button class="c-btn c-btn-primary" type="submit" name="reset_password" value="1" style="width:100%;">Save new password</button>
            </form>
        <?php endif; ?>
        <p class="c-mt-3"><a href="<?= counsellor_h($base) ?>/login.php">Back to login</a></p>
        <?php $localOtp = irme_auth_local_otp_hint(); if ($localOtp !== ''): ?>
            <p class="text-muted" style="font-size:.85rem;">Local test code: <?= counsellor_h($localOtp) ?></p>
        <?php endif; ?>
    </div>
</div>
<?php counsellor_layout_bottom(false); ?>
