<?php
require_once __DIR__ . '/includes/bootstrap.php';
$audit = seo_admin_load_audit($conn, false);
$idx = seo_audit_flat_index($audit);
$key = (string) ($_GET['page_key'] ?? '');
if ($key === '' || !isset($idx[$key])) exit('Invalid page key');
$r = $idx[$key];

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    [$type, $idRaw] = array_pad(explode(':', $key, 2), 2, '');
    $id = (int) $idRaw;
    $title = trim((string) ($_POST['title'] ?? ''));
    $meta = trim((string) ($_POST['meta_description'] ?? ''));
    $h1 = trim((string) ($_POST['h1'] ?? ''));
    $slug = trim((string) ($_POST['slug'] ?? ''));
    $content = (string) ($_POST['content_html'] ?? '');
    $faqJson = trim((string) ($_POST['faq_json'] ?? ''));
    $isPublished = isset($_POST['is_published']) ? 1 : 0;
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $isIndexable = isset($_POST['is_indexable']) ? 1 : 0;
    if ($faqJson !== '' && json_decode($faqJson, true) === null) {
        $msg = 'FAQ JSON is invalid.';
    } else {
        if ($type === 'csp' && $id > 0) {
            $stmt = mysqli_prepare($conn, "UPDATE course_state_pages SET title=?, meta_description=?, h1=?, content_html=?, faq_json=?, is_published=?, is_active=?, is_indexable=? WHERE id=?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'sssssiiii', $title, $meta, $h1, $content, $faqJson, $isPublished, $isActive, $isIndexable, $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $msg = 'Saved.';
            }
        } elseif ($type === 'ccp' && $id > 0 && seo_audit_table_exists($conn, 'course_city_pages')) {
            $stmt = mysqli_prepare($conn, "UPDATE course_city_pages SET title=?, meta_description=?, h1=?, content_html=?, faq_json=?, is_published=?, is_active=?, is_indexable=? WHERE id=?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'sssssiiii', $title, $meta, $h1, $content, $faqJson, $isPublished, $isActive, $isIndexable, $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $msg = 'Saved.';
            }
        } elseif ($type === 'course' && $id > 0) {
            $stmt = mysqli_prepare($conn, "UPDATE seo_courses SET default_title_tpl=?, default_meta_description_tpl=?, default_h1_tpl=?, course_slug=?, is_published=?, is_active=?, is_indexable=? WHERE id=?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ssssiiii', $title, $meta, $h1, $slug, $isPublished, $isActive, $isIndexable, $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $msg = 'Saved.';
            }
        } elseif ($type === 'state' && $id > 0) {
            $stateName = trim((string) ($_POST['state_name'] ?? ''));
            $stmt = mysqli_prepare($conn, "UPDATE seo_states SET state_name=?, state_slug=?, is_active=?, is_excluded=? WHERE id=?");
            $excluded = isset($_POST['is_excluded']) ? 1 : 0;
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ssiii', $stateName, $slug, $isActive, $excluded, $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $msg = 'Saved.';
            }
        }
    }
    $audit = seo_admin_load_audit($conn, true);
    $idx = seo_audit_flat_index($audit);
    $r = $idx[$key] ?? $r;
}

$pageTitle = 'Edit SEO Page';
include __DIR__ . '/includes/layout_top.php';
?>
<div class="card"><div class="card-body">
    <?php if ($msg !== ''): ?><div class="alert alert-info"><?= seo_admin_h($msg) ?></div><?php endif; ?>
    <div class="alert alert-secondary">Validation guide: title 30–70 chars, meta 120–160 chars, slug lowercase-hyphen format, FAQ valid JSON array.</div>
    <form method="post">
        <div class="form-row">
            <div class="col-md-6 mb-2"><label>SEO Title</label><input name="title" class="form-control" value="<?= seo_admin_h((string) ($r['page_title'] ?? '')) ?>"></div>
            <div class="col-md-6 mb-2"><label>Meta Description</label><input name="meta_description" class="form-control" value="<?= seo_admin_h((string) ($r['meta_description'] ?? '')) ?>"></div>
        </div>
        <div class="form-row">
            <div class="col-md-6 mb-2"><label>H1</label><input name="h1" class="form-control" value="<?= seo_admin_h((string) ($r['h1'] ?? '')) ?>"></div>
            <div class="col-md-6 mb-2"><label>Slug</label><input name="slug" class="form-control" value="<?= seo_admin_h((string) ($r['course_slug'] ?: $r['state_slug'])) ?>"></div>
        </div>
        <?php if (($r['page_type'] ?? '') === 'state'): ?><div class="form-group"><label>State Name</label><input name="state_name" class="form-control" value="<?= seo_admin_h((string) ($r['state_name'] ?? '')) ?>"></div><?php endif; ?>
        <?php if (in_array(($r['page_type'] ?? ''), ['course_state', 'course_city'], true)): ?>
        <div class="form-group"><label>Content HTML</label><textarea name="content_html" rows="7" class="form-control"><?= seo_admin_h((string) ($_POST['content_html'] ?? '')) ?></textarea></div>
        <div class="form-group"><label>FAQ JSON</label><textarea name="faq_json" rows="5" class="form-control"><?= seo_admin_h((string) ($_POST['faq_json'] ?? '')) ?></textarea></div>
        <?php else: ?>
        <div class="alert alert-warning">This page type uses fallback/render logic for long content or FAQ in current schema.</div>
        <?php endif; ?>
        <label class="mr-3"><input type="checkbox" name="is_published" value="1" <?= (string) ($r['is_published'] ?? '0') === '1' ? 'checked' : '' ?>> Published</label>
        <label class="mr-3"><input type="checkbox" name="is_active" value="1" <?= (string) ($r['is_active'] ?? '0') === '1' ? 'checked' : '' ?>> Active</label>
        <label class="mr-3"><input type="checkbox" name="is_indexable" value="1" <?= (string) ($r['is_indexable'] ?? '0') === '1' ? 'checked' : '' ?>> Indexable</label>
        <?php if (($r['page_type'] ?? '') === 'state'): ?><label class="mr-3"><input type="checkbox" name="is_excluded" value="1" <?= (string) ($r['is_excluded'] ?? '0') === '1' ? 'checked' : '' ?>> Excluded</label><?php endif; ?>
        <div class="mt-3"><button class="btn btn-primary" name="save" value="1">Save</button></div>
    </form>
</div></div>
<?php include __DIR__ . '/includes/layout_bottom.php'; ?>

