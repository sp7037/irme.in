<?php
/**
 * Admin API: pending-order payment reminders (email + WhatsApp link + history).
 * Session: admin aid required.
 */
session_start();
header('Content-Type: application/json; charset=UTF-8');

if (empty($_SESSION['aid'])) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/../include/config.php';

if (!$conn) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database unavailable']);
    exit;
}

$IRME_ROOT = dirname(dirname(__DIR__));

function shop_reminder_ensure_log_table($conn): void
{
    static $done = false;
    if ($done) {
        return;
    }
    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS shop_order_reminder_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        channel ENUM('email','whatsapp') NOT NULL,
        sent_at DATETIME NOT NULL,
        KEY idx_order (order_id),
        KEY idx_sent (sent_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $done = true;
}

/**
 * Avoid duplicate WhatsApp log rows when the browser prefetches or double-requests the same open action.
 */
function shop_reminder_should_insert_whatsapp_log($conn, int $orderId, int $withinSeconds = 8): bool
{
    $orderId = (int) $orderId;
    $withinSeconds = max(1, min(60, $withinSeconds));
    $q = mysqli_query(
        $conn,
        "SELECT id FROM shop_order_reminder_log WHERE order_id = $orderId AND channel = 'whatsapp' AND sent_at > DATE_SUB(NOW(), INTERVAL $withinSeconds SECOND) LIMIT 1"
    );
    return !($q && mysqli_fetch_assoc($q));
}

function shop_normalize_india_whatsapp_e164(string $raw): ?string
{
    $d = preg_replace('/\D+/', '', $raw);
    if (strlen($d) === 12 && strpos($d, '91') === 0) {
        $d = substr($d, 2);
    }
    if (strlen($d) === 11 && $d[0] === '0') {
        $d = substr($d, 1);
    }
    if (strlen($d) === 10 && (int) $d[0] >= 6 && (int) $d[0] <= 9) {
        return '91' . $d;
    }
    return null;
}

function shop_admin_set_shop_url_globals(): void
{
    global $isLocal, $BASE_URL, $SHOP_BASE;
    if (!isset($isLocal)) {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $hostNoPort = preg_replace('/:\d+$/', '', strtolower(trim((string) $host)));
        $isLocal = in_array($hostNoPort, ['localhost', '127.0.0.1', '::1'], true);
    }
    $BASE_URL = $isLocal ? '/irme.in' : '';
    $SHOP_BASE = $isLocal ? '/irme.in/shop' : '/shop';
}

shop_reminder_ensure_log_table($conn);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_GET['action'] ?? ($_POST['action'] ?? '');

// ---- History (all channels for one order) ----
if ($method === 'GET' && $action === 'history') {
    $orderId = (int) ($_GET['order_id'] ?? 0);
    if ($orderId <= 0) {
        echo json_encode(['ok' => false, 'error' => 'Invalid order']);
        exit;
    }
    $rows = [];
    $q = mysqli_query($conn, "SELECT id, channel, sent_at FROM shop_order_reminder_log WHERE order_id = $orderId ORDER BY sent_at DESC, id DESC LIMIT 100");
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $rows[] = $r;
        }
    }
    echo json_encode(['ok' => true, 'items' => $rows]);
    exit;
}

