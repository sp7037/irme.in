<?php
declare(strict_types=1);

require_once __DIR__ . '/seo/includes/bootstrap.php';
require_once __DIR__ . '/../include/lead_counsellor_crm.php';
require_once __DIR__ . '/../include/counsellor_activity.php';

$pageTitle = 'Counsellors';
if (!$conn) {
    include __DIR__ . '/seo/includes/layout_top.php';
    echo '<div class="alert alert-danger">Database connection unavailable.</div>';
    include __DIR__ . '/seo/includes/layout_bottom.php';
    exit;
}

$crmReady = lead_crm_module_ready($conn);
$csrf = lead_crm_admin_csrf();

if ($crmReady && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!lead_crm_admin_csrf_ok((string) ($_POST['csrf_token'] ?? ''))) {
        $_SESSION['counsellor_flash'] = ['type' => 'danger', 'msg' => 'Invalid security token.'];
        header('Location: ' . $admin_base . '/counsellors.php', true, 302);
        exit;
    }
    $id = (int) ($_POST['id'] ?? 0);
    $status = (string) ($_POST['status'] ?? '');
    if ($id > 0 && in_array($status, ['active', 'inactive'], true)) {
        $stmt = mysqli_prepare($conn, 'UPDATE counsellors SET status = ?, updated_at = NOW() WHERE id = ? LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'si', $status, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $_SESSION['counsellor_flash'] = ['type' => 'success', 'msg' => 'Counsellor status updated.'];
        }
    }
    header('Location: ' . $admin_base . '/counsellors.php', true, 302);
    exit;
}

