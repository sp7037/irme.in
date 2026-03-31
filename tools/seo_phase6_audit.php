<?php
declare(strict_types=1);

/**
 * Phase 6: Content Quality Audit + Thin Content Detection + Publishability Control
 * Read-only by default.
 *
 * Optional safe autofill mode:
 * - Browser: ?autofill=1&run=1
 * - CLI: php tools/seo_phase6_audit.php --autofill --run
 *
 * Autofill updates only EMPTY fields:
 * - title / meta_description / h1
 */

require_once __DIR__ . '/../include/config.php';
require_once __DIR__ . '/../include/seo_helpers.php';
require_once __DIR__ . '/../include/seo_render.php';
require_once __DIR__ . '/../include/seo_course_state_templates.php';

$isCli = PHP_SAPI === 'cli';
$host = $_SERVER['HTTP_HOST'] ?? '';
$isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
if (!$isCli && !$isLocal) {
    http_response_code(403);
    echo '403 Forbidden';
    exit;
}

if (!isset($conn) || !$conn) {
    http_response_code(500);
    echo 'DB connection failed.';
    exit;
}

$cliArgs = $_SERVER['argv'] ?? [];
$allowAutofill = (isset($_GET['autofill']) && $_GET['autofill'] === '1') || in_array('--autofill', $cliArgs, true);
$runAutofill = ((isset($_GET['run']) && $_GET['run'] === '1') || in_array('--run', $cliArgs, true)) && $allowAutofill;

function a_word_count(string $html): int
{
    $txt = trim(preg_replace('/\s+/', ' ', strip_tags($html)));
    if ($txt === '') {
        return 0;
    }
    return count(preg_split('/\s+/', $txt));
}

function a_slug_ok(string $slug): bool
{
    return (bool) preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug);
}

function a_len(string $s): int
{
    return mb_strlen(trim($s));
}

function a_norm_text(string $s): string
{
    $s = strtolower(trim(strip_tags($s)));
    $s = preg_replace('/\s+/', ' ', $s);
    return (string) $s;
}

/** Text before first pipe (title tagline segment vs. brand suffix). */
function a_csp_title_main_segment(string $title): string
{
    $title = trim($title);
    $p = mb_strpos($title, '|');
    if ($p !== false) {
        $title = trim(mb_substr($title, 0, $p));
    }
    return a_norm_text($title);
}

function a_csp_title_has_combined_intent(string $titleNorm, string $courseName, string $stateName, string $courseSlug, string $stateSlug): bool
{
    $cn = a_norm_text($courseName);
    $sn = a_norm_text($stateName);
    $slugCourse = a_norm_text(str_replace('-', ' ', $courseSlug));
    $slugState = a_norm_text(str_replace('-', ' ', $stateSlug));

    $hasCourse = ($cn !== '' && stripos($titleNorm, $cn) !== false)
        || ($slugCourse !== '' && stripos($titleNorm, $slugCourse) !== false);
    $hasState = ($sn !== '' && stripos($titleNorm, $sn) !== false)
        || ($slugState !== '' && stripos($titleNorm, $slugState) !== false);
    $hasAdmission = stripos($titleNorm, 'admission') !== false;

    return $hasCourse && $hasState && $hasAdmission;
}

function a_h1_aligns_with_title(string $title, string $h1): bool
{
    if ($title === '' || $h1 === '') {
        return true;
    }
    $main = a_csp_title_main_segment($title);
    $hNorm = a_norm_text($h1);
    if ($main === $hNorm) {
        return true;
    }
    if ($main !== '' && $hNorm !== '' && (stripos($main, $hNorm) !== false || stripos($hNorm, $main) !== false)) {
        return true;
    }
    return false;
}

function a_json_faq_count(string $json): int
{
    if (trim($json) === '') {
        return 0;
    }
    $arr = json_decode($json, true);
    if (!is_array($arr)) {
        return -1;
    }
    $valid = 0;
    foreach ($arr as $item) {
        if (!is_array($item)) {
            continue;
        }
        $q = trim((string) ($item['question'] ?? $item['q'] ?? ''));
        $a = trim((string) ($item['answer'] ?? $item['a'] ?? ''));
        if ($q !== '' && $a !== '') {
            $valid++;
        }
    }
    return $valid;
}

