<?php 
@ob_start();
@session_start();

// -------- DB: Local (XAMPP) vs Live (cPanel) --------
$host = $_SERVER['HTTP_HOST'] ?? '';
$isLocal = (stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false);

if ($isLocal) {
    // LOCAL: 127.0.0.1:3310 — root, no password
    $dbHost = '127.0.0.1';
    $dbUser = 'root';
    $dbPass = '';
    $dbName = 'irme_web';
    $dbPort = 3310;
    $conn = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName, $dbPort) or die('DB connection failed (local): ' . mysqli_connect_error());
} else {
    // LIVE: cPanel hosting
    $dbHost = 'localhost';
    $dbUser = 'irmein_user';
    $dbPass = 'Irmein@321';
    $dbName = 'irmein_web';
    $conn = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName) or die('DB connection failed (live): ' . mysqli_connect_error());
}

date_default_timezone_set('Asia/Kolkata');
$time = date('Y-m-d H:i:s');

$keyId = 'rzp_live_PYsTI1U7vayQcI';
$keySecret = '8M4WPITT7tQF9FLvYmx45OdH';
$displayCurrency = 'INR';
?>
