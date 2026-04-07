<?php
ob_start();
include_once("include/config.php");
require_once dirname(__DIR__) . '/membership/includes/member_id_card_render.php';

if (empty($_SESSION['username']) || (($_SESSION['user_role'] ?? '') !== 'member')) {
    header("location:index.php");
    exit;
}

$membershipId = (int) ($_SESSION['membership_id'] ?? 0);
$loginEmail = strtolower(trim((string) ($_SESSION['login_email'] ?? '')));

$member = null;
if ($membershipId > 0) {
    $memberRs = mysqli_query($conn, "SELECT * FROM memberships WHERE id=" . $membershipId . " LIMIT 1");
    if ($memberRs && mysqli_num_rows($memberRs) > 0) {
        $member = mysqli_fetch_array($memberRs, MYSQLI_ASSOC);
    }
}

if (empty($member) && $loginEmail !== '') {
    $safeEmail = mysqli_real_escape_string($conn, $loginEmail);
    $memberRs = mysqli_query($conn, "SELECT * FROM memberships WHERE LOWER(TRIM(email))='" . $safeEmail . "' ORDER BY id DESC LIMIT 1");
    if ($memberRs && mysqli_num_rows($memberRs) > 0) {
        $member = mysqli_fetch_array($memberRs, MYSQLI_ASSOC);
        $_SESSION['membership_id'] = (int) $member['id'];
        $_SESSION['membership_no'] = (string) ($member['membership_no'] ?? '');
    }
}

if (!$member) {
    header("location:logout.php");
    exit;
}

$safeEmail = mysqli_real_escape_string($conn, $loginEmail);
$studentRow = null;
$studentRs = mysqli_query(
    $conn,
    "SELECT id, photo FROM students WHERE LOWER(TRIM(email))='" . $safeEmail . "' ORDER BY id DESC LIMIT 1"
);
if ($studentRs && mysqli_num_rows($studentRs) > 0) {
    $studentRow = mysqli_fetch_array($studentRs, MYSQLI_ASSOC);
}
$studentPhotoAvailable = !empty($studentRow['photo']);
$studentPhotoPath = $studentPhotoAvailable ? "../simg/header/" . $studentRow['photo'] : '';

$membershipNo = (string) ($member['membership_no'] ?? ($_SESSION['membership_no'] ?? ''));
$validUntilRaw = (string) ($member['valid_until'] ?? '');
$validUntil = $validUntilRaw !== '' ? date('d-m-Y', strtotime($validUntilRaw)) : 'Not available';
$memberName = (string) ($member['full_name'] ?? ($_SESSION['name'] ?? 'Member'));
$memberStatus = ucfirst((string) ($member['membership_status'] ?? 'pending'));

if (!isset($BASE_URL)) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
    $BASE_URL = $isLocal ? '/irme.in' : '';
}

$pageTitle = 'Member Dashboard | IRME';
$tarbiyatLogoCandidates = [
    dirname(__DIR__) . '/membership/assets/certificate/Logos/Tarbiyat_Logo.png',
    dirname(__DIR__) . '/images/tarbiyat-logo.webp',
    dirname(__DIR__) . '/images/tarbiyat-logo.png',
];
$councilLogoCandidates = [
    dirname(__DIR__) . '/membership/assets/certificate/Logos/Certificate_IRME_Council_Logo.png',
    dirname(__DIR__) . '/images/logo.webp',
    dirname(__DIR__) . '/images/logo.png',
];
$whoLogoCandidates = [
    dirname(__DIR__) . '/membership/assets/certificate/Logos/W.H.O._Logo.png',
    dirname(__DIR__) . '/images/who-logo.webp',
    dirname(__DIR__) . '/images/who-logo.png',
];

$tarbiyatLogo = $BASE_URL . '/images/tarbiyat-logo.webp';
foreach ($tarbiyatLogoCandidates as $abs) {
    if (is_file($abs)) {
        $tarbiyatLogo = $BASE_URL . str_replace('\\', '/', str_replace(dirname(__DIR__), '', $abs));
        break;
    }
}

