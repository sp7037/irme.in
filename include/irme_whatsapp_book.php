<?php

/**
 * WhatsApp deep links for CMS ED Handbook / membership funnel (conversion).
 */

if (!function_exists('irme_whatsapp_cms_ed_book_membership_url')) {
    function irme_whatsapp_cms_ed_book_membership_url(): string
    {
        require_once __DIR__ . '/irme_contact.php';
        $message = 'I want to buy CMS ED Handbook and get IRME membership details.';

        return irme_whatsapp_counselling_url($message, [
            'course' => 'CMS ED Handbook and Membership',
            'source' => 'whatsapp',
            'cta' => 'cms_ed_book_membership',
            'form_context' => 'cms_ed_book_whatsapp',
            'page_url' => (string) ($_SERVER['REQUEST_URI'] ?? ''),
            'utm_source' => (string) ($_GET['utm_source'] ?? ''),
            'utm_medium' => (string) ($_GET['utm_medium'] ?? ''),
            'utm_campaign' => (string) ($_GET['utm_campaign'] ?? ''),
            'utm_content' => (string) ($_GET['utm_content'] ?? ''),
            'utm_term' => (string) ($_GET['utm_term'] ?? ''),
        ]);
    }
}
