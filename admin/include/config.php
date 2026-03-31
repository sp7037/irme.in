<?php 
// Performance: Enable output compression if available
if (extension_loaded('zlib') && !ob_get_level()) {
    ob_start('ob_gzhandler');
} else {
    ob_start();
}

// Caching headers — membership admin pages are dynamic (counts, lists); never cache them in the browser.
$requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
$isMembershipAdmin = (strpos($requestUri, '/admin/membership/') !== false || strpos($requestUri, '/irme.in/admin/membership/') !== false);
if ($isMembershipAdmin) {
    header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
} else {
    $etag = md5(date('Y-m-d H:i'));
    $last_modified = time();
    header('Cache-Control: public, max-age=3600, must-revalidate');
    header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 3600) . ' GMT');
    header('ETag: "' . $etag . '"');
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $last_modified) . ' GMT');
}

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');

@session_start();

// -------- DB: Local (XAMPP) vs Live (cPanel) --------
$host = $_SERVER['HTTP_HOST'] ?? '';
$hostNoPort = preg_replace('/:\d+$/', '', strtolower(trim((string) $host)));
$serverAddr = strtolower(trim((string) ($_SERVER['SERVER_ADDR'] ?? '')));
$remoteAddr = strtolower(trim((string) ($_SERVER['REMOTE_ADDR'] ?? '')));
$isLocalHost = in_array($hostNoPort, ['localhost', '127.0.0.1', '::1'], true);
$isLocalIp = in_array($serverAddr, ['127.0.0.1', '::1'], true) || in_array($remoteAddr, ['127.0.0.1', '::1'], true);
$isLocal = $isLocalHost || $isLocalIp;

// Base URL for admin (so assets and links work in subfolder e.g. /irme.in/admin on local)
$admin_base = $isLocal ? '/irme.in/admin' : '/admin';

if ($isLocal) {
    // LOCAL: try common DB names and ports.
    $dbHost = '127.0.0.1';
    $dbUser = 'root';
    $dbPass = '';
    $localDbNames = ['irme_web', 'irmein_web'];
    $localPorts = [3310, 3306];
    $conn = null;
    foreach ($localDbNames as $localDbName) {
        foreach ($localPorts as $port) {
            $conn = @mysqli_connect($dbHost, $dbUser, $dbPass, $localDbName, $port);
            if ($conn) {
                $dbName = $localDbName;
                break 2;
            }
        }
    }
} else {
    // LIVE: cPanel hosting
    $dbHost = 'localhost';
    $dbUser = 'irmein_user';
    $dbPass = 'Irmein@321';
    $dbName = 'irmein_web';
    $conn = @mysqli_connect($dbHost, $dbUser, $dbPass, $dbName);
}

// Don't die on connection error - allow page to load anyway
if (!$conn) {
    // You can log the error if needed:
    // error_log('DB connection error: ' . mysqli_connect_error());
    $conn = null;
}

date_default_timezone_set('Asia/Kolkata');
$time = date('Y-m-d H:i:s');

$keyId = 'rzp_live_PYsTI1U7vayQcI';
$keySecret = '8M4WPITT7tQF9FLvYmx45OdH';
$displayCurrency = 'INR';
?>
