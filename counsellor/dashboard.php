<?php
declare(strict_types=1);

require_once __DIR__ . '/includes.php';

if (!$conn) {
    counsellor_layout_top('Dashboard');
    echo '<div class="c-alert c-alert-danger">Database unavailable.</div>';
    counsellor_layout_bottom();
    exit;
}
counsellor_require_ready($conn);
$c = counsellor_require_login($conn);
$cid = (int) $c['id'];
$base = counsellor_base_path();

$counts = cw_queue_counts($conn, $cid);
$queue = cw_priority_queue($conn, $cid, 12);
$nextId = cw_next_actionable_id($conn, $cid);
$dist = caf_tables_ready($conn) ? caf_daily_distinct($conn, $cid) : ['distinct_active' => 0];

$activity = lead_crm_prepared_all(
    $conn,
    "SELECT la.activity_type, la.note, la.created_at, la.actor_type, sl.name
     FROM lead_activities la LEFT JOIN seo_leads sl ON sl.id = la.lead_id
     WHERE la.counsellor_id = ? ORDER BY la.created_at DESC, la.id DESC LIMIT 8",
    'i',
    [$cid]
);

$kpis = [
    ['New uncontacted', $counts['new'], 'is-danger', 'fa-inbox', $base . '/leads.php?quick=new'],
    ['Due today', $counts['due_today'], 'is-warning', 'fa-calendar-day', $base . '/followups.php?view=today'],
    ['Overdue', $counts['overdue'], 'is-danger', 'fa-triangle-exclamation', $base . '/followups.php?view=overdue'],
    ['Upcoming tomorrow', $counts['upcoming'], 'is-primary', 'fa-calendar-plus', $base . '/followups.php?view=upcoming'],
    ['Interested', $counts['interested'], 'is-success', 'fa-star', $base . '/leads.php?status=interested'],
    ['In progress', $counts['in_progress'], '', 'fa-spinner', $base . '/leads.php?quick=in_progress'],
    ['Contacted today', $counts['contacted_today'], '', 'fa-phone', $base . '/leads.php?quick=in_progress'],
    ['Converted this month', $counts['converted_month'], 'is-success', 'fa-circle-check', $base . '/leads.php?status=converted'],
];

counsellor_layout_top('Dashboard', $c, 'dashboard');
?>
<div class="c-flex c-between c-mb-3" style="flex-wrap:wrap;gap:10px;">
    <div>
        <h2 style="margin:0;font-size:1.15rem;">Good day, <?= cw_h(explode(' ', (string) $c['full_name'])[0]) ?></h2>
        <div class="c-muted c-small">Here is what needs your attention. Dashboard-active time today: <b><?= cw_h(caf_fmt_hms((int) $dist['distinct_active'])) ?></b></div>
    </div>
    <div class="c-wrap-actions">
        <?php if ($nextId > 0): ?>
            <a class="c-btn c-btn-primary" href="<?= cw_h($base) ?>/lead.php?id=<?= $nextId ?>&amp;queue=1"><i class="fa fa-play" aria-hidden="true"></i> Start Next Lead</a>
        <?php else: ?>
            <button class="c-btn c-btn-primary" disabled title="No actionable leads right now"><i class="fa fa-play" aria-hidden="true"></i> Start Next Lead</button>
        <?php endif; ?>
        <a class="c-btn" href="<?= cw_h($base) ?>/followups.php?view=today">Due Today</a>
        <a class="c-btn" href="<?= cw_h($base) ?>/followups.php?view=overdue">Overdue</a>
        <a class="c-btn" href="<?= cw_h($base) ?>/leads.php">My Leads</a>
    </div>
</div>

<div class="c-kpi-grid c-mb-3">
    <?php foreach ($kpis as $k): ?>
        <a class="c-kpi <?= cw_h($k[2]) ?>" href="<?= cw_h($k[4]) ?>">
            <span class="c-kpi-label"><i class="fa <?= cw_h($k[3]) ?>" aria-hidden="true"></i> <?= cw_h($k[0]) ?></span>
            <span class="c-kpi-value"><?= (int) $k[1] ?></span>
        </a>
    <?php endforeach; ?>
</div>

<div class="c-row" style="align-items:flex-start;">
    <div class="c-col" style="flex:2 1 520px;">
        <div class="c-card">
            <div class="c-card-head">
                <h2><i class="fa fa-list-check" aria-hidden="true"></i> Priority Work Queue</h2>
                <a class="c-small" href="<?= cw_h($base) ?>/leads.php">View all &rarr;</a>
            </div>
            <div class="c-queue">
                <?php if (empty($queue)): ?>
                    <?php cw_render_empty('Your queue is clear — no leads need action right now.', 'fa-mug-hot'); ?>
                <?php else: ?>
                    <?php foreach ($queue as $l) { cw_render_lead_row($l, $base); } ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="c-col" style="flex:1 1 300px;">
        <div class="c-card">
            <div class="c-card-head"><h2><i class="fa fa-clock-rotate-left" aria-hidden="true"></i> Recent Activity</h2></div>
            <div class="c-card-body" style="padding-top:6px;padding-bottom:6px;">
                <?php if (empty($activity)): ?>
                    <?php cw_render_empty('No activity logged yet today.', 'fa-clock'); ?>
                <?php else: ?>
                    <ul class="c-timeline">
                        <?php foreach ($activity as $a): ?>
                            <?php $isNote = ($a['activity_type'] ?? '') === 'note_added'; ?>
                            <li class="c-tl-item <?= $isNote ? 'is-note' : 'is-system' ?>">
                                <span class="c-tl-dot"><i class="fa <?= $isNote ? 'fa-pen' : 'fa-circle-info' ?>" aria-hidden="true"></i></span>
                                <div class="c-tl-body">
                                    <div class="c-tl-head"><?= cw_h(ucwords(str_replace('_', ' ', (string) $a['activity_type']))) ?><?php if (!empty($a['name'])): ?> · <?= cw_h((string) $a['name']) ?><?php endif; ?></div>
                                    <div class="c-tl-time"><?= cw_h(cw_ist_short((string) $a['created_at'], 'd M, h:i A')) ?></div>
                                    <?php if (!empty($a['note'])): ?><div class="c-tl-note is-clamped"><?= cw_h((string) $a['note']) ?></div><button type="button" class="c-readmore" style="display:none">Read more</button><?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php counsellor_layout_bottom(); ?>
