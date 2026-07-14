<?php
declare(strict_types=1);

require_once __DIR__ . '/seo/includes/bootstrap.php';
require_once __DIR__ . '/../include/lead_counsellor_crm.php';
require_once __DIR__ . '/../include/counsellor_activity.php';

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

// ---- Today's activity (reuses the Stage-2 tracking backend, read-only) ----
$trackingReady = caf_tables_ready($conn);
$act = null;
if ($trackingReady) {
    caf_sweep_stale($conn, $id); // reconcile this counsellor's stale sessions first
    $todayIst = caf_today_ist();
    $st = caf_current_status($conn, $id);
    $dist = caf_daily_distinct($conn, $id, $todayIst);
    $sum = caf_daily_summary($conn, $id, $todayIst);
    $sess = $st['session'] ?? null;
    $act = [
        'state' => (string) $st['state'],
        'first_login' => $sum['first_login_utc'] ?? null,
        'last_logout' => $sum['last_logout_utc'] ?? null,
        'last_heartbeat' => $sess['last_heartbeat_at'] ?? null,
        'last_active' => $sess['last_active_at'] ?? null,
        'device' => $sess['device_label'] ?? '',
        'ip' => $sess['ip_address'] ?? '',
        'active' => (int) $dist['distinct_active'],
        'idle' => (int) $dist['distinct_idle'],
        'total' => (int) $dist['distinct_session'],
        'sum_active' => (int) $dist['sum_active'],
        'overlap' => (int) $dist['overlap_active'],
        'has_overlap' => (bool) $dist['has_overlap'],
        'sessions' => (int) $sum['session_count'],
        'open' => (int) ($sum['open_sessions'] ?? 0),
    ];
}
// Last known activity (most recent session, ANY date) — display only, never
// mixed into today's totals.
$lastSession = $trackingReady ? caf_last_session($conn, $id) : null;
$lastKnownUtc = caf_last_known_utc($lastSession);
$lastSessionEndUtc = $lastSession ? (string) ($lastSession['logout_at'] ?? $lastSession['ended_at'] ?? '') : '';
$hasActivityToday = $act && ((int) $act['sessions'] > 0 || (int) $act['total'] > 0 || $act['first_login']);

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

