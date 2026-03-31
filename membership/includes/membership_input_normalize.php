<?php
/**
 * Phase 5 — Consistent normalization for comparison and storage (India-centric mobile).
 */

function membership_normalize_email(?string $email): string
{
    return strtolower(trim((string) $email));
}

/**
 * Digits only; for India often last 10 meaningful.
 */
function membership_normalize_mobile_digits(?string $mobile): string
{
    return preg_replace('/\D+/', '', (string) $mobile);
}

/**
 * Last 10 digits for duplicate heuristics (India mobile).
 */
function membership_mobile_last10(?string $mobile): string
{
    $d = membership_normalize_mobile_digits($mobile);
    if (strlen($d) >= 12 && substr($d, 0, 2) === '91') {
        $d = substr($d, -10);
    }
    if (strlen($d) >= 11 && $d[0] === '0') {
        $d = substr($d, -10);
    }
    return strlen($d) >= 10 ? substr($d, -10) : $d;
}

/**
 * PIN: 6 digits or empty.
 */
function membership_normalize_pin(?string $pin): string
{
    $p = preg_replace('/\D+/', '', (string) $pin);
    return strlen($p) === 6 ? $p : '';
}
