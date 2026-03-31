<?php
declare(strict_types=1);

/**
 * Phase 7: State Activation Engine + SEO Rollout Control
 *
 * Local-only tool.
 * Modes:
 * - Dry run (default): ?dry_run=1
 * - Execute state: ?state_slug=uttar-pradesh&run=1
 * - Execute all active states: ?run=1&all=1
 *
 * CLI:
 * - php tools/seo_phase7_activate.php --dry-run
 * - php tools/seo_phase7_activate.php --run --state=uttar-pradesh
 * - php tools/seo_phase7_activate.php --run --all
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

$args = $_SERVER['argv'] ?? [];
$argState = null;
foreach ($args as $a) {
    if (strpos($a, '--state=') === 0) {
        $argState = substr($a, 8);
    }
}

$run = (isset($_GET['run']) && $_GET['run'] === '1') || in_array('--run', $args, true);
$dryRun = (isset($_GET['dry_run']) && $_GET['dry_run'] === '1') || in_array('--dry-run', $args, true) || !$run;
$allStates = (isset($_GET['all']) && $_GET['all'] === '1') || in_array('--all', $args, true);
$stateSlug = $_GET['state_slug'] ?? $argState ?? '';

function p7_wc(string $html): int
{
    $t = trim(preg_replace('/\s+/', ' ', strip_tags($html)));
    return $t === '' ? 0 : count(preg_split('/\s+/', $t));
}

function p7_slug_ok(string $s): bool
{
    return (bool) preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $s);
}

function p7_faq_count(string $json): int
{
    if (trim($json) === '') {
        return 0;
    }
    $arr = json_decode($json, true);
    if (!is_array($arr)) {
        return 0;
    }
    $n = 0;
    foreach ($arr as $item) {
        if (!is_array($item)) {
            continue;
        }
        $q = trim((string) ($item['question'] ?? $item['q'] ?? ''));
        $a = trim((string) ($item['answer'] ?? $item['a'] ?? ''));
        if ($q !== '' && $a !== '') {
            $n++;
        }
    }
    return $n;
}

function p7_course_score(array $r): int
{
    $slug = trim((string) ($r['course_slug'] ?? ''));
    $title = trim((string) ($r['default_title_tpl'] ?? ''));
    $meta = trim((string) ($r['default_meta_description_tpl'] ?? ''));
    $h1 = trim((string) ($r['default_h1_tpl'] ?? ''));

    $score = 0;
    if ($slug !== '' && p7_slug_ok($slug)) {
        $score += 10;
    }
    if ($title !== '') {
        $len = mb_strlen($title);
        if ($len >= 25 && $len <= 90) {
            $score += 15;
        } elseif ($len >= 15) {
            $score += 12;
        } else {
            $score += 8;
        }
    }
    if ($meta !== '') {
        $len = mb_strlen($meta);
        if ($len >= 120 && $len <= 160) {
            $score += 15;
        } elseif ($len >= 80) {
            $score += 12;
        } else {
            $score += 8;
        }
    }
    if ($h1 !== '') {
        $score += 10;
    }
    // seo_courses has no body/FAQ columns — align gate with Phase 6 (template-only parent pages).
    $score += 30;
    return min(100, $score);
}

function p7_csp_audit(array $r): array
{
    $score = 0;
    $issues = [];
    $courseSlug = trim((string) ($r['course_slug'] ?? ''));
    $stateSlug = trim((string) ($r['state_slug'] ?? ''));
    $title = trim((string) ($r['title'] ?? ''));
    $meta = trim((string) ($r['meta_description'] ?? ''));
    $h1 = trim((string) ($r['h1'] ?? ''));
    $content = trim((string) ($r['content_html'] ?? ''));
    $faqJson = trim((string) ($r['faq_json'] ?? ''));

    // Slug 10
    if ($courseSlug !== '' && $stateSlug !== '' && p7_slug_ok($courseSlug) && p7_slug_ok($stateSlug)) {
        $score += 10;
    } else {
        $issues[] = 'slug issue';
    }

    // Title 15 (allow longer pipe-suffix titles)
    if ($title !== '') {
        $len = mb_strlen($title);
        if ($len >= 28 && $len <= 120) {
            $score += 15;
        } elseif ($len >= 15) {
            $score += 10;
        } else {
            $score += 6;
        }
    } else {
        $issues[] = 'missing title';
    }

    // Meta 15
    if ($meta !== '') {
        $len = mb_strlen($meta);
        if ($len >= 120 && $len <= 160) {
            $score += 15;
        } elseif ($len >= 80) {
            $score += 12;
        } else {
            $score += 8;
        }
    } else {
        $issues[] = 'missing meta';
    }

    // H1 10
    if ($h1 !== '') {
        $score += 10;
    } else {
        $issues[] = 'missing h1';
    }

    // Content 30 (match Phase 6 depth target)
    $words = p7_wc($content);
    if ($content === '') {
        $issues[] = 'missing content';
    } elseif ($words < 300) {
        $issues[] = 'thin content';
        $score += 10;
    } elseif ($words < 450) {
        $issues[] = 'content light (300-449 words)';
        $score += 18;
    } elseif ($words < 600) {
        $score += 26;
    } else {
        $score += 30;
    }

    // FAQ 20
    $faqCount = p7_faq_count($faqJson);
    if ($faqCount >= 4) {
        $score += 20;
    } elseif ($faqCount >= 3) {
        $score += 16;
    } elseif ($faqCount > 0) {
        $score += 8;
        $issues[] = 'few faqs';
    } else {
        $issues[] = 'missing faq';
    }

    $thin = ($content === '' || $words < 450);
    $hasCore = ($title !== '' && $meta !== '' && $content !== '');
    return [
        'score' => min(100, $score),
        'thin' => $thin,
        'has_core' => $hasCore,
        'issues' => $issues,
        'words' => $words,
    ];
}

function p7_fetch_all(mysqli $conn, string $sql): array
{
    $rows = [];
    $res = mysqli_query($conn, $sql);
    while ($res && ($r = mysqli_fetch_assoc($res))) {
        $rows[] = $r;
    }
    return $rows;
}

$courses = p7_fetch_all($conn, "SELECT id, course_slug, default_title_tpl, default_meta_description_tpl, default_h1_tpl, is_indexable FROM seo_courses");
$courseScoreById = [];
$courseShouldIndexById = [];
foreach ($courses as $c) {
    $sc = p7_course_score($c);
    $courseScoreById[(int) $c['id']] = $sc;
    $courseShouldIndexById[(int) $c['id']] = ($sc >= 60);
}

$states = p7_fetch_all($conn, "SELECT id, state_name, state_slug, is_active, is_excluded FROM seo_states ORDER BY priority_score DESC, state_name ASC");
$csp = p7_fetch_all(
    $conn,
    "SELECT
        csp.id, csp.course_id, csp.state_id, csp.title, csp.meta_description, csp.h1, csp.content_html, csp.faq_json,
        csp.is_indexable, csp.is_active, csp.is_published,
        sc.course_slug, ss.state_slug
     FROM course_state_pages csp
     LEFT JOIN seo_courses sc ON sc.id = csp.course_id
     LEFT JOIN seo_states ss ON ss.id = csp.state_id
     ORDER BY csp.id ASC"
);

$stateMetrics = [];
foreach ($states as $s) {
    $stateMetrics[(int) $s['id']] = [
        'state_id' => (int) $s['id'],
        'state_name' => (string) $s['state_name'],
        'state_slug' => (string) $s['state_slug'],
        'total' => 0,
        'strong' => 0,
        'medium' => 0,
        'weak' => 0,
        'thin' => 0,
        'current_indexable' => 0,
        'eligible_index' => 0,
        'eligible_noindex' => 0,
    ];
}

$plan = []; // csp id -> target is_indexable
$beforeIndexable = 0;
$afterIndexable = 0;

foreach ($csp as $row) {
    $stateId = (int) ($row['state_id'] ?? 0);
    if (!isset($stateMetrics[$stateId])) {
        continue;
    }
    $m = p7_csp_audit($row);
    $score = $m['score'];
    $thin = $m['thin'];
    $core = $m['has_core'];
    $current = (int) ($row['is_indexable'] ?? 0);

    $stateMetrics[$stateId]['total']++;
    if ($score >= 80) {
        $stateMetrics[$stateId]['strong']++;
    } elseif ($score >= 60) {
        $stateMetrics[$stateId]['medium']++;
    } else {
        $stateMetrics[$stateId]['weak']++;
    }
    if ($thin) {
        $stateMetrics[$stateId]['thin']++;
    }
    if ($current === 1) {
        $stateMetrics[$stateId]['current_indexable']++;
        $beforeIndexable++;
    }

    $courseId = (int) ($row['course_id'] ?? 0);
    $courseOk = !empty($courseShouldIndexById[$courseId]);

    // Phase 7 indexable rule for course-state pages
    $shouldIndex = ($score >= 65) && !$thin && $core && $courseOk;
    $target = $shouldIndex ? 1 : 0;
    if ($target === 1) {
        $stateMetrics[$stateId]['eligible_index']++;
    } else {
        $stateMetrics[$stateId]['eligible_noindex']++;
    }
    $plan[(int) $row['id']] = [
        'target' => $target,
        'current' => $current,
        'state_id' => $stateId,
    ];
    if ($target === 1) {
        $afterIndexable++;
    }
}

// State priority suggestion: readiness ratio * total pages
$priority = [];
foreach ($stateMetrics as $s) {
    $slug = $s['state_slug'];
    if ($slug === '') {
        continue;
    }
    $ratio = $s['total'] > 0 ? ($s['eligible_index'] / $s['total']) : 0.0;
    $score = ($s['eligible_index'] * 10) + ($ratio * 100);
    $priority[] = ['slug' => $slug, 'name' => $s['state_name'], 'score' => $score, 'eligible' => $s['eligible_index'], 'total' => $s['total']];
}
usort($priority, static function ($a, $b) {
    return $b['score'] <=> $a['score'];
});
$priorityTop = array_slice($priority, 0, 4);

// Apply updates if run
$updatedToIndex = 0;
$updatedToNoindex = 0;
$statesActivated = [];
if ($run && !$dryRun) {
    $targetStateIds = [];
    if ($allStates) {
        foreach ($stateMetrics as $s) {
            $targetStateIds[$s['state_id']] = true;
        }
    } elseif ($stateSlug !== '') {
        foreach ($stateMetrics as $s) {
            if ($s['state_slug'] === $stateSlug) {
                $targetStateIds[$s['state_id']] = true;
                break;
            }
        }
    }

    foreach ($plan as $pageId => $p) {
        if (empty($targetStateIds[$p['state_id']])) {
            continue;
        }
        if ($p['target'] === $p['current']) {
            continue;
        }
        $stmt = mysqli_prepare($conn, "UPDATE course_state_pages SET is_indexable = ? WHERE id = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ii', $p['target'], $pageId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            if ($p['target'] === 1) {
                $updatedToIndex++;
            } else {
                $updatedToNoindex++;
            }
        }
    }

    foreach ($stateMetrics as $s) {
        if (!empty($targetStateIds[$s['state_id']])) {
            $statesActivated[] = $s['state_slug'];
        }
    }
}

if ($isCli) {
    echo "Phase 7 Activation Engine\n";
    echo "- mode: " . ($dryRun ? 'dry_run' : 'run') . "\n";
    echo "- state_scope: " . ($allStates ? 'all' : ($stateSlug ?: 'none')) . "\n";
    echo "- before_indexable_csp: {$beforeIndexable}\n";
    echo "- recommended_indexable_csp: {$afterIndexable}\n";
    echo "- updated_to_index: {$updatedToIndex}\n";
    echo "- updated_to_noindex: {$updatedToNoindex}\n";
    echo "- states_activated: " . (empty($statesActivated) ? 'none' : implode(', ', $statesActivated)) . "\n\n";
    echo "Priority states suggestion:\n";
    foreach ($priorityTop as $p) {
        echo "- {$p['name']} ({$p['slug']}): eligible={$p['eligible']} / total={$p['total']}\n";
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
  <title>Phase 7 State Activation</title>
  <style>
    body{font-family:Arial,sans-serif;margin:18px}
    .summary{background:#f6f7f9;border:1px solid #ddd;padding:12px;border-radius:8px;margin-bottom:16px}
    table{border-collapse:collapse;width:100%;font-size:13px}
    th,td{border:1px solid #ddd;padding:8px}
    th{background:#fafafa}
    .ok{color:#188038;font-weight:bold}
    .warn{color:#b26a00;font-weight:bold}
    .small{font-size:12px;color:#666}
  </style>
</head>
<body>
  <h1>Phase 7: State Activation Engine</h1>
  <div class="summary">
    <strong>Run mode:</strong> <?= $dryRun ? 'dry run' : 'execute' ?><br>
    <strong>State scope:</strong> <?= $allStates ? 'all states' : ($stateSlug !== '' ? seo_safe_output($stateSlug) : 'none (preview only)') ?><br>
    <strong>Course-state indexable count (before):</strong> <?= (int) $beforeIndexable ?><br>
    <strong>Course-state indexable count (recommended):</strong> <?= (int) $afterIndexable ?><br>
    <strong>Updated to index:</strong> <?= (int) $updatedToIndex ?> |
    <strong>Updated to noindex:</strong> <?= (int) $updatedToNoindex ?><br>
    <span class="small">Use <code>?dry_run=1</code> to preview, and <code>?run=1&state_slug=uttar-pradesh</code> or <code>?run=1&all=1</code> to apply.</span>
  </div>

  <h2>Priority State Suggestions</h2>
  <ul>
    <?php foreach ($priorityTop as $p): ?>
      <li><strong><?= seo_safe_output($p['name']) ?></strong> (<?= seo_safe_output($p['slug']) ?>): eligible <?= (int) $p['eligible'] ?> / <?= (int) $p['total'] ?></li>
    <?php endforeach; ?>
  </ul>

  <h2>States Rollout Table</h2>
  <table>
    <tr>
      <th>State</th>
      <th>Total CSP</th>
      <th>Strong</th>
      <th>Medium</th>
      <th>Weak</th>
      <th>Thin</th>
      <th>Current Indexable</th>
      <th>Eligible Index</th>
      <th>Eligible Noindex</th>
      <th>Action</th>
    </tr>
    <?php foreach ($stateMetrics as $s): ?>
      <tr>
        <td><?= seo_safe_output($s['state_name']) ?> <span class="small">(<?= seo_safe_output($s['state_slug']) ?>)</span></td>
        <td><?= (int) $s['total'] ?></td>
        <td class="ok"><?= (int) $s['strong'] ?></td>
        <td class="warn"><?= (int) $s['medium'] ?></td>
        <td><?= (int) $s['weak'] ?></td>
        <td><?= (int) $s['thin'] ?></td>
        <td><?= (int) $s['current_indexable'] ?></td>
        <td class="ok"><?= (int) $s['eligible_index'] ?></td>
        <td><?= (int) $s['eligible_noindex'] ?></td>
        <td><a href="?run=1&state_slug=<?= urlencode((string) $s['state_slug']) ?>">Activate State</a></td>
      </tr>
    <?php endforeach; ?>
  </table>
</body>
</html>

