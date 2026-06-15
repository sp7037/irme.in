<?php
/**
 * Membership certificate: eligibility, HTML build, disk persistence, optional certificate_no column.
 * Required by admin detail, verify-payment, renewal_helpers, and send_membership_emails.
 */
if (defined('IRME_MEMBERSHIP_CERTIFICATE_HELPERS')) {
    return;
}
define('IRME_MEMBERSHIP_CERTIFICATE_HELPERS', true);

require_once __DIR__ . '/membership_constants.php';
require_once __DIR__ . '/membership_rights.php';

/**
 * Branding JPGs under membership/assets/certificate/ (registration-style banners).
 * Not used for membership certificates — kept for reference / other products.
 *
 * @return array{header:?string,footer:?string}
 */
function membership_certificate_branding_paths(): array
{
    $root = dirname(__DIR__, 2);
    $base = $root . '/membership/assets/certificate';
    $header = $base . '/IRME_membership_certificate-header.jpg';
    $footer = $base . '/IRME_membership_certificate-footer.jpg';

    return [
        'header' => is_file($header) ? $header : null,
        'footer' => is_file($footer) ? $footer : null,
    ];
}

/**
 * First existing file path from ordered candidates (membership certificate logos).
 */
function membership_certificate_first_existing_path(array $paths): ?string
{
    foreach ($paths as $p) {
        if (is_string($p) && $p !== '' && is_file($p) && is_readable($p)) {
            return $p;
        }
    }

    return null;
}

/** Council title shown in membership certificate header (centre, large bold). */
function membership_certificate_council_title_html(): string
{
    return 'All India Paramedical Council (IRME)';
}

/**
 * Membership certificate header: side logos from certificate/Logos + council title (large bold) + "Membership Certificate" badge.
 * Does not use registration-certificate JPG banners.
 */
function membership_certificate_build_membership_header_block(bool $forPdf, bool $compactFonts): string
{
    $root = dirname(__DIR__, 2);
    $base = $root . '/membership/assets/certificate/Logos';

    $leftPath = membership_certificate_first_existing_path([
        $base . '/Tarbiyat_Logo.png',
        $base . '/irme_institute_logo.png',
        $base . '/irme_logo.png',
        $base . '/Certificate_IRME_Council_Logo.png',
    ]);
    $rightPath = membership_certificate_first_existing_path([
        $base . '/Certificate_IRME_Council_Logo.png',
        $base . '/irme_logo.png',
        $base . '/irme_institute_logo.png',
        $base . '/Tarbiyat_Logo.png',
    ]);

    if ($leftPath !== null && $rightPath !== null && $leftPath === $rightPath) {
        $rightPath = membership_certificate_first_existing_path([
            $base . '/irme_logo.png',
            $base . '/irme_institute_logo.png',
            $base . '/W.H.O._Logo.png',
        ]);
        if ($rightPath === $leftPath) {
            $rightPath = null;
        }
    }

    $leftUri = $leftPath ? membership_cert_local_file_to_data_uri($leftPath) : null;
    $rightUri = $rightPath ? membership_cert_local_file_to_data_uri($rightPath) : null;

    $logoMaxH = $forPdf ? ($compactFonts ? '64px' : '72px') : '80px';
    $badgeFs = $compactFonts ? '17px' : '20px';
    $councilFs = $compactFonts ? '16px' : '19px';
    $councilTitleEsc = htmlspecialchars(membership_certificate_council_title_html(), ENT_QUOTES, 'UTF-8');

    $leftCell = $leftUri
        ? '<img src="' . htmlspecialchars($leftUri, ENT_QUOTES, 'UTF-8') . '" alt="" style="max-height:' . $logoMaxH . ';max-width:100%;height:auto;display:block;margin:0 auto;">'
        : '&nbsp;';
    $rightCell = $rightUri
        ? '<img src="' . htmlspecialchars($rightUri, ENT_QUOTES, 'UTF-8') . '" alt="" style="max-height:' . $logoMaxH . ';max-width:100%;height:auto;display:block;margin:0 auto;">'
        : '&nbsp;';

    return '<div class="cert-mem-header">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;width:100%;">'
        . '<tr>'
        . '<td class="logo-cell" style="width:26%;text-align:center;vertical-align:middle;padding:4px;">' . $leftCell . '</td>'
        . '<td class="cert-mem-center" style="width:48%;text-align:center;vertical-align:middle;padding:6px 10px;">'
        . '<div class="cert-council-title" style="font-size:' . $councilFs . ';font-weight:700;color:#0c2a4a;letter-spacing:.04em;line-height:1.25;">' . $councilTitleEsc . '</div>'
        . '<div style="margin-top:10px;"><span class="cert-mem-badge" style="display:inline-block;padding:10px 22px;background:#1a365d;color:#ffffff;border-radius:8px;font-size:' . $badgeFs . ';font-weight:bold;letter-spacing:0.04em;">Membership Certificate</span></div>'
        . '<div style="margin-top:8px;font-size:13px;color:#475569;line-height:1.35;">Professional membership — CMS ED context</div>'
        . '</td>'
        . '<td class="logo-cell" style="width:26%;text-align:center;vertical-align:middle;padding:4px;">' . $rightCell . '</td>'
        . '</tr></table></div>';
}

