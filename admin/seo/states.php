<?php
require_once __DIR__ . '/includes/bootstrap.php';
$stateGeneratorPath = __DIR__ . '/includes/state_seo_generator.php';
if (!file_exists($stateGeneratorPath)) {
    $pageTitle = 'State-wise SEO Management';
    include __DIR__ . '/includes/layout_top.php';
    echo '<div class="alert alert-danger"><strong>Missing file:</strong> admin/seo/includes/state_seo_generator.php. Please upload this file to live server and reload.</div>';
    include __DIR__ . '/includes/layout_bottom.php';
    exit;
}
require_once $stateGeneratorPath;

$flash = '';
$flashType = 'info';
$previewResult = null;
$forceOverwrite = isset($_POST['force_overwrite']) && $_POST['force_overwrite'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = (string) $_POST['action'];

    $stateIds = [];
    if (isset($_POST['state_id'])) {
        $stateIds[] = (int) $_POST['state_id'];
    }
    if (!empty($_POST['state_ids']) && is_array($_POST['state_ids'])) {
        foreach ($_POST['state_ids'] as $id) {
            $stateIds[] = (int) $id;
        }
    }
    $stateIds = array_values(array_filter(array_unique($stateIds), static fn($v): bool => $v > 0));

    if ($action === 'add_state') {
        $stateName = trim((string) ($_POST['state_name'] ?? ''));
        $stateSlug = trim((string) ($_POST['state_slug'] ?? ''));
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $isExcluded = isset($_POST['is_excluded']) ? 1 : 0;

        if ($stateName === '' || $stateSlug === '') {
            $flash = 'State name and slug are required.';
            $flashType = 'danger';
        } elseif (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $stateSlug)) {
            $flash = 'Slug must be lowercase with hyphens only.';
            $flashType = 'danger';
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO seo_states (state_name, state_slug, is_active, is_excluded, priority_score, quality_score) VALUES (?, ?, ?, ?, 0, 0)");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ssii', $stateName, $stateSlug, $isActive, $isExcluded);
                mysqli_stmt_execute($stmt);
                if (mysqli_stmt_errno($stmt)) {
                    $flash = 'Could not add state (slug may already exist).';
                    $flashType = 'danger';
                } else {
                    $flash = 'New state added successfully.';
                    $flashType = 'success';
                }
                mysqli_stmt_close($stmt);
            } else {
                $flash = 'Could not prepare add-state query.';
                $flashType = 'danger';
            }
        }
    } elseif (!empty($stateIds)) {
        $idSql = implode(',', array_map('intval', $stateIds));

        if ($action === 'preview_generate_seo') {
            $previewResult = state_seo_generate_for_ids($conn, $stateIds, $forceOverwrite, true);
            $flash = 'Preview generated for ' . (int) ($previewResult['processed'] ?? 0) . ' active non-excluded state(s).';
            $flashType = 'info';
        } elseif ($action === 'generate_seo') {
            $result = state_seo_generate_for_ids($conn, $stateIds, $forceOverwrite, false);
            $flash = 'SEO generated successfully for ' . (int) ($result['updated'] ?? 0) . ' state(s). Skipped: ' . (int) ($result['skipped'] ?? 0) . '.';
            $flashType = 'success';
        } elseif ($action === 'activate') {
            mysqli_query($conn, "UPDATE seo_states SET is_active = 1 WHERE id IN ($idSql)");
            $flash = 'Selected state(s) activated.';
            $flashType = 'success';
        } elseif ($action === 'deactivate') {
            mysqli_query($conn, "UPDATE seo_states SET is_active = 0 WHERE id IN ($idSql)");
            mysqli_query($conn, "UPDATE course_state_pages SET is_indexable = 0 WHERE state_id IN ($idSql)");
            $flash = 'Selected state(s) deactivated and child pages set to noindex.';
            $flashType = 'warning';
        } elseif ($action === 'exclude') {
            mysqli_query($conn, "UPDATE seo_states SET is_excluded = 1 WHERE id IN ($idSql)");
            mysqli_query($conn, "UPDATE course_state_pages SET is_indexable = 0 WHERE state_id IN ($idSql)");
            $flash = 'Selected state(s) excluded and child pages set to noindex.';
            $flashType = 'warning';
        } elseif ($action === 'include') {
            mysqli_query($conn, "UPDATE seo_states SET is_excluded = 0 WHERE id IN ($idSql)");
            $flash = 'Selected state(s) included.';
            $flashType = 'success';
        } elseif ($action === 'delete') {
            $confirm = strtoupper(trim((string) ($_POST['confirm_delete'] ?? '')));
            if ($confirm !== 'YES') {
                $flash = 'Delete skipped. Type YES in confirmation to delete.';
                $flashType = 'danger';
            } else {
                // Explicit admin delete only (no automatic background deletion).
                mysqli_query($conn, "DELETE FROM course_state_pages WHERE state_id IN ($idSql)");
                mysqli_query($conn, "DELETE FROM seo_states WHERE id IN ($idSql)");
                $flash = 'Selected state(s) and their course-state pages deleted.';
                $flashType = 'danger';
            }
        }
    }

    seo_admin_refresh_cache($conn);
}

