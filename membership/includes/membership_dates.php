<?php
/**
 * Validity windows: 12 months from issue / payment success; renewal extends end date (Phase 2+).
 * Pure helpers — no bootstrap; caller must have set timezone (e.g. Asia/Kolkata in site/admin config).
 */
require_once __DIR__ . '/membership_rights.php';

/** Membership term length for new issues / renewals (months). */
const MEMBERSHIP_TERM_MONTHS = 12;

/**
 * Compute valid_from / valid_until / renewal_due_date from a paid-at or issue datetime.
 * Uses calendar months (same day-of-month when possible; PHP adjusts end-of-month overflow).
 *
 * @param string $anchorDatetime 'Y-m-d H:i:s' or 'Y-m-d' — payment success or manual issue time.
 * @return array{valid_from:string,valid_until:string,renewal_due:string} Date strings Y-m-d
 */
function membership_compute_validity_from_anchor(string $anchorDatetime): array
{
    $ts = strtotime($anchorDatetime);
    if ($ts === false) {
        $ts = time();
    }
    $dt = new DateTime('@' . $ts);
    $dt->setTimezone(new DateTimeZone(date_default_timezone_get()));
    $from = $dt->format('Y-m-d');
    // One calendar year from anchor: membership stays active through valid_until (inclusive).
    $dt->modify('+' . MEMBERSHIP_TERM_MONTHS . ' months');
    $until = $dt->format('Y-m-d');
    return [
        'valid_from' => $from,
        'valid_until' => $until,
        'renewal_due' => $until,
    ];
}

/**
 * Derive display status for public verify: combines stored membership_status with calendar expiry.
 * Does not expose PII beyond what caller passes in.
 *
 * @param array $row Subset of memberships row (membership_status, valid_until, application_status, payment_status).
 * @return array{effective_label:string,is_active:bool,valid_until:?string}
 */
function membership_public_effective_status(array $row): array
{
    $validUntil = $row['valid_until'] ?? null;
    $stored = $row['membership_status'] ?? 'pending';
    $today = date('Y-m-d');

    if (membership_rights_suspended($row)) {
        return ['effective_label' => 'Suspended', 'is_active' => false, 'valid_until' => $validUntil];
    }

    if ($stored === 'cancelled') {
        return ['effective_label' => 'Cancelled', 'is_active' => false, 'valid_until' => $validUntil];
    }

    $paid = ($row['payment_status'] ?? '') === 'paid';
    $approved = ($row['application_status'] ?? '') === 'approved';

    if ($paid && $approved && $validUntil && $validUntil >= $today) {
        return ['effective_label' => 'Active', 'is_active' => true, 'valid_until' => $validUntil];
    }

    if ($paid && $approved && $validUntil && $validUntil < $today) {
        return ['effective_label' => 'Expired', 'is_active' => false, 'valid_until' => $validUntil];
    }

    if ($stored === 'expired') {
        return ['effective_label' => 'Expired', 'is_active' => false, 'valid_until' => $validUntil];
    }

    if (!$paid || !$approved) {
        return [
            'effective_label' => 'Not active',
            'is_active' => false,
            'valid_until' => $validUntil,
        ];
    }

    return ['effective_label' => 'Pending', 'is_active' => false, 'valid_until' => $validUntil];
}

/**
 * When renewing: new period starts day after previous valid_until (or from payment date — business rule).
 * Phase 1: helper only; payment flow will call in Phase 2.
 *
 * @param string $previousValidUntil Y-m-d last valid day of prior term.
 * @param string $paymentDatetime When renewal payment succeeded.
 */
function membership_compute_renewal_window(string $previousValidUntil, string $paymentDatetime): array
{
    $start = date('Y-m-d', strtotime($previousValidUntil . ' +1 day'));
    $payTs = strtotime($paymentDatetime) ?: time();
    // If payment is late, start from max(pay date, day after old end) — simple rule for Phase 2.
    $payDate = date('Y-m-d', $payTs);
    if ($payDate > $start) {
        $start = $payDate;
    }
    $dt = new DateTime($start, new DateTimeZone(date_default_timezone_get()));
    $dt->modify('+' . MEMBERSHIP_TERM_MONTHS . ' months');
    return [
        'valid_from' => $start,
        'valid_until' => $dt->format('Y-m-d'),
        'renewal_due' => $dt->format('Y-m-d'),
    ];
}
