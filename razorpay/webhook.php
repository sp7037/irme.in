<?php
/**
 * Razorpay Webhook endpoint.
 * URL: /razorpay/webhook.php (POST only)
 * - Verifies X-Razorpay-Signature (HMAC SHA256 of raw body with WEBHOOK_SECRET).
 * - Idempotency via x-razorpay-event-id (razorpay_webhook_events table).
 * - Handles: payment.captured, payment.failed, refund.*
 */
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$logFile = dirname(__DIR__) . '/logs/razorpay_webhook.log';
function webhook_log($msg, $context = []) {
    global $logFile;
    $line = date('Y-m-d H:i:s') . ' ' . $msg;
    if (!empty($context)) {
        $line .= ' ' . json_encode($context);
    }
    @file_put_contents($logFile, $line . "\n", FILE_APPEND | LOCK_EX);
}

// Raw body for signature verification (must not be parsed before)
$rawBody = file_get_contents('php://input');
if ($rawBody === false || $rawBody === '') {
    webhook_log('Empty body');
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Empty body']);
    exit;
}

require_once dirname(__DIR__) . '/include/config.php';

$secret = defined('RAZORPAY_WEBHOOK_SECRET') ? RAZORPAY_WEBHOOK_SECRET : '';
if ($secret === '') {
    webhook_log('WEBHOOK_SECRET not configured');
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Webhook not configured']);
    exit;
}

$signature = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '';
if ($signature === '') {
    webhook_log('Missing X-Razorpay-Signature');
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Missing signature']);
    exit;
}

$expected = hash_hmac('sha256', $rawBody, $secret);
if (!hash_equals($expected, $signature)) {
    webhook_log('Invalid signature');
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid signature']);
    exit;
}

$payload = json_decode($rawBody, true);
if (!is_array($payload)) {
    webhook_log('Invalid JSON');
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid JSON']);
    exit;
}

$eventId = $_SERVER['HTTP_X_RAZORPAY_EVENT_ID'] ?? '';
$eventName = $payload['event'] ?? '';

if ($eventId === '') {
    webhook_log('Missing x-razorpay-event-id', ['event' => $eventName]);
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Missing event id']);
    exit;
}

if (!$conn) {
    webhook_log('DB connection failed');
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database error']);
    exit;
}

// Idempotency: already processed?
$eventIdEsc = mysqli_real_escape_string($conn, $eventId);
$existing = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM razorpay_webhook_events WHERE event_id='$eventIdEsc' LIMIT 1"));
if ($existing) {
    echo json_encode(['ok' => true]);
    exit;
}

// Store event first (so duplicate delivery returns 200 from here on)
$eventNameEsc = mysqli_real_escape_string($conn, $eventName);
$payloadEsc = mysqli_real_escape_string($conn, $rawBody);
$orderIdVal = 'NULL';
$paymentIdVal = 'NULL';

// Extract order_id / payment_id from payload for storage
if (!empty($payload['payload']['payment']['entity'])) {
    $entity = $payload['payload']['payment']['entity'];
    if (!empty($entity['id'])) {
        $paymentIdVal = "'" . mysqli_real_escape_string($conn, $entity['id']) . "'";
    }
}

$insertOk = mysqli_query($conn, "INSERT INTO razorpay_webhook_events (event_id, event_name, order_id, payment_id, payload_json) VALUES (
    '$eventIdEsc', '$eventNameEsc', $orderIdVal, $paymentIdVal, '$payloadEsc'
)");
if (!$insertOk) {
    webhook_log('INSERT webhook_events failed', ['err' => mysqli_error($conn), 'event_id' => $eventId]);
}

// Helper: mark order as paid (resilient to missing paid_at / webhook_verified columns)
function webhook_mark_order_paid($conn, $orderId, $paymentId, $orderRow) {
    $oid = (int)$orderId;
    $paymentIdEsc = mysqli_real_escape_string($conn, $paymentId);
    $now = date('Y-m-d H:i:s');
    $set = "status='paid', razorpay_payment_id='$paymentIdEsc'";
    if (mysqli_fetch_row(mysqli_query($conn, "SHOW COLUMNS FROM shop_orders LIKE 'paid_at'"))) {
        $set .= ", paid_at='$now'";
    }
    if (mysqli_fetch_row(mysqli_query($conn, "SHOW COLUMNS FROM shop_orders LIKE 'webhook_verified'"))) {
        $set .= ", webhook_verified=1";
    }
    $ok = mysqli_query($conn, "UPDATE shop_orders SET $set WHERE id=$oid");
    if ($ok && !empty($orderRow['coupon_code'])) {
        $cc = mysqli_real_escape_string($conn, $orderRow['coupon_code']);
        mysqli_query($conn, "UPDATE shop_coupons SET used_count = used_count + 1 WHERE UPPER(code) = UPPER('$cc')");
    }
    return $ok;
}

