<?php
/**
 * Signed resume URL for pending membership payment (mirrors shop order_resume pattern).
 */
require_once __DIR__ . '/membership_constants.php';

function membership_resume_hmac(int $membershipId, string $membershipNo): string
{
    $secret = membership_resume_secret();
    return hash_hmac('sha256', (string) $membershipId . '|' . $membershipNo, $secret);
}

function membership_resume_url(int $membershipId, string $membershipNo): string
{
    global $BASE_URL;
    if (!isset($BASE_URL)) {
        $BASE_URL = '';
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
    $scheme = $https ? 'https' : 'http';
    $host = preg_replace('/:\d+$/', '', strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'))));
    $root = $scheme . '://' . $host . $BASE_URL;
    $token = membership_resume_hmac($membershipId, $membershipNo);
    return $root . '/membership/complete-payment.php?id=' . $membershipId . '&token=' . rawurlencode($token);
}

function membership_resume_verify(int $membershipId, string $membershipNo, string $token): bool
{
    if ($token === '') {
        return false;
    }
    $expected = membership_resume_hmac($membershipId, $membershipNo);
    return hash_equals($expected, $token);
}
