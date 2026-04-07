<?php
session_start();
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header('location:../index.php');
    exit;
}

include __DIR__ . '/../include/config.php';
require_once dirname(__DIR__, 2) . '/membership/includes/member_id_card_render.php';
require_once dirname(__DIR__, 2) . '/membership/includes/send_membership_emails.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_certificate_pdf.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    $rsLatest = mysqli_query($conn, "SELECT id FROM memberships ORDER BY id DESC LIMIT 1");
    if ($rsLatest && mysqli_num_rows($rsLatest) > 0) {
        $rwLatest = mysqli_fetch_assoc($rsLatest);
        $id = (int) ($rwLatest['id'] ?? 0);
    }
}

$member = null;
if ($id > 0) {
    $rs = mysqli_query($conn, "SELECT * FROM memberships WHERE id=" . $id . " LIMIT 1");
    if ($rs && mysqli_num_rows($rs) > 0) {
        $member = mysqli_fetch_assoc($rs);
    }
}
if (!$member) {
    http_response_code(404);
    echo 'Member not found.';
    exit;
}

$host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
$scheme = $https ? 'https' : 'http';
$origin = $scheme . '://' . $host;
$isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
$baseUrl = $isLocal ? '/irme.in' : '';
$verifyUrl = $origin . $baseUrl . '/membership/verify.php?no=' . rawurlencode((string) ($member['membership_no'] ?? ''));
$qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' . rawurlencode($verifyUrl);

$root = dirname(__DIR__, 2);
$findFirst = static function (array $paths): string {
    foreach ($paths as $p) {
        if (is_file($p)) {
            return $p;
        }
    }
    return '';
};
$toWeb = static function (string $abs) use ($root, $baseUrl): string {
    if ($abs === '') {
        return '';
    }
    $rel = str_replace('\\', '/', str_replace($root, '', $abs));
    return $baseUrl . $rel;
};

$tarbiyatAbs = $findFirst([$root . '/membership/assets/certificate/Logos/Tarbiyat_Logo.png', $root . '/images/tarbiyat-logo.webp', $root . '/images/tarbiyat-logo.png']);
$councilAbs = $findFirst([$root . '/membership/assets/certificate/Logos/Certificate_IRME_Council_Logo.png', $root . '/images/logo.webp', $root . '/images/logo.png']);
$whoAbs = $findFirst([$root . '/membership/assets/certificate/Logos/W.H.O._Logo.png', $root . '/images/who-logo.webp', $root . '/images/who-logo.png']);
$photoDataUri = membership_member_photo_data_uri($conn, $member);

$card = [
    'member_name' => (string) ($member['full_name'] ?? 'Member'),
    'membership_no' => (string) ($member['membership_no'] ?? ''),
    'email' => (string) ($member['email'] ?? ''),
    'status' => ucfirst((string) ($member['membership_status'] ?? 'pending')),
    'valid_upto' => !empty($member['valid_until']) ? date('d-m-Y', strtotime((string) $member['valid_until'])) : 'Not available',
    'tarbiyat_logo_src' => $toWeb($tarbiyatAbs),
    'council_logo_src' => $toWeb($councilAbs),
    'who_logo_src' => $toWeb($whoAbs),
    'photo_src' => $photoDataUri ? $photoDataUri : '',
    'qr_src' => $qrUrl,
];

$dashboardCard = membership_render_member_id_card_html($card, ['mode' => 'dashboard', 'card_id' => 'dashboardCard', 'include_style' => true]);
$attachmentHtmlDoc = membership_build_member_id_card_html_for_mail($conn, $member, $verifyUrl);
$pdfBytes = membership_certificate_html_to_pdf_bytes($attachmentHtmlDoc);

if (isset($_GET['download']) && $_GET['download'] === 'pdf' && is_string($pdfBytes) && $pdfBytes !== '') {
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="IRME-Membership-ID-Card-' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string) ($member['membership_no'] ?? '')) . '.pdf"');
    echo $pdfBytes;
    exit;
}
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>ID Card Preview</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 16px; background: #f4f6fb; }
        .meta { margin-bottom: 14px; }
        .box { background: #fff; border: 1px solid #d7dfed; border-radius: 10px; padding: 14px; margin-bottom: 16px; }
        iframe { width: 100%; min-height: 520px; border: 1px solid #dce4f5; border-radius: 8px; background: #fff; }
        .btn { display: inline-block; margin-right: 8px; background: #0f4ea7; color: #fff; text-decoration: none; padding: 8px 12px; border-radius: 6px; }
    </style>
</head>
<body>
    <div class="meta">
        <strong>Member:</strong> <?= htmlspecialchars((string) ($member['full_name'] ?? '')) ?>
        &nbsp;|&nbsp;
        <strong>No:</strong> <?= htmlspecialchars((string) ($member['membership_no'] ?? '')) ?>
    </div>
    <div class="box">
        <h3>1) Dashboard Renderer (Shared Template)</h3>
        <?= $dashboardCard ?>
    </div>
    <div class="box">
        <h3>2) Attachment HTML (same shared template via mail helper)</h3>
        <iframe srcdoc="<?= htmlspecialchars($attachmentHtmlDoc, ENT_QUOTES, 'UTF-8') ?>"></iframe>
    </div>
    <div class="box">
        <h3>3) Attachment PDF Output</h3>
        <?php if (is_string($pdfBytes) && $pdfBytes !== ''): ?>
            <a class="btn" href="?id=<?= (int) $id ?>&download=pdf" target="_blank">Open Generated PDF</a>
            <span>PDF bytes: <?= (int) strlen($pdfBytes) ?></span>
        <?php else: ?>
            <span>PDF generation failed. Check PHP error log for [irme_membership_pdf].</span>
        <?php endif; ?>
    </div>
</body>
</html>
