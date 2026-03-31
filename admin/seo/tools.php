<?php
require_once __DIR__ . '/includes/bootstrap.php';
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tool_action'])) {
    $action = (string) $_POST['tool_action'];
    if ($action === 'refresh_cache') {
        seo_admin_refresh_cache($conn);
        $msg = 'Audit cache refreshed.';
    } elseif ($action === 'reaudit_all') {
        seo_admin_refresh_cache($conn);
        $msg = 'Re-audit completed.';
    } elseif ($action === 'state_dry_run') {
        $state = trim((string) ($_POST['state_slug'] ?? ''));
        $msg = 'Dry-run preview ready: open /tools/seo_phase7_activate.php?dry_run=1&state_slug=' . urlencode($state);
    } elseif ($action === 'export_csv') {
        $audit = seo_admin_load_audit($conn, false);
        $rows = $audit['flat'] ?? [];
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="seo-report.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['id', 'type', 'course', 'state', 'title', 'url', 'score', 'grade', 'thin', 'indexable', 'issues']);
        foreach ($rows as $r) fputcsv($out, [$r['ref_id'], $r['page_type'], $r['course_name'], $r['state_name'], $r['page_title'], $r['url'], $r['score'], $r['grade'], !empty($r['thin']) ? 1 : 0, $r['is_indexable'], implode('|', $r['issues'] ?? [])]);
        fclose($out);
        exit;
    } elseif (($action === 'safe_toggle_indexable') && seo_admin_is_super_admin() && isset($_POST['confirm']) && $_POST['confirm'] === 'YES') {
        $id = (int) ($_POST['csp_id'] ?? 0);
        if ($id > 0) {
            mysqli_query($conn, "UPDATE course_state_pages SET is_indexable = IF(is_indexable=1,0,1) WHERE id={$id} LIMIT 1");
            $msg = 'Single page indexable flag toggled safely.';
            seo_admin_refresh_cache($conn);
        }
    }
}
$pageTitle = 'SEO Tools (Safe Ops)';
include __DIR__ . '/includes/layout_top.php';
?>
<?php if ($msg !== ''): ?><div class="alert alert-info"><?= seo_admin_h($msg) ?></div><?php endif; ?>
<div class="row">
    <div class="col-md-6 mb-3"><div class="card"><div class="card-body"><h6>Rebuild / refresh audit cache</h6><form method="post"><button name="tool_action" value="refresh_cache" class="btn btn-primary btn-sm">Refresh cache</button></form></div></div></div>
    <div class="col-md-6 mb-3"><div class="card"><div class="card-body"><h6>Re-audit all pages</h6><form method="post"><button name="tool_action" value="reaudit_all" class="btn btn-secondary btn-sm">Re-audit all</button></form></div></div></div>
    <div class="col-md-6 mb-3"><div class="card"><div class="card-body"><h6>Export SEO report CSV</h6><form method="post"><button name="tool_action" value="export_csv" class="btn btn-success btn-sm">Export CSV</button></form></div></div></div>
    <div class="col-md-6 mb-3"><div class="card"><div class="card-body"><h6>Single-state dry-run preview</h6><form method="post"><input class="form-control form-control-sm mb-2" name="state_slug" placeholder="state-slug"><button name="tool_action" value="state_dry_run" class="btn btn-outline-info btn-sm">Preview</button></form></div></div></div>
    <div class="col-md-12 mb-3"><div class="card border-danger"><div class="card-body"><h6 class="text-danger">Protected: toggle one page indexable (super-admin + confirmation)</h6><form method="post" class="form-inline"><input class="form-control form-control-sm mr-2" name="csp_id" placeholder="course_state_pages.id"><input class="form-control form-control-sm mr-2" name="confirm" placeholder="Type YES"><button name="tool_action" value="safe_toggle_indexable" class="btn btn-danger btn-sm">Execute</button></form><small class="text-muted">Bulk indexing is intentionally disabled from admin UI.</small></div></div></div>
</div>
<?php include __DIR__ . '/includes/layout_bottom.php'; ?>

