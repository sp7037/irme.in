<?php 
include_once("include/config.php");
if (!empty($_SESSION['username'])) {
    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'member') {
        header("location:member_dashboard.php");
    } else {
        header("location:dashboard.php");
    }
    exit;
}

require_once dirname(__DIR__) . '/shop/includes/mail_config.php';
require_once dirname(__DIR__) . '/shop/includes/mailer.php';

function irme_login_user_by_email($conn, $emailLower)
{
    $result = [
        'student' => null,
        'member' => null
    ];

    $safeEmail = mysqli_real_escape_string($conn, $emailLower);

    $studentSql = "SELECT * FROM students WHERE LOWER(TRIM(email))='" . $safeEmail . "' AND status=1 ORDER BY id DESC LIMIT 1";
    $studentRs = mysqli_query($conn, $studentSql);
    if ($studentRs && mysqli_num_rows($studentRs) > 0) {
        $result['student'] = mysqli_fetch_array($studentRs, MYSQLI_ASSOC);
    }

    // Membership module may not exist in every local setup.
    $memberTableCheck = mysqli_query($conn, "SHOW TABLES LIKE 'memberships'");
    if ($memberTableCheck && mysqli_num_rows($memberTableCheck) > 0) {
        $memberSql = "SELECT * FROM memberships WHERE LOWER(TRIM(email))='" . $safeEmail . "' ORDER BY id DESC LIMIT 1";
        $memberRs = mysqli_query($conn, $memberSql);
        if ($memberRs && mysqli_num_rows($memberRs) > 0) {
            $result['member'] = mysqli_fetch_array($memberRs, MYSQLI_ASSOC);
        }
    }

    return $result;
}

function irme_send_login_otp($email, $otp)
{
    $subject = "IRME Login OTP";
    $body = '<p>Dear User,</p>'
        . '<p>Your IRME login OTP is:</p>'
        . '<p style="font-size:22px;font-weight:bold;letter-spacing:4px;">' . htmlspecialchars($otp) . '</p>'
        . '<p>This OTP will expire in 10 minutes.</p>'
        . '<p>If you did not request this, please ignore this email.</p>'
        . '<p>Regards,<br>IRME Institute</p>';

    return function_exists('shop_send_mail') ? shop_send_mail($email, 'IRME User', $subject, $body, null) : false;
}

$otpStep = isset($_SESSION['login_otp_email']) && !empty($_SESSION['login_otp_email']);
$defaultMode = 'otp';

if (isset($_POST['legacy_login'])) {
    $username = mysqli_real_escape_string($conn, trim((string)($_POST['username'] ?? '')));
    $userStrip = stripslashes($username);
    $pass = mysqli_real_escape_string($conn, trim((string)($_POST['password'] ?? '')));
    $passStrip = stripslashes($pass);

    if (empty($username)) {
        $msg = "Please Enter UserName / Registration Number";
    } elseif (empty($pass)) {
        $msg = "Please Enter Password";
    } else {
        $query = "select * from students where (username='" . $userStrip . "') and password='" . $passStrip . "' and status=1";
        $finalQuery = mysqli_query($conn, $query);
        $fetchData = mysqli_fetch_array($finalQuery, MYSQLI_ASSOC);
        $data = $finalQuery ? mysqli_num_rows($finalQuery) : 0;
        if ($data == 1) {
            $uid = $fetchData['id'];
            $_SESSION['userid'] = $uid;
            $_SESSION['username'] = $fetchData['username'];
            $_SESSION['name'] = $fetchData['fullname'] ?? $fetchData['name'];
            $_SESSION['active'] = $fetchData['active'] ?? 1;
            $_SESSION['user_role'] = 'student';
            $_SESSION['login_email'] = strtolower(trim((string)($fetchData['email'] ?? '')));
            header("location:dashboard.php");
            exit;
        } else {
            $msg = "Username or Password Invalid Or Not Active By Admin";
        }
    }
}

if (isset($_POST['send_otp'])) {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = "Please enter a valid email address.";
    } else {
        $matched = irme_login_user_by_email($conn, $email);
        if (empty($matched['student']) && empty($matched['member'])) {
            $msg = "No student or membership record found with this email.";
        } else {
            $otp = (string) random_int(100000, 999999);
            $_SESSION['login_otp_email'] = $email;
            $_SESSION['login_otp_hash'] = password_hash($otp, PASSWORD_DEFAULT);
            $_SESSION['login_otp_expiry'] = time() + 600;
            $_SESSION['login_otp_student_exists'] = !empty($matched['student']) ? 1 : 0;
            $_SESSION['login_otp_member_exists'] = !empty($matched['member']) ? 1 : 0;

            if (irme_send_login_otp($email, $otp)) {
                $otpStep = true;
                $success = "OTP sent to your email. Please enter it below.";
            } else {
                $msg = "Unable to send OTP right now. Please try again.";
            }
        }
    }
}

