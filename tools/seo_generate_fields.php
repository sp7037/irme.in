<?php
declare(strict_types=1);

/**
 * IRME Automated SEO Title/Meta/H1 Generator
 *
 * Modes:
 * - dry-run (default)
 * - update + missing_only (safe default when update=1)
 * - update + force=1 (overwrite weak/strong values)
 *
 * Filters:
 * - type=course|state|course_state|city|all
 *
 * Optional:
 * - csv=1 (browser download or file write in CLI)
 *
 * Local-only tool. No frontend rendering changes.
 */

require_once __DIR__ . '/../include/config.php';
require_once __DIR__ . '/../include/seo_helpers.php';

$isCli = PHP_SAPI === 'cli';
seo_tools_require_access();
if (!isset($conn) || !$conn) {
    http_response_code(500);
    echo 'DB connection failed.';
    exit;
}

function g_has_phrase_dup(string $text): bool
{
    return (bool) preg_match('/\b([A-Za-z]+)\s+\1\b/i', $text);
}

function g_clean_text(string $text): string
{
    $text = trim($text);
    if ($text === '') {
        return '';
    }
    $text = preg_replace('/\b([A-Za-z]+)\s+\1\b/i', '$1', $text);
    $text = preg_replace('/\s+/', ' ', (string) $text);
    $text = preg_replace('/\s+\|\s+/', ' | ', (string) $text);
    return trim((string) $text);
}

function g_field_len(string $text): int
{
    return mb_strlen(trim($text));
}

function g_is_placeholder_like(string $text): bool
{
    $n = strtolower(trim($text));
    if ($n === '') {
        return true;
    }
    $placeholders = ['title', 'meta description', 'description', 'h1', 'test', 'sample', 'new page'];
    foreach ($placeholders as $p) {
        if ($n === $p) {
            return true;
        }
    }
    return false;
}

function g_is_weak_field(string $field, string $value): bool
{
    $v = trim($value);
    if ($v === '' || g_is_placeholder_like($v) || g_has_phrase_dup($v)) {
        return true;
    }
    $len = g_field_len($v);
    if ($field === 'title') {
        return $len < 30 || $len > 80;
    }
    if ($field === 'meta_description') {
        return $len < 110 || $len > 180;
    }
    // h1
    return $len < 8;
}

function g_can_overwrite(string $mode, string $field, string $current): bool
{
    if ($mode === 'force') {
        return true;
    }
    if ($mode === 'missing_only') {
        return trim($current) === '' || g_is_weak_field($field, $current);
    }
    return false;
}

function g_table_exists(mysqli $conn, string $table): bool
{
    $safe = mysqli_real_escape_string($conn, $table);
    $res = mysqli_query($conn, "SHOW TABLES LIKE '{$safe}'");
    return (bool) ($res && mysqli_num_rows($res) > 0);
}

function g_columns(mysqli $conn, string $table): array
{
    $out = [];
    $res = mysqli_query($conn, "SHOW COLUMNS FROM {$table}");
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $out[(string) $row['Field']] = true;
    }
    return $out;
}

function g_pick_first_available(array $cols, array $candidates): ?string
{
    foreach ($candidates as $c) {
        if (!empty($cols[$c])) {
            return $c;
        }
    }
    return null;
}

function g_course_templates(string $courseName): array
{
    $courseName = g_clean_text($courseName);
    return [
        'title' => g_clean_text($courseName . ' Course Admission 2026 | Eligibility, Fees, Career | IRME'),
        'meta_description' => g_clean_text('Apply for ' . $courseName . ' Course Admission 2026. Check eligibility, fees, duration, admission process, colleges and career scope with IRME.'),
        'h1' => g_clean_text($courseName . ' Course Admission 2026'),
    ];
}

function g_state_templates(string $stateName): array
{
    $stateName = g_clean_text($stateName);
    return [
        'title' => g_clean_text('Paramedical Courses Admission 2026 in ' . $stateName . ' | IRME'),
        'meta_description' => g_clean_text('Explore paramedical, nursing and allied health courses admission in ' . $stateName . '. Check eligibility, fees, top colleges and career opportunities with IRME.'),
        'h1' => g_clean_text('Paramedical Courses Admission in ' . $stateName),
    ];
}