function a_status_from_score(int $score): string
{
    if ($score >= 80) {
        return 'Strong';
    }
    if ($score >= 60) {
        return 'Medium';
    }
    return 'Weak';
}

function a_recommendation(int $score, bool $thin, bool $dup, array $issues): string
{
    if ($score < 60 || $thin || $dup || in_array('missing title', $issues, true) || in_array('missing meta description', $issues, true)) {
        return 'NOINDEX';
    }
    if ($score >= 75) {
        return 'INDEX';
    }
    return 'IMPROVE';
}

function a_fetch_all(mysqli $conn, string $sql): array
{
    $rows = [];
    $res = mysqli_query($conn, $sql);
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $rows[] = $row;
    }
    return $rows;
}

// Fetch rows (single-pass, no N+1)
$courses = a_fetch_all($conn, "SELECT id, course_slug, course_name, default_title_tpl, default_meta_description_tpl, default_h1_tpl, is_active, is_published, is_indexable, created_at, updated_at FROM seo_courses ORDER BY id ASC");
$states = a_fetch_all($conn, "SELECT id, state_slug, state_name, is_active, is_excluded, meta_title, meta_description, h1, content_html, faq_json, created_at, updated_at FROM seo_states ORDER BY id ASC");
$pages = a_fetch_all(
    $conn,
    "SELECT
        csp.id,
        csp.course_id,
        csp.state_id,
        csp.title,
        csp.meta_description,
        csp.h1,
        csp.content_html,
        csp.faq_json,
        csp.is_active,
        csp.is_published,
        csp.is_indexable,
        csp.created_at,
        csp.updated_at,
        sc.course_slug,
        sc.course_name,
        ss.state_slug,
        ss.state_name
     FROM course_state_pages csp
     LEFT JOIN seo_courses sc ON sc.id = csp.course_id
     LEFT JOIN seo_states ss ON ss.id = csp.state_id
     ORDER BY csp.id ASC"
);

// Duplicate maps
$titleMap = [];
$metaMap = [];
$contentMap = [];

foreach ($courses as $r) {
    $title = a_norm_text((string) ($r['default_title_tpl'] ?? ''));
    $meta = a_norm_text((string) ($r['default_meta_description_tpl'] ?? ''));
    if ($title !== '') {
        $titleMap['course:' . $title][] = 'course:' . $r['id'];
    }
    if ($meta !== '') {
        $metaMap['course:' . $meta][] = 'course:' . $r['id'];
    }
}
foreach ($pages as $r) {
    $title = a_norm_text((string) ($r['title'] ?? ''));
    $meta = a_norm_text((string) ($r['meta_description'] ?? ''));
    $content = a_norm_text((string) ($r['content_html'] ?? ''));
    if ($title !== '') {
        $titleMap['csp:' . $title][] = 'csp:' . $r['id'];
    }
    if ($meta !== '') {
        $metaMap['csp:' . $meta][] = 'csp:' . $r['id'];
    }
    if ($content !== '') {
        $contentMap[$content][] = 'csp:' . $r['id'];
    }
}
foreach ($states as $r) {
    $title = a_norm_text((string) ($r['state_name'] ?? ''));
    if ($title !== '') {
        $titleMap['state:' . $title][] = 'state:' . $r['id'];
    }
}

$dupTitleSet = [];
$dupMetaSet = [];
$dupContentSet = [];
$dupGroups = ['title' => 0, 'meta' => 0, 'content' => 0];
foreach ($titleMap as $k => $ids) {
    if (count($ids) > 1) {
        $dupGroups['title']++;
        foreach ($ids as $id) {
            $dupTitleSet[$id] = true;
        }
    }
}
foreach ($metaMap as $k => $ids) {
    if (count($ids) > 1) {
        $dupGroups['meta']++;
        foreach ($ids as $id) {
            $dupMetaSet[$id] = true;
        }
    }
}
foreach ($contentMap as $k => $ids) {
    if (count($ids) > 1 && a_word_count($k) > 40) {
        $dupGroups['content']++;
        foreach ($ids as $id) {
            $dupContentSet[$id] = true;
        }
    }
}

