<?php
/**
 * Migration: Add image_back, image_2, image_3, author, publisher, dimensions to shop_products
 */
require_once dirname(__DIR__) . '/include/config.php';
if (!$conn) die('DB error');

$alters = [
    "ADD COLUMN image_back VARCHAR(500) NULL",
    "ADD COLUMN image_2 VARCHAR(500) NULL",
    "ADD COLUMN image_3 VARCHAR(500) NULL",
    "ADD COLUMN author VARCHAR(200) NULL",
    "ADD COLUMN publisher VARCHAR(200) NULL",
    "ADD COLUMN height_cm DECIMAL(6,2) NULL",
    "ADD COLUMN width_cm DECIMAL(6,2) NULL",
    "ADD COLUMN length_cm DECIMAL(6,2) NULL",
    "ADD COLUMN weight_g DECIMAL(8,2) NULL",
];
foreach ($alters as $a) {
    @mysqli_query($conn, "ALTER TABLE shop_products $a");
}
echo "Done.";