/**
 * Footer row: WHO emblem (left), digitally signed notice (centre), registrar block (right).
 */
function membership_certificate_build_membership_footer_block(bool $forPdf, bool $compactFonts): string
{
    $root = dirname(__DIR__, 2);
    $base = $root . '/membership/assets/certificate/Logos';
    $whoPath = membership_certificate_first_existing_path([
        $base . '/W.H.O._Logo.png',
        $base . '/who-logo.png',
        $root . '/images/who-logo.webp',
        $root . '/images/who-logo.png',
    ]);
    $whoUri = $whoPath ? membership_cert_local_file_to_data_uri($whoPath) : null;
    $whoH = $forPdf ? ($compactFonts ? '44px' : '52px') : '56px';

    $whoCell = $whoUri
        ? '<img src="' . htmlspecialchars($whoUri, ENT_QUOTES, 'UTF-8') . '" alt="WHO" style="max-height:' . $whoH . ';max-width:100%;height:auto;display:block;">'
        : '<span style="font-size:10px;color:#94a3b8;">&nbsp;</span>';

    $midFs = $compactFonts ? '10px' : '11px';
    $sigFs = $compactFonts ? '11px' : '12px';

    return '<div class="cert-mem-footer-sign" style="margin-top:22px;padding-top:14px;border-top:1px solid #cbd5e1;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;width:100%;">'
        . '<tr>'
        . '<td style="width:28%;vertical-align:bottom;padding:4px 8px 4px 0;">' . $whoCell . '</td>'
        . '<td style="width:44%;vertical-align:middle;text-align:center;padding:4px 6px;font-size:' . $midFs . ';color:#475569;line-height:1.4;">'
        . '<strong style="color:#334155;">Digitally signed file</strong><br>'
        . '<span style="color:#64748b;">Generated electronically — valid membership record issued through IRME Institute systems.</span>'
        . '</td>'
        . '<td style="width:28%;vertical-align:bottom;text-align:right;padding:4px 0 4px 8px;font-size:' . $sigFs . ';color:#0f172a;line-height:1.35;">'
        . '<div style="border-bottom:1px solid #334155;width:100%;min-width:120px;margin:0 0 4px 0;padding-bottom:2px;">&nbsp;</div>'
        . '<div style="font-weight:700;">Registrar</div>'
        . '<div style="font-size:10px;color:#475569;margin-top:2px;">All India Paramedical Council (IRME)</div>'
        . '</td>'
        . '</tr></table></div>';
}

function membership_cert_local_file_to_data_uri(?string $absPath): ?string
{
    if ($absPath === null || $absPath === '' || !is_file($absPath) || !is_readable($absPath)) {
        return null;
    }
    $bytes = @file_get_contents($absPath);
    if (!is_string($bytes) || $bytes === '') {
        return null;
    }
    $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
    $mime = 'image/jpeg';
    if ($ext === 'png') {
        $mime = 'image/png';
    } elseif ($ext === 'webp') {
        $mime = 'image/webp';
    }

    return 'data:' . $mime . ';base64,' . base64_encode($bytes);
}

/** True when memberships.certificate_no exists (optional migration). */
function membership_schema_has_certificate_no($conn): bool
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $cache = false;
    if (!$conn) {
        return false;
    }
    $r = @mysqli_query($conn, "SHOW COLUMNS FROM memberships LIKE 'certificate_no'");
    $cache = (bool) ($r && mysqli_num_rows($r) > 0);

    return $cache;
}

/**
 * Allocate a unique certificate_no (when column exists).
 */
function membership_certificate_new_unique_value($conn): string
{
    if (!$conn) {
        return 'IRME-CERT-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
    }
    for ($i = 0; $i < 30; $i++) {
        $candidate = 'IRME-CERT-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $e = mysqli_real_escape_string($conn, $candidate);
        $r = mysqli_query($conn, "SELECT 1 FROM memberships WHERE certificate_no='$e' LIMIT 1");
        if ($r && !mysqli_fetch_row($r)) {
            return $candidate;
        }
    }

    return 'IRME-CERT-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(6)));
}

/**
 * Same rules as admin “Generate certificate” and paid email attachments.
 */
