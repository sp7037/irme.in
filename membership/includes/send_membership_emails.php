<?php
/**
 * Membership emails — shop SMTP (PHPMailer). Constants MUST load before the early return (avoids undefined MEMBERSHIP_SUPPORT_EMAIL).
 */
require_once __DIR__ . '/membership_constants.php';
require_once __DIR__ . '/membership_mail_debug.php';
require_once __DIR__ . '/member_id_card_render.php';

// Load shop mail stack on EVERY include — must run BEFORE the early return below.
// Otherwise a prior include can define membership_* mail functions and skip this block,
// leaving SHOP_MAIL_LOADED undefined and shop_send_mail missing (admin resend then fails).
$membershipSiteRoot = dirname(__DIR__, 2);
$mc = $membershipSiteRoot . '/shop/includes/mail_config.php';
$ml = $membershipSiteRoot . '/shop/includes/mailer.php';
if (is_file($mc)) {
    require_once $mc;
}
if (is_file($ml)) {
    require_once $ml;
}

// Use a define guard only — do NOT use function_exists(): another plugin/stub could define
// membership_send_paid_confirmation_to_applicant and this entire file would be skipped (no ID card updates).
if (defined('IRME_MEMBERSHIP_SEND_MEMBERSHIP_EMAILS_LOADED')) {
    return;
}
if (!defined('MEMBERSHIP_EMAIL_HELPERS')) {
    define('MEMBERSHIP_EMAIL_HELPERS', true);
}

/** Support address for mail bodies — safe if an older constants file omitted the const. */
function membership_support_email_string(): string
{
    return defined('MEMBERSHIP_SUPPORT_EMAIL') ? MEMBERSHIP_SUPPORT_EMAIL : 'info@irme.in';
}

/** Human-friendly date for email (e.g. 29 March 2026). */
function membership_email_format_date_long(?string $dateYmd): string
{
    $d = trim((string) ($dateYmd ?? ''));
    if ($d === '') {
        return '—';
    }
    $ts = strtotime($d);
    if ($ts === false) {
        return htmlspecialchars($d, ENT_QUOTES, 'UTF-8');
    }

    return htmlspecialchars(date('j F Y', $ts), ENT_QUOTES, 'UTF-8');
}

/** Plain-text date line (no HTML entities). */
function membership_email_format_date_long_plain(?string $dateYmd): string
{
    $d = trim((string) ($dateYmd ?? ''));
    if ($d === '') {
        return '—';
    }
    $ts = strtotime($d);
    if ($ts === false) {
        return $d;
    }

    return date('j F Y', $ts);
}

/** First word of full name for salutation. */
function membership_email_first_given_name(string $fullName): string
{
    $fullName = trim($fullName);
    if ($fullName === '') {
        return 'Member';
    }
    $parts = preg_split('/\s+/u', $fullName, 2);

    return $parts[0] !== '' ? $parts[0] : 'Member';
}

/**
 * Absolute HTTPS/HTTP URL to a membership-area logo for email &lt;img&gt; src, if file exists and HTTP_HOST is available.
 * Returns '' when unsafe or missing (caller uses text header only).
 */
function membership_email_activation_logo_url(): string
{
    if (!defined('MEMBERSHIP_BASE_URL')) {
        return '';
    }
    $root = dirname(__DIR__, 2);
    $candidates = [
        'membership/assets/Logos/irme_institute_logo.png',
        'membership/assets/Logos/irme_logo.png',
        'membership/assets/certificate/Logos/irme_logo.png',
        'membership/assets/certificate/Logos/irme_institute_logo.png',
    ];
    $found = '';
    foreach ($candidates as $rel) {
        $abs = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        if (is_file($abs)) {
            $found = $rel;
            break;
        }
    }
    if ($found === '') {
        return '';
    }
    $host = isset($_SERVER['HTTP_HOST']) ? trim((string) $_SERVER['HTTP_HOST']) : '';
    if ($host === '') {
        return '';
    }
    $pathUnderMembership = preg_replace('#^membership/#', '', $found);
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
    $scheme = $https ? 'https' : 'http';
    $host = preg_replace('/:\d+$/', '', strtolower($host));

    return $scheme . '://' . $host . rtrim((string) MEMBERSHIP_BASE_URL, '/') . '/' . str_replace('\\', '/', (string) $pathUnderMembership);
}

/**
 * Bulletproof CTA button (table + bgcolor + inline link) for Gmail/Outlook.
 */
function membership_email_cta_button(string $href, string $label, string $bgHex = '#1a365d'): string
{
    $h = htmlspecialchars($href, ENT_QUOTES, 'UTF-8');
    $l = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
    $bg = preg_match('/^#[0-9A-Fa-f]{6}$/', $bgHex) ? $bgHex : '#1a365d';

    return '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 14px 0;">'
        . '<tr><td align="left" bgcolor="' . $bg . '" style="border-radius:6px;">'
        . '<a href="' . $h . '" target="_blank" rel="noopener noreferrer" '
        . 'style="display:inline-block;padding:14px 28px;font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:bold;color:#ffffff;text-decoration:none;border-radius:6px;line-height:1.2;">'
        . $l . '</a></td></tr></table>';
}

/** Certificate paragraph (HTML) — must match str_replace fallback in sender. */
function membership_email_activation_cert_paragraph_html(): string
{
    return '<table role="presentation" class="mem-cert-attach-msg" width="100%" cellpadding="0" cellspacing="0" '
        . 'style="margin:28px 0 0;border:1px solid #cfd8e3;border-radius:6px;background:#fafbfc;">'
        . '<tr><td style="padding:20px 22px;font-family:Arial,Helvetica,sans-serif;">'
        . '<p style="margin:0 0 10px;font-size:12px;font-weight:bold;color:#1a365d;text-transform:uppercase;letter-spacing:0.06em;">Membership Certificate</p>'
        . '<p style="margin:0;font-size:14px;line-height:1.55;color:#334155;">A <strong>digital membership certificate</strong> is attached to this email.<br>'
        . 'If a PDF version is not available, an <strong>HTML version</strong> is attached which you may open and print as PDF.</p>'
        . '</td></tr></table>';
}

function membership_email_activation_cert_paragraph_fallback_html(): string
{
    $s = membership_support_email_string();
    $e = htmlspecialchars($s, ENT_QUOTES, 'UTF-8');

    return '<p class="mem-cert-attach-msg" style="margin:20px 0 0;font-family:Arial,Helvetica,sans-serif;font-size:13px;line-height:1.5;color:#64748b;">'
        . 'If you need your membership certificate as a file, please reply to this email or write to '
        . '<a href="mailto:' . $e . '" style="color:#1e3a5f;">' . $e . '</a>.</p>';
}

function membership_email_activation_cert_paragraph_plain(): string
{
    return "MEMBERSHIP CERTIFICATE\n"
        . "A digital membership certificate is attached to this email.\n"
        . 'If a PDF version is not available, an HTML version is attached which you may open and print as PDF.';
}

function membership_email_activation_cert_fallback_plain(): string
{
    return 'If you need your membership certificate as a file, please reply to this email or write to ' . membership_support_email_string() . '.';
}

/**
 * Convert local file to data URI for robust HTML/PDF embedding.
 */
function membership_file_data_uri(string $absPath): ?string
{
    if (!is_file($absPath) || !is_readable($absPath)) {
        return null;
    }
    $bytes = @file_get_contents($absPath);
    if (!is_string($bytes) || $bytes === '') {
        return null;
    }
    $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));
    $mime = 'image/png';
    if ($ext === 'jpg' || $ext === 'jpeg') {
        $mime = 'image/jpeg';
    } elseif ($ext === 'webp') {
        $mime = 'image/webp';
    }
    return 'data:' . $mime . ';base64,' . base64_encode($bytes);
}

/**
 * Return first existing file from ordered candidates.
 */
function membership_first_existing_path(array $paths): ?string
{
    foreach ($paths as $p) {
        if (is_file($p)) {
            return $p;
        }
    }
    return null;
}

/**
 * Try member-uploaded photo first, then matching student photo by email.
 */
