<?php
declare(strict_types=1);

require_once __DIR__ . '/seo/includes/bootstrap.php';
require_once __DIR__ . '/../include/lead_counsellor_crm.php';

$pageTitle = 'Counsellor';
$id = (int) ($_GET['id'] ?? 0);
$crmReady = $conn ? lead_crm_module_ready($conn) : false;
if (!$conn || !$crmReady || $id < 1) {
    include __DIR__ . '/seo/includes/layout_top.php';
    echo '<div class="alert alert-warning">Counsellor unavailable or migration pending.</div>';
    include __DIR__ . '/seo/includes/layout_bottom.php';
    exit;
}
$c = lead_crm_get_counsellor($conn, $id);
if (!$c) {
    header('Location: ' . $admin_base . '/counsellors.php', true, 302);
    exit;
}

$task = trim((string) ($_GET['task'] ?? ''));
$leadWhere = 'assigned_counsellor_id = ?';
if ($task === 'first_contact') {
    $leadWhere .= ' AND ' . lead_crm_pending_first_contact_condition('');
} elseif ($task === 'followup_today') {
    $leadWhere .= ' AND ' . lead_crm_pending_followup_today_condition('');
}

$leads = lead_crm_prepared_all($conn, "SELECT id, reference_no, name, mobile, course, state, city, status, next_follow_up_at, converted_value, created_at FROM seo_leads WHERE {$leadWhere} ORDER BY created_at DESC LIMIT 200", 'i', [$id]);
$stats = lead_crm_prepared_all($conn, "SELECT COUNT(*) total,
    SUM(status='converted') converted,
    SUM(" . lead_crm_pending_first_contact_condition('') . ") pending_first_contact,
    SUM(" . lead_crm_pending_followup_today_condition('') . ") pending_followup_today,
    SUM(next_follow_up_at < NOW() AND status IN " . lead_crm_sql_in_list(lead_crm_open_statuses()) . ") overdue,
    COALESCE(SUM(CASE WHEN status='converted' THEN converted_value ELSE 0 END),0) value
    FROM seo_leads WHERE assigned_counsellor_id = ?", 'i', [$id])[0] ?? [];

include __DIR__ . '/seo/includes/layout_top.php';
?>
<div class="d-flex justify-content-between mb-3">
    <h4><?= seo_admin_h((string) $c['full_name']) ?></h4>
    <div><a class="btn btn-outline-secondary btn-sm" href="<?= seo_admin_h($admin_base) ?>/counsellors.php">Back</a> <a class="btn btn-primary btn-sm" href="<?= seo_admin_h($admin_base) ?>/counsellor_edit.php?id=<?= $id ?>">Edit</a></div>
</div>

<div class="row mb-3">
    <div class="col-md-4 mb-2">
        <div class="card"><div class="card-body">
            <small class="text-muted">Code</small>
            <h5><?= seo_admin_h((string) $c['counsellor_code']) ?></h5>
            <div><?= seo_admin_h((string) $c['mobile']) ?></div>
            <div class="small text-break"><?= seo_admin_h((string) $c['email']) ?></div>
        </div></div>
    </div>
    <div class="col-md-8 mb-2">
        <div class="card"><div class="card-body row">
            <div class="col-6 col-md-2"><small>Total</small><h5><?= (int) ($stats['total'] ?? 0) ?></h5></div>
            <div class="col-6 col-md-2"><small>First contact</small><h5><a class="text-danger" href="<?= seo_admin_h($admin_base) ?>/counsellor_view.php?id=<?= $id ?>&task=first_contact"><?= (int) ($stats['pending_first_contact'] ?? 0) ?></a></h5></div>
            <div class="col-6 col-md-2"><small>Follow-up today</small><h5><a class="text-danger" href="<?= seo_admin_h($admin_base) ?>/counsellor_view.php?id=<?= $id ?>&task=followup_today"><?= (int) ($stats['pending_followup_today'] ?? 0) ?></a></h5></div>
            <div class="col-6 col-md-2"><small>Overdue</small><h5><?= (int) ($stats['overdue'] ?? 0) ?></h5></div>
            <div class="col-6 col-md-2"><small>Converted</small><h5><?= (int) ($stats['converted'] ?? 0) ?></h5></div>
            <div class="col-6 col-md-2"><small>Value</small><h5>Rs <?= seo_admin_h(number_format((float) ($stats['value'] ?? 0), 0)) ?></h5></div>
        </div></div>
    </div>
</div>

<div class="card">
    <div class="card-header py-2 d-flex justify-content-between align-items-center">
        <span><?= $task === 'first_contact' ? 'First Contact Pending' : ($task === 'followup_today' ? 'Follow-ups Waiting Today' : 'Assigned Leads') ?></span>
        <?php if ($task !== ''): ?><a class="btn btn-outline-secondary btn-sm" href="<?= seo_admin_h($admin_base) ?>/counsellor_view.php?id=<?= $id ?>">Show all assigned</a><?php endif; ?>
    </div>
    <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Lead</th><th>Mobile</th><th>Course</th><th>Location</th><th>Status</th><th>Follow-up</th><th></th></tr></thead><tbody>
    <?php foreach ($leads as $l): ?>
        <tr>
            <td><?= seo_admin_h((string) $l['name']) ?><div class="small text-muted">#<?= (int) $l['id'] ?> <?= seo_admin_h((string) ($l['reference_no'] ?? '')) ?></div></td>
            <td><?= seo_admin_h((string) $l['mobile']) ?></td>
            <td><?= seo_admin_h((string) $l['course']) ?></td>
            <td><?= seo_admin_h((string) $l['state']) ?><?= !empty($l['city']) ? ', ' . seo_admin_h((string) $l['city']) : '' ?></td>
            <td><?= seo_admin_h(lead_crm_status_label((string) $l['status'])) ?></td>
            <td><?= seo_admin_h((string) ($l['next_follow_up_at'] ?? '')) ?></td>
            <td><a class="btn btn-outline-primary btn-sm" href="<?= seo_admin_h($admin_base) ?>/seo_lead_view.php?id=<?= (int) $l['id'] ?>">View</a></td>
        </tr>
    <?php endforeach; ?>
    <?php if (empty($leads)): ?><tr><td colspan="7" class="text-center text-muted">No assigned leads.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php include __DIR__ . '/seo/includes/layout_bottom.php'; ?>