$rows = [];
$autofillUpdates = [];

// Courses audit
foreach ($courses as $r) {
    $idKey = 'course:' . $r['id'];
    $slug = trim((string) ($r['course_slug'] ?? ''));
    $title = trim((string) ($r['default_title_tpl'] ?? ''));
    $meta = trim((string) ($r['default_meta_description_tpl'] ?? ''));
    $h1 = trim((string) ($r['default_h1_tpl'] ?? ''));
    $issues = [];
    $score = 0;

    // Slug (10)
    if ($slug === '') {
        $issues[] = 'missing slug';
    } elseif (!a_slug_ok($slug)) {
        $issues[] = 'slug not SEO-friendly';
        $score += 5;
    } else {
        $score += 10;
    }

    // Title (15)
    $tLen = a_len($title);
    if ($title === '') {
        $issues[] = 'missing title';
    } else {
        if ($tLen < 30) {
            $issues[] = 'title too short';
            $score += 6;
        } elseif ($tLen > 70) {
            $issues[] = 'title too long';
            $score += 8;
        } else {
            $score += 12;
        }
        if ($slug !== '' && stripos(a_norm_text($title), str_replace('-', ' ', $slug)) !== false) {
            $score += 3;
        } else {
            $issues[] = 'title missing main keyword';
        }
    }

    // Meta (15)
    $mLen = a_len($meta);
    if ($meta === '') {
        $issues[] = 'missing meta description';
    } else {
        if ($mLen < 80) {
            $issues[] = 'meta too short';
            $score += 5;
        } elseif ($mLen > 170) {
            $issues[] = 'meta too long';
            $score += 7;
        } elseif ($mLen >= 120 && $mLen <= 160) {
            $score += 15;
        } else {
            $score += 11;
        }
    }

    // H1 (10)
    if ($h1 === '') {
        $issues[] = 'missing h1';
    } else {
        $score += 10;
    }

    // Content (30) — seo_courses has no body/FAQ columns; score default_* templates as the publishable surface.
    $contentProxy = 0;
    if ($title !== '' && $tLen >= 20 && $meta !== '' && $mLen >= 70 && $h1 !== '') {
        $contentProxy = 30;
    } elseif ($title !== '' && $meta !== '' && $h1 !== '') {
        $contentProxy = 22;
    } elseif ($meta !== '' || $title !== '') {
        $contentProxy = 12;
    } else {
        $contentProxy = 0;
    }
    $score += $contentProxy;

    // FAQ (20) — not stored on seo_courses; no penalty (child course-state pages carry FAQs).
    $score += 20;

    $thin = false;
    $dup = isset($dupTitleSet[$idKey]) || isset($dupMetaSet[$idKey]);
    if (isset($dupTitleSet[$idKey])) {
        $issues[] = 'duplicate title';
    }
    if (isset($dupMetaSet[$idKey])) {
        $issues[] = 'duplicate meta description';
    }
    $status = a_status_from_score($score);
    $rec = a_recommendation($score, $thin, $dup, $issues);

    // Optional safe autofill
    if ($allowAutofill) {
        $fill = [];
        if ($title === '') {
            $fill['default_title_tpl'] = strtoupper(str_replace('-', ' ', $slug)) . ' Course Admission 2026 | IRME';
        }
        if ($meta === '') {
            $fill['default_meta_description_tpl'] = 'Apply for ' . strtoupper(str_replace('-', ' ', $slug)) . ' admission with IRME guidance. Eligibility, process and documentation support.';
        }
        if ($h1 === '') {
            $fill['default_h1_tpl'] = strtoupper(str_replace('-', ' ', $slug)) . ' Course Admission Guidance';
        }
        if (!empty($fill)) {
            $autofillUpdates[] = ['table' => 'seo_courses', 'id' => (int) $r['id'], 'fields' => $fill];
        }
    }

    $rows['courses'][] = [
        'id' => (int) $r['id'],
        'url' => $slug !== '' ? seo_course_url($slug) : '',
        'score' => $score,
        'status' => $status,
        'recommendation' => $rec,
        'issues' => $issues,
        'thin' => $thin,
    ];
}