function membership_member_photo_data_uri($conn, array $m): ?string
{
    $root = dirname(__DIR__, 2);
    $mid = (int) ($m['id'] ?? 0);
    $memberPhotoBase = $root . '/membership/uploads/photos/membership_' . $mid;
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $abs = $memberPhotoBase . '.' . $ext;
        $uri = membership_file_data_uri($abs);
        if ($uri !== null) {
            return $uri;
        }
    }
    if (!$conn) {
        return null;
    }
    $email = strtolower(trim((string) ($m['email'] ?? '')));
    if ($email === '') {
        return null;
    }
    $eEsc = mysqli_real_escape_string($conn, $email);
    $rs = mysqli_query($conn, "SELECT photo FROM students WHERE LOWER(TRIM(email))='$eEsc' ORDER BY id DESC LIMIT 1");
    $st = ($rs && mysqli_num_rows($rs) > 0) ? mysqli_fetch_assoc($rs) : null;
    $photo = (string) ($st['photo'] ?? '');
    if ($photo === '') {
        return null;
    }
    return membership_file_data_uri($root . '/simg/header/' . $photo);
}

/**
 * Build membership ID card HTML suitable for PDF conversion and mail attachment.
 * Uses shared renderer so dashboard/email/pdf stay visually in sync.
 */
function membership_build_member_id_card_html_for_mail($conn, array $m, string $verifyUrl): string
{
    $root = dirname(__DIR__, 2);
    $memberName = (string) ($m['full_name'] ?? 'Member');
    $membershipNo = (string) ($m['membership_no'] ?? '');
    $memberStatus = ucfirst((string) ($m['membership_status'] ?? 'pending'));
    $validUntilRaw = (string) ($m['valid_until'] ?? '');
    $validUntil = $validUntilRaw !== '' ? date('d-m-Y', strtotime($validUntilRaw)) : 'Not available';
    $email = (string) ($m['email'] ?? '');

    $logoLeftPath = membership_first_existing_path([
        $root . '/membership/assets/certificate/Logos/Tarbiyat_Logo.png',
        $root . '/images/tarbiyat-logo.webp',
        $root . '/images/tarbiyat-logo.png',
    ]);
    $logoRightPath = membership_first_existing_path([
        $root . '/membership/assets/certificate/Logos/Certificate_IRME_Council_Logo.png',
        $root . '/images/logo.webp',
        $root . '/images/logo.png',
    ]);
    $logoWhoPath = membership_first_existing_path([
        $root . '/membership/assets/certificate/Logos/W.H.O._Logo.png',
        $root . '/images/who-logo.webp',
        $root . '/images/who-logo.png',
    ]);
    $photoUri = membership_member_photo_data_uri($conn, $m);
    $leftLogo = $logoLeftPath ? membership_file_data_uri($logoLeftPath) : null;
    $rightLogo = $logoRightPath ? membership_file_data_uri($logoRightPath) : null;
    $whoLogo = $logoWhoPath ? membership_file_data_uri($logoWhoPath) : null;

    $qrDataUri = null;
    $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' . rawurlencode($verifyUrl . '?no=' . rawurlencode($membershipNo));
    $ctx = stream_context_create(['http' => ['timeout' => 8], 'https' => ['timeout' => 8]]);
    $qrBytes = @file_get_contents($qrUrl, false, $ctx);
    if (is_string($qrBytes) && $qrBytes !== '') {
        $qrDataUri = 'data:image/png;base64,' . base64_encode($qrBytes);
    }

    $card = [
        'member_name' => $memberName,
        'membership_no' => $membershipNo,
        'email' => $email,
        'status' => $memberStatus,
        'valid_upto' => $validUntil,
        'tarbiyat_logo_src' => (string) ($leftLogo ?? ''),
        'council_logo_src' => (string) ($rightLogo ?? ''),
        'who_logo_src' => (string) ($whoLogo ?? ''),
        'photo_src' => (string) ($photoUri ?? ''),
        'qr_src' => (string) ($qrDataUri ?? ''),
    ];

    return membership_render_member_id_card_document($card, ['mode' => 'pdf', 'card_id' => 'memberIdCardMail']);
}

/**
 * Paid confirmation always attaches the I.D. card PDF/HTML (placeholder if no photo).
 */
function membership_email_paid_confirmation_includes_id_card_attachment($conn, array $m, string $verifyUrl): bool
{
    return true;
}

/**
 * Up to $maxLines benefit headings for activation email (short_title or title only; no body HTML).
 *
 * @return list<string> plain text lines (not HTML-escaped)
 */
function membership_email_activation_benefit_headings($conn, array $m, int $maxLines = 8): array
{
    if (!$conn) {
        return [];
    }
    if ($maxLines < 1) {
        $maxLines = 8;
    }
    require_once __DIR__ . '/membership_benefits_helpers.php';
    require_once __DIR__ . '/membership_html_sanitize.php';
    $rows = membership_benefits_fetch_for_context($conn, 'success', (string) ($m['fee_type'] ?? ''));
    $out = [];
    foreach ($rows as $row) {
        if (count($out) >= $maxLines) {
            break;
        }
        $head = trim((string) ($row['short_title'] ?? ''));
        if ($head === '') {
            $head = trim((string) ($row['title'] ?? ''));
        }
        if ($head === '') {
            $sum = trim(strip_tags(membership_sanitize_public_html((string) ($row['summary_text'] ?? ''))));
            if ($sum !== '') {
                $lenFn = function_exists('mb_strlen') ? 'mb_strlen' : 'strlen';
                $subFn = function_exists('mb_substr') ? 'mb_substr' : 'substr';
                $head = $lenFn($sum) > 120 ? $subFn($sum, 0, 117) . '…' : $sum;
            }
        }
        if ($head === '') {
            continue;
        }
        $head = trim(strip_tags(membership_sanitize_public_html($head)));
        if ($head !== '') {
            $out[] = $head;
        }
    }

    return $out;
}

/**
 * Rich HTML for paid membership confirmation (shared: payment verify + admin resend).
 * Email-safe tables / inline CSS only; no external assets or flexbox.
 */
