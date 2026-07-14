<?php
/**
 * Shop settings (COD shipping, Shiprocket credentials) — key/value store with auto-migration.
 */
if (!function_exists('shop_column_exists')) {
    function shop_column_exists($conn, $table, $column)
    {
        $table = preg_replace('/[^a-z0-9_]/', '', (string) $table);
        $column = preg_replace('/[^a-z0-9_]/', '', (string) $column);
        if ($table === '' || $column === '') {
            return false;
        }
        $r = @mysqli_query($conn, "SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
        if (!$r) {
            return false;
        }
        $exists = mysqli_num_rows($r) > 0;
        mysqli_free_result($r);
        return $exists;
    }
}

if (!function_exists('shop_table_exists')) {
    function shop_table_exists($conn, $table)
    {
        $table = preg_replace('/[^a-z0-9_]/', '', (string) $table);
        if ($table === '') {
            return false;
        }
        $r = @mysqli_query($conn, "SHOW TABLES LIKE '{$table}'");
        if (!$r) {
            return false;
        }
        $exists = mysqli_num_rows($r) > 0;
        mysqli_free_result($r);
        return $exists;
    }
}

if (!function_exists('shop_ensure_settings_schema')) {
    function shop_ensure_settings_schema($conn)
    {
        static $done = false;
        if ($done || !$conn) {
            return;
        }

        @mysqli_query($conn, "CREATE TABLE IF NOT EXISTS shop_settings (
            setting_key VARCHAR(64) NOT NULL PRIMARY KEY,
            setting_value TEXT NULL,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        if (shop_table_exists($conn, 'shop_orders')) {
            $orderCols = array(
                'payment_method' => "ALTER TABLE shop_orders ADD COLUMN payment_method VARCHAR(20) NOT NULL DEFAULT 'razorpay'",
                'shipping_charge' => 'ALTER TABLE shop_orders ADD COLUMN shipping_charge DECIMAL(10,2) NOT NULL DEFAULT 0',
                'shiprocket_order_id' => 'ALTER TABLE shop_orders ADD COLUMN shiprocket_order_id VARCHAR(64) NULL',
                'shiprocket_shipment_id' => 'ALTER TABLE shop_orders ADD COLUMN shiprocket_shipment_id VARCHAR(64) NULL',
                'shiprocket_awb' => 'ALTER TABLE shop_orders ADD COLUMN shiprocket_awb VARCHAR(64) NULL',
            );
            foreach ($orderCols as $col => $sql) {
                if (!shop_column_exists($conn, 'shop_orders', $col)) {
                    @mysqli_query($conn, $sql);
                }
            }
        }

        if (shop_table_exists($conn, 'shop_order_dispatch')) {
            $dispatchCols = array(
                'shiprocket_order_id' => 'ALTER TABLE shop_order_dispatch ADD COLUMN shiprocket_order_id VARCHAR(64) NULL',
                'shiprocket_shipment_id' => 'ALTER TABLE shop_order_dispatch ADD COLUMN shiprocket_shipment_id VARCHAR(64) NULL',
            );
            foreach ($dispatchCols as $col => $sql) {
                if (!shop_column_exists($conn, 'shop_order_dispatch', $col)) {
                    @mysqli_query($conn, $sql);
                }
            }
        }

        $defaults = array(
            'cod_enabled' => '1',
            'cod_shipping_charge' => '80',
            'shiprocket_enabled' => '0',
            'shiprocket_email' => '',
            'shiprocket_password' => '',
            'shiprocket_pickup_location' => 'Primary',
        );
        foreach ($defaults as $key => $val) {
            $k = mysqli_real_escape_string($conn, $key);
            $exists = @mysqli_query($conn, "SELECT setting_key FROM shop_settings WHERE setting_key='{$k}' LIMIT 1");
            if ($exists && mysqli_num_rows($exists) === 0) {
                $v = mysqli_real_escape_string($conn, $val);
                @mysqli_query($conn, "INSERT INTO shop_settings (setting_key, setting_value) VALUES ('{$k}', '{$v}')");
            }
            if (is_object($exists)) {
                mysqli_free_result($exists);
            }
        }

        $done = true;
    }
}

if (!function_exists('shop_get_setting')) {
    function shop_get_setting($conn, $key, $default = '')
    {
        if (!$conn) {
            return $default;
        }
        shop_ensure_settings_schema($conn);
        $k = mysqli_real_escape_string($conn, (string) $key);
        $q = @mysqli_query($conn, "SELECT setting_value FROM shop_settings WHERE setting_key='{$k}' LIMIT 1");
        if (!$q) {
            return $default;
        }
        $row = mysqli_fetch_assoc($q);
        mysqli_free_result($q);
        if (!$row || $row['setting_value'] === null || $row['setting_value'] === '') {
            return $default;
        }
        return $row['setting_value'];
    }
}

if (!function_exists('shop_set_setting')) {
    function shop_set_setting($conn, $key, $value)
    {
        if (!$conn) {
            return false;
        }
        shop_ensure_settings_schema($conn);
        $k = mysqli_real_escape_string($conn, (string) $key);
        $v = mysqli_real_escape_string($conn, (string) $value);
        return (bool) @mysqli_query($conn, "INSERT INTO shop_settings (setting_key, setting_value) VALUES ('{$k}', '{$v}') ON DUPLICATE KEY UPDATE setting_value='{$v}'");
    }
}

if (!function_exists('shop_get_cod_shipping_charge')) {
    function shop_get_cod_shipping_charge($conn)
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }
        $cached = 80.0;
        if ($conn && function_exists('shop_get_setting')) {
            $cached = max(0, floatval(shop_get_setting($conn, 'cod_shipping_charge', '80')));
        }
        return $cached;
    }
}

