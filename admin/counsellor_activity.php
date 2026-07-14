<?php
/**
 * Admin → Counsellor Activity detail.
 *
 * Date-range session history for one counsellor: login/logout, ended reason,
 * active/idle/total durations, device + IP, and a per-session active/idle
 * timeline. Supports pagination and CSV export. Admin-only.
 */

declare(strict_types=1);

require_once __DIR__ . '/seo/includes/bootstrap.php';
require_once __DIR__ . '/../include/lead_counsellor_crm.php';
require_once __DIR__ . '/../include/counsellor_activity.php';

$pageTitle = 'Counsellor Activity';
$id = (int) ($_GET['id'] ?? 0);

if (!$conn) {
    include __DIR__ . '/seo/includes/layout_top.php';
    echo '<div class="alert alert-danger">Database connection unavailable.</div>';
    include __DIR__ . '/seo/includes/layout_bottom.php';
    exit;
}
$trackingReady = caf_tables_ready($conn);
$c = $id > 0 ? lead_crm_get_counsellor($conn, $id) : null;
if (!$c) {
    // No (or invalid) counsellor selected — show a picker instead of an error.
    $pickList = lead_crm_prepared_all($conn, "SELECT id, counsellor_code, full_name, status FROM counsellors ORDER BY full_name ASC", '', []);
    include __DIR__ . '/seo/includes/layout_top.php';
    echo '<div class="d-flex justify-content-between align-items-center mb-3"><h4 class="mb-0">Activity Reports</h4><a class="btn btn-outline-secondary btn-sm" href="' . seo_admin_h($admin_base) . '/counsellor_monitor.php">Live Monitor</a></div>';
    if ($id > 0) { echo '<div class="alert alert-warning">Counsellor not found.</div>'; }
    echo '<div class="card"><div class="card-header py-2">Select a counsellor</div><div class="list-group list-group-flush">';
    foreach ($pickList as $pc) {
        echo '<a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="' . seo_admin_h($admin_base) . '/counsellor_activity.php?id=' . (int) $pc['id'] . '">'
            . '<span><strong>' . seo_admin_h((string) $pc['full_name']) . '</strong> <code class="small">' . seo_admin_h((string) $pc['counsellor_code']) . '</code></span>'
            . '<span class="badge badge-' . ((string) $pc['status'] === 'active' ? 'success' : 'secondary') . '">' . seo_admin_h((string) $pc['status']) . '</span></a>';
    }
    if (empty($pickList)) { echo '<div class="list-group-item text-muted">No counsellors found.</div>'; }
    echo '</div></div>';
    include __DIR__ . '/seo/includes/layout_bottom.php';
    exit;
}

// Reconcile stale sessions for this counsellor before reporting.
if ($trackingReady) {
    caf_sweep_stale($conn, $id);
}

// Date range (IST). Default: last 7 days.
$today = caf_today_ist();
$from = trim((string) ($_GET['from'] ?? ''));
$to = trim((string) ($_GET['to'] ?? ''));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $from = date('Y-m-d', strtotime($today . ' -6 days'));
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $to = $today;
}
if ($from > $to) { $tmp = $from; $from = $to; $to = $tmp; }

$perPage = 25;
$page = max(1, (int) ($_GET['p'] ?? 1));
$offset = ($page - 1) * $perPage;

$data = $trackingReady ? caf_list_sessions($conn, $id, $from, $to, $perPage, $offset) : ['rows' => [], 'total' => 0];
$sessions = $data['rows'];
$total = $data['total'];
$totalPages = max(1, (int) ceil($total / $perPage));

// CSV export (all matching sessions, not just current page).
if (isset($_GET['export']) && $_GET['export'] === 'csv' && $trackingReady) {
    $all = caf_list_sessions($conn, $id, $from, $to, 100, 0);
    $rows = $all['rows'];
    // page through the rest if more than 100
    $fetched = count($rows);
    $off = 100;
    while ($fetched < $all['total'] && $off < 100000) {
        $more = caf_list_sessions($conn, $id, $from, $to, 100, $off);
        if (empty($more['rows'])) break;
        $rows = array_merge($rows, $more['rows']);
        $fetched += count($more['rows']);
        $off += 100;
    }
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename=counsellor_' . $id . '_activity_' . $from . '_to_' . $to . '.csv');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['session_id', 'login_ist', 'logout_ist', 'ended_reason', 'current_state', 'active', 'idle', 'total', 'device', 'ip']);
    foreach ($rows as $s) {
        fputcsv($out, [
            lead_crm_csv_cell((string) $s['id']),
            lead_crm_csv_cell(caf_utc_to_ist((string) $s['login_at'], 'Y-m-d H:i:s')),
            lead_crm_csv_cell(caf_utc_to_ist((string) ($s['logout_at'] ?? $s['ended_at'] ?? ''), 'Y-m-d H:i:s')),
            lead_crm_csv_cell((string) ($s['ended_reason'] ?? '')),
            lead_crm_csv_cell((string) $s['current_state']),
            lead_crm_csv_cell(caf_fmt_hms((int) $s['total_active_seconds'])),
            lead_crm_csv_cell(caf_fmt_hms((int) $s['total_idle_seconds'])),
            lead_crm_csv_cell(caf_fmt_hms((int) $s['total_session_seconds'])),
            lead_crm_csv_cell((string) ($s['device_label'] ?? '')),
            lead_crm_csv_cell((string) ($s['ip_address'] ?? '')),
        ]);
    }
    fclose($out);
    exit;
}

