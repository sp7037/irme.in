<?php
declare(strict_types=1);

/**
 * IRME Full SEO Audit Tool (read-only)
 * - Audits seo_courses, seo_states, course_state_pages, seo_cities (if exists)
 * - Supports local HTML report and CSV export
 * - Never writes DB/content/routing
 *
 * Query params:
 *   ?type=course|state|course_state|city
 *   ?only=weak|localhost|duplicates
 *   ?format=html|csv
 */

require_once __DIR__ . '/../include/config.php';
require_once __DIR__ . '/../include/seo_helpers.php';

function audit_h(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

function audit_table_exists(mysqli $conn, string $table): bool
{
    $safe = mysqli_real_escape_string($conn, $table);
    $res = mysqli_query($conn, "SHOW TABLES LIKE '{$safe}'");
    return (bool) ($res && mysqli_num_rows($res) > 0);
}

function audit_columns(mysqli $conn, string $table): array
{
    $out = [];
    $res = mysqli_query($conn, "SHOW COLUMNS FROM {$table}");
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $out[(string) $row['Field']] = true;
    }
    return $out;
}

function audit_pick(array $row, array $keys, string $default = ''): string
{
    foreach ($keys as $k) {
        if (array_key_exists($k, $row) && trim((string) $row[$k]) !== '') {
            return trim((string) $row[$k]);
        }
    }
    return $default;
}

function audit_len(string $s): int
{
    return mb_strlen(trim($s));
}

function audit_norm(string $s): string
{
    $s = strtolower(trim(strip_tags($s)));
    $s = preg_replace('/\s+/', ' ', $s);
    return (string) $s;
}

function audit_words(string $html): int
{
    $txt = trim(preg_replace('/\s+/', ' ', strip_tags($html)));
    if ($txt === '') {
        return 0;
    }
    return count(preg_split('/\s+/', $txt));
}

function audit_slug_ok(string $slug): bool
{
    return (bool) preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug);
}

