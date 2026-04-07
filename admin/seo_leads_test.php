<?php
/**
 * Admin-only diagnostic for seo_leads DB insert (remove or protect in production).
 */
declare(strict_types=1);

require_once __DIR__ . '/seo/includes/bootstrap.php';
require_once __DIR__ . '/../include/seo_leads_schema.php';

header('Content-Type: text/html; charset=UTF-8');
$pageTitle = 'SEO Leads DB Test';

if (!$conn) {
    echo '<!DOCTYPE html><html><head><title>' . htmlspecialchars($pageTitle) . '</title></head><body>';
    echo '<p style="color:red">No DB connection.</p></body></html>';
    exit;
}

seo_leads_install_or_upgrade($conn);

$out = [];
$out[] = 'Host info: ' . htmlspecialchars(mysqli_get_host_info($conn), ENT_QUOTES, 'UTF-8');
$rn = mysqli_query($conn, 'SELECT DATABASE() AS d');
$dbn = '';
if ($rn && $r = mysqli_fetch_assoc($rn)) {
    $dbn = (string) ($r['d'] ?? '');
}
$out[] = 'Database: ' . htmlspecialchars($dbn, ENT_QUOTES, 'UTF-8');

$t = mysqli_query($conn, "SHOW TABLES LIKE 'seo_leads'");
$out[] = 'Table seo_leads exists: ' . ($t && mysqli_num_rows($t) > 0 ? 'yes' : 'no');

$cols = mysqli_query($conn, 'SHOW COLUMNS FROM seo_leads');
$colList = [];
if ($cols) {
    while ($c = mysqli_fetch_assoc($cols)) {
        $colList[] = (string) ($c['Field'] ?? '');
    }
}
$out[] = 'Columns (' . count($colList) . '): ' . htmlspecialchars(implode(', ', $colList), ENT_QUOTES, 'UTF-8');

$testName = 'SEO_TEST_' . date('YmdHis');
$testMobile = '9999999999';
$stmt = mysqli_prepare(
    $conn,
    'INSERT INTO seo_leads (name, mobile, source, course, state, city, page_url) VALUES (?,?,?,?,?,?,?)'
);
$src = 'admin_test';
$course = 'Test Course';
$state = 'Test State';
$city = '';
$page = '/admin/seo_leads_test.php';
$ok = false;
$err = '';
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 'sssssss', $testName, $testMobile, $src, $course, $state, $city, $page);
    $ok = mysqli_stmt_execute($stmt);
    if (!$ok) {
        $err = mysqli_stmt_error($stmt);
    }
    mysqli_stmt_close($stmt);
} else {
    $err = mysqli_error($conn);
}

$out[] = 'Test insert: ' . ($ok ? 'SUCCESS' : 'FAILED');
if ($err !== '') {
    $out[] = 'Error: ' . htmlspecialchars($err, ENT_QUOTES, 'UTF-8');
}

$deleted = 0;
if ($ok) {
    $id = (int) mysqli_insert_id($conn);
    $out[] = 'Inserted id: ' . $id;
    if ($id > 0 && mysqli_query($conn, 'DELETE FROM seo_leads WHERE id = ' . $id . ' LIMIT 1')) {
        $deleted = mysqli_affected_rows($conn);
    }
    $out[] = 'Test row deleted: ' . ($deleted ? 'yes' : 'no');
}

include __DIR__ . '/seo/includes/layout_top.php';
echo '<div class="card"><div class="card-body">';
echo '<h4>' . htmlspecialchars($pageTitle) . '</h4>';
echo '<pre class="mb-0" style="white-space:pre-wrap;">' . implode("\n", $out) . '</pre>';
echo '</div></div>';
include __DIR__ . '/seo/includes/layout_bottom.php';