if (isset($_POST['verify_otp'])) {
    $otpInput = preg_replace('/\D/', '', (string)($_POST['otp'] ?? ''));
    $sessionEmail = strtolower(trim((string)($_SESSION['login_otp_email'] ?? '')));
    $emailInput = strtolower(trim((string)($_POST['email_verify'] ?? '')));
    $expiry = (int)($_SESSION['login_otp_expiry'] ?? 0);
    $hash = (string)($_SESSION['login_otp_hash'] ?? '');

    if ($sessionEmail === '' || $emailInput === '' || $sessionEmail !== $emailInput) {
        $msg = "Email mismatch. Please request OTP again.";
    } elseif ($expiry < time()) {
        $msg = "OTP expired. Please request a new OTP.";
        unset($_SESSION['login_otp_email'], $_SESSION['login_otp_hash'], $_SESSION['login_otp_expiry'], $_SESSION['login_otp_student_exists'], $_SESSION['login_otp_member_exists']);
        $otpStep = false;
    } elseif (strlen($otpInput) !== 6 || $hash === '' || !password_verify($otpInput, $hash)) {
        $msg = "Invalid OTP. Please try again.";
        $otpStep = true;
    } else {
        $matched = irme_login_user_by_email($conn, $emailInput);
        $student = $matched['student'];
        $member = $matched['member'];

        unset($_SESSION['login_otp_email'], $_SESSION['login_otp_hash'], $_SESSION['login_otp_expiry'], $_SESSION['login_otp_student_exists'], $_SESSION['login_otp_member_exists']);

        $hasIssuedRegNo = false;
        if (!empty($student) && isset($student['username'])) {
            $hasIssuedRegNo = preg_match('/^IRME[0-9]{9}$/i', (string)$student['username']) === 1;
        }

        // Local compatibility: if active student record exists, allow login.
        // has_issued_regno keeps your future dashboard gating possible.
        if (!empty($student)) {
            $_SESSION['userid'] = (int)$student['id'];
            $_SESSION['username'] = $student['username'];
            $_SESSION['name'] = $student['fullname'] ?? $student['name'];
            $_SESSION['active'] = $student['active'] ?? 1;
            $_SESSION['user_role'] = 'student';
            $_SESSION['login_email'] = $emailInput;
            $_SESSION['has_issued_regno'] = $hasIssuedRegNo ? 1 : 0;
            header("location:dashboard.php");
            exit;
        }

        if (!empty($member)) {
            $_SESSION['userid'] = 0;
            $_SESSION['username'] = $member['membership_no'] ?? $emailInput;
            $_SESSION['name'] = $member['full_name'] ?? 'Member';
            $_SESSION['active'] = 1;
            $_SESSION['user_role'] = 'member';
            $_SESSION['login_email'] = $emailInput;
            $_SESSION['membership_id'] = (int)$member['id'];
            $_SESSION['membership_no'] = (string)($member['membership_no'] ?? '');
            header("location:member_dashboard.php");
            exit;
        }

        $msg = "Login failed. Your account data is not eligible yet.";
        $otpStep = false;
    }
}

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
                <p class="brand-sub">Secure access for students and members from one place.</p>
                <ul class="brand-list">
                  <li>Login using username and password</li>
                  <li>Login using email OTP verification</li>
                  <li>Role-based access after sign-in</li>
                </ul>
              </div>
              <div class="col-lg-7 login-pane">
                <div class="login-inner">
                <div class="text-center login-head">
                  <h1 class="h4 text-dark mb-1">Student & Member Login</h1>
                  <p class="text-muted mb-0">Choose login method</p>
                </div>

                <div class="mode-switch" id="loginModeSwitch">
                  <button type="button" class="mode-btn <?= ($otpStep || $defaultMode === 'otp') ? '' : 'active' ?>" data-mode="legacy">Username Password</button>
                  <button type="button" class="mode-btn <?= ($otpStep || $defaultMode === 'otp') ? 'active' : '' ?>" data-mode="otp">Email OTP</button>
                </div>

                <div id="legacyLogin" class="login-mode <?= ($otpStep || $defaultMode === 'otp') ? '' : 'active' ?>">
                  <p class="panel-note">Use your existing student username/registration number and password.</p>
                    <form method="post">
                      <div class="form-group">
                        <input type="text" class="form-control" id="username" name="username" placeholder="Enter Username / IRME Registration No">
                      </div>
                      <div class="form-group">
                        <input type="password" class="form-control" id="password" name="password" placeholder="Enter Password">
                      </div>
                      <div class="form-group mb-2">
                        <input type="submit" name="legacy_login" value="Login" class="btn btn-primary btn-block">
                      </div>
                    </form>
                    <div class="text-center login-actions mb-3">
                      <a class="small-link" href="forget.php">Forgot Password?</a>
                    </div>
                </div>

                <div id="otpLogin" class="login-mode <?= ($otpStep || $defaultMode === 'otp') ? 'active' : '' ?>">
                    <p class="panel-note">Enter your registered email, receive OTP, and sign in securely.</p>
                    <form method="post">
                      <?php if (!$otpStep) { ?>
                        <div class="form-group">
                          <input type="email" class="form-control" id="email" name="email" placeholder="Enter Registered Email" required>
                        </div>
                        <div class="form-group mb-2">
                          <input type="submit" name="send_otp" value="Send OTP" class="btn btn-success btn-block">
                        </div>
                      <?php } else { ?>
                        <div class="form-group">
                          <input type="email" class="form-control" id="email_verify" name="email_verify" value="<?= htmlspecialchars($_SESSION['login_otp_email']); ?>" readonly>
                        </div>
                        <div class="form-group">
                          <input type="text" maxlength="6" class="form-control" id="otp" name="otp" placeholder="Enter 6-digit OTP" required>
                        </div>
                        <div class="form-group mb-2">
                          <input type="submit" name="verify_otp" value="Verify OTP & Login" class="btn btn-success btn-block">
                        </div>
                      <?php } ?>
                    </form>
                </div>

                <hr>
                <div class="text-center home-link-wrap">
                  <a class="small-link" href="../">Home</a>
                </div>
                <div class="status-wrap">
                  <?php if(isset($success)){?><span class="status-success"><?=$success;?></span><?php }?>
                  <?php if(isset($msg)){?><span class="status-error"><?=$msg;?></span><?php }?>
                </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!-- Login Content -->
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

      activate(<?= ($otpStep || $defaultMode === 'otp') ? "'otp'" : "'legacy'" ?>);
    })();
  </script>
</body>

</html>