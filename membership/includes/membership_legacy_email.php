<?php
/**
 * Admin-only: email legacy (imported) members with membership details + certificate + ID card.
 * Kept separate from annual paid-confirmation resend (list.php) for clarity and logging.
 */
require_once __DIR__ . '/membership_rights.php';

/** Log template_key for membership_notifications_log — distinct from renewal/broadcast keys. */
function membership_legacy_admin_email_template_key(): string
{
    return 'admin_legacy_certificate_email';
}

function membership_legacy_is_plan(array $m): bool
{
    return ($m['membership_plan'] ?? '') === 'legacy_5_year';
}

/**
 * Whether admin may send the legacy certificate bundle (paid legacy record, not suspended/cancelled).
 */
function membership_legacy_admin_send_eligible(array $m): bool
{
    if (!membership_legacy_is_plan($m)) {
        return false;
    }
    if (membership_rights_suspended($m)) {
        return false;
    }
    if (($m['payment_status'] ?? '') !== 'paid' || ($m['application_status'] ?? '') !== 'approved') {
        return false;
    }
    if (strtolower((string) ($m['membership_status'] ?? '')) === 'cancelled') {
        return false;
    }
    $em = trim((string) ($m['email'] ?? ''));

    return $em !== '' && filter_var($em, FILTER_VALIDATE_EMAIL);
}

/**
 * @return array{0:?string,1:?string} [error, normalized Y-m-d or null]
 */
function membership_legacy_normalize_date_ymd(string $raw): array
{
    $raw = trim($raw);
    if ($raw === '') {
        return ['Date is required.', null];
    }
    $dt = DateTime::createFromFormat('Y-m-d', $raw);
    if ($dt instanceof DateTime && $dt->format('Y-m-d') === $raw) {
        return [null, $raw];
    }

    return ['Use valid from / until in YYYY-MM-DD format.', null];
}

/**
 * Resolve a paid payment row for email amount line (last_payment_id or latest paid).
 *
 * @return array<string,mixed>|null
 */
function membership_legacy_resolve_paid_payment($conn, array $m): ?array
{
    $mid = (int) ($m['id'] ?? 0);
    if ($mid <= 0 || !$conn) {
        return null;
    }
    $lastPid = (int) ($m['last_payment_id'] ?? 0);
    if ($lastPid > 0) {
        $rp = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM membership_payments WHERE id=$lastPid LIMIT 1"));
        if ($rp && ($rp['payment_status'] ?? '') === 'paid') {
            return $rp;
        }
    }
    $q = mysqli_query($conn, "SELECT * FROM membership_payments WHERE membership_id=$mid AND payment_status='paid' ORDER BY id DESC LIMIT 1");
    if ($q && mysqli_num_rows($q) > 0) {
        return mysqli_fetch_assoc($q);
    }

    return null;
}

/**
 * Validate admin-entered payment for legacy email when no membership_payments row exists.
 *
 * @param array<string,string|float> $capture amount, received_on, method, utr
 * @return array{0:?string,1:?array} [error or null, normalized capture]
 */
function membership_legacy_validate_payment_capture(array $capture): array
{
    $amountRaw = isset($capture['amount']) ? trim((string) $capture['amount']) : '';
    $recv = isset($capture['received_on']) ? trim((string) $capture['received_on']) : '';
    $method = strtolower(trim((string) ($capture['method'] ?? 'cash')));
    $method = $method === 'online' ? 'online' : 'cash';
    $utr = trim((string) ($capture['utr'] ?? ''));

    if ($amountRaw === '') {
        return ['Enter the payment amount (received offline).', null];
    }
    $amount = (float) str_replace(',', '', $amountRaw);
    $amount = max(0.0, min(9999999.99, $amount));
    if ($amount <= 0) {
        return ['Enter a payment amount greater than zero.', null];
    }
    if ($recv === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $recv)) {
        return ['Choose a valid payment received date (YYYY-MM-DD).', null];
    }
    if ($method === 'online' && $utr === '') {
        return ['For online / UPI / bank payment, enter the UTR or reference number.', null];
    }
    if ($method === 'cash' && $utr !== '') {
        return ['For cash, leave the UTR / reference field empty.', null];
    }

    return [null, [
        'amount' => $amount,
        'received_on' => $recv,
        'method' => $method,
        'utr' => $utr,
    ]];
}