function audit_faq_count(string $faqJson): int
{
    if (trim($faqJson) === '') {
        return 0;
    }
    $arr = json_decode($faqJson, true);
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

function audit_build_url(string $type, string $courseSlug, string $stateSlug, string $citySlug = ''): string
{
    if ($type === 'course' && $courseSlug !== '') {
        return seo_course_url($courseSlug);
    }
    if ($type === 'state' && $stateSlug !== '') {
        return seo_state_url($stateSlug);
    }
    if ($type === 'course_state' && $courseSlug !== '' && $stateSlug !== '') {
        return seo_course_state_url($stateSlug, $courseSlug);
    }
    if ($type === 'city' && $stateSlug !== '' && $citySlug !== '') {
        return seo_state_url($stateSlug) . '?city=' . rawurlencode($citySlug);
    }
    return '';
}

function audit_near_duplicate_key(string $text): string
{
    $text = preg_replace('/[^a-z0-9 ]/i', '', strtolower($text));
    $text = preg_replace('/\s+/', ' ', trim((string) $text));
    $tokens = explode(' ', (string) $text);
    if (count($tokens) > 16) {
        $tokens = array_slice($tokens, 0, 16);
    }
    return implode(' ', $tokens);
}

function audit_score_label(int $score): string
{
    if ($score >= 80) {
        return 'Strong';
    }
    if ($score >= 60) {
        return 'Medium';
    }
    return 'Weak';
}

function audit_recommendation(array $row): string
{
    $score = (int) ($row['score'] ?? 0);
    $severe = [
        'missing title',
        'missing meta description',
        'missing h1',
        'missing canonical',
        'localhost canonical in DB',
        'duplicate title',
        'duplicate meta description',
        'duplicate content hash',
        'city_fallback_risk = yes',
    ];
    $issueSet = array_flip($row['issues']);
    $hasSevere = false;
    foreach ($severe as $key) {
        if (isset($issueSet[$key])) {
            $hasSevere = true;
            break;
        }
    }

    $active = (string) ($row['is_active'] ?? '0') === '1';
    $published = (string) ($row['is_published'] ?? '1') === '1';
    $indexable = (string) ($row['is_indexable'] ?? '1') === '1';

    if (!$active || !$published || !$indexable || $score < 55 || $hasSevere) {
        return 'NOINDEX';
    }
    if ($score >= 78) {
        return 'INDEX';
    }
    return 'IMPROVE';
}

seo_tools_require_access();

if (!isset($conn) || !$conn) {
    http_response_code(500);
    echo 'DB connection not available.';
    exit;
}

$hasCities = audit_table_exists($conn, 'seo_cities');
$cityCols = $hasCities ? audit_columns($conn, 'seo_cities') : [];

$courses = [];
$states = [];
$courseStates = [];
$cities = [];

$res = mysqli_query(
    $conn,
    "SELECT id, course_slug, course_name, canonical_url, default_title_tpl, default_meta_description_tpl, default_h1_tpl,
            is_active, is_published, is_indexable
     FROM seo_courses ORDER BY id ASC"
);
while ($res && ($r = mysqli_fetch_assoc($res))) {
    $courses[] = $r;
}

$res = mysqli_query(
    $conn,
    "SELECT id, state_slug, state_name, canonical_url, meta_title, meta_description, h1, content_html, faq_json,
            is_active, is_excluded
     FROM seo_states ORDER BY id ASC"
);
while ($res && ($r = mysqli_fetch_assoc($res))) {
    $states[] = $r;
}

$res = mysqli_query(
    $conn,
    "SELECT csp.id, csp.course_id, csp.state_id, csp.title, csp.meta_description, csp.h1, csp.content_html, csp.faq_json,
            csp.canonical_url, csp.is_active, csp.is_published, csp.is_indexable,
            sc.course_slug, sc.course_name, ss.state_slug, ss.state_name
     FROM course_state_pages csp
     LEFT JOIN seo_courses sc ON sc.id = csp.course_id
     LEFT JOIN seo_states ss ON ss.id = csp.state_id
     ORDER BY csp.id ASC"
);
while ($res && ($r = mysqli_fetch_assoc($res))) {
    $courseStates[] = $r;
}

if ($hasCities) {
    $select = "SELECT c.id, c.state_id, c.city_name, c.city_slug, c.is_active, c.is_preferred";
    if (!empty($cityCols['is_excluded'])) {
        $select .= ", c.is_excluded";
    } else {
        $select .= ", 0 AS is_excluded";
    }
    if (!empty($cityCols['canonical_url'])) {
        $select .= ", c.canonical_url";
    } else {
        $select .= ", '' AS canonical_url";
    }
    foreach (['meta_title', 'title', 'seo_title'] as $k) {
        if (!empty($cityCols[$k])) {
            $select .= ", c.{$k} AS city_title_col";
            break;
        }
    }
    if (strpos($select, 'city_title_col') === false) {
        $select .= ", '' AS city_title_col";
    }
    foreach (['meta_description', 'seo_description', 'description'] as $k) {
        if (!empty($cityCols[$k])) {
            $select .= ", c.{$k} AS city_meta_col";
            break;
        }
    }
    if (strpos($select, 'city_meta_col') === false) {
        $select .= ", '' AS city_meta_col";
    }
    foreach (['h1', 'h1_title'] as $k) {
        if (!empty($cityCols[$k])) {
            $select .= ", c.{$k} AS city_h1_col";
            break;
        }
    }
    if (strpos($select, 'city_h1_col') === false) {
        $select .= ", '' AS city_h1_col";
    }
    if (!empty($cityCols['content_html'])) {
        $select .= ", c.content_html";
    } else {
        $select .= ", '' AS content_html";
    }
    if (!empty($cityCols['faq_json'])) {
        $select .= ", c.faq_json";
    } else {
        $select .= ", '' AS faq_json";
    }
    if (!empty($cityCols['is_published'])) {
        $select .= ", c.is_published";
    } else {
        $select .= ", 1 AS is_published";
    }
    if (!empty($cityCols['is_indexable'])) {
        $select .= ", c.is_indexable";
    } else {
        $select .= ", 1 AS is_indexable";
    }

    $select .= ", s.state_slug, s.state_name
                FROM seo_cities c
                LEFT JOIN seo_states s ON s.id = c.state_id
                ORDER BY c.id ASC";
    $res = mysqli_query($conn, $select);
    while ($res && ($r = mysqli_fetch_assoc($res))) {
        $cities[] = $r;
    }
}

$rows = [];

foreach ($courses as $r) {
    $title = trim((string) ($r['default_title_tpl'] ?? ''));
    $meta = trim((string) ($r['default_meta_description_tpl'] ?? ''));
    $h1 = trim((string) ($r['default_h1_tpl'] ?? ''));
    $slug = trim((string) ($r['course_slug'] ?? ''));
    $canonical = trim((string) ($r['canonical_url'] ?? ''));
    $publicUrl = audit_build_url('course', $slug, '');
    $issues = [];

    if ($title === '') {
        $issues[] = 'missing title';
    }
    $tLen = audit_len($title);
    if ($title !== '' && $tLen < 30) {
        $issues[] = 'title too short';
    }
    if ($tLen > 70) {
        $issues[] = 'title too long';
    }

    if ($meta === '') {
        $issues[] = 'missing meta description';
    }
    $mLen = audit_len($meta);
    if ($meta !== '' && $mLen < 110) {
        $issues[] = 'meta too short';
    }
    if ($mLen > 170) {
        $issues[] = 'meta too long';
    }

    if ($h1 === '') {
        $issues[] = 'missing h1';
    }
    if ($canonical === '') {
        $issues[] = 'missing canonical';
    }
    if (preg_match('/localhost|127\.0\.0\.1/i', $canonical)) {
        $issues[] = 'localhost canonical in DB';
    }
    if ($canonical !== '') {
        $canonNorm = seo_normalize_public_canonical_url($canonical, '/courses/' . $slug);
        if ($publicUrl !== '' && $canonNorm !== $publicUrl) {
            $issues[] = 'canonical path mismatch risk';
        }
    }
    if ($slug === '' || !audit_slug_ok($slug)) {
        $issues[] = 'slug/path risk';
    }

    $score = 0;
    $score += ($title !== '' ? (($tLen >= 30 && $tLen <= 70) ? 15 : 8) : 0);
    $score += ($meta !== '' ? (($mLen >= 120 && $mLen <= 160) ? 15 : 8) : 0);
    $score += ($h1 !== '' ? 10 : 0);
    $score += 6; // no long content in source table
    $score += 4; // no FAQ in source table
    $score += ($canonical !== '' ? 5 : 0);
    $score += (((string) ($r['is_active'] ?? '0') === '1' && (string) ($r['is_published'] ?? '0') === '1' && (string) ($r['is_indexable'] ?? '0') === '1') ? 5 : 0);

    $rows[] = [
        'page_type' => 'course',
        'source_table' => 'seo_courses',
        'source_id' => (int) $r['id'],
        'slug_path' => '/courses/' . $slug,
        'public_url' => $publicUrl,
        'canonical_url' => $canonical,
        'title' => $title,
        'title_length' => $tLen,
        'meta_description' => $meta,
        'meta_length' => $mLen,
        'h1' => $h1,
        'h1_present' => ($h1 !== '' ? 'yes' : 'no'),
        'content_present' => 'no',
        'word_count' => 0,
        'faq_json_present' => 'no',
        'faq_json_valid' => 'n/a',
        'faq_count' => 0,
        'is_active' => (string) ($r['is_active'] ?? '0'),
        'is_published' => (string) ($r['is_published'] ?? '0'),
        'is_indexable' => (string) ($r['is_indexable'] ?? '0'),
        'is_excluded' => '',
        'canonical_localhost' => (preg_match('/localhost|127\.0\.0\.1/i', $canonical) ? 'yes' : 'no'),
        'canonical_mismatch_risk' => (in_array('canonical path mismatch risk', $issues, true) ? 'yes' : 'no'),
        'content_hash' => '',
        'near_content_hash' => '',
        'city_fallback_risk' => 'n/a',
        'issues' => $issues,
        'score' => min(100, $score),
    ];
}

foreach ($states as $r) {
    $slug = trim((string) ($r['state_slug'] ?? ''));
    $title = trim((string) ($r['meta_title'] ?? ''));
    if ($title === '') {
        $title = trim((string) ($r['state_name'] ?? ''));
    }
    $meta = trim((string) ($r['meta_description'] ?? ''));
    $h1 = trim((string) ($r['h1'] ?? ''));
    $content = trim((string) ($r['content_html'] ?? ''));
    $faqJson = trim((string) ($r['faq_json'] ?? ''));
    $canonical = trim((string) ($r['canonical_url'] ?? ''));
    $publicUrl = audit_build_url('state', '', $slug);
    $issues = [];

    $tLen = audit_len($title);
    $mLen = audit_len($meta);
    $words = audit_words($content);
    $faqCount = audit_faq_count($faqJson);

    if ($title === '') {
        $issues[] = 'missing title';
    } elseif ($tLen < 30) {
        $issues[] = 'title too short';
    } elseif ($tLen > 70) {
        $issues[] = 'title too long';
    }
    if ($meta === '') {
        $issues[] = 'missing meta description';
    } elseif ($mLen < 110) {
        $issues[] = 'meta too short';
    } elseif ($mLen > 170) {
        $issues[] = 'meta too long';
    }
    if ($h1 === '') {
        $issues[] = 'missing h1';
    }
    if ($content === '') {
        $issues[] = 'missing content';
    } elseif ($words < 250) {
        $issues[] = 'thin content';
    }
    if ($faqJson === '') {
        $issues[] = 'missing FAQ';
    } elseif ($faqCount < 0) {
        $issues[] = 'invalid faq_json';
    }

    if ($canonical === '') {
        $issues[] = 'missing canonical';
    }
    if (preg_match('/localhost|127\.0\.0\.1/i', $canonical)) {
        $issues[] = 'localhost canonical in DB';
    }
    if ($canonical !== '') {
        $canonNorm = seo_normalize_public_canonical_url($canonical, '/' . $slug);
        if ($publicUrl !== '' && $canonNorm !== $publicUrl) {
            $issues[] = 'canonical path mismatch risk';
        }
    }
    if ($slug === '' || !audit_slug_ok($slug)) {
        $issues[] = 'slug/path risk';
    }

    $score = 0;
    $score += ($title !== '' ? (($tLen >= 30 && $tLen <= 70) ? 15 : 8) : 0);
    $score += ($meta !== '' ? (($mLen >= 120 && $mLen <= 160) ? 15 : 8) : 0);
    $score += ($h1 !== '' ? 10 : 0);
    if ($content !== '') {
        $score += ($words >= 450 ? 30 : ($words >= 250 ? 18 : 8));
    }
    if ($faqCount > 0) {
        $score += ($faqCount >= 4 ? 15 : 8);
    }
    $score += ($canonical !== '' ? 5 : 0);
    $score += (((string) ($r['is_active'] ?? '0') === '1' && (string) ($r['is_excluded'] ?? '0') !== '1') ? 5 : 0);

    $rows[] = [
        'page_type' => 'state',
        'source_table' => 'seo_states',
        'source_id' => (int) $r['id'],
        'slug_path' => '/' . $slug,
        'public_url' => $publicUrl,
        'canonical_url' => $canonical,
        'title' => $title,
        'title_length' => $tLen,
        'meta_description' => $meta,
        'meta_length' => $mLen,
        'h1' => $h1,
        'h1_present' => ($h1 !== '' ? 'yes' : 'no'),
        'content_present' => ($content !== '' ? 'yes' : 'no'),
        'word_count' => $words,
        'faq_json_present' => ($faqJson !== '' ? 'yes' : 'no'),
        'faq_json_valid' => ($faqJson === '' ? 'n/a' : ($faqCount < 0 ? 'no' : 'yes')),
        'faq_count' => max(0, $faqCount),
        'is_active' => (string) ($r['is_active'] ?? '0'),
        'is_published' => '1',
        'is_indexable' => '1',
        'is_excluded' => (string) ($r['is_excluded'] ?? '0'),
        'canonical_localhost' => (preg_match('/localhost|127\.0\.0\.1/i', $canonical) ? 'yes' : 'no'),
        'canonical_mismatch_risk' => (in_array('canonical path mismatch risk', $issues, true) ? 'yes' : 'no'),
        'content_hash' => ($content !== '' ? sha1(audit_norm($content)) : ''),
        'near_content_hash' => ($content !== '' ? sha1(audit_near_duplicate_key(audit_norm($content))) : ''),
        'city_fallback_risk' => 'n/a',
        'issues' => $issues,
        'score' => min(100, $score),
    ];
}

foreach ($courseStates as $r) {
    $courseSlug = trim((string) ($r['course_slug'] ?? ''));
    $stateSlug = trim((string) ($r['state_slug'] ?? ''));
    $title = trim((string) ($r['title'] ?? ''));
    $meta = trim((string) ($r['meta_description'] ?? ''));
    $h1 = trim((string) ($r['h1'] ?? ''));
    $content = trim((string) ($r['content_html'] ?? ''));
    $faqJson = trim((string) ($r['faq_json'] ?? ''));
    $canonical = trim((string) ($r['canonical_url'] ?? ''));
    $publicUrl = audit_build_url('course_state', $courseSlug, $stateSlug);
    $issues = [];

    $tLen = audit_len($title);
    $mLen = audit_len($meta);
    $words = audit_words($content);
    $faqCount = audit_faq_count($faqJson);

    if ($title === '') {
        $issues[] = 'missing title';
    } elseif ($tLen < 30) {
        $issues[] = 'title too short';
    } elseif ($tLen > 70) {
        $issues[] = 'title too long';
    }
    if ($meta === '') {
        $issues[] = 'missing meta description';
    } elseif ($mLen < 110) {
        $issues[] = 'meta too short';
    } elseif ($mLen > 170) {
        $issues[] = 'meta too long';
    }
    if ($h1 === '') {
        $issues[] = 'missing h1';
    }
    if ($content === '') {
        $issues[] = 'missing content';
    } elseif ($words < 300) {
        $issues[] = 'thin content';
    }
    if ($faqJson === '') {
        $issues[] = 'missing FAQ';
    } elseif ($faqCount < 0) {
        $issues[] = 'invalid faq_json';
    }
    if ($canonical === '') {
        $issues[] = 'missing canonical';
    }
    if (preg_match('/localhost|127\.0\.0\.1/i', $canonical)) {
        $issues[] = 'localhost canonical in DB';
    }
    if ($canonical !== '') {
        $canonNorm = seo_normalize_public_canonical_url($canonical, '/' . $stateSlug . '/' . $courseSlug . '-admission');
        if ($publicUrl !== '' && $canonNorm !== $publicUrl) {
            $issues[] = 'canonical path mismatch risk';
        }
    }
    if ($courseSlug === '' || $stateSlug === '' || !audit_slug_ok($courseSlug) || !audit_slug_ok($stateSlug)) {
        $issues[] = 'slug/path risk';
    }

    $score = 0;
    $score += ($title !== '' ? (($tLen >= 30 && $tLen <= 70) ? 15 : 8) : 0);
    $score += ($meta !== '' ? (($mLen >= 120 && $mLen <= 160) ? 15 : 8) : 0);
    $score += ($h1 !== '' ? 10 : 0);
    if ($content !== '') {
        $score += ($words >= 500 ? 30 : ($words >= 300 ? 18 : 8));
    }
    if ($faqCount > 0) {
        $score += ($faqCount >= 4 ? 15 : 8);
    }
    $score += ($canonical !== '' ? 5 : 0);
    $score += (((string) ($r['is_active'] ?? '0') === '1' && (string) ($r['is_published'] ?? '0') === '1' && (string) ($r['is_indexable'] ?? '0') === '1') ? 5 : 0);

    $rows[] = [
        'page_type' => 'course_state',
        'source_table' => 'course_state_pages',
        'source_id' => (int) $r['id'],
        'slug_path' => '/' . $stateSlug . '/' . $courseSlug . '-admission',
        'public_url' => $publicUrl,
        'canonical_url' => $canonical,
        'title' => $title,
        'title_length' => $tLen,
        'meta_description' => $meta,
        'meta_length' => $mLen,
        'h1' => $h1,
        'h1_present' => ($h1 !== '' ? 'yes' : 'no'),
        'content_present' => ($content !== '' ? 'yes' : 'no'),
        'word_count' => $words,
        'faq_json_present' => ($faqJson !== '' ? 'yes' : 'no'),
        'faq_json_valid' => ($faqJson === '' ? 'n/a' : ($faqCount < 0 ? 'no' : 'yes')),
        'faq_count' => max(0, $faqCount),
        'is_active' => (string) ($r['is_active'] ?? '0'),
        'is_published' => (string) ($r['is_published'] ?? '0'),
        'is_indexable' => (string) ($r['is_indexable'] ?? '0'),
        'is_excluded' => '',
        'canonical_localhost' => (preg_match('/localhost|127\.0\.0\.1/i', $canonical) ? 'yes' : 'no'),
        'canonical_mismatch_risk' => (in_array('canonical path mismatch risk', $issues, true) ? 'yes' : 'no'),
        'content_hash' => ($content !== '' ? sha1(audit_norm($content)) : ''),
        'near_content_hash' => ($content !== '' ? sha1(audit_near_duplicate_key(audit_norm($content))) : ''),
        'city_fallback_risk' => 'n/a',
        'issues' => $issues,
        'score' => min(100, $score),
    ];
}

foreach ($cities as $r) {
    $stateSlug = trim((string) ($r['state_slug'] ?? ''));
    $citySlug = trim((string) ($r['city_slug'] ?? ''));
    $title = trim((string) ($r['city_title_col'] ?? ''));
    $meta = trim((string) ($r['city_meta_col'] ?? ''));
    $h1 = trim((string) ($r['city_h1_col'] ?? ''));
    $content = trim((string) ($r['content_html'] ?? ''));
    $faqJson = trim((string) ($r['faq_json'] ?? ''));
    $canonical = trim((string) ($r['canonical_url'] ?? ''));
    $publicUrl = audit_build_url('city', '', $stateSlug, $citySlug);
    $issues = [];

    $tLen = audit_len($title);
    $mLen = audit_len($meta);
    $words = audit_words($content);
    $faqCount = audit_faq_count($faqJson);
    $cityFallbackRisk = ($title === '' || $meta === '' || $h1 === '');

    if ($title === '') {
        $issues[] = 'missing title';
    } elseif ($tLen < 30) {
        $issues[] = 'title too short';
    } elseif ($tLen > 70) {
        $issues[] = 'title too long';
    }
    if ($meta === '') {
        $issues[] = 'missing meta description';
    } elseif ($mLen < 110) {
        $issues[] = 'meta too short';
    } elseif ($mLen > 170) {
        $issues[] = 'meta too long';
    }
    if ($h1 === '') {
        $issues[] = 'missing h1';
    }
    if ($content === '') {
        $issues[] = 'missing content';
    } elseif ($words < 220) {
        $issues[] = 'thin content';
    }
    if ($faqJson === '') {
        $issues[] = 'missing FAQ';
    } elseif ($faqCount < 0) {
        $issues[] = 'invalid faq_json';
    }
    if ($canonical === '') {
        $issues[] = 'missing canonical';
    }
    if (preg_match('/localhost|127\.0\.0\.1/i', $canonical)) {
        $issues[] = 'localhost canonical in DB';
    }
    if ($canonical !== '') {
        $canonNorm = seo_normalize_public_canonical_url($canonical, '/' . $stateSlug . '?city=' . rawurlencode($citySlug));
        if ($publicUrl !== '' && $canonNorm !== $publicUrl) {
            $issues[] = 'canonical path mismatch risk';
        }
    }
    if ($citySlug === '' || !audit_slug_ok($citySlug)) {
        $issues[] = 'slug/path risk';
    }
    if ($cityFallbackRisk) {
        $issues[] = 'city_fallback_risk = yes';
    }

    $score = 0;
    $score += ($title !== '' ? (($tLen >= 30 && $tLen <= 70) ? 15 : 8) : 0);
    $score += ($meta !== '' ? (($mLen >= 120 && $mLen <= 160) ? 15 : 8) : 0);
    $score += ($h1 !== '' ? 10 : 0);
    if ($content !== '') {
        $score += ($words >= 400 ? 30 : ($words >= 220 ? 16 : 8));
    }
    if ($faqCount > 0) {
        $score += ($faqCount >= 3 ? 15 : 8);
    }
    $score += ($canonical !== '' ? 5 : 0);
    $score += (((string) ($r['is_active'] ?? '0') === '1' && (string) ($r['is_published'] ?? '1') === '1' && (string) ($r['is_indexable'] ?? '1') === '1' && (string) ($r['is_excluded'] ?? '0') !== '1') ? 5 : 0);

    $rows[] = [
        'page_type' => 'city',
        'source_table' => 'seo_cities',
        'source_id' => (int) $r['id'],
        'slug_path' => '/' . $stateSlug . '?city=' . rawurlencode($citySlug),
        'public_url' => $publicUrl,
        'canonical_url' => $canonical,
        'title' => $title,
        'title_length' => $tLen,
        'meta_description' => $meta,
        'meta_length' => $mLen,
        'h1' => $h1,
        'h1_present' => ($h1 !== '' ? 'yes' : 'no'),
        'content_present' => ($content !== '' ? 'yes' : 'no'),
        'word_count' => $words,
        'faq_json_present' => ($faqJson !== '' ? 'yes' : 'no'),
        'faq_json_valid' => ($faqJson === '' ? 'n/a' : ($faqCount < 0 ? 'no' : 'yes')),
        'faq_count' => max(0, $faqCount),
        'is_active' => (string) ($r['is_active'] ?? '0'),
        'is_published' => (string) ($r['is_published'] ?? '1'),
        'is_indexable' => (string) ($r['is_indexable'] ?? '1'),
        'is_excluded' => (string) ($r['is_excluded'] ?? '0'),
        'canonical_localhost' => (preg_match('/localhost|127\.0\.0\.1/i', $canonical) ? 'yes' : 'no'),
        'canonical_mismatch_risk' => (in_array('canonical path mismatch risk', $issues, true) ? 'yes' : 'no'),
        'content_hash' => ($content !== '' ? sha1(audit_norm($content)) : ''),
        'near_content_hash' => ($content !== '' ? sha1(audit_near_duplicate_key(audit_norm($content))) : ''),
        'city_fallback_risk' => ($cityFallbackRisk ? 'yes' : 'no'),
        'issues' => $issues,
        'score' => min(100, $score),
    ];
}

// Duplicate maps across all rows
$titleMap = [];
$metaMap = [];
$contentMap = [];
foreach ($rows as $row) {
    $idKey = $row['page_type'] . ':' . $row['source_id'];
    $t = audit_norm((string) $row['title']);
    $m = audit_norm((string) $row['meta_description']);
    $c = trim((string) $row['content_hash']);
    if ($t !== '') {
        $titleMap[$t][] = $idKey;
    }
    if ($m !== '') {
        $metaMap[$m][] = $idKey;
    }
    if ($c !== '') {
        $contentMap[$c][] = $idKey;
    }
}

$dupTitles = [];
$dupMetas = [];
$dupContents = [];
foreach ($titleMap as $k => $ids) {
    if (count($ids) > 1) {
        foreach ($ids as $id) {
            $dupTitles[$id] = true;
        }
    }
}
foreach ($metaMap as $k => $ids) {
    if (count($ids) > 1) {
        foreach ($ids as $id) {
            $dupMetas[$id] = true;
        }
    }
}
foreach ($contentMap as $k => $ids) {
    if (count($ids) > 1) {
        foreach ($ids as $id) {
            $dupContents[$id] = true;
        }
    }
}

foreach ($rows as &$row) {
    $idKey = $row['page_type'] . ':' . $row['source_id'];
    if (isset($dupTitles[$idKey])) {
        $row['issues'][] = 'duplicate title';
    }
    if (isset($dupMetas[$idKey])) {
        $row['issues'][] = 'duplicate meta description';
    }
    if (isset($dupContents[$idKey])) {
        $row['issues'][] = 'duplicate content hash';
    }
    $row['issues'] = array_values(array_unique($row['issues']));

    // uniqueness weight
    if (!isset($dupTitles[$idKey]) && !isset($dupMetas[$idKey]) && !isset($dupContents[$idKey])) {
        $row['score'] = min(100, (int) $row['score'] + 5);
    }

    $row['label'] = audit_score_label((int) $row['score']);
    $row['recommendation'] = audit_recommendation($row);
    $row['issues_text'] = implode(' | ', $row['issues']);
}
unset($row);

// Filters
$typeFilter = trim((string) ($_GET['type'] ?? ''));
$onlyFilter = trim((string) ($_GET['only'] ?? ''));
if ($typeFilter !== '') {
    $rows = array_values(array_filter($rows, static function (array $r) use ($typeFilter): bool {
        return $r['page_type'] === $typeFilter;
    }));
}
if ($onlyFilter === 'weak') {
    $rows = array_values(array_filter($rows, static function (array $r): bool {
        return $r['label'] === 'Weak' || $r['recommendation'] === 'NOINDEX';
    }));
} elseif ($onlyFilter === 'localhost') {
    $rows = array_values(array_filter($rows, static function (array $r): bool {
        return $r['canonical_localhost'] === 'yes';
    }));
} elseif ($onlyFilter === 'duplicates') {
    $rows = array_values(array_filter($rows, static function (array $r): bool {
        return strpos($r['issues_text'], 'duplicate ') !== false;
    }));
}

$summary = [
    'total' => count($rows),
    'strong' => 0,
    'medium' => 0,
    'weak' => 0,
    'index' => 0,
    'improve' => 0,
    'noindex' => 0,
    'localhost_canonical' => 0,
    'dup_title' => 0,
    'dup_meta' => 0,
    'dup_content' => 0,
];
foreach ($rows as $row) {
    if ($row['label'] === 'Strong') {
        $summary['strong']++;
    } elseif ($row['label'] === 'Medium') {
        $summary['medium']++;
    } else {
        $summary['weak']++;
    }
    if ($row['recommendation'] === 'INDEX') {
        $summary['index']++;
    } elseif ($row['recommendation'] === 'IMPROVE') {
        $summary['improve']++;
    } else {
        $summary['noindex']++;
    }
    if ($row['canonical_localhost'] === 'yes') {
        $summary['localhost_canonical']++;
    }
    if (strpos($row['issues_text'], 'duplicate title') !== false) {
        $summary['dup_title']++;
    }
    if (strpos($row['issues_text'], 'duplicate meta description') !== false) {
        $summary['dup_meta']++;
    }
    if (strpos($row['issues_text'], 'duplicate content hash') !== false) {
        $summary['dup_content']++;
    }
}

$format = strtolower(trim((string) ($_GET['format'] ?? 'html')));
if ($format === 'csv') {
    $reportDir = __DIR__ . '/reports';
    if (!is_dir($reportDir)) {
        @mkdir($reportDir, 0777, true);
    }
    $filename = 'seo_full_audit_' . date('Ymd_His') . '.csv';
    $path = $reportDir . '/' . $filename;
    $fp = fopen($path, 'wb');
    $headers = [
        'page_type', 'source_table', 'source_id', 'slug_path', 'public_url', 'canonical_url',
        'title_length', 'meta_length', 'h1_present', 'content_present', 'word_count',
        'faq_json_present', 'faq_json_valid', 'faq_count',
        'is_active', 'is_published', 'is_indexable', 'is_excluded',
        'canonical_localhost', 'canonical_mismatch_risk', 'city_fallback_risk',
        'score', 'label', 'recommendation', 'issues_text',
    ];
    fputcsv($fp, $headers);
    foreach ($rows as $r) {
        $line = [];
        foreach ($headers as $h) {
            $line[] = (string) ($r[$h] ?? '');
        }
        fputcsv($fp, $line);
    }
    fclose($fp);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    readfile($path);
    exit;
}

header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>IRME Full SEO Audit</title>
  <style>
    body{font-family:Arial,sans-serif;margin:16px}
    table{border-collapse:collapse;width:100%;font-size:12px}
    th,td{border:1px solid #d8d8d8;padding:6px;vertical-align:top}
    th{background:#f7f7f7}
    .badge{font-weight:700}
    .strong{color:#1b8a2f}.medium{color:#a56e00}.weak{color:#b00020}
    .index{color:#1b8a2f}.improve{color:#a56e00}.noindex{color:#b00020}
    .summary{background:#f5f7fa;border:1px solid #dfe6ef;padding:10px;border-radius:6px;margin-bottom:10px}
    .muted{color:#666}
  </style>
</head>
<body>
  <h1>IRME Full SEO Audit (Local)</h1>
  <div class="summary">
    <div>Total: <strong><?= (int) $summary['total'] ?></strong> | Strong: <?= (int) $summary['strong'] ?> | Medium: <?= (int) $summary['medium'] ?> | Weak: <?= (int) $summary['weak'] ?></div>
    <div>INDEX: <?= (int) $summary['index'] ?> | IMPROVE: <?= (int) $summary['improve'] ?> | NOINDEX: <?= (int) $summary['noindex'] ?></div>
    <div>Localhost canonical: <?= (int) $summary['localhost_canonical'] ?> | Dup title: <?= (int) $summary['dup_title'] ?> | Dup meta: <?= (int) $summary['dup_meta'] ?> | Dup content: <?= (int) $summary['dup_content'] ?></div>
    <div class="muted">
      Filters:
      <a href="?">all</a> |
      <a href="?type=course">course</a> |
      <a href="?type=state">state</a> |
      <a href="?type=course_state">course_state</a> |
      <a href="?type=city">city</a> |
      <a href="?only=weak">only weak</a> |
      <a href="?only=localhost">only localhost canonical</a> |
      <a href="?only=duplicates">only duplicates</a> |
      <a href="?format=csv">export csv</a>
    </div>
    <div class="muted">seo_cities exists: <strong><?= $hasCities ? 'yes' : 'no' ?></strong></div>
  </div>

  <table>
    <tr>
      <th>Identity</th>
      <th>URLs</th>
      <th>Core Fields</th>
      <th>Flags</th>
      <th>Quality</th>
      <th>Result</th>
      <th>Issues</th>
    </tr>
    <?php foreach ($rows as $r): ?>
      <?php
      $labelClass = strtolower((string) $r['label']);
      $recClass = strtolower((string) $r['recommendation']);
      ?>
      <tr>
        <td>
          type: <?= audit_h((string) $r['page_type']) ?><br>
          table: <?= audit_h((string) $r['source_table']) ?><br>
          id: <?= (int) $r['source_id'] ?><br>
          path: <?= audit_h((string) $r['slug_path']) ?>
        </td>
        <td>
          public: <?= audit_h((string) $r['public_url']) ?><br>
          canonical: <?= audit_h((string) $r['canonical_url']) ?>
        </td>
        <td>
          title len: <?= (int) $r['title_length'] ?><br>
          meta len: <?= (int) $r['meta_length'] ?><br>
          h1: <?= audit_h((string) $r['h1_present']) ?><br>
          content: <?= audit_h((string) $r['content_present']) ?> (<?= (int) $r['word_count'] ?> words)<br>
          faq: <?= audit_h((string) $r['faq_json_present']) ?> / <?= audit_h((string) $r['faq_json_valid']) ?> / count <?= (int) $r['faq_count'] ?>
        </td>
        <td>
          active: <?= audit_h((string) $r['is_active']) ?><br>
          published: <?= audit_h((string) $r['is_published']) ?><br>
          indexable: <?= audit_h((string) $r['is_indexable']) ?><br>
          excluded: <?= audit_h((string) $r['is_excluded']) ?>
        </td>
        <td>
          localhost canonical: <?= audit_h((string) $r['canonical_localhost']) ?><br>
          canonical mismatch: <?= audit_h((string) $r['canonical_mismatch_risk']) ?><br>
          city fallback risk: <?= audit_h((string) $r['city_fallback_risk']) ?>
        </td>
        <td>
          score: <strong><?= (int) $r['score'] ?></strong><br>
          label: <span class="badge <?= audit_h($labelClass) ?>"><?= audit_h((string) $r['label']) ?></span><br>
          rec: <span class="badge <?= audit_h($recClass) ?>"><?= audit_h((string) $r['recommendation']) ?></span>
        </td>
        <td><?= audit_h((string) $r['issues_text']) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
</body>
</html>
