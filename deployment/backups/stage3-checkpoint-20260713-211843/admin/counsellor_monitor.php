<?php
/**
 * Admin → Counsellor Management → Live Activity Monitor.
 *
 * Shows every counsellor's live work status and today's active/idle/total time,
 * session count, assigned leads and follow-ups completed today.
 * Admin-only (gated by admin/seo/includes/bootstrap.php). Read-only.
 */

declare(strict_types=1);

require_once __DIR__ . '/seo/includes/bootstrap.php';
require_once __DIR__ . '/../include/lead_counsellor_crm.php';
require_once __DIR__ . '/../include/counsellor_activity.php';

$pageTitle = 'Counsellor Live Monitor';
if (!$conn) {
    include __DIR__ . '/seo/includes/layout_top.php';
    echo '<div class="alert alert-danger">Database connection unavailable.</div>';
    include __DIR__ . '/seo/includes/layout_bottom.php';
    exit;
}

$crmReady = lead_crm_module_ready($conn);
$trackingReady = caf_tables_ready($conn);

// Reconcile stale sessions so the board is accurate when opened.
if ($trackingReady) {
    caf_sweep_stale($conn, null);
}

$todayIst = caf_today_ist();

$counsellors = [];
if ($crmReady) {
    $counsellors = lead_crm_prepared_all(
        $conn,
        "SELECT id, counsellor_code, full_name, status, mobile, email FROM counsellors ORDER BY full_name ASC",
        '',
        []
    );
}

// Assigned lead counts + follow-ups completed today, keyed by counsellor.
$leadCounts = [];
$followupToday = [];
if ($crmReady) {
    foreach (lead_crm_prepared_all($conn, "SELECT assigned_counsellor_id cid, COUNT(*) c FROM seo_leads WHERE assigned_counsellor_id IS NOT NULL GROUP BY assigned_counsellor_id", '', []) as $r) {
        $leadCounts[(int) $r['cid']] = (int) $r['c'];
    }
    foreach (lead_crm_prepared_all($conn, "SELECT counsellor_id cid, COUNT(*) c FROM lead_activities WHERE counsellor_id IS NOT NULL AND DATE(created_at)=CURDATE() GROUP BY counsellor_id", '', []) as $r) {
        $followupToday[(int) $r['cid']] = (int) $r['c'];
    }
}

include __DIR__ . '/seo/includes/layout_top.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
    <h4 class="mb-0">Counsellor Live Monitor</h4>
    <div>
        <span class="text-muted small mr-2">Times shown in IST · <?= seo_admin_h(caf_utc_to_ist(caf_now_utc(), 'd M Y, h:i A')) ?></span>
        <a class="btn btn-outline-secondary btn-sm" href="<?= seo_admin_h($admin_base) ?>/counsellors.php">Manage</a>
        <a class="btn btn-outline-primary btn-sm" href="<?= seo_admin_h($admin_base) ?>/counsellor_monitor.php">Refresh</a>
    </div>
</div>

<?php if (!$crmReady): ?>
    <div class="alert alert-warning">Counsellor CRM migration is pending.</div>
<?php endif; ?>
<?php if (!$trackingReady): ?>
    <div class="alert alert-info">Activity-tracking tables are not installed yet. Run <code>deployment/counsellor-activity-tracking-migration.sql</code> to enable live status and time metrics.</div>
<?php endif; ?>

<div class="table-responsive">
    <table class="table table-sm table-bordered align-middle bg-white">
        <thead class="thead-light">
            <tr>
                <th>Counsellor</th>
                <th>Account</th>
                <th>Work status</th>
                <th>First login</th>
                <th>Last activity</th>
                <th>Active today</th>
                <th>Idle today</th>
                <th>Total today</th>
                <th>Sessions</th>
                <th>Leads</th>
                <th>Actions today</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($counsellors as $c): ?>
            <?php
            $cid = (int) $c['id'];
            $summary = $trackingReady ? caf_daily_summary($conn, $cid, $todayIst) : null;
            $distinct = $trackingReady ? caf_daily_distinct($conn, $cid, $todayIst) : null;
            $status = $trackingReady ? caf_current_status($conn, $cid) : ['state' => 'logged_out', 'session' => null];
            $state = $status['state'];
            $sess = $status['session'];
            $openCount = $trackingReady ? caf_open_session_count($conn, $cid) : 0;
            $hasOverlap = $distinct ? (bool) $distinct['has_overlap'] : false;
            $lastActivity = $sess ? ($sess['last_active_at'] ?? $sess['last_heartbeat_at'] ?? '') : '';
            ?>
            <tr>
                <td>
                    <strong><?= seo_admin_h((string) $c['full_name']) ?></strong>
                    <div class="small text-muted"><code><?= seo_admin_h((string) $c['counsellor_code']) ?></code></div>
                </td>
                <td><span class="badge badge-<?= (string) $c['status'] === 'active' ? 'success' : 'secondary' ?>"><?= seo_admin_h((string) $c['status']) ?></span></td>
                <td>
                    <span class="badge badge-<?= seo_admin_h(caf_status_badge_class($state)) ?>"><?= seo_admin_h(caf_status_label($state)) ?></span>
                    <?php if ($openCount > 1): ?><span class="badge badge-danger" title="Open on <?= (int) $openCount ?> devices/sessions — daily totals below are de-duplicated (interval union)">×<?= (int) $openCount ?></span><?php endif; ?>
                    <?php if ($hasOverlap): ?><span class="badge badge-warning" title="Concurrent active time detected today (<?= seo_admin_h(caf_fmt_hms((int) $distinct['overlap_active'])) ?> overlap). Distinct time shown.">overlap</span><?php endif; ?>
                </td>
                <td class="small"><?= $summary && $summary['first_login_utc'] ? seo_admin_h(caf_utc_to_ist((string) $summary['first_login_utc'], 'h:i A')) : '<span class="text-muted">—</span>' ?></td>
                <td class="small"><?= $lastActivity ? seo_admin_h(caf_utc_to_ist((string) $lastActivity, 'h:i A')) : '<span class="text-muted">—</span>' ?></td>
                <td class="text-success" title="Distinct active time (overlapping devices counted once)"><?= $distinct ? seo_admin_h(caf_fmt_hms((int) $distinct['distinct_active'])) : '—' ?></td>
                <td class="text-warning"><?= $distinct ? seo_admin_h(caf_fmt_hms((int) $distinct['distinct_idle'])) : '—' ?></td>
                <td><?= $distinct ? seo_admin_h(caf_fmt_hms((int) $distinct['distinct_session'])) : '—' ?></td>
                <td><?= $summary ? (int) $summary['session_count'] : 0 ?></td>
                <td><?= (int) ($leadCounts[$cid] ?? 0) ?></td>
                <td><?= (int) ($followupToday[$cid] ?? 0) ?></td>
                <td><a class="btn btn-outline-primary btn-sm" href="<?= seo_admin_h($admin_base) ?>/counsellor_activity.php?id=<?= $cid ?>">Activity</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($counsellors)): ?>
            <tr><td colspan="12" class="text-center text