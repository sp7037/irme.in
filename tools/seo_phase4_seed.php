<?php
/**
 * Phase 4 bulk SEO data seeder (idempotent + conservative updates).
 *
 * Usage (local only):
 * - Dry run: /tools/seo_phase4_seed.php?dry_run=1
 * - Execute: /tools/seo_phase4_seed.php?run=1
 * - Enrich thin rows only (content_html word count &lt; 450): add enrich_thin=1 with run=1
 *   or CLI: php tools/seo_phase4_seed.php --run --enrich-thin
 *   When existing content_html is &lt; 450 words, refreshes title, meta, h1, content_html, faq_json from
 *   templates (treats thin rows as auto-stubs). Rows with 450+ words are not changed (no is_custom flag).
 *
 * Defaults to dry-run when neither flag is passed.
 */

declare(strict_types=1);

$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
require_once __DIR__ . '/../include/config.php';
require_once __DIR__ . '/../include/seo_course_state_templates.php';

header('Content-Type: text/plain; charset=utf-8');

function p4_is_local(): bool
{
    $host = $_SERVER['HTTP_HOST'] ?? '';
    return stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
}

function p4_slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/i', '-', $text);
    return trim((string) $text, '-');
}

function p4_course_master_list(): array
{
    return [
        ['course_name' => 'GNM Nursing', 'course_slug' => 'gnm', 'course_code' => 'GNM'],
        ['course_name' => 'ANM Nursing', 'course_slug' => 'anm', 'course_code' => 'ANM'],
        ['course_name' => 'B.Sc Nursing', 'course_slug' => 'bsc-nursing', 'course_code' => 'BSCN'],
        ['course_name' => 'Post Basic B.Sc Nursing', 'course_slug' => 'post-basic-bsc-nursing', 'course_code' => 'PBSCN'],
        ['course_name' => 'D Pharma', 'course_slug' => 'dpharma', 'course_code' => 'DPHARMA'],
        ['course_name' => 'B Pharma', 'course_slug' => 'bpharma', 'course_code' => 'BPHARMA'],
        ['course_name' => 'CMS ED', 'course_slug' => 'cms-ed', 'course_code' => 'CMSED'],
        ['course_name' => 'Paramedical Courses', 'course_slug' => 'paramedical', 'course_code' => 'PARAMED'],
        ['course_name' => 'BMLT', 'course_slug' => 'bmlt', 'course_code' => 'BMLT'],
        ['course_name' => 'DMLT', 'course_slug' => 'dmlt', 'course_code' => 'DMLT'],
        ['course_name' => 'OTT', 'course_slug' => 'ott', 'course_code' => 'OTT'],
        ['course_name' => 'Dialysis Technician', 'course_slug' => 'dialysis-technician', 'course_code' => 'DIALYSIS'],
        ['course_name' => 'X-Ray Technician', 'course_slug' => 'xray-technician', 'course_code' => 'XRAY'],
        ['course_name' => 'Operation Theatre Technician', 'course_slug' => 'operation-theatre-technician', 'course_code' => 'OTTECH'],
        ['course_name' => 'MLT', 'course_slug' => 'mlt', 'course_code' => 'MLT'],
        ['course_name' => 'CCH', 'course_slug' => 'cch', 'course_code' => 'CCH'],
        ['course_name' => 'Distance Education', 'course_slug' => 'distance-education', 'course_code' => 'DIST'],
        ['course_name' => 'Telemedicine Support Program', 'course_slug' => 'telemedicine-support', 'course_code' => 'TELEMED'],
        ['course_name' => 'Certificate in Community Health (6 Months)', 'course_slug' => 'community-health', 'course_code' => 'COMMCH'],
        ['course_name' => 'Certificate in Maternal and Child Health Nursing (6 Months)', 'course_slug' => 'maternal-child-health-nursing', 'course_code' => 'MATCHN'],
        ['course_name' => 'Certificate in Child Health Care / Pediatric Health Care (6 Months)', 'course_slug' => 'child-health-care', 'course_code' => 'CHILDCH'],
    ];
}

function p4_row_blank(array $row, string $key): bool
{
    return !isset($row[$key]) || trim((string) $row[$key]) === '';
}

if (!p4_is_local()) {
    http_response_code(403);
    echo "Phase 4 seed utility is allowed only on local host.\n";
    exit;
}