function membership_certificate_eligible(array $m): bool
{
    if (membership_rights_suspended($m)) {
        return false;
    }
    if (($m['payment_status'] ?? '') !== 'paid' || ($m['application_status'] ?? '') !== 'approved') {
        return false;
    }
    $ms = strtolower(trim((string) ($m['membership_status'] ?? '')));
    if ($ms === 'cancelled') {
        return false;
    }
    $vu = trim((string) ($m['valid_until'] ?? ''));
    if ($vu === '' || $vu < date('Y-m-d')) {
        return false;
    }
    $mode = (string) ($m['certificate_issue_mode'] ?? 'instant');
    if ($mode === 'on_renewal') {
        return false;
    }

    return true;
}

/**
 * Printable / PDF-friendly membership certificate HTML.
 *
 * @param mixed $conn mysqli|null
 */
function membership_build_certificate_html(array $m, bool $forPdf, bool $compactFonts, $conn): string
{
    $name = htmlspecialchars((string) ($m['full_name'] ?? 'Member'), ENT_QUOTES, 'UTF-8');
    $mno = htmlspecialchars((string) ($m['membership_no'] ?? ''), ENT_QUOTES, 'UTF-8');
    $cno = '';
    if (!empty($m['certificate_no'])) {
        $cno = htmlspecialchars((string) $m['certificate_no'], ENT_QUOTES, 'UTF-8');
    }
    $course = htmlspecialchars((string) ($m['course_name'] ?? MEMBERSHIP_DEFAULT_COURSE), ENT_QUOTES, 'UTF-8');
    $inst = htmlspecialchars((string) ($m['institute_name'] ?? MEMBERSHIP_DEFAULT_INSTITUTE), ENT_QUOTES, 'UTF-8');
    $council = htmlspecialchars((string) ($m['council_name'] ?? MEMBERSHIP_DEFAULT_COUNCIL), ENT_QUOTES, 'UTF-8');
    $vf = !empty($m['valid_from']) ? date('d-m-Y', strtotime((string) $m['valid_from'])) : '—';
    $vu = !empty($m['valid_until']) ? date('d-m-Y', strtotime((string) $m['valid_until'])) : '—';

    $fs = $compactFonts ? '12px' : '14px';
    $pad = $forPdf ? '18px 22px' : '24px 28px';

    // Membership certificate: logos + council title (centre) + badge; footer WHO / digital sign / registrar.
    $headerBlock = membership_certificate_build_membership_header_block($forPdf, $compactFonts);
    $footerBlock = membership_certificate_build_membership_footer_block($forPdf, $compactFonts)
        . '<div class="cert-foot-note">This membership is an association / professional development record. It does not substitute statutory registration, licensure, or specialist supervision where applicable.</div>';

    $certLine = $cno !== ''
        ? '<p class="meta"><strong>Certificate no.:</strong> ' . $cno . '</p>'
        : '<p class="meta"><strong>Membership no.:</strong> ' . $mno . '</p>';

    return '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>IRME Membership</title><style>
body{margin:0;padding:0;background:#f1f5f9;font-family:Georgia,Times,serif;color:#0f172a;}
.wrap{max-width:720px;margin:0 auto;background:#fff;min-height:100vh;box-sizing:border-box;padding:' . $pad . ';}
.cert-mem-header{border:1px solid #cbd5e1;border-radius:8px;background:#f8fafc;padding:10px 8px;margin-bottom:18px;}
.body-text{font-size:' . $fs . ';line-height:1.55;margin:14px 0;}
.meta{font-size:' . $fs . ';margin:8px 0;}
.grid{border-collapse:collapse;width:100%;margin:16px 0;font-size:' . $fs . ';}
.grid td{padding:8px 10px;border:1px solid #e2e8f0;vertical-align:top;}
.grid td.k{width:38%;background:#f8fafc;font-weight:600;color:#334155;}
.cert-foot-note{font-size:11px;line-height:1.45;color:#64748b;margin-top:20px;text-align:center;}
</style></head><body><div class="wrap">'
        . $headerBlock
        . '<p class="body-text">This is to certify that <strong>' . $name . '</strong> is recorded as a member of IRME Institute in association with the council named below, subject to the validity period stated.</p>'
        . $certLine
        . '<table class="grid" role="presentation">'
        . '<tr><td class="k">Membership number</td><td>' . $mno . '</td></tr>'
        . '<tr><td class="k">Course</td><td>' . $course . '</td></tr>'
        . '<tr><td class="k">Institute</td><td>' . $inst . '</td></tr>'
        . '<tr><td class="k">Council</td><td>' . $council . '</td></tr>'
        . '<tr><td class="k">Valid from</td><td>' . htmlspecialchars($vf, ENT_QUOTES, 'UTF-8') . '</td></tr>'
        . '<tr><td class="k">Valid until</td><td>' . htmlspecialchars($vu, ENT_QUOTES, 'UTF-8') . '</td></tr>'
        . '</table>'
        . '<p class="body-text" style="font-size:12px;color:#475569;">IRME membership supports association, updates, and records — it is not a substitute for statutory qualification, licensure, or specialist supervision.</p>'
        . $footerBlock
        . '</div></body></html>';
}

/**
 * Save certificate HTML to disk; set memberships.certificate_path (relative to site root).
 *
 * @return string|null Relative path like membership/uploads/certificates/membership_123_....html
 */
function membership_persist_certificate_file($conn, array $m, string $html, ?int $adminAid): ?string
{
    $root = dirname(__DIR__, 2);
    $mid = (int) ($m['id'] ?? 0);
    if ($mid <= 0 || !$conn) {
        return null;
    }
    $dir = $root . '/membership/uploads/certificates';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    if (!is_dir($dir) || !is_writable($dir)) {
        error_log('[irme_membership_cert] uploads dir missing or not writable: ' . $dir);

        return null;
    }
    $safeName = 'membership_' . $mid . '_' . date('Ymd_His') . '.html';
    $rel = 'membership/uploads/certificates/' . $safeName;
    $full = $root . '/' . $rel;
    if (@file_put_contents($full, $html) === false) {
        error_log('[irme_membership_cert] could not write ' . $full);

        return null;
    }
    $relEsc = mysqli_real_escape_string($conn, $rel);
    mysqli_query($conn, "UPDATE memberships SET certificate_path='$relEsc', updated_at=NOW() WHERE id=$mid LIMIT 1");

    $logOk = mysqli_query($conn, "SHOW TABLES LIKE 'membership_certificate_log'");
    if ($logOk && mysqli_num_rows($logOk) > 0) {
        @mysqli_query(
            $conn,
            "INSERT INTO membership_certificate_log (membership_id, action, file_path, created_at)
             VALUES ($mid, 'generated', '$relEsc', NOW())"
        );
    }

    return $rel;
}

/**
 * After Razorpay success: create certificate file once if eligible and path empty.
 */
function membership_certificate_assign_if_empty($conn, int $membershipId): void
{
    if (!$conn || $membershipId <= 0) {
        return;
    }
    $m = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE id=$membershipId LIMIT 1"));
    if (!$m) {
        return;
    }
    if (trim((string) ($m['certificate_path'] ?? '')) !== '') {
        return;
    }
    if (!membership_certificate_eligible($m)) {
        return;
    }
    $html = membership_build_certificate_html($m, true, false, $conn);
    membership_persist_certificate_file($conn, $m, $html, null);
}

/**
 * Absolute path to member-uploaded photo (membership/uploads/photos/membership_{id}.*), if any.
 */
function membership_member_uploaded_photo_path(int $memberId): ?string
{
    if ($memberId <= 0) {
        return null;
    }
    $root = dirname(__DIR__, 2);
    $base = $root . '/membership/uploads/photos/membership_' . $memberId;
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $p = $base . '.' . $ext;
        if (is_file($p) && is_readable($p)) {
            return $p;
        }
    }

    return null;
}

/**
 * Save admin-uploaded member photo for ID card / emails (same filenames as membership_member_photo_data_uri).
 *
 * @return string|null Error message, or null on success / no file sent
 */
function membership_save_member_photo_from_upload(int $memberId, array $file): ?string
{
    if ($memberId <= 0) {
        return 'Invalid member.';
    }
    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_NO_FILE || ($file['name'] ?? '') === '') {
        return null;
    }
    if ($err !== UPLOAD_ERR_OK) {
        return 'Photo upload failed (error ' . $err . ').';
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return 'Invalid photo upload.';
    }
    $maxBytes = 2 * 1024 * 1024;
    $size = (int) ($file['size'] ?? 0);
    if ($size > $maxBytes) {
        return 'Photo must be 2 MB or smaller.';
    }

    $mime = '';
    if (function_exists('finfo_open')) {
        $fi = @finfo_open(FILEINFO_MIME_TYPE);
        if ($fi) {
            $mime = (string) @finfo_file($fi, $tmp);
            finfo_close($fi);
        }
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if ($mime === '' || !isset($allowed[$mime])) {
        return 'Photo must be JPEG, PNG, or WebP.';
    }
    $ext = $allowed[$mime];

    $root = dirname(__DIR__, 2);
    $dir = $root . '/membership/uploads/photos';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    if (!is_dir($dir) || !is_writable($dir)) {
        return 'Photo folder is not writable (membership/uploads/photos/).';
    }

    $base = $dir . '/membership_' . $memberId;
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $old) {
        $p = $base . '.' . $old;
        if (is_file($p)) {
            @unlink($p);
        }
    }

    $dest = $base . '.' . $ext;
    if (!@move_uploaded_file($tmp, $dest)) {
        return 'Could not save photo file.';
    }

    return null;
}