function g_course_state_templates(string $courseName, string $stateName): array
{
    $courseName = g_clean_text($courseName);
    $stateName = g_clean_text($stateName);
    return [
        'title' => g_clean_text($courseName . ' Admission 2026 in ' . $stateName . ' | Eligibility, Fees, Colleges | IRME'),
        'meta_description' => g_clean_text('Apply for ' . $courseName . ' admission in ' . $stateName . ' for 2026. Check eligibility, fees, colleges, admission guidance and career scope with IRME.'),
        'h1' => g_clean_text($courseName . ' Admission in ' . $stateName),
    ];
}

function g_city_templates(string $cityName, string $stateName): array
{
    $cityName = g_clean_text($cityName);
    $stateName = g_clean_text($stateName);
    return [
        'title' => g_clean_text('Paramedical Courses in ' . $cityName . ', ' . $stateName . ' | Admission 2026 | IRME'),
        'meta_description' => g_clean_text('Explore paramedical, nursing and allied health course admission in ' . $cityName . ', ' . $stateName . '. Check eligibility, fees, colleges and career guidance with IRME.'),
        'h1' => g_clean_text('Paramedical Courses Admission in ' . $cityName . ', ' . $stateName),
    ];
}

function g_arg(array $opts, string $key, $default = null)
{
    return $opts[$key] ?? $default;
}

function g_cli_options(array $argv): array
{
    $opts = [];
    foreach ($argv as $arg) {
        if (strpos($arg, '--') !== 0) {
            continue;
        }
        $arg = substr($arg, 2);
        if (strpos($arg, '=') !== false) {
            [$k, $v] = explode('=', $arg, 2);
            $opts[$k] = $v;
        } else {
            $opts[$arg] = '1';
        }
    }
    return $opts;
}

$opts = $isCli ? g_cli_options($_SERVER['argv'] ?? []) : $_GET;
$type = strtolower(trim((string) g_arg($opts, 'type', 'all')));
$runUpdate = ((string) g_arg($opts, 'update', '0') === '1');
$force = ((string) g_arg($opts, 'force', '0') === '1');
$mode = $runUpdate ? ($force ? 'force' : 'missing_only') : 'dry_run';
$wantCsv = ((string) g_arg($opts, 'csv', '0') === '1');

$validTypes = ['all', 'course', 'state', 'course_state', 'city'];
if (!in_array($type, $validTypes, true)) {
    $type = 'all';
}

$changes = [];
$summary = [
    'mode' => $mode,
    'type' => $type,
    'proposed' => 0,
    'updated' => 0,
    'tables' => [
        'seo_courses' => 0,
        'seo_states' => 0,
        'course_state_pages' => 0,
        'seo_cities' => 0,
    ],
];