if (!function_exists('shop_order_is_cod')) {
    function shop_order_is_cod($order, $conn = null)
    {
        if (!is_array($order)) {
            return false;
        }
        $pm = strtolower(trim((string) (isset($order['payment_method']) ? $order['payment_method'] : '')));
        $gw = strtolower(trim((string) (isset($order['gateway']) ? $order['gateway'] : '')));
        if ($pm === 'cod' || $gw === 'cod') {
            return true;
        }
        if (!empty($order['razorpay_payment_id'])) {
            return false;
        }
        $subtotal = floatval(isset($order['subtotal']) ? $order['subtotal'] : 0);
        $discount = floatval(isset($order['discount_amount']) ? $order['discount_amount'] : 0);
        $total = floatval(isset($order['total']) ? $order['total'] : 0);
        $shipping = floatval(isset($order['shipping_charge']) ? $order['shipping_charge'] : 0);
        $net = max(0, $subtotal - $discount);
        if ($shipping > 0 && abs($total - ($net + $shipping)) < 0.02) {
            return true;
        }
        if ($total > $net + 0.01) {
            $codCharge = shop_get_cod_shipping_charge($conn);
            if ($codCharge > 0 && abs($total - ($net + $codCharge)) < 0.02) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('shop_backfill_cod_orders')) {
    function shop_backfill_cod_orders($conn)
    {
        static $ran = false;
        if ($ran || !$conn || !shop_table_exists($conn, 'shop_orders')) {
            return;
        }
        if (!shop_column_exists($conn, 'shop_orders', 'payment_method')) {
            return;
        }
        $ran = true;

        $r = @mysqli_query($conn, "SELECT * FROM shop_orders WHERE (payment_method IS NULL OR payment_method = '' OR payment_method = 'razorpay') AND (razorpay_payment_id IS NULL OR razorpay_payment_id = '') ORDER BY id DESC LIMIT 50");
        if (!$r) {
            return;
        }
        $hasGateway = shop_column_exists($conn, 'shop_orders', 'gateway');
        $hasShipping = shop_column_exists($conn, 'shop_orders', 'shipping_charge');

        while ($row = mysqli_fetch_assoc($r)) {
            if (!shop_order_is_cod($row, $conn)) {
                continue;
            }
            $id = (int) $row['id'];
            $net = max(0, floatval($row['subtotal']) - floatval($row['discount_amount']));
            $total = floatval($row['total']);
            $ship = max(0, $total - $net);
            $sets = array("payment_method='cod'");
            if ($hasGateway) {
                $sets[] = "gateway='cod'";
            }
            if ($hasShipping && floatval(isset($row['shipping_charge']) ? $row['shipping_charge'] : 0) <= 0 && $ship > 0) {
                $sets[] = 'shipping_charge=' . $ship;
            }
            @mysqli_query($conn, 'UPDATE shop_orders SET ' . implode(', ', $sets) . " WHERE id={$id}");
        }
        mysqli_free_result($r);
    }
}

if (!function_exists('shop_get_checkout_settings')) {
    function shop_get_checkout_settings($conn)
    {
        shop_ensure_settings_schema($conn);
        return array(
            'cod_enabled' => shop_get_setting($conn, 'cod_enabled', '1') === '1',
            'cod_shipping_charge' => shop_get_cod_shipping_charge($conn),
            'shiprocket_enabled' => shop_get_setting($conn, 'shiprocket_enabled', '0') === '1',
        );
    }
}