function membership_email_build_paid_confirmation_html(array $m, array $pay, string $verifyUrl, $conn, string $emailVariant = 'annual'): string
{
    $cPrimary = '#1a365d';
    $cPrimaryHi = '#234a7a';
    $cPageBg = '#e6eaef';
    $cBorder = '#c5d0dc';
    $cText = '#1c2430';
    $cMuted = '#5a6578';
    $cSoftBg = '#f4f6f9';
    $cFooterBg = '#eef1f5';

    $fullNameRaw = (string) ($m['full_name'] ?? 'Member');
    $firstName = htmlspecialchars(membership_email_first_given_name($fullNameRaw), ENT_QUOTES, 'UTF-8');
    $no = htmlspecialchars($m['membership_no'] ?? '', ENT_QUOTES, 'UTF-8');
    $fromD = membership_email_format_date_long($m['valid_from'] ?? null);
    $untilD = membership_email_format_date_long($m['valid_until'] ?? null);
    $feeLabelRaw = ($m['fee_type'] ?? '') === 'discounted' ? 'Discounted (verified CMS ED book buyer)' : 'Regular';
    $feeLabel = htmlspecialchars($feeLabelRaw, ENT_QUOTES, 'UTF-8');
    $amt = number_format((float) ($pay['amount'] ?? 0), 2);
    $amtEsc = htmlspecialchars($amt, ENT_QUOTES, 'UTF-8');
    $instDisplayEsc = htmlspecialchars('IRME Institute', ENT_QUOTES, 'UTF-8');
    $council = htmlspecialchars($m['council_name'] ?? MEMBERSHIP_DEFAULT_COUNCIL, ENT_QUOTES, 'UTF-8');
    $course = htmlspecialchars($m['course_name'] ?? MEMBERSHIP_DEFAULT_COURSE, ENT_QUOTES, 'UTF-8');

    $footerEmail = 'info@irme.in';
    $footerEmailEsc = htmlspecialchars($footerEmail, ENT_QUOTES, 'UTF-8');

    $portalUrl = preg_replace('#/verify\.php([?#].*)?$#', '/member-access.php', $verifyUrl);
    $updatesUrl = preg_replace('#/verify\.php([?#].*)?$#', '/updates.php', $verifyUrl);
    $hubUrl = membership_public_main_landing_url();
    $verifyEsc = htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8');
    $portalEsc = htmlspecialchars($portalUrl, ENT_QUOTES, 'UTF-8');
    $updatesEsc = htmlspecialchars($updatesUrl, ENT_QUOTES, 'UTF-8');
    $hubEsc = htmlspecialchars($hubUrl, ENT_QUOTES, 'UTF-8');

    $isLegacyVariant = ($emailVariant === 'legacy');

    $logoUrl = membership_email_activation_logo_url();
    $logoBlock = '';
    if ($logoUrl !== '') {
        $logoSrc = htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8');
        $logoBlock = '<img src="' . $logoSrc . '" alt="IRME Institute" width="160" '
            . 'style="display:block;max-width:160px;height:auto;margin:0 0 16px 0;border:0;outline:none;text-decoration:none;">';
    }

    $benefitMax = $isLegacyVariant ? 6 : 8;
    $benefitLines = membership_email_activation_benefit_headings($conn, $m, $benefitMax);
    $benefitsHtml = '';
    if (!empty($benefitLines)) {
        $benefitsTitle = $isLegacyVariant ? 'Key membership benefits (summary of six)' : 'Your Membership Benefits';
        $benefitsHtml .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:28px 0 0;border:1px solid ' . $cBorder . ';border-radius:6px;background:' . $cSoftBg . ';">'
            . '<tr><td style="padding:20px 22px;">'
            . '<p style="margin:0 0 12px;font-family:Arial,Helvetica,sans-serif;font-size:13px;font-weight:bold;color:' . $cPrimary . ';text-transform:uppercase;letter-spacing:0.06em;">' . htmlspecialchars($benefitsTitle, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<ul style="margin:0;padding:0 0 0 18px;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.55;color:' . $cText . ';">';
        foreach ($benefitLines as $line) {
            $benefitsHtml .= '<li style="margin:0 0 8px;">' . htmlspecialchars($line, ENT_QUOTES, 'UTF-8') . '</li>';
        }
        $benefitsHtml .= '</ul></td></tr></table>';
    }

    $detailRow = static function (string $label, string $valueHtml) use ($cBorder, $cPrimary, $cText): string {
        $labelEsc = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');

        return '<tr>'
            . '<td valign="top" style="border-bottom:1px solid ' . $cBorder . ';padding:12px 14px 12px 0;font-family:Arial,Helvetica,sans-serif;font-size:13px;font-weight:bold;color:' . $cPrimary . ';width:38%;">' . $labelEsc . '</td>'
            . '<td valign="top" style="border-bottom:1px solid ' . $cBorder . ';padding:12px 0;font-family:Arial,Helvetica,sans-serif;font-size:14px;color:' . $cText . ';line-height:1.45;">' . $valueHtml . '</td>'
            . '</tr>';
    };

    $detailsInner = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">'
        . $detailRow('Membership Number', '<span style="font-family:Arial,Helvetica,sans-serif;font-size:15px;font-weight:bold;letter-spacing:0.02em;">' . $no . '</span>')
        . $detailRow('Valid From', $fromD)
        . $detailRow('Valid Until', $untilD)
        . $detailRow('Amount Paid', '₹' . $amtEsc)
        . $detailRow('Fee Category', $feeLabel)
        . $detailRow('Course Context', $course)
        . $detailRow('Institute', $instDisplayEsc)
        . $detailRow('Council Reference', $council)
        . '</table>';

    $detailsCard = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:22px 0 0;border:1px solid ' . $cBorder . ';border-radius:6px;background:' . $cSoftBg . ';">'
        . '<tr><td style="padding:20px 22px;">'
        . '<p style="margin:0 0 14px;font-family:Arial,Helvetica,sans-serif;font-size:13px;font-weight:bold;color:' . $cPrimary . ';text-transform:uppercase;letter-spacing:0.06em;">Membership details</p>'
        . $detailsInner
        . '</td></tr></table>';

    $headerSubtitle = $isLegacyVariant
        ? 'Legacy membership — welcome'
        : 'Annual Membership Activation Confirmation';
    $headerLead = $isLegacyVariant
        ? 'Your <strong style="color:#ffffff;">All India Paramedical Council (IRME)</strong> membership record is confirmed below, with your certificate and member benefits.'
        : 'We are pleased to inform you that your <strong style="color:#ffffff;">IRME Annual Membership</strong> has been successfully activated.';

    $btnVerify = membership_email_cta_button($verifyUrl, 'Verify Membership', $cPrimary);
    $btnHub = membership_email_cta_button($hubUrl, 'Membership Information', $cPrimaryHi);

    $ctaSection = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:28px 0 0;border:1px solid ' . $cBorder . ';border-radius:6px;background:#ffffff;">'
        . '<tr><td style="padding:22px 24px;">'
        . '<p style="margin:0 0 6px;font-family:Arial,Helvetica,sans-serif;font-size:13px;font-weight:bold;color:' . $cPrimary . ';text-transform:uppercase;letter-spacing:0.06em;">Next steps</p>'
        . '<p style="margin:0 0 16px;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.55;color:' . $cMuted . ';">'
        . 'Confirm your record on the public verification page, then visit the membership hub for fees, renewal, and the CMS&nbsp;ED book offer.</p>'
        . $btnVerify
        . $btnHub
        . '<p style="margin:16px 0 0;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.55;color:' . $cText . ';">'
        . '<a href="' . $updatesEsc . '" style="color:' . $cPrimary . ';font-weight:bold;">Member Sign In / Updates</a>'
        . ' <span style="color:' . $cMuted . ';">·</span> '
        . '<a href="' . $portalEsc . '" style="color:' . $cPrimary . ';font-weight:bold;">Member access</a>'
        . '</p>'
        . '<p style="margin:10px 0 0;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.45;color:' . $cMuted . ';">'
        . 'Direct links: <a href="' . $verifyEsc . '" style="color:' . $cPrimary . ';word-break:break-all;">verification</a>'
        . ' &nbsp;·&nbsp; <a href="' . $hubEsc . '" style="color:' . $cPrimary . ';word-break:break-all;">membership hub</a>'
        . '</p>'
        . '</td></tr></table>';

    $idCardNoticeHtml = '';
    if (membership_email_paid_confirmation_includes_id_card_attachment($conn, $m, $verifyUrl)) {
        $idCardNoticeHtml = '<p style="margin:18px 0 0;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.55;color:' . $cText . ';">'
            . 'Membership I.D. card is also attached with this email.</p>';
    }

    $disclaimer = '<p style="margin:26px 0 0;font-family:Arial,Helvetica,sans-serif;font-size:11px;line-height:1.6;color:' . $cMuted . ';">'
        . 'IRME membership represents a professional association record intended for educational and professional development purposes. '
        . 'It does not substitute statutory registration, licensure, or specialist supervision wherever applicable under law.</p>';

    $closing = '<p style="margin:22px 0 0;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.55;color:' . $cText . ';">'
        . 'For any queries, please contact <a href="mailto:' . $footerEmailEsc . '" style="color:' . $cPrimary . ';font-weight:bold;">' . $footerEmailEsc . '</a>.</p>'
        . '<p style="margin:14px 0 0;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.55;color:' . $cText . ';">Regards,<br>'
        . '<strong>IRME Institute</strong></p>';

    $legacyWelcomeHtml = '';
    if ($isLegacyVariant) {
        $legacyWelcomeHtml = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;border:1px solid ' . $cBorder . ';border-radius:6px;background:#f8fafc;">'
            . '<tr><td style="padding:18px 20px;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.65;color:' . $cText . ';">'
            . '<p style="margin:0 0 12px;">Thank you for your association with <strong>IRME Institute</strong>. We are pleased to confirm that you are now recorded as a member of the <strong>All India Paramedical Council (IRME)</strong> — the same professional body that recognises your course and membership credentials.</p>'
            . '<p style="margin:0 0 12px;">As a member, you are entitled to the <strong>privileged benefits</strong> available to IRME members (fees, renewal, and updates are published on the membership hub). A concise summary of <strong>six key benefit headings</strong> appears below; the full list and ongoing updates are available through the membership information link in this email.</p>'
            . '<p style="margin:0;">Please keep your membership number and certificate for verification and future renewals.</p>'
            . '</td></tr></table>';
    }

    $introLine = $isLegacyVariant
        ? 'Your membership details and official institute information are set out below.'
        : 'Below are your membership details and official institute information for your reference.';

    $bodyInner = ''
        . '<p style="margin:0 0 14px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.55;color:' . $cText . ';">Dear ' . $firstName . ',</p>'
        . $legacyWelcomeHtml
        . '<p style="margin:0 0 22px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.55;color:' . $cText . ';">'
        . htmlspecialchars($introLine, ENT_QUOTES, 'UTF-8') . '</p>'
        . $detailsCard
        . $benefitsHtml
        . $ctaSection
        . membership_email_activation_cert_paragraph_html()
        . $idCardNoticeHtml
        . $disclaimer
        . $closing;

    $headerSubtitleEsc = htmlspecialchars($headerSubtitle, ENT_QUOTES, 'UTF-8');

    $headerBand = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:' . $cPrimary . ';">'
        . '<tr><td style="padding:28px 28px 26px;">'
        . $logoBlock
        . '<p style="margin:0;font-family:Arial,Helvetica,sans-serif;font-size:22px;font-weight:bold;color:#ffffff;letter-spacing:0.02em;line-height:1.25;">IRME Institute</p>'
        . '<p style="margin:10px 0 0;font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#b8c9db;line-height:1.45;">' . $headerSubtitleEsc . '</p>'
        . '<p style="margin:18px 0 0;padding-top:18px;border-top:1px solid rgba(255,255,255,0.2);font-family:Arial,Helvetica,sans-serif;font-size:15px;color:#e8eef4;line-height:1.55;">'
        . $headerLead . '</p>'
        . '</td></tr></table>';

    $footerBand = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:' . $cFooterBg . ';border-top:1px solid ' . $cBorder . ';">'
        . '<tr><td style="padding:22px 28px;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.55;color:' . $cMuted . ';text-align:center;">'
        . '<strong style="color:' . $cText . ';">IRME Institute</strong><br>'
        . 'Contact: <a href="mailto:' . $footerEmailEsc . '" style="color:' . $cPrimary . ';font-weight:bold;">' . $footerEmailEsc . '</a><br><br>'
        . '<span style="color:' . $cMuted . ';">Please keep this email for your records.</span>'
        . '</td></tr></table>';

    return '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>IRME Membership Activated</title></head>'
        . '<body style="margin:0;padding:0;background:' . $cPageBg . ';">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:' . $cPageBg . ';padding:28px 14px;">'
        . '<tr><td align="center">'
        . '<table role="presentation" width="640" cellpadding="0" cellspacing="0" style="max-width:640px;width:100%;background:' . $cSoftBg . ';border:1px solid ' . $cBorder . ';border-radius:8px;overflow:hidden;">'
        . '<tr><td style="padding:0;">' . $headerBand . '</td></tr>'
        . '<tr><td style="padding:28px 28px 8px;background:#ffffff;">' . $bodyInner . '</td></tr>'
        . '<tr><td style="padding:0;">' . $footerBand . '</td></tr>'
        . '</table></td></tr></table></body></html>';
}

/**
 * Plain-text activation email (matches HTML content; used as MIME AltBody when supported).
 */
function membership_email_build_paid_confirmation_plain(array $m, array $pay, string $verifyUrl, $conn, string $emailVariant = 'annual'): string
{
    $fullNameRaw = (string) ($m['full_name'] ?? 'Member');
    $firstName = membership_email_first_given_name($fullNameRaw);
    $no = (string) ($m['membership_no'] ?? '');
    $fromD = membership_email_format_date_long_plain($m['valid_from'] ?? null);
    $untilD = membership_email_format_date_long_plain($m['valid_until'] ?? null);
    $feeLabel = ($m['fee_type'] ?? '') === 'discounted' ? 'Discounted (verified CMS ED book buyer)' : 'Regular';
    $amt = number_format((float) ($pay['amount'] ?? 0), 2);
    $council = (string) ($m['council_name'] ?? MEMBERSHIP_DEFAULT_COUNCIL);
    $course = (string) ($m['course_name'] ?? MEMBERSHIP_DEFAULT_COURSE);

    $portalUrl = preg_replace('#/verify\.php([?#].*)?$#', '/member-access.php', $verifyUrl);
    $updatesUrl = preg_replace('#/verify\.php([?#].*)?$#', '/updates.php', $verifyUrl);
    $hubUrl = membership_public_main_landing_url();

    $isLegacyVariant = ($emailVariant === 'legacy');
    $plainTitle = $isLegacyVariant ? 'Legacy membership — welcome' : 'Annual Membership Activation Confirmation';
    $plainLead = $isLegacyVariant
        ? 'Your All India Paramedical Council (IRME) membership record is confirmed below, with certificate and member benefits.'
        : 'We are pleased to inform you that your IRME Annual Membership has been successfully activated.';
    $plainIntro = $isLegacyVariant
        ? 'Your membership details and official institute information are set out below.'
        : 'Below are your membership details and official institute information for your reference.';

    $lines = [];
    $lines[] = 'IRME INSTITUTE';
    $lines[] = $plainTitle;
    $lines[] = str_repeat('─', 52);
    $lines[] = '';
    $lines[] = $plainLead;
    $lines[] = '';
    $lines[] = 'Dear ' . $firstName . ',';
    $lines[] = '';
    if ($isLegacyVariant) {
        $lines[] = 'Thank you for your association with IRME Institute. We confirm that you are now recorded as a member of the All India Paramedical Council (IRME).';
        $lines[] = 'As a member, you are entitled to the privileged benefits available to IRME members. A summary of six key benefit headings follows; see the membership hub link for the full list.';
        $lines[] = '';
    }
    $lines[] = $plainIntro;
    $lines[] = '';
    $lines[] = 'MEMBERSHIP DETAILS';
    $lines[] = '  Membership Number:    ' . $no;
    $lines[] = '  Valid From:           ' . $fromD;
    $lines[] = '  Valid Until:          ' . $untilD;
    $lines[] = '  Amount Paid:          ₹' . $amt;
    $lines[] = '  Fee Category:         ' . $feeLabel;
    $lines[] = '  Course Context:       ' . $course;
    $lines[] = '  Institute:            IRME Institute';
    $lines[] = '  Council Reference:    ' . $council;
    $lines[] = '';

    $benefitLines = membership_email_activation_benefit_headings($conn, $m, $isLegacyVariant ? 6 : 8);
    if (!empty($benefitLines)) {
        $lines[] = $isLegacyVariant ? 'KEY MEMBERSHIP BENEFITS (SUMMARY OF SIX)' : 'YOUR MEMBERSHIP BENEFITS';
        foreach ($benefitLines as $b) {
            $lines[] = '  • ' . $b;
        }
        $lines[] = '';
    }

    $lines[] = 'NEXT STEPS';
    $lines[] = '  Verify Membership (public record):';
    $lines[] = '  ' . $verifyUrl;
    $lines[] = '';
    $lines[] = '  Membership Information (fees, renewal, CMS ED book offer, FAQs):';
    $lines[] = '  ' . $hubUrl;
    $lines[] = '';
    $lines[] = '  Member Sign In / Updates:';
    $lines[] = '  Public updates: ' . $updatesUrl;
    $lines[] = '  Member access (membership number + email on file): ' . $portalUrl;
    $lines[] = '';
    $lines[] = membership_email_activation_cert_paragraph_plain();
    if (membership_email_paid_confirmation_includes_id_card_attachment($conn, $m, $verifyUrl)) {
        $lines[] = '';
        $lines[] = 'Membership I.D. card is also attached with this email.';
    }
    $lines[] = '';
    $lines[] = 'LEGAL NOTICE';
    $lines[] = 'IRME membership represents a professional association record intended for educational and professional development purposes. It does not substitute statutory registration, licensure, or specialist supervision wherever applicable under law.';
    $lines[] = '';
    $lines[] = 'For any queries, please contact info@irme.in';
    $lines[] = '';
    $lines[] = 'Regards,';
    $lines[] = 'IRME Institute';
    $lines[] = '';
    $lines[] = '—';
    $lines[] = 'Please keep this email for your records.';

    return implode("\n", $lines);
}

/**
 * Certificate + ID attachments for paid confirmation (annual rules, or legacy admin override).
 *
 * @param array<string,mixed> $mWork Member row used for PDFs (may include merged overrides)
 */
function membership_paid_confirmation_attachments_eligible(array $mWork, bool $legacyAdminForceAttach): bool
{
    if (membership_certificate_eligible($mWork)) {
        return true;
    }
    if (!$legacyAdminForceAttach) {
        return false;
    }
    if (($mWork['membership_plan'] ?? '') !== 'legacy_5_year') {
        return false;
    }
    require_once __DIR__ . '/membership_rights.php';
    if (membership_rights_suspended($mWork)) {
        return false;
    }
    if (($mWork['payment_status'] ?? '') !== 'paid' || ($mWork['application_status'] ?? '') !== 'approved') {
        return false;
    }
    if (strtolower((string) ($mWork['membership_status'] ?? '')) === 'cancelled') {
        return false;
    }
    $vf = trim((string) ($mWork['valid_from'] ?? ''));
    $vu = trim((string) ($mWork['valid_until'] ?? ''));

    return $vf !== '' && $vu !== '';
}

/**
 * Send paid confirmation + certificate attachment to applicant (used after payment + admin resend).
 *
 * Optional $sendOptions (5th argument) — backward compatible when omitted:
 * - member_overrides: array merged onto $m for templates/PDFs only (caller may persist separately)
 * - subject: override email subject (default: annual active line)
 * - email_variant: 'annual' | 'legacy' — adjusts template copy (default annual)
 * - log_template_key: if set, inserts membership_notifications_log row on success
 * - legacy_admin_force_attach: bool — allow certificate attach for legacy rows when standard eligibility fails but dates are present
 */
function membership_send_paid_confirmation_to_applicant($conn, array $m, array $pay, string $verifyUrl, array $sendOptions = []): bool
{
    membership_mail_clear_last_error();
    $root = dirname(__DIR__, 2);
    $mcPath = $root . '/shop/includes/mail_config.php';
    $mlPath = $root . '/shop/includes/mailer.php';
    if (!function_exists('shop_send_mail')) {
        if (is_file($mcPath)) {
            require_once $mcPath;
        }
        if (is_file($mlPath)) {
            require_once $mlPath;
        }
    }

    $memberOverrides = isset($sendOptions['member_overrides']) && is_array($sendOptions['member_overrides']) ? $sendOptions['member_overrides'] : [];
    $mWork = $memberOverrides !== [] ? array_merge($m, $memberOverrides) : $m;
    if (!empty($memberOverrides['valid_from']) && !empty($memberOverrides['valid_until'])) {
        $mWork['certificate_issue_mode'] = 'instant';
    }

    $emailVariant = (($sendOptions['email_variant'] ?? 'annual') === 'legacy') ? 'legacy' : 'annual';
    $legacyForce = !empty($sendOptions['legacy_admin_force_attach']);
    $logTemplateKey = isset($sendOptions['log_template_key']) ? trim((string) $sendOptions['log_template_key']) : '';
    $subjectOverride = isset($sendOptions['subject']) ? trim((string) $sendOptions['subject']) : '';

    membership_mail_debug_log('send_paid_confirm_start', [
        'member_id' => (int) ($m['id'] ?? 0),
        'SHOP_MAIL_LOADED' => defined('SHOP_MAIL_LOADED') ? (bool) SHOP_MAIL_LOADED : null,
        'mail_config_exists' => is_file($mcPath),
        'has_shop_send_mail_with_attachments' => function_exists('shop_send_mail_with_attachments'),
        'has_shop_send_mail' => function_exists('shop_send_mail'),
        'email_variant' => $emailVariant,
        'has_overrides' => $memberOverrides !== [],
    ]);

    $to = trim((string) ($m['email'] ?? ''));
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        membership_mail_set_last_error('Invalid or empty member email on file.');
        membership_mail_debug_log('send_paid_confirm_abort', ['reason' => 'bad_email']);
        return false;
    }

    if (!defined('SHOP_MAIL_LOADED') || !SHOP_MAIL_LOADED) {
        membership_mail_set_last_error('Mail config not loaded. Upload shop/includes/mail_config.php and ensure SHOP_MAIL_LOADED is set.');
        membership_mail_debug_log('send_paid_confirm_abort', ['reason' => 'SHOP_MAIL_LOADED false', 'path' => $mcPath]);
        return false;
    }

    $name = $m['full_name'] ?? 'Member';
    $no = $m['membership_no'] ?? '';

    try {
        $body = membership_email_build_paid_confirmation_html($mWork, $pay, $verifyUrl, $conn, $emailVariant);
    } catch (Throwable $e) {
        membership_mail_debug_log('html_build_exception', ['message' => $e->getMessage()]);
        membership_mail_set_last_error('Email template error: ' . $e->getMessage());
        return false;
    }

    $plainBody = '';
    try {
        $plainBody = membership_email_build_paid_confirmation_plain($mWork, $pay, $verifyUrl, $conn, $emailVariant);
    } catch (Throwable $e) {
        membership_mail_debug_log('plain_build_exception', ['message' => $e->getMessage()]);
    }

    $attachments = [];
    try {
        require_once __DIR__ . '/certificate_helpers.php';
        require_once __DIR__ . '/membership_certificate_pdf.php';
        if (membership_paid_confirmation_attachments_eligible($mWork, $legacyForce)) {
            $certHtmlPdf = membership_build_certificate_html($mWork, true, true, $conn);
            $certHtmlPretty = membership_build_certificate_html($mWork, true, false, $conn);
            $pdf = membership_certificate_html_to_pdf_bytes($certHtmlPdf);
            if ($pdf !== null) {
                $attachments[] = ['name' => 'IRME-Membership-' . preg_replace('/[^A-Za-z0-9_-]/', '_', $no) . '.pdf', 'string' => $pdf, 'mime' => 'application/pdf'];
                membership_mail_debug_log('cert_pdf_ok', ['bytes' => strlen($pdf)]);
            } else {
                $attachments[] = [
                    'name' => 'IRME-Membership-' . preg_replace('/[^A-Za-z0-9_-]/', '_', $no) . '.html',
                    'string' => $certHtmlPretty,
                    'mime' => 'text/html',
                ];
                membership_mail_debug_log('cert_pdf_skipped', ['reason' => 'Dompdf unavailable or render failed — see PHP error_log [irme_membership_pdf]']);
            }
        }
    } catch (Throwable $e) {
        membership_mail_debug_log('cert_attachment_skip', ['message' => $e->getMessage()]);
        $attachments = [];
    }

    // I.D. card: separate try/catch so a failure here never drops the certificate attachment(s).
    try {
        require_once __DIR__ . '/certificate_helpers.php';
        require_once __DIR__ . '/membership_certificate_pdf.php';
        $idCardHtml = membership_build_member_id_card_html_for_mail($conn, $mWork, $verifyUrl);
        $idPdf = membership_certificate_html_to_pdf_bytes($idCardHtml);
        if ($idPdf !== null) {
            $attachments[] = [
                'name' => 'IRME-Membership-ID-Card-' . preg_replace('/[^A-Za-z0-9_-]/', '_', $no) . '.pdf',
                'string' => $idPdf,
                'mime' => 'application/pdf',
            ];
            membership_mail_debug_log('id_card_pdf_ok', ['bytes' => strlen($idPdf)]);
        } else {
            $attachments[] = [
                'name' => 'IRME-Membership-ID-Card-' . preg_replace('/[^A-Za-z0-9_-]/', '_', $no) . '.html',
                'string' => $idCardHtml,
                'mime' => 'text/html',
            ];
            membership_mail_debug_log('id_card_pdf_skipped', ['reason' => 'Dompdf unavailable or render failed']);
        }
    } catch (Throwable $e) {
        membership_mail_debug_log('id_card_attachment_skip', ['message' => $e->getMessage()]);
    }

    membership_mail_debug_log('attachments_ready', ['count' => count($attachments)]);

    $bcc = (defined('SHOP_ADMIN_EMAIL') && SHOP_ADMIN_EMAIL && strcasecmp((string) SHOP_ADMIN_EMAIL, $to) !== 0) ? SHOP_ADMIN_EMAIL : null;
    $subject = $subjectOverride !== '' ? $subjectOverride : ('Your IRME membership is active — ' . $no);

    $logPaidConfirmSuccess = static function () use ($conn, $logTemplateKey, $m, $emailVariant): void {
        if ($logTemplateKey === '' || !$conn) {
            return;
        }
        require_once __DIR__ . '/reminder_helpers.php';
        $meta = json_encode(['email_variant' => $emailVariant], JSON_UNESCAPED_UNICODE);
        membership_notification_log_insert($conn, (int) ($m['id'] ?? 0), 'email', $logTemplateKey, 'sent', null, $meta !== false ? $meta : null);
    };

    $errWithAtt = '';
    if (function_exists('shop_send_mail_with_attachments')) {
        $altPlain = $plainBody !== '' ? $plainBody : null;
        $sent = shop_send_mail_with_attachments($to, $name, $subject, $body, $bcc, $attachments, $altPlain);
        if ($sent) {
            membership_mail_debug_log('send_paid_confirm_ok', ['via' => 'with_attachments']);
            $logPaidConfirmSuccess();
            return true;
        }
        $errWithAtt = function_exists('shop_mail_last_transport_error') ? shop_mail_last_transport_error() : 'attachment send failed';
        membership_mail_debug_log('with_attachments_failed', ['transport' => $errWithAtt]);
    } else {
        membership_mail_debug_log('no_shop_send_mail_with_attachments', []);
        $errWithAtt = 'shop_send_mail_with_attachments() missing — upload shop/includes/mailer.php';
    }

    if (!function_exists('shop_send_mail')) {
        membership_mail_set_last_error($errWithAtt !== '' ? 'With-attachments: ' . $errWithAtt : 'shop_send_mail() not available.');
        return false;
    }
    $bodyNoAttach = str_replace(
        membership_email_activation_cert_paragraph_html(),
        membership_email_activation_cert_paragraph_fallback_html(),
        $body
    );
    $plainNoAttach = $plainBody !== ''
        ? str_replace(
            membership_email_activation_cert_paragraph_plain(),
            membership_email_activation_cert_fallback_plain(),
            $plainBody
        )
        : null;

    $plainOk = shop_send_mail($to, $name, $subject, $bodyNoAttach, $bcc, $plainNoAttach);
    if ($plainOk) {
        membership_mail_debug_log('send_paid_confirm_ok', ['via' => 'plain_after_attach_fail']);
        $logPaidConfirmSuccess();
        return true;
    }
    $errPlain = function_exists('shop_mail_last_transport_error') ? shop_mail_last_transport_error() : 'plain send failed';
    $combined = trim(($errWithAtt !== '' ? 'With attachments: ' . $errWithAtt . ' ' : '') . 'Plain send: ' . $errPlain);
    membership_mail_set_last_error($combined !== '' ? $combined : 'SMTP send failed (see PHP error_log for [irme_shop_mail] lines).');
    membership_mail_debug_log('send_paid_confirm_fail', ['combined' => $combined]);
    return false;
}