<?php
// Status badge helpers (text + colour, never colour-only).
$stMap = ['active' => ['success', 'Active'], 'idle' => ['warning', 'Idle'], 'offline' => ['secondary', 'Offline'], 'logged_out' => ['light', 'Logged out']];
$accountDisabled = (string) ($c['status'] ?? 'active') !== 'active';
?>
<div class="card mb-3">
    <div class="card-header py-2 d-flex justify-content-between align-items-center flex-wrap">
        <span><i class="fas fa-chart-line"></i> Today's Activity <span class="text-muted small">(IST · dashboard interaction only)</span></span>
        <div>
            <a class="btn btn-outline-primary btn-sm" href="<?= seo_admin_h($admin_base) ?>/counsellor_activity.php?id=<?= $id ?>">View Full Activity</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= seo_admin_h($admin_base) ?>/counsellor_activity.php?id=<?= $id ?>#sessions">Session History</a>
            <?php if ($trackingReady): ?><a class="btn btn-outline-secondary btn-sm" href="<?= seo_admin_h($admin_base) ?>/counsellor_activity.php?id=<?= $id ?>&amp;export=csv">Export CSV</a><?php endif; ?>
        </div>
    </div>
    <div class="card-body">
        <?php if (!$trackingReady): ?>
            <div class="alert alert-info mb-0">Activity-tracking tables are not installed yet.</div>
        <?php else: ?>
            <div class="d-flex align-items-center mb-2" style="gap:10px;flex-wrap:wrap;">
                <?php if ($accountDisabled): ?>
                    <span class="badge badge-danger" style="font-size:.85rem;">Account disabled</span>
                <?php else: $sb = $stMap[$act['state']] ?? ['secondary', ucfirst($act['state'])]; ?>
                    <span class="badge badge-<?= seo_admin_h($sb[0]) ?>" style="font-size:.85rem;"><?= seo_admin_h($sb[1]) ?></span>
                <?php endif; ?>
                <?php if ($act['open'] > 1): ?><span class="badge badge-danger" title="Open on multiple devices">×<?= (int) $act['open'] ?> devices</span><?php endif; ?>
                <?php if ($act['has_overlap']): ?><span class="badge badge-warning" title="Concurrent active time counted once">overlap <?= seo_admin_h(caf_fmt_hms($act['overlap'])) ?></span><?php endif; ?>
            </div>
            <div class="row">
                <div class="col-6 col-md-3 col-lg-2 mb-2"><small class="text-muted">Dashboard Active Time</small><h5 class="text-success mb-0"><?= seo_admin_h(caf_fmt_hms($act['active'])) ?></h5></div>
                <div class="col-6 col-md-3 col-lg-2 mb-2"><small class="text-muted">Idle Time</small><h5 class="text-warning mb-0"><?= seo_admin_h(caf_fmt_hms($act['idle'])) ?></h5></div>
                <div class="col-6 col-md-3 col-lg-2 mb-2"><small class="text-muted">Session Time (active+idle)</small><h5 class="mb-0"><?= seo_admin_h(caf_fmt_hms($act['total'])) ?></h5></div>
                <div class="col-6 col-md-3 col-lg-2 mb-2"><small class="text-muted">Sessions today</small><h5 class="mb-0"><?= (int) $act['sessions'] ?></h5></div>
                <div class="col-6 col-md-3 col-lg-2 mb-2"><small class="text-muted">First login today</small><h5 class="mb-0" style="font-size:1rem;"><?= $act['first_login'] ? seo_admin_h(caf_utc_to_ist((string) $act['first_login'], 'h:i A')) : '<span class="text-muted" style="font-size:.85rem;">No login today</span>' ?></h5></div>
                <div class="col-6 col-md-3 col-lg-2 mb-2"><small class="text-muted">Last logout today</small><h5 class="mb-0" style="font-size:1rem;"><?= $act['last_logout'] ? seo_admin_h(caf_utc_to_ist((string) $act['last_logout'], 'h:i A')) : '<span class="text-muted" style="font-size:.85rem;">No sessions today</span>' ?></h5></div>
            </div>
            <?php if (!$hasActivityToday && $lastKnownUtc): ?>
                <div class="alert alert-secondary py-2 mb-2 small"><i class="fas fa-clock-rotate-left"></i> No login today. Last session
                    <?= $lastSessionEndUtc !== '' ? 'ended ' . seo_admin_h(caf_utc_to_ist($lastSessionEndUtc, 'd M Y, h:i A')) : 'was ' . seo_admin_h(caf_utc_to_ist((string) $lastKnownUtc, 'd M Y, h:i A')) ?> IST.</div>
            <?php endif; ?>
            <div class="row small text-muted">
                <div class="col-6 col-md-3 mb-1">Last activity today: <b class="text-dark"><?= $act['last_active'] ? seo_admin_h(caf_utc_to_ist((string) $act['last_active'], 'h:i:s A')) : 'No activity today' ?></b></div>
                <div class="col-6 col-md-3 mb-1">Last known activity: <b class="text-dark"><?= $lastKnownUtc ? seo_admin_h(caf_utc_to_ist((string) $lastKnownUtc, 'd M Y, h:i A')) : 'None on record' ?></b></div>
                <div class="col-6 col-md-3 mb-1">Last heartbeat today: <b class="text-dark"><?= $act['last_heartbeat'] ? seo_admin_h(caf_utc_to_ist((string) $act['last_heartbeat'], 'h:i:s A')) : 'No activity today' ?></b></div>
                <div class="col-6 col-md-3 mb-1">Current device / IP: <b class="text-dark"><?= $act['device'] !== '' ? seo_admin_h((string) $act['device']) : '—' ?><?= $act['ip'] !== '' ? ' · ' . seo_admin_h((string) $act['ip']) : '' ?></b></div>
            </div>
            <div class="small text-muted mt-1"><i class="fas fa-info-circle"></i> Today's figures cover <?= seo_admin_h(caf_utc_to_ist(caf_now_utc(), 'd M Y')) ?> (IST) only. Dashboard Active Time measures interaction with the counsellor dashboard only — not total employee working time (phone calls and off-dashboard work are excluded). Overlapping devices are counted once (distinct); per-session sum today: <?= seo_admin_h(caf_fmt_hms($act['sum_active'])) ?>.</div>
        <?php endif; ?>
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