mysqli_begin_transaction($conn);
try {
    // Courses
    if ($type === 'all' || $type === 'course') {
        $res = mysqli_query($conn, "SELECT id, course_name, course_slug, default_title_tpl, default_meta_description_tpl, default_h1_tpl, canonical_url FROM seo_courses ORDER BY id ASC");
        while ($res && ($r = mysqli_fetch_assoc($res))) {
            $tpl = g_course_templates((string) ($r['course_name'] ?: ucwords(str_replace('-', ' ', (string) $r['course_slug']))));
            $current = [
                'title' => (string) ($r['default_title_tpl'] ?? ''),
                'meta_description' => (string) ($r['default_meta_description_tpl'] ?? ''),
                'h1' => (string) ($r['default_h1_tpl'] ?? ''),
            ];
            $set = [];
            foreach (['title', 'meta_description', 'h1'] as $f) {
                if (g_can_overwrite($mode === 'dry_run' ? 'missing_only' : $mode, $f, $current[$f]) && $tpl[$f] !== g_clean_text($current[$f])) {
                    $set[$f] = $tpl[$f];
                }
            }
            if (empty($set)) {
                continue;
            }
            $summary['proposed']++;
            $summary['tables']['seo_courses']++;
            $changes[] = [
                'page_type' => 'course',
                'table' => 'seo_courses',
                'id' => (int) $r['id'],
                'key' => (string) ($r['course_slug'] ?? ''),
                'before_title' => $current['title'],
                'after_title' => $set['title'] ?? $current['title'],
                'before_meta_description' => $current['meta_description'],
                'after_meta_description' => $set['meta_description'] ?? $current['meta_description'],
                'before_h1' => $current['h1'],
                'after_h1' => $set['h1'] ?? $current['h1'],
            ];

            if ($runUpdate) {
                $parts = [];
                $types = '';
                $vals = [];
                if (isset($set['title'])) {
                    $parts[] = 'default_title_tpl = ?';
                    $types .= 's';
                    $vals[] = $set['title'];
                }
                if (isset($set['meta_description'])) {
                    $parts[] = 'default_meta_description_tpl = ?';
                    $types .= 's';
                    $vals[] = $set['meta_description'];
                }
                if (isset($set['h1'])) {
                    $parts[] = 'default_h1_tpl = ?';
                    $types .= 's';
                    $vals[] = $set['h1'];
                }
                $types .= 'i';
                $vals[] = (int) $r['id'];
                $sql = "UPDATE seo_courses SET " . implode(', ', $parts) . " WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, $types, ...$vals);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    $summary['updated']++;
                }
            }
        }
    }

    // States
    if ($type === 'all' || $type === 'state') {
        $res = mysqli_query($conn, "SELECT id, state_name, state_slug, meta_title, meta_description, h1 FROM seo_states ORDER BY id ASC");
        while ($res && ($r = mysqli_fetch_assoc($res))) {
            $tpl = g_state_templates((string) ($r['state_name'] ?: ucwords(str_replace('-', ' ', (string) $r['state_slug']))));
            $current = [
                'title' => (string) ($r['meta_title'] ?? ''),
                'meta_description' => (string) ($r['meta_description'] ?? ''),
                'h1' => (string) ($r['h1'] ?? ''),
            ];
            $set = [];
            foreach (['title', 'meta_description', 'h1'] as $f) {
                if (g_can_overwrite($mode === 'dry_run' ? 'missing_only' : $mode, $f, $current[$f]) && $tpl[$f] !== g_clean_text($current[$f])) {
                    $set[$f] = $tpl[$f];
                }
            }
            if (empty($set)) {
                continue;
            }
            $summary['proposed']++;
            $summary['tables']['seo_states']++;
            $changes[] = [
                'page_type' => 'state',
                'table' => 'seo_states',
                'id' => (int) $r['id'],
                'key' => (string) ($r['state_slug'] ?? ''),
                'before_title' => $current['title'],
                'after_title' => $set['title'] ?? $current['title'],
                'before_meta_description' => $current['meta_description'],
                'after_meta_description' => $set['meta_description'] ?? $current['meta_description'],
                'before_h1' => $current['h1'],
                'after_h1' => $set['h1'] ?? $current['h1'],
            ];

            if ($runUpdate) {
                $parts = [];
                $types = '';
                $vals = [];
                if (isset($set['title'])) {
                    $parts[] = 'meta_title = ?';
                    $types .= 's';
                    $vals[] = $set['title'];
                }
                if (isset($set['meta_description'])) {
                    $parts[] = 'meta_description = ?';
                    $types .= 's';
                    $vals[] = $set['meta_description'];
                }
                if (isset($set['h1'])) {
                    $parts[] = 'h1 = ?';
                    $types .= 's';
                    $vals[] = $set['h1'];
                }
                $types .= 'i';
                $vals[] = (int) $r['id'];
                $sql = "UPDATE seo_states SET " . implode(', ', $parts) . " WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, $types, ...$vals);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    $summary['updated']++;
                }
            }
        }
    }

    // Course-State pages
    if ($type === 'all' || $type === 'course_state') {
        $res = mysqli_query(
            $conn,
            "SELECT csp.id, csp.title, csp.meta_description, csp.h1, sc.course_name, sc.course_slug, ss.state_name, ss.state_slug
             FROM course_state_pages csp
             LEFT JOIN seo_courses sc ON sc.id = csp.course_id
             LEFT JOIN seo_states ss ON ss.id = csp.state_id
             ORDER BY csp.id ASC"
        );
        while ($res && ($r = mysqli_fetch_assoc($res))) {
            $courseName = (string) ($r['course_name'] ?: ucwords(str_replace('-', ' ', (string) ($r['course_slug'] ?? ''))));
            $stateName = (string) ($r['state_name'] ?: ucwords(str_replace('-', ' ', (string) ($r['state_slug'] ?? ''))));
            $tpl = g_course_state_templates($courseName, $stateName);
            $current = [
                'title' => (string) ($r['title'] ?? ''),
                'meta_description' => (string) ($r['meta_description'] ?? ''),
                'h1' => (string) ($r['h1'] ?? ''),
            ];
            $set = [];
            foreach (['title', 'meta_description', 'h1'] as $f) {
                if (g_can_overwrite($mode === 'dry_run' ? 'missing_only' : $mode, $f, $current[$f]) && $tpl[$f] !== g_clean_text($current[$f])) {
                    $set[$f] = $tpl[$f];
                }
            }
            if (empty($set)) {
                continue;
            }
            $summary['proposed']++;
            $summary['tables']['course_state_pages']++;
            $changes[] = [
                'page_type' => 'course_state',
                'table' => 'course_state_pages',
                'id' => (int) $r['id'],
                'key' => (string) ($r['state_slug'] ?? '') . '/' . (string) ($r['course_slug'] ?? ''),
                'before_title' => $current['title'],
                'after_title' => $set['title'] ?? $current['title'],
                'before_meta_description' => $current['meta_description'],
                'after_meta_description' => $set['meta_description'] ?? $current['meta_description'],
                'before_h1' => $current['h1'],
                'after_h1' => $set['h1'] ?? $current['h1'],
            ];

            if ($runUpdate) {
                $parts = [];
                $types = '';
                $vals = [];
                if (isset($set['title'])) {
                    $parts[] = 'title = ?';
                    $types .= 's';
                    $vals[] = $set['title'];
                }
                if (isset($set['meta_description'])) {
                    $parts[] = 'meta_description = ?';
                    $types .= 's';
                    $vals[] = $set['meta_description'];
                }
                if (isset($set['h1'])) {
                    $parts[] = 'h1 = ?';
                    $types .= 's';
                    $vals[] = $set['h1'];
                }
                $types .= 'i';
                $vals[] = (int) $r['id'];
                $sql = "UPDATE course_state_pages SET " . implode(', ', $parts) . " WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, $types, ...$vals);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    $summary['updated']++;
                }
            }
        }
    }

    // Cities (optional + safe only if columns exist)
    if (($type === 'all' || $type === 'city') && g_table_exists($conn, 'seo_cities') && g_table_exists($conn, 'seo_states')) {
        $cols = g_columns($conn, 'seo_cities');
        $titleCol = g_pick_first_available($cols, ['meta_title', 'title', 'seo_title']);
        $metaCol = g_pick_first_available($cols, ['meta_description', 'seo_description', 'description']);
        $h1Col = g_pick_first_available($cols, ['h1', 'h1_title']);
        if ($titleCol !== null || $metaCol !== null || $h1Col !== null) {
            $sql = "SELECT c.id, c.city_name, c.city_slug, s.state_name, s.state_slug";
            $sql .= $titleCol ? ", c.{$titleCol} AS city_title" : ", '' AS city_title";
            $sql .= $metaCol ? ", c.{$metaCol} AS city_meta" : ", '' AS city_meta";
            $sql .= $h1Col ? ", c.{$h1Col} AS city_h1" : ", '' AS city_h1";
            $sql .= " FROM seo_cities c INNER JOIN seo_states s ON s.id = c.state_id ORDER BY c.id ASC";
            $res = mysqli_query($conn, $sql);
            while ($res && ($r = mysqli_fetch_assoc($res))) {
                $tpl = g_city_templates((string) ($r['city_name'] ?? ''), (string) ($r['state_name'] ?? ''));
                $current = [
                    'title' => (string) ($r['city_title'] ?? ''),
                    'meta_description' => (string) ($r['city_meta'] ?? ''),
                    'h1' => (string) ($r['city_h1'] ?? ''),
                ];
                $set = [];
                foreach (['title', 'meta_description', 'h1'] as $f) {
                    if (g_can_overwrite($mode === 'dry_run' ? 'missing_only' : $mode, $f, $current[$f]) && $tpl[$f] !== g_clean_text($current[$f])) {
                        $set[$f] = $tpl[$f];
                    }
                }
                if (empty($set)) {
                    continue;
                }
                $summary['proposed']++;
                $summary['tables']['seo_cities']++;
                $changes[] = [
                    'page_type' => 'city',
                    'table' => 'seo_cities',
                    'id' => (int) $r['id'],
                    'key' => (string) ($r['state_slug'] ?? '') . '?city=' . (string) ($r['city_slug'] ?? ''),
                    'before_title' => $current['title'],
                    'after_title' => $set['title'] ?? $current['title'],
                    'before_meta_description' => $current['meta_description'],
                    'after_meta_description' => $set['meta_description'] ?? $current['meta_description'],
                    'before_h1' => $current['h1'],
                    'after_h1' => $set['h1'] ?? $current['h1'],
                ];

                if ($runUpdate) {
                    $parts = [];
                    $types = '';
                    $vals = [];
                    if (isset($set['title']) && $titleCol) {
                        $parts[] = "{$titleCol} = ?";
                        $types .= 's';
                        $vals[] = $set['title'];
                    }
                    if (isset($set['meta_description']) && $metaCol) {
                        $parts[] = "{$metaCol} = ?";
                        $types .= 's';
                        $vals[] = $set['meta_description'];
                    }
                    if (isset($set['h1']) && $h1Col) {
                        $parts[] = "{$h1Col} = ?";
                        $types .= 's';
                        $vals[] = $set['h1'];
                    }
                    if (!empty($parts)) {
                        $types .= 'i';
                        $vals[] = (int) $r['id'];
                        $upd = "UPDATE seo_cities SET " . implode(', ', $parts) . " WHERE id = ?";
                        $stmt = mysqli_prepare($conn, $upd);
                        if ($stmt) {
                            mysqli_stmt_bind_param($stmt, $types, ...$vals);
                            mysqli_stmt_execute($stmt);
                            mysqli_stmt_close($stmt);
                            $summary['updated']++;
                        }
                    }
                }
            }
        }
    }

    if ($runUpdate) {
        mysqli_commit($conn);
    } else {
        mysqli_rollback($conn);
    }
} catch (Throwable $e) {
    mysqli_rollback($conn);
    http_response_code(500);
    echo 'Generation failed: ' . $e->getMessage();
    exit;
}

