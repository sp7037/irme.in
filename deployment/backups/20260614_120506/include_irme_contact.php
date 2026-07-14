<?php
/**
 * Site-wide contact numbers (header, hero, enquiry CTAs).
 */
declare(strict_types=1);

if (!defined('IRME_WHATSAPP_E164')) {
    /** Main admissions WhatsApp: +91 7037444888 */
    define('IRME_WHATSAPP_E164', '917037444888');
}

if (!function_exists('irme_main_whatsapp_url')) {
    function irme_main_whatsapp_url(string $prefill = 'Hi IRME, I need admission and course guidance.'): string
    {
        $phone = preg_replace('/\D+/', '', (string) IRME_WHATSAPP_E164);
        $url = 'https://wa.me/' . $phone;
        $prefill = trim($prefill);
        if ($prefill !== '') {
            $url .= '?text=' . rawurlencode($prefill);
        }

        return $url;
    }
}
