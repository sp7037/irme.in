<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

$root = dirname(__DIR__);
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/irme.in/tests/smoke_central_lead_capture.php';
require_once $root . '/include/config.php';
require_once $root . '/include/central_lead_capture.php';

if (!isset($conn) || !($conn instanceof mysqli)) {
    exit("FAIL database connection unavailable\n");
}

$cleanup = in_array('--cleanup', $argv, true);
$marker = 'IRME LOCAL SMOKE TEST';

if ($cleanup) {
    $stmt = mysqli_prepare($conn, "DELETE FROM seo_leads WHERE source = 'smoke_test' AND name LIKE CONCAT(?, '%')");
    mysqli_stmt_bind_param($stmt, 's', $marker);
    mysqli_stmt_execute($stmt);
    $deleted = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    echo "PASS cleanup deleted={$deleted}\n";
    exit(0);
}

$suffix = date('YmdHis');
$mobile = '9' . substr((string) time(), -9);
$name = $marker . ' ' . $suffix;

$result = central_lead_capture($conn, [
    '_handler' => 'smoke_central_lead_capture',
    'source' => 'smoke_test',
    'name' => $name,
    'mobile' => $mobile,
    'email' => 'local-smoke-' . $suffix . '@example.test',
    'course' => 'Central Lead Smoke',
    'state' => 'Local Test State',
    'district' => 'Local Test District',
    'city' => 'Local Test City',
    'pin_code' => '110001',
    'qualification' => 'Smoke QA',
    'study_mode' => 'online',
    'inquiry_message' => 'CLI direct helper smoke test ' . $suffix,
    'priority' => 'normal',
    'consent' => true,
]);

if (empty($result['success']) || empty($result['lead_id'])) {
    echo 'FAIL insert error_code=' . (string) ($result['error_code'] ?? 'unknown') . "\n";
    exit(1);
}

$leadId = (int) $result['lead_id'];
$stmt = mysqli_prepare($conn, 'SELECT source, reference_no, name FROM seo_leads WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $leadId);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $source, $referenceNo, $rowName);
$found = mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

if (!$found || $source !== 'smoke_test' || $rowName !== $name || trim((string) $referenceNo) === '') {
    echo "FAIL verify lead_id={$leadId}\n";
    exit(1);
}

echo "PASS lead_id={$leadId} source={$source} reference_no={$referenceNo}\n";
