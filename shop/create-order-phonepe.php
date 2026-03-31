<?php
/**
 * Create order for PhonePe Pay Page flow (no SDK). Inserts order, then redirects to phonepe_create_payment.php.
 */
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$productId = (int)($_POST['product_id'] ?? 0);
$subtotal = floatval($_POST['subtotal'] ?? 0);
$discountAmount = floatval($_POST['discount_amount'] ?? 0);
$total = floatval($_POST['total'] ?? 0);
$couponCode = trim($_POST['coupon_code'] ?? '');

$name = trim($_POST['customer_name'] ?? '');
$email = trim($_POST['customer_email'] ?? '');
$phone = trim($_POST['customer_phone'] ?? '');
$pincode = preg_replace('/[^0-9]/', '', $_POST['shipping_pincode'] ?? '');
$state = trim($_POST['shipping_state'] ?? '');
$city = trim($_POST['shipping_city'] ?? '');
$address = trim($_POST['shipping_address'] ?? '');

if (!$productId || $total <= 0 || !$name || !$email || strlen($pincode) !== 6 || !$state || !$city || !$address) {
    header('Location: checkout.php?product=cms-ed-book&err=invalid');
    exit;
}

$product = $conn ? mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_products WHERE id=$productId AND is_active=1")) : null;
if (!$product) {
    header('Location: index.php');
    exit;
}

// IP-based order limit
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$ipEsc = $conn ? mysqli_real_escape_string($conn, $ip) : '';
$ipLimit = 5;
if ($conn) {
    $ipCheck = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM shop_orders WHERE ip_address='$ipEsc' AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)"));
    if ($ipCheck && (int)$ipCheck[0] >= $ipLimit) {
        $_SESSION['shop_payment_error'] = 'Order limit reached. Maximum ' . $ipLimit . ' orders per IP in 24 hours. Please try again later.';
        header('Location: checkout.php?product=cms-ed-book&err=payment');
        exit;
    }
}

$orderNumber = 'IRME-' . strtoupper(substr(uniqid(), -6));

$stmt = mysqli_prepare($conn, "INSERT INTO shop_orders (order_number, customer_name, customer_email, customer_phone, shipping_address, shipping_pincode, shipping_city, shipping_state, subtotal, discount_amount, coupon_code, total, status, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)");
if (!$stmt) {
    header('Location: checkout.php?product=cms-ed-book&err=db');
    exit;
}
$couponVal = $couponCode !== '' ? $couponCode : '';
mysqli_stmt_bind_param($stmt, 'ssssssssddsds', $orderNumber, $name, $email, $phone, $address, $pincode, $city, $state, $subtotal, $discountAmount, $couponVal, $total, $ip);
if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    header('Location: checkout.php?product=cms-ed-book&err=db');
    exit;
}
$orderId = mysqli_insert_id($conn);
mysqli_stmt_close($stmt);
if (!$orderId) {
    header('Location: checkout.php?product=cms-ed-book&err=db');
    exit;
}

$itemStmt = mysqli_prepare($conn, "INSERT INTO shop_order_items (order_id, product_id, product_title, quantity, price, total) VALUES (?, ?, ?, 1, ?, ?)");
if ($itemStmt) {
    mysqli_stmt_bind_param($itemStmt, 'iisdd', $orderId, $productId, $product['title'], $subtotal, $subtotal);
    mysqli_stmt_execute($itemStmt);
    mysqli_stmt_close($itemStmt);
}

$_SESSION['shop_order_id'] = $orderId;
header('Location: phonepe_create_payment.php');
exit;