// States audit (reads seo_states real SEO columns)
foreach ($states as $r) {
    $idKey = 'state:' . $r['id'];
    $slug = trim((string) ($r['state_slug'] ?? ''));
    $stateName = trim((string) ($r['state_name'] ?? ''));
    $title = trim((string) ($r['meta_title'] ?? ''));
    if ($title === '') {
        $title = $stateName;
    }
    $h1 = trim((string) ($r['h1'] ?? ''));
    $meta = trim((string) ($r['meta_description'] ?? ''));
    $content = trim((string) ($r['content_html'] ?? ''));
    $faqJson = trim((string) ($r['faq_json'] ?? ''));
    $issues = [];
    $score = 0;

    // Slug (10)
    if ($slug === '') {
        $issues[] = 'missing slug';
    } elseif (!a_slug_ok($slug)) {
        $issues[] = 'slug not SEO-friendly';
        $score += 5;
    } else {
        $score += 10;
    }

    // Title (15)
    if ($title === '') {
        $issues[] = 'missing title';
    } else {
        $tLen = a_len($title);
        if ($tLen < 30) {
            $issues[] = 'title too short';
            $score += 8;
        } elseif ($tLen > 75) {
            $issues[] = 'title too long';
            $score += 10;
        } else {
            $score += 15;
        }
    }

    // Meta (15)
    $mLen = a_len($meta);
    if ($meta === '') {
        $issues[] = 'missing meta description';
    } elseif ($mLen < 80) {
        $issues[] = 'meta too short';
        $score += 6;
    } elseif ($mLen > 170) {
        $issues[] = 'meta too long';
        $score += 8;
    } elseif ($mLen >= 120 && $mLen <= 160) {
        $score += 15;
    } else {
        $score += 11;
    }

    // H1 (10)
    if ($h1 === '') {
        $issues[] = 'missing h1';
    } else {
        $score += 10;
        if ($title !== '' && stripos(a_norm_text($h1), a_norm_text($title)) === false) {
            $issues[] = 'h1 not aligned with title';
        }
    }

    // Content (30)
    $words = a_word_count($content);
    if ($content === '') {
        $issues[] = 'missing content_html';
    } elseif ($words < 250) {
        $issues[] = 'thin content (<250 words)';
        $score += 10;
    } elseif ($words < 400) {
        $issues[] = 'content medium (250-399 words)';
        $score += 20;
    } else {
        $score += 30;
    }

    // FAQ (20)
    $faqCount = a_json_faq_count($faqJson);
    if ($faqCount === -1) {
        $issues[] = 'invalid faq_json';
    } elseif ($faqCount === 0) {
        $issues[] = 'missing FAQs';
    } elseif ($faqCount < 3) {
        $issues[] = 'insufficient FAQs (<3)';
        $score += 8;
    } elseif ($faqCount < 4) {
        $issues[] = 'FAQs acceptable (3)';
        $score += 16;
    } else {
        $score += 20;
    }

    if ((string) ($r['is_active'] ?? '0') !== '1') {
        $issues[] = 'inactive state';
    }
    if ((string) ($r['is_excluded'] ?? '0') === '1') {
        $issues[] = 'state excluded';
    }
    $thin = ($content === '' || $words < 250);
    $dup = isset($dupTitleSet[$idKey]);
    if ($dup) {
        $issues[] = 'duplicate title';
    }

    $status = a_status_from_score($score);
    $rec = a_recommendation($score, $thin, $dup, $issues);

    $rows['states'][] = [
        'id' => (int) $r['id'],
        'url' => $slug !== '' ? seo_state_url($slug) : '',
        'score' => $score,
        'status' => $status,
        'recommendation' => $rec,
        'issues' => $issues,
        'thin' => $thin,
    ];
}