/**
 * Insert OFFLINE-* payment row and link memberships.last_payment_id (same pattern as add_offline_member.php).
 *
 * @param array<string,mixed> $normalized from membership_legacy_validate_payment_capture
 * @return array{ok:bool,payment?:array,error?:string}
 */
function membership_legacy_insert_offline_payment_row($conn, array $m, array $normalized, int $adminAid): array
{
    $mid = (int) ($m['id'] ?? 0);
    if ($mid <= 0 || !$conn) {
        return ['ok' => false, 'error' => 'Invalid membership.'];
    }

    $amount = (float) ($normalized['amount'] ?? 0);
    $recv = (string) ($normalized['received_on'] ?? '');
    $method = (string) ($normalized['method'] ?? 'cash');
    $utr = (string) ($normalized['utr'] ?? '');

    $paidAt = $recv . ' 12:00:00';
    $amtStr = number_format($amount, 2, '.', '');
    $offId = 'OFFLINE-' . strtoupper(bin2hex(random_bytes(8)));
    $offId = substr($offId, 0, 40);
    $offEsc = mysqli_real_escape_string($conn, $offId);
    $amtEsc = mysqli_real_escape_string($conn, $amtStr);
    $rzPaySql = ($method === 'online')
        ? "'" . mysqli_real_escape_string($conn, $utr) . "'"
        : 'NULL';
    $rawJson = json_encode([
        'source' => 'admin_legacy_email',
        'method' => $method,
        'utr' => $method === 'online' ? $utr : null,
        'received_on' => $recv,
        'admin_aid' => $adminAid,
    ], JSON_UNESCAPED_UNICODE);
    $rawEsc = mysqli_real_escape_string($conn, $rawJson);
    $paidEsc = mysqli_real_escape_string($conn, $paidAt);

    mysqli_begin_transaction($conn);

    $sqlPay = "INSERT INTO membership_payments (
        membership_id, razorpay_order_id, amount, currency, payment_status,
        razorpay_payment_id, paid_at, raw_response_json, updated_at
    ) VALUES (
        $mid, '$offEsc', '$amtEsc', 'INR', 'paid',
        $rzPaySql, '$paidEsc', '$rawEsc', NOW()
    )";

    if (!mysqli_query($conn, $sqlPay)) {
        mysqli_rollback($conn);

        return ['ok' => false, 'error' => 'Could not save payment row: ' . mysqli_error($conn)];
    }

    $payId = (int) mysqli_insert_id($conn);
    if ($payId <= 0) {
        mysqli_rollback($conn);

        return ['ok' => false, 'error' => 'Payment row could not be created.'];
    }

    if (!mysqli_query($conn, "UPDATE memberships SET last_payment_id=$payId, amount_payable='$amtEsc', payment_status='paid', updated_at=NOW() WHERE id=$mid LIMIT 1")) {
        mysqli_rollback($conn);

        return ['ok' => false, 'error' => 'Could not link payment to membership: ' . mysqli_error($conn)];
    }

    mysqli_commit($conn);

    $pay = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM membership_payments WHERE id=$payId LIMIT 1"));

    return ['ok' => true, 'payment' => is_array($pay) ? $pay : null];
}

/**
 * Persist validity dates on the membership row before emailing (optional).
 */
function membership_legacy_persist_validity_dates($conn, int $membershipId, string $validFrom, string $validUntil, string $renewalDue): bool
{
    if (!$conn || $membershipId <= 0) {
        return false;
    }
    $vf = mysqli_real_escape_string($conn, $validFrom);
    $vu = mysqli_real_escape_string($conn, $validUntil);
    $rd = mysqli_real_escape_string($conn, $renewalDue);

    return (bool) mysqli_query(
        $conn,
        "UPDATE memberships SET valid_from='$vf', valid_until='$vu', renewal_due_date='$rd',
         certificate_issue_mode='instant', issued_at=COALESCE(issued_at, NOW()), updated_at=NOW()
         WHERE id=$membershipId"
    );
}

