<?php
/**
 * Get full order details (for admin modal)
 */
require_once dirname(dirname(__DIR__)) . '/include/config.php';
header('Content-Type: application/json');

$adminKey = 'shop_admin_irme_' . md5('irme_secret');
$isAdmin = !empty($_SESSION['aid']) || (isset($_SESSION['shop_admin']) && $_SESSION['shop_admin'] === $adminKey);
if (!$isAdmin) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    echo json_encode(['error' => 'Invalid ID']);
    exit;
}

$order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_orders WHERE id=$id"));
if (!$order) {
    echo json_encode(['error' => 'Not found']);
    exit;
}

$items = [];
$r = mysqli_query($conn, "SELECT * FROM shop_order_items WHERE order_id=$id");
while ($row = mysqli_fetch_assoc($r)) $items[] = $row;
$order['items'] = $items;

$r2 = @mysqli_query($conn, "SELECT courier_service, tracking_id, dispatch_date, remark, receipt_path FROM shop_order_dispatch WHERE order_id=$id");
if ($r2 && ($d = mysqli_fetch_assoc($r2))) {
    $order['dispatch'] = $d;
    if (!empty($d['receipt_path'])) {
        $siteRoot = (stripos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false || stripos($_SERVER['HTTP_HOST'] ?? '', '127.0.0.1') !== false)
            ? '/irme.in' : '';
        $order['dispatch']['receipt_url'] = $siteRoot . '/' . ltrim(str_replace('\\', '/', $d['receipt_path']), '/');
    }
}

echo json_encode($order);