// Range summary. Per IST day we use DISTINCT (interval-union) totals so
// simultaneous multi-device active time is counted once; summing across
// distinct days is safe (days do not overlap). We also track the naive sum
// and overlap so the report can warn about concurrency.
$rangeActive = 0; $rangeIdle = 0; $rangeTotal = 0; $rangeSumActive = 0; $rangeOverlap = 0;
if ($trackingReady) {
    $cur = strtotime($from);
    $end = strtotime($to);
    while ($cur <= $end) {
        $d = date('Y-m-d', $cur);
        $dd = caf_daily_distinct($conn, $id, $d);
        $rangeActive += (int) $dd['distinct_active'];
        $rangeIdle += (int) $dd['distinct_idle'];
        $rangeTotal += (int) $dd['distinct_session'];
        $rangeSumActive += (int) $dd['sum_active'];
        $rangeOverlap += (int) $dd['overlap_active'];
        $cur = strtotime($d . ' +1 day');
    }
}

$qs = 'id=' . $id . '&from=' . urlencode($from) . '&to=' . urlencode($to);

include __DIR__ . '/seo/includes/layout_top.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
    <div>
        <h4 class="mb-0"><?= seo_admin_h((string) $c['full_name']) ?> <span class="text-muted">· Activity</span></h4>
        <div class="small text-muted"><code><?= seo_admin_h((string) $c['counsellor_code']) ?></code> · times in IST</div>
    </div>
    <div>
        <a class="btn btn-outline-secondary btn-sm" href="<?= seo_admin_h($admin_base) ?>/counsellor_monitor.php">Live Monitor</a>
        <a class="btn btn-outline-secondary btn-sm" href="<?= seo_admin_h($admin_base) ?>/counsellor_view.php?id=<?= $id ?>">Leads</a>
        <?php if ($trackingReady && $total > 0): ?><a class="btn btn-outline-primary btn-sm" href="<?= seo_admin_h($admin_base) ?>/counsellor_activity.php?<?= seo_admin_h($qs) ?>&export=csv">Export CSV</a><?php endif; ?>
    </div>
</div>

<?php if (!$trackingReady): ?>
    <div class="alert alert-info">Activity-tracking tables are not installed yet. Run <code>deployment/counsellor-activity-tracking-migration.sql</code>.</div>
<?php endif; ?>

<?php
// Quick-range links (IST calendar dates).
$istYesterday = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->modify('-1 day')->format('Y-m-d');
$istToday = caf_today_ist();
$ist7 = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->modify('-6 day')->format('Y-m-d');
$qLink = function (string $f, string $t) use ($admin_base, $id): string {
    return seo_admin_h($admin_base . '/counsellor_activity.php?id=' . $id . '&from=' . $f . '&to=' . $t);
};
?>
<form method="get" class="card mb-3"><div class="card-body form-inline">
    <input type="hidden" name="id" value="<?= $id ?>">
    <label class="mr-2">From</label><input type="date" name="from" value="<?= seo_admin_h($from) ?>" class="form-control form-control-sm mr-3">
    <label class="mr-2">To</label><input type="date" name="to" value="<?= seo_admin_h($to) ?>" class="form-control form-control-sm mr-3">
    <button class="btn btn-primary btn-sm mr-3">Apply</button>
    <span class="text-muted small mr-2">Quick:</span>
    <a class="btn btn-outline-secondary btn-sm mr-1" href="<?= $qLink($istToday, $istToday) ?>">Today</a>
    <a class="btn btn-outline-secondary btn-sm mr-1" href="<?= $qLink($istYesterday, $istYesterday) ?>">View Yesterday</a>
    <a class="btn btn-outline-secondary btn-sm" href="<?= $qLink($ist7, $istToday) ?>">Last 7 days</a>
</div></form>

<div class="row mb-3">
    <div class="col-6 col-md-3 mb-2"><div class="card"><div class="card-body py-2"><small class="text-muted">Active (range)</small><h5 class="text-success mb-0"><?= seo_admin_h(caf_fmt_hms($rangeActive)) ?></h5></div></div></div>
    <div class="col-6 col-md-3 mb-2"><div class="card"><div class="card-body py-2"><small class="text-muted">Idle (range)</small><h5 class="text-warning mb-0"><?= seo_admin_h(caf_fmt_hms($rangeIdle)) ?></h5></div></div></div>
    <div class="col-6 col-md-3 mb-2"><div class="card"><div class="card-body py-2"><small class="text-muted">Total (range)</small><h5 class="mb-0"><?= seo_admin_h(caf_fmt_hms($rangeTotal)) ?></h5></div></div></div>
    <div class="col-6 col-md-3 mb-2"><div class="card"><div class="card-body py-2"><small class="text-muted">Sessions</small><h5 class="mb-0"><?= (int) $total ?></h5></div></div></div>