if (!isset($conn) || !$conn) {
    http_response_code(500);
    echo "DB connection failed.\n";
    exit;
}

$cliArgs = $_SERVER['argv'] ?? [];
$cliRun = in_array('--run', $cliArgs, true);
$cliDry = in_array('--dry-run', $cliArgs, true);
$enrichThin = (isset($_GET['enrich_thin']) && $_GET['enrich_thin'] === '1') || in_array('--enrich-thin', $cliArgs, true);

$isRun = (isset($_GET['run']) && $_GET['run'] === '1') || $cliRun;
$isRun = $cliDry ? false : $isRun;
$isDry = !$isRun;

$summary = [
    'mode' => $isDry ? 'dry_run' : 'run',
    'courses_inserted' => 0,
    'courses_updated' => 0,
    'states_updated' => 0,
    'course_state_inserted' => 0,
    'course_state_updated' => 0,
    'course_state_skipped' => 0,
    'course_state_enrich_thin' => 0,
];

// Basic table checks
$requiredTables = ['seo_courses', 'seo_states', 'course_state_pages'];
foreach ($requiredTables as $t) {
    $safe = mysqli_real_escape_string($conn, $t);
    $res = mysqli_query($conn, "SHOW TABLES LIKE '{$safe}'");
    if (!$res || mysqli_num_rows($res) === 0) {
        http_response_code(500);
        echo "Missing required table: {$t}\n";
        exit;
    }
}

echo "Phase 4 SEO Seeder\n";
echo "Mode: " . $summary['mode'] . "\n\n";

$courses = p4_course_master_list();
echo "Course master list count: " . count($courses) . "\n";

