<?php
/**
 * Shop email config – separate from main site for easier maintenance.
 * Sends via srworld.dev2024@gmail.com (SMTP). All admin notifications (new order, reminders, dispatched) go to SHOP_ADMIN_EMAIL.
 * To use mail.irme.in: set HOST to mail.irme.in, PORT 465, SECURE 'ssl', USER/PASS to info@irme.in credentials.
 */
if (!defined('SHOP_MAIL_LOADED')) {
    define('SHOP_MAIL_LOADED', true);
    define('SHOP_MAIL_HOST', 'smtp.gmail.com');
    define('SHOP_MAIL_PORT', 587);
    define('SHOP_MAIL_USER', 'srworld.dev2024@gmail.com');
    define('SHOP_MAIL_PASS', 'xfvqpprbkqgmackq');
    define('SHOP_MAIL_FROM_EMAIL', 'srworld.dev2024@gmail.com');
    define('SHOP_MAIL_FROM_NAME', 'IRME Institute');
    define('SHOP_MAIL_SECURE', 'tls'); // 'tls' for 587, 'ssl' for 465 (mail.irme.in)
    // Admin email – new order, 12h reminders until dispatched, dispatched confirmation all go here
    define('SHOP_ADMIN_EMAIL', 's7037444888@gmail.com');
    // Secret for signed "complete payment" links (change on live; can use env SHOP_ORDER_RESUME_SECRET)
    if (!defined('SHOP_ORDER_RESUME_SECRET')) {
        $resume = getenv('SHOP_ORDER_RESUME_SECRET');
        define('SHOP_ORDER_RESUME_SECRET', $resume !== false && $resume !== '' ? $resume : 'irme-shop-resume-change-me-2026');
    }
    // Strongly recommended on production: https://irme.in — ensures payment links & product images in mail
    // use a public HTTPS URL (Gmail fetches <img src>; localhost or http:// breaks thumbnails).
    if (!defined('SHOP_PUBLIC_BASE_URL')) {
        $pub = getenv('SHOP_PUBLIC_BASE_URL');
        define('SHOP_PUBLIC_BASE_URL', $pub !== false && $pub !== '' ? rtrim($pub, '/') : '');
    }
}
