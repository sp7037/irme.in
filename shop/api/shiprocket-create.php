<?php
/**
 * Push a paid shop order to Shiprocket (admin only).
 */
session_start();
require_once dirname(dirname(__DIR__)) . '/include/config.php';
require_once __DIR__ . '/../includes/shiprocket.php';
header('Content-Type: application/json');

$adminKey = 'shop_admin_irme_' . md5('irme_secret');
$isAdmin = !empty($_SESSION['aid']) || (isset($_SESSION['shop_admin']) && $_SESSION['shop_admin'] === $adminKey);
if (!$isAdmin) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$orderId = (int) ($_POST['order_id'] ?? $_GET['order_id'] ?? 0);
if (!$orderId) {
    echo json_encode(['success' => false, 'error' => 'Invalid order ID']);
    exit;
}

$result = shop_shiprocket_create_shipment($conn, $orderId);
echo json_encode($result);
