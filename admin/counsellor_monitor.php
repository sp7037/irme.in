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
    <div class="d-flex align-items-center" style="gap:10px;flex-wrap:wrap;">
        <span class="text-muted small">IST · updated <b id="cm-updated"><?= seo_admin_h(caf_utc_to_ist(caf_now_utc(), 'h:i:s A')) ?></b></span>
        <label class="small mb-0" style="cursor:pointer;"><input type="checkbox" id="cm-auto" checked> Auto-refresh (60s)</label>
        <a class="btn btn-outline-secondary btn-sm" href="<?= seo_admin_h($admin_base) ?>/counsellors.php">Manage</a>
        <button type="button" id="cm-refresh" class="btn btn-outline-primary btn-sm"><i class="fa fa-sync"></i> Refresh</button>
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
                <th>First login today</th>
                <th>Last activity today</th>
                <th>Last known activity</th>
                <th>Active today</th>
                <th>Idle today</th>
                <th>Total today</th>
                <th>Sessions today</th>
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
            $hasActivityToday = $summary && ((int) $summary['session_count'] > 0 || !empty($summary['first_login_utc']));
            $lastKnownUtc = $trackingReady ? caf_last_known_utc(caf_last_session($conn, $cid)) : null;
            ?>
            <tr data-cid="<?= (int) $cid ?>">
                <td>
                    <strong><?= seo_admin_h((string) $c['full_name']) ?></strong>
                    <div class="small text-muted"><code><?= seo_admin_h((string) $c['counsellor_code']) ?></code></div>
                </td>
                <td><span class="badge badge-<?= (string) $c['status'] === 'active' ? 'success' : 'secondary' ?>"><?= seo_admin_h((string) $c['status']) ?></span></td>
                <td class="js-work">
                    <span class="badge badge-<?= seo_admin_h(caf_status_badge_class($state)) ?>"><?= seo_admin_h(caf_status_label($state)) ?></span>
                    <?php if ($openCount > 1): ?><span class="badge badge-danger" title="Open on <?= (int) $openCount ?> devices/sessions — daily totals below are de-duplicated (interval union)">×<?= (int) $openCount ?></span><?php endif; ?>
                    <?php if ($hasOverlap): ?><span class="badge badge-warning" title="Concurrent active time detected today (<?= seo_admin_h(caf_fmt_hms((int) $distinct['overlap_active'])) ?> overlap). Distinct time shown.">overlap</span><?php endif; ?>
                </td>
                <td class="small js-first"><?= $summary && $summary['first_login_utc'] ? seo_admin_h(caf_utc_to_ist((string) $summary['first_login_utc'], 'h:i A')) : '<span class="text-muted">No login today</span>' ?></td>
                <td class="small js-lastact"><?= $lastActivity ? seo_admin_h(caf_utc_to_ist((string) $lastActivity, 'h:i A')) : '<span class="text-muted">No activity today</span>' ?></td>
                <td class="small js-lastknown"><?= $lastKnownUtc ? seo_admin_h(caf_utc_to_ist((string) $lastKnownUtc, 'd M, h:i A')) : '<span class="text-muted">None</span>' ?></td>
                <td class="text-success js-active" title="Distinct active time (overlapping devices counted once)"><?= $distinct && ($hasActivityToday || (int) $distinct['distinct_active'] > 0) ? seo_admin_h(caf_fmt_hms((int) $distinct['distinct_active'])) : '<span class="text-muted">No login today</span>' ?></td>
                <td class="text-warning js-idle"><?= $distinct ? seo_admin_h(caf_fmt_hms((int) $distinct['distinct_idle'])) : '—' ?></td>
                <td class="js-total"><?= $distinct ? seo_admin_h(caf_fmt_hms((int) $distinct['distinct_session'])) : '—' ?></td>
                <td class="js-sessions"><?= $summary && (int) $summary['session_count'] > 0 ? (int) $summary['session_count'] : '<span class="text-muted">No sessions today</span>' ?></td>
                <td><?= (int) ($leadCounts[$cid] ?? 0) ?></td>
                <td><?= (int) ($followupToday[$cid] ?? 0) ?></td>
                <td><a class="btn btn-outline-primary btn-sm" href="<?= seo_admin_h($admin_base) ?>/counsellor_activity.php?id=<?= $cid ?>">Activity</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($counsellors)): ?>
            <tr><td colspan="12" class="text-center text-muted py-4">No counsellors found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<p class="small text-muted">Status legend: <span class="badge badge-success">Active</span> interacting now ·
