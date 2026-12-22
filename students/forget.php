<?php
include_once("include/config.php");
require_once dirname(__DIR__) . '/include/irme_auth.php';

if ($conn) {
    irme_auth_ensure_schema($conn);
}

$csrf = irme_auth_csrf();
$error = '';
$success = '';
$step = 'request';
$pending = $_SESSION['irme_reset_pending'] ?? null;
if (is_array($pending) && ($pending['role'] ?? '') === 'student') {
    $step = 'verify';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!irme_auth_csrf_ok((string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'Request expired. Please try again.';
    } elseif (isset($_POST['send_reset'])) {
        $username = trim((string) ($_POST['username'] ?? ''));
        $student = null;
        if ($username !== '') {
            $stmt = mysqli_prepare($conn, "SELECT id, name, email, username FROM students WHERE (username = ? OR LOWER(email) = ?) AND status = 1 LIMIT 1");
            $emailLookup = strtolower($username);
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ss', $username, $emailLookup);
                mysqli_stmt_execute($stmt);
                $rs = mysqli_stmt_get_result($stmt);
                $student = $rs ? mysqli_fetch_assoc($rs) : null;
                mysqli_stmt_close($stmt);
            }
        }
        if ($student) {
            irme_auth_create_reset($conn, 'student', (int) $student['id'], (string) $student['email'], (string) $student['name']);
        } else {
            $_SESSION['irme_reset_pending'] = ['role' => 'student', 'email' => strtolower($username), 'user_id' => 0];
        }
        $success = 'If that student account exists, a reset code was sent to the registered email.';
        $step = 'verify';
    } elseif (isset($_POST['reset_password'])) {
        $pending = $_SESSION['irme_reset_pending'] ?? [];
        $email = strtolower(trim((string) ($pending['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        if (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
            $step = 'verify';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
            $step = 'verify';
        } else {
            $verified = irme_auth_verify_reset($conn, 'student', $email, (string) ($_POST['otp'] ?? ''));
            if (!$verified['ok'] || $verified['user_id'] < 1) {
                $error = $verified['error'];
                $step = 'verify';
            } else {
                $hash = irme_auth_hash_password($password);
                $id = $verified['user_id'];
                $stmt = mysqli_prepare($conn, 'UPDATE students SET password = ? WHERE id = ? LIMIT 1');
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'si', $hash, $id);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }
                unset($_SESSION['irme_reset_pending']);
                irme_auth_forget_device('student');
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
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title>IRME Student Password Reset</title>
  <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="css/ruang-admin.min.css" rel="stylesheet">
</head>
<body class="bg-gradient-primary">
  <div class="container-login">
    <div class="row justify-content-center">
      <div class="col-xl-6 col-lg-7 col-md-9">
        <div class="card shadow-sm my-5">
          <div class="card-body p-4">
            <div class="text-center mb-3">
              <h1 class="h4 text-gray-900 mb-2">Reset student password</h1>
              <p class="small text-muted mb-0">We email a 6-digit code. Your old password is never sent by email.</p>
            </div>
            <?php if ($error !== '') { ?><div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php } ?>
            <?php if ($success !== '') { ?><div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div><?php } ?>

            <?php if ($step === 'request') { ?>
              <form method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                <div class="form-group">
                  <input type="text" class="form-control" name="username" placeholder="Username, registration number, or email" required>
                </div>
                <button type="submit" name="send_reset" value="1" class="btn btn-success btn-block">Send reset code</button>
              </form>
            <?php } elseif ($step === 'verify') { ?>
              <form method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                <div class="form-group">
                  <input type="text" class="form-control" name="otp" maxlength="6" placeholder="Enter 6-digit code" required>
                </div>
                <div class="form-group">
                  <input type="password" class="form-control" name="password" placeholder="New password" required>
                </div>
                <div class="form-group">
                  <input type="password" class="form-control" name="confirm_password" placeholder="Confirm new password" required>
                </div>
                <button type="submit" name="reset_password" value="1" class="btn btn-success btn-block">Save new password</button>
              </form>
            <?php } ?>

            <div class="text-center mt-3">
              <a class="font-weight-bold small" href="index.php">Back to login</a>
            </div>
            <?php $localOtp = irme_auth_local_otp_hint(); if ($localOtp !== '') { ?>
              <p class="small text-muted text-center mt-2 mb-0">Local test code: <?= htmlspecialchars($localOtp, ENT_QUOTES, 'UTF-8') ?></p>
            <?php } ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