/**
 * @param $conn mysqli|null
 */
function membership_mail_applicant_success(array $m, array $pay, string $verifyUrl, $conn = null): bool
{
    return membership_send_paid_confirmation_to_applicant($conn, $m, $pay, $verifyUrl);
}

/**
 * Applicant notice when payment did not complete — include resume link when possible.
 */
function membership_mail_applicant_payment_incomplete(array $m, string $resumeUrl, string $verifyUrl, string $reasonLabel): bool
{
    if (!function_exists('shop_send_mail')) {
        return false;
    }
    $to = trim((string) ($m['email'] ?? ''));
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $name = $m['full_name'] ?? 'Member';
    $no = htmlspecialchars($m['membership_no'] ?? '', ENT_QUOTES, 'UTF-8');
    $support = htmlspecialchars(membership_support_email_string(), ENT_QUOTES, 'UTF-8');
    $reasonEsc = htmlspecialchars($reasonLabel, ENT_QUOTES, 'UTF-8');
    $resumeEsc = htmlspecialchars($resumeUrl, ENT_QUOTES, 'UTF-8');
    $verifyEsc = htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8');

    $body = '<p>Dear ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ',</p>'
        . '<p>Your IRME membership application is on file, but <strong>payment was not completed</strong> (' . $reasonEsc . ').</p>'
        . '<p><strong>Membership reference:</strong> <code>' . $no . '</code></p>'
        . '<p>To <strong>activate</strong> your membership, please complete payment using the secure link below (same fee as shown on your application):</p>'
        . '<p style="margin:16px 0"><a href="' . $resumeEsc . '" style="display:inline-block;padding:12px 20px;background:#1e3a5f;color:#fff;text-decoration:none;border-radius:6px">Complete payment</a></p>'
        . '<p>Or copy this link:<br><small>' . $resumeEsc . '</small></p>'
        . '<p>After payment succeeds, you will receive a confirmation email with your membership details and certificate attachment.</p>'
        . '<p>If you were charged but see this message, wait for bank reversal or contact us with your Razorpay reference.</p>'
        . '<p>Verify status later: <a href="' . $verifyEsc . '">' . $verifyEsc . '</a></p>'
        . '<p>Support: <a href="mailto:' . $support . '">' . $support . '</a></p>'
        . '<p>Regards,<br>IRME Institute</p>';

    $bcc = (defined('SHOP_ADMIN_EMAIL') && SHOP_ADMIN_EMAIL && strcasecmp((string) SHOP_ADMIN_EMAIL, $to) !== 0) ? SHOP_ADMIN_EMAIL : null;

    return shop_send_mail($to, $name, 'Complete your IRME membership payment — ' . ($m['membership_no'] ?? ''), $body, $bcc);
}