// Upsert courses conservatively.
foreach ($courses as $course) {
    $slug = $course['course_slug'];
    $name = $course['course_name'];
    $code = $course['course_code'];

    $stmt = mysqli_prepare($conn, "SELECT * FROM seo_courses WHERE course_slug = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 's', $slug);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    $titleTpl = "{$name} Admission | IRME";
    $metaTpl = "Get guidance for {$name} admission with IRME support for eligibility, process, and documentation.";
    $h1Tpl = "{$name} Admission Guidance";

    if (!$row) {
        $summary['courses_inserted']++;
        if ($isRun) {
            $ins = mysqli_prepare(
                $conn,
                "INSERT INTO seo_courses
                (course_slug, course_code, course_name, is_active, is_published, is_indexable, priority_score, quality_score, source_page_path, default_title_tpl, default_meta_description_tpl, default_h1_tpl)
                VALUES (?, ?, ?, 1, 1, 1, 80, 60, ?, ?, ?, ?)"
            );
            $sourcePath = '/courses/' . $slug;
            mysqli_stmt_bind_param($ins, 'sssssss', $slug, $code, $name, $sourcePath, $titleTpl, $metaTpl, $h1Tpl);
            mysqli_stmt_execute($ins);
            mysqli_stmt_close($ins);
        }
        continue;
    }

    $updateParts = [];
    $types = '';
    $vals = [];

    if (p4_row_blank($row, 'course_name')) {
        $updateParts[] = 'course_name = ?';
        $types .= 's';
        $vals[] = $name;
    }
    if (p4_row_blank($row, 'course_code')) {
        $updateParts[] = 'course_code = ?';
        $types .= 's';
        $vals[] = $code;
    }
    if (p4_row_blank($row, 'default_title_tpl')) {
        $updateParts[] = 'default_title_tpl = ?';
        $types .= 's';
        $vals[] = $titleTpl;
    }
    if (p4_row_blank($row, 'default_meta_description_tpl')) {
        $updateParts[] = 'default_meta_description_tpl = ?';
        $types .= 's';
        $vals[] = $metaTpl;
    }
    if (p4_row_blank($row, 'default_h1_tpl')) {
        $updateParts[] = 'default_h1_tpl = ?';
        $types .= 's';
        $vals[] = $h1Tpl;
    }
    if (p4_row_blank($row, 'source_page_path')) {
        $updateParts[] = 'source_page_path = ?';
        $types .= 's';
        $vals[] = '/courses/' . $slug;
    }

    // Always ensure publishable for engine use.
    if ((string) ($row['is_active'] ?? '0') !== '1') {
        $updateParts[] = 'is_active = 1';
    }
    if ((string) ($row['is_published'] ?? '0') !== '1') {
        $updateParts[] = 'is_published = 1';
    }
    if ((string) ($row['is_indexable'] ?? '0') !== '1') {
        $updateParts[] = 'is_indexable = 1';
    }

    if (!empty($updateParts)) {
        $summary['courses_updated']++;
        if ($isRun) {
            $sql = "UPDATE seo_courses SET " . implode(', ', $updateParts) . " WHERE id = ?";
            $types .= 'i';
            $vals[] = (int) $row['id'];
            $up = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($up, $types, ...$vals);
            mysqli_stmt_execute($up);
            mysqli_stmt_close($up);
        }
    }
}

// Load active + non-excluded states.
$states = [];
$resStates = mysqli_query($conn, "SELECT * FROM seo_states WHERE is_active = 1 AND is_excluded = 0 ORDER BY priority_score DESC, state_name ASC");
while ($resStates && ($r = mysqli_fetch_assoc($resStates))) {
    $states[] = $r;
}
echo "Active non-excluded states: " . count($states) . "\n";

// Conservative state updates for canonical_url only when blank.
foreach ($states as $state) {
    if (trim((string) ($state['canonical_url'] ?? '')) === '') {
        $summary['states_updated']++;
        if ($isRun) {
            $canon = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/irme.in/' . $state['state_slug'];
            $up = mysqli_prepare($conn, "UPDATE seo_states SET canonical_url = ? WHERE id = ?");
            mysqli_stmt_bind_param($up, 'si', $canon, $state['id']);
            mysqli_stmt_execute($up);
            mysqli_stmt_close($up);
        }
    }
}

// Fetch final seeded course IDs for combinations.
$courseRows = [];
$resCourses = mysqli_query($conn, "SELECT * FROM seo_courses WHERE is_active = 1 AND is_published = 1 ORDER BY priority_score DESC, course_name ASC");
while ($resCourses && ($r = mysqli_fetch_assoc($resCourses))) {
    // Limit rollout to defined master list for safety.
    $isSelected = false;
    foreach ($courses as $c) {
        if ($c['course_slug'] === $r['course_slug']) {
            $isSelected = true;
            break;
        }
    }
    if ($isSelected) {
        $courseRows[] = $r;
    }
}
echo "Selected active courses for combinations: " . count($courseRows) . "\n\n";

foreach ($courseRows as $course) {
    foreach ($states as $state) {
        $courseId = (int) $course['id'];
        $stateId = (int) $state['id'];
        $courseSlug = (string) $course['course_slug'];
        $courseName = (string) $course['course_name'];
        $stateSlug = (string) $state['state_slug'];
        $stateName = (string) $state['state_name'];

        $pagePath = '/' . $stateSlug . '/' . $courseSlug . '-admission';
        $title = seo_csp_page_title($courseName, $stateName);
        $meta = seo_csp_page_meta($courseName, $stateName);
        $h1 = seo_csp_page_h1($courseName, $stateName);
        $contentHtml = seo_csp_page_content_html($courseName, $stateName, $courseSlug);
        $faqJson = seo_csp_faq_json($courseName, $stateName);
        $canonical = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/irme.in' . $pagePath;

        $chk = mysqli_prepare($conn, "SELECT * FROM course_state_pages WHERE course_id = ? AND state_id = ? LIMIT 1");
        mysqli_stmt_bind_param($chk, 'ii', $courseId, $stateId);
        mysqli_stmt_execute($chk);
        $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));
        mysqli_stmt_close($chk);

        if (!$existing) {
            $summary['course_state_inserted']++;
            if ($isRun) {
                $ins = mysqli_prepare(
                    $conn,
                    "INSERT INTO course_state_pages
                    (course_id, state_id, is_active, is_published, is_indexable, priority_score, quality_score, source_page_path, canonical_url, title, meta_description, h1, content_html, faq_json, published_at)
                    VALUES (?, ?, 1, 1, 1, 70, 60, ?, ?, ?, ?, ?, ?, ?, NOW())"
                );
                mysqli_stmt_bind_param($ins, 'iisssssss', $courseId, $stateId, $pagePath, $canonical, $title, $meta, $h1, $contentHtml, $faqJson);
                mysqli_stmt_execute($ins);
                mysqli_stmt_close($ins);
            }
            continue;
        }

        $updParts = [];
        $types = '';
        $vals = [];

        if (p4_row_blank($existing, 'source_page_path')) {
            $updParts[] = 'source_page_path = ?';
            $types .= 's';
            $vals[] = $pagePath;
        }
        if (p4_row_blank($existing, 'canonical_url')) {
            $updParts[] = 'canonical_url = ?';
            $types .= 's';
            $vals[] = $canonical;
        }
        if (p4_row_blank($existing, 'title')) {
            $updParts[] = 'title = ?';
            $types .= 's';
            $vals[] = $title;
        }
        if (p4_row_blank($existing, 'meta_description')) {
            $updParts[] = 'meta_description = ?';
            $types .= 's';
            $vals[] = $meta;
        }
        if (p4_row_blank($existing, 'h1')) {
            $updParts[] = 'h1 = ?';
            $types .= 's';
            $vals[] = $h1;
        }
        if (p4_row_blank($existing, 'content_html')) {
            $updParts[] = 'content_html = ?';
            $types .= 's';
            $vals[] = $contentHtml;
        }
        if (p4_row_blank($existing, 'faq_json')) {
            $updParts[] = 'faq_json = ?';
            $types .= 's';
            $vals[] = $faqJson;
        }

        if ((string) ($existing['is_active'] ?? '0') !== '1') {
            $updParts[] = 'is_active = 1';
        }
        if ((string) ($existing['is_published'] ?? '0') !== '1') {
            $updParts[] = 'is_published = 1';
        }
        if ((string) ($existing['is_indexable'] ?? '0') !== '1') {
            $updParts[] = 'is_indexable = 1';
        }

        if (!empty($updParts)) {
            $summary['course_state_updated']++;
            if ($isRun) {
                $sql = "UPDATE course_state_pages SET " . implode(', ', $updParts) . " WHERE id = ?";
                $types .= 'i';
                $vals[] = (int) $existing['id'];
                $up = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($up, $types, ...$vals);
                mysqli_stmt_execute($up);
                mysqli_stmt_close($up);
            }
        } else {
            $summary['course_state_skipped']++;
        }

        // Deepen thin pages: no is_custom flag — treat &lt;450 words as seeded stubs; refresh full on-page SEO.
        if ($existing && $enrichThin) {
            $wc = seo_csp_content_word_count((string) ($existing['content_html'] ?? ''));
            if ($wc < 450) {
                $summary['course_state_enrich_thin']++;
                if ($isRun) {
                    $enrichStmt = mysqli_prepare(
                        $conn,
                        'UPDATE course_state_pages SET title = ?, meta_description = ?, h1 = ?, content_html = ?, faq_json = ? WHERE id = ?'
                    );
                    mysqli_stmt_bind_param(
                        $enrichStmt,
                        'sssssi',
                        $title,
                        $meta,
                        $h1,
                        $contentHtml,
                        $faqJson,
                        $existing['id']
                    );
                    mysqli_stmt_execute($enrichStmt);
                    mysqli_stmt_close($enrichStmt);
                }
            }
        }
    }
}

