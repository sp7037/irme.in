<?php
require_once __DIR__ . '/includes/bootstrap.php';

$force = isset($_GET['refresh']) && $_GET['refresh'] === '1';
$auditDebug = isset($_GET['audit_debug']) && $_GET['audit_debug'] === '1';
$audit = seo_admin_load_audit($conn, $force, $auditDebug);
$flat = $audit['flat'] ?? [];
$summary = $audit['summary'] ?? [];

usort($flat, static fn($a, $b) => (int) ($b['score'] ?? 0) <=> (int) ($a['score'] ?? 0));
$best = array_slice($flat, 0, 10);
$weak = array_slice(array_reverse($flat), 0, 10);

$stateReadiness = [];
foreach (($audit['course_states'] ?? []) as $r) {
    $st = $r['state_name'] ?: $r['state_slug'];
    if ($st === '') {
        continue;
    }
    if (!isset($stateReadiness[$st])) {
        $stateReadiness[$st] = ['ready' => 0, 'total' => 0];
    }
    $stateReadiness[$st]['total']++;
    if (($r['recommendation'] ?? '') === 'INDEX') {
        $stateReadiness[$st]['ready']++;
    }
}
uasort($stateReadiness, static fn($a, $b) => $b['ready'] <=> $a['ready']);
$topStates = array_slice($stateReadiness, 0, 10, true);
$patterns = seo_audit_top_issue_patterns($flat, 10);

$pageTitle = 'SEO Management Dashboard';
include __DIR__ . '/includes/layout_top.php';
?>
<div class="d-flex justify-content-between mb-3 flex-wrap gap-2">
    <h4 class="mb-0">SEO Summary</h4>
    <div>
        <a class="btn btn-primary btn-sm" href="?refresh=1"><i class="fas fa-sync"></i> Refresh Audit Cache</a>
        <a class="btn btn-outline-secondary btn-sm" href="?audit_debug=1" title="Recomputes from DB and shows per-type missing/thin counts">Audit debug</a>
    </div>
</div>
<?php if ($auditDebug && !empty($summary['audit_debug'])): ?>
<div class="alert alert-secondary small mb-3"><strong>Temporary audit debug</strong> (not stored in cache)<pre class="mb-0 mt-2" style="max-height:320px;overflow:auto;"><?= seo_admin_h(json_encode($summary['audit_debug'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre></div>
<?php endif; ?>
<div class="row">
    <?php
    $cards = [
        'Total SEO Pages' => (int) ($summary['total_pages'] ?? 0),
        'Indexable Pages' => (int) ($summary['indexable_pages'] ?? 0),
        'Noindex Pages' => (int) ($summary['noindex_pages'] ?? 0),
        'Thin Pages' => (int) ($summary['thin_pages'] ?? 0),
        'Strong Pages' => (int) ($summary['strong_pages'] ?? 0),
        'Medium Pages' => (int) ($summary['medium_pages'] ?? 0),
        'Weak Pages' => (int) ($summary['weak_pages'] ?? 0),
        'Pages Missing Meta' => (int) ($summary['missing_meta'] ?? 0),
        'Pages Missing H1' => (int) ($summary['missing_h1'] ?? 0),
        'Pages Missing Content' => (int) ($summary['missing_content'] ?? 0),
        'Duplicate Title Risk' => (int) ($summary['dup_title_risk_pages'] ?? 0),
        'Duplicate Meta Risk' => (int) ($summary['dup_meta_risk_pages'] ?? 0),
    ];
    foreach ($cards as $label => $val): ?>
    <div class="col-lg-3 col-md-4 col-sm-6 mb-3">
        <div class="card"><div class="card-body py-3"><small class="text-muted"><?= seo_admin_h($label) ?></small><h4 class="mb-0"><?= (int) $val ?></h4></div></div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row">
    <div class="col-lg-6 mb-3">
        <div class="card"><div class="card-header">Top 10 Best Pages</div><div class="table-responsive"><table class="table table-sm mb-0"><tr><th>Type</th><th>Title</th><th>Score</th></tr>
            <?php foreach ($best as $r): ?><tr><td><?= seo_admin_h((string) $r['page_type']) ?></td><td><a href="detail.php?page_key=<?= urlencode((string) $r['page_key']) ?>"><?= seo_admin_h((string) ($r['page_title'] ?: $r['slug_display'])) ?></a></td><td><?= (int) $r['score'] ?></td></tr><?php endforeach; ?>
        </table></div></div>
    </div>
    <div class="col-lg-6 mb-3">
        <div class="card"><div class="card-header">Top 10 Weakest Pages</div><div class="table-responsive"><table class="table table-sm mb-0"><tr><th>Type</th><th>Title</th><th>Score</th></tr>
            <?php foreach ($weak as $r): ?><tr><td><?= seo_admin_h((string) $r['page_type']) ?></td><td><a href="detail.php?page_key=<?= urlencode((string) $r['page_key']) ?>"><?= seo_admin_h((string) ($r['page_title'] ?: $r['slug_display'])) ?></a></td><td><?= (int) $r['score'] ?></td></tr><?php endforeach; ?>
        </table></div></div>
    </div>
</div>

<div class="row">
    <div class="col-lg-6 mb-3">
        <div class="card"><div class="card-header">Top 10 States Ready For Activation</div><ul class="list-group list-group-flush">
            <?php foreach ($topStates as $state => $x): ?><li class="list-group-item d-flex justify-content-between"><span><?= seo_admin_h((string) $state) ?></span><span><?= (int) $x['ready'] ?>/<?= (int) $x['total'] ?></span></li><?php endforeach; ?>
        </ul></div>
    </div>
    <div class="col-lg-6 mb-3">
        <div class="card"><div class="card-header">Top 10 Problem Patterns</div><ul class="list-group list-group-flush">
            <?php foreach ($patterns as $p => $c): ?><li class="list-group-item d-flex justify-content-between"><span><?= seo_admin_h((string) $p) ?></span><span><?= (int) $c ?></span></li><?php endforeach; ?>
        </ul></div>
    </div>
</div>
<?php include __DIR__ . '/includes/layout_bottom.php'; ?>

