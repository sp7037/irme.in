<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

$root = dirname(__DIR__);
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/irme.in/tests/smoke_duplicate_cases.php';
require_once $root . '/include/config.php';
require_once $root . '/include/central_lead_capture.php';

if (!isset($conn) || !($conn instanceof mysqli)) {
    exit("FAIL database connection unavailable\n");
}

$marker = 'IRME LOCAL DUPLICATE SMOKE TEST';
$cleanup = in_array('--cleanup', $argv, true);
if ($cleanup) {
    mysqli_query($conn, "DELETE FROM seo_leads WHERE name LIKE '" . mysqli_real_escape_string($conn, $marker) . "%'");
    echo 'PASS cleanup deleted=' . mysqli_affected_rows($conn) . "\n";
    exit(0);
}

function dup_insert(mysqli $conn, array $payload): array
{
    return central_lead_capture($conn, $payload + [
        '_handler' => 'smoke_duplicate_cases',
        'state' => 'Duplicate Test State',
        'district' => 'Duplicate Test District',
        'city' => 'Duplicate Test City',
        'study_mode' => 'online',
        'consent' => true,
    ]);
}

function dup_row(mysqli $conn, int $id): array
{
    $stmt = mysqli_prepare($conn, 'SELECT id, source, reference_no, is_possible_duplicate, duplicate_of_lead_id, duplicate_reason FROM seo_leads WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $rid, $source, $ref, $dup, $dupOf, $reason);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
    return compact('rid', 'source', 'ref', 'dup', 'dupOf', 'reason');
}

function dup_count(mysqli $conn): int
{
    $r = mysqli_query($conn, 'SELECT COUNT(*) AS c FROM seo_leads');
    $row = $r ? mysqli_fetch_assoc($r) : ['c' => 0];
    return (int) ($row['c'] ?? 0);
}

function dup_print(string $label, bool $pass, array $row): void
{
    echo ($pass ? 'PASS' : 'FAIL') . ' ' . $label
        . ' id=' . (string) ($row['rid'] ?? '')
        . ' source=' . (string) ($row['source'] ?? '')
        . ' ref=' . (string) ($row['ref'] ?? '')
        . ' dup=' . (string) ($row['dup'] ?? '')
        . ' dup_of=' . (string) ($row['dupOf'] ?? '')
        . "\n";
}

$suffix = date('YmdHis');
$mobile = '96' . substr((string) time(), -8);

$first = dup_insert($conn, [
    'source' => 'main_inquiry',
    'form_context' => 'duplicate_smoke_main',
    'name' => $marker . ' BASE ' . $suffix,
    'mobile' => $mobile,
    'email' => 'dup-base-' . $suffix . '@example.test',
    'course' => 'Duplicate Course A',
    'inquiry_message' => 'Duplicate base',
]);
$firstRow = dup_row($conn, (int) $first['lead_id']);
dup_print('base insert', !empty($first['success']) && (int) $firstRow['dup'] === 0, $firstRow);

$countBeforeExact = dup_count($conn);
$same = dup_insert($conn, [
    'source' => 'main_inquiry',
    'form_context' => 'duplicate_smoke_main',
    'name' => $marker . ' EXACT REPEAT ' . $suffix,
    'mobile' => $mobile,
    'email' => 'dup-same-' . $suffix . '@example.test',
    'course' => 'Duplicate Course A',
    'inquiry_message' => 'Exact repeat duplicate',
]);
$sameRow = dup_row($conn, (int) $same['lead_id']);
dup_print('exact repeat same form/mobile/course', !empty($same['success']) && (int) $same['lead_id'] === (int) $first['lead_id'] && dup_count($conn) === $countBeforeExact, $sameRow);

$contextChange = dup_insert($conn, [
    'source' => 'main_inquiry',
    'form_context' => 'duplicate_smoke_second_context',
    'name' => $marker . ' SAME SOURCE NEW CONTEXT ' . $suffix,
    'mobile' => $mobile,
    'email' => 'dup-context-' . $suffix . '@example.test',
    'course' => 'Duplicate Course A',
    'inquiry_message' => 'Same source different context duplicate',
]);
$contextRow = dup_row($conn, (int) $contextChange['lead_id']);
dup_print('same source different context', !empty($contextChange['success']) && (int) $contextRow['dup'] === 1 && (int) $contextRow['dupOf'] === (int) $first['lead_id'], $contextRow);

$cross = dup_insert($conn, [
    'source' => 'contact',
    'form_context' => 'duplicate_smoke_contact',
    'name' => $marker . ' CROSS SOURCE ' . $suffix,
    'mobile' => $mobile,
    'email' => 'dup-cross-' . $suffix . '@example.test',
    'course' => 'Duplicate Course A',
    'inquiry_message' => 'Cross source duplicate',
]);
$crossRow = dup_row($conn, (int) $cross['lead_id']);
dup_print('same mobile cross source', !empty($cross['success']) && (int) $crossRow['dup'] === 1, $crossRow);

$differentCourse = dup_insert($conn, [
    'source' => 'main_inquiry',
    'form_context' => 'duplicate_smoke_main',
    'name' => $marker . ' DIFFERENT COURSE ' . $suffix,
    'mobile' => $mobile,
    'email' => 'dup-course-' . $suffix . '@example.test',
    'course' => 'Duplicate Course B',
    'inquiry_message' => 'Different course same mobile',
]);
$differentCourseRow = dup_row($conn, (int) $differentCourse['lead_id']);
dup_print('same mobile different course', !empty($differentCourse['success']) && (int) $differentCourseRow['dup'] === 1, $differentCourseRow);

$manual = dup_insert($conn, [
    'source' => 'manual_whatsapp',
    'form_context' => 'duplicate_smoke_manual',
    'name' => $marker . ' MANUAL WHATSAPP ' . $suffix,
    'mobile' => $mobile,
    'email' => 'dup-manual-' . $suffix . '@example.test',
    'course' => 'Duplicate Course A',
    'inquiry_message' => 'Manual WhatsApp duplicate',
    'is_manual' => true,
]);
$manualRow = dup_row($conn, (int) $manual['lead_id']);
dup_print('manual whatsapp matching existing', !empty($manual['success']) && (int) $manualRow['dup'] === 1, $manualRow);
