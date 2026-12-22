<?php
include_once("include/config.php");
require_once dirname(__DIR__) . '/include/irme_auth.php';

$studentPortalLoggedIn = empty($_SESSION['aid'])
    && empty($_SESSION['counsellor_id'])
    && (
        in_array((string) ($_SESSION['user_role'] ?? ''), ['student', 'member'], true)
        || (!empty($_SESSION['username']) && !empty($_SESSION['userid']))
    );
if ($studentPortalLoggedIn) {
    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'member') {
        header("location:member_dashboard.php");
    } else {
        header("location:dashboard.php");
    }
    exit;
}

if ($conn) {
    irme_auth_ensure_schema($conn);
}

function irme_login_user_by_email($conn, $emailLower)
{
    $result = [
        'student' => null,
        'member' => null
    ];

    $stmt = mysqli_prepare($conn, "SELECT * FROM students WHERE LOWER(TRIM(email)) = ? AND status = 1 ORDER BY id DESC LIMIT 1");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 's', $emailLower);
        mysqli_stmt_execute($stmt);
        $rs = mysqli_stmt_get_result($stmt);
        $result['student'] = $rs ? mysqli_fetch_assoc($rs) : null;
        mysqli_stmt_close($stmt);
    }

    $memberTableCheck = mysqli_query($conn, "SHOW TABLES LIKE 'memberships'");
    if ($memberTableCheck && mysqli_num_rows($memberTableCheck) > 0) {
        $stmt = mysqli_prepare($conn, "SELECT * FROM memberships WHERE LOWER(TRIM(email)) = ? ORDER BY id DESC LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $emailLower);
            mysqli_stmt_execute($stmt);
            $rs = mysqli_stmt_get_result($stmt);
            $result['member'] = $rs ? mysqli_fetch_assoc($rs) : null;
            mysqli_stmt_close($stmt);
        }
    }

    return $result;
}

function irme_student_finish_login(array $student, string $emailInput = ''): void
{
    session_regenerate_id(true);
    $hasIssuedRegNo = preg_match('/^IRME[0-9]{9}$/i', (string) ($student['username'] ?? '')) === 1;
    $_SESSION['userid'] = (int) $student['id'];
    $_SESSION['username'] = $student['username'];
    $_SESSION['name'] = $student['fullname'] ?? $student['name'];
    $_SESSION['active'] = $student['active'] ?? 1;
    $_SESSION['user_role'] = 'student';
    $_SESSION['login_email'] = $emailInput !== '' ? $emailInput : strtolower(trim((string) ($student['email'] ?? '')));
    $_SESSION['has_issued_regno'] = $hasIssuedRegNo ? 1 : 0;
    irme_auth_clear_challenge();
    header("location:dashboard.php");
    exit;
}

function irme_member_finish_login(array $member, string $emailInput): void
{
    session_regenerate_id(true);
    $_SESSION['userid'] = 0;
    $_SESSION['username'] = $member['membership_no'] ?? $emailInput;
    $_SESSION['name'] = $member['full_name'] ?? 'Member';
    $_SESSION['active'] = 1;
    $_SESSION['user_role'] = 'member';
    $_SESSION['login_email'] = $emailInput;
    $_SESSION['membership_id'] = (int) $member['id'];
    $_SESSION['membership_no'] = (string) ($member['membership_no'] ?? '');
    irme_auth_clear_challenge();
    header("location:member_dashboard.php");
    exit;
}

