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

if (isset($_SESSION['counsellor_id'])) {
    header('Location: ' . $base . '/dashboard.php', true, 302);
    exit;
}

function irme_counsellor_finish_login(mysqli $conn, array $row): void
{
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
    if (function_exists('caf_open_work_session')) {
        caf_open_work_session($conn, $id, $sid, $ip, $ua);
    }
    irme_auth_clear_challenge();
    header('Location: ' . counsellor_base_path() . '/dashboard.php', true, 302);
    exit;
}

$csrf = counsellor_csrf();
$challenge = irme_auth_challenge();
$otpStep = is_array($challenge) && ($challenge['role'] ?? '') === 'counsellor' && ($challenge['purpose'] ?? '') === 'login';

if ($conn && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!counsellor_csrf_ok((string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'Login failed. Please try again.';
    } elseif (isset($_POST['verify_otp'])) {
        $verified = irme_auth_verify_otp((string) ($_POST['otp'] ?? ''), 'counsellor', 'login');
        if (!$verified['ok']) {
            $error = $verified['error'];
            $otpStep = irme_auth_challenge() !== null;
        } else {
            $id = (int) ($verified['challenge']['user_id'] ?? 0);
            $stmt = mysqli_prepare($conn, 'SELECT * FROM counsellors WHERE id = ? LIMIT 1');
            $row = null;
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'i', $id);
                mysqli_stmt_execute($stmt);
                $res = mysqli_stmt_get_result($stmt);
                $row = $res ? mysqli_fetch_assoc($res) : null;
                mysqli_stmt_close($stmt);
            }
            if (!$row || (string) ($row['status'] ?? '') !== 'active') {
                irme_auth_clear_challenge();
                $error = 'This counsellor account is inactive.';
                $otpStep = false;
            } else {
                if (!empty($verified['challenge']['remember'])) {
                    irme_auth_remember_device($conn, 'counsellor', $id);
                }
                irme_counsellor_finish_login($conn, $row);
            }
        }
    } elseif (isset($_POST['resend_otp'])) {
        $pending = irme_auth_challenge();
        if (!$pending || ($pending['role'] ?? '') !== 'counsellor') {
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
    } else {
        $identifier = strtolower(trim((string) ($_POST['identifier'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $remember = !empty($_POST['remember_device']);
        $mobile = preg_replace('/\D+/', '', $identifier);
        $stmt = mysqli_prepare($conn, 'SELECT * FROM counsellors WHERE (LOWER(email)=? OR mobile=?) LIMIT 1');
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
            $id = (int) $row['id'];
            if (irme_auth_device_trusted($conn, 'counsellor', $id)) {
                irme_counsellor_finish_login($conn, $row);
            }
            $email = strtolower(trim((string) ($row['email'] ?? '')));
            $issued = irme_auth_issue_otp([
                'role' => 'counsellor',
                'user_id' => $id,
                'email' => $email,
                'name' => (string) ($row['full_name'] ?? 'Counsellor'),
                'remember' => $remember ? 1 : 0,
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

$challenge = irme_auth_challenge();
counsellor_layout_top('Counsellor Login');
?>
<div class="c-card">
    <div class="c-card-body">
        <div class="c-flex c-gap-2 c-mb-3">
            <i class="fa fa-graduation-cap" aria-hidden="true" style="font-size:1.4rem;color:var(--c-primary)"></i>
            <h1 style="margin:0;font-size:1.2rem;">IRME Counsellor Login</h1>
        </div>
        <p class="text-muted" style="font-size:.92rem;">Use your password first. A 6-digit code is emailed only on a new device.</p>
        <?php if ($error): ?><div class="c-alert c-alert-danger c-mb-3" role="alert" aria-live="assertive"><?= counsellor_h($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="c-alert c-alert-success c-mb-3"><?= counsellor_h($success) ?></div><?php endif; ?>

        <?php if ($otpStep): ?>
            <p>Enter the code sent to <?= counsellor_h(irme_auth_mask_email((string) ($challenge['email'] ?? ''))) ?>.</p>
            <form method="post" data-c-guard>
                <input type="hidden" name="csrf_token" value="<?= counsellor_h($csrf) ?>">
                <div class="c-field"><label for="l-otp">Login code</label><input id="l-otp" name="otp" class="form-control" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required autofocus></div>
                <button class="c-btn c-btn-primary" type="submit" name="verify_otp" value="1" style="width:100%;">Verify and continue</button>
            </form>
            <form method="post" class="c-mt-2">
                <input type="hidden" name="csrf_token" value="<?= counsellor_h($csrf) ?>">
                <button class="c-btn" type="submit" name="resend_otp" value="1" style="width:100%;">Resend code</button>
            </form>
        <?php else: ?>
            <form method="post" data-c-guard>
                <input type="hidden" name="csrf_token" value="<?= counsellor_h($csrf) ?>">
                <div class="c-field"><label for="l-id">Email or mobile</label><input id="l-id" name="identifier" class="form-control" required autocomplete="username" autofocus></div>
                <div class="c-field"><label for="l-pw">Password</label><input id="l-pw" type="password" name="password" class="form-control" required autocomplete="current-password"></div>
                <label class="c-mb-3" style="display:flex;gap:8px;align-items:center;font-size:.92rem;">
                    <input type="checkbox" name="remember_device" value="1" checked>
                    Remember this device for 30 days
                </label>
                <button class="c-btn c-btn-primary" type="submit" style="width:100%;">Continue</button>
            </form>
            <p class="c-mt-3" style="margin-bottom:0;"><a href="<?= counsellor_h($base) ?>/forgot.php">Forgot password?</a></p>
        <?php endif; ?>
        <?php $localOtp = irme_auth_local_otp_hint(); if ($localOtp !== '' && $otpStep): ?>
            <p class="text-muted c-mt-2" style="font-size:.85rem;">Local test code: <?= counsellor_h($localOtp) ?></p>
        <?php endif; ?>
    </div>
</div>
<?php counsellor_layout_bottom(false); ?>
