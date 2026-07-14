<?php
/**
 * Shiprocket API client — https://apidocs.shiprocket.in/
 */
require_once __DIR__ . '/shop_settings.php';

if (!function_exists('shop_shiprocket_api_base')) {
    function shop_shiprocket_api_base(): string
    {
        return 'https://apiv2.shiprocket.in';
    }
}

if (!function_exists('shop_shiprocket_get_token')) {
    function shop_shiprocket_get_token($conn): ?string
    {
        if (!$conn) {
            return null;
        }
        $email = trim(shop_get_setting($conn, 'shiprocket_email', ''));
        $password = trim(shop_get_setting($conn, 'shiprocket_password', ''));
        if ($email === '' || $password === '') {
            return null;
        }

        $cacheKey = 'shiprocket_token_' . md5($email);
        if (!empty($_SESSION[$cacheKey]) && !empty($_SESSION[$cacheKey . '_exp']) && $_SESSION[$cacheKey . '_exp'] > time()) {
            return $_SESSION[$cacheKey];
        }

        $payload = json_encode(['email' => $email, 'password' => $password]);
        $ch = curl_init(shop_shiprocket_api_base() . '/v1/external/auth/login');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_TIMEOUT => 30,
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code !== 200 || !$body) {
            error_log('Shiprocket auth failed HTTP ' . $code . ': ' . substr((string) $body, 0, 300));
            return null;
        }
        $data = json_decode($body, true);
        $token = $data['token'] ?? null;
        if (!$token) {
            error_log('Shiprocket auth: no token in response');
            return null;
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION[$cacheKey] = $token;
            $_SESSION[$cacheKey . '_exp'] = time() + 86400 * 9;
        }
        return $token;
    }
}

if (!function_exists('shop_shiprocket_request')) {
    function shop_shiprocket_request($conn, string $method, string $path, ?array $payload = null): array
    {
        $token = shop_shiprocket_get_token($conn);
        if (!$token) {
            return ['success' => false, 'error' => 'Shiprocket credentials missing or invalid. Configure in Shop → Settings.'];
        }

        $url = shop_shiprocket_api_base() . $path;
        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token,
        ];
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 45,
        ];
        $method = strtoupper($method);
        if ($method === 'POST') {
            $opts[CURLOPT_POST] = true;
            $opts[CURLOPT_POSTFIELDS] = json_encode($payload ?? []);
        } elseif ($method !== 'GET') {
            $opts[CURLOPT_CUSTOMREQUEST] = $method;
            if ($payload !== null) {
                $opts[CURLOPT_POSTFIELDS] = json_encode($payload);
            }
        }
        curl_setopt_array($ch, $opts);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            return ['success' => false, 'error' => 'Shiprocket request failed: ' . $err];
        }
        $data = json_decode($body, true);
        if ($code >= 400) {
            $msg = is_array($data) ? ($data['message'] ?? $data['error'] ?? json_encode($data)) : $body;
            return ['success' => false, 'error' => 'Shiprocket API error (' . $code . '): ' . $msg, 'http_code' => $code, 'data' => $data];
        }
        return ['success' => true, 'data' => $data, 'http_code' => $code];
    }
}

if (!function_exists('shop_shiprocket_build_order_payload')) {
    function shop_shiprocket_build_order_payload($conn, array $order, array $items): array
    {
        $pickup = trim(shop_get_setting($conn, 'shiprocket_pickup_location', 'Primary')) ?: 'Primary';
        $paymentMethod = (($order['payment_method'] ?? '') === 'cod' || ($order['gateway'] ?? '') === 'cod') ? 'COD' : 'Prepaid';

        $orderItems = [];
        $subTotal = 0.0;
        foreach ($items as $item) {
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $price = floatval($item['price'] ?? 0);
            $orderItems[] = [
                'name' => $item['product_title'] ?? 'Book',
                'sku' => 'IRME-' . ($item['product_id'] ?? '0'),
                'units' => $qty,
                'selling_price' => $price,
                'discount' => 0,
                'tax' => 0,
                'hsn' => 4901,
            ];
            $subTotal += $price * $qty;
        }
        if (empty($orderItems)) {
            $orderItems[] = [
                'name' => 'IRME Book',
                'sku' => 'IRME-BOOK',
                'units' => 1,
                'selling_price' => floatval($order['subtotal'] ?? $order['total']),
                'discount' => 0,
                'tax' => 0,
                'hsn' => 4901,
            ];
            $subTotal = floatval($order['subtotal'] ?? $order['total']);
        }

        $weightKg = 0.5;
        $length = 22;
        $breadth = 15;
        $height = 3;
        if (!empty($items[0]['product_id'])) {
            $pid = (int) $items[0]['product_id'];
            $prod = mysqli_fetch_assoc(mysqli_query($conn, "SELECT weight_g, height_cm, width_cm, length_cm FROM shop_products WHERE id=$pid LIMIT 1"));
            if ($prod) {
                if (!empty($prod['weight_g'])) {
                    $weightKg = max(0.1, floatval($prod['weight_g']) / 1000);
                }
                if (!empty($prod['length_cm'])) {
                    $length = floatval($prod['length_cm']);
                }
                if (!empty($prod['width_cm'])) {
                    $breadth = floatval($prod['width_cm']);
                }
                if (!empty($prod['height_cm'])) {
                    $height = floatval($prod['height_cm']);
                }
            }
        }

        $phone = preg_replace('/\D/', '', $order['customer_phone'] ?? '');
        if (strlen($phone) > 10) {
            $phone = substr($phone, -10);
        }

        return [
            'order_id' => $order['order_number'],
            'order_date' => date('Y-m-d H:i', strtotime($order['created_at'] ?? 'now')),
            'pickup_location' => $pickup,
            'comment' => 'IRME Shop order #' . $order['order_number'],
            'billing_customer_name' => $order['customer_name'],
            'billing_last_name' => '',
            'billing_address' => $order['shipping_address'],
            'billing_address_2' => '',
            'billing_city' => $order['shipping_city'],
            'billing_pincode' => $order['shipping_pincode'],
            'billing_state' => $order['shipping_state'],
            'billing_country' => 'India',
            'billing_email' => $order['customer_email'],
            'billing_phone' => $phone ?: '9999999999',
            'shipping_is_billing' => true,
            'order_items' => $orderItems,
            'payment_method' => $paymentMethod,
            'shipping_charges' => floatval($order['shipping_charge'] ?? 0),
            'giftwrap_charges' => 0,
            'transaction_charges' => 0,
            'total_discount' => floatval($order['discount_amount'] ?? 0),
            'sub_total' => $subTotal,
            'length' => $length,
            'breadth' => $breadth,
            'height' => $height,
            'weight' => $weightKg,
        ];
    }
}

