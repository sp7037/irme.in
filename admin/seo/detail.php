<?php
require_once __DIR__ . '/includes/bootstrap.php';
$audit = seo_admin_load_audit($conn, false);
$idx = seo_audit_flat_index($audit);
$key = (string) ($_GET['page_key'] ?? '');
if ($key === '' || !isset($idx[$key])) {
    http_response_code(404);
    exit('Page not found in audit cache.');
}
$r = $idx[$key];
$publicUrl = seo_admin_row_public_url($r);
$fallbackPath = '/';
if (($r['page_type'] ?? '') === 'course') {
    $fallbackPath = '/courses/' . trim((string) ($r['course_slug'] ?? ''), '/');
} elseif (($r['page_type'] ?? '') === 'state') {
    $fallbackPath = '/' . trim((string) ($r['state_slug'] ?? ''), '/');
} elseif (($r['page_type'] ?? '') === 'course_state') {
    $fallbackPath = '/' . trim((string) ($r['state_slug'] ?? ''), '/') . '/' . trim((string) ($r['course_slug'] ?? ''), '/') . '-admission';
} elseif (($r['page_type'] ?? '') === 'course_city') {
    $fallbackPath = '/' . trim((string) ($r['state_slug'] ?? ''), '/') . '/' . trim((string) ($r['course_slug'] ?? ''), '/') . '-admission';
    $city = trim((string) ($r['city_slug'] ?? ''), '/');
    if ($city !== '') {
        $fallbackPath .= '?city=' . rawurlencode($city);
    }
}
$effectiveCanonical = seo_effective_canonical_url((string) ($r['canonical_url'] ?? ''), $fallbackPath);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_note'])) {
    seo_admin_save_note($conn, $key, trim((string) ($_POST['note_text'] ?? '')), isset($_POST['mark_for_review']) ? 1 : 0, (int) ($_SESSION['aid'] ?? 0));
    header('Location: detail.php?page_key=' . urlencode($key) . '&saved=1');
    exit;
}
$note = seo_admin_get_note($conn, $key);
$pageTitle = 'SEO Detail / Audit Report';
include __DIR__ . '/includes/layout_top.php';
?>
<div class="card mb-3"><div class="card-body">
    <h5>Basic Info</h5>
    <div class="row">
        <div class="col-md-6"><strong>Type:</strong> <?= seo_admin_h((string) $r['page_type']) ?><br><strong>Course:</strong> <?= seo_admin_h((string) $r['course_name']) ?><br><strong>State:</strong> <?= seo_admin_h((string) $r['state_name']) ?></div>
        <div class="col-md-6"><strong>Slug:</strong> <?= seo_admin_h((string) $r['slug_display']) ?><br><strong>Public URL:</strong> <a target="_blank" href="<?= seo_admin_h($publicUrl) ?>"><?= seo_admin_h($publicUrl) ?></a><br><strong>Canonical:</strong> <?= seo_admin_h($effectiveCanonical) ?></div>
    </div>
</div></div>
<div class="card mb-3"><div class="card-body">
    <h5>SEO Score Breakdown</h5>
    <?php $b = $r['breakdown'] ?? []; ?>
    <ul class="mb-0">
        <li>Title score: <?= (int) ($b['title'] ?? 0) ?></li><li>Meta score: <?= (int) ($b['meta'] ?? 0) ?></li><li>H1 score: <?= (int) ($b['h1'] ?? 0) ?></li>
        <li>Content score: <?= (int) ($b['content'] ?? 0) ?></li><li>FAQ score: <?= (int) ($b['faq'] ?? 0) ?></li><li>Slug score: <?= (int) ($b['slug'] ?? 0) ?></li>
        <li>Final score: <strong><?= (int) $r['score'] ?></strong> (<?= seo_admin_h((string) $r['grade']) ?>)</li><li>Final recommendation: <strong><?= seo_admin_h((string) $r['recommendation']) ?></strong></li>
    </ul>
</div></div>
<div class="row">
    <div class="col-md-6"><div class="card mb-3"><div class="card-body"><h5>Exact Issues</h5><ul><?php foreach (($r['issues'] ?? []) as $i): ?><li><?= seo_admin_h((string) $i) ?></li><?php endforeach; ?></ul></div></div></div>
    <div class="col-md-6"><div class="card mb-3"><div class="card-body"><h5>Exact Achievements / Passes</h5><ul><?php foreach (($r['passes'] ?? []) as $i): ?><li><?= seo_admin_h((string) $i) ?></li><?php endforeach; ?></ul></div></div></div>
</div>
<div class="card mb-3"><div class="card-body">
    <h5>Content Preview (sanitized)</h5>
    <div><strong>Title:</strong> <?= seo_admin_h((string) ($r['page_title'] ?? '')) ?></div>
    <div><strong>Meta:</strong> <?= seo_admin_h((string) ($r['meta_description'] ?? '')) ?></div>
    <div><strong>H1:</strong> <?= seo_admin_h((string) ($r['h1'] ?? '')) ?></div>
    <div><strong>Word Count:</strong> <?= (int) ($r['word_count'] ?? 0) ?> | <strong>FAQ Count:</strong> <?= (int) ($r['faq_count'] ?? 0) ?></div>
</div></div>
<div class="card mb-3"><div class="card-body">
    <h5>Quick Actions</h5>
    <a class="btn btn-sm btn-primary" href="edit.php?page_key=<?= urlencode($key) ?>">Edit page SEO</a>
    <a class="btn btn-sm btn-outline-secondary" target="_blank" href="<?= seo_admin_h($publicUrl) ?>">Open live page</a>
    <a class="btn btn-sm btn-outline-info" href="pages.php?refresh=1">Re-audit cache</a>
    <form method="post" class="mt-3">
        <textarea name="note_text" class="form-control" rows="3" placeholder="Save note / mark for improvement"><?= seo_admin_h((string) ($note['note_text'] ?? '')) ?></textarea>
        <label class="mt-2"><input type="checkbox" name="mark_for_review" value="1" <?= !empty($note['mark_for_review']) ? 'checked' : '' ?>> Mark for review</label>
        <button class="btn btn-sm btn-success ml-2" name="save_note" value="1">Save Note</button>
    </form>
</div></div>
<?php include __DIR__ . '/includes/layout_bottom.php'; ?>

