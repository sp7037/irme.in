<?php
/**
 * Apply coupon - returns discount amount
 */
require_once dirname(dirname(__DIR__)) . '/include/config.php';
header('Content-Type: application/json');

$code = trim($_POST['code'] ?? $_GET['code'] ?? '');
$subtotal = floatval($_POST['subtotal'] ?? $_GET['subtotal'] ?? 0);

if (!$code || $subtotal <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

if (!$conn) {
    echo json_encode(['success' => false, 'error' => 'Service unavailable']);
    exit;
}

$code = mysqli_real_escape_string($conn, strtoupper($code));

// Base query (no valid_from/valid_until so it works if those columns are missing on live)
$sql = "SELECT * FROM shop_coupons WHERE UPPER(code) = '{$code}' AND is_active = 1 LIMIT 1";
$res = mysqli_query($conn, $sql);
$row = $res ? mysqli_fetch_assoc($res) : null;

// Optional: filter by date if columns exist (no error if they don't)
if ($row) {
    $hasValidFrom = isset($row['valid_from']);
    $hasValidUntil = isset($row['valid_until']);
    $now = date('Y-m-d H:i:s');
    if ($hasValidFrom && $row['valid_from'] !== null && $row['valid_from'] > $now) $row = null;
    if ($row && $hasValidUntil && $row['valid_until'] !== null && $row['valid_until'] < $now) $row = null;
}

if (!$row) {
    echo json_encode(['success' => false, 'error' => 'Invalid or expired coupon']);
    exit;
}

$maxUses = (int)($row['max_uses'] ?? 0);
if ($maxUses > 0 && (int)($row['used_count'] ?? 0) >= $maxUses) {
    echo json_encode(['success' => false, 'error' => 'Coupon limit reached']);
    exit;
}

$minOrder = floatval($row['min_order'] ?? 0);
if ($subtotal < $minOrder) {
    echo json_encode(['success' => false, 'error' => 'Minimum order amount: ₹' . number_format($minOrder, 0)]);
    exit;
}

$type = $row['discount_type'] ?? 'percent';
$value = floatval($row['discount_value'] ?? 0);

if ($type === 'percent') {
    $discount = round($subtotal * $value / 100, 2);
} else {
    $discount = min($value, $subtotal);
}

$total = max(0, $subtotal - $discount);

echo json_encode([
    'success' => true,
    'discount' => $discount,
    'total' => $total,
    'message' => 'Coupon applied successfully'
]);