if (!function_exists('shop_shiprocket_create_shipment')) {
    /**
     * Create Shiprocket order and assign AWB. Returns courier + tracking on success.
     */
    function shop_shiprocket_create_shipment($conn, int $orderId): array
    {
        if (shop_get_setting($conn, 'shiprocket_enabled', '0') !== '1') {
            return ['success' => false, 'error' => 'Shiprocket integration is disabled in shop settings.'];
        }

        $orderId = (int) $orderId;
        $order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_orders WHERE id=$orderId"));
        if (!$order) {
            return ['success' => false, 'error' => 'Order not found'];
        }
        if (!in_array($order['status'], ['paid', 'shiprocket_sent', 'dispatched'], true)) {
            return ['success' => false, 'error' => 'Only paid orders can be pushed to Shiprocket'];
        }
        if (!empty($order['shiprocket_shipment_id'])) {
            if ($order['status'] === 'paid') {
                mysqli_query($conn, "UPDATE shop_orders SET status='shiprocket_sent' WHERE id=$orderId");
            }
            return [
                'success' => true,
                'already_created' => true,
                'status' => $order['status'] === 'paid' ? 'shiprocket_sent' : $order['status'],
                'shipment_id' => $order['shiprocket_shipment_id'],
                'awb' => $order['shiprocket_awb'] ?? '',
                'order_id' => $order['shiprocket_order_id'] ?? '',
            ];
        }

        $items = [];
        $r = mysqli_query($conn, "SELECT oi.*, p.slug AS product_slug FROM shop_order_items oi LEFT JOIN shop_products p ON p.id = oi.product_id WHERE oi.order_id=$orderId");
        while ($row = mysqli_fetch_assoc($r)) {
            $items[] = $row;
        }

        $payload = shop_shiprocket_build_order_payload($conn, $order, $items);
        $create = shop_shiprocket_request($conn, 'POST', '/v1/external/orders/create/adhoc', $payload);
        if (!$create['success']) {
            return $create;
        }

        $resp = $create['data'] ?? [];
        if (!empty($resp['message']) && empty($resp['shipment_id'])) {
            $errMsg = (string) $resp['message'];
            if (stripos($errMsg, 'pickup') !== false) {
                $pickupHint = trim(shop_get_setting($conn, 'shiprocket_pickup_location', ''));
                $errMsg .= ' — Set pickup location in Admin → Shop → Products → Shop Settings to exactly: Home';
            }
            return ['success' => false, 'error' => $errMsg, 'data' => $resp];
        }

        $srOrderId = (string) ($resp['order_id'] ?? '');
        $shipmentId = (string) ($resp['shipment_id'] ?? '');
        if ($shipmentId === '' && !empty($resp['payload']['shipment_id'])) {
            $shipmentId = (string) $resp['payload']['shipment_id'];
        }

        if ($shipmentId === '') {
            $fallbackMsg = !empty($resp['message']) ? (string) $resp['message'] : 'Shiprocket order created but no shipment_id returned';
            return ['success' => false, 'error' => $fallbackMsg, 'data' => $resp];
        }

        $awb = '';
        $courierName = '';
        $assign = shop_shiprocket_request($conn, 'POST', '/v1/external/courier/assign/awb', [
            'shipment_id' => (int) $shipmentId,
        ]);
        if ($assign['success']) {
            $ad = $assign['data'] ?? [];
            $awb = (string) ($ad['response']['data']['awb_code'] ?? $ad['awb_code'] ?? '');
            $courierName = (string) ($ad['response']['data']['courier_name'] ?? $ad['courier_name'] ?? 'Shiprocket');
        }

        $srOrderEsc = mysqli_real_escape_string($conn, $srOrderId);
        $shipEsc = mysqli_real_escape_string($conn, $shipmentId);
        $awbEsc = mysqli_real_escape_string($conn, $awb);
        $statusSql = $order['status'] === 'paid' ? ", status='shiprocket_sent'" : '';
        mysqli_query($conn, "UPDATE shop_orders SET shiprocket_order_id='$srOrderEsc', shiprocket_shipment_id='$shipEsc', shiprocket_awb=" . ($awb !== '' ? "'$awbEsc'" : 'NULL') . "$statusSql WHERE id=$orderId");

        return [
            'success' => true,
            'status' => $order['status'] === 'paid' ? 'shiprocket_sent' : $order['status'],
            'shiprocket_order_id' => $srOrderId,
            'shipment_id' => $shipmentId,
            'awb' => $awb,
            'courier_name' => $courierName,
            'assign' => $assign['success'] ? $assign['data'] : null,
            'create' => $resp,
        ];
    }
}
