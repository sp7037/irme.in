<?php
declare(strict_types=1);

/**
 * Phase 5.1 - Read-only sitemap QA validator.
 * Audits:
 * - seo_courses
 * - seo_states
 * - course_state_pages (with course/state joins)
 *
 * No write queries are executed.
 */

require_once __DIR__ . '/../include/config.php';
require_once __DIR__ . '/../include/seo_helpers.php';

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

function v_status_and_reasons(bool $included, array $reasons): array
{
    return [
        'status' => $included ? 'INCLUDED' : 'EXCLUDED',
        'reasons' => $reasons,
    ];
}

function v_validate_course(array $row): array
{
    $reasons = [];
    $slug = trim((string) ($row['course_slug'] ?? ''));
    if ($slug === '') {
        $reasons[] = 'missing slug';
    }
    if ((string) ($row['is_active'] ?? '0') !== '1') {
        $reasons[] = 'inactive';
    }
    if ((string) ($row['is_published'] ?? '0') !== '1') {
        $reasons[] = 'not published';
    }
    if ((string) ($row['is_indexable'] ?? '0') !== '1') {
        $reasons[] = 'noindex flag';
    }
    $included = empty($reasons);
    if ($included) {
        $reasons[] = 'valid for sitemap';
    }
    $row['final_url'] = $slug !== '' ? seo_course_url($slug) : '';
    return array_merge($row, v_status_and_reasons($included, $reasons));
}

function v_validate_state(array $row): array
{
    $reasons = [];
    $slug = trim((string) ($row['state_slug'] ?? ''));
    if ($slug === '') {
        $reasons[] = 'missing slug';
    }
    if ((string) ($row['is_active'] ?? '0') !== '1') {
        $reasons[] = 'inactive state';
    }
    if ((string) ($row['is_excluded'] ?? '0') === '1') {
        $reasons[] = 'state excluded';
    }
    if (array_key_exists('is_indexable', $row) && (string) $row['is_indexable'] === '0') {
        $reasons[] = 'noindex flag';
    }
    $included = empty($reasons);
    if ($included) {
        $reasons[] = 'valid for sitemap';
    }
    $row['final_url'] = $slug !== '' ? seo_state_url($slug) : '';
    return array_merge($row, v_status_and_reasons($included, $reasons));
}

function v_validate_course_state(array $row): array
{
    $reasons = [];

    // Page flags
    if ((string) ($row['csp_is_active'] ?? '0') !== '1') {
        $reasons[] = 'page inactive';
    }
    if ((string) ($row['csp_is_published'] ?? '0') !== '1') {
        $reasons[] = 'page not published';
    }
    if ((string) ($row['csp_is_indexable'] ?? '0') !== '1') {
        $reasons[] = 'page not indexable';
    }

    // Course checks
    if (empty($row['course_id'])) {
        $reasons[] = 'missing course relation';
    }
    $courseSlug = trim((string) ($row['course_slug'] ?? ''));
    if ($courseSlug === '') {
        $reasons[] = 'missing course slug';
    }
    if ((string) ($row['course_is_active'] ?? '0') !== '1') {
        $reasons[] = 'course inactive';
    }
    if ((string) ($row['course_is_published'] ?? '0') !== '1') {
        $reasons[] = 'course not published';
    }
    if ((string) ($row['course_is_indexable'] ?? '0') !== '1') {
        $reasons[] = 'course noindex';
    }

    // State checks
    if (empty($row['state_id'])) {
        $reasons[] = 'missing state relation';
    }
    $stateSlug = trim((string) ($row['state_slug'] ?? ''));
    if ($stateSlug === '') {
        $reasons[] = 'missing state slug';
    }
    if ((string) ($row['state_is_active'] ?? '0') !== '1') {
        $reasons[] = 'state inactive';
    }
    if ((string) ($row['state_is_excluded'] ?? '0') === '1') {
        $reasons[] = 'state excluded';
    }
    if (array_key_exists('state_is_indexable', $row) && (string) $row['state_is_indexable'] === '0') {
        $reasons[] = 'state noindex';
    }

    $included = empty($reasons);
    if ($included) {
        $reasons[] = 'valid for sitemap';
    }
    $row['final_url'] = ($stateSlug !== '' && $courseSlug !== '') ? seo_course_state_url($stateSlug, $courseSlug) : '';
    return array_merge($row, v_status_and_reasons($included, $reasons));
}

