<?php
/**
 * PhonePe Pay Page - create payment via checksum (saltKey/saltIndex), then redirect to PhonePe.
 * Expects order to be created by create-order-phonepe.php and shop_order_id in session.
 * UAT: https://api-preprod.phonepe.com/apis/pg-sandbox  LIVE: https://api.phonepe.com/apis/hermes
 * Pay path: /pg/v1/pay  |  Pay checksum: sha256(base64Payload + "/pg/v1/pay" + saltKey) + "###" + saltIndex
 */
require_once __DIR__ . '/config.php';

function phonepe_sha256($str) {
    return hash('sha256', $str);
}

/**
 * Log to logs/phonepe.log; always mask salt/key-like values. Ensure dir exists and is writable.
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

function phonepe_post_json($url, $body, $headers = []) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    $finalHeaders = array_merge([
        'Content-Type: application/json',
        'Accept: application/json',
    ], $headers);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $finalHeaders);
    $resp = curl_exec($ch);
    $err = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, $resp, $err];
}

function redirect_checkout_error($msg) {
    $_SESSION['shop_payment_error'] = $msg;
    header('Location: checkout.php?product=cms-ed-book&err=payment&msg=' . urlencode($msg));
    exit;
}

// One-time config path and env log (no secrets) to confirm which config is used at runtime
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

if (!$merchantId || !$saltKey || !$baseUrl) {
    phonepe_log('phonepe_create_payment: config missing', []);
    redirect_checkout_error('Payment gateway is not configured. Please try again later.');
}

// Hard lock: LIVE must not use placeholder or empty saltKey
$isLocal = isset($isLocal) ? $isLocal : in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1'], true);
if (!$isLocal && (empty($saltKey) || $saltKey === 'YOUR_UAT_SALT_KEY')) {
    phonepe_log('ENV_ERROR', ['msg' => 'LIVE saltKey missing or placeholder']);
    http_response_code(500);
    exit('Payment configuration error.');
}

$orderId = (int)($_SESSION['shop_order_id'] ?? 0);
if (!$orderId || !$conn) {
    redirect_checkout_error('Session expired. Please fill the form and try again.');
}

$order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_orders WHERE id=$orderId LIMIT 1"));
if (!$order) {
    unset($_SESSION['shop_order_id']);
    redirect_checkout_error('Order not found. Please try again.');
}

$amountPaise = max(100, (int)round((float)$order['total'] * 100));
$merchantTransactionId = $order['order_number'];

$siteBase = $siteBaseUrl ?? '';
if ($siteBase === '') {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $siteBase = $protocol . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}
$redirectUrl = rtrim($siteBase, '/') . '/shop/phonepe_return.php?tx=' . urlencode($merchantTransactionId);

$payload = [
    'merchantId' => $merchantId,
    'merchantTransactionId' => $merchantTransactionId,
    'merchantUserId' => 'USER' . (session_id() ?: (string)rand(1000, 9999)),
    'amount' => $amountPaise,
    'redirectUrl' => $redirectUrl,
    'redirectMode' => 'REDIRECT',
    'paymentInstrument' => [
        'type' => 'PAY_PAGE',
    ],
];

$base64Payload = base64_encode(json_encode($payload));
$path = '/pg/v1/pay';
$checksum = phonepe_sha256($base64Payload . $path . $saltKey) . '###' . $saltIndex;

$apiUrl = rtrim($baseUrl, '/') . $path;

phonepe_log('phonepe_create_payment request', ['order_id' => $orderId, 'merchantTransactionId' => $merchantTransactionId, 'amountPaise' => $amountPaise, 'url' => $apiUrl]);

list($httpCode, $resp, $curlErr) = phonepe_post_json($apiUrl, ['request' => $base64Payload], [
    'X-VERIFY: ' . $checksum,
]);

if ($curlErr) {
    phonepe_log('phonepe_create_payment curl error', ['error' => $curlErr]);
    redirect_checkout_error('Payment service temporarily unavailable. Please try again.');
}

$data = json_decode($resp, true);
phonepe_log('phonepe_create_payment response', ['httpCode' => $httpCode, 'success' => $data['success'] ?? null, 'code' => $data['code'] ?? null]);

if (!$data || empty($data['success'])) {
    $msg = isset($data['message']) ? $data['message'] : (strlen($resp) > 200 ? substr($resp, 0, 200) : $resp);
    redirect_checkout_error('Payment could not be started. ' . (is_string($msg) ? $msg : 'Please try again.'));
}

$redirectTo = $data['data']['instrumentResponse']['redirectInfo']['url'] ?? '';
if (!$redirectTo) {
    phonepe_log('phonepe_create_payment missing redirect url', ['response' => substr($resp, 0, 300)]);
    redirect_checkout_error('Payment gateway did not return a redirect. Please try again.');
}

$redirectHost = parse_url($redirectTo, PHP_URL_HOST);
phonepe_log('PAY_REDIRECT', ['env' => $phonepeEnv ?? '', 'baseUrl' => $baseUrl, 'redirectHost' => $redirectHost]);

// Update order: phonepe_txn_id = merchantTransactionId, gateway = PHONEPE (do not use razorpay_*)
$r = @mysqli_query($conn, "SHOW COLUMNS FROM shop_orders LIKE 'phonepe_txn_id'");
$hasPhonepeTxn = $r && mysqli_num_rows($r) > 0;
$r = @mysqli_query($conn, "SHOW COLUMNS FROM shop_orders LIKE 'gateway'");
$hasGateway = $r && mysqli_num_rows($r) > 0;
if ($hasPhonepeTxn && $hasGateway) {
    $st = mysqli_prepare($conn, "UPDATE shop_orders SET phonepe_txn_id=?, gateway='PHONEPE' WHERE id=?");
    if ($st) {
        mysqli_stmt_bind_param($st, 'si', $merchantTransactionId, $orderId);
        mysqli_stmt_execute($st);
        mysqli_stmt_close($st);
    }
} elseif ($hasPhonepeTxn) {
    $st = mysqli_prepare($conn, "UPDATE shop_orders SET phonepe_txn_id=? WHERE id=?");
    if ($st) {
        mysqli_stmt_bind_param($st, 'si', $merchantTransactionId, $orderId);
        mysqli_stmt_execute($st);
        mysqli_stmt_close($st);
    }
} elseif ($hasGateway) {
    $st = mysqli_prepare($conn, "UPDATE shop_orders SET gateway='PHONEPE' WHERE id=?");
    if ($st) {
        mysqli_stmt_bind_param($st, 'i', $orderId);
        mysqli_stmt_execute($st);
        mysqli_stmt_close($st);
    }
}

header('Location: ' . $redirectTo);
exit;