$councilLogo = $BASE_URL . '/images/logo.webp';
foreach ($councilLogoCandidates as $abs) {
    if (is_file($abs)) {
        $councilLogo = $BASE_URL . str_replace('\\', '/', str_replace(dirname(__DIR__), '', $abs));
        break;
    }
}

$whoLogo = $BASE_URL . '/images/who-logo.webp';
foreach ($whoLogoCandidates as $abs) {
    if (is_file($abs)) {
        $whoLogo = $BASE_URL . str_replace('\\', '/', str_replace(dirname(__DIR__), '', $abs));
        break;
    }
}

$uploadMessage = '';
$uploadError = '';

$memberPhotoDirFs = dirname(__DIR__) . '/membership/uploads/photos';
$memberPhotoPrefix = 'membership_' . (int) $member['id'];
$memberPhotoWebPath = '';
$memberPhotoFsPath = '';
$allowedExts = ['jpg', 'jpeg', 'png', 'webp'];

if (!is_dir($memberPhotoDirFs)) {
    @mkdir($memberPhotoDirFs, 0755, true);
}

foreach ($allowedExts as $ext) {
    $candidateFs = $memberPhotoDirFs . '/' . $memberPhotoPrefix . '.' . $ext;
    if (is_file($candidateFs)) {
        $memberPhotoFsPath = $candidateFs;
        $memberPhotoWebPath = $BASE_URL . '/membership/uploads/photos/' . $memberPhotoPrefix . '.' . $ext;
        break;
    }
}

if (isset($_POST['upload_member_photo'])) {
    if (!isset($_FILES['member_photo']) || !is_array($_FILES['member_photo'])) {
        $uploadError = 'Please choose an image file.';
    } else {
        $f = $_FILES['member_photo'];
        $name = (string) ($f['name'] ?? '');
        $tmp = (string) ($f['tmp_name'] ?? '');
        $size = (int) ($f['size'] ?? 0);
        $err = (int) ($f['error'] ?? UPLOAD_ERR_NO_FILE);
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        if ($err !== UPLOAD_ERR_OK) {
            $uploadError = 'Upload failed. Please try again.';
        } elseif (!in_array($ext, $allowedExts, true)) {
            $uploadError = 'Only JPG, JPEG, PNG, WEBP files are allowed.';
        } elseif ($size <= 0 || $size > (2 * 1024 * 1024)) {
            $uploadError = 'Maximum file size is 2 MB.';
        } elseif (!is_uploaded_file($tmp)) {
            $uploadError = 'Invalid uploaded file.';
        } else {
            // Remove older photo files for this member first.
            foreach ($allowedExts as $oldExt) {
                $oldFs = $memberPhotoDirFs . '/' . $memberPhotoPrefix . '.' . $oldExt;
                if (is_file($oldFs)) {
                    @unlink($oldFs);
                }
            }
            $targetFs = $memberPhotoDirFs . '/' . $memberPhotoPrefix . '.' . $ext;
            if (@move_uploaded_file($tmp, $targetFs)) {
                $memberPhotoFsPath = $targetFs;
                $memberPhotoWebPath = $BASE_URL . '/membership/uploads/photos/' . $memberPhotoPrefix . '.' . $ext . '?v=' . time();
                $uploadMessage = 'Member photo uploaded successfully.';
            } else {
                $uploadError = 'Unable to save uploaded photo.';
            }
        }
    }
}

$effectivePhotoPath = $memberPhotoWebPath !== '' ? $memberPhotoWebPath : $studentPhotoPath;
$effectivePhotoAvailable = $effectivePhotoPath !== '';
$studentPhotoFile = !empty($studentRow['photo']) ? (string) $studentRow['photo'] : '';

$scheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')) ? 'https' : 'http';
$host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
$origin = $scheme . '://' . $host;
$verifyUrl = $origin . $BASE_URL . '/membership/verify.php?no=' . rawurlencode($membershipNo);
$qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' . rawurlencode($verifyUrl);

