<?php
/**
 * Signed resume link for pending shop orders (complete payment later).
 * Requires: mail_config.php loaded (SHOP_ORDER_RESUME_SECRET).
 */
if (!function_exists('shop_get_public_base_url')) {
    function shop_get_public_base_url(): string
    {
        if (defined('SHOP_PUBLIC_BASE_URL') && is_string(SHOP_PUBLIC_BASE_URL) && SHOP_PUBLIC_BASE_URL !== '') {
            return rtrim(SHOP_PUBLIC_BASE_URL, '/');
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
        $scheme = $https ? 'https' : 'http';
        $host = preg_replace('/:\d+$/', '', strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'))));
        global $BASE_URL, $SHOP_BASE;
        $basePath = isset($BASE_URL) ? (string) $BASE_URL : '';
        return $scheme . '://' . $host . $basePath;
    }
}

if (!function_exists('shop_order_resume_token')) {
    function shop_order_resume_token(int $orderId, string $orderNumber): string
    {
        if (!defined('SHOP_ORDER_RESUME_SECRET') || SHOP_ORDER_RESUME_SECRET === '') {
            return '';
        }
        return hash_hmac('sha256', (string) $orderId . '|' . $orderNumber, SHOP_ORDER_RESUME_SECRET);
    }
}

if (!function_exists('shop_order_resume_url')) {
    function shop_order_resume_url(int $orderId, string $orderNumber): string
    {
        $token = shop_order_resume_token($orderId, $orderNumber);
        if ($token === '') {
            return '';
        }
        global $SHOP_BASE;
        $root = shop_get_public_base_url();
        $shopPath = isset($SHOP_BASE) ? (string) $SHOP_BASE : '/shop';
        return $root . $shopPath . '/complete-payment.php?order=' . $orderId . '&token=' . rawurlencode($token);
    }
}

if (!function_exists('shop_verify_order_resume_token')) {
    function shop_verify_order_resume_token(int $orderId, string $orderNumber, string $token): bool
    {
        if ($token === '' || !defined('SHOP_ORDER_RESUME_SECRET') || SHOP_ORDER_RESUME_SECRET === '') {
            return false;
        }
        $expected = shop_order_resume_token($orderId, $orderNumber);
        return $expected !== '' && hash_equals($expected, $token);
    }
}