$audit = seo_admin_load_audit($conn, false);
$flat = $audit['flat'] ?? [];
$stateCols = state_seo_columns($conn);
$titleCol = state_seo_pick_column($stateCols, ['meta_title', 'seo_title', 'title']);
$metaCol = state_seo_pick_column($stateCols, ['meta_description', 'seo_description', 'description']);
$h1Col = state_seo_pick_column($stateCols, ['h1', 'h1_title']);
$contentCol = state_seo_pick_column($stateCols, ['content_html', 'intro_html', 'description_html']);
$faqCol = state_seo_pick_column($stateCols, ['faq_json']);
$stateScore = [];
$stateIssues = [];
$stateStats = [];
$stateCityCounts = [];
$hasCityTable = false;
$cityTblRes = mysqli_query($conn, "SHOW TABLES LIKE 'seo_cities'");
if ($cityTblRes && mysqli_num_rows($cityTblRes) > 0) {
    $hasCityTable = true;
}
if ($hasCityTable) {
    $cityHasExcluded = false;
    $ccRes = mysqli_query($conn, "SHOW COLUMNS FROM seo_cities LIKE 'is_excluded'");
    if ($ccRes && mysqli_num_rows($ccRes) > 0) {
        $cityHasExcluded = true;
    }
    $cityWhere = $cityHasExcluded ? "c.is_active = 1 AND c.is_excluded = 0" : "c.is_active = 1";
    $cityCountSql = "SELECT c.state_id, COUNT(*) AS cnt FROM seo_cities c WHERE {$cityWhere} GROUP BY c.state_id";
    $cityCountRes = mysqli_query($conn, $cityCountSql);
    while ($cityCountRes && ($cr = mysqli_fetch_assoc($cityCountRes))) {
        $stateCityCounts[(int) $cr['state_id']] = (int) $cr['cnt'];
    }
}
foreach ($flat as $r) {
    $sid = (int) ($r['state_id'] ?? 0);
    if ($sid <= 0) {
        continue;
    }
    if (($r['page_type'] ?? '') === 'state') {
        $stateScore[$sid] = (int) ($r['score'] ?? 0);
    }
    if (!isset($stateStats[$sid])) {
        $stateStats[$sid] = ['child_course_pages' => 0, 'indexable' => 0, 'noindex' => 0, 'thin' => 0, 'score_sum' => 0, 'count' => 0];
    }
    if (($r['page_type'] ?? '') === 'course_state') {
        $stateStats[$sid]['child_course_pages']++;
    }
    if ((string) ($r['is_indexable'] ?? '0') === '1') {
        $stateStats[$sid]['indexable']++;
    } else {
        $stateStats[$sid]['noindex']++;
    }
    if (!empty($r['thin'])) {
        $stateStats[$sid]['thin']++;
    }
    $stateStats[$sid]['score_sum'] += (int) ($r['score'] ?? 0);
    $stateStats[$sid]['count']++;
    foreach (array_slice($r['issues'] ?? [], 0, 2) as $iss) {
        $stateIssues[$sid][] = $iss;
    }
}