$cardDataDashboard = [
    'member_name' => $memberName,
    'membership_no' => $membershipNo,
    'email' => $loginEmail,
    'status' => $memberStatus,
    'valid_upto' => $validUntil,
    'tarbiyat_logo_src' => $tarbiyatLogo,
    'council_logo_src' => $councilLogo,
    'who_logo_src' => $whoLogo,
    'photo_src' => $effectivePhotoAvailable ? $effectivePhotoPath : '',
    'qr_src' => $qrUrl,
];
$memberIdCardPrintDocumentHtml = membership_render_member_id_card_document($cardDataDashboard, ['mode' => 'dashboard', 'card_id' => 'memberIdCardPrint']);

$idCardMailMessage = '';
$idCardMailError = '';
if (isset($_POST['send_id_card_email'])) {
    if (!$effectivePhotoAvailable) {
        $idCardMailError = 'Please upload photo first. I.D. card email requires a member photo.';
    } else {
        require_once dirname(__DIR__) . '/shop/includes/mail_config.php';
        require_once dirname(__DIR__) . '/shop/includes/mailer.php';
        require_once dirname(__DIR__) . '/membership/includes/membership_certificate_pdf.php';

        $emailTo = trim($loginEmail);
        if (!filter_var($emailTo, FILTER_VALIDATE_EMAIL)) {
            $idCardMailError = 'Member email is invalid.';
        } elseif (!function_exists('shop_send_mail_with_attachments')) {
            $idCardMailError = 'Mailer not available on this server.';
        } else {
            $cardPhoto = $memberPhotoWebPath !== ''
                ? ($origin . preg_replace('/\?.*$/', '', $memberPhotoWebPath))
                : ($origin . '/simg/header/' . rawurlencode($studentPhotoFile));
            $cardDataMail = $cardDataDashboard;
            $cardDataMail['photo_src'] = $cardPhoto;
            $idCardHtml = membership_render_member_id_card_document($cardDataMail, ['mode' => 'email_attachment', 'card_id' => 'memberIdCardMail']);

            $attachments = [];
            $pdfBytes = membership_certificate_html_to_pdf_bytes($idCardHtml);
            if ($pdfBytes !== null) {
                $attachments[] = [
                    'name' => 'IRME-Membership-ID-Card-' . preg_replace('/[^A-Za-z0-9_-]/', '_', $membershipNo) . '.pdf',
                    'string' => $pdfBytes,
                    'mime' => 'application/pdf'
                ];
            } else {
                $attachments[] = [
                    'name' => 'IRME-Membership-ID-Card-' . preg_replace('/[^A-Za-z0-9_-]/', '_', $membershipNo) . '.html',
                    'string' => $idCardHtml,
                    'mime' => 'text/html'
                ];
            }

            $mailBody = '<p>Dear ' . htmlspecialchars($memberName, ENT_QUOTES, 'UTF-8') . ',</p>'
                . '<p>Your Membership I.D. Card is attached.</p>'
                . '<p>Verification link: <a href="' . htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8') . '</a></p>'
                . '<p>Regards,<br>IRME Institute</p>';
            $sent = shop_send_mail_with_attachments(
                $emailTo,
                $memberName,
                'IRME Membership I.D. Card - ' . $membershipNo,
                $mailBody,
                null,
                $attachments
            );
            if ($sent) {
                $idCardMailMessage = 'Membership I.D. card sent to your email successfully.';
            } else {
                $idCardMailError = 'Could not send email right now. Please try again.';
            }
        }
    }
}

include dirname(__DIR__) . '/include/head.php';
include dirname(__DIR__) . '/include/header.php';
?>