/**
 * Send legacy membership email (certificate + ID) with explicit validity window.
 *
 * @param array<string,mixed> $paymentCapture Optional keys: amount, received_on, method, utr — required when no paid membership_payments row exists.
 * @return array{ok:bool,error?:string}
 */
function membership_legacy_admin_send_certificate_email(
    $conn,
    array $m,
    string $verifyUrl,
    string $validFromRaw,
    string $validUntilRaw,
    string $renewalDueRaw,
    bool $persistDates,
    array $paymentCapture = [],
    int $adminAid = 0
): array {
    require_once __DIR__ . '/send_membership_emails.php';

    if (!membership_legacy_admin_send_eligible($m)) {
        return ['ok' => false, 'error' => 'This record is not eligible for legacy certificate email (plan, payment, or rights).'];
    }

    [$e1, $vf] = membership_legacy_normalize_date_ymd($validFromRaw);
    [$e2, $vu] = membership_legacy_normalize_date_ymd($validUntilRaw);
    if ($e1 !== null) {
        return ['ok' => false, 'error' => $e1];
    }
    if ($e2 !== null) {
        return ['ok' => false, 'error' => $e2];
    }
    if ($vf === null || $vu === null) {
        return ['ok' => false, 'error' => 'Valid from and valid until are required.'];
    }
    if ($vu < $vf) {
        return ['ok' => false, 'error' => 'Valid until must be on or after valid from.'];
    }

    $renewalDue = trim($renewalDueRaw);
    if ($renewalDue === '') {
        $renewalDue = $vu;
    } else {
        [$e3, $rdNorm] = membership_legacy_normalize_date_ymd($renewalDue);
        if ($e3 !== null) {
            return ['ok' => false, 'error' => 'Renewal due: ' . $e3];
        }
        $renewalDue = $rdNorm ?? $vu;
    }

    $pay = membership_legacy_resolve_paid_payment($conn, $m);
    if ($pay === null) {
        [$capErr, $normCap] = membership_legacy_validate_payment_capture($paymentCapture);
        if ($capErr !== null || $normCap === null) {
            return [
                'ok' => false,
                'error' => $capErr !== null
                    ? $capErr
                    : 'No paid membership payment row on file. Enter amount, payment date, and mode below (same as offline payment recording), then send again.',
            ];
        }
        $ins = membership_legacy_insert_offline_payment_row($conn, $m, $normCap, $adminAid);
        if (empty($ins['ok']) || empty($ins['payment'])) {
            return ['ok' => false, 'error' => (string) ($ins['error'] ?? 'Could not record payment.')];
        }
        $pay = $ins['payment'];
        $midReload = (int) ($m['id'] ?? 0);
        $ref = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE id=$midReload LIMIT 1"));
        if ($ref) {
            $m = $ref;
        }
    }

    $mid = (int) ($m['id'] ?? 0);
    if ($persistDates && $conn) {
        membership_legacy_persist_validity_dates($conn, $mid, $vf, $vu, $renewalDue);
        $ref = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE id=$mid LIMIT 1"));
        if ($ref) {
            $m = $ref;
        }
    }

    $overrides = [
        'valid_from' => $vf,
        'valid_until' => $vu,
        'renewal_due_date' => $renewalDue,
        'certificate_issue_mode' => 'instant',
    ];

    $no = (string) ($m['membership_no'] ?? '');
    $ok = membership_send_paid_confirmation_to_applicant($conn, $m, $pay, $verifyUrl, [
        'member_overrides' => $overrides,
        'email_variant' => 'legacy',
        'subject' => 'Your IRME legacy membership details — ' . $no,
        'log_template_key' => membership_legacy_admin_email_template_key(),
        'legacy_admin_force_attach' => true,
    ]);

    if ($ok) {
        return ['ok' => true];
    }

    $detail = function_exists('membership_mail_last_error') ? membership_mail_last_error() : '';

    return ['ok' => false, 'error' => $detail !== '' ? $detail : 'Email could not be sent.'];
}