// Course-state pages audit
foreach ($pages as $r) {
    $idKey = 'csp:' . $r['id'];
    $courseSlug = trim((string) ($r['course_slug'] ?? ''));
    $stateSlug = trim((string) ($r['state_slug'] ?? ''));
    $courseName = trim((string) ($r['course_name'] ?? ''));
    $stateName = trim((string) ($r['state_name'] ?? ''));
    $title = trim((string) ($r['title'] ?? ''));
    $meta = trim((string) ($r['meta_description'] ?? ''));
    $h1 = trim((string) ($r['h1'] ?? ''));
    $content = trim((string) ($r['content_html'] ?? ''));
    $faqJson = trim((string) ($r['faq_json'] ?? ''));
    $issues = [];
    $score = 0;

    // Slug quality (10): both slugs valid
    if ($courseSlug === '' || $stateSlug === '') {
        $issues[] = 'missing slug(s)';
    } elseif (!a_slug_ok($courseSlug) || !a_slug_ok($stateSlug)) {
        $issues[] = 'slug not SEO-friendly';
        $score += 5;
    } else {
        $score += 10;
    }

    // Title (15) — allow longer IRME template titles (pipe suffix)
    $tLen = a_len($title);
    $titleNorm = a_norm_text($title);
    if ($title === '') {
        $issues[] = 'missing title';
    } else {
        if ($tLen < 28) {
            $issues[] = 'title too short';
            $score += 6;
        } elseif ($tLen > 120) {
            $issues[] = 'title too long';
            $score += 8;
        } else {
            $score += 12;
        }
        if (a_csp_title_has_combined_intent($titleNorm, $courseName, $stateName, $courseSlug, $stateSlug)) {
            $score += 3;
        } else {
            $issues[] = 'title missing combined keyword intent';
        }
    }

    // Meta (15)
    $mLen = a_len($meta);
    if ($meta === '') {
        $issues[] = 'missing meta description';
    } else {
        if ($mLen < 80) {
            $issues[] = 'meta too short';
            $score += 5;
        } elseif ($mLen > 170) {
            $issues[] = 'meta too long';
            $score += 7;
        } elseif ($mLen >= 120 && $mLen <= 160) {
            $score += 15;
        } else {
            $score += 11;
        }
    }

    // H1 (10)
    if ($h1 === '') {
        $issues[] = 'missing h1';
    } else {
        $score += 10;
        if (!a_h1_aligns_with_title($title, $h1)) {
            $issues[] = 'h1 not aligned with title';
        }
    }

    // Content (30) — target depth 450+ words (Phase 4 template)
    $words = a_word_count($content);
    if ($content === '') {
        $issues[] = 'missing content_html';
    } elseif ($words < 300) {
        $issues[] = 'thin content (<300 words)';
        $score += 10;
    } elseif ($words < 450) {
        $issues[] = 'content light (300-449 words)';
        $score += 18;
    } elseif ($words < 600) {
        $score += 26;
    } else {
        $score += 30;
    }

    // FAQ (20)
    $faqCount = a_json_faq_count($faqJson);
    if ($faqCount === -1) {
        $issues[] = 'invalid faq_json';
    } elseif ($faqCount === 0) {
        $issues[] = 'missing FAQs';
    } elseif ($faqCount < 3) {
        $issues[] = 'insufficient FAQs (<3)';
        $score += 8;
    } elseif ($faqCount < 4) {
        $issues[] = 'FAQs acceptable (3)';
        $score += 16;
    } else {
        $score += 20;
    }

    // Duplicate detection
    $dup = false;
    if (isset($dupTitleSet[$idKey])) {
        $issues[] = 'duplicate title';
        $dup = true;
    }
    if (isset($dupMetaSet[$idKey])) {
        $issues[] = 'duplicate meta description';
        $dup = true;
    }
    if (isset($dupContentSet[$idKey])) {
        $issues[] = 'duplicate content block';
        $dup = true;
    }

    // Thin = below Phase 4 depth target or empty / dup body
    $thin = ($content === '' || $words < 450 || isset($dupContentSet[$idKey]));

    // Optional safe autofill only empty fields
    if ($allowAutofill) {
        $fill = [];
        if ($title === '' && $courseName !== '' && $stateName !== '') {
            $fill['title'] = seo_csp_page_title($courseName, $stateName);
        }
        if ($meta === '' && $courseName !== '' && $stateName !== '') {
            $fill['meta_description'] = seo_csp_page_meta($courseName, $stateName);
        }
        if ($h1 === '' && $courseName !== '' && $stateName !== '') {
            $fill['h1'] = seo_csp_page_h1($courseName, $stateName);
        }
        if (!empty($fill)) {
            $autofillUpdates[] = ['table' => 'course_state_pages', 'id' => (int) $r['id'], 'fields' => $fill];
        }
    }

    $status = a_status_from_score($score);
    $rec = a_recommendation($score, $thin, $dup, $issues);
    $rows['course_states'][] = [
        'id' => (int) $r['id'],
        'url' => ($courseSlug !== '' && $stateSlug !== '') ? seo_course_state_url($stateSlug, $courseSlug) : '',
        'score' => $score,
        'status' => $status,
        'recommendation' => $rec,
        'issues' => $issues,
        'thin' => $thin,
    ];
}

// Optional write execution (only when explicitly requested)
$autofillApplied = 0;
if ($runAutofill) {
    foreach ($autofillUpdates as $u) {
        $table = $u['table'];
        $id = (int) $u['id'];
        $fields = $u['fields'];
        if (empty($fields)) {
            continue;
        }
        $parts = [];
        $types = '';
        $vals = [];
        foreach ($fields as $k => $v) {
            $parts[] = "{$k} = ?";
            $types .= 's';
            $vals[] = $v;
        }
        $types .= 'i';
        $vals[] = $id;
        $sql = "UPDATE {$table} SET " . implode(', ', $parts) . " WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, $types, ...$vals);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $autofillApplied++;
        }
    }
}

function a_counts(array $items): array
{
    $out = ['total' => count($items), 'strong' => 0, 'medium' => 0, 'weak' => 0, 'thin' => 0];
    foreach ($items as $r) {
        $st = $r['status'] ?? 'Weak';
        if ($st === 'Strong') {
            $out['strong']++;
        } elseif ($st === 'Medium') {
            $out['medium']++;
        } else {
            $out['weak']++;
        }
        if (!empty($r['thin'])) {
            $out['thin']++;
        }
    }
    return $out;
}

$countsCourses = a_counts($rows['courses'] ?? []);
$countsStates = a_counts($rows['states'] ?? []);
$countsCsp = a_counts($rows['course_states'] ?? []);
$summary = [
    'total_pages' => $countsCourses['total'] + $countsStates['total'] + $countsCsp['total'],
    'strong_pages' => $countsCourses['strong'] + $countsStates['strong'] + $countsCsp['strong'],
    'medium_pages' => $countsCourses['medium'] + $countsStates['medium'] + $countsCsp['medium'],
    'weak_pages' => $countsCourses['weak'] + $countsStates['weak'] + $countsCsp['weak'],
    'thin_pages' => $countsCourses['thin'] + $countsStates['thin'] + $countsCsp['thin'],
    'duplicate_groups' => $dupGroups['title'] + $dupGroups['meta'] + $dupGroups['content'],
];

$sqlSuggestions = [
    "-- Suggested only, not executed:",
    "-- Prefer measuring body depth by word count in the audit UI; rough CHAR length is not reliable for HTML.",
    "UPDATE course_state_pages SET is_indexable = 0 WHERE is_active = 1 AND is_published = 1 AND (content_html IS NULL OR content_html = '');",
    "UPDATE course_state_pages SET is_indexable = 0 WHERE title IS NULL OR title = '' OR meta_description IS NULL OR meta_description = '';",
];