/**
 * Row qualifies for admin “payment reminder” resend (matches list pending_payment filter intent).
 */
function membership_admin_payment_reminder_eligible(array $m): bool
{
    if (function_exists('membership_rights_suspended') && membership_rights_suspended($m)) {
        return false;
    }
    $ps = (string) ($m['payment_status'] ?? '');
    if (!in_array($ps, ['unpaid', 'pending', 'failed', 'authorized'], true)) {
        return false;
    }
    $ms = strtolower(trim((string) ($m['membership_status'] ?? '')));
    if ($ms === 'cancelled') {
        return false;
    }
    $as = strtolower(trim((string) ($m['application_status'] ?? '')));
    if ($as === 'rejected') {
        return false;
    }

    return true;
}

/**
 * Rich HTML: application summary + membership benefits (apply context) + secure payment link (admin manual resend).
 * Does not call shop_send_* — safe to use only from admin-triggered paths.
 */
function membership_email_build_pending_payment_reminder_html($conn, array $m, string $resumeUrl, string $verifyUrl): string
{
    require_once __DIR__ . '/membership_benefits_helpers.php';
    require_once __DIR__ . '/membership_html_sanitize.php';

    $name = htmlspecialchars($m['full_name'] ?? 'Member', ENT_QUOTES, 'UTF-8');
    $no = htmlspecialchars($m['membership_no'] ?? '', ENT_QUOTES, 'UTF-8');
    $email = htmlspecialchars(trim((string) ($m['email'] ?? '')), ENT_QUOTES, 'UTF-8');
    $mobile = htmlspecialchars(trim((string) ($m['mobile'] ?? '')), ENT_QUOTES, 'UTF-8');
    $feeLabel = ($m['fee_type'] ?? '') === 'discounted' ? 'Discounted (verified CMS ED book buyer)' : 'Regular';
    $amt = number_format((float) ($m['amount_payable'] ?? 0), 2);
    $appSt = htmlspecialchars((string) ($m['application_status'] ?? ''), ENT_QUOTES, 'UTF-8');
    $paySt = htmlspecialchars((string) ($m['payment_status'] ?? ''), ENT_QUOTES, 'UTF-8');
    $course = htmlspecialchars($m['course_name'] ?? MEMBERSHIP_DEFAULT_COURSE, ENT_QUOTES, 'UTF-8');
    $inst = htmlspecialchars($m['institute_name'] ?? MEMBERSHIP_DEFAULT_INSTITUTE, ENT_QUOTES, 'UTF-8');
    $council = htmlspecialchars($m['council_name'] ?? MEMBERSHIP_DEFAULT_COUNCIL, ENT_QUOTES, 'UTF-8');
    $support = htmlspecialchars(membership_support_email_string(), ENT_QUOTES, 'UTF-8');
    $resumeEsc = htmlspecialchars($resumeUrl, ENT_QUOTES, 'UTF-8');
    $verifyEsc = htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8');

    $dRaw = trim((string) ($m['district'] ?? ''));
    $sRaw = trim((string) ($m['state'] ?? ''));
    $pRaw = trim((string) ($m['pin_code'] ?? ''));
    $locRaw = trim($dRaw . ($dRaw !== '' && $sRaw !== '' ? ', ' : '') . $sRaw . ($pRaw !== '' ? ' — ' . $pRaw : ''));
    $locEsc = $locRaw !== '' ? htmlspecialchars($locRaw, ENT_QUOTES, 'UTF-8') : '';

    $benefitsHtml = '';
    if ($conn) {
        $rows = membership_benefits_fetch_for_context($conn, 'apply', (string) ($m['fee_type'] ?? ''));
        if (!empty($rows)) {
            $benefitsHtml .= '<p><strong>Why complete your membership:</strong></p><ul>';
            foreach ($rows as $row) {
                $t = htmlspecialchars($row['title'] ?? 'Benefit', ENT_QUOTES, 'UTF-8');
                $body = trim(strip_tags(membership_sanitize_public_html((string) ($row['body_html'] ?? ''))));
                $body = $body !== '' ? ' — ' . htmlspecialchars(mb_substr($body, 0, 280) . (mb_strlen($body) > 280 ? '…' : ''), ENT_QUOTES, 'UTF-8') : '';
                $benefitsHtml .= '<li><strong>' . $t . '</strong>' . $body . '</li>';
            }
            $benefitsHtml .= '</ul>';
        }
    }

    return '<p>Dear ' . $name . ',</p>'
        . '<p>Your <strong>IRME annual membership application</strong> is on file. Payment is still <strong>pending</strong>. Use the secure button below to pay the fee and activate your membership. If you already paid, allow a few minutes or contact us with your payment reference.</p>'
        . '<table style="border-collapse:collapse;max-width:560px" cellpadding="8">'
        . '<tr><td style="border:1px solid #e2e8f0;background:#f8fafc"><strong>Membership number</strong></td><td style="border:1px solid #e2e8f0"><code style="font-size:1.05em">' . $no . '</code></td></tr>'
        . '<tr><td style="border:1px solid #e2e8f0;background:#f8fafc"><strong>Name</strong></td><td style="border:1px solid #e2e8f0">' . $name . '</td></tr>'
        . '<tr><td style="border:1px solid #e2e8f0;background:#f8fafc"><strong>Email</strong></td><td style="border:1px solid #e2e8f0">' . $email . '</td></tr>'
        . '<tr><td style="border:1px solid #e2e8f0;background:#f8fafc"><strong>Mobile</strong></td><td style="border:1px solid #e2e8f0">' . $mobile . '</td></tr>'
        . '<tr><td style="border:1px solid #e2e8f0;background:#f8fafc"><strong>Application / payment status</strong></td><td style="border:1px solid #e2e8f0">' . $appSt . ' / ' . $paySt . '</td></tr>'
        . '<tr><td style="border:1px solid #e2e8f0;background:#f8fafc"><strong>Amount due</strong></td><td style="border:1px solid #e2e8f0">₹' . htmlspecialchars($amt, ENT_QUOTES, 'UTF-8') . ' <span style="color:#64748b">(' . htmlspecialchars($feeLabel, ENT_QUOTES, 'UTF-8') . ')</span></td></tr>'
        . '<tr><td style="border:1px solid #e2e8f0;background:#f8fafc"><strong>Course</strong></td><td style="border:1px solid #e2e8f0">' . $course . '</td></tr>'
        . '<tr><td style="border:1px solid #e2e8f0;background:#f8fafc"><strong>Institute</strong></td><td style="border:1px solid #e2e8f0">' . $inst . '</td></tr>'
        . '<tr><td style="border:1px solid #e2e8f0;background:#f8fafc"><strong>Council reference</strong></td><td style="border:1px solid #e2e8f0">' . $council . '</td></tr>'
        . ($locEsc !== '' ? '<tr><td style="border:1px solid #e2e8f0;background:#f8fafc"><strong>Location (submitted)</strong></td><td style="border:1px solid #e2e8f0">' . $locEsc . '</td></tr>' : '')
        . '</table>'
        . $benefitsHtml
        . '<p style="margin:20px 0"><a href="' . $resumeEsc . '" style="display:inline-block;padding:12px 22px;background:#1e3a5f;color:#fff;text-decoration:none;border-radius:6px;font-weight:600">Complete secure payment</a></p>'
        . '<p>Or copy this link into your browser:<br><small style="word-break:break-all">' . $resumeEsc . '</small></p>'
        . '<p>After payment succeeds, you will receive a confirmation email with your membership details and certificate.</p>'
        . '<p><strong>Verify later (public):</strong> <a href="' . $verifyEsc . '">' . $verifyEsc . '</a></p>'
        . '<p><small>Membership is an association and professional record with IRME and related council activities — not statutory government licensure.</small></p>'
        . '<p>Questions? <a href="mailto:' . $support . '">' . $support . '</a></p>'
        . '<p>Regards,<br><strong>IRME Institute</strong><br>' . $inst . '</p>';
}