$csrf = irme_auth_csrf();
$otpStep = false;
$defaultMode = 'otp';
$msg = '';
$success = '';
$challenge = irme_auth_challenge();
if (is_array($challenge) && ($challenge['role'] ?? '') === 'student') {
    $otpStep = true;
    $defaultMode = (($challenge['mode'] ?? '') === 'legacy') ? 'legacy' : 'otp';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!irme_auth_csrf_ok((string) ($_POST['csrf_token'] ?? ''))) {
        $msg = "Login expired. Please try again.";
    } elseif (isset($_POST['legacy_login'])) {
        $username = trim((string) ($_POST['username'] ?? ''));
        $pass = (string) ($_POST['password'] ?? '');
        $remember = !empty($_POST['remember_device']);
        $defaultMode = 'legacy';

        if ($username === '') {
            $msg = "Please Enter UserName / Registration Number";
        } elseif ($pass === '') {
            $msg = "Please Enter Password";
        } elseif (!irme_auth_rate_ok('student_login_' . strtolower($username), 8, 900)) {
            $msg = "Too many login attempts. Please wait a few minutes.";
        } else {
            $stmt = mysqli_prepare($conn, "SELECT * FROM students WHERE username = ? AND status = 1 LIMIT 1");
            $fetchData = null;
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 's', $username);
                mysqli_stmt_execute($stmt);
                $rs = mysqli_stmt_get_result($stmt);
                $fetchData = $rs ? mysqli_fetch_assoc($rs) : null;
                mysqli_stmt_close($stmt);
            }
            $stored = (string) ($fetchData['password'] ?? '');
            if (!$fetchData || !irme_auth_password_matches($pass, $stored)) {
                $msg = "Username or Password Invalid Or Not Active By Admin";
            } else {
                irme_auth_upgrade_student_password($conn, (int) $fetchData['id'], $pass, $stored);
                $studentId = (int) $fetchData['id'];
                if (irme_auth_device_trusted($conn, 'student', $studentId)) {
                    irme_student_finish_login($fetchData);
                }
                $email = strtolower(trim((string) ($fetchData['email'] ?? '')));
                $issued = irme_auth_issue_otp([
                    'role' => 'student',
                    'mode' => 'legacy',
                    'user_id' => $studentId,
                    'email' => $email,
                    'name' => (string) ($fetchData['name'] ?? 'Student'),
                    'remember' => $remember ? 1 : 0,
                    'login_kind' => 'password',
                ]);
                if ($issued['ok']) {
                    $otpStep = true;
                    $success = "Login code sent to " . irme_auth_mask_email($email) . ".";
                } else {
                    $msg = $issued['error'] !== '' ? $issued['error'] : "Unable to send OTP right now. Please try again.";
                }
            }
        }
    } elseif (isset($_POST['send_otp'])) {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $defaultMode = 'otp';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $msg = "Please enter a valid email address.";
        } else {
            $matched = irme_login_user_by_email($conn, $email);
            if (empty($matched['student']) && empty($matched['member'])) {
                $msg = "No student or membership record found with this email.";
            } else {
                $name = (string) (($matched['student']['name'] ?? '') ?: ($matched['member']['full_name'] ?? 'User'));
                $issued = irme_auth_issue_otp([
                    'role' => 'student',
                    'mode' => 'otp',
                    'user_id' => (int) ($matched['student']['id'] ?? 0),
                    'email' => $email,
                    'name' => $name,
                    'remember' => 0,
                    'login_kind' => 'email',
                    'student_exists' => !empty($matched['student']) ? 1 : 0,
                    'member_exists' => !empty($matched['member']) ? 1 : 0,
                ]);
                if ($issued['ok']) {
                    $otpStep = true;
                    $success = "OTP sent to your email. Please enter it below.";
                } else {
                    $msg = $issued['error'] !== '' ? $issued['error'] : "Unable to send OTP right now. Please try again.";
                }
            }
        }
    } elseif (isset($_POST['resend_otp'])) {
        $pending = irme_auth_challenge();
        if (!$pending || ($pending['role'] ?? '') !== 'student') {
            $msg = "Please request OTP again.";
        } else {
            $issued = irme_auth_issue_otp($pending);
            $otpStep = true;
            $defaultMode = (($pending['mode'] ?? '') === 'legacy') ? 'legacy' : 'otp';
            if ($issued['ok']) {
                $success = "A new code was sent to your email.";
            } else {
                $msg = $issued['error'];
            }
        }
    } elseif (isset($_POST['verify_otp'])) {
        $verified = irme_auth_verify_otp((string) ($_POST['otp'] ?? ''), 'student', 'login');
        $otpStep = true;
        if (!$verified['ok']) {
            $msg = $verified['error'];
            $otpStep = irme_auth_challenge() !== null;
        } else {
            $pending = $verified['challenge'];
            $defaultMode = (($pending['mode'] ?? '') === 'legacy') ? 'legacy' : 'otp';
            if (($pending['login_kind'] ?? '') === 'password') {
                $stmt = mysqli_prepare($conn, "SELECT * FROM students WHERE id = ? AND status = 1 LIMIT 1");
                $student = null;
                $sid = (int) ($pending['user_id'] ?? 0);
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'i', $sid);
                    mysqli_stmt_execute($stmt);
                    $rs = mysqli_stmt_get_result($stmt);
                    $student = $rs ? mysqli_fetch_assoc($rs) : null;
                    mysqli_stmt_close($stmt);
                }
                if (!$student) {
                    $msg = "Login failed. Your account data is not eligible yet.";
                    $otpStep = false;
                    irme_auth_clear_challenge();
                } else {
                    if (!empty($pending['remember'])) {
                        irme_auth_remember_device($conn, 'student', (int) $student['id']);
                    }
                    irme_student_finish_login($student, (string) ($pending['email'] ?? ''));
                }
            } else {
                $emailInput = strtolower(trim((string) ($pending['email'] ?? '')));
                $matched = irme_login_user_by_email($conn, $emailInput);
                if (!empty($matched['student'])) {
                    irme_student_finish_login($matched['student'], $emailInput);
                }
                if (!empty($matched['member'])) {
                    irme_member_finish_login($matched['member'], $emailInput);
                }
                $msg = "Login failed. Your account data is not eligible yet.";
                $otpStep = false;
            }
        }
    }
}

