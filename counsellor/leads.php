<?php
declare(strict_types=1);

require_once __DIR__ . '/includes.php';

if (!$conn) {
    counsellor_layout_top('My Leads');
    echo '<div class="c-alert c-alert-danger">Database unavailable.</div>';
    counsellor_layout_bottom();
    exit;
}
counsellor_require_ready($conn);
$c = counsellor_require_login($conn);
$cid = (int) $c['id'];
$base = counsellor_base_path();
$listReturnTo = lead_list_return_url((string) ($_SERVER['REQUEST_URI'] ?? ''), $base . '/leads.php');

// ---- read + validate inputs ------------------------------------------------
$q       = trim((string) ($_GET['q'] ?? ''));
$status  = trim((string) ($_GET['status'] ?? ''));
$quick   = trim((string) ($_GET['quick'] ?? ''));
$course  = trim((string) ($_GET['course'] ?? ''));
$city    = trim((string) ($_GET['city'] ?? ''));
$source  = trim((string) ($_GET['source'] ?? ''));
$priority = trim((string) ($_GET['priority'] ?? ''));
$due     = trim((string) ($_GET['due'] ?? ''));
$sortKey = trim((string) ($_GET['sort'] ?? 'priority'));
if (!array_key_exists($sortKey, cw_sort_whitelist())) { $sortKey = 'priority'; }
$perPage = cw_clamp_per_page($_GET['per'] ?? 20);
$page    = max(1, (int) ($_GET['p'] ?? 1));

// ---- build WHERE (always scoped to this counsellor) ------------------------
$where = ['sl.assigned_counsellor_id = ?'];
$types = 'i';
$values = [$cid];

if ($q !== '') {
    $where[] = '(sl.name LIKE ? OR sl.mobile LIKE ? OR IFNULL(sl.email,\'\') LIKE ? OR IFNULL(sl.reference_no,\'\') LIKE ? OR sl.course LIKE ?)';
    $needle = '%' . $q . '%';
    for ($i = 0; $i < 5; $i++) { $types .= 's'; $values[] = $needle; }
}
if ($status !== '' && in_array($status, lead_crm_allowed_statuses(), true)) {
    $where[] = 'sl.status = ?'; $types .= 's'; $values[] = $status;
}
if ($quick === 'new') {
    $where[] = lead_crm_pending_first_contact_condition('sl');
} elseif ($quick === 'in_progress') {
    $where[] = "sl.status IN ('attempted','contacted','follow_up','interested','documents_pending','payment_pending','regular_course_needed','campus_study_needed','regular_campus_needed')";
} elseif ($quick === 'closed') {
    $where[] = "sl.status IN ('closed','not_interested','fake','duplicate','unreachable')";
}
foreach (['course' => $course, 'city' => $city, 'source' => $source] as $col => $val) {
    if ($val !== '') { $where[] = "sl.$col = ?"; $types .= 's'; $values[] = $val; }
}
if ($priority !== '' && in_array($priority, ['low', 'normal', 'high', 'urgent'], true)) {
    $where[] = 'sl.priority = ?'; $types .= 's'; $values[] = $priority;
}
if ($due === 'today') {
    $where[] = 'DATE(sl.next_follow_up_at) = CURDATE()';
} elseif ($due === 'overdue') {
    $where[] = 'sl.next_follow_up_at < NOW() AND sl.status IN ' . lead_crm_sql_in_list(lead_crm_open_statuses());
} elseif ($due === 'tomorrow') {
    $where[] = lead_crm_scheduled_followup_condition('sl', 'tomorrow');
} elseif ($due === 'first_contact') {
    $where[] = lead_crm_pending_first_contact_condition('sl');
}
$whereSql = implode(' AND ', $where);

// ---- count (for pagination) + page rows ------------------------------------
$countRow = lead_crm_fetch_one_prepared($conn, "SELECT COUNT(*) AS c FROM seo_leads sl WHERE $whereSql", $types, $values);
$total = (int) ($countRow['c'] ?? 0);
$totalPages = (int) max(1, ceil($total / $perPage));
if ($page > $totalPages) { $page = $totalPages; }
$offset = ($page - 1) * $perPage;

$orderSql = cw_sort_sql($sortKey);
$leads = lead_crm_prepared_all(
    $conn,
    "SELECT sl.id, sl.reference_no, sl.name, sl.mobile, sl.email, sl.course, sl.state, sl.city,
            sl.status, sl.priority, sl.source, sl.next_follow_up_at, sl.last_contacted_at, sl.created_at
     FROM seo_leads sl WHERE $whereSql ORDER BY $orderSql LIMIT $perPage OFFSET $offset",
    $types,
    $values
);