<div class="container py-5">
    <div class="row mb-4">
        <div class="col-lg-8">
            <h2 class="mb-1 text-primary">Council Member Dashboard</h2>
            <p class="text-muted mb-0">Welcome, <?= htmlspecialchars($memberName) ?>. Manage your membership profile, renewal and member resources.</p>
        </div>
        <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
            <a href="logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-primary mb-3">Member Profile</h6>
                    <p class="mb-1"><strong>Name:</strong> <?= htmlspecialchars($memberName); ?></p>
                    <p class="mb-1"><strong>Email:</strong> <?= htmlspecialchars($loginEmail); ?></p>
                    <p class="mb-1"><strong>Membership No:</strong> <?= htmlspecialchars($membershipNo); ?></p>
                    <p class="mb-1"><strong>Status:</strong> <?= htmlspecialchars($memberStatus); ?></p>
                    <p class="mb-0"><strong>Validity:</strong> <?= htmlspecialchars($validUntil); ?></p>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h6 class="text-primary mb-3">Member Services</h6>
                    <div class="row g-2">
                        <div class="col-md-6"><a class="btn btn-light border service-btn w-100" href="<?= htmlspecialchars($BASE_URL) ?>/membership/member-access.php">Member Updates Access</a></div>
                        <div class="col-md-6"><a class="btn btn-light border service-btn w-100" href="<?= htmlspecialchars($BASE_URL) ?>/membership/renew.php">Renew Membership</a></div>
                        <div class="col-md-6"><a class="btn btn-light border service-btn w-100" href="<?= htmlspecialchars($BASE_URL) ?>/membership/verify.php?no=<?= urlencode($membershipNo); ?>">View Membership Status</a></div>
                        <div class="col-md-6"><a class="btn btn-light border service-btn w-100" href="<?= htmlspecialchars($BASE_URL) ?>/membership/verify.php?notice=certificate">Membership Certificate Info</a></div>
                    </div>
                    <?php if (!$effectivePhotoAvailable): ?>
                    <div class="alert alert-info mt-3 mb-0">
                        <strong>ID card photo requirement:</strong>
                        <?php if (!$effectivePhotoAvailable): ?>
                            Photo is mandatory to generate Membership I.D. card.
                            <?php if (!empty($studentRow['id'])): ?>
                                <a href="profile.php" class="alert-link">Upload photo now</a>.
                            <?php else: ?>
                                Please contact support to add your profile photo.
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <form method="post" enctype="multipart/form-data" class="mt-3">
                        <label class="small mb-1"><strong>Upload Member Photo (for Membership I.D. card)</strong></label>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <input type="file" name="member_photo" class="form-control form-control-sm me-2 mb-2" accept=".jpg,.jpeg,.png,.webp" style="max-width:280px;">
                            <button type="submit" name="upload_member_photo" class="btn btn-primary btn-sm mb-2">Upload Photo</button>
                        </div>
                        <div class="small text-muted">Allowed: JPG, JPEG, PNG, WEBP. Max size: 2 MB.</div>
                        <?php if ($uploadMessage !== ''): ?><div class="small text-success mt-1"><?= htmlspecialchars($uploadMessage) ?></div><?php endif; ?>
                        <?php if ($uploadError !== ''): ?><div class="small text-danger mt-1"><?= htmlspecialchars($uploadError) ?></div><?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                        <h5 class="mb-2 mb-md-0 text-primary">Membership I.D. Card</h5>
                        <?php if ($effectivePhotoAvailable) { ?>
                        <div class="d-flex align-items-center">
                                <button class="btn btn-primary btn-sm me-2" onclick="printMemberIdCard();">Print I.D. Card</button>
                            </div>
                        <?php } ?>
                    </div>

                    <?= membership_render_member_id_card_html($cardDataDashboard, ['mode' => 'dashboard', 'card_id' => 'memberIdCard', 'include_style' => true]); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .service-btn { text-align: left; font-weight: 600; }
    .service-btn:hover { background: #f1f6ff; border-color: #9ec2ff; }
    @media (max-width: 768px) {
        .member-id-body { flex-direction: column; }
        .id-photo-box { width: 100%; min-height: 260px; }
    }
    @media print {
        header, footer, .btn, .alert, .text-muted, .service-btn, .gov-topbar, .gov-navbar { display: none !important; }
        .member-id-card { border-color: #888; box-shadow: none; }
    }
</style>

<script>
function printMemberIdCard() {
    var printHtml = <?= json_encode($memberIdCardPrintDocumentHtml, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    var w = window.open('', '_blank', 'width=1100,height=800');
    if (!w) return;
    w.document.write(printHtml);
    w.document.close();
    w.focus();
    setTimeout(function() { w.print(); }, 300);
}
</script>

<?php include dirname(__DIR__) . '/include/footer.php'; ?>
