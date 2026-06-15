<?php
declare(strict_types=1);

if (!defined('IRME_MBBS_POPUP_CSRF_SECRET')) {
    define('IRME_MBBS_POPUP_CSRF_SECRET', getenv('IRME_MBBS_POPUP_CSRF_SECRET') ?: 'irme-mbbs-abroad-popup-2026-local-csrf');
}

if (!function_exists('irme_mbbs_popup_csrf_create')) {
    function irme_mbbs_popup_csrf_create(): string
    {
        $ts = (string) time();
        $nonce = bin2hex(random_bytes(16));
        $mac = hash_hmac('sha256', $ts . '|' . $nonce, IRME_MBBS_POPUP_CSRF_SECRET);

        return $ts . ':' . $nonce . ':' . $mac;
    }
}

if (!function_exists('irme_mbbs_popup_csrf_valid')) {
    function irme_mbbs_popup_csrf_valid(string $token, int $ttlSeconds = 7200): bool
    {
        $parts = explode(':', $token);
        if (count($parts) !== 3) {
            return false;
        }
        [$ts, $nonce, $mac] = $parts;
        if (!ctype_digit($ts) || !preg_match('/^[a-f0-9]{32}$/', $nonce) || !preg_match('/^[a-f0-9]{64}$/', $mac)) {
            return false;
        }
        $age = time() - (int) $ts;
        if ($age < 0 || $age > $ttlSeconds) {
            return false;
        }
        $expected = hash_hmac('sha256', $ts . '|' . $nonce, IRME_MBBS_POPUP_CSRF_SECRET);

        return hash_equals($expected, $mac);
    }
}
