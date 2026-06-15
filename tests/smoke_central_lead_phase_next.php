<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

$root = dirname(__DIR__);
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/irme.in/tests/smoke_central_lead_phase_next.php';
$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/irme.in/tests/smoke_central_lead_phase_next.php';

require_once $root . '/include/config.php';
require_once $root . '/include/central_lead_capture.php';
require_once $root . '/include/lead_study_mode.php';
require_once $root . '/include/telemedicine_brand.php';
require_once $root . '/include/irme_whatsapp_book.php';

if (!isset($conn) || !($conn instanceof mysqli)) {
    exit("FAIL database connection unavailable\n");
}

$marker = 'IRME LOCAL CENTRAL NEXT TEST';
$suffix = date('YmdHis');
$phaseMobile = '97' . substr((string) time(), -8);
$tests = [];

function phase_count(mysqli $conn): int
{
    $r = mysqli_query($conn, 'SELECT COUNT(*) AS c FROM seo_leads');
    $row = $r ? mysqli_fetch_assoc($r) : ['c' => 0];
    return (int) ($row['c'] ?? 0);
}

function phase_row(mysqli $conn, int $id): array
{
    $stmt = mysqli_prepare($conn, 'SELECT id, source, reference_no, form_context, cta_location, utm_content, utm_term, is_possible_duplicate, duplicate_of_lead_id FROM seo_leads WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $rid, $src, $ref, $context, $cta, $utmContent, $utmTerm, $dup, $dupOf);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
    return compact('rid', 'src', 'ref', 'context', 'cta', 'utmContent', 'utmTerm', 'dup', 'dupOf');
}

function phase_report(string $label, bool $pass, array $details = []): void
{
    echo ($pass ? 'PASS' : 'FAIL') . ' ' . $label;
    foreach ($details as $k => $v) {
        echo ' ' . $k . '=' . str_replace(["\r", "\n", ' '], '_', (string) $v);
    }
    echo "\n";
}

function phase_is_prefForm_url(string $url): bool
{
    return strpos($url, '/whatsapp-counselling.php') !== false
        && stripos($url, 'wa.me/') === false
        && stripos($url, 'api.whatsapp.com') === false;
}

$admissionUrl = irme_admission_whatsapp_url('CMS ED', 'Delhi', 'New Delhi', 'Online Classes');
$tmcUrl = irme_tmc_center_whatsapp_url('proposal');
$bookUrl = irme_whatsapp_cms_ed_book_membership_url();
$urlsOk = phase_is_prefForm_url($admissionUrl) && phase_is_prefForm_url($tmcUrl) && phase_is_prefForm_url($bookUrl);
phase_report('public WhatsApp helpers route to pre-form', $urlsOk, ['admission' => $admissionUrl, 'tmc' => $tmcUrl, 'book' => $bookUrl]);
$tests[] = $urlsOk;

$directButtonRemoved = strpos((string) file_get_contents($root . '/whatsapp-counselling.php'), 'Open WhatsApp Directly') === false;
phase_report('WhatsApp pre-form has no anonymous direct button', $directButtonRemoved);
$tests[] = $directButtonRemoved;

$seo = central_lead_capture($conn, [
    '_handler' => 'phase_next_seo',
    'source' => 'seo_page',
    'form_context' => 'phase_next_seo_inline',
    'cta_location' => 'phase_next_seo_callback',
    'name' => $marker . ' SEO ' . $suffix,
    'mobile' => $phaseMobile,
    'email' => 'phase-next-seo-' . $suffix . '@example.test',
    'course' => 'Phase Next SEO Course',
    'state' => 'Delhi',
    'city' => 'New Delhi',
    'inquiry_message' => 'Phase next SEO central helper smoke',
    'page_url' => '/irme.in/seo-phase-next',
    'utm_content' => 'smoke-content',
    'utm_term' => 'smoke-term',
    'consent' => true,
]);
$seoRow = phase_row($conn, (int) ($seo['lead_id'] ?? 0));
$seoOk = !empty($seo['success'])
    && (string) ($seoRow['ref'] ?? '') !== ''
    && (string) ($seoRow['context'] ?? '') === 'phase_next_seo_inline'
    && (string) ($seoRow['cta'] ?? '') === 'phase_next_seo_callback'
    && (string) ($seoRow['utmContent'] ?? '') === 'smoke-content'
    && (string) ($seoRow['utmTerm'] ?? '') === 'smoke-term';
phase_report('SEO central helper capture with reference and attribution', $seoOk, ['id' => $seoRow['rid'] ?? '', 'ref' => $seoRow['ref'] ?? '']);
$tests[] = $seoOk;

$beforeRepeat = phase_count($conn);
$repeat = central_lead_capture($conn, [
    '_handler' => 'phase_next_seo',
    'source' => 'seo_page',
    'form_context' => 'phase_next_seo_inline',
    'cta_location' => 'phase_next_seo_callback',
    'name' => $marker . ' SEO EXACT REPEAT ' . $suffix,
    'mobile' => $phaseMobile,
    'email' => 'phase-next-seo-repeat-' . $suffix . '@example.test',
    'course' => 'Phase Next SEO Course',
    'state' => 'Delhi',
    'city' => 'New Delhi',
    'inquiry_message' => 'Phase next exact repeat',
    'page_url' => '/irme.in/seo-phase-next',
    'consent' => true,
]);
$repeatOk = !empty($repeat['success']) && (int) ($repeat['lead_id'] ?? 0) === (int) ($seo['lead_id'] ?? 0) && phase_count($conn) === $beforeRepeat;
phase_report('exact repeat returns existing lead', $repeatOk, ['id' => $repeat['lead_id'] ?? '', 'ref' => $repeat['reference_no'] ?? '']);
$tests[] = $repeatOk;

$genuine = central_lead_capture($conn, [
    '_handler' => 'phase_next_whatsapp',
    'source' => 'whatsapp',
    'form_context' => 'phase_next_different_context',
    'cta_location' => 'phase_next_hero_whatsapp',
    'name' => $marker . ' GENUINE REPEAT ' . $suffix,
    'mobile' => $phaseMobile,
    'email' => 'phase-next-genuine-' . $suffix . '@example.test',
    'course' => 'Phase Next SEO Course',
    'state' => 'Delhi',
    'city' => 'New Delhi',
    'inquiry_message' => 'Different context should remain stored',
    'page_url' => '/irme.in/hero',
    'consent' => true,
]);
$genuineRow = phase_row($conn, (int) ($genuine['lead_id'] ?? 0));
$genuineOk = !empty($genuine['success'])
    && (int) ($genuine['lead_id'] ?? 0) !== (int) ($seo['lead_id'] ?? 0)
    && (int) ($genuineRow['dup'] ?? 0) === 1
    && (int) ($genuineRow['dupOf'] ?? 0) === (int) ($seo['lead_id'] ?? 0);
phase_report('genuine repeat different context is stored and linked', $genuineOk, ['id' => $genuineRow['rid'] ?? '', 'dup_of' => $genuineRow['dupOf'] ?? '']);
$tests[] = $genuineOk;

echo 'SUMMARY result=' . (in_array(false, $tests, true) ? 'FAIL' : 'PASS') . ' count_after=' . phase_count($conn) . "\n";
exit(in_array(false, $tests, true) ? 1 : 0);
