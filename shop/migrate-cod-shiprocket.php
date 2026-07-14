<?php
/**
 * One-time DB migration for COD + Shiprocket shop columns.
 * Visit: /shop/migrate-cod-shiprocket.php?key=irme2026
 * Delete this file after you see "Migration OK".
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');
header('Content-Type: text/html; charset=UTF-8');

$secret = isset($_GET['key']) ? (string) $_GET['key'] : '';
if ($secret !== 'irme2026') {
    http_response_code(403);
    echo '<h2>Forbidden</h2><p>Add <code>?key=irme2026</code> to the URL to run migration, then delete this file.</p>';
    exit;
}

$configPath = dirname(__DIR__) . '/include/config.php';
if (!is_file($configPath)) {
    echo '<p style="color:red">Config not found at: ' . htmlspecialchars($configPath) . '</p>';
    exit;
}

require_once $configPath;

$settingsPath = __DIR__ . '/includes/shop_settings.php';
if (!is_file($settingsPath)) {
    echo '<p style="color:red">shop_settings.php not found at: ' . htmlspecialchars($settingsPath) . '</p>';
    exit;
}

require_once $settingsPath;

echo '<h2>IRME Shop migration</h2><pre>';

if (!$conn) {
    echo "ERROR: Database connection failed.\n";
    echo "Check include/config.php DB credentials on live server.\n";
    echo '</pre>';
    exit;
}

echo "DB connected.\n";
shop_ensure_settings_schema($conn);

$checks = [
    'shop_settings table' => shop_table_exists($conn, 'shop_settings'),
    'shop_orders.payment_method' => shop_column_exists($conn, 'shop_orders', 'payment_method'),
    'shop_orders.shipping_charge' => shop_column_exists($conn, 'shop_orders', 'shipping_charge'),
];

foreach ($checks as $label => $ok) {
    echo ($ok ? '[OK] ' : '[MISSING] ') . $label . "\n";
}

echo "\nMigration finished. Delete migrate-cod-shiprocket.php from the server.\n";
echo '</pre>';
