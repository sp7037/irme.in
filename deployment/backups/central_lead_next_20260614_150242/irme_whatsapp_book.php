<?php

/**
 * WhatsApp deep links for CMS ED Handbook / membership funnel (conversion).
 */

if (!function_exists('irme_whatsapp_cms_ed_book_membership_url')) {
    function irme_whatsapp_cms_ed_book_membership_url(): string
    {
        return 'https://wa.me/917037444888?text=' . rawurlencode(
            'I want to buy CMS ED Handbook and get IRME membership details.'
        );
    }
}
