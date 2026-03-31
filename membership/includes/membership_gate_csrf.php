<?php
/**
 * Phase 5 — Separate CSRF namespace for public “gate” forms (certificate, member portal)
 * so they do not rotate or clash with apply/renew payment CSRF tokens.
 */
function membership_gate_csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }
    if (empty($_SESSION['membership_gate_csrf_token'])) {
        $_SESSION['membership_gate_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['membership_gate_csrf_token'];
}

function membership_gate_csrf_validate(?string $token, bool $rotateAfterSuccess = false): bool
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }
    $ok = is_string($token)
        && isset($_SESSION['membership_gate_csrf_token'])
        && hash_equals($_SESSION['membership_gate_csrf_token'], $token);
    if ($ok && $rotateAfterSuccess) {
        unset($_SESSION['membership_gate_csrf_token']);
    }
    return $ok;
}
