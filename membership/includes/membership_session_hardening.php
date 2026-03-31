<?php
/**
 * Phase 5 — Clear isolated session keys so payment / renewal / portal / cert flows do not leak state.
 * Call at safe entry points only (avoid clearing mid-checkout).
 */

function membership_session_clear_renewal_keys(): void
{
    unset(
        $_SESSION['membership_renew_mid'],
        $_SESSION['membership_renew_payment_id'],
        $_SESSION['membership_renew_rz_order_id'],
        $_SESSION['membership_renew_success_id'],
        $_SESSION['membership_renew_snap_id'],
        $_SESSION['membership_renew_snap_ts']
    );
}

function membership_session_clear_new_member_success_keys(): void
{
    unset(
        $_SESSION['membership_success_id'],
        $_SESSION['membership_success_snapshot'],
        $_SESSION['membership_success_ts']
    );
}

function membership_session_clear_member_portal(): void
{
    unset($_SESSION['membership_portal_mid'], $_SESSION['membership_portal_exp']);
}

function membership_session_clear_certificate_tokens(): void
{
    unset($_SESSION['membership_cert_tokens']);
}

/**
 * Starting a fresh application: drop renewal/success snapshots that could confuse messaging.
 */
function membership_session_on_new_application_start(): void
{
    membership_session_clear_renewal_keys();
    membership_session_clear_new_member_success_keys();
}

/**
 * Entering renewal flow landing: reduce chance user thinks post-payment success still applies.
 */
function membership_session_on_renew_landing(): void
{
    membership_session_clear_new_member_success_keys();
}