/**
 * Admin list: resend payment link + application summary + benefits. Uses plain shop_send_mail only (no certificate).
 */
function membership_send_pending_payment_reminder_email($conn, array $m, string $verifyUrl): bool
{
    if (!function_exists('shop_send_mail')) {
        return false;
    }
    if (!membership_admin_payment_reminder_eligible($m)) {
        return false;
    }
    $to = trim((string) ($m['email'] ?? ''));
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    require_once __DIR__ . '/membership_resume.php';
    $mid = (int) ($m['id'] ?? 0);
    $resumeUrl = membership_resume_url($mid, (string) ($m['membership_no'] ?? ''));
    $body = membership_email_build_pending_payment_reminder_html($conn, $m, $resumeUrl, $verifyUrl);
    $name = $m['full_name'] ?? 'Member';
    $no = $m['membership_no'] ?? '';
    $bcc = (defined('SHOP_ADMIN_EMAIL') && SHOP_ADMIN_EMAIL && strcasecmp((string) SHOP_ADMIN_EMAIL, $to) !== 0) ? SHOP_ADMIN_EMAIL : null;

    if (function_exists('membership_mail_debug_log')) {
        membership_mail_debug_log('admin_payment_reminder_send', ['member_id' => $mid]);
    }

    return shop_send_mail($to, $name, 'Complete your IRME membership — payment link — ' . $no, $body, $bcc);
}

