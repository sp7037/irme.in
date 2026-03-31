<?php
/**
 * Update order status (admin only)
 */
require_once dirname(dirname(__DIR__)) . '/include/config.php';
header('Content-Type: application/json');

$isAdmin = !empty($_SESSION['aid']) || (isset($_SESSION['shop_admin']) && $_SESSION['shop_admin'] === 'shop_admin_irme_' . md5('irme_secret'));
if (!$isAdmin) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$id = (int)($_POST['order_id'] ?? $_GET['order_id'] ?? 0);
$status = trim($_POST['status'] ?? $_GET['status'] ?? '');
$allowed = ['pending', 'paid', 'failed', 'cancelled', 'dispatched', 'refunded'];
if (!$id || !in_array($status, $allowed)) {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

$statusEsc = mysqli_real_escape_string($conn, $status);
$r = mysqli_query($conn, "UPDATE shop_orders SET status='$statusEsc' WHERE id=$id");
echo json_encode(['success' => (bool)$r]);