$rows = [];
$res = mysqli_query($conn, "SELECT * FROM seo_states ORDER BY state_name ASC");
while ($res && ($row = mysqli_fetch_assoc($res))) {
    $sid = (int) $row['id'];
    $stats = $stateStats[$sid] ?? ['child_course_pages' => 0, 'indexable' => 0, 'noindex' => 0, 'thin' => 0, 'score_sum' => 0, 'count' => 0];
    $avg = $stats['count'] ? round($stats['score_sum'] / $stats['count'], 1) : 0;
    $ready = ($stats['child_course_pages'] > 0 && $stats['indexable'] >= max(1, (int) floor($stats['child_course_pages'] * 0.6))) ? 'Ready' : 'Not ready';
    $issues = array_keys(array_count_values($stateIssues[$sid] ?? []));
    $filled = 0;
    $required = 0;
    $candidates = [$titleCol, $metaCol, $h1Col, $contentCol, $faqCol];
    foreach ($candidates as $colName) {
        if (!$colName) {
            continue;
        }
        $required++;
        if (trim((string) ($row[$colName] ?? '')) !== '') {
            $filled++;
        }
    }
    $seoStatus = $required > 0 && $filled === $required ? 'generated' : ($filled > 0 ? 'partial' : 'missing');

    $rows[] = [
        'id' => $sid,
        'state_name' => (string) $row['state_name'],
        'state_slug' => (string) $row['state_slug'],
        'is_active' => (int) $row['is_active'],
        'is_excluded' => (int) $row['is_excluded'],
        'updated_at' => (string) ($row['updated_at'] ?? ''),
        'seo_status' => $seoStatus,
        'seo_filled' => $filled,
        'seo_required' => $required,
        'state_score' => (int) ($stateScore[$sid] ?? 0),
        'active_cities' => (int) ($stateCityCounts[$sid] ?? 0),
        'child_course_pages' => (int) $stats['child_course_pages'],
        'indexable' => (int) $stats['indexable'],
        'noindex' => (int) $stats['noindex'],
        'thin' => (int) $stats['thin'],
        'avg' => $avg,
        'ready' => $ready,
        'top_issues' => implode(', ', array_slice($issues, 0, 3)),
    ];
}

$pageTitle = 'State-wise SEO Management';
include __DIR__ . '/includes/layout_top.php';
?>

<?php if ($flash !== ''): ?>
<div class="alert alert-<?= seo_admin_h($flashType) ?>"><?= seo_admin_h($flash) ?></div>
<?php endif; ?>

<div class="alert alert-warning mb-3">
    <strong>SEO behavior note:</strong> Inactive or excluded states are hidden from frontend/sitemap, and their child `course_state_pages` are set to <code>noindex</code>.
    <br>
    <strong>How to remove unwanted states + related data quickly:</strong>
    1) Tick states in the checkbox column (or use Select All), 2) click <em>Delete selected</em>, 3) type <code>YES</code> in confirmation.
    <br>
    This deletes both the selected states and their related rows in <code>course_state_pages</code>.
</div>

<div class="alert alert-secondary mb-3">
    <strong>Auto SEO generator:</strong> Select one or more active/included states, then use <em>Preview SEO</em> or <em>Generate SEO</em>.
    By default, only blank fields are filled. Enable <strong>Force Overwrite</strong> only when you intentionally want to replace existing text.
</div>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">States Control</h5>
    <button class="btn btn-sm btn-primary" type="button" data-toggle="collapse" data-target="#addStateBox">Add New State</button>
</div>