/**
 * Member already paid/active but a renewal (or follow-up) payment attempt failed — do not send new-member resume link.
 */
function membership_mail_member_renewal_payment_incomplete(array $m, string $renewUrl, string $verifyUrl, string $reasonLabel): bool
{
    if (!function_exists('shop_send_mail')) {
        return false;
    }
    $to = trim((string) ($m['email'] ?? ''));
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $name = $m['full_name'] ?? 'Member';
    $no = htmlspecialchars($m['membership_no'] ?? '', ENT_QUOTES, 'UTF-8');
    $support = htmlspecialchars(membership_support_email_string(), ENT_QUOTES, 'UTF-8');
    $reasonEsc = htmlspecialchars($reasonLabel, ENT_QUOTES, 'UTF-8');
    $renewEsc = htmlspecialchars($renewUrl, ENT_QUOTES, 'UTF-8');
    $verifyEsc = htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8');

    $body = '<p>Dear ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ',</p>'
        . '<p>We could not complete a <strong>membership renewal payment</strong> (' . $reasonEsc . '). Your existing record remains as shown on the verify page until you successfully renew.</p>'
        . '<p><strong>Membership reference:</strong> <code>' . $no . '</code></p>'
        . '<p>Please try again from the renewal page:</p>'
        . '<p style="margin:16px 0"><a href="' . $renewEsc . '" style="display:inline-block;padding:12px 20px;background:#1e3a5f;color:#fff;text-decoration:none;border-radius:6px">Open renewal</a></p>'
        . '<p>Verify status: <a href="' . $verifyEsc . '">' . $verifyEsc . '</a></p>'
        . '<p>Support: <a href="mailto:' . $support . '">' . $support . '</a></p>'
        . '<p>Regards,<br>IRME Institute</p>';

    $bcc = (defined('SHOP_ADMIN_EMAIL') && SHOP_ADMIN_EMAIL && strcasecmp((string) SHOP_ADMIN_EMAIL, $to) !== 0) ? SHOP_ADMIN_EMAIL : null;

    return shop_send_mail($to, $name, 'Complete your IRME membership renewal — ' . ($m['membership_no'] ?? ''), $body, $bcc);
}

/**
 * Notify admin of a new paid membership.
 */
function membership_mail_admin_success(array $m, array $pay): bool
{
    if (!function_exists('shop_send_mail') || !defined('SHOP_ADMIN_EMAIL')) {
        return false;
    }
    $adminTo = SHOP_ADMIN_EMAIL;
    $disc = ($m['fee_type'] ?? '') === 'discounted';
    $body = '<h3>New paid membership</h3>'
        . '<p><b>Name:</b> ' . htmlspecialchars($m['full_name'] ?? '') . '</p>'
        . '<p><b>Email:</b> ' . htmlspecialchars($m['email'] ?? '') . '</p>'
        . '<p><b>Mobile:</b> ' . htmlspecialchars($m['mobile'] ?? '') . '</p>'
        . '<p><b>Membership no.:</b> ' . htmlspecialchars($m['membership_no'] ?? '') . '</p>'
        . '<p><b>Amount paid:</b> ₹' . htmlspecialchars(number_format((float) ($pay['amount'] ?? 0), 2)) . '</p>'
        . '<p><b>Fee type:</b> ' . htmlspecialchars($m['fee_type'] ?? '') . ($disc ? ' (verified CMS ED book buyer)' : '') . '</p>'
        . '<p><b>Linked shop order id:</b> ' . htmlspecialchars((string) ($m['linked_order_id'] ?? '—')) . '</p>'
        . '<p><b>Razorpay payment id:</b> ' . htmlspecialchars($pay['razorpay_payment_id'] ?? '') . '</p>'
        . '<p><b>Razorpay order id:</b> ' . htmlspecialchars($pay['razorpay_order_id'] ?? '') . '</p>'
        . '<p><b>Valid until:</b> ' . htmlspecialchars($m['valid_until'] ?? '') . '</p>';

    return shop_send_mail($adminTo, 'IRME Admin', 'New IRME membership payment — ' . ($m['membership_no'] ?? ''), $body, null);
}

