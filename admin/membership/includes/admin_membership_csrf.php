<?php
/**
 * Phase 5 — CSRF for admin membership POST actions (session-bound, shared across forms on same page).
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}

function admin_membership_csrf_token(): string
{
    if (empty($_SESSION['membership_admin_csrf'])) {
        $_SESSION['membership_admin_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['membership_admin_csrf'];
}

function admin_membership_csrf_validate(?string $token): bool
{
    return is_string($token)
        && $token !== ''
        && isset($_SESSION['membership_admin_csrf'])
        && hash_equals($_SESSION['membership_admin_csrf'], $token);
}
