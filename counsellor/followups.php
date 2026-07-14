<?php
declare(strict_types=1);

require_once __DIR__ . '/includes.php';

if (!$conn) {
    counsellor_layout_top('Follow-ups');
    echo '<div class="c-alert c-alert-danger">Database unavailable.</div>';
    counsellor_layout_bottom();
    exit;
}
counsellor_require_ready($conn);
$c = counsellor_require_login($conn);
$cid = (int) $c['id'];
$base = counsellor_base_path();

$views = [
    'today'    => ['Due Today', 'fa-calendar-day'],
    'overdue'  => ['Overdue', 'fa-triangle-exclamation'],
    'upcoming' => ['Upcoming', 'fa-calendar-plus'],
    'completed' => ['Completed', 'fa-circle-check'],
];
$view = (string) ($_GET['view'] ?? 'today');
if (!isset($views[$view])) { $view = 'today'; }
$perPage = cw_clamp_per_page($_GET['per'] ?? 20);
$page = max(1, (int) ($_GET['p'] ?? 1));

$open = 'status IN ' . lead_crm_sql_in_list(lead_crm_open_statuses());
$where = 'assigned_counsellor_id = ?';
$order = 'next_follow_up_at ASC';
switch ($view) {
    case 'overdue':
        $where .= " AND next_follow_up_at < NOW() AND $open";
        break;
    case 'upcoming':
        $where .= " AND next_follow_up_at >= DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND $open";
        break;
    case 'completed':
        $where .= ' AND DATE(last_contacted_at) = CURDATE()';
        $order = 'last_contacted_at DESC';
        break;
    case 'today':
    default:
        $where .= " AND DATE(next_follow_up_at) = CURDATE() AND $open";
        break;
}

$countRow = lead_crm_fetch_one_prepared($conn, "SELECT COUNT(*) AS c FROM seo_leads WHERE $where", 'i', [$cid]);
$total = (int) ($countRow['c'] ?? 0);
$totalPages = (int) max(1, ceil($total / $perPage));
if ($page > $totalPages) { $page = $totalPages; }
$offset = ($page - 1) * $perPage;

$rows = lead_crm_prepared_all(
    $conn,
    "SELECT id, reference_no, name, mobile, email, course, state, city, status, priority,
            next_follow_up_at, last_contacted_at, created_at, notes
     FROM seo_leads WHERE $where ORDER BY $order LIMIT $perPage OFFSET $offset",
    'i',
    [$cid]
);

counsellor_layout_top('Follow-ups · ' . $views[$view][0], $c);
?>
<div class="c-flex c-mb-3" style="gap:6px;flex-wrap:wrap;">
    <?php foreach ($views as $v => $meta): ?>
        <a class="c-btn c-btn-sm <?= $view === $v ? 'c-btn-primary' : '' ?>" href="<?= cw_h($base) ?>/followups.php?view=<?= cw_h($v) ?>"><i class="fa <?= cw_h($meta[1]) ?>" aria-hidden="true"></i> <?= cw_h($meta[0]) ?></a>
    <?php endforeach; ?>
</div>

<div class="c-card">
    <div class="c-card-head"><h2><i class="fa <?= cw_h($views[$view][1]) ?>" aria-hidden="true"></i> <?= cw_h($views[$view][0]) ?> <span class="c-muted c-small">(<?= $total ?>)</span></h2></div>
    <div class="c-queue">
        <?php if (empty($rows)): ?>
            <?php
            $emptyMsg = [
                'today' => 'No follow-ups due today. Nicely done!',
                'overdue' => 'No overdue follow-ups — you are all caught up.',
                'upcoming' => 'No upcoming follow-ups scheduled.',
                'completed' => 'No follow-ups completed yet today.',
            ][$view];
            cw_render_empty($emptyMsg, 'fa-circle-check');
            ?>
        <?php else: ?>
            <?php foreach ($rows as $l) { cw_render_lead_row($l, $base); } ?>
        <?php endif; ?>
    </div>
</div>
<div class="c-mt-3"><?php cw_render_pager($total, $page, $perPage, ['view' => $view, 'per' => $perPage], $base . '/followups.php'); ?></div>
<?php counsellor_layout_bottom(); ?>
