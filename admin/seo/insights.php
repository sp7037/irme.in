<?php
require_once __DIR__ . '/includes/bootstrap.php';
$audit = seo_admin_load_audit($conn, false);
$flat = $audit['flat'] ?? [];
function bucket(array $flat, callable $fn): int { $n = 0; foreach ($flat as $r) if ($fn($r)) $n++; return $n; }
$buckets = [
    'Pages missing meta' => 'missing_meta=1',
    'Pages missing H1' => 'missing_h1=1',
    'Pages with thin content' => 'thin=1',
    'Pages with duplicate titles' => 'duplicate=1&q=duplicate+title',
    'Pages with duplicate meta descriptions' => 'duplicate=1&q=duplicate+meta',
    'Pages blocked by parent course score' => 'q=parent+course+SEO+score+below+threshold',
    'Pages ready for indexing' => 'q=&indexable=1&grade=Strong',
    'Pages noindex but nearly ready' => 'indexable=0&grade=Medium',
    'Pages requiring content expansion first' => 'missing_content=1',
];
$pageTitle = 'Actionable SEO Insights';
include __DIR__ . '/includes/layout_top.php';
?>
<div class="row">
<?php foreach ($buckets as $name => $query): ?>
    <div class="col-md-4 mb-3"><div class="card"><div class="card-body"><h6><?= seo_admin_h($name) ?></h6><a href="pages.php?<?= seo_admin_h($query) ?>">Open filtered list</a></div></div></div>
<?php endforeach; ?>
</div>
<?php include __DIR__ . '/includes/layout_bottom.php'; ?>

