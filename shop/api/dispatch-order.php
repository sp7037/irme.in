<?php
/**
 * Mark order as dispatched with required courier details. Admin only.
 */
session_start();
require_once dirname(dirname(__DIR__)) . '/include/config.php';
header('Content-Type: application/json');

$adminKey = 'shop_admin_irme_' . md5('irme_secret');
$isAdmin = !empty($_SESSION['aid']) || (isset($_SESSION['shop_admin']) && $_SESSION['shop_admin'] === $adminKey);
if (!$isAdmin) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$orderId = (int)($_POST['order_id'] ?? 0);
$courierService = trim($_POST['courier_service'] ?? '');
$trackingId = trim($_POST['tracking_id'] ?? '');
$dispatchDate = trim($_POST['dispatch_date'] ?? '');
$remark = trim($_POST['remark'] ?? '');

if (!$orderId || !$courierService || !$trackingId || !$dispatchDate) {
    echo json_encode(['success' => false, 'error' => 'Courier service, tracking ID and dispatch date are required']);
    exit;
}

// Validate date
$dispatchDateObj = DateTime::createFromFormat('Y-m-d', $dispatchDate);
if (!$dispatchDateObj || $dispatchDateObj->format('Y-m-d') !== $dispatchDate) {
    echo json_encode(['success' => false, 'error' => 'Invalid dispatch date']);
    exit;
}

$order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id, status FROM shop_orders WHERE id=$orderId"));
if (!$order) {
    echo json_encode(['success' => false, 'error' => 'Order not found']);
    exit;
}
if ($order['status'] === 'dispatched') {
    echo json_encode(['success' => false, 'error' => 'Order already dispatched']);
    exit;
}

$receiptPath = null;
if (!empty($_FILES['receipt']['name']) && $_FILES['receipt']['error'] === UPLOAD_ERR_OK) {
    $ext = strtolower(pathinfo($_FILES['receipt']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'pdf', 'gif'];
    if (in_array($ext, $allowed)) {
        $uploadDir = dirname(dirname(__DIR__)) . '/shop/uploads/dispatch_receipts';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }
        $filename = 'order_' . $orderId . '_' . time() . '.' . $ext;
        $fullPath = $uploadDir . '/' . $filename;
        if (move_uploaded_file($_FILES['receipt']['tmp_name'], $fullPath)) {
            $receiptPath = 'shop/uploads/dispatch_receipts/' . $filename;
        }
    }
}

$receiptVal = $receiptPath ?: null;
$st = mysqli_prepare($conn, "INSERT INTO shop_order_dispatch (order_id, courier_service, tracking_id, dispatch_date, remark, receipt_path) VALUES (?, ?, ?, ?, ?, ?)");
if ($st) {
    mysqli_stmt_bind_param($st, 'isssss', $orderId, $courierService, $trackingId, $dispatchDate, $remark, $receiptVal);
    $inserted = mysqli_stmt_execute($st);
    if (!$inserted && mysqli_errno($conn) == 1062) {
        $st2 = mysqli_prepare($conn, "UPDATE shop_order_dispatch SET courier_service=?, tracking_id=?, dispatch_date=?, remark=?, receipt_path=COALESCE(?, receipt_path) WHERE order_id=?");
        if ($st2) {
            mysqli_stmt_bind_param($st2, 'sssssi', $courierService, $trackingId, $dispatchDate, $remark, $receiptPath, $orderId);
            mysqli_stmt_execute($st2);
            mysqli_stmt_close($st2);
        }
    }
    mysqli_stmt_close($st);
}

mysqli_query($conn, "UPDATE shop_orders SET status='dispatched' WHERE id=$orderId");

// Send emails: admin thank-you + customer dispatched (with courier details)
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/send_admin_order_email.php';
require_once __DIR__ . '/../includes/send_order_email.php';
shop_send_admin_dispatched_thanks($conn, $orderId);
shop_send_customer_dispatched($conn, $orderId, $courierService, $trackingId, $dispatchDate, $remark);

echo json_encode(['success' => true]);