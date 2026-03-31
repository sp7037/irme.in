<?php
/**
 * PhonePe return URL - verify payment via status API (checksum), update order, redirect to thank-you or checkout.
 * Status path: /pg/v1/status/{merchantId}/{tx}
 * Status checksum: sha256("/pg/v1/status/{merchantId}/{tx}" + saltKey) + "###" + saltIndex
 * Headers: X-VERIFY, X-MERCHANT-ID = merchantId
 */
require_once __DIR__ . '/config.php';

function phonepe_sha256($str) {
    return hash('sha256', $str);
}

/**
 * Log to logs/phonepe.log; always mask salt/key-like values. Ensure dir writable.
 */
function phonepe_log($message, $context = []) {
    $logDir = dirname(__DIR__) . '/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    $logFile = $logDir . '/phonepe.log';
    $mask = function ($v) {
        if (!is_string($v)) return $v;
        $lower = strtolower($v);
        if (strpos($lower, 'salt') !== false || strpos($lower, 'key') !== false || strpos($lower, 'secret') !== false) {
            return '[MASKED]';
        }
        return $v;
    };
    $ctx = [];
    foreach ($context as $k => $v) {
        $ctx[$k] = $mask(is_string($v) ? $v : $v);
    }
    $line = date('Y-m-d H:i:s') . ' ' . $message . ' ' . json_encode($ctx) . "\n";
    if (is_writable($logDir) || (file_exists($logFile) && is_writable($logFile))) {
        @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
    }
}

function phonepe_get($url, $headers = []) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $finalHeaders = array_merge(['Accept: application/json'], $headers);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $finalHeaders);
    $resp = curl_exec($ch);
    $err = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, $resp, $err];
}

// One-time config path and env log (no secrets)
$configPath = realpath(__DIR__ . '/../include/config.php');
phonepe_log('CONFIG_PATH', [
    'config' => $configPath ?: __DIR__ . '/../include/config.php',
    'host' => $_SERVER['HTTP_HOST'] ?? '',
    'env' => $phonepeEnv ?? '',
    'baseUrl' => $phonepeBaseUrl ?? '',
]);

$merchantId = $phonepeMerchantId ?? '';
$saltKey = $phonepeSaltKey ?? '';
$saltIndex = (int)($phonepeSaltIndex ?? 1);
$baseUrl = $phonepeBaseUrl ?? '';

$tx = trim($_GET['tx'] ?? '');
if (!$tx) {
    $_SESSION['shop_payment_error'] = 'Missing transaction reference.';
    header('Location: checkout.php?product=cms-ed-book&err=payment&msg=' . urlencode('Missing transaction reference.'));
    exit;
}

// Status path and checksum per PhonePe docs
$path = '/pg/v1/status/' . $merchantId . '/' . $tx;
$checksum = phonepe_sha256($path . $saltKey) . '###' . $saltIndex;
$apiUrl = rtrim($baseUrl, '/') . $path;

phonepe_log('phonepe_return status request', ['tx' => $tx, 'path' => $path]);

list($httpCode, $resp, $curlErr) = phonepe_get($apiUrl, [
    'X-VERIFY: ' . $checksum,
    'X-MERCHANT-ID: ' . $merchantId,
]);

if ($curlErr) {
    phonepe_log('phonepe_return curl error', ['error' => $curlErr]);
    $_SESSION['shop_payment_error'] = 'Could not verify payment. Please try again or contact support.';
    header('Location: checkout.php?product=cms-ed-book&err=payment&tx=' . urlencode($tx));
    exit;
}

$data = json_decode($resp, true);
phonepe_log('phonepe_return status response', ['tx' => $tx, 'success' => $data['success'] ?? null, 'state' => $data['data']['state'] ?? null]);

if (!$data || empty($data['success'])) {
    $_SESSION['shop_payment_error'] = 'Payment status could not be verified.';
    header('Location: checkout.php?product=cms-ed-book&err=payment&tx=' . urlencode($tx));
    exit;
}

$state = $data['data']['state'] ?? '';
$responseCode = $data['data']['responseCode'] ?? '';
$providerTransactionId = $data['data']['transactionId'] ?? '';

// Find order by phonepe_txn_id or order_number (do not use razorpay_* for PhonePe)
$order = null;
if ($conn) {
    $st = mysqli_prepare($conn, "SELECT id FROM shop_orders WHERE phonepe_txn_id=? OR order_number=? LIMIT 1");
    if ($st) {
        mysqli_stmt_bind_param($st, 'ss', $tx, $tx);
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        $order = mysqli_fetch_assoc($res);
        mysqli_stmt_close($st);
    }
}

if ($order && $conn) {
    $orderId = (int)$order['id'];

    if ($state === 'COMPLETED' && $responseCode === 'SUCCESS') {
        $r = @mysqli_query($conn, "SHOW COLUMNS FROM shop_orders LIKE 'phonepe_provider_txn_id'");
        $hasProviderCol = $r && mysqli_num_rows($r) > 0;
        if ($hasProviderCol) {
            $st = mysqli_prepare($conn, "UPDATE shop_orders SET status='paid', phonepe_provider_txn_id=? WHERE id=?");
            if ($st) {
                mysqli_stmt_bind_param($st, 'si', $providerTransactionId, $orderId);
                mysqli_stmt_execute($st);
                mysqli_stmt_close($st);
            }
        } else {
            $st = mysqli_prepare($conn, "UPDATE shop_orders SET status='paid' WHERE id=?");
            if ($st) {
                mysqli_stmt_bind_param($st, 'i', $orderId);
                mysqli_stmt_execute($st);
                mysqli_stmt_close($st);
            }
        }
        if ($providerTransactionId) {
            phonepe_log('phonepe_return order paid', ['order_id' => $orderId, 'providerTransactionId' => $providerTransactionId]);
        }
        // Send customer confirmation and admin notification
        $orderFull = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_orders WHERE id=$orderId"));
        if ($orderFull && $orderFull['status'] === 'paid') {
            require_once __DIR__ . '/includes/mailer.php';
            require_once __DIR__ . '/includes/send_order_email.php';
            shop_send_order_confirmation($conn, $orderId, $providerTransactionId);
            if (defined('SHOP_ADMIN_EMAIL')) {
                require_once __DIR__ . '/includes/send_admin_order_email.php';
                shop_send_admin_new_order($conn, $orderId);
            }
        }
        header('Location: thank-you.php?order=' . $orderId);
        exit;
    }

    if ($state === 'FAILED' || $responseCode === 'FAILED' || (strtoupper($state) === 'FAILED')) {
        $st = mysqli_prepare($conn, "UPDATE shop_orders SET status='failed' WHERE id=?");
        if ($st) {
            mysqli_stmt_bind_param($st, 'i', $orderId);
            mysqli_stmt_execute($st);
            mysqli_stmt_close($st);
        }
        $_SESSION['shop_payment_error'] = 'Payment failed or was cancelled.';
        header('Location: checkout.php?product=cms-ed-book&err=payment&tx=' . urlencode($tx));
        exit;
    }
}

// PENDING or unknown
if ($order && $conn) {
    $st = mysqli_prepare($conn, "UPDATE shop_orders SET status='pending' WHERE id=?");
    if ($st) {
        mysqli_stmt_bind_param($st, 'i', $order['id']);
        mysqli_stmt_execute($st);
        mysqli_stmt_close($st);
    }
}
$_SESSION['shop_payment_error'] = 'Payment pending. Please wait or try again.';
header('Location: checkout.php?product=cms-ed-book&err=payment&pending=1&tx=' . urlencode($tx));
exit;