$challenge = irme_auth_challenge();
?>

<!DOCTYPE html>
<html lang="en">

<head>

  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link href="img/logo/logo.png" rel="icon">
  <title>IRME-Student Login</title>
  <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
  <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="css/ruang-admin.min.css" rel="stylesheet">
  <style>
  body#student-login-page.bg-gradient-primary { background: linear-gradient(135deg, #164fa5, #2f80ed); min-height: 100vh; }
  .login-wrap { max-width: 1020px; margin: 0 auto; padding-left: 18px; padding-right: 18px; }
  .login-card { border: 0; border-radius: 16px; overflow: hidden; }
  .login-card .row { min-height: 560px; }
  #student-login-page .login-pane {
    background: #ffffff;
    padding: 34px 36px;
    display: flex;
    flex-direction: column;
    justify-content: center;
  }
  #student-login-page .brand-pane {
    background: #123b79;
    color: #fff;
    padding: 34px 34px;
    display: flex;
    flex-direction: column;
    justify-content: center;
  }
  #student-login-page .brand-title { font-size: 28px; font-weight: 700; margin: 0 0 12px; }
  #student-login-page .brand-sub { font-size: 14px; line-height: 1.7; margin: 0 0 16px; opacity: .95; max-width: 92%; }
  #student-login-page .brand-list { margin: 0; padding-left: 18px; line-height: 1.85; font-size: 14px; max-width: 94%; }
  #student-login-page .login-inner { width: 100%; max-width: 460px; margin: 0 auto; }
  #student-login-page .mode-switch { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 18px; }
  #student-login-page .mode-btn {
    border-radius: 30px;
    border: 1px solid #d0d5dd;
    background: #fff;
    color: #344054;
    font-weight: 600;
    padding: 9px 12px;
    cursor: pointer;
    text-align: center;
  }
  #student-login-page .mode-btn.active {
    background: #164fa5;
    color: #fff;
    border-color: #164fa5;
    box-shadow: 0 2px 8px rgba(22, 79, 165, 0.24);
  }
  #student-login-page .login-mode { display: none; }
  #student-login-page .login-mode.active { display: block; }
  #student-login-page .login-mode { min-height: 220px; }
  #student-login-page .form-group { margin-bottom: 14px; }
  #student-login-page .form-control {
    height: calc(2.2em + 0.75rem + 2px);
    border-radius: 8px;
    border-color: #d0d5dd;
    padding-left: 12px;
  }
  #student-login-page .panel-note {
    font-size: 12px;
    color: #667085;
    margin: 0 0 12px;
    line-height: 1.5;
    text-align: left;
  }
  #student-login-page .status-error { color: #b42318; font-weight: 600; font-size: 13px; }
  #student-login-page .status-success { color: #027a48; font-weight: 600; font-size: 13px; }
  #student-login-page .small-link { color: #164fa5; font-weight: 600; }
  #student-login-page .small-link:hover { color: #0f2f5f; text-decoration: none; }
  #student-login-page .status-wrap { min-height: 24px; margin-top: 10px; text-align: center; }
  #student-login-page .login-pane .text-center h1 { font-weight: 700; letter-spacing: .2px; }
  #student-login-page .login-pane .text-muted { font-size: 13px; }
  #student-login-page .login-head { margin-bottom: 16px; }
  #student-login-page .login-actions { margin-top: 4px; }
  #student-login-page .home-link-wrap { margin-top: 2px; }
  #student-login-page .btn-block { border-radius: 8px; font-weight: 600; }
  #student-login-page .remember-row { font-size: 13px; color: #344054; display: flex; gap: 8px; align-items: center; }
  @media (max-width: 991px) {
    .login-wrap { max-width: 100%; padding-left: 10px; padding-right: 10px; }
    .login-card .row { min-height: auto; }
    #student-login-page .login-pane { padding: 24px 20px; }
    #student-login-page .brand-pane { padding: 24px 20px; }
    #student-login-page .brand-title { font-size: 24px; margin-bottom: 8px; }
    #student-login-page .brand-list { line-height: 1.7; }
    #student-login-page .brand-sub, #student-login-page .brand-list { max-width: 100%; }
    #student-login-page .login-mode { min-height: 190px; }
    #student-login-page .login-inner { max-width: 100%; }
  }