// ---- WhatsApp: build wa.me link + log this reminder (POST preferred; GET kept for older clients) ----
if (($method === 'POST' || $method === 'GET') && $action === 'whatsapp_open') {
    $orderId = (int) ($_POST['order_id'] ?? $_GET['order_id'] ?? 0);
    if ($orderId <= 0) {
        $raw = file_get_contents('php://input');
        if ($raw) {
            $j = json_decode($raw, true);
            if (is_array($j) && !empty($j['order_id'])) {
                $orderId = (int) $j['order_id'];
            }
        }
    }
    if ($orderId <= 0) {
        echo json_encode(['ok' => false, 'error' => 'Invalid order']);
        exit;
    }
    $order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_orders WHERE id = $orderId"));
    if (!$order || ($order['status'] ?? '') !== 'pending') {
        echo json_encode(['ok' => false, 'error' => 'Order not pending']);
        exit;
    }
    $phoneRaw = trim((string) ($order['customer_phone'] ?? ''));
    $e164 = shop_normalize_india_whatsapp_e164($phoneRaw);
    if ($e164 === null) {
        echo json_encode([
            'ok' => false,
            'error' => 'whatsapp_inactive',
            'message' => 'WhatsApp cannot be opened: no valid Indian mobile number on file for this customer. Ask them to update their phone on the next checkout or contact them by email.',
        ]);
        exit;
    }

    shop_admin_set_shop_url_globals();
    require_once $IRME_ROOT . '/shop/includes/mail_config.php';
    require_once $IRME_ROOT . '/shop/includes/order_resume.php';
    require_once $IRME_ROOT . '/shop/includes/send_order_email.php';

    $resumeUrl = shop_order_resume_url($orderId, (string) $order['order_number']);
    if ($resumeUrl === '') {
        echo json_encode(['ok' => false, 'error' => 'Resume link unavailable. Set SHOP_ORDER_RESUME_SECRET in shop mail config.']);
        exit;
    }

    $msg = function_exists('shop_build_whatsapp_payment_reminder_text')
        ? shop_build_whatsapp_payment_reminder_text($conn, $order, $resumeUrl)
        : ("Hello " . trim((string) ($order['customer_name'] ?? 'Customer')) . ",\n\nPay order " . $order['order_number'] . ":\n" . $resumeUrl);
    $waUrl = 'https://wa.me/' . $e164 . '?text=' . rawurlencode($msg);

    $now = date('Y-m-d H:i:s');
    $lastWaForUi = $now;
    if (shop_reminder_should_insert_whatsapp_log($conn, $orderId)) {
        mysqli_query($conn, "INSERT INTO shop_order_reminder_log (order_id, channel, sent_at) VALUES ($orderId, 'whatsapp', '" . mysqli_real_escape_string($conn, $now) . "')");
    } else {
        $lq = mysqli_query($conn, "SELECT sent_at FROM shop_order_reminder_log WHERE order_id = $orderId AND channel = 'whatsapp' ORDER BY sent_at DESC, id DESC LIMIT 1");
        if ($lq && ($lr = mysqli_fetch_assoc($lq))) {
            $lastWaForUi = $lr['sent_at'];
        }
    }

    echo json_encode([
        'ok' => true,
        'wa_url' => $waUrl,
        'phone_masked' => substr($e164, 0, 2) . '******' . substr($e164, -2),
        'last_whatsapp_at' => $lastWaForUi,
    ]);
    exit;
}

// ---- Send pending payment email (same template as storefront dropout) ----
if ($method === 'POST' && $action === 'send_email') {
    $orderId = (int) ($_POST['order_id'] ?? 0);
    if ($orderId <= 0) {
        $raw = file_get_contents('php://input');
        if ($raw) {
            $j = json_decode($raw, true);
            if (is_array($j) && !empty($j['order_id'])) {
                $orderId = (int) $j['order_id'];
            }
        }
    }
    if ($orderId <= 0) {
        echo json_encode(['ok' => false, 'error' => 'Invalid order']);
        exit;
    }
    $order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_orders WHERE id = $orderId"));
    if (!$order || ($order['status'] ?? '') !== 'pending') {
        echo json_encode(['ok' => false, 'error' => 'Order not pending']);
        exit;
    }
    $email = trim((string) ($order['customer_email'] ?? ''));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['ok' => false, 'error' => 'Invalid customer email in order']);
        exit;
    }

    shop_admin_set_shop_url_globals();
    require_once $IRME_ROOT . '/shop/includes/mail_config.php';
    require_once $IRME_ROOT . '/shop/includes/mailer.php';
    require_once $IRME_ROOT . '/shop/includes/order_resume.php';
    require_once $IRME_ROOT . '/shop/includes/send_order_email.php';

    $resumeUrl = shop_order_resume_url($orderId, (string) $order['order_number']);
    if ($resumeUrl === '') {
        echo json_encode(['ok' => false, 'error' => 'Resume link unavailable. Set SHOP_ORDER_RESUME_SECRET in shop/includes/mail_config.php']);
        exit;
    }

    $sent = shop_send_customer_payment_pending($conn, $orderId, $resumeUrl);
    if (!$sent) {
        echo json_encode(['ok' => false, 'error' => 'Email could not be sent. Check logs/shop_mail.log and SMTP settings.']);
        exit;
    }

    $now = date('Y-m-d H:i:s');
    mysqli_query($conn, "INSERT INTO shop_order_reminder_log (order_id, channel, sent_at) VALUES ($orderId, 'email', '" . mysqli_real_escape_string($conn, $now) . "')");

    echo json_encode(['ok' => true, 'last_email_at' => $now]);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Unknown action']);
