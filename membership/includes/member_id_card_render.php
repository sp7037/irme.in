<?php
if (defined('IRME_MEMBER_ID_CARD_RENDERER_LOADED')) {
    return;
}

/**
 * Shared source-of-truth renderer for member ID card.
 * Modes:
 * - dashboard: responsive on page
 * - pdf: fixed dimensions for PDF fidelity
 * - email_attachment: fixed dimensions (same as pdf)
 */
function membership_render_member_id_card_html(array $card, array $options = []): string
{
    $mode = (string) ($options['mode'] ?? 'dashboard');
    $cardId = (string) ($options['card_id'] ?? 'memberIdCard');
    $includeStyle = array_key_exists('include_style', $options) ? (bool) $options['include_style'] : true;

    $name = htmlspecialchars((string) ($card['member_name'] ?? 'Member'), ENT_QUOTES, 'UTF-8');
    $membershipNo = htmlspecialchars((string) ($card['membership_no'] ?? ''), ENT_QUOTES, 'UTF-8');
    $email = htmlspecialchars((string) ($card['email'] ?? ''), ENT_QUOTES, 'UTF-8');
    $status = htmlspecialchars((string) ($card['status'] ?? 'Pending'), ENT_QUOTES, 'UTF-8');
    $validUntil = htmlspecialchars((string) ($card['valid_upto'] ?? 'Not available'), ENT_QUOTES, 'UTF-8');

    $tarbiyatLogo = htmlspecialchars((string) ($card['tarbiyat_logo_src'] ?? ''), ENT_QUOTES, 'UTF-8');
    $councilLogo = htmlspecialchars((string) ($card['council_logo_src'] ?? ''), ENT_QUOTES, 'UTF-8');
    $whoLogo = htmlspecialchars((string) ($card['who_logo_src'] ?? ''), ENT_QUOTES, 'UTF-8');
    $photoSrc = (string) ($card['photo_src'] ?? '');
    $qrSrc = htmlspecialchars((string) ($card['qr_src'] ?? ''), ENT_QUOTES, 'UTF-8');

    $pdfMode = ($mode === 'pdf' || $mode === 'email_attachment');
    $modeClass = $pdfMode ? 'mode-pdf' : 'mode-dashboard';

    if ($photoSrc !== '') {
        $photoHtml = '<img src="' . htmlspecialchars($photoSrc, ENT_QUOTES, 'UTF-8') . '" alt="Member Photo">';
    } elseif ($pdfMode) {
        // Dompdf: table layout (not flex) so placeholder matches annual/PDF pipeline reliably.
        $photoHtml = '<table width="100%" height="100%" cellpadding="0" cellspacing="0" style="height:100%;min-height:200px;border-collapse:collapse;"><tr>'
            . '<td align="center" valign="middle" style="color:#53678d;font-size:13px;line-height:1.35;">'
            . '<span style="font-size:28px;line-height:1;display:block;margin-bottom:6px;">👤</span>Photo required</td></tr></table>';
    } else {
        $photoHtml = '<div class="id-photo-placeholder"><div class="icon">👤</div><div>Photo Required</div></div>';
    }

    $style = '<style>'
        . '.irm-id-card-wrap{position:relative;}'
        . '.irm-id-card{position:relative;overflow:hidden;border:1px solid #d6e1f7;border-radius:14px;background:#f6f7fa;color:#1f3762;}'
        . '.irm-id-card .watermark{position:absolute;left:0;right:0;top:0;bottom:0;background:url("' . $whoLogo . '") center 57% no-repeat;background-size:280px auto;opacity:.06;z-index:0;}'
        . '.irm-id-card .content{position:relative;z-index:2;}'
        . '.irm-id-head{background:#1d63bf;color:#fff;padding:14px 16px 15px;}'
        . '.irm-id-head table{width:100%;border-collapse:collapse;}'
        . '.irm-id-logo-cell{width:100px;text-align:center;vertical-align:middle;}'
        . '.irm-id-logo-box{display:inline-block;background:#fff;border-radius:10px;padding:4px;line-height:0;}'
        . '.irm-id-logo-box img{display:block;width:74px;height:74px;object-fit:contain;}'
        . '.irm-id-head-center{text-align:center;vertical-align:middle;padding:0 8px;}'
        . '.irm-id-head-center .t1{font-size:17px;font-weight:700;line-height:1.2;letter-spacing:.1px;color:#fff;}'
        . '.irm-id-head-center .t2{font-size:11px;line-height:1.35;color:#e8f1ff;margin-top:2px;}'
        . '.irm-id-pill{display:inline-block;margin-top:8px;background:#fff;border:1px solid rgba(139,0,0,.22);color:#8b0000;font-size:24px;font-weight:700;line-height:1;padding:4px 14px;border-radius:999px;box-shadow:0 2px 8px rgba(0,0,0,.18);}'
        . '.irm-id-body{padding:16px 18px 12px;background:#f6f7fa;}'
        . '.irm-id-body table.layout{width:100%;border-collapse:collapse;}'
        . '.irm-id-meta-cell{vertical-align:top;padding-right:18px;}'
        . '.irm-id-photo-cell{width:210px;vertical-align:top;text-align:right;}'
        . '.irm-id-meta{width:100%;border-collapse:collapse;}'
        . '.irm-id-meta td{padding:6px 0;border-bottom:1px dashed #d8e4f6;font-size:13px;line-height:1.22;}'
        . '.irm-id-meta td.k{color:#40567e;font-weight:600;}'
        . '.irm-id-meta td.v{color:#173765;font-weight:700;text-align:right;}'
        . '.irm-id-photo{width:170px;height:210px;border:2px solid #d9e3f9;border-radius:10px;overflow:hidden;background:#f7faff;margin-left:auto;}'
        . '.irm-id-photo img{width:100%;height:100%;object-fit:cover;display:block;}'
        . '.id-photo-placeholder{height:100%;display:flex;align-items:center;justify-content:center;flex-direction:column;color:#53678d;font-size:13px;}'
        . '.id-photo-placeholder .icon{font-size:34px;margin-bottom:6px;}'
        . '.irm-id-foot{position:relative;background:#1d63bf;height:66px;}'
        . '.irm-id-qr{position:absolute;left:50%;top:-38px;margin-left:-44px;width:88px;height:88px;background:#fff;border:2px solid #d0def8;border-radius:8px;padding:5px;box-shadow:0 4px 10px rgba(0,0,0,.12);} '
        . '.irm-id-qr img{width:100%;height:100%;display:block;object-fit:contain;}'
        . '.mode-dashboard .irm-id-card{max-width:980px;margin:0 auto;}'
        . '.mode-pdf .irm-id-card{width:720px;max-width:720px;margin:0 auto;border-radius:14px;}'
        . '.mode-pdf .irm-id-head{padding:14px 16px 15px;}'
        . '.mode-pdf .irm-id-head table{table-layout:fixed;}'
        . '.mode-pdf .irm-id-logo-cell{width:84px;}'
        . '.mode-pdf .irm-id-logo-box img{width:68px;height:68px;}'
        . '.mode-pdf .irm-id-head-center{padding:0 4px;}'
        . '.mode-pdf .irm-id-head-center .t1{font-size:15px;line-height:1.08;white-space:nowrap;}'
        . '.mode-pdf .irm-id-head-center .t2{font-size:10px;line-height:1.2;white-space:nowrap;}'
        . '.mode-pdf .irm-id-pill{font-size:17px;padding:4px 18px;white-space:nowrap;line-height:1.05;}'
        . '.mode-pdf .irm-id-body{padding:16px 18px 12px;}'
        . '.mode-pdf .irm-id-body table.layout{table-layout:fixed;}'
        . '.mode-pdf .irm-id-meta td{font-size:13px;}'
        . '.mode-pdf .irm-id-photo-cell{width:210px;}'
        . '.mode-pdf .irm-id-foot{height:66px;}'
        . '@media (max-width:768px){.mode-dashboard .irm-id-body table.layout,.mode-dashboard .irm-id-body tbody,.mode-dashboard .irm-id-body tr,.mode-dashboard .irm-id-meta-cell,.mode-dashboard .irm-id-photo-cell{display:block;width:100% !important;}.mode-dashboard .irm-id-photo{margin:14px auto 0;}}'
        . '</style>';

    $html = ($includeStyle ? $style : '')
        . '<div class="irm-id-card-wrap ' . $modeClass . '">'
        . '<div class="irm-id-card" id="' . htmlspecialchars($cardId, ENT_QUOTES, 'UTF-8') . '">'
        . '<div class="watermark"></div>'
        . '<div class="content">'
        . '<div class="irm-id-head"><table><tr>'
        . '<td class="irm-id-logo-cell"><span class="irm-id-logo-box"><img src="' . $tarbiyatLogo . '" alt="Tarbiyat Logo"></span></td>'
        . '<td class="irm-id-head-center"><div class="t1">All India Paramedical Council (IRME)</div><div class="t2">IRME INSTITUTE runing under atrabiyat sociotech foundation Delhi</div><div class="irm-id-pill">Membership I.D. Card</div></td>'
        . '<td class="irm-id-logo-cell"><span class="irm-id-logo-box"><img src="' . $councilLogo . '" alt="IRME Council Logo"></span></td>'
        . '</tr></table></div>'
        . '<div class="irm-id-body"><table class="layout"><tr>'
        . '<td class="irm-id-meta-cell"><table class="irm-id-meta">'
        . '<tr><td class="k">Member Name</td><td class="v">' . $name . '</td></tr>'
        . '<tr><td class="k">Membership No</td><td class="v">' . $membershipNo . '</td></tr>'
        . '<tr><td class="k">Email</td><td class="v">' . $email . '</td></tr>'
        . '<tr><td class="k">Status</td><td class="v">' . $status . '</td></tr>'
        . '<tr><td class="k">Valid Upto</td><td class="v">' . $validUntil . '</td></tr>'
        . '</table></td>'
        . '<td class="irm-id-photo-cell"><div class="irm-id-photo">' . $photoHtml . '</div></td>'
        . '</tr></table></div>'
        . '<div class="irm-id-foot"><div class="irm-id-qr">' . ($qrSrc !== '' ? '<img src="' . $qrSrc . '" alt="Verify QR">' : '') . '</div></div>'
        . '</div></div></div>';

    return $html;
}

function membership_render_member_id_card_document(array $card, array $options = []): string
{
    $mode = (string) ($options['mode'] ?? 'pdf');
    $cardId = (string) ($options['card_id'] ?? 'memberIdCardMail');
    $cardHtml = membership_render_member_id_card_html($card, [
        'mode' => $mode,
        'include_style' => true,
        'card_id' => $cardId,
    ]);

    $bodyPadding = ($mode === 'pdf' || $mode === 'email_attachment') ? 12 : 18;

    return '<!doctype html><html><head><meta charset="utf-8"><title>Membership I.D. Card</title><!-- irme-idcard-mail: shared-template-v2 --></head>'
        . '<body style="margin:0;padding:' . (int) $bodyPadding . 'px;background:#ffffff;font-family:Arial,sans-serif;">'
        . $cardHtml
        . '</body></html>';
}

define('IRME_MEMBER_ID_CARD_RENDERER_LOADED', true);