</style>
</head>

<body id="student-login-page" class="bg-gradient-primary">
  <div class="container py-5">
    <div class="row justify-content-center">
      <div class="col-12 login-wrap">
        <div class="card login-card shadow-lg my-4">
          <div class="card-body p-0">
            <div class="row no-gutters">
              <div class="col-lg-5 brand-pane d-flex flex-column justify-content-center">
                <h2 class="brand-title">IRME Login Portal</h2>
                <p class="brand-sub">Easy sign-in for students and members. A 6-digit email code is used only when needed.</p>
                <ul class="brand-list">
                  <li>Login with email OTP</li>
                  <li>Or use username and password</li>
                  <li>Remember this device for 30 days</li>
                </ul>
              </div>
              <div class="col-lg-7 login-pane">
                <div class="login-inner">
                <div class="text-center login-head">
                  <h1 class="h4 text-dark mb-1">Student & Member Login</h1>
                  <p class="text-muted mb-0">Choose the easier login method</p>
                </div>

                <div class="mode-switch" id="loginModeSwitch">
                  <button type="button" class="mode-btn <?= ($otpStep || $defaultMode === 'otp') ? '' : 'active' ?>" data-mode="legacy">Username Password</button>
                  <button type="button" class="mode-btn <?= ($otpStep || $defaultMode === 'otp') ? 'active' : '' ?>" data-mode="otp">Email OTP</button>
                </div>

                <div id="legacyLogin" class="login-mode <?= ($otpStep && $defaultMode === 'legacy') || (!$otpStep && $defaultMode !== 'otp') ? 'active' : '' ?>">
                  <?php if ($otpStep && $defaultMode === 'legacy') { ?>
                    <p class="panel-note">Enter the 6-digit code sent to <?= htmlspecialchars(irme_auth_mask_email((string) ($challenge['email'] ?? '')), ENT_QUOTES, 'UTF-8') ?>.</p>
                    <form method="post">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                      <div class="form-group">
                        <input type="text" maxlength="6" class="form-control" name="otp" inputmode="numeric" autocomplete="one-time-code" placeholder="Enter 6-digit code" required>
                      </div>
                      <div class="form-group mb-2">
                        <input type="submit" name="verify_otp" value="Verify code & Login" class="btn btn-primary btn-block">
                      </div>
                    </form>
                    <form method="post">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                      <button type="submit" name="resend_otp" value="1" class="btn btn-outline-primary btn-block">Resend code</button>
                    </form>
                  <?php } else { ?>
                    <p class="panel-note">Use your existing student username/registration number and password. A code is emailed on a new device.</p>
                    <form method="post">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                      <div class="form-group">
                        <input type="text" class="form-control" id="username" name="username" placeholder="Enter Username / IRME Registration No" autocomplete="username">
                      </div>
                      <div class="form-group">
                        <input type="password" class="form-control" id="password" name="password" placeholder="Enter Password" autocomplete="current-password">
                      </div>
                      <div class="form-group remember-row">
                        <input type="checkbox" id="remember_device" name="remember_device" value="1" checked>
                        <label for="remember_device" class="mb-0">Remember this device for 30 days</label>
                      </div>
                      <div class="form-group mb-2">
                        <input type="submit" name="legacy_login" value="Login" class="btn btn-primary btn-block">
                      </div>
                    </form>
                    <div class="text-center login-actions mb-3">
                      <a class="small-link" href="forget.php">Forgot Password?</a>
                    </div>
                  <?php } ?>
                </div>

                <div id="otpLogin" class="login-mode <?= ($otpStep && $defaultMode === 'otp') || (!$otpStep && $defaultMode === 'otp') ? 'active' : '' ?>">
                    <p class="panel-note">Enter your registered email, receive a 6-digit code, and sign in. This is the easiest option if you forget your password.</p>
                    <?php if (!$otpStep || $defaultMode !== 'otp') { ?>
                    <form method="post">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="form-group">
                          <input type="email" class="form-control" id="email" name="email" placeholder="Enter Registered Email" required>
                        </div>
                        <div class="form-group mb-2">
                          <input type="submit" name="send_otp" value="Send OTP" class="btn btn-success btn-block">
                        </div>
                    </form>
                    <?php } else { ?>
                    <form method="post">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="form-group">
                          <input type="email" class="form-control" value="<?= htmlspecialchars((string) ($challenge['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" readonly>
                        </div>
                        <div class="form-group">
                          <input type="text" maxlength="6" class="form-control" id="otp" name="otp" inputmode="numeric" autocomplete="one-time-code" placeholder="Enter 6-digit OTP" required>
                        </div>
                        <div class="form-group mb-2">
                          <input type="submit" name="verify_otp" value="Verify OTP & Login" class="btn btn-success btn-block">
                        </div>
                    </form>
                    <form method="post">
                      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                      <button type="submit" name="resend_otp" value="1" class="btn btn-outline-success btn-block">Resend OTP</button>
                    </form>
                    <?php } ?>
                </div>

                <div class="status-wrap">
                  <?php if($success !== ''){?><span class="status-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></span><?php }?>
                  <?php if($msg !== ''){?><span class="status-error"><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'); ?></span><?php }?>
                  <?php $localOtp = irme_auth_local_otp_hint(); if ($localOtp !== '' && $otpStep) { ?>
                    <div class="small text-muted mt-2">Local test code: <?= htmlspecialchars($localOtp, ENT_QUOTES, 'UTF-8'); ?></div>
                  <?php } ?>
                </div>
                <hr>
                <div class="text-center home-link-wrap">
                  <a class="small-link" href="../">Home</a>
                </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script src="vendor/jquery/jquery.min.js"></script>
  <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
  <script src="js/ruang-admin.min.js"></script>
  <script>
    (function () {
      var switchRoot = document.getElementById('loginModeSwitch');
      if (!switchRoot) return;
      var buttons = switchRoot.querySelectorAll('.mode-btn');
      var legacyPanel = document.getElementById('legacyLogin');
      var otpPanel = document.getElementById('otpLogin');

      function activate(mode) {
        buttons.forEach(function (btn) {
          if (btn.getAttribute('data-mode') === mode) {
            btn.classList.add('active');
          } else {
            btn.classList.remove('active');
          }
        });
        if (legacyPanel && otpPanel) {
          if (mode === 'otp') {
            otpPanel.classList.add('active');
            legacyPanel.classList.remove('active');
          } else {
            legacyPanel.classList.add('active');
            otpPanel.classList.remove('active');
          }
        }
      }

      buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
          activate(btn.getAttribute('data-mode'));
        });
      });

      activate(<?= ($otpStep && $defaultMode === 'legacy') ? "'legacy'" : "'otp'" ?>);
    })();
  </script>
</body>

</html>