if ($wantCsv) {
    $filename = 'seo_generate_fields_' . date('Ymd_His') . '.csv';
    if ($isCli) {
        $reportDir = __DIR__ . '/reports';
        if (!is_dir($reportDir)) {
            @mkdir($reportDir, 0777, true);
        }
        $path = $reportDir . '/' . $filename;
        $fp = fopen($path, 'wb');
        fputcsv($fp, ['page_type', 'table', 'id', 'key', 'before_title', 'after_title', 'before_meta_description', 'after_meta_description', 'before_h1', 'after_h1']);
        foreach ($changes as $row) {
            fputcsv($fp, [
                $row['page_type'], $row['table'], $row['id'], $row['key'],
                $row['before_title'], $row['after_title'],
                $row['before_meta_description'], $row['after_meta_description'],
                $row['before_h1'], $row['after_h1'],
            ]);
        }
        fclose($fp);
        echo "CSV saved: {$path}\n";
    } else {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'wb');
        fputcsv($out, ['page_type', 'table', 'id', 'key', 'before_title', 'after_title', 'before_meta_description', 'after_meta_description', 'before_h1', 'after_h1']);
        foreach ($changes as $row) {
            fputcsv($out, [
                $row['page_type'], $row['table'], $row['id'], $row['key'],
                $row['before_title'], $row['after_title'],
                $row['before_meta_description'], $row['after_meta_description'],
                $row['before_h1'], $row['after_h1'],
            ]);
        }
        fclose($out);
        exit;
    }
}