// ---- active-filter chips ---------------------------------------------------
$activeFilters = [];
if ($q !== '')       { $activeFilters['q'] = 'Search: ' . $q; }
if ($status !== '')  { $activeFilters['status'] = 'Status: ' . lead_crm_status_label($status); }
if ($quick !== '')   { $activeFilters['quick'] = 'View: ' . ucwords(str_replace('_', ' ', $quick)); }
if ($course !== '')  { $activeFilters['course'] = 'Course: ' . $course; }
if ($city !== '')    { $activeFilters['city'] = 'City: ' . $city; }
if ($source !== '')  { $activeFilters['source'] = 'Source: ' . $source; }
if ($priority !== '') { $activeFilters['priority'] = 'Priority: ' . (lead_crm_priority_labels()[$priority] ?? $priority); }
if ($due !== '')     { $activeFilters['due'] = 'Due: ' . ucwords(str_replace('_', ' ', $due)); }

$allParams = array_filter([
    'q' => $q, 'status' => $status, 'quick' => $quick, 'course' => $course, 'city' => $city,
    'source' => $source, 'priority' => $priority, 'due' => $due, 'sort' => $sortKey, 'per' => $perPage,
], static fn($v) => $v !== '' && $v !== null);
$removeUrl = function (string $key) use ($allParams, $base): string {
    $p = $allParams; unset($p[$key]);
    return cw_h($base . '/leads.php?' . http_build_query($p));
};
$pagerParams = $allParams; // preserve on pagination (without p)

counsellor_layout_top('My Leads', $c, 'leads');
?>
<form method="get" action="<?= cw_h($base) ?>/leads.php" class="c-card c-mb-3" data-c-guard>
    <div class="c-card-body">
        <div class="c-row" style="align-items:flex-end;">
            <div class="c-col" style="flex:2 1 220px;">
                <div class="c-field" style="margin:0;">
                    <label for="f-q">Search</label>
                    <input id="f-q" type="search" name="q" class="form-control form-control-sm" value="<?= cw_h($q) ?>" placeholder="Name, mobile, email, ref, course">
                </div>
            </div>
            <div class="c-col" style="flex:1 1 150px;">
                <div class="c-field" style="margin:0;">
                    <label for="f-status">Status</label>
                    <select id="f-status" name="status" class="custom-select custom-select-sm">
                        <option value="">All</option>
                        <?php foreach (lead_crm_statuses() as $v => $l): ?>
                            <option value="<?= cw_h($v) ?>"<?= $status === $v ? ' selected' : '' ?>><?= cw_h($l) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="c-col" style="flex:1 1 130px;">
                <div class="c-field" style="margin:0;">
                    <label for="f-due">Due</label>
                    <select id="f-due" name="due" class="custom-select custom-select-sm">
                        <?php foreach (['' => 'Any', 'first_contact' => 'First contact', 'today' => 'Due today', 'tomorrow' => 'Tomorrow', 'overdue' => 'Overdue'] as $v => $l): ?>
                            <option value="<?= cw_h($v) ?>"<?= $due === $v ? ' selected' : '' ?>><?= cw_h($l) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="c-col" style="flex:1 1 120px;">
                <div class="c-field" style="margin:0;">
                    <label for="f-priority">Priority</label>
                    <select id="f-priority" name="priority" class="custom-select custom-select-sm">
                        <?php foreach (['' => 'Any'] + lead_crm_priority_labels() as $v => $l): ?>
                            <option value="<?= cw_h($v) ?>"<?= $priority === $v ? ' selected' : '' ?>><?= cw_h($l) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="c-col" style="flex:1 1 130px;">
                <div class="c-field" style="margin:0;">
                    <label for="f-course">Course</label>
                    <input id="f-course" name="course" class="form-control form-control-sm" value="<?= cw_h($course) ?>">
                </div>
            </div>
            <div class="c-col" style="flex:1 1 120px;">
                <div class="c-field" style="margin:0;">
                    <label for="f-city">City</label>
                    <input id="f-city" name="city" class="form-control form-control-sm" value="<?= cw_h($city) ?>">
                </div>
            </div>
            <div class="c-col" style="flex:1 1 150px;">
                <div class="c-field" style="margin:0;">
                    <label for="f-sort">Sort by</label>
                    <select id="f-sort" name="sort" class="custom-select custom-select-sm">
                        <?php foreach (['priority' => 'Priority', 'followup' => 'Follow-up date', 'newest' => 'Newest assigned', 'oldest_uncontacted' => 'Oldest uncontacted', 'recent_contact' => 'Recently contacted', 'name' => 'Name'] as $v => $l): ?>
                            <option value="<?= cw_h($v) ?>"<?= $sortKey === $v ? ' selected' : '' ?>><?= cw_h($l) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <?php if ($quick !== ''): ?><input type="hidden" name="quick" value="<?= cw_h($quick) ?>"><?php endif; ?>
            <div class="c-col" style="flex:0 0 auto;">
                <button class="c-btn c-btn-primary c-btn-sm" type="submit"><i class="fa fa-filter" aria-hidden="true"></i> Apply</button>
                <a class="c-btn c-btn-sm" href="<?= cw_h($base) ?>/leads.php">Clear</a>
            </div>
        </div>
    </div>