/**
 * Optional: admin heads-up when applicant closed Razorpay without paying (best-effort).
 */
function membership_mail_admin_dropout(int $membershipId, string $membershipNo, string $email, string $name): bool
{
    if (!function_exists('shop_send_mail') || !defined('SHOP_ADMIN_EMAIL')) {
        return false;
    }
    $body = '<p>Membership application <strong>' . htmlspecialchars($membershipNo) . '</strong> (id ' . (int) $membershipId . ') '
        . 'may have abandoned the payment modal.</p>'
        . '<p><b>Applicant:</b> ' . htmlspecialchars($name) . ' &lt;' . htmlspecialchars($email) . '&gt;</p>'
        . '<p>Status remains unpaid in the database — follow up if needed.</p>';

    return shop_send_mail(SHOP_ADMIN_EMAIL, 'IRME Admin', 'Membership payment incomplete — ' . $membershipNo, $body, null);
}

/**
 * After successful online renewal (validity extended).
 */
function membership_mail_renewal_success(array $m, array $pay, string $verifyUrl): bool
{
    if (!function_exists('shop_send_mail_with_attachments')) {
        return false;
    }
    $mainHub = htmlspecialchars(membership_public_main_landing_url(), ENT_QUOTES, 'UTF-8');
    $name = $m['full_name'] ?? 'Member';
    $no = $m['membership_no'] ?? '';
    $portalUrl = preg_replace('#/verify\.php([?#].*)?$#', '/member-access.php', $verifyUrl);
    $updatesUrl = preg_replace('#/verify\.php([?#].*)?$#', '/updates.php', $verifyUrl);

    $body = '<p>Dear ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ',</p>'
        . '<p>Thank you. Your <strong>IRME membership renewal</strong> is confirmed. Your validity has been extended.</p>'
        . '<ul>'
        . '<li><strong>Membership number:</strong> ' . htmlspecialchars($no, ENT_QUOTES, 'UTF-8') . '</li>'
        . '<li><strong>Valid from:</strong> ' . htmlspecialchars($m['valid_from'] ?? '', ENT_QUOTES, 'UTF-8') . '</li>'
        . '<li><strong>Valid until:</strong> ' . htmlspecialchars($m['valid_until'] ?? '', ENT_QUOTES, 'UTF-8') . '</li>'
        . '<li><strong>Amount paid:</strong> ₹' . htmlspecialchars(number_format((float) ($pay['amount'] ?? 0), 2)) . '</li>'
        . '</ul>'
        . '<p>Verify status: <a href="' . htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8') . '</a></p>'
        . '<p>Updates: <a href="' . htmlspecialchars($updatesUrl, ENT_QUOTES, 'UTF-8') . '">Public</a> · <a href="' . htmlspecialchars($portalUrl, ENT_QUOTES, 'UTF-8') . '">Member access</a></p>'
        . '<p>Membership information (fees, book offer, renewal): <a href="' . $mainHub . '">' . $mainHub . '</a></p>'
        . '<p><small>Membership remains an association record — not statutory licensure.</small></p>'
        . '<p>Regards,<br>IRME Institute</p>';

    $attachments = [];
    require_once __DIR__ . '/certificate_helpers.php';
    require_once __DIR__ . '/membership_certificate_pdf.php';
    if (membership_certificate_eligible($m)) {
        $certHtmlPdf = membership_build_certificate_html($m, true, true, $conn);
        $certHtmlPretty = membership_build_certificate_html($m, true, false, $conn);
        $pdf = membership_certificate_html_to_pdf_bytes($certHtmlPdf);
        if ($pdf !== null) {
            $attachments[] = ['name' => 'IRME-Membership-' . preg_replace('/[^A-Za-z0-9_-]/', '_', $no) . '.pdf', 'string' => $pdf, 'mime' => 'application/pdf'];
        } else {
            $attachments[] = ['name' => 'IRME-Membership-' . preg_replace('/[^A-Za-z0-9_-]/', '_', $no) . '.html', 'string' => $certHtmlPretty, 'mime' => 'text/html'];
        }
    }

    $to = trim((string) ($m['email'] ?? ''));
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $bcc = (defined('SHOP_ADMIN_EMAIL') && SHOP_ADMIN_EMAIL && strcasecmp((string) SHOP_ADMIN_EMAIL, $to) !== 0) ? SHOP_ADMIN_EMAIL : null;

    return shop_send_mail_with_attachments($to, $name, 'IRME membership renewed — ' . $no, $body, $bcc, $attachments);
}

/**
 * Expiry / renewal reminder (used by reminder engine).
 */
function membership_mail_renewal_reminder(array $m, string $templateKey, int $daysLeftOrExpiredDays, string $renewUrl, string $verifyUrl): bool
{
    if (!function_exists('shop_send_mail')) {
        return false;
    }
    $name = $m['full_name'] ?? 'Member';
    $no = $m['membership_no'] ?? '';
    $until = $m['valid_until'] ?? '';

    if (strpos($templateKey, 'renewal_expired') === 0) {
        $subject = 'IRME membership expired — renew to stay on record';
        $lead = 'Your IRME membership term has ended. You can renew online to continue your association record and updates.';
    } else {
        $subject = 'IRME membership renewal reminder (' . (int) $daysLeftOrExpiredDays . ' days)';
        $lead = 'Your IRME membership is due to expire on <strong>' . htmlspecialchars($until) . '</strong>. Renew soon to avoid a gap in your record.';
    }

    $body = '<p>Dear ' . htmlspecialchars($name) . ',</p>'
        . '<p>' . $lead . '</p>'
        . '<ul>'
        . '<li>Membership no.: ' . htmlspecialchars($no) . '</li>'
        . '<li>Valid until: ' . htmlspecialchars($until) . '</li>'
        . '</ul>'
        . '<p><a href="' . htmlspecialchars($renewUrl) . '">Renew membership</a> · <a href="' . htmlspecialchars($verifyUrl) . '">Verify status</a></p>'
        . '<p><small>Renewal is optional association membership — not a government licence.</small></p>'
        . '<p>Support: <a href="mailto:' . htmlspecialchars(membership_support_email_string()) . '">' . htmlspecialchars(membership_support_email_string()) . '</a></p>'
        . '<p>IRME Institute</p>';

    return shop_send_mail($m['email'] ?? '', $name, $subject, $body, null);
}

/**
 * OTP for admin “permanent delete membership” confirmation (sent to gatekeeper inbox, not the member).
 */
function membership_mail_admin_delete_otp(string $otpPlain, array $m): bool
{
    if (!function_exists('shop_send_mail')) {
        return false;
    }
    $to = membership_delete_otp_recipient_email();
    $mid = (int) ($m['id'] ?? 0);
    $no = htmlspecialchars($m['membership_no'] ?? '', ENT_QUOTES, 'UTF-8');
    $name = htmlspecialchars($m['full_name'] ?? '', ENT_QUOTES, 'UTF-8');
    $email = htmlspecialchars($m['email'] ?? '', ENT_QUOTES, 'UTF-8');
    $code = htmlspecialchars($otpPlain, ENT_QUOTES, 'UTF-8');
    $body = '<p><strong>IRME admin — membership deletion OTP</strong></p>'
        . '<p>Someone logged into the admin panel requested <strong>permanent deletion</strong> of this membership record.</p>'
        . '<ul>'
        . '<li><strong>Database id:</strong> ' . $mid . '</li>'
        . '<li><strong>Membership no.:</strong> ' . $no . '</li>'
        . '<li><strong>Name:</strong> ' . $name . '</li>'
        . '<li><strong>Email on file:</strong> ' . $email . '</li>'
        . '</ul>'
        . '<p style="font-size:1.25rem;font-weight:bold;letter-spacing:0.2em;">OTP: ' . $code . '</p>'
        . '<p>This code expires in 15 minutes. If you did not request this, ignore the email and review admin access.</p>';
    return shop_send_mail($to, 'Admin', 'IRME admin OTP — delete member #' . $mid, $body, null);
}

define('IRME_MEMBERSHIP_SEND_MEMBERSHIP_EMAILS_LOADED', true);