function v_fetch_all(mysqli $conn, string $sql): array
{
    $rows = [];
    $res = mysqli_query($conn, $sql);
    while ($res && ($r = mysqli_fetch_assoc($res))) {
        $rows[] = $r;
    }
    return $rows;
}

$courseRowsRaw = v_fetch_all($conn, "SELECT id AS course_id, course_slug, is_active, is_published, is_indexable FROM seo_courses ORDER BY id ASC");
$stateRowsRaw = v_fetch_all($conn, "SELECT id AS state_id, state_slug, is_active, is_excluded FROM seo_states ORDER BY id ASC");
$cspRowsRaw = v_fetch_all(
    $conn,
    "SELECT
        csp.id AS csp_id,
        csp.course_id,
        csp.state_id,
        csp.is_active AS csp_is_active,
        csp.is_published AS csp_is_published,
        csp.is_indexable AS csp_is_indexable,
        sc.course_slug,
        sc.is_active AS course_is_active,
        sc.is_published AS course_is_published,
        sc.is_indexable AS course_is_indexable,
        ss.state_slug,
        ss.is_active AS state_is_active,
        ss.is_excluded AS state_is_excluded
     FROM course_state_pages csp
     LEFT JOIN seo_courses sc ON sc.id = csp.course_id
     LEFT JOIN seo_states ss ON ss.id = csp.state_id
     ORDER BY csp.id ASC"
);

$courseRows = array_map('v_validate_course', $courseRowsRaw);
$stateRows = array_map('v_validate_state', $stateRowsRaw);
$cspRows = array_map('v_validate_course_state', $cspRowsRaw);

function v_count(array $rows, string $status): int
{
    $n = 0;
    foreach ($rows as $r) {
        if (($r['status'] ?? '') === $status) {
            $n++;
        }
    }
    return $n;
}

$summary = [
    'courses_total' => count($courseRows),
    'courses_included' => v_count($courseRows, 'INCLUDED'),
    'courses_excluded' => v_count($courseRows, 'EXCLUDED'),
    'states_total' => count($stateRows),
    'states_included' => v_count($stateRows, 'INCLUDED'),
    'states_excluded' => v_count($stateRows, 'EXCLUDED'),
    'csp_total' => count($cspRows),
    'csp_included' => v_count($cspRows, 'INCLUDED'),
    'csp_excluded' => v_count($cspRows, 'EXCLUDED'),
];

if ($isCli) {
    echo "Phase 5.1 SEO Validator (Read-only)\n";
    echo "Summary:\n";
    echo "- Courses: {$summary['courses_total']} total, {$summary['courses_included']} included, {$summary['courses_excluded']} excluded\n";
    echo "- States: {$summary['states_total']} total, {$summary['states_included']} included, {$summary['states_excluded']} excluded\n";
    echo "- Course-State Pages: {$summary['csp_total']} total, {$summary['csp_included']} included, {$summary['csp_excluded']} excluded\n\n";

    $printIssues = static function (string $label, array $rows): void {
        $issues = array_values(array_filter($rows, static function ($r) {
            return ($r['status'] ?? '') === 'EXCLUDED';
        }));
        echo $label . " excluded (top 20):\n";
        $slice = array_slice($issues, 0, 20);
        if (empty($slice)) {
            echo "  - none\n";
            return;
        }
        foreach ($slice as $r) {
            $id = $r['course_id'] ?? $r['state_id'] ?? $r['csp_id'] ?? '?';
            $slug = $r['course_slug'] ?? $r['state_slug'] ?? (($r['state_slug'] ?? '') . '/' . ($r['course_slug'] ?? ''));
            echo "  - id={$id}, key={$slug}, reasons=" . implode('; ', $r['reasons']) . "\n";
        }
        echo "\n";
    };

    $printIssues('Courses', $courseRows);
    $printIssues('States', $stateRows);
    $printIssues('Course-State', $cspRows);
    exit;
}

