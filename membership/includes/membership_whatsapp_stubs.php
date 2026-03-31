<?php
/**
 * Phase 4 — WhatsApp placeholders for membership broadcasts.
 *
 * Existing site: shop pending orders use wa.me deep links (admin/shop/pending-reminder-api.php),
 * not a Business API gateway. No Interakt/Twilio integration in this repo for membership.
 *
 * Application form records consent for “email and, where used, WhatsApp” in declarations.
 * When a gateway is chosen, implement membership_whatsapp_queue_or_send() below.
 */

/**
 * Future: send or queue $plainText to member mobile. Return true on acceptance.
 * For now: no-op false — admin can copy whatsapp_text from update editor manually.
 *
 * @param array $member memberships row
 */
function membership_whatsapp_send_member_stub($conn, array $member, string $plainText): bool
{
    // Placeholder — do not call external APIs until credentials and templates are approved.
    if ($plainText === '') {
        return false;
    }
    return false;
}

/**
 * Normalize Indian mobile for wa.me (10 digits) — same idea as shop; not invoked until integration.
 */
function membership_whatsapp_normalize_in_mobile(?string $raw): ?string
{
    $d = preg_replace('/\D+/', '', (string) $raw);
    if (strlen($d) === 12 && substr($d, 0, 2) === '91') {
        $d = substr($d, -10);
    }
    if (strlen($d) === 11 && $d[0] === '0') {
        $d = substr($d, 1);
    }
    if (strlen($d) !== 10) {
        return null;
    }
    return $d;
}
