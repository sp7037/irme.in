<?php
/**
 * Phase 4 — HTML email wrapper for member bulletins (reuses shop SMTP).
 */
$membershipSiteRoot = dirname(__DIR__, 2);
$mc = $membershipSiteRoot . '/shop/includes/mail_config.php';
$ml = $membershipSiteRoot . '/shop/includes/mailer.php';
if (is_file($mc)) {
    require_once $mc;
}
if (is_file($ml)) {
    require_once $ml;
}

function membership_build_broadcast_email_html(string $mainHtml, string $portalUrl = ''): string
{
    $portal = '';
    if ($portalUrl !== '') {
        $portal = '<p style="font-family:sans-serif;font-size:14px;margin-top:16px"><a href="' . htmlspecialchars($portalUrl) . '">Open member updates (sign in with your membership number and email)</a></p>';
    }
    return '<div style="font-family:Georgia,serif;font-size:16px;line-height:1.6;color:#1e293b">'
        . $mainHtml
        . '</div>'
        . $portal
        . '<p style="font-family:sans-serif;font-size:12px;line-height:1.5;color:#64748b;margin-top:24px;border-top:1px solid #e2e8f0;padding-top:12px">'
        . 'This message provides <strong>educational and professional support information</strong> for IRME members. '
        . 'It is not individualized medical advice, does not guarantee any clinical outcome, and does not replace statutory registration, licensure, or specialist supervision where required.'
        . '</p>';
}

function membership_send_broadcast_email(string $toEmail, string $toName, string $subject, string $htmlBody): bool
{
    if (!function_exists('shop_send_mail')) {
        return false;
    }
    return shop_send_mail(
        $toEmail,
        $toName,
        $subject,
        $htmlBody,
        defined('SHOP_ADMIN_EMAIL') ? SHOP_ADMIN_EMAIL : null
    );
}