</div>
<p class="small text-muted">Active/Idle/Total above are <strong>distinct</strong> time (overlapping devices counted once).
<?php if ($rangeOverlap > 0): ?>
    <span class="badge badge-warning">Concurrent devices</span> Sum of per-session active time is <?= seo_admin_h(caf_fmt_hms($rangeSumActive)) ?> (<?= seo_admin_h(caf_fmt_hms($rangeOverlap)) ?> overlap not double-counted).
<?php endif; ?>
</p>

<?php if ($trackingReady && empty($sessions)): ?>
    <div class="card"><div class="card-body text-center text-muted py-5">No sessions in this date range.</div></div>
<?php endif; ?>

<?php foreach ($sessions as $s): ?>
    <?php
    $sid = (int) $s['id'];
    $periods = caf_session_periods($conn, $sid);
    $stateBadge = caf_status_badge_class((string) $s['current_state']);
    ?>
    <div class="card mb-3">
        <div class="card-header py-2 d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <strong><?= seo_admin_h(caf_utc_to_ist((string) $s['login_at'], 'd M Y, h:i A')) ?></strong>
                <span class="text-muted">→ <?= $s['ended_at'] ? seo_admin_h(caf_utc_to_ist((string) ($s['logout_at'] ?? $s['ended_at']), 'h:i A')) : '<span class="badge badge-'.$stateBadge.'">open</span>' ?></span>
                <?php if (!empty($s['ended_reason'])): ?><span class="badge badge-light border ml-1"><?= seo_admin_h(str_replace('_', ' ', (string) $s['ended_reason'])) ?></span><?php endif; ?>
            </div>
            <div class="small text-muted">
                <?= seo_admin_h((string) ($s['device_label'] ?? '')) ?> · IP <?= seo_admin_h((string) ($s['ip_address'] ?? '')) ?>
            </div>
        </div>
        <div class="card-body py-2">
            <div class="row small mb-2">
                <div class="col-4 col-md-2"><span class="text-muted">Active</span><br><span class="text-success font-weight-bold"><?= seo_admin_h(caf_fmt_hms((int) $s['total_active_seconds'])) ?></span></div>
                <div class="col-4 col-md-2"><span class="text-muted">Idle</span><br><span class="text-warning font-weight-bold"><?= seo_admin_h(caf_fmt_hms((int) $s['total_idle_seconds'])) ?></span></div>
                <div class="col-4 col-md-2"><span class="text-muted">Total</span><br><span class="font-weight-bold"><?= seo_admin_h(caf_fmt_hms((int) $s['total_session_seconds'])) ?></span></div>
            </div>
            <?php if (!empty($periods)): ?>
                <div class="d-flex flex-wrap" style="gap:4px;">
                    <?php foreach ($periods as $p): ?>
                        <?php
                        $ps = (string) $p['state'];
                        $pc = $ps === 'active' ? '#16a34a' : ($ps === 'idle' ? '#f59e0b' : '#94a3b8');
                        $dur = $p['duration_seconds'] !== null ? (int) $p['duration_seconds'] : caf_utc_seconds((string) $p['started_at'], caf_now_utc());
                        $tip = ucfirst($ps) . ' · ' . caf_utc_to_ist((string) $p['started_at'], 'h:i:s A') . ' · ' . caf_fmt_hms($dur);
                        ?>
                        <span title="<?= seo_admin_h($tip) ?>" style="display:inline-block;height:14px;border-radius:3px;background:<?= $pc ?>;width:<?= max(6, min(120, (int) round($dur / 30))) ?>px;"></span>
                    <?php endforeach; ?>
                </div>
                <div class="small text-muted mt-1">Timeline: green = active, amber = idle, grey = offline. Hover a block for details.</div>
            <?php else: ?>
                <div class="small text-muted">No activity intervals recorded.</div>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>

<?php if ($totalPages > 1): ?>
    <nav class="d-flex justify-content-between">
        <a class="btn btn-outline-secondary btn-sm<?= $page <= 1 ? ' disabled' : '' ?>" href="<?= seo_admin_h($admin_base) ?>/counsellor_activity.php?<?= seo_admin_h($qs) ?>&p=<?= $page - 1 ?>">&laquo; Previous</a>
        <span class="small text-muted align-self-center">Page <?= $page ?> of <?= $totalPages ?></span>
        <a class="btn btn-outline-secondary btn-sm<?= $page >= $totalPages ? ' disabled' : '' ?>" href="<?= seo_admin_h($admin_base) ?>/counsellor_activity.php?<?= seo_admin_h($qs) ?>&p=<?= $page + 1 ?>">Next &raquo;</a>
    </nav>
<?php endif; ?>
<?php include __DIR__ . '/seo/includes/layout_bottom.php'; ?>