<span class="badge badge-warning">Idle</span> no interaction 5+ min ·
<span class="badge badge-secondary">Offline</span> no heartbeat 10+ min ·
<span class="badge badge-light border">Logged out</span> no open session.
A red ×N marks a counsellor open on multiple devices (possible overlap); an amber <span class="badge badge-warning">overlap</span> flags concurrent active time (counted once).</p>
<p class="small text-muted"><i class="fa fa-circle-info"></i> <b>Dashboard Active Time</b> measures interaction with the counsellor dashboard only — it is <b>not</b> total employee working time and excludes phone calls and approved work done away from the dashboard. Active/Idle/Total shown are <b>distinct</b> (overlapping devices counted once); per-session sums appear in each counsellor's detailed report.</p>

<script>
(function () {
  var URL = <?= json_encode($admin_base . '/counsellor_monitor_data.php') ?>;
  var BADGE = { active: ['success', 'Active'], idle: ['warning', 'Idle'], offline: ['secondary', 'Offline'], logged_out: ['light', 'Logged out'] };
  function esc(s) { var d = document.createElement('div'); d.textContent = (s == null ? '' : String(s)); return d.innerHTML; }
  function cell(row, cls) { return row ? row.querySelector('.' + cls) : null; }
  function apply(rows) {
    rows.forEach(function (r) {
      var tr = document.querySelector('tr[data-cid="' + r.id + '"]');
      if (!tr) { return; }
      var b = BADGE[r.state] || ['secondary', r.state];
      var work = '<span class="badge badge-' + b[0] + '">' + esc(b[1]) + '</span>';
      if (r.open > 1) { work += ' <span class="badge badge-danger" title="Open on multiple devices">×' + (r.open | 0) + '</span>'; }
      if (r.has_overlap) { work += ' <span class="badge badge-warning" title="Concurrent active time counted once">overlap</span>'; }
      var w = cell(tr, 'js-work'); if (w) { w.innerHTML = work; }
      var set = function (c, v) {
        var el = cell(tr, c); if (!el) { return; }
        var faint = (v === 'No login today' || v === 'No activity today' || v === 'No sessions today' || v === 'None' || v === '' || v == null);
        el.innerHTML = faint ? '<span class="text-muted">' + esc(v || '—') + '</span>' : esc(v);
      };
      set('js-first', r.first_login); set('js-lastact', r.last_activity); set('js-lastknown', r.last_known);
      set('js-active', r.active); set('js-idle', r.idle); set('js-total', r.total);
      set('js-sessions', r.sessions_label);
    });
  }
  var busy = false;
  function refresh() {
    if (busy) { return; }
    busy = true;
    fetch(URL, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (res) { return res.ok ? res.json() : null; })
      .then(function (j) {
        busy = false;
        if (!j || !j.ok || !j.tracking) { return; }
        apply(j.rows || []);
        var u = document.getElementById('cm-updated'); if (u && j.server_time) { u.textContent = j.server_time; }
      })
      .catch(function () { busy = false; });
  }
  var timer = null;
  function schedule() {
    if (timer) { clearInterval(timer); timer = null; }
    var auto = document.getElementById('cm-auto');
    if (auto && auto.checked) { timer = setInterval(refresh, 60000); }
  }
  var btn = document.getElementById('cm-refresh'); if (btn) { btn.addEventListener('click', refresh); }
  var auto = document.getElementById('cm-auto'); if (auto) { auto.addEventListener('change', schedule); }
  schedule();
})();
</script>
<?php include __DIR__ . '/seo/includes/layout_bottom.php'; ?>
