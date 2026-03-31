<?php
/**
 * Renewal eligibility and validity extension (same membership row, new membership_payments + membership_renewals).
 */
require_once __DIR__ . '/membership_dates.php';
require_once __DIR__ . '/membership_fee_config_helpers.php';
require_once __DIR__ . '/membership_rights.php';
require_once __DIR__ . '/certificate_helpers.php';

/**
 * Whether any gateway payment is still open for this membership.
 */
function membership_has_pending_gateway_payment($conn, int $membershipId): bool
{
    if (!$conn || $membershipId <= 0) {
        return false;
    }
    $r = mysqli_query(
        $conn,
        "SELECT id FROM membership_payments WHERE membership_id=$membershipId AND payment_status IN ('pending','created') LIMIT 1"
    );
    return $r && mysqli_fetch_row($r);
}

/**
 * @return array{eligible:bool,reason:string,fee:float}
 */
function membership_renewal_eligibility($conn, array $m): array
{
    $fee = membership_fee_renewal_inr($conn);
    if (($m['payment_status'] ?? '') !== 'paid' || ($m['application_status'] ?? '') !== 'approved') {
        return ['eligible' => false, 'reason' => 'Membership is not in a paid, approved state.', 'fee' => $fee];
    }
    if (($m['membership_status'] ?? '') === 'cancelled') {
        return ['eligible' => false, 'reason' => 'This membership has been cancelled.', 'fee' => $fee];
    }
    if (membership_rights_suspended($m)) {
        return ['eligible' => false, 'reason' => 'This membership has been suspended. Renewal is not available until IRME restores access.', 'fee' => $fee];
    }
    $vu = $m['valid_until'] ?? null;
    if (!$vu) {
        return ['eligible' => false, 'reason' => 'No validity end date on record. Contact support.', 'fee' => $fee];
    }
    $today = date('Y-m-d');
    $daysLeft = (int) floor((strtotime($vu) - strtotime($today)) / 86400);

    if ($vu < $today) {
        return ['eligible' => true, 'reason' => 'Your membership has expired. You can renew for another year.', 'fee' => $fee];
    }
    if ($daysLeft <= MEMBERSHIP_EARLY_RENEWAL_DAYS_BEFORE_EXPIRY) {
        return ['eligible' => true, 'reason' => 'You can renew early before your current term ends.', 'fee' => $fee];
    }
    return ['eligible' => false, 'reason' => 'Renewal opens when you are within ' . MEMBERSHIP_EARLY_RENEWAL_DAYS_BEFORE_EXPIRY . ' days of expiry, or after expiry.', 'fee' => $fee];
}

/**
 * Compute new validity after a successful renewal payment.
 * Active (not yet expired): extend from day after current valid_until.
 * Expired: new 12-month term from payment date.
 *
 * @return array{valid_from:string,valid_until:string,renewal_due:string}
 */
function membership_compute_validity_after_renewal(array $m, string $paidAtDatetime): array
{
    $today = date('Y-m-d', strtotime($paidAtDatetime));
    $vu = $m['valid_until'] ?? '';
    if ($vu && $vu >= $today) {
        return membership_compute_renewal_window($vu, $paidAtDatetime);
    }
    return membership_compute_validity_from_anchor($paidAtDatetime);
}

/**
 * Apply renewal after Razorpay verify: payment row paid, membership_renewals row, extend membership.
 * Idempotent if payment row already paid.
 *
 * @return bool True if membership row was updated this call.
 */
function membership_complete_renewal_payment($conn, int $membershipId, int $paymentRowId, string $razorpayPaymentId, string $razorpaySignature, string $rawJson): bool
{
    if (!$conn) {
        return false;
    }
    $pay = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM membership_payments WHERE id=$paymentRowId AND membership_id=$membershipId LIMIT 1"));
    if (!$pay || ($pay['payment_status'] ?? '') === 'paid') {
        return false;
    }

    $now = date('Y-m-d H:i:s');
    $pidEsc = mysqli_real_escape_string($conn, $razorpayPaymentId);
    $sigEsc = mysqli_real_escape_string($conn, $razorpaySignature);
    $rawEsc = mysqli_real_escape_string($conn, $rawJson);

    mysqli_query(
        $conn,
        "UPDATE membership_payments SET razorpay_payment_id='$pidEsc', razorpay_signature='$sigEsc',
         payment_status='paid', paid_at='$now', raw_response_json='$rawEsc', updated_at=NOW()
         WHERE id=$paymentRowId AND payment_status <> 'paid'"
    );
    if (mysqli_affected_rows($conn) === 0) {
        return false;
    }

    $m = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE id=$membershipId LIMIT 1"));
    if (!$m) {
        return false;
    }

    $prevUntil = $m['valid_until'] ?? null;
    $v = membership_compute_validity_after_renewal($m, $now);
    $vf = mysqli_real_escape_string($conn, $v['valid_from']);
    $vu = mysqli_real_escape_string($conn, $v['valid_until']);
    $rd = mysqli_real_escape_string($conn, $v['renewal_due']);
    $prevSql = $prevUntil ? "'" . mysqli_real_escape_string($conn, $prevUntil) . "'" : 'NULL';

    mysqli_query(
        $conn,
        "INSERT INTO membership_renewals (membership_id, membership_payment_id, previous_valid_until, new_valid_until, notes)
         VALUES ($membershipId, $paymentRowId, $prevSql, '$vu', 'Online renewal')"
    );

    $certSetSql = '';
    if (membership_schema_has_certificate_no($conn)) {
        $newCert = membership_certificate_new_unique_value($conn);
        $certSetSql = ", certificate_no='" . mysqli_real_escape_string($conn, $newCert) . "'";
    }

    mysqli_query(
        $conn,
        "UPDATE memberships SET
            valid_from='$vf',
            valid_until='$vu',
            renewal_due_date='$rd',
            membership_status='active',
            last_payment_id=$paymentRowId" . $certSetSql . ",
            updated_at=NOW()
         WHERE id=$membershipId"
    );

    return true;
}
