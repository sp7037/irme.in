<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['page_key'])) {
    $action = (string) $_POST['action'];
    $pageKey = (string) $_POST['page_key'];
    if ($action === 'mark_review') {
        seo_admin_save_note($conn, $pageKey, trim((string) ($_POST['note'] ?? '')), 1, (int) ($_SESSION['aid'] ?? 0));
    }
    if (($action === 'toggle_indexable' || $action === 'toggle_published') && seo_admin_is_super_admin()) {
        [$type, $id] = array_pad(explode(':', $pageKey, 2), 2, '');
        $id = (int) $id;
        if ($type === 'csp' && $id > 0) {
            if ($action === 'toggle_indexable') {
                mysqli_query($conn, "UPDATE course_state_pages SET is_indexable = IF(is_indexable=1,0,1) WHERE id={$id} LIMIT 1");
            } else {
                mysqli_query($conn, "UPDATE course_state_pages SET is_published = IF(is_published=1,0,1) WHERE id={$id} LIMIT 1");
            }
            seo_admin_invalidate_audit_cache($conn);
        }
    }
    header('Location: pages.php?saved=1');
    exit;
}

$audit = seo_admin_load_audit($conn, isset($_GET['refresh']) && $_GET['refresh'] === '1');
$rows = $audit['flat'] ?? [];

$fType = trim((string) ($_GET['page_type'] ?? ''));
$fCourse = trim((string) ($_GET['course'] ?? ''));
$fState = trim((string) ($_GET['state'] ?? ''));
$fPub = trim((string) ($_GET['published'] ?? ''));
$fAct = trim((string) ($_GET['active'] ?? ''));
$fIx = trim((string) ($_GET['indexable'] ?? ''));
$fThin = trim((string) ($_GET['thin'] ?? ''));
$fGrade = trim((string) ($_GET['grade'] ?? ''));
$fMissingMeta = isset($_GET['missing_meta']) ? '1' : '';
$fMissingH1 = isset($_GET['missing_h1']) ? '1' : '';
$fMissingContent = isset($_GET['missing_content']) ? '1' : '';
$fDup = isset($_GET['duplicate']) ? '1' : '';
$fQ = strtolower(trim((string) ($_GET['q'] ?? '')));
$sort = trim((string) ($_GET['sort'] ?? 'score_desc'));

$rows = array_values(array_filter($rows, static function ($r) use ($fType, $fCourse, $fState, $fPub, $fAct, $fIx, $fThin, $fGrade, $fMissingMeta, $fMissingH1, $fMissingContent, $fDup, $fQ): bool {
    if ($fType !== '' && ($r['page_type'] ?? '') !== $fType) return false;
    if ($fCourse !== '' && stripos((string) ($r['course_name'] ?? ''), $fCourse) === false) return false;
    if ($fState !== '' && stripos((string) ($r['state_name'] ?? ''), $fState) === false) return false;
    if ($fPub !== '' && (string) ($r['is_published'] ?? '') !== $fPub) return false;
    if ($fAct !== '' && (string) ($r['is_active'] ?? '') !== $fAct) return false;
    if ($fIx !== '' && (string) ($r['is_indexable'] ?? '') !== $fIx) return false;
    if ($fThin !== '' && ((int) !empty($r['thin'])) !== (int) $fThin) return false;
    if ($fGrade !== '' && (string) ($r['grade'] ?? '') !== $fGrade) return false;
    $issues = implode(' | ', $r['issues'] ?? []);
    if ($fMissingMeta === '1' && stripos($issues, 'meta') === false) return false;
    if ($fMissingH1 === '1' && stripos($issues, 'h1') === false) return false;
    if ($fMissingContent === '1') {
        $iss = $r['issues'] ?? [];
        $hasMissingBody = !empty($r['content_missing'])
            || in_array(SEO_AUDIT_ISSUE_MISSING_BODY, $iss, true)
            || in_array('missing content_html', $iss, true)
            || in_array('state content field not available', $iss, true);
        if (!$hasMissingBody) {
            return false;
        }
    }
    if ($fDup === '1' && stripos($issues, 'duplicate') === false) return false;
    if ($fQ !== '') {
        $hay = strtolower(($r['page_title'] ?? '') . ' ' . ($r['slug_display'] ?? '') . ' ' . ($r['url'] ?? ''));
        if (strpos($hay, $fQ) === false) return false;
    }
    return true;
}));