$rows = [];
if ($crmReady) {
    $stmt = mysqli_prepare($conn, "SELECT c.*,
        COUNT(sl.id) AS total_active_leads,
        SUM(" . lead_crm_pending_first_contact_condition('sl') . ") AS pending_first_contact,
        SUM(" . lead_crm_pending_followup_today_condition('sl') . ") AS pending_followup_today,
        SUM(sl.next_follow_up_at < NOW() AND sl.status IN " . lead_crm_sql_in_list(lead_crm_open_statuses()) . ") AS overdue_followups,
        SUM(sl.status='converted') AS conversions,
        COALESCE(SUM(CASE WHEN sl.status='converted' THEN sl.converted_value ELSE 0 END),0) AS converted_value
        FROM counsellors c
        LEFT JOIN seo_leads sl ON sl.assigned_counsellor_id = c.id
        GROUP BY c.id
        ORDER BY c.created_at DESC");
    if ($stmt) {
        mysqli_stmt_execute($stmt);
        $rows = lead_crm_fetch_all($stmt);
        mysqli_stmt_close($stmt);
    }
}

// Reconcile stale sessions once (not per row) so the work-status column is accurate.
$trackingReady = caf_tables_ready($conn);
if ($trackingReady) { caf_sweep_stale($conn, null); }

/** Work-status badge (text + colour). */
function counsellors_work_badge(string $state, bool $disabled): string
{
    if ($disabled) { return '<span class="badge badge-danger">Disabled</span>'; }
    $map = ['active' => ['success', 'Active'], 'idle' => ['warning', 'Idle'], 'offline' => ['secondary', 'Offline'], 'logged_out' => ['light', 'Logged out']];
    $m = $map[$state] ?? ['secondary', ucfirst($state)];
    return '<span class="badge badge-' . $m[0] . ' border">' . seo_admin_h($m[1]) . '</span>';
}

include __DIR__ . '/seo/includes/layout_top.php';
?>
<?php if (!$crmReady): ?>
    <div class="alert alert-warning">Counsellor CRM migration is pending. Run <code>deployment/lead-counsellor-crm-migration.sql</code>, then reload this page.</div>
<?php endif; ?>

<?php if (!empty($_SESSION['counsellor_flash'])): ?>
    <?php $sf = $_SESSION['counsellor_flash']; unset($_SESSION['counsellor_flash']); ?>
    <div class="alert alert-<?= ($sf['type'] ?? '') === 'danger' ? 'danger' : 'success' ?>"><?= seo_admin_h((string) ($sf['msg'] ?? '')) ?></div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">Counsellors</h4>
    <div>
        <a class="btn btn-outline-primary btn-sm" href="<?= seo_admin_h($admin_base) ?>/counsellor_monitor.php"><i class="fa fa-signal"></i> Live Monitor</a>
        <a class="btn btn-primary btn-sm<?= $crmReady ? '' : ' disabled' ?>" href="<?= seo_admin_h($admin_base) ?>/counsellor_add.php"><i class="fa fa-plus"></i> Add Counsellor</a>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-sm table-bordered">
        <thead class="thead-light"><tr><th>Code</th><th>Name</th><th>Contact</th><th>Account</th><th>Work status</th><th>Active today</th><th>Sessions</th><th>Active leads</th><th>First contact</th><th>Follow-up today</th><th>Overdue</th><th>Conversions</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <?php
            $cwId = (int) $r['id'];
            $disabled = (string) $r['status'] !== 'active';
            $ws = $trackingReady ? caf_current_status($conn, $cwId) : ['state' => 'logged_out'];
            $wd = $trackingReady ? caf_daily_distinct($conn, $cwId) : ['distinct_active' => 0];
            $wsum = $trackingReady ? caf_daily_summary($conn, $cwId) : ['session_count' => 0];
            $wActiveToday = $trackingReady && ((int) ($wsum['session_count'] ?? 0) > 0 || (int) ($wd['distinct_active'] ?? 0) > 0);
            $wLastKnown = ($trackingReady && !$wActiveToday) ? caf_last_known_utc(caf_last_session($conn, $cwId)) : null;
            ?>
            <tr>
                <td><code><?= seo_admin_h((string) $r['counsellor_code']) ?></code></td>
                <td><strong><?= seo_admin_h((string) $r['full_name']) ?></strong><div class="small text-muted"><?= seo_admin_h((string) ($r['designation'] ?? '')) ?></div></td>
                <td><?= seo_admin_h((string) $r['mobile']) ?><div class="small text-break"><?= seo_admin_h((string) $r['email']) ?></div></td>
                <td><span class="badge badge-<?= (string) $r['status'] === 'active' ? 'success' : 'secondary' ?>"><?= seo_admin_h((string) $r['status']) ?></span></td>
                <td>
                    <?= $trackingReady ? counsellors_work_badge((string) $ws['state'], $disabled) : '<span class="text-muted small">n/a</span>' ?>
                    <?php if ($wLastKnown): ?><div class="small text-muted" title="Most recent session (any date)">Last seen <?= seo_admin_h(caf_utc_to_ist((string) $wLastKnown, 'd M, h:i A')) ?></div><?php endif; ?>
                </td>
                <td class="text-success"><?= $trackingReady ? ($wActiveToday ? seo_admin_h(caf_fmt_hms((int) $wd['distinct_active'])) : '<span class="text-muted">No login today</span>') : '—' ?></td>
                <td><?= $trackingReady ? ((int) $wsum['session_count'] > 0 ? (int) $wsum['session_count'] : '<span class="text-muted">0</span>') : 0 ?></td>
                <td><?= (int) ($r['total_active_leads'] ?? 0) ?></td>
                <td><a class="text-danger font-weight-bold" href="<?= seo_admin_h($admin_base) ?>/seo_leads.php?f_task=first_contact&f_counsellor=<?= (int) $r['id'] ?>"><?= (int) ($r['pending_first_contact'] ?? 0) ?></a></td>
                <td><a class="text-danger font-weight-bold" href="<?= seo_admin_h($admin_base) ?>/seo_leads.php?f_task=followup_today&f_counsellor=<?= (int) $r['id'] ?>"><?= (int) ($r['pending_followup_today'] ?? 0) ?></a></td>
                <td><?= (int) ($r['overdue_followups'] ?? 0) ?></td>
                <td><?= (int) ($r['conversions'] ?? 0) ?><div class="small text-success">₹<?= seo_admin_h(number_format((float) ($r['converted_value'] ?? 0), 0)) ?></div></td>
                <td>
                    <a class="btn btn-outline-primary btn-sm mb-1" href="<?= seo_admin_h($admin_base) ?>/counsellor_view.php?id=<?= (int) $r['id'] ?>">View</a>
                    <a class="btn btn-outline-info btn-sm mb-1" href="<?= seo_admin_h($admin_base) ?>/counsellor_activity.php?id=<?= (int) $r['id'] ?>">Activity</a>
                    <a class="btn btn-outline-secondary btn-sm mb-1" href="<?= seo_admin_h($admin_base) ?>/counsellor_edit.php?id=<?= (int) $r['id'] ?>">Edit</a>
                    <form method="post" class="d-inline">
                        <input type="hidden" name="csrf_token" value="<?= seo_admin_h($csrf) ?>">
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <input type="hidden" name="status" value="<?= (string) $r['status'] === 'active' ? 'inactive' : 'active' ?>">
                        <button class="btn btn-outline-<?= (string) $r['status'] === 'active' ? 'danger' : 'success' ?> btn-sm" type="submit"><?= (string) $r['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($rows)): ?><tr><td colspan="13" class="text-center text-muted">No counsellors yet.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/seo/includes/layout_bottom.php'; ?>