header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>SEO Phase 5.1 Validator</title>
  <style>
    body{font-family:Arial,sans-serif;margin:20px;line-height:1.4}
    h1,h2{margin:8px 0}
    .summary{background:#f5f5f5;padding:12px;border-radius:8px;margin-bottom:18px}
    table{border-collapse:collapse;width:100%;margin-bottom:24px;font-size:13px}
    th,td{border:1px solid #ddd;padding:8px;vertical-align:top}
    th{background:#fafafa}
    .ok{color:#0a7a0a;font-weight:bold}
    .bad{color:#b00020;font-weight:bold}
    .small{font-size:12px;color:#666}
    .wrap{word-break:break-word}
  </style>
</head>
<body>
  <h1>Phase 5.1 SEO Validator (Read-only)</h1>
  <div class="summary">
    <strong>Summary</strong><br>
    Courses: <?= (int) $summary['courses_total'] ?> total / <?= (int) $summary['courses_included'] ?> included / <?= (int) $summary['courses_excluded'] ?> excluded<br>
    States: <?= (int) $summary['states_total'] ?> total / <?= (int) $summary['states_included'] ?> included / <?= (int) $summary['states_excluded'] ?> excluded<br>
    Course-State Pages: <?= (int) $summary['csp_total'] ?> total / <?= (int) $summary['csp_included'] ?> included / <?= (int) $summary['csp_excluded'] ?> excluded
  </div>

  <h2>Courses (seo_courses)</h2>
  <table>
    <tr><th>ID</th><th>Slug</th><th>Status</th><th>Reasons</th><th>URL Preview</th></tr>
    <?php foreach ($courseRows as $r): ?>
      <tr>
        <td><?= (int) ($r['course_id'] ?? 0) ?></td>
        <td class="wrap"><?= seo_safe_output((string) ($r['course_slug'] ?? '')) ?></td>
        <td class="<?= ($r['status'] === 'INCLUDED') ? 'ok' : 'bad' ?>"><?= seo_safe_output($r['status']) ?></td>
        <td class="wrap"><?= seo_safe_output(implode(', ', $r['reasons'])) ?></td>
        <td class="wrap small"><?= seo_safe_output((string) ($r['final_url'] ?? '')) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>

  <h2>States (seo_states)</h2>
  <table>
    <tr><th>ID</th><th>Slug</th><th>Status</th><th>Reasons</th><th>URL Preview</th></tr>
    <?php foreach ($stateRows as $r): ?>
      <tr>
        <td><?= (int) ($r['state_id'] ?? 0) ?></td>
        <td class="wrap"><?= seo_safe_output((string) ($r['state_slug'] ?? '')) ?></td>
        <td class="<?= ($r['status'] === 'INCLUDED') ? 'ok' : 'bad' ?>"><?= seo_safe_output($r['status']) ?></td>
        <td class="wrap"><?= seo_safe_output(implode(', ', $r['reasons'])) ?></td>
        <td class="wrap small"><?= seo_safe_output((string) ($r['final_url'] ?? '')) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>

  <h2>Course-State Pages (course_state_pages)</h2>
  <table>
    <tr><th>ID</th><th>Course Slug</th><th>State Slug</th><th>Status</th><th>Reasons</th><th>Final URL</th></tr>
    <?php foreach ($cspRows as $r): ?>
      <tr>
        <td><?= (int) ($r['csp_id'] ?? 0) ?></td>
        <td class="wrap"><?= seo_safe_output((string) ($r['course_slug'] ?? '')) ?></td>
        <td class="wrap"><?= seo_safe_output((string) ($r['state_slug'] ?? '')) ?></td>
        <td class="<?= ($r['status'] === 'INCLUDED') ? 'ok' : 'bad' ?>"><?= seo_safe_output($r['status']) ?></td>
        <td class="wrap"><?= seo_safe_output(implode(', ', $r['reasons'])) ?></td>
        <td class="wrap small"><?= seo_safe_output((string) ($r['final_url'] ?? '')) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
</body>
</html>

