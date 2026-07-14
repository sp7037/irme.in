<?php
declare(strict_types=1);

require_once __DIR__ . '/includes.php';

if (!$conn) {
    counsellor_layout_top('My Activity');
    echo '<div class="c-alert c-alert-danger">Database unavailable.</div>';
    counsellor_layout_bottom();
    exit;
}
counsellor_require_ready($conn);
$c = counsellor_require_login($conn);
$cid = (int) $c['id'];
$base = counsellor_base_path();

$trackingReady = caf_tables_ready($conn);
$today = caf_today_ist();
$st = $trackingReady ? caf_current_status($conn, $cid) : ['state' => 'logged_out', 'session' => null];
$dist = $trackingReady ? caf_daily_distinct($conn, $cid, $today) : ['distinct_active' => 0, 'distinct_idle' => 0, 'distinct_session' => 0, 'has_overlap' => false, 'overlap_active' => 0];
$sum = $trackingReady ? caf_daily_summary($conn, $cid, $today) : ['first_login_utc' => null, 'session_count' => 0];

// Recent sessions (last 7 IST days), own device labels only — no IP, no hashes.
$from = date('Y-m-d', strtotime($today . ' -6 days'));
$sessData = $trackingReady ? caf_list_sessions($conn, $cid, $from, $today, 25, 0) : ['rows' => [], 'total' => 0];

$state = $st['state'];
$stateLabel = caf_status_label($state);
$badgeClass = 'caf-' . ($state === 'active' ? 'active' : ($state === 'idle' ? 'idle' : 'offline'));

counsellor_layout_top('My Activity', $c, 'activity');
?>
<div class="c-flex c-between c-mb-3" style="flex-wrap:wrap;gap:8px;">
    <div>
        <h2 style="margin:0;font-size:1.15rem;">My Activity</h2>
        <div class="c-muted c-small">Your own dashboard activity for today (<?= cw_h(date('d M Y', strtotime($today))) ?>), shown in IST.</div>
    </div>
    <span class="caf-badge <?= cw_h($badgeClass) ?>" style="align-self:center;"><?= cw_h($stateLabel) ?></span>
</div>

<?php if (!$trackingReady): ?>
    <div class="c-alert c-alert-info">Activity tracking is not enabled yet.</div>
<?php endif; ?>

<div class="c-kpi-grid c-mb-3">
    <div class="c-kpi is-success"><span class="c-kpi-label"><i class="fa fa-bolt" aria-hidden="true"></i> Active today</span><span class="c-kpi-value" id="caf-active-time-2"><?= cw_h(caf_fmt_hms((int) $dist['distinct_active'])) ?></span></div>
    <div class="c-kpi is-warning"><span class="c-kpi-label"><i class="fa fa-hourglass-half" aria-hidden="true"></i> Idle today</span><span class="c-kpi-value"><?= cw_h(caf_fmt_hms((int) $dist['distinct_idle'])) ?></span></div>
    <div class="c-kpi"><span class="c-kpi-label"><i class="fa fa-clock" aria-hidden="true"></i> Total logged-in</span><span class="c-kpi-value"><?= cw_h(caf_fmt_hms((int) $dist['distinct_session'])) ?></span></div>
    <div class="c-kpi is-primary"><span class="c-kpi-label"><i class="fa fa-right-to-bracket" aria-hidden="true"></i> Sessions today</span><span class="c-kpi-value"><?= (int) $sum['session_count'] ?></span></div>
    <div class="c-kpi"><span class="c-kpi-label"><i class="fa fa-door-open" aria-hidden="true"></i> First login</span><span class="c-kpi-value" style="font-size:1.05rem;"><?= !empty($sum['first_login_utc']) ? cw_h(caf_utc_to_ist((string) $sum['first_login_utc'], 'h:i A')) : '—' ?></span></div>
    <div class="c-kpi"><span class="c-kpi-label"><i class="fa fa-rotate" aria-hidden="true"></i> Last sync</span><span class="c-kpi-value" style="font-size:1.05rem;"><?= cw_h(caf_utc_to_ist(caf_now_utc(), 'h:i A')) ?></span></div>
</div>

<?php if (!empty($dist['has_overlap'])): ?>
    <div class="c-alert c-alert-info c-mb-3"><i class="fa fa-circle-info" aria-hidden="true"></i> You were active on more than one device at the same time today. Overlapping time is counted once (<?= cw_h(caf_fmt_hms((int) $dist['overlap_active'])) ?> overlap).</div>
<?php endif; ?>

<div class="c-alert c-alert-info c-mb-3 c-small">
    <i class="fa fa-circle-info" aria-hidden="true"></i> <b>Dashboard-active time</b> measures interaction with this counsellor dashboard only. It does not include phone calls or approved work done away from this page.
</div>

<div class="c-card">
    <div class="c-card-head"><h2><i class="fa fa-list" aria-hidden="true"></i> Recent login sessions</h2></div>
    <div class="table-responsive">
        <table class="c-table">
            <thead><tr><th>Login (IST)</th><th>Ended</th><th>Active</th><th>Idle</th><th>Device</th></tr></thead>
            <tbody>
            <?php if (empty($sessData['rows'])): ?>
                <tr><td colspan="5"><?php cw_render_empty('No sessions recorded in the last 7 days.', 'fa-clock'); ?></td></tr>
            <?php else: ?>
                <?php foreach ($sessData['rows'] as $s): ?>
                    <tr>
                        <td class="c-small"><?= cw_h(caf_utc_to_ist((string) $s['login_at'], 'd M, h:i A')) ?></td>
                        <td class="c-small"><?= $s['ended_at'] ? cw_h(caf_utc_to_ist((string) ($s['logout_at'] ?? $s['ended_at']), 'h:i A')) : '<span class="c-pill s-progress">open</span>' ?></td>
                        <td class="c-small text-success"><?= cw_h(caf_fmt_hms((int) $s['total_active_seconds'])) ?></td>
                        <td class="c-small"><?= cw_h(caf_fmt_hms((int) $s['total_idle_seconds'])) ?></td>
                        <td class="c-small c-muted"><?= cw_h((string) ($s['device_label'] ?? '')) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php counsellor_layout_bottom(); ?>