</form>

<div class="c-flex c-between c-mb-3" style="flex-wrap:wrap;gap:8px;">
    <div class="c-chips">
        <span class="c-small c-muted"><b><?= $total ?></b> lead<?= $total === 1 ? '' : 's' ?></span>
        <?php foreach ($activeFilters as $key => $label): ?>
            <span class="c-chip"><?= cw_h($label) ?> <a href="<?= $removeUrl($key) ?>" aria-label="Remove filter">&times;</a></span>
        <?php endforeach; ?>
    </div>
    <form method="get" action="<?= cw_h($base) ?>/leads.php" class="c-flex c-gap-2">
        <?php foreach ($allParams as $k => $v): if ($k === 'per') { continue; } ?><input type="hidden" name="<?= cw_h($k) ?>" value="<?= cw_h((string) $v) ?>"><?php endforeach; ?>
        <label for="f-per" class="c-small c-muted" style="margin:0;">Per page</label>
        <select id="f-per" name="per" class="custom-select custom-select-sm" style="width:auto;" onchange="this.form.submit()">
            <?php foreach (cw_page_sizes() as $sz): ?><option value="<?= $sz ?>"<?= $perPage === $sz ? ' selected' : '' ?>><?= $sz ?></option><?php endforeach; ?>
        </select>
    </form>
</div>

<?php if (empty($leads)): ?>
    <div class="c-card"><div class="c-card-body"><?php cw_render_empty('No leads match these filters.', 'fa-magnifying-glass'); ?></div></div>
<?php else: ?>
    <!-- Desktop table -->
    <div class="c-card c-only-desktop">
        <div class="table-responsive">
            <table class="c-table">
                <thead><tr><th>Student</th><th>Contact</th><th>Course / Location</th><th>Status</th><th>Priority</th><th>Next follow-up</th><th>Last contact</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($leads as $l): $overdue = cw_overdue_text($l['next_follow_up_at'] ?? null); ?>
                    <tr>
                        <td>
                            <a class="c-rowlink" href="<?= cw_h($base) ?>/lead.php?id=<?= (int) $l['id'] ?>&amp;return_to=<?= rawurlencode($listReturnTo) ?>"><?= cw_h((string) $l['name']) ?></a>
                            <div class="c-small c-muted">#<?= (int) $l['id'] ?><?= !empty($l['reference_no']) ? ' · ' . cw_h((string) $l['reference_no']) : '' ?></div>
                        </td>
                        <td class="c-small"><?= cw_h((string) $l['mobile']) ?><?php if (!empty($l['email'])): ?><div class="c-muted"><?= cw_h((string) $l['email']) ?></div><?php endif; ?></td>
                        <td class="c-small"><?= cw_h((string) $l['course']) ?><div class="c-muted"><?= cw_h(trim((string) ($l['city'] ?? '') . (empty($l['city']) ? '' : ', ') . (string) ($l['state'] ?? ''), ', ')) ?></div></td>
                        <td><span class="c-pill <?= cw_h(cw_status_pill_class((string) $l['status'])) ?>"><?= cw_h(lead_crm_status_label((string) $l['status'])) ?></span></td>
                        <td><span class="c-prio <?= cw_h(cw_priority_class((string) ($l['priority'] ?? 'normal'))) ?>"><?= cw_h(lead_crm_priority_labels()[$l['priority'] ?? 'normal'] ?? 'Normal') ?></span></td>
                        <td class="c-small"><?= $l['next_follow_up_at'] ? cw_h(cw_ist_short((string) $l['next_follow_up_at'])) : '<span class="c-muted">—</span>' ?><?php if ($overdue !== ''): ?><div class="c-overdue"><?= cw_h($overdue) ?></div><?php endif; ?></td>
                        <td class="c-small"><?= $l['last_contacted_at'] ? cw_h(cw_ist_short((string) $l['last_contacted_at'])) : '<span class="c-muted">Never</span>' ?></td>
                        <td><div class="c-lead-actions"><?= cw_lead_actions_html($l, $base) ?></div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <!-- Mobile cards -->
    <div class="c-only-mobile">
        <div class="c-card"><div class="c-queue">
            <?php foreach ($leads as $l) { cw_render_lead_row($l, $base); } ?>
        </div></div>
    </div>

    <div class="c-mt-3"><?php cw_render_pager($total, $page, $perPage, $pagerParams, $base . '/leads.php'); ?></div>
<?php endif; ?>
<?php counsellor_layout_bottom(); ?>
