<?php
declare(strict_types=1);

require_once __DIR__ . '/includes.php';

if (!$conn) {
    counsellor_layout_top('Dashboard');
    echo '<div class="alert alert-danger">Database unavailable.</div>';
    counsellor_layout_bottom();
    exit;
}
counsellor_require_ready($conn);
$c = counsellor_require_login($conn);
$cid = (int) $c['id'];
$firstContactSql = lead_crm_pending_first_contact_condition('');
$followupTodaySql = lead_crm_pending_followup_today_condition('');
$openStatusSql = 'status IN ' . lead_crm_sql_in_list(lead_crm_open_statuses());

$stats = lead_crm_prepared_all($conn, "SELECT
    SUM(status IN ('new','assigned')) new_leads,
    SUM(status='contact_pending') contact_pending,
    SUM({$firstContactSql}) pending_first_contact,
    SUM({$followupTodaySql}) pending_followup_today,
    SUM(" . lead_crm_scheduled_followup_condition('', 'today') . ") follow_today,
    SUM(" . lead_crm_scheduled_followup_condition('', 'tomorrow') . ") follow_tomorrow,
    SUM(next_follow_up_at < NOW() AND {$openStatusSql}) overdue,
    SUM(status IN ('attempted','contacted','follow_up','interested','documents_pending','payment_pending','regular_course_needed','campus_study_needed','regular_campus_needed')) in_progress,
    SUM(status='converted') converted,
    SUM(status='closed') closed,
    SUM(status IN ('fake','duplicate','unreachable')) invalid
    FROM seo_leads WHERE assigned_counsellor_id = ?", 'i', [$cid])[0] ?? [];

$firstContact = lead_crm_prepared_all($conn, "SELECT id, name, mobile, course, state, city, status, next_follow_up_at FROM seo_leads WHERE assigned_counsellor_id = ? AND {$firstContactSql} ORDER BY created_at ASC LIMIT 12", 'i', [$cid]);
$today = lead_crm_prepared_all($conn, "SELECT id, name, mobile, course, state, city, status, next_follow_up_at FROM seo_leads WHERE assigned_counsellor_id = ? AND {$followupTodaySql} ORDER BY next_follow_up_at ASC LIMIT 12", 'i', [$cid]);
$tomorrow = lead_crm_prepared_all($conn, "SELECT id, name, mobile, course, state, city, status, next_follow_up_at FROM seo_leads WHERE assigned_counsellor_id = ? AND " . lead_crm_scheduled_followup_condition('', 'tomorrow') . " ORDER BY next_follow_up_at ASC LIMIT 10", 'i', [$cid]);
$overdue = lead_crm_prepared_all($conn, "SELECT id, name, mobile, course, state, city, status, next_follow_up_at FROM seo_leads WHERE assigned_counsellor_id = ? AND next_follow_up_at < NOW() AND {$openStatusSql} ORDER BY next_follow_up_at ASC LIMIT 10", 'i', [$cid]);
$recent = lead_crm_prepared_all($conn, "SELECT id, name, mobile, course, state, city, status, created_at FROM seo_leads WHERE assigned_counsellor_id = ? ORDER BY created_at DESC LIMIT 10", 'i', [$cid]);
$activity = lead_crm_prepared_all($conn, "SELECT la.*, sl.name FROM lead_activities la LEFT JOIN seo_leads sl ON sl.id = la.lead_id WHERE la.counsellor_id = ? ORDER BY la.created_at DESC LIMIT 10", 'i', [$cid]);

function counsellor_dashboard_lead_rows(array $rows): void
{
    foreach ($rows as $l) {
        $next = !empty($l['next_follow_up_at']) ? ' &middot; ' . counsellor_h((string) $l['next_follow_up_at']) : '';
        ?>
        <div class="lead-row">
            <strong><?= counsellor_h((string) $l['name']) ?></strong>
            <div class="small"><?= counsellor_h((string) $l['mobile']) ?> &middot; <?= counsellor_h((string) $l['course']) ?></div>
            <div class="small text-muted"><?= counsellor_h(lead_crm_status_label((string) $l['status'])) ?><?= $next ?></div>
            <a class="btn btn-outline-primary btn-sm mt-1" href="<?= counsellor_h(counsellor_base_path()) ?>/lead.php?id=<?= (int) $l['id'] ?>">View/Update</a>
        </div>
        <?php
    }
    if (empty($rows)) {
        echo '<div class="text-muted small">No leads.</div>';
    }
}

counsellor_layout_top('Dashboard', $c);
?>
<style>
.task-card{border:0;border-left:5px solid #dc2626;border-radius:8px;box-shadow:0 8px 22px rgba(15,23,42,.08)}
.task-card.due{border-left-color:#f59e0b}
.task-card.next{border-left-color:#2563eb}
.task-count{font-size:2rem;font-weight:700;line-height:1}
.metric-card{border:1px solid #e5e7eb;border-radius:8px}
.section-card .card-header{background:#fff;font-weight:700}
</style>

<div class="row mb-3">
    <div class="col-lg-4 mb-2">
        <a class="card task-card text-decoration-none text-dark" href="<?= counsellor_h(counsellor_base_path()) ?>/leads.php?due=first_contact">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div><div class="text-danger font-weight-bold">New inquiries waiting</div><div class="text-muted small">Not contacted even first time</div></div>
                <div class="task-count text-danger"><?= (int) ($stats['pending_first_contact'] ?? 0) ?></div>
            </div>
        </a>
    </div>
    <div class="col-lg-4 mb-2">
        <a class="card task-card due text-decoration-none text-dark" href="<?= counsellor_h(counsellor_base_path()) ?>/leads.php?due=followup_today">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div><div class="text-danger font-weight-bold">Follow-ups waiting today</div><div class="text-muted small">Scheduled today and not contacted today</div></div>
                <div class="task-count text-danger"><?= (int) ($stats['pending_followup_today'] ?? 0) ?></div>
            </div>
        </a>
    </div>
    <div class="col-lg-4 mb-2">
        <a class="card task-card next text-decoration-none text-dark" href="<?= counsellor_h(counsellor_base_path()) ?>/leads.php?due=tomorrow">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div><div class="text-primary font-weight-bold">Scheduled tomorrow</div><div class="text-muted small">Plan next-day follow-ups</div></div>
                <div class="task-count text-primary"><?= (int) ($stats['follow_tomorrow'] ?? 0) ?></div>
            </div>
        </a>
    </div>
</div>

<div class="row mb-3">
<?php foreach ([['New Leads','new_leads'],['Contact Pending','contact_pending'],['Due Today','follow_today'],['Tomorrow','follow_tomorrow'],['Overdue','overdue'],['In Progress','in_progress'],['Converted','converted'],['Closed','closed'],['Fake/Invalid','invalid']] as $card): ?>
    <div class="col-6 col-md-3 col-xl-2 mb-2"><div class="card metric-card"><div class="card-body py-2"><small class="text-muted"><?= counsellor_h($card[0]) ?></small><h4><?= (int) ($stats[$card[1]] ?? 0) ?></h4></div></div></div>
<?php endforeach; ?>
</div>

<div class="row">
    <?php foreach ([['Not Contacted Yet', $firstContact], ['Today\'s Waiting Follow-ups', $today], ['Tomorrow Scheduled', $tomorrow], ['Overdue Follow-ups', $overdue]] as $section): ?>
    <div class="col-lg-4 mb-3"><div class="card app-card section-card"><div class="card-header py-2"><?= counsellor_h($section[0]) ?></div><div class="card-body py-2">
        <?php counsellor_dashboard_lead_rows($section[1]); ?>
    </div></div></div>
    <?php endforeach; ?>
</div>

<div class="row">
    <div class="col-lg-4 mb-3"><div class="card app-card section-card"><div class="card-header py-2">Recently Assigned</div><div class="card-body py-2">
        <?php counsellor_dashboard_lead_rows($recent); ?>
    </div></div></div>
    <div class="col-lg-6 mb-3"><div class="card app-card section-card"><div class="card-header py-2">Recent Activity</div><div class="card-body">
        <?php foreach ($activity as $a): ?>
            <div class="lead-row">
                <strong><?= counsellor_h((string) ($a['name'] ?? 'Lead')) ?></strong>
                <div class="small"><?= counsellor_h(ucwords(str_replace('_', ' ', (string) $a['activity_type']))) ?> &middot; <?= counsellor_h((string) $a['created_at']) ?></div>
                <?php if (!empty($a['note'])): ?><div class="small text-muted"><?= counsellor_h((string) $a['note']) ?></div><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <?php if (empty($activity)): ?><div class="text-muted small">No recent activity.</div><?php endif; ?>
    </div></div></div>
    <div class="col-lg-2 mb-3"><div class="card app-card section-card"><div class="card-header py-2">Lead Desk</div><div class="card-body"><a class="btn btn-primary btn-sm btn-block" href="<?= counsellor_h(counsellor_base_path()) ?>/leads.php">Open All</a></div></div></div>
</div>
<?php counsellor_layout_bottom(); ?>
