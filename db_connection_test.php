<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$allowedIps = ['127.0.0.1', '::1'];
$remoteIp = $_SERVER['REMOTE_ADDR'] ?? '';

if (!in_array($remoteIp, $allowedIps, true)) {
    http_response_code(403);

    echo json_encode([
        'success' => false,
        'message' => 'This diagnostic page is available only from localhost.',
    ]);

    exit;
}

$host = '127.0.0.1';
$port = 3310;
$username = 'root';
$password = '';

$databasesToTry = [
    'irmein',
    'irme_web',
    'irmein_web',
];

$results = [];

mysqli_report(MYSQLI_REPORT_OFF);

foreach ($databasesToTry as $database) {
    $startedAt = microtime(true);

    $connection = @new mysqli(
        $host,
        $username,
        $password,
        $database,
        $port
    );

    $elapsedMs = round((microtime(true) - $startedAt) * 1000, 2);

    if ($connection->connect_errno !== 0) {
        $results[] = [
            'database' => $database,
            'connected' => false,
            'error_code' => $connection->connect_errno,
            'error' => $connection->connect_error,
            'response_time_ms' => $elapsedMs,
        ];

        continue;
    }

    $connection->set_charset('utf8mb4');

    $serverInfo = $connection->server_info;
    $selectedDatabase = null;
    $serverPort = null;
    $tableCount = null;
    $seoLeadsExists = false;
    $seoLeadCount = null;

    $dbResult = $connection->query('SELECT DATABASE() AS current_database, @@port AS server_port');

    if ($dbResult instanceof mysqli_result) {
        $row = $dbResult->fetch_assoc();

        $selectedDatabase = $row['current_database'] ?? null;
        $serverPort = $row['server_port'] ?? null;

        $dbResult->free();
    }

    $tableResult = $connection->query(
        "SELECT COUNT(*) AS table_count
         FROM information_schema.tables
         WHERE table_schema = DATABASE()"
    );

    if ($tableResult instanceof mysqli_result) {
        $row = $tableResult->fetch_assoc();
        $tableCount = isset($row['table_count']) ? (int) $row['table_count'] : null;
        $tableResult->free();
    }

    $seoTableResult = $connection->query("SHOW TABLES LIKE 'seo_leads'");

    if ($seoTableResult instanceof mysqli_result) {
        $seoLeadsExists = $seoTableResult->num_rows > 0;
        $seoTableResult->free();
    }

    if ($seoLeadsExists) {
        $leadCountResult = $connection->query('SELECT COUNT(*) AS total FROM seo_leads');

        if ($leadCountResult instanceof mysqli_result) {
            $row = $leadCountResult->fetch_assoc();
            $seoLeadCount = isset($row['total']) ? (int) $row['total'] : null;
            $leadCountResult->free();
        }
    }

    $results[] = [
        'database' => $database,
        'connected' => true,
        'selected_database' => $selectedDatabase,
        'server_port' => $serverPort,
        'server_version' => $serverInfo,
        'table_count' => $tableCount,
        'seo_leads_exists' => $seoLeadsExists,
        'seo_leads_count' => $seoLeadCount,
        'response_time_ms' => $elapsedMs,
    ];

    $connection->close();
}

echo json_encode([
    'success' => true,
    'php_version' => PHP_VERSION,
    'mysqli_loaded' => extension_loaded('mysqli'),
    'host_tested' => $host,
    'port_tested' => $port,
    'results' => $results,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