<div id="addStateBox" class="collapse mb-3">
    <div class="card">
        <div class="card-body">
            <form method="post">
                <input type="hidden" name="action" value="add_state">
                <div class="form-row">
                    <div class="col-md-4 mb-2">
                        <label>State Name</label>
                        <input type="text" name="state_name" class="form-control" required>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label>State Slug</label>
                        <input type="text" name="state_slug" class="form-control" placeholder="e.g. uttar-pradesh" required>
                    </div>
                    <div class="col-md-2 mb-2">
                        <label><input type="checkbox" name="is_active" value="1" checked> Active</label>
                    </div>
                    <div class="col-md-2 mb-2">
                        <label><input type="checkbox" name="is_excluded" value="1"> Excluded</label>
                    </div>
                </div>
                <button class="btn btn-success btn-sm">Save State</button>
            </form>
        </div>
    </div>
</div>

<form method="post" id="bulkStateForm">
    <div class="mb-2">
        <button name="action" value="preview_generate_seo" class="btn btn-sm btn-outline-primary">Preview SEO</button>
        <button name="action" value="generate_seo" class="btn btn-sm btn-primary">Generate SEO for selected</button>
        <button name="action" value="exclude" class="btn btn-sm btn-outline-warning">Exclude selected</button>
        <button name="action" value="activate" class="btn btn-sm btn-outline-success">Activate selected</button>
        <button name="action" value="delete" class="btn btn-sm btn-outline-danger" onclick="return confirmBulkDelete()">Delete selected</button>
        <label class="ml-2"><input type="checkbox" name="force_overwrite" value="1" <?= $forceOverwrite ? 'checked' : '' ?>> Force Overwrite</label>
        <input type="hidden" name="confirm_delete" id="bulkConfirmDelete" value="">
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <tr>
                        <th><input type="checkbox" id="selectAllStates"></th>
                        <th>State</th>
                        <th>URL</th>
                        <th>Status</th>
                        <th>State Score</th>
                        <th>Active Cities</th>
                        <th>Child Course Pages</th>
                        <th>Indexable/Noindex</th>
                        <th>Thin</th>
                        <th>Avg Score</th>
                        <th>Readiness</th>
                        <th>SEO Status</th>
                        <th>Top Issues</th>
                        <th>Last Updated</th>
                        <th>Actions</th>
                    </tr>
                    <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><input type="checkbox" name="state_ids[]" value="<?= (int) $r['id'] ?>"></td>
                        <td><?= seo_admin_h($r['state_name']) ?><br><small class="text-muted"><?= seo_admin_h($r['state_slug']) ?></small></td>
                        <td><a target="_blank" href="<?= seo_admin_h(seo_state_url($r['state_slug'])) ?>">Open</a></td>
                        <td>
                            <span class="badge badge-<?= $r['is_active'] ? 'success' : 'secondary' ?>"><?= $r['is_active'] ? 'Active' : 'Inactive' ?></span>
                            <span class="badge badge-<?= $r['is_excluded'] ? 'warning' : 'info' ?>"><?= $r['is_excluded'] ? 'Excluded' : 'Included' ?></span>
                        </td>
                        <td><?= (int) $r['state_score'] ?></td>
                        <td><?= (int) $r['active_cities'] ?></td>
                        <td><?= (int) $r['child_course_pages'] ?></td>
                        <td><?= (int) $r['indexable'] ?>/<?= (int) $r['noindex'] ?></td>
                        <td><?= (int) $r['thin'] ?></td>
                        <td><?= seo_admin_h((string) $r['avg']) ?></td>
                        <td><?= seo_admin_h($r['ready']) ?></td>
                        <td>
                            <?php if ($r['seo_status'] === 'generated'): ?>
                                <span class="badge badge-success">Generated (<?= (int) $r['seo_filled'] ?>/<?= (int) $r['seo_required'] ?>)</span>
                            <?php elseif ($r['seo_status'] === 'partial'): ?>
                                <span class="badge badge-warning">Partial (<?= (int) $r['seo_filled'] ?>/<?= (int) $r['seo_required'] ?>)</span>
                            <?php else: ?>
                                <span class="badge badge-secondary">Missing</span>
                            <?php endif; ?>
                        </td>
                        <td><small><?= seo_admin_h($r['top_issues']) ?></small></td>
                        <td><small><?= seo_admin_h($r['updated_at']) ?></small></td>
                        <td>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="state_id" value="<?= (int) $r['id'] ?>">
                                <input type="hidden" name="action" value="preview_generate_seo">
                                <label class="d-none"><input type="checkbox" name="force_overwrite" value="1"></label>
                                <button class="btn btn-xs btn-outline-primary">Preview</button>
                            </form>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="state_id" value="<?= (int) $r['id'] ?>">
                                <input type="hidden" name="action" value="generate_seo">
                                <button class="btn btn-xs <?= $r['seo_status'] === 'generated' ? 'btn-success' : ($r['seo_status'] === 'partial' ? 'btn-warning' : 'btn-primary') ?>">
                                    <?= $r['seo_status'] === 'generated' ? 'SEO Done' : ($r['seo_status'] === 'partial' ? 'Complete SEO' : 'Auto SEO') ?>
                                </button>
                            </form>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="state_id" value="<?= (int) $r['id'] ?>">
                                <button class="btn btn-xs btn-outline-success" name="action" value="activate">Activate</button>
                            </form>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="state_id" value="<?= (int) $r['id'] ?>">
                                <button class="btn btn-xs btn-outline-secondary" name="action" value="deactivate">Deactivate</button>
                            </form>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="state_id" value="<?= (int) $r['id'] ?>">
                                <button class="btn btn-xs btn-outline-warning" name="action" value="exclude">Exclude</button>
                            </form>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="state_id" value="<?= (int) $r['id'] ?>">
                                <button class="btn btn-xs btn-outline-info" name="action" value="include">Include</button>
                            </form>
                            <form method="post" class="d-inline" onsubmit="return confirm('Delete this state and related course-state pages? Type YES on next prompt.');">
                                <input type="hidden" name="state_id" value="<?= (int) $r['id'] ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="confirm_delete" value="YES">
                                <button class="btn btn-xs btn-outline-danger">Delete</button>
                            </form>
                            <a class="btn btn-xs btn-outline-primary" href="pages.php?state=<?= urlencode($r['state_name']) ?>">Pages</a>
                            <a class="btn btn-xs btn-outline-info" href="cities.php?state_id=<?= (int) $r['id'] ?>">Manage Cities</a>
                            <a class="btn btn-xs btn-outline-success" href="cities.php?state_id=<?= (int) $r['id'] ?>">Add Top Cities</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>
    </div>