if ($isCli) {
    echo "Phase 6 Audit Summary\n";
    echo "- total_pages: {$summary['total_pages']}\n";
    echo "- strong_pages: {$summary['strong_pages']}\n";
    echo "- medium_pages: {$summary['medium_pages']}\n";
    echo "- weak_pages: {$summary['weak_pages']}\n";
    echo "- thin_pages: {$summary['thin_pages']}\n";
    echo "- duplicate_groups: {$summary['duplicate_groups']}\n";
    echo "- autofill_mode: " . ($allowAutofill ? 'enabled' : 'disabled') . "\n";
    echo "- autofill_applied: {$autofillApplied}\n\n";

    $printSample = static function (string $label, array $items): void {
        echo $label . " sample:\n";
        $slice = array_slice($items, 0, 5);
        foreach ($slice as $r) {
            echo "- id={$r['id']} score={$r['score']} status={$r['status']} rec={$r['recommendation']} url={$r['url']}\n";
        }
        echo "\n";
    };
    $printSample('Courses', $rows['courses']);
    $printSample('States', $rows['states']);
    $printSample('Course-State', $rows['course_states']);
    echo implode("\n", $sqlSuggestions) . "\n";
    exit;
}

header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SEO Phase 6 Audit</title>
  <style>
    body{font-family:Arial,sans-serif;margin:18px}
    .summary{background:#f5f6f8;border:1px solid #ddd;padding:12px;border-radius:8px;margin-bottom:14px}
    table{border-collapse:collapse;width:100%;margin-bottom:20px;font-size:13px}
    th,td{border:1px solid #ddd;padding:7px;vertical-align:top}
    th{background:#fafafa}
    .s-strong{color:#1b8a2f;font-weight:bold}
    .s-medium{color:#b38600;font-weight:bold}
    .s-weak{color:#b00020;font-weight:bold}
    .rec-index{color:#1b8a2f;font-weight:bold}
    .rec-improve{color:#b38600;font-weight:bold}
    .rec-noindex{color:#b00020;font-weight:bold}
    .small{font-size:12px;color:#666}
    .issues{max-width:450px;word-break:break-word}
  </style>
</head>
<body>
  <h1>Phase 6: SEO Content Quality Audit</h1>
  <div class="summary">
    <strong>Summary</strong><br>
    Total pages audited: <?= (int) $summary['total_pages'] ?><br>
    Strong: <?= (int) $summary['strong_pages'] ?> |
    Medium: <?= (int) $summary['medium_pages'] ?> |
    Weak: <?= (int) $summary['weak_pages'] ?><br>
    Thin pages: <?= (int) $summary['thin_pages'] ?><br>
    Duplicate groups (title/meta/content): <?= (int) $summary['duplicate_groups'] ?><br>
    Autofill mode: <?= $allowAutofill ? 'enabled' : 'disabled' ?><?= $allowAutofill ? (' | Applied updates: ' . (int) $autofillApplied) : '' ?>
  </div>

  <?php
  $renderTable = static function (string $heading, array $items): void {
      ?>
      <h2><?= seo_safe_output($heading) ?></h2>
      <table>
        <tr><th>ID</th><th>URL</th><th>Score</th><th>Status</th><th>Recommendation</th><th>Issues</th></tr>
        <?php foreach ($items as $r):
            $statusClass = $r['status'] === 'Strong' ? 's-strong' : ($r['status'] === 'Medium' ? 's-medium' : 's-weak');
            $recClass = $r['recommendation'] === 'INDEX' ? 'rec-index' : ($r['recommendation'] === 'IMPROVE' ? 'rec-improve' : 'rec-noindex');
            ?>
            <tr>
              <td><?= (int) $r['id'] ?></td>
              <td class="small"><?= seo_safe_output((string) $r['url']) ?></td>
              <td><?= (int) $r['score'] ?></td>
              <td class="<?= $statusClass ?>"><?= seo_safe_output($r['status']) ?></td>
              <td class="<?= $recClass ?>"><?= seo_safe_output($r['recommendation']) ?></td>
              <td class="issues"><?= seo_safe_output(implode(', ', $r['issues'])) ?></td>
            </tr>
        <?php endforeach; ?>
      </table>
      <?php
  };
  $renderTable('Course Pages (seo_courses)', $rows['courses']);
  $renderTable('State Pages (seo_states)', $rows['states']);
  $renderTable('Course-State Pages (course_state_pages)', $rows['course_states']);
  ?>

  <h2>SQL Suggestions (Not Executed)</h2>
  <pre><?= seo_safe_output(implode("\n", $sqlSuggestions)) ?></pre>
</body>
</html>