usort($rows, static function ($a, $b) use ($sort): int {
    switch ($sort) {
        case 'updated_desc': return strcmp((string) ($b['updated_at'] ?? ''), (string) ($a['updated_at'] ?? ''));
        case 'type_asc': return strcmp((string) ($a['page_type'] ?? ''), (string) ($b['page_type'] ?? ''));
        case 'state_asc': return strcmp((string) ($a['state_name'] ?? ''), (string) ($b['state_name'] ?? ''));
        case 'course_asc': return strcmp((string) ($a['course_name'] ?? ''), (string) ($b['course_name'] ?? ''));
        case 'thin_desc': return (int) !empty($b['thin']) <=> (int) !empty($a['thin']);
        default: return (int) ($b['score'] ?? 0) <=> (int) ($a['score'] ?? 0);
    }
});

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 30;
$total = count($rows);
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$slice = array_slice($rows, ($page - 1) * $perPage, $perPage);

$pageTitle = 'SEO Page Master List';
include __DIR__ . '/includes/layout_top.php';
?>
<form method="get" class="card mb-3"><div class="card-body">
    <div class="form-row">
        <div class="col"><input class="form-control form-control-sm" name="q" value="<?= seo_admin_h($fQ) ?>" placeholder="Search keyword / slug / title"></div>
        <div class="col"><select name="page_type" class="form-control form-control-sm"><option value="">All Types</option><option <?= $fType==='course'?'selected':'' ?> value="course">Course</option><option <?= $fType==='state'?'selected':'' ?> value="state">State</option><option <?= $fType==='course_state'?'selected':'' ?> value="course_state">Course-State</option><option <?= $fType==='course_city'?'selected':'' ?> value="course_city">Course-City</option></select></div>
        <div class="col"><input class="form-control form-control-sm" name="course" value="<?= seo_admin_h($fCourse) ?>" placeholder="Course"></div>
        <div class="col"><input class="form-control form-control-sm" name="state" value="<?= seo_admin_h($fState) ?>" placeholder="State"></div>
        <div class="col"><select name="grade" class="form-control form-control-sm"><option value="">All Grades</option><option <?= $fGrade==='Strong'?'selected':'' ?>>Strong</option><option <?= $fGrade==='Medium'?'selected':'' ?>>Medium</option><option <?= $fGrade==='Weak'?'selected':'' ?>>Weak</option></select></div>
    </div>
    <div class="form-row mt-2">
        <div class="col"><select name="published" class="form-control form-control-sm"><option value="">Published?</option><option value="1" <?= $fPub==='1'?'selected':'' ?>>Published</option><option value="0" <?= $fPub==='0'?'selected':'' ?>>Unpublished</option></select></div>
        <div class="col"><select name="active" class="form-control form-control-sm"><option value="">Active?</option><option value="1" <?= $fAct==='1'?'selected':'' ?>>Active</option><option value="0" <?= $fAct==='0'?'selected':'' ?>>Inactive</option></select></div>
        <div class="col"><select name="indexable" class="form-control form-control-sm"><option value="">Indexable?</option><option value="1" <?= $fIx==='1'?'selected':'' ?>>Indexable</option><option value="0" <?= $fIx==='0'?'selected':'' ?>>Noindex</option></select></div>
        <div class="col"><select name="thin" class="form-control form-control-sm"><option value="">Thin?</option><option value="1" <?= $fThin==='1'?'selected':'' ?>>Thin</option><option value="0" <?= $fThin==='0'?'selected':'' ?>>Not Thin</option></select></div>
        <div class="col"><select name="sort" class="form-control form-control-sm"><option value="score_desc">Score</option><option value="updated_desc" <?= $sort==='updated_desc'?'selected':'' ?>>Updated</option><option value="type_asc" <?= $sort==='type_asc'?'selected':'' ?>>Type</option><option value="state_asc" <?= $sort==='state_asc'?'selected':'' ?>>State</option><option value="course_asc" <?= $sort==='course_asc'?'selected':'' ?>>Course</option><option value="thin_desc" <?= $sort==='thin_desc'?'selected':'' ?>>Thin</option></select></div>
    </div>
    <div class="mt-2">
        <label class="mr-2"><input type="checkbox" name="missing_meta" value="1" <?= $fMissingMeta==='1'?'checked':'' ?>> Missing Meta</label>
        <label class="mr-2"><input type="checkbox" name="missing_h1" value="1" <?= $fMissingH1==='1'?'checked':'' ?>> Missing H1</label>
        <label class="mr-2"><input type="checkbox" name="missing_content" value="1" <?= $fMissingContent==='1'?'checked':'' ?>> Missing Content</label>
        <label class="mr-2"><input type="checkbox" name="duplicate" value="1" <?= $fDup==='1'?'checked':'' ?>> Duplicate Risk</label>
        <button class="btn btn-sm btn-primary">Apply Filters</button>
    </div>