if ($isCli) {
    echo "IRME SEO Generator\n";
    echo "mode={$summary['mode']} type={$summary['type']}\n";
    echo "proposed={$summary['proposed']} updated={$summary['updated']}\n";
    echo "tables: courses={$summary['tables']['seo_courses']} states={$summary['tables']['seo_states']} csp={$summary['tables']['course_state_pages']} cities={$summary['tables']['seo_cities']}\n\n";
    $sample = array_slice($changes, 0, 10);
    foreach ($sample as $row) {
        echo "- {$row['page_type']} #{$row['id']} {$row['key']}\n";
        echo "  title: {$row['before_title']} => {$row['after_title']}\n";
        echo "  meta: {$row['before_meta_description']} => {$row['after_meta_description']}\n";
        echo "  h1: {$row['before_h1']} => {$row['after_h1']}\n";
    }
    exit;
}

header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>IRME SEO Field Generator</title>
  <style>
    body{font-family:Arial,sans-serif;margin:16px}
    table{border-collapse:collapse;width:100%;font-size:12px}
    th,td{border:1px solid #ddd;padding:6px;vertical-align:top}
    th{background:#f5f5f5}
    .box{background:#f8f9fb;border:1px solid #e3e7ee;padding:10px;margin-bottom:12px}
    .muted{color:#666}
  </style>
</head>
<body>
  <h1>IRME SEO Field Generator</h1>
  <div class="box">
    <div><strong>Mode:</strong> <?= htmlspecialchars($summary['mode'], ENT_QUOTES, 'UTF-8') ?> | <strong>Type:</strong> <?= htmlspecialchars($summary['type'], ENT_QUOTES, 'UTF-8') ?></div>
    <div><strong>Proposed:</strong> <?= (int) $summary['proposed'] ?> | <strong>Updated:</strong> <?= (int) $summary['updated'] ?></div>
    <div class="muted">courses=<?= (int) $summary['tables']['seo_courses'] ?>, states=<?= (int) $summary['tables']['seo_states'] ?>, course_state_pages=<?= (int) $summary['tables']['course_state_pages'] ?>, cities=<?= (int) $summary['tables']['seo_cities'] ?></div>
    <div class="muted">Run update with <code>?update=1</code>. Force overwrite with <code>?update=1&amp;force=1</code>. CSV: <code>?csv=1</code>.</div>
  </div>
  <table>
    <tr>
      <th>Type</th><th>Table</th><th>ID</th><th>Key</th>
      <th>Title (before -> after)</th>
      <th>Meta (before -> after)</th>
      <th>H1 (before -> after)</th>
    </tr>
    <?php foreach ($changes as $row): ?>
      <tr>
        <td><?= htmlspecialchars((string) $row['page_type'], ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= htmlspecialchars((string) $row['table'], ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= (int) $row['id'] ?></td>
        <td><?= htmlspecialchars((string) $row['key'], ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= htmlspecialchars((string) $row['before_title'], ENT_QUOTES, 'UTF-8') ?> => <?= htmlspecialchars((string) $row['after_title'], ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= htmlspecialchars((string) $row['before_meta_description'], ENT_QUOTES, 'UTF-8') ?> => <?= htmlspecialchars((string) $row['after_meta_description'], ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= htmlspecialchars((string) $row['before_h1'], ENT_QUOTES, 'UTF-8') ?> => <?= htmlspecialchars((string) $row['after_h1'], ENT_QUOTES, 'UTF-8') ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
</body>
</html>
