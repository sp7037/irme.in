<?php
/**
 * Helpers to detect "verified CMS ED book buyer" for discounted membership fee (Phase 2 wiring).
 * Read-only queries — safe to call from application form before Razorpay.
 */
require_once __DIR__ . '/membership_fee_config_helpers.php';

/**
 * Return shop product id for CMS ED book, or null.
 */
function membership_get_cms_ed_product_id($conn): ?int
{
    if (!$conn) {
        return null;
    }
    $slug = MEMBERSHIP_CMS_ED_BOOK_SLUG;
    $stmt = mysqli_prepare($conn, 'SELECT id FROM shop_products WHERE slug = ? AND is_active = 1 LIMIT 1');
    if (!$stmt) {
        return null;
    }
    mysqli_stmt_bind_param($stmt, 's', $slug);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return $row ? (int) $row['id'] : null;
}

/**
 * Find a paid (or dispatched) book order for email + optional phone match.
 * Strongest signal: status IN ('paid','shiprocket_sent','dispatched') AND razorpay_payment_id IS NOT NULL.
 *
 * @return array|null shop_orders row or null
 */
function membership_find_verified_book_order_for_contact($conn, string $email, string $mobile = ''): ?array
{
    if (!$conn || $email === '') {
        return null;
    }
    $pid = membership_get_cms_ed_product_id($conn);
    if (!$pid) {
        return null;
    }
    $emailNorm = strtolower(trim($email));
    $emailEsc = mysqli_real_escape_string($conn, $emailNorm);

    // Primary: paid/dispatched + payment id + line item for CMS ED product.
    $sql = "SELECT o.* FROM shop_orders o
            INNER JOIN shop_order_items i ON i.order_id = o.id AND i.product_id = " . (int) $pid . "
            WHERE LOWER(TRIM(o.customer_email)) = '$emailEsc'
              AND o.status IN ('paid','shiprocket_sent','dispatched')
              AND o.razorpay_payment_id IS NOT NULL AND o.razorpay_payment_id != ''
            ORDER BY o.id DESC LIMIT 1";
    $r = mysqli_query($conn, $sql);
    $row = $r ? mysqli_fetch_assoc($r) : null;
    if ($row) {
        return $row;
    }

    // Optional stricter check: also match mobile digits if provided.
    if ($mobile !== '') {
        $digits = preg_replace('/\D+/', '', $mobile);
        if (strlen($digits) >= 10) {
            $digitsEsc = mysqli_real_escape_string($conn, $digits);
            $sql2 = "SELECT o.* FROM shop_orders o
                INNER JOIN shop_order_items i ON i.order_id = o.id AND i.product_id = " . (int) $pid . "
                WHERE LOWER(TRIM(o.customer_email)) = '$emailEsc'
                  AND REPLACE(REPLACE(REPLACE(REPLACE(o.customer_phone,' ',''),'-',''),'+',''),'(','') LIKE '%" . $digitsEsc . "%'
                  AND o.status IN ('paid','shiprocket_sent','dispatched')
                  AND o.razorpay_payment_id IS NOT NULL AND o.razorpay_payment_id != ''
                ORDER BY o.id DESC LIMIT 1";
            $r2 = mysqli_query($conn, $sql2);
            $row2 = $r2 ? mysqli_fetch_assoc($r2) : null;
            if ($row2) {
                return $row2;
            }
        }
    }

    return null;
}

/**
 * Normalise mobile to digits only (compare last 10 for India numbers).
 */
function membership_normalize_mobile_digits(string $mobile): string
{
    return preg_replace('/\D+/', '', $mobile);
}

/**
 * Optional book order reference (e.g. IRME-XXXXXX): must match shop_orders.order_number,
 * same email as on the order, paid/dispatched CMS ED line, captured payment.
 */
function membership_find_verified_book_order_by_order_number($conn, string $orderNumber, string $applicantEmail): ?array
{
    if (!$conn || trim($orderNumber) === '' || trim($applicantEmail) === '') {
        return null;
    }
    $pid = membership_get_cms_ed_product_id($conn);
    if (!$pid) {
        return null;
    }
    $on = trim($orderNumber);
    $onEsc = mysqli_real_escape_string($conn, $on);
    $emailNorm = strtolower(trim($applicantEmail));
    $emailEsc = mysqli_real_escape_string($conn, $emailNorm);

    $sql = "SELECT o.* FROM shop_orders o
            INNER JOIN shop_order_items i ON i.order_id = o.id AND i.product_id = " . (int) $pid . "
            WHERE o.order_number = '$onEsc'
              AND LOWER(TRIM(o.customer_email)) = '$emailEsc'
              AND o.status IN ('paid','shiprocket_sent','dispatched')
              AND o.razorpay_payment_id IS NOT NULL AND o.razorpay_payment_id != ''
            LIMIT 1";
    $r = mysqli_query($conn, $sql);
    $row = $r ? mysqli_fetch_assoc($r) : null;
    return $row ?: null;
}

/**
 * Resolve discounted fee using server-side rules only (never trust client amount).
 * Priority: valid order reference + email match → else email/phone CMS ED paid order → else regular fee.
 *
 * @return array{fee_type:string,amount:float,linked_order_id:?int,matched_via:string,order_row:?array}
 */
function membership_resolve_fee_and_link($conn, string $email, string $mobile, string $orderReference = ''): array
{
    $regular = [
        'fee_type' => 'regular',
        'amount' => membership_fee_regular_inr($conn),
        'linked_order_id' => null,
        'matched_via' => 'none',
        'order_row' => null,
    ];
    if (!$conn) {
        return $regular;
    }

    if (trim($orderReference) !== '') {
        $byRef = membership_find_verified_book_order_by_order_number($conn, $orderReference, $email);
        if ($byRef) {
            return [
                'fee_type' => 'discounted',
                'amount' => membership_fee_book_buyer_inr($conn),
                'linked_order_id' => (int) $byRef['id'],
                'matched_via' => 'order_reference',
                'order_row' => $byRef,
            ];
        }
    }

    $byContact = membership_find_verified_book_order_for_contact($conn, $email, $mobile);
    if ($byContact) {
        return [
            'fee_type' => 'discounted',
            'amount' => membership_fee_book_buyer_inr($conn),
            'linked_order_id' => (int) $byContact['id'],
            'matched_via' => 'email_or_phone',
            'order_row' => $byContact,
        ];
    }

    return $regular;
}
