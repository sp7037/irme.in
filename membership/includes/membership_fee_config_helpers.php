<?php
/**
 * Admin DB overrides for membership fees + effective fee resolution.
 * Priority: row in membership_fee_config (id=1) → env vars → constants in membership_constants.php
 */
require_once __DIR__ . '/membership_constants.php';

function membership_fee_config_table_exists(?mysqli $conn): bool
{
    if (!$conn) {
        return false;
    }
    $r = mysqli_query($conn, "SHOW TABLES LIKE 'membership_fee_config'");
    return $r && mysqli_num_rows($r) > 0;
}

/**
 * @return array{fee_regular_inr:float,fee_book_buyer_inr:float,fee_renewal_inr:float,updated_at:?string}|null
 */
function membership_fee_config_fetch_row(?mysqli $conn): ?array
{
    if (!membership_fee_config_table_exists($conn)) {
        return null;
    }
    $r = mysqli_query($conn, 'SELECT fee_regular_inr, fee_book_buyer_inr, fee_renewal_inr, updated_at FROM membership_fee_config WHERE id=1 LIMIT 1');
    if (!$r) {
        return null;
    }
    $row = mysqli_fetch_assoc($r);
    if (!$row) {
        return null;
    }
    return [
        'fee_regular_inr' => (float) $row['fee_regular_inr'],
        'fee_book_buyer_inr' => (float) $row['fee_book_buyer_inr'],
        'fee_renewal_inr' => (float) $row['fee_renewal_inr'],
        'updated_at' => $row['updated_at'] ?? null,
    ];
}

/**
 * @return string|null Error message, or null on success
 */
function membership_fee_config_save(mysqli $conn, float $regular, float $book, float $renewal): ?string
{
    if (!membership_fee_config_table_exists($conn)) {
        return 'Database table membership_fee_config is missing. Run membership/sql/membership_fee_config.sql.';
    }
    if ($regular < 0 || $book < 0 || $renewal < 0) {
        return 'Amounts cannot be negative.';
    }
    if ($regular > 9999999 || $book > 9999999 || $renewal > 9999999) {
        return 'One or more amounts are too large.';
    }
    $stmt = mysqli_prepare(
        $conn,
        'INSERT INTO membership_fee_config (id, fee_regular_inr, fee_book_buyer_inr, fee_renewal_inr, updated_at)
         VALUES (1, ?, ?, ?, NOW())
         ON DUPLICATE KEY UPDATE
           fee_regular_inr = VALUES(fee_regular_inr),
           fee_book_buyer_inr = VALUES(fee_book_buyer_inr),
           fee_renewal_inr = VALUES(fee_renewal_inr),
           updated_at = NOW()'
    );
    if (!$stmt) {
        return 'Could not prepare save: ' . mysqli_error($conn);
    }
    mysqli_stmt_bind_param($stmt, 'ddd', $regular, $book, $renewal);
    if (!mysqli_stmt_execute($stmt)) {
        $err = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        return 'Save failed: ' . $err;
    }
    mysqli_stmt_close($stmt);
    return null;
}

/** Effective regular new-member fee. Pass $conn so admin DB values apply. */
function membership_fee_regular_inr(?mysqli $conn = null): float
{
    $row = membership_fee_config_fetch_row($conn);
    if ($row && array_key_exists('fee_regular_inr', $row)) {
        $v = (float) $row['fee_regular_inr'];
        if ($v >= 0) {
            return $v;
        }
    }
    $e = getenv('MEMBERSHIP_FEE_REGULAR_INR');
    if ($e !== false && $e !== '' && is_numeric($e)) {
        return max(0.0, (float) $e);
    }
    return MEMBERSHIP_FEE_REGULAR_INR;
}

/** Effective book-buyer discounted fee. */
function membership_fee_book_buyer_inr(?mysqli $conn = null): float
{
    $row = membership_fee_config_fetch_row($conn);
    if ($row && array_key_exists('fee_book_buyer_inr', $row)) {
        $v = (float) $row['fee_book_buyer_inr'];
        if ($v >= 0) {
            return $v;
        }
    }
    $e = getenv('MEMBERSHIP_FEE_BOOK_BUYER_INR');
    if ($e !== false && $e !== '' && is_numeric($e)) {
        return max(0.0, (float) $e);
    }
    return MEMBERSHIP_FEE_BOOK_BUYER_INR;
}

/** Effective renewal fee. */
function membership_fee_renewal_inr(?mysqli $conn = null): float
{
    $row = membership_fee_config_fetch_row($conn);
    if ($row && array_key_exists('fee_renewal_inr', $row)) {
        $v = (float) $row['fee_renewal_inr'];
        if ($v >= 0) {
            return $v;
        }
    }
    $e = getenv('MEMBERSHIP_RENEWAL_FEE_INR');
    if ($e !== false && $e !== '' && is_numeric($e)) {
        return max(0.0, (float) $e);
    }
    return MEMBERSHIP_RENEWAL_FEE_INR;
}
