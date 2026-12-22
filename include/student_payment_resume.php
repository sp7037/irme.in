<?php
/**
 * Signed resume URL for student registration fee (₹199) — mirrors shop/order_resume.php.
 */
require_once __DIR__ . '/student_application.php';

if (!function_exists('irme_student_reg_fee_secret')) {
    function irme_student_reg_fee_secret(): string
    {
        if (defined('STUDENT_REG_PAY_SECRET') && STUDENT_REG_PAY_SECRET !== '') {
            return (string) STUDENT_REG_PAY_SECRET;
        }
        if (defined('RAZORPAY_WEBHOOK_SECRET') && RAZORPAY_WEBHOOK_SECRET !== '') {
            return (string) RAZORPAY_WEBHOOK_SECRET;
        }
        $env = getenv('RAZORPAY_WEBHOOK_SECRET');
        if ($env !== false && $env !== '') {
            return (string) $env;
        }
        // Must match include/config.php default (admin/ajax loads admin config without webhook secret).
        return 'InsMethod@2026@';
    }
}

if (!function_exists('irme_student_pay_token')) {
    function irme_student_pay_token(int $studentId, string $email): string
    {
        return hash_hmac('sha256', (string) $studentId . '|' . strtolower(trim($email)), irme_student_reg_fee_secret());
    }
}

if (!function_exists('irme_student_pay_verify_token')) {
    function irme_student_pay_verify_token(int $studentId, string $email, string $token): bool
    {
        if ($token === '') {
            return false;
        }
        return hash_equals(irme_student_pay_token($studentId, $email), $token);
    }
}

if (!function_exists('irme_student_public_base_url')) {
    function irme_student_public_base_url(): string
    {
        if (defined('IRME_STUDENT_PUBLIC_BASE_URL') && IRME_STUDENT_PUBLIC_BASE_URL !== '') {
            return rtrim((string) IRME_STUDENT_PUBLIC_BASE_URL, '/');
        }

        $rawHost = strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost')));
        $host = preg_replace('/:\d+$/', '', $rawHost);
        $isLocal = in_array($host, ['localhost', '127.0.0.1', '::1', 'irme.local'], true);

        if (!$isLocal && ($host === 'irme.in' || $host === 'www.irme.in')) {
            return 'https://irme.in';
        }
        if ($isLocal) {
            return 'http://' . $rawHost;
        }

        global $BASE_URL;
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
        $scheme = $https ? 'https' : 'http';
        $basePath = isset($BASE_URL) ? (string) $BASE_URL : '';
        if ($basePath === '' && defined('IRME_SITE_BASE_PATH')) {
            $basePath = (string) IRME_SITE_BASE_PATH;
        }
        if ($basePath === '' && isset($GLOBALS['siteBaseUrl']) && is_string($GLOBALS['siteBaseUrl']) && $GLOBALS['siteBaseUrl'] !== '') {
            return rtrim($GLOBALS['siteBaseUrl'], '/');
        }

        return $scheme . '://' . $host . $basePath;
    }
}

if (!function_exists('irme_student_registration_pay_url')) {
    function irme_student_registration_pay_url(int $studentId, string $email): string
    {
        $token = irme_student_pay_token($studentId, $email);
        return irme_student_public_base_url() . '/pay-registration.php?id=' . $studentId . '&token=' . rawurlencode($token);
    }
}
