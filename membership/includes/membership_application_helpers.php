<?php
/**
 * Validation, duplicate-active checks, and consent audit text for membership applications.
 */
require_once __DIR__ . '/membership_shop_eligibility.php';
require_once __DIR__ . '/membership_rights.php';

/**
 * Block new purchase if same email or mobile already has a paid, active, non-expired membership.
 */
function membership_has_overlapping_active_paid($conn, string $email, string $mobile): bool
{
    if (!$conn) {
        return false;
    }
    $emailNorm = strtolower(trim($email));
    $digits = membership_normalize_mobile_digits($mobile);
    $tail = strlen($digits) >= 10 ? substr($digits, -10) : '';

    $rs = membership_sql_rights_not_suspended($conn, '');
    $base = "SELECT id FROM memberships
         WHERE payment_status = 'paid'
           AND membership_status = 'active'
           AND application_status = 'approved'
           $rs
           AND valid_until IS NOT NULL AND valid_until >= CURDATE() ";

    if ($emailNorm !== '') {
        $stmt = mysqli_prepare($conn, $base . ' AND LOWER(TRIM(email)) = ? LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $emailNorm);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if ($res && mysqli_fetch_row($res)) {
                mysqli_stmt_close($stmt);
                return true;
            }
            mysqli_stmt_close($stmt);
        }
    }

    if (strlen($tail) === 10) {
        $stmt = mysqli_prepare(
            $conn,
            $base . " AND RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(mobile,' ',''),'-',''),'+',''),'(',''),')',''), 10) = ? LIMIT 1"
        );
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $tail);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if ($res && mysqli_fetch_row($res)) {
                mysqli_stmt_close($stmt);
                return true;
            }
            mysqli_stmt_close($stmt);
        }
    }

    return false;
}

/**
 * Human-readable audit block appended to memberships.remarks (plus any user remarks).
 */
function membership_build_consent_remarks_block(): string
{
    $ts = date('Y-m-d H:i:s');
    return "[Applicant declarations at {$ts} IST]\n"
        . "- Declared information correct\n"
        . "- Accepted terms and conditions (version " . MEMBERSHIP_TERMS_VERSION_ACTIVE . ")\n"
        . "- Acknowledged membership is subject to council / institutional rules\n"
        . "- Acknowledged educational updates are informational only; not a substitute for lawful qualification or specialist supervision\n"
        . "- Consented to receive membership-related updates by email / WhatsApp where applicable\n";
}

/**
 * Validate email format.
 */
function membership_is_valid_email(string $email): bool
{
    return (bool) filter_var(trim($email), FILTER_VALIDATE_EMAIL);
}

/**
 * Basic India-oriented PIN check (6 digits).
 */
function membership_is_valid_pin(string $pin): bool
{
    return (bool) preg_match('/^[0-9]{6}$/', $pin);
}
