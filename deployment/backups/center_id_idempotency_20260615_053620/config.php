<?php
$isSitemapMode = defined('IRME_SITEMAP_MODE') && IRME_SITEMAP_MODE === true;

// Performance: keep global buffering off for sitemap XML-only endpoints.
if (!$isSitemapMode) {
    if (extension_loaded('zlib') && !ob_get_level()) {
        ob_start('ob_gzhandler');
    } else {
        ob_start();
    }
}

// Caching headers for optimal browser caching (skip if HTML already started — e.g. config loaded after head output via seo_db()).
$etag = md5(date('Y-m-d H:i'));
$last_modified = time();
if (!headers_sent()) {
    header('Cache-Control: public, max-age=3600, must-revalidate');
    header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 3600) . ' GMT');
    header('ETag: "' . $etag . '"');
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $last_modified) . ' GMT');

    // Security headers
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

if (!$isSitemapMode && session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// Local detection: use the browser Host header only.
// Do NOT use SERVER_ADDR / REMOTE_ADDR: on many live hosts PHP-FPM binds to 127.0.0.1, which wrongly
// flipped $isLocal on and forced /irme.in paths — breaking fetch() to /shop/api/pincode.php and Razorpay redirects.
$host = $_SERVER['HTTP_HOST'] ?? '';
$hostNoPort = preg_replace('/:\d+$/', '', strtolower(trim((string) $host)));
// 'irme.local' added for the local Apache virtual host (dev only). Production
// hosts are never 'irme.local', so this has no effect on the live site.
$isLocalHost = in_array($hostNoPort, ['localhost', '127.0.0.1', '::1', 'irme.local'], true);
$isLocal = $isLocalHost;

if ($isLocal) {
    // Local: try common DB names and ports.
    $dbHost = '127.0.0.1';
    $dbUser = 'root';
    $dbPass = '';
    // LOCAL XAMPP database is 'irmein' (confirmed via phpMyAdmin). Tried first.
    // The others remain only as fallbacks for older local copies.
    $localDbNames = ['irmein', 'irme_web', 'irmein_web'];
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
    // Production environment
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

// Razorpay (Live credentials)
$keyId = 'rzp_live_SDwN0VvZp4ICcl';
$keySecret = 'zzPp7nsaLvO4mM1ku3y3cwNn';
$displayCurrency = 'INR';
// Webhook secret from Razorpay Dashboard → Settings → Webhooks → Secret. Do not commit if repo is public; prefer env RAZORPAY_WEBHOOK_SECRET on live.
if (!defined('RAZORPAY_WEBHOOK_SECRET')) {
    define('RAZORPAY_WEBHOOK_SECRET', getenv('RAZORPAY_WEBHOOK_SECRET') ?: 'InsMethod@2026@');
}

// Site base URL for redirects: scheme + host + basePath (subfolder only if project is in one)
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
// basePath = path segment before /shop (e.g. /irme.in when SCRIPT_NAME is /irme.in/shop/...)
$basePath = '';
if (preg_match('#^(.*)/shop/#', $scriptName, $m)) {
    $basePath = ($m[1] === '' || $m[1] === '/') ? '' : $m[1];
}
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https' : 'http';
$siteBaseUrl = $scheme . '://' . $host . $basePath;

// SEO tools access controls (local/CLI always allowed in helper).
if (!defined('ALLOW_LIVE_SEO_TOOLS')) {
    define('ALLOW_LIVE_SEO_TOOLS', (getenv('ALLOW_LIVE_SEO_TOOLS') === '1'));
}
if (!defined('SEO_TOOLS_SECRET')) {
    define('SEO_TOOLS_SECRET', (string) (getenv('SEO_TOOLS_SECRET') ?: ''));
}
