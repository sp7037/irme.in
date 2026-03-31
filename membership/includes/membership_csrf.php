<?php
/**
 * Lightweight CSRF for membership apply → create-order POST (no framework).
 * Session must be started (include/config.php does this on public pages).
 */

/**
 * Return existing or new CSRF token for the membership form.
 */
function membership_csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }
    if (empty($_SESSION['membership_csrf_token'])) {
        $_SESSION['membership_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['membership_csrf_token'];
}

/**
 * Validate token from POST; optionally rotate token after success to limit replay.
 */
function membership_csrf_validate(?string $token, bool $rotateAfter = false): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }
    $ok = is_string($token)
        && isset($_SESSION['membership_csrf_token'])
        && hash_equals($_SESSION['membership_csrf_token'], $token);
    if ($ok && $rotateAfter) {
        unset($_SESSION['membership_csrf_token']);
    }
    return $ok;
}
