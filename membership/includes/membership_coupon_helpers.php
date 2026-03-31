<?php
/**
 * Membership coupon helpers (flat discount, regular fee only).
 */

function membership_coupon_table_exists(?mysqli $conn): bool
{
    if (!$conn) {
        return false;
    }
    $r = mysqli_query($conn, "SHOW TABLES LIKE 'membership_coupon_config'");
    return $r && mysqli_num_rows($r) > 0;
}

function membership_coupon_has_usage_columns(?mysqli $conn): bool
{
    if (!membership_coupon_table_exists($conn)) {
        return false;
    }
    $r1 = mysqli_query($conn, "SHOW COLUMNS FROM membership_coupon_config LIKE 'max_uses'");
    $r2 = mysqli_query($conn, "SHOW COLUMNS FROM membership_coupon_config LIKE 'used_count'");
    return ($r1 && mysqli_num_rows($r1) > 0) && ($r2 && mysqli_num_rows($r2) > 0);
}

/**
 * @return array{coupon_code:string,flat_discount_inr:float,max_uses:?int,used_count:int,is_active:int,updated_at:?string}|null
 */
function membership_coupon_fetch_active_row(?mysqli $conn): ?array
{
    if (!membership_coupon_table_exists($conn)) {
        return null;
    }
    if (membership_coupon_has_usage_columns($conn)) {
        $sql = "SELECT coupon_code, flat_discount_inr, max_uses, used_count, is_active, updated_at FROM membership_coupon_config WHERE id=1 LIMIT 1";
    } else {
        $sql = "SELECT coupon_code, flat_discount_inr, is_active, updated_at FROM membership_coupon_config WHERE id=1 LIMIT 1";
    }
    $r = mysqli_query($conn, $sql);
    if (!$r) {
        return null;
    }
    $row = mysqli_fetch_assoc($r);
    if (!$row) {
        return null;
    }
    return [
        'coupon_code' => (string) ($row['coupon_code'] ?? ''),
        'flat_discount_inr' => (float) ($row['flat_discount_inr'] ?? 0),
        'max_uses' => isset($row['max_uses']) && $row['max_uses'] !== null ? (int) $row['max_uses'] : null,
        'used_count' => (int) ($row['used_count'] ?? 0),
        'is_active' => (int) ($row['is_active'] ?? 0),
        'updated_at' => $row['updated_at'] ?? null,
    ];
}

function membership_coupon_normalize_code(string $code): string
{
    return strtoupper(trim($code));
}

/**
 * @return string|null
 */
function membership_coupon_save(mysqli $conn, string $code, float $flatDiscount, bool $isActive, ?int $maxUses = null): ?string
{
    if (!membership_coupon_table_exists($conn)) {
        return 'Database table membership_coupon_config is missing.';
    }
    $code = membership_coupon_normalize_code($code);
    if ($isActive && $code === '') {
        return 'Coupon code is required when coupon is active.';
    }
    if ($flatDiscount < 0) {
        return 'Flat discount cannot be negative.';
    }
    if ($maxUses !== null && $maxUses < 1) {
        return 'Max uses must be at least 1, or blank for unlimited.';
    }
    if (!preg_match('/^[A-Z0-9_-]{0,40}$/', $code)) {
        return 'Coupon code can contain only A-Z, 0-9, underscore, dash.';
    }

    if (membership_coupon_has_usage_columns($conn)) {
        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO membership_coupon_config (id, coupon_code, flat_discount_inr, max_uses, is_active, updated_at)
             VALUES (1, ?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE
               coupon_code=VALUES(coupon_code),
               flat_discount_inr=VALUES(flat_discount_inr),
               max_uses=VALUES(max_uses),
               is_active=VALUES(is_active),
               updated_at=NOW()'
        );
        if (!$stmt) {
            return 'Could not prepare save: ' . mysqli_error($conn);
        }
        $activeInt = $isActive ? 1 : 0;
        $maxUsesSql = $maxUses;
        mysqli_stmt_bind_param($stmt, 'sdii', $code, $flatDiscount, $maxUsesSql, $activeInt);
    } else {
        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO membership_coupon_config (id, coupon_code, flat_discount_inr, is_active, updated_at)
             VALUES (1, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE
               coupon_code=VALUES(coupon_code),
               flat_discount_inr=VALUES(flat_discount_inr),
               is_active=VALUES(is_active),
               updated_at=NOW()'
        );
        if (!$stmt) {
            return 'Could not prepare save: ' . mysqli_error($conn);
        }
        $activeInt = $isActive ? 1 : 0;
        mysqli_stmt_bind_param($stmt, 'sdi', $code, $flatDiscount, $activeInt);
    }

    if (!mysqli_stmt_execute($stmt)) {
        $err = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        return 'Save failed: ' . $err;
    }
    mysqli_stmt_close($stmt);
    return null;
}

/**
 * @return array{valid:bool,reason:string,discount_inr:float,code:string,max_uses:?int,used_count:int}
 */
function membership_coupon_validate(?mysqli $conn, string $inputCode): array
{
    $norm = membership_coupon_normalize_code($inputCode);
    if ($norm === '') {
        return ['valid' => false, 'reason' => 'empty', 'discount_inr' => 0.0, 'code' => '', 'max_uses' => null, 'used_count' => 0];
    }
    $row = membership_coupon_fetch_active_row($conn);
    if (!$row || (int) $row['is_active'] !== 1) {
        return ['valid' => false, 'reason' => 'inactive', 'discount_inr' => 0.0, 'code' => $norm, 'max_uses' => null, 'used_count' => 0];
    }
    if (membership_coupon_normalize_code((string) $row['coupon_code']) !== $norm) {
        return ['valid' => false, 'reason' => 'mismatch', 'discount_inr' => 0.0, 'code' => $norm, 'max_uses' => $row['max_uses'], 'used_count' => $row['used_count']];
    }
    $discount = max(0.0, (float) $row['flat_discount_inr']);
    if ($discount <= 0) {
        return ['valid' => false, 'reason' => 'zero_discount', 'discount_inr' => 0.0, 'code' => $norm, 'max_uses' => $row['max_uses'], 'used_count' => $row['used_count']];
    }
    if ($row['max_uses'] !== null && $row['used_count'] >= $row['max_uses']) {
        return ['valid' => false, 'reason' => 'limit_reached', 'discount_inr' => 0.0, 'code' => $norm, 'max_uses' => $row['max_uses'], 'used_count' => $row['used_count']];
    }
    return ['valid' => true, 'reason' => 'ok', 'discount_inr' => $discount, 'code' => $norm, 'max_uses' => $row['max_uses'], 'used_count' => $row['used_count']];
}

function membership_coupon_consume_use(mysqli $conn, string $code): bool
{
    if (!membership_coupon_has_usage_columns($conn)) {
        return true;
    }
    $norm = membership_coupon_normalize_code($code);
    if ($norm === '') {
        return false;
    }
    $esc = mysqli_real_escape_string($conn, $norm);
    $sql = "UPDATE membership_coupon_config
            SET used_count = used_count + 1, updated_at=NOW()
            WHERE id=1 AND is_active=1 AND UPPER(coupon_code)='$esc'
              AND (max_uses IS NULL OR used_count < max_uses)";
    mysqli_query($conn, $sql);
    return mysqli_affected_rows($conn) > 0;
}