</form>

<?php if (is_array($previewResult) && !empty($previewResult['rows'])): ?>
<div class="card mt-3">
    <div class="card-header">SEO Preview (not saved)</div>
    <div class="card-body">
        <?php foreach ($previewResult['rows'] as $p): ?>
            <div class="border rounded p-2 mb-2">
                <div><strong><?= seo_admin_h((string) $p['state_name']) ?></strong> (<?= seo_admin_h((string) $p['state_slug']) ?>)</div>
                <?php if (empty($p['applied'])): ?>
                    <div class="text-muted">No changes (fields already populated, force overwrite off).</div>
                <?php else: ?>
                    <?php foreach ($p['applied'] as $field => $val): ?>
                        <div><small><strong><?= seo_admin_h((string) $field) ?>:</strong> <?= seo_admin_h(mb_substr((string) $val, 0, 200)) ?><?= mb_strlen((string) $val) > 200 ? '...' : '' ?></small></div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<script>
document.getElementById('selectAllStates').addEventListener('change', function () {
    document.querySelectorAll('input[name="state_ids[]"]').forEach(function (cb) {
        cb.checked = document.getElementById('selectAllStates').checked;
    });
});
function confirmBulkDelete() {
    var ok = confirm('Delete selected states and related course-state pages?');
    if (!ok) return false;
    var typed = prompt('Type YES to confirm delete');
    if (typed !== 'YES') {
        alert('Delete cancelled. You must type YES.');
        return false;
    }
    document.getElementById('bulkConfirmDelete').value = 'YES';
    return true;
}
</script>

<?php include __DIR__ . '/includes/layout_bottom.php'; ?>

