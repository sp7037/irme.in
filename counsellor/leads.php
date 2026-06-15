<?php
declare(strict_types=1);

require_once __DIR__ . '/includes.php';

if (!$conn) {
    counsellor_layout_top('Leads');
    echo '<div class="alert alert-danger">Database unavailable.</div>';
    counsellor_layout_bottom();
    exit;
}
counsellor_require_ready($conn);
$c = counsellor_require_login($conn);
$cid = (int) $c['id'];
$where = ['assigned_counsellor_id = ?'];
$types = 'i';
$values = [$cid];
$q = trim((string) ($_GET['q'] ?? ''));
if ($q !== '') {
    $where[] = '(name LIKE ? OR mobile LIKE ? OR IFNULL(reference_no, \'\') LIKE ?)';
    $types .= 'sss';
    $n = '%' . $q . '%';
    $values[] = $n; $values[] = $n; $values[] = $n;
}
$status = trim((string) ($_GET['status'] ?? ''));
if ($status !== '' && in_array($status, lead_crm_allowed_statuses(), true)) {
    $where[] = 'status = ?';
    $types .= 's';
    $values[] = $status;
}
foreach (['course' => 'course', 'city' => 'city'] as $param => $col) {
    $v = trim((string) ($_GET[$param] ?? ''));
    if ($v !== '') {
        $where[] = "{$col} = ?";
        $types .= 's';
        $values[] = $v;
    }
}
if (trim((string) ($_GET['due'] ?? '')) === 'today') {
    $where[] = 'DATE(next_follow_up_at) = CURDATE()';
} elseif (trim((string) ($_GET['due'] ?? '')) === 'overdue') {
    $where[] = 'next_follow_up_at < NOW() AND status IN ' . lead_crm_sql_in_list(lead_crm_open_statuses());
} elseif (trim((string) ($_GET['due'] ?? '')) === 'first_contact') {
    $where[] = lead_crm_pending_first_contact_condition('');
} elseif (trim((string) ($_GET['due'] ?? '')) === 'followup_today') {
    $where[] = lead_crm_pending_followup_today_condition('');
} elseif (trim((string) ($_GET['due'] ?? '')) === 'tomorrow') {
    $where[] = lead_crm_scheduled_followup_condition('', 'tomorrow');
}
$leads = lead_crm_prepared_all($conn, 'SELECT id, reference_no, name, mobile, email, course, state, city, status, next_follow_up_at, priority, created_at FROM seo_leads WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC LIMIT 300', $types, $values);

counsellor_layout_top('Leads', $c);
?>
<form method="get" class="card app-card mb-3"><div class="card-body row align-items-end">
    <div class="col-md-3 mb-2"><label class="small">Search</label><input name="q" class="form-control form-control-sm" value="<?= counsellor_h($q) ?>"></div>
    <div class="col-md-2 mb-2"><label class="small">Status</label><select name="status" class="form-control form-control-sm"><option value="">All</option><?php foreach (lead_crm_statuses() as $v => $l): ?><option value="<?= counsellor_h($v) ?>"<?= $status === $v ? ' selected' : '' ?>><?= counsellor_h($l) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2 mb-2"><label class="small">Due</label><select name="due" class="form-control form-control-sm"><option value="">All</option><option value="first_contact"<?= (string) ($_GET['due'] ?? '') === 'first_contact' ? ' selected' : '' ?>>First contact</option><option value="followup_today"<?= (string) ($_GET['due'] ?? '') === 'followup_today' ? ' selected' : '' ?>>Follow-up waiting today</option><option value="today"<?= (string) ($_GET['due'] ?? '') === 'today' ? ' selected' : '' ?>>All due today</option><option value="tomorrow"<?= (string) ($_GET['due'] ?? '') === 'tomorrow' ? ' selected' : '' ?>>Tomorrow</option><option value="overdue"<?= (string) ($_GET['due'] ?? '') === 'overdue' ? ' selected' : '' ?>>Overdue</option></select></div>
    <div class="col-md-2 mb-2"><label class="small">Course</label><input name="course" class="form-control form-control-sm" value="<?= counsellor_h((string) ($_GET['course'] ?? '')) ?>"></div>
    <div class="col-md-2 mb-2"><label class="small">City</label><input name="city" class="form-control form-control-sm" value="<?= counsellor_h((string) ($_GET['city'] ?? '')) ?>"></div>
    <div class="col-md-1 mb-2"><button class="btn btn-primary btn-sm" type="submit">Filter</button></div>
</div></form>
<div class="card app-card"><div class="card-body">
<?php foreach ($leads as $l): ?>
    <?php $wa = 'https://wa.me/91' . preg_replace('/\D+/', '', (string) $l['mobile']) . '?text=' . rawurlencode('Regarding your enquiry for ' . (string) $l['course']); ?>
    <div class="lead-row">
        <div class="d-flex justify-content-between flex-wrap" style="gap:8px;">
            <div><strong><?= counsellor_h((string) $l['name']) ?></strong><div class="small text-muted">#<?= (int) $l['id'] ?> <?= counsellor_h((string) ($l['reference_no'] ?? '')) ?></div></div>
            <span class="badge badge-light border status-badge"><?= counsellor_h(lead_crm_status_label((string) $l['status'])) ?></span>
        </div>
        <div class="small"><?= counsellor_h((string) $l['mobile']) ?> · <?= counsellor_h((string) $l['course']) ?> · <?= counsellor_h((string) $l['state']) ?><?= !empty($l['city']) ? ', ' . counsellor_h((string) $l['city']) : '' ?></div>
        <div class="small text-muted">Assigned <?= counsellor_h((string) $l['created_at']) ?> · Follow-up <?= counsellor_h((string) ($l['next_follow_up_at'] ?? 'None')) ?> · Priority <?= counsellor_h((string) ($l['priority'] ?? 'normal')) ?></div>
        <a class="btn btn-outline-primary btn-sm mt-2" href="<?= counsellor_h(counsellor_base_path()) ?>/lead.php?id=<?= (int) $l['id'] ?>">View/Update</a>
        <a class="btn btn-success btn-sm mt-2" href="<?= counsellor_h($wa) ?>" target="_blank" rel="noopener"><i class="fa fa-whatsapp"></i></a>
    </div>
<?php endforeach; ?>
<?php if (empty($leads)): ?><div class="text-muted">No assigned leads found.</div><?php endif; ?>
</div></div>
<?php counsellor_layout_bottom(); ?>
