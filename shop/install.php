<?php
/**
 * Shop database setup - Run once to create tables
 * Access: /shop/install.php (then delete or protect this file on live)
 */
require_once dirname(__DIR__) . '/include/config.php';

$host = $_SERVER['HTTP_HOST'] ?? '';
$isCli = php_sapi_name() === 'cli';
if (!$isCli && stripos($host, 'localhost') === false && stripos($host, '127.0.0.1') === false) {
    die('Install can only be run on localhost. Delete this file on production after first run.');
}

if (!$conn) {
    die('Database connection failed. Check config.');
}

$tables = [];

// Products (book)
$tables[] = "CREATE TABLE IF NOT EXISTS shop_products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    image_url VARCHAR(500),
    image_back VARCHAR(500),
    image_2 VARCHAR(500),
    image_3 VARCHAR(500),
    author VARCHAR(200),
    publisher VARCHAR(200),
    height_cm DECIMAL(6,2),
    width_cm DECIMAL(6,2),
    length_cm DECIMAL(6,2),
    weight_g DECIMAL(8,2),
    price DECIMAL(10,2) NOT NULL DEFAULT 0,
    discount_percent DECIMAL(5,2) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

// Coupons
$tables[] = "CREATE TABLE IF NOT EXISTS shop_coupons (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    discount_type ENUM('percent','fixed') DEFAULT 'percent',
    discount_value DECIMAL(10,2) NOT NULL,
    min_order DECIMAL(10,2) DEFAULT 0,
    max_uses INT UNSIGNED DEFAULT 0,
    used_count INT UNSIGNED DEFAULT 0,
    valid_from DATETIME NULL,
    valid_until DATETIME NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

// Orders
$tables[] = "CREATE TABLE IF NOT EXISTS shop_orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(20) NOT NULL UNIQUE,
    customer_name VARCHAR(150) NOT NULL,
    customer_email VARCHAR(150) NOT NULL,
    customer_phone VARCHAR(20),
    shipping_address TEXT NOT NULL,
    shipping_pincode VARCHAR(10) NOT NULL,
    shipping_city VARCHAR(100) NOT NULL,
    shipping_state VARCHAR(100) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    discount_amount DECIMAL(10,2) DEFAULT 0,
    coupon_code VARCHAR(50) NULL,
    total DECIMAL(10,2) NOT NULL,
    razorpay_order_id VARCHAR(100) NULL,
    razorpay_payment_id VARCHAR(100) NULL,
    phonepe_txn_id VARCHAR(64) NULL,
    phonepe_provider_txn_id VARCHAR(64) NULL,
    gateway VARCHAR(20) NULL COMMENT 'razorpay or PHONEPE',
    status ENUM('pending','paid','shiprocket_sent','failed','cancelled','dispatched') DEFAULT 'pending',
    ip_address VARCHAR(45),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

// If shop_orders already exists, run these if columns are missing (see migration SQL at end of file).

// Order items
$tables[] = "CREATE TABLE IF NOT EXISTS shop_order_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    product_title VARCHAR(255) NOT NULL,
    quantity INT UNSIGNED DEFAULT 1,
    price DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES shop_orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES shop_products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$ok = true;
foreach ($tables as $sql) {
    if (!mysqli_query($conn, $sql)) {
        echo "Error: " . mysqli_error($conn) . "<br>";
        $ok = false;
    }
}

// Insert default CMS ED book if no products
$chk = mysqli_query($conn, "SELECT id FROM shop_products LIMIT 1");
if (mysqli_num_rows($chk) == 0) {
    $ins = "INSERT INTO shop_products (title, slug, description, image_url, price, discount_percent) VALUES (
        'CMS ED Book – W.H.O.-Approved Medicine Handbook',
        'cms-ed-book',
        'Comprehensive W.H.O.-aligned medicine handbook for CMS ED students, rural medical practitioners, and community health workers.',
        '/shop/assets/images/books/CMSED_Book_title_front.jpeg',
        500.00,
        0
    )";
    mysqli_query($conn, $ins);
}

if ($ok) {
    echo "<h2>Shop tables created successfully!</h2>";
    echo "<p><a href='index.php'>Go to Shop</a> | <a href='admin/products.php'>Manage Products</a></p>";
} else {
    echo "<h2>Some errors occurred. Check above.</h2>";
}

/*
 * Migration: Add PhonePe columns to shop_orders if missing (run once on existing DB):
 *
 * ALTER TABLE shop_orders ADD COLUMN phonepe_txn_id VARCHAR(64) NULL DEFAULT NULL;
 * ALTER TABLE shop_orders ADD COLUMN phonepe_provider_txn_id VARCHAR(64) NULL DEFAULT NULL;
 * ALTER TABLE shop_orders ADD COLUMN gateway VARCHAR(20) NULL DEFAULT NULL COMMENT 'razorpay or PHONEPE';
 *
 * Or run each only if the column does not exist.
 */