</div></form>

<div class="card"><div class="card-body p-0"><div class="table-responsive"><table class="table table-sm table-hover mb-0">
<tr><th>ID</th><th>Type</th><th>Course</th><th>State</th><th>Title/Slug</th><th>URL</th><th>Pub</th><th>Act</th><th>Idx</th><th>Score</th><th>Grade</th><th>Thin</th><th>Words</th><th>FAQ</th><th>Updated</th><th>Issues</th><th>Success</th><th>Actions</th></tr>
<?php foreach ($slice as $r): $issues = implode(', ', array_slice($r['issues'] ?? [], 0, 3)); $passes = implode(', ', array_slice($r['passes'] ?? [], 0, 2)); $publicUrl = seo_admin_row_public_url($r); ?>
<tr>
    <td><?= (int) $r['ref_id'] ?></td><td><?= seo_admin_h((string) $r['page_type']) ?></td><td><?= seo_admin_h((string) $r['course_name']) ?></td><td><?= seo_admin_h((string) $r['state_name']) ?></td>
    <td><div><?= seo_admin_h((string) ($r['page_title'] ?: '-')) ?></div><small class="text-muted"><?= seo_admin_h((string) ($r['slug_display'] ?: '-')) ?></small></td>
    <td><a target="_blank" href="<?= seo_admin_h($publicUrl) ?>">Open</a></td>
    <td><?= (int) ($r['is_published'] ?? 0) ?></td><td><?= (int) ($r['is_active'] ?? 0) ?></td><td><?= (int) ($r['is_indexable'] ?? 0) ?></td>
    <td><?= (int) ($r['score'] ?? 0) ?></td><td><?= seo_admin_h((string) ($r['grade'] ?? '')) ?></td><td><?= !empty($r['thin']) ? 'Y' : 'N' ?></td><td><?= (int) ($r['word_count'] ?? 0) ?></td><td><?= (int) ($r['faq_count'] ?? 0) ?></td><td><?= seo_admin_h((string) ($r['updated_at'] ?? '')) ?></td><td><small><?= seo_admin_h($issues) ?></small></td><td><small><?= seo_admin_h($passes) ?></small></td>
    <td>
        <a class="btn btn-xs btn-outline-primary" href="detail.php?page_key=<?= urlencode((string) $r['page_key']) ?>">Audit</a>
        <a class="btn btn-xs btn-outline-secondary" href="edit.php?page_key=<?= urlencode((string) $r['page_key']) ?>">Edit</a>
    </td>
</tr>
<?php endforeach; ?>
</table></div></div></div>
<div class="mt-2">Page <?= $page ?> / <?= $totalPages ?> • <?= $total ?> rows</div>
<?php include __DIR__ . '/includes/layout_bottom.php'; ?>