// Process by event type (keep minimal work for fast response)
if ($eventName === 'payment.captured') {
    $entity = $payload['payload']['payment']['entity'] ?? null;
    if ($entity && !empty($entity['order_id']) && (string)($entity['status'] ?? '') === 'captured') {
        $rzOrderId = $entity['order_id'];
        $paymentId = $entity['id'] ?? '';
        $amountPaise = (int)($entity['amount'] ?? 0);
        $rzOrderIdEsc = mysqli_real_escape_string($conn, $rzOrderId);
        $orderRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id, total, status, coupon_code FROM shop_orders WHERE razorpay_order_id='$rzOrderIdEsc' LIMIT 1"));
        if ($orderRow) {
            $expectedPaise = (int)round((float)$orderRow['total'] * 100);
            if ($amountPaise === $expectedPaise && $orderRow['status'] !== 'paid') {
                if (webhook_mark_order_paid($conn, $orderRow['id'], $paymentId, $orderRow)) {
                    mysqli_query($conn, "UPDATE razorpay_webhook_events SET order_id=" . (int)$orderRow['id'] . " WHERE event_id='$eventIdEsc'");
                    try {
                        $mailerPath = dirname(__DIR__) . '/shop/includes/mailer.php';
                        $sendOrderPath = dirname(__DIR__) . '/shop/includes/send_order_email.php';
                        if (file_exists($mailerPath) && file_exists($sendOrderPath)) {
                            require_once $mailerPath;
                            require_once $sendOrderPath;
                            shop_send_order_confirmation($conn, $orderRow['id'], $paymentId);
                        }
                    } catch (Throwable $e) {
                        webhook_log('Order email failed', ['order_id' => $orderRow['id'], 'err' => $e->getMessage()]);
                    }
                } else {
                    webhook_log('UPDATE shop_orders failed', ['order_id' => $orderRow['id'], 'err' => mysqli_error($conn)]);
                }
            } elseif ($amountPaise !== $expectedPaise) {
                webhook_log('Amount mismatch', ['order_id' => $orderRow['id'], 'expected_paise' => $expectedPaise, 'got_paise' => $amountPaise]);
            }
        } else {
            webhook_log('Order not found for razorpay_order_id', ['rz_order_id' => $rzOrderId]);
        }
    }
} elseif ($eventName === 'order.paid') {
    $orderEntity = $payload['payload']['order']['entity'] ?? null;
    $paymentEntity = $payload['payload']['payment']['entity'] ?? null;
    if ($orderEntity && (string)($orderEntity['status'] ?? '') === 'paid') {
        $rzOrderId = $orderEntity['id'] ?? '';
        $paymentId = $paymentEntity['id'] ?? '';
        if ($rzOrderId !== '') {
            $rzOrderIdEsc = mysqli_real_escape_string($conn, $rzOrderId);
            $orderRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id, total, status, coupon_code FROM shop_orders WHERE razorpay_order_id='$rzOrderIdEsc' LIMIT 1"));
            if ($orderRow && $orderRow['status'] !== 'paid') {
                if (webhook_mark_order_paid($conn, $orderRow['id'], $paymentId, $orderRow)) {
                    mysqli_query($conn, "UPDATE razorpay_webhook_events SET order_id=" . (int)$orderRow['id'] . " WHERE event_id='$eventIdEsc'");
                    try {
                        $mailerPath = dirname(__DIR__) . '/shop/includes/mailer.php';
                        $sendOrderPath = dirname(__DIR__) . '/shop/includes/send_order_email.php';
                        if (file_exists($mailerPath) && file_exists($sendOrderPath)) {
                            require_once $mailerPath;
                            require_once $sendOrderPath;
                            shop_send_order_confirmation($conn, $orderRow['id'], $paymentId);
                        }
                    } catch (Throwable $e) {
                        webhook_log('Order email failed', ['order_id' => $orderRow['id'], 'err' => $e->getMessage()]);
                    }
                }
            }
        }
    }
} elseif ($eventName === 'payment.failed') {
    $entity = $payload['payload']['payment']['entity'] ?? null;
    if ($entity && !empty($entity['order_id'])) {
        $rzOrderIdEsc = mysqli_real_escape_string($conn, $entity['order_id']);
        mysqli_query($conn, "UPDATE shop_orders SET status='failed' WHERE razorpay_order_id='$rzOrderIdEsc' AND status='pending'");
    }
} elseif (strpos($eventName, 'refund.') === 0) {
    $entity = $payload['payload']['refund']['entity'] ?? $payload['payload']['payment']['entity'] ?? null;
    $paymentId = $entity['payment_id'] ?? $entity['id'] ?? null;
    if ($paymentId) {
        $paymentIdEsc = mysqli_real_escape_string($conn, $paymentId);
        mysqli_query($conn, "UPDATE shop_orders SET status='refunded' WHERE razorpay_payment_id='$paymentIdEsc'");
    }
}

echo json_encode(['ok' => true]);
exit;
