<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

$root = dirname(__DIR__);
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/irme.in/tests/cleanup_centralisation_test_leads.php';
require_once $root . '/include/config.php';

if (!isset($conn) || !($conn instanceof mysqli)) {
    exit("FAIL database connection unavailable\n");
}

$apply = in_array('--apply', $argv, true);
$logFile = $root . '/deployment/logs/centralisation_test_lead_cleanup.log';
if (!is_dir(dirname($logFile))) {
    @mkdir(dirname($logFile), 0755, true);
}

function cleanup_is_strict_test_row(array $row): array
{
    $id = (int) ($row['id'] ?? 0);
    $source = (string) ($row['source'] ?? '');
    $name = (string) ($row['name'] ?? '');
    $email = (string) ($row['email'] ?? '');
    $reference = (string) ($row['reference_no'] ?? '');

    $reasons = [];
    if ($source === 'smoke_test' && str_starts_with($name, 'IRME LOCAL SMOKE TEST')) {
        $reasons[] = 'source=smoke_test with IRME LOCAL SMOKE TEST name';
    }
    if (str_starts_with($name, 'IRME LOCAL HTTP SMOKE TEST')) {
        $reasons[] = 'IRME LOCAL HTTP SMOKE TEST name';
    }
    if (str_starts_with($name, 'IRME LOCAL DUPLICATE SMOKE TEST')) {
        $reasons[] = 'IRME LOCAL DUPLICATE SMOKE TEST name';
    }
    if (str_starts_with($name, 'IRME LOCAL SEO SMOKE TEST')) {
        $reasons[] = 'IRME LOCAL SEO SMOKE TEST name';
    }
    if (str_starts_with($name, 'IRME LOCAL CENTRAL NEXT TEST')) {
        $reasons[] = 'IRME LOCAL CENTRAL NEXT TEST name';
    }
    if ($email !== '' && str_ends_with($email, '@example.test')) {
        $reasons[] = 'example.test email domain';
    }
    if ($reference !== '' && preg_match('/^IRME-\d{8}-\d{6}$/', $reference) !== 1) {
        return [false, ['unexpected reference number format']];
    }

    $allowedSources = [
        'smoke_test',
        'main_inquiry',
        'contact',
        'telemedicine_application',
        'telemedicine_certificate',
        'whatsapp',
        'manual_whatsapp',
        'seo_page',
        'center_registration',
    ];
    if (!in_array($source, $allowedSources, true)) {
        return [false, ['source not in smoke-test allowed source list']];
    }

    $hasNameMarker = str_starts_with($name, 'IRME LOCAL SMOKE TEST')
        || str_starts_with($name, 'IRME LOCAL HTTP SMOKE TEST')
        || str_starts_with($name, 'IRME LOCAL DUPLICATE SMOKE TEST')
        || str_starts_with($name, 'IRME LOCAL SEO SMOKE TEST')
        || str_starts_with($name, 'IRME LOCAL CENTRAL NEXT TEST');

    if (!$hasNameMarker) {
        return [false, ['missing strict IRME LOCAL smoke-test name marker']];
    }

    if ($reasons === []) {
        return [false, ['no strict smoke-test marker matched']];
    }

    return [true, $reasons];
}

$beforeRes = mysqli_query($conn, 'SELECT COUNT(*) AS c FROM seo_leads');
$beforeRow = $beforeRes ? mysqli_fetch_assoc($beforeRes) : ['c' => 0];
$before = (int) ($beforeRow['c'] ?? 0);

$sql = "SELECT id, source, reference_no, name, email, created_at
        FROM seo_leads
        WHERE source = 'smoke_test'
           OR name LIKE 'IRME LOCAL SMOKE TEST%'
           OR name LIKE 'IRME LOCAL HTTP SMOKE TEST%'
           OR name LIKE 'IRME LOCAL DUPLICATE SMOKE TEST%'
           OR name LIKE 'IRME LOCAL SEO SMOKE TEST%'
           OR name LIKE 'IRME LOCAL CENTRAL NEXT TEST%'
           OR email LIKE '%@example.test'
        ORDER BY id ASC";
$res = mysqli_query($conn, $sql);
if (!$res) {
    exit("FAIL candidate query failed\n");
}

$deleteIds = [];
while ($row = mysqli_fetch_assoc($res)) {
    [$ok, $reasons] = cleanup_is_strict_test_row($row);
    $label = $ok ? 'DELETE_CANDIDATE' : 'REFUSED';
    echo $label
        . ' id=' . (int) $row['id']
        . ' source=' . (string) $row['source']
        . ' ref=' . (string) ($row['reference_no'] ?? '')
        . ' created_at=' . (string) $row['created_at']
        . ' reason=' . implode('; ', $reasons)
        . "\n";
    if ($ok) {
        $deleteIds[] = (int) $row['id'];
    }
}

echo 'MODE=' . ($apply ? 'APPLY' : 'DRY_RUN') . ' count_before=' . $before . ' candidates=' . count($deleteIds) . "\n";

$deleted = 0;
if ($apply && $deleteIds !== []) {
    foreach ($deleteIds as $id) {
        $select = mysqli_prepare($conn, 'SELECT id, reference_no FROM seo_leads WHERE id = ? LIMIT 1');
        mysqli_stmt_bind_param($select, 'i', $id);
        mysqli_stmt_execute($select);
        mysqli_stmt_bind_result($select, $rowId, $ref);
        $exists = mysqli_stmt_fetch($select);
        mysqli_stmt_close($select);
        if (!$exists) {
            continue;
        }

        $stmt = mysqli_prepare($conn, 'DELETE FROM seo_leads WHERE id = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $affected = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        if ($affected === 1) {
            $deleted++;
            @file_put_contents(
                $logFile,
                '[' . date('Y-m-d H:i:s') . '] deleted id=' . $id . ' reference=' . (string) $ref . PHP_EOL,
                FILE_APPEND
            );
        }
    }
}

$afterRes = mysqli_query($conn, 'SELECT COUNT(*) AS c FROM seo_leads');
$afterRow = $afterRes ? mysqli_fetch_assoc($afterRes) : ['c' => 0];
$after = (int) ($afterRow['c'] ?? 0);
echo 'RESULT count_before=' . $before . ' deleted=' . $deleted . ' count_after=' . $after . "\n";