// Current snapshot counts
$totalCourses = (int) (mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM seo_courses"))[0] ?? 0);
$totalStates = (int) (mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM seo_states"))[0] ?? 0);
$totalCourseState = (int) (mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM course_state_pages"))[0] ?? 0);

echo "Summary:\n";
echo "- courses_inserted: {$summary['courses_inserted']}\n";
echo "- courses_updated: {$summary['courses_updated']}\n";
echo "- states_updated: {$summary['states_updated']}\n";
echo "- course_state_inserted: {$summary['course_state_inserted']}\n";
echo "- course_state_updated: {$summary['course_state_updated']}\n";
echo "- course_state_skipped: {$summary['course_state_skipped']}\n";
echo "- course_state_enrich_thin: {$summary['course_state_enrich_thin']}" . ($enrichThin ? '' : ' (pass enrich_thin=1 or --enrich-thin with run)') . "\n\n";

echo "Current totals:\n";
echo "- seo_courses: {$totalCourses}\n";
echo "- seo_states: {$totalStates}\n";
echo "- course_state_pages: {$totalCourseState}\n\n";

echo "URL pattern confirmed: /{state-slug}/{course-slug}-admission\n";
echo "Resolver-compatible course URL: /courses/{course-slug}\n";
echo "Resolver-compatible state URL: /{state-slug}\n";
