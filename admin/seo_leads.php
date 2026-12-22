<?php
declare(strict_types=1);

require_once __DIR__ . '/seo/includes/bootstrap.php';
require_once __DIR__ . '/../include/seo_leads_admin_actions.php';
require_once __DIR__ . '/../include/lead_list_navigation.php';
require_once __DIR__ . '/../include/lead_counsellor_crm.php';

function seo_leads_build_filters(mysqli $conn, bool $crmReady, array $input, array $leadCols): array
{
    $where = ['1=1'];
    $types = '';
    $values = [];

    $addLike = static function (string $expr, string $value) use (&$where, &$types, &$values): void {
        if ($value !== '') {
            $where[] = $expr . ' LIKE ?';
            $types .= 's';
            $values[] = '%' . $value . '%';
        }
    };
    $addEq = static function (string $expr, string $value) use (&$where, &$types, &$values): void {
        if ($value !== '') {
            $where[] = $expr . ' = ?';
            $types .= 's';
            $values[] = $value;
        }
    };

    $q = trim((string) ($input['q'] ?? ''));
    if ($q !== '') {
        $parts = ['sl.name LIKE ?', 'sl.mobile LIKE ?'];
        if (!empty($leadCols['reference_no'])) {
            $parts[] = 'IFNULL(sl.reference_no, \'\') LIKE ?';
        }
        if (!empty($leadCols['email'])) {
            $parts[] = 'IFNULL(sl.email, \'\') LIKE ?';
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
        $needle = '%' . $q . '%';
        foreach ($parts as $_) {
            $types .= 's';
            $values[] = $needle;
        }
    }
    $addEq('sl.course', trim((string) ($input['f_course'] ?? '')));
    $addEq('sl.state', trim((string) ($input['f_state'] ?? '')));
    $addEq('sl.city', trim((string) ($input['f_city'] ?? '')));
    $addEq('sl.source', trim((string) ($input['f_source'] ?? '')));

    $status = trim((string) ($input['f_status'] ?? ''));
    if ($status !== '' && in_array($status, lead_crm_allowed_statuses(), true)) {
        $addEq('sl.status', $status);
    }

    if ($crmReady) {
        $priority = trim((string) ($input['f_priority'] ?? ''));
        if ($priority === 'flagged') {
            $where[] = "sl.priority IN ('high','urgent')";
        } elseif (isset(lead_crm_priority_labels()[$priority])) {
            $addEq('sl.priority', $priority);
        }
        $task = trim((string) ($input['f_task'] ?? ''));
        if ($task === 'first_contact') {
            $where[] = lead_crm_pending_first_contact_condition('sl');
        } elseif ($task === 'followup_today') {
            $where[] = lead_crm_pending_followup_today_condition('sl');
        } elseif ($task === 'scheduled_today') {
            $where[] = lead_crm_scheduled_followup_condition('sl', 'today');
        } elseif ($task === 'scheduled_tomorrow') {
            $where[] = lead_crm_scheduled_followup_condition('sl', 'tomorrow');
        }

        $counsellorId = (int) ($input['f_counsellor'] ?? 0);
        if ($counsellorId > 0) {
            $where[] = 'sl.assigned_counsellor_id = ?';
            $types .= 'i';
            $values[] = $counsellorId;
        }
        $assigned = trim((string) ($input['f_assigned'] ?? ''));
        if ($assigned === 'assigned') {
            $where[] = 'sl.assigned_counsellor_id IS NOT NULL';
        } elseif ($assigned === 'new_received') {
            $where[] = "sl.assigned_counsellor_id IS NULL AND sl.status = 'new'";
        } elseif ($assigned === 'unassigned') {
            $where[] = 'sl.assigned_counsellor_id IS NULL';
        } elseif ($assigned === '' && $counsellorId < 1 && $task === '' && $priority !== 'flagged' && !isset(lead_crm_priority_labels()[$priority])) {
            $where[] = "sl.assigned_counsellor_id IS NULL AND sl.status = 'new'";
        }
        if (trim((string) ($input['f_overdue'] ?? '')) === '1') {
            $where[] = 'sl.next_follow_up_at IS NOT NULL AND sl.next_follow_up_at < NOW() AND sl.status IN ' . lead_crm_sql_in_list(lead_crm_open_statuses());
        }
    }

    $from = trim((string) ($input['f_date_from'] ?? ''));
    $to = trim((string) ($input['f_date_to'] ?? ''));
    if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
        $where[] = 'DATE(sl.created_at) >= ?';
        $types .= 's';
        $values[] = $from;
    }
    if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $where[] = 'DATE(sl.created_at) <= ?';
        $types .= 's';
        $values[] = $to;
    }

    return ['sql' => implode(' AND ', $where), 'types' => $types, 'values' => $values];
}

function seo_leads_prepared_all(mysqli $conn, string $sql, string $types = '', array $values = []): array
{
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return [];
    }
    if ($types !== '') {
        lead_crm_bind_dynamic($stmt, $types, $values);
    }
    mysqli_stmt_execute($stmt);
    $rows = lead_crm_fetch_all($stmt);
    mysqli_stmt_close($stmt);
    return $rows;
}

function seo_leads_distinct(mysqli $conn, string $column): array
{
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
        return [];
    }
    $rows = seo_leads_prepared_all($conn, "SELECT DISTINCT {$column} AS v FROM seo_leads WHERE TRIM(IFNULL({$column}, '')) <> '' ORDER BY {$column} ASC LIMIT 300");
    return array_map(static fn($r): string => (string) ($r['v'] ?? ''), $rows);
}

if (!$conn) {
    $pageTitle = 'Lead Management';
    include __DIR__ . '/seo/includes/layout_top.php';
    echo '<div class="alert alert-danger">Database connection unavailable.</div>';
    include __DIR__ . '/seo/includes/layout_bottom.php';
    exit;
}

seo_leads_install_or_upgrade($conn);
$crmReady = lead_crm_module_ready($conn);
$listReturnTo = lead_list_return_url((string) ($_POST['return_to'] ?? $_SERVER['REQUEST_URI'] ?? ''), $admin_base . '/seo_leads.php');
$csrf = lead_crm_admin_csrf();
$isSuperAdmin = function_exists('seo_admin_is_super_admin') ? seo_admin_is_super_admin() : ((string) ($_SESSION['type'] ?? '1') === '1');
$leadCols = [];
$colRows = lead_crm_prepared_all($conn, 'SHOW COLUMNS FROM seo_leads');
foreach ($colRows as $colRow) {
    $leadCols[(string) ($colRow['Field'] ?? '')] = true;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'delete_lead') {
        $result = seo_leads_process_delete($conn, $_POST);
        $_SESSION['seo_leads_admin_flash'] = $result['ok']
            ? ['type' => 'success', 'msg' => 'Lead deleted successfully.']
            : ['type' => 'danger', 'msg' => (string) ($result['error'] ?? 'Lead could not be deleted.')];
        header('Location: ' . $listReturnTo, true, 302);
        exit;
    }
    if ($action === 'bulk_assign') {
        if (!lead_crm_admin_csrf_ok((string) ($_POST['csrf_token'] ?? ''))) {
            $_SESSION['seo_leads_admin_flash'] = ['type' => 'danger', 'msg' => 'Invalid security token.'];
            header('Location: ' . $listReturnTo, true, 302);
            exit;
        }
        if (!$crmReady) {
            $_SESSION['seo_leads_admin_flash'] = ['type' => 'danger', 'msg' => 'Run the counsellor CRM migration before assigning leads.'];
            header('Location: ' . $listReturnTo, true, 302);
            exit;
        }
        $ids = array_map('intval', (array) ($_POST['lead_ids'] ?? []));
        $counsellorId = (int) ($_POST['bulk_counsellor_id'] ?? 0);
        $reason = trim((string) ($_POST['bulk_reason'] ?? ''));
        $ok = 0;
        $errors = [];
        foreach (array_unique(array_filter($ids)) as $leadId) {
            $r = lead_crm_assign_lead($conn, $leadId, $counsellorId, lead_crm_admin_id(), $reason);
            if ($r['ok']) {
                $ok++;
            } else {
                $errors[] = '#' . $leadId . ': ' . (string) ($r['error'] ?? 'failed');
            }
        }
        $_SESSION['seo_leads_admin_flash'] = empty($errors)
            ? ['type' => 'success', 'msg' => $ok . ' lead(s) assigned.']
            : ['type' => 'danger', 'msg' => $ok . ' assigned. Issues: ' . implode('; ', array_slice($errors, 0, 4))];
        header('Location: ' . $listReturnTo, true, 302);
        exit;
    }
}

$filters = seo_leads_build_filters($conn, $crmReady, $_GET, $leadCols);
$selectCounsellor = $crmReady ? 'c.full_name AS counsellor_name, c.email AS counsellor_email,' : 'NULL AS counsellor_name, NULL AS counsellor_email,';
$joinCounsellor = $crmReady ? ' LEFT JOIN counsellors c ON c.id = sl.assigned_counsellor_id ' : '';
$referenceSelect = !empty($leadCols['reference_no']) ? 'sl.reference_no AS reference_no' : 'NULL AS reference_no';
$emailSelect = !empty($leadCols['email']) ? 'sl.email AS email' : 'NULL AS email';

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $rows = seo_leads_prepared_all(
        $conn,
        "SELECT sl.id, {$referenceSelect}, sl.name, sl.mobile, {$emailSelect}, sl.source, sl.course, sl.state, sl.city, sl.status,
                {$selectCounsellor} sl.followup_date, " . ($crmReady ? 'sl.next_follow_up_at,' : 'NULL AS next_follow_up_at,') . "
                sl.last_contacted_at, sl.conversion_type, sl.converted_value, sl.created_at
         FROM seo_leads sl {$joinCounsellor}
         WHERE {$filters['sql']} ORDER BY sl.created_at DESC LIMIT 10000",
        $filters['types'],
        $filters['values']
    );
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename=seo_leads_' . date('Y-m-d_His') . '.csv');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['id', 'reference_no', 'name', 'mobile', 'email', 'source', 'course', 'state', 'city', 'status', 'counsellor', 'followup_date', 'next_follow_up_at', 'last_contacted_at', 'conversion_type', 'converted_value', 'created_at']);
    foreach ($rows as $row) {
        fputcsv($out, array_map('lead_crm_csv_cell', [
            $row['id'] ?? '',
            $row['reference_no'] ?? '',
            $row['name'] ?? '',
            $row['mobile'] ?? '',
            $row['email'] ?? '',
            $row['source'] ?? '',
            $row['course'] ?? '',
            $row['state'] ?? '',
            $row['city'] ?? '',
            $row['status'] ?? '',
            $row['counsellor_name'] ?? '',
            $row['followup_date'] ?? '',
            $row['next_follow_up_at'] ?? '',
            $row['last_contacted_at'] ?? '',
            $row['conversion_type'] ?? '',
            $row['converted_value'] ?? '',
            $row['created_at'] ?? '',
        ]));
    }
    fclose($out);
    exit;
}

$statSql = $crmReady
    ? "SELECT COUNT(*) total,
        SUM(sl.status='new') new_leads,
        SUM(sl.assigned_counsellor_id IS NULL) unassigned,
        SUM(sl.assigned_counsellor_id IS NOT NULL) assigned,
        SUM(" . lead_crm_pending_first_contact_condition('sl') . ") pending_first_contact,
        SUM(" . lead_crm_pending_followup_today_condition('sl') . ") pending_followup_today,
        SUM(" . lead_crm_scheduled_followup_condition('sl', 'today') . ") follow_today,
        SUM(" . lead_crm_scheduled_followup_condition('sl', 'tomorrow') . ") follow_tomorrow,
        SUM(sl.next_follow_up_at < NOW() AND sl.status IN " . lead_crm_sql_in_list(lead_crm_open_statuses()) . ") overdue,
        SUM(sl.status IN ('assigned','contact_pending','attempted','contacted','follow_up','interested','documents_pending','payment_pending','regular_course_needed','campus_study_needed','regular_campus_needed')) in_progress,
        SUM(sl.status='converted') converted,
        SUM(sl.status='closed') closed,
        SUM(sl.status IN ('fake','duplicate')) invalid,
        COALESCE(SUM(CASE WHEN sl.status='converted' THEN sl.converted_value ELSE 0 END),0) converted_value
       FROM seo_leads sl"
    : "SELECT COUNT(*) total,
        SUM(sl.status='new') new_leads,
        SUM(TRIM(IFNULL(sl.assigned_to,''))='') unassigned,
        SUM(TRIM(IFNULL(sl.assigned_to,''))<>'') assigned,
        SUM(sl.followup_date=CURDATE() AND sl.status NOT IN ('converted','not_interested')) follow_today,
        SUM(sl.followup_date < CURDATE() AND sl.status NOT IN ('converted','not_interested')) overdue,
        SUM(sl.status IN ('attempted','contacted','interested')) in_progress,
        SUM(sl.status='converted') converted,
        SUM(sl.status='not_interested') closed,
        0 invalid,
        COALESCE(SUM(CASE WHEN sl.status='converted' THEN sl.converted_value ELSE 0 END),0) converted_value
       FROM seo_leads sl";
$stats = seo_leads_prepared_all($conn, $statSql)[0] ?? [];

$leads = seo_leads_prepared_all(
    $conn,
    "SELECT sl.*, {$selectCounsellor}
            " . ($crmReady ? 'sl.next_follow_up_at' : 'NULL AS next_follow_up_at') . "
     FROM seo_leads sl {$joinCounsellor}
     WHERE {$filters['sql']}
     ORDER BY sl.created_at DESC
     LIMIT 500",
    $filters['types'],
    $filters['values']
);

$courses = seo_leads_distinct($conn, 'course');
$states = seo_leads_distinct($conn, 'state');
$cities = seo_leads_distinct($conn, 'city');
$sources = seo_leads_distinct($conn, 'source');
$counsellors = $crmReady ? lead_crm_active_counsellors($conn) : [];

$performance = [];
if ($crmReady) {
    $performance = seo_leads_prepared_all(
        $conn,
        "SELECT c.id, c.full_name, c.status,
                COUNT(sl.id) assigned_leads,
                SUM(sl.last_contacted_at IS NOT NULL) contacted_leads,
                SUM(sl.status IN ('new','assigned','contact_pending','follow_up')) pending_leads,
                SUM(" . lead_crm_pending_first_contact_condition('sl') . ") pending_first_contact,
                SUM(" . lead_crm_pending_followup_today_condition('sl') . ") pending_followup_today,
                SUM(" . lead_crm_scheduled_followup_condition('sl', 'today') . ") scheduled_today,
                SUM(" . lead_crm_scheduled_followup_condition('sl', 'tomorrow') . ") scheduled_tomorrow,
                SUM(sl.next_follow_up_at < NOW() AND sl.status IN " . lead_crm_sql_in_list(lead_crm_open_statuses()) . ") overdue_followups,
                SUM(sl.status='converted') converted_leads,
                COALESCE(SUM(CASE WHEN sl.status='converted' THEN sl.converted_value ELSE 0 END),0) total_converted_value,
                MAX(sl.last_contacted_at) last_activity
         FROM counsellors c
         LEFT JOIN seo_leads sl ON sl.assigned_counsellor_id = c.id
         GROUP BY c.id, c.full_name, c.status
         ORDER BY c.full_name ASC"
    );
}

$pageTitle = 'Lead Management';
$filterQuery = $_GET;
unset($filterQuery['export']);
$filterQs = http_build_query(array_filter($filterQuery, static fn($v) => $v !== ''));

include __DIR__ . '/seo/includes/layout_top.php';
?>
<style>
.lead-stat { border-left: 4px solid #d9e2ec; border-radius: 6px; }
.lead-stat strong { font-size: 1.25rem; display: block; }
.lead-table td { vertical-align: middle; }
.lead-status { font-size: .7rem; }
.lead-actions { min-width: 128px; }
.lead-drawer-backdrop { display:none; position:fixed; inset:0; background:rgba(15,23,42,.42); z-index:1040; }
.lead-drawer { position:fixed; top:0; right:-760px; width:min(760px,100vw); height:100vh; background:#fff; z-index:1050; box-shadow:-18px 0 40px rgba(15,23,42,.18); transition:right .2s ease; overflow:auto; }
.lead-drawer.is-open { right:0; }
.lead-drawer-backdrop.is-open { display:block; }
.lead-drawer-toolbar { position:sticky; top:0; z-index:2; background:#fff; border-bottom:1px solid #e9ecef; padding:12px 16px; display:flex; justify-content:space-between; align-items:center; }
.lead-drawer-body { padding:16px; }
.lead-drawer-head { display:flex; justify-content:space-between; gap:12px; align-items:flex-start; margin-bottom:12px; }
.lead-drawer-section { border:1px solid #e9ecef; border-radius:6px; padding:12px; margin-bottom:12px; }
.lead-drawer-section h6 { font-weight:700; margin-bottom:10px; }
.lead-timeline-item { border-left:3px solid #d9e2ec; padding:0 0 12px 12px; margin-left:4px; }
.urgent-lead-card { border-left-color:#dc2626 !important; box-shadow:0 8px 20px rgba(220,38,38,.08); }
.lead-view-tabs .btn { margin-right:6px; margin-bottom:6px; }
@media (max-width: 767.98px) {
    .lead-table thead { display:none; }
    .lead-table, .lead-table tbody, .lead-table tr, .lead-table td { display:block; width:100%; }
    .lead-table tr { border:1px solid #e9ecef; border-radius:6px; margin-bottom:10px; padding:8px; }
    .lead-table td { border:0 !important; padding:.35rem !important; }
}
</style>

<?php if (!empty($_SESSION['seo_leads_admin_flash'])): ?>
    <?php $sf = $_SESSION['seo_leads_admin_flash']; unset($_SESSION['seo_leads_admin_flash']); ?>
    <div class="alert alert-<?= ($sf['type'] ?? '') === 'danger' ? 'danger' : 'success' ?> alert-dismissible fade show" role="alert">
        <?= seo_admin_h((string) ($sf['msg'] ?? '')) ?>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
    </div>
<?php endif; ?>

<?php if (!$crmReady): ?>
    <div class="alert alert-warning">
        Counsellor CRM tables/columns are not present yet. Compact list and exports work; assignment drawer, bulk assignment, counsellor dashboards and activity logs require the manual migration in <code>deployment/lead-counsellor-crm-migration.sql</code>.
    </div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap" style="gap:10px;">
    <h4 class="mb-0">Lead Management</h4>
    <div>
        <a class="btn btn-sm btn-outline-primary" href="<?= seo_admin_h($admin_base) ?>/counsellors.php"><i class="fa fa-user-tie"></i> Counsellors</a>
        <a class="btn btn-sm btn-outline-primary" href="<?= seo_admin_h($admin_base) ?>/lead_reports.php"><i class="fa fa-chart-bar"></i> Reports</a>
        <a class="btn btn-sm btn-primary" href="<?= seo_admin_h($admin_base) ?>/lead_add.php"><i class="fa fa-plus"></i> Add Lead</a>
        <a class="btn btn-sm btn-outline-secondary" href="<?= seo_admin_h($admin_base) ?>/seo_leads.php?export=csv<?= $filterQs !== '' ? '&' . seo_admin_h($filterQs) : '' ?>"><i class="fa fa-download"></i> CSV</a>
    </div>
</div>

<?php if ($crmReady): ?>
<div class="lead-view-tabs mb-3">
    <a class="btn btn-sm <?= (string) ($_GET['f_source'] ?? '') === 'contact' ? 'btn-info' : 'btn-outline-info' ?>" href="<?= seo_admin_h($admin_base) ?>/seo_leads.php?f_source=contact&amp;f_assigned=all"><i class="fa fa-envelope" aria-hidden="true"></i> Contact form inquiries</a>
    <a class="btn btn-sm <?= (string) ($_GET['f_assigned'] ?? '') === '' && (string) ($_GET['f_source'] ?? '') === '' && (string) ($_GET['f_priority'] ?? '') === '' && (string) ($_GET['f_task'] ?? '') === '' && (int) ($_GET['f_counsellor'] ?? 0) < 1 ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= seo_admin_h($admin_base) ?>/seo_leads.php">New received inquiries</a>
    <a class="btn btn-sm <?= (string) ($_GET['f_priority'] ?? '') === 'flagged' ? 'btn-warning' : 'btn-outline-warning' ?>" href="<?= seo_admin_h($admin_base) ?>/seo_leads.php?f_priority=flagged&amp;f_assigned=all">Important &amp; urgent</a>
    <a class="btn btn-sm <?= (string) ($_GET['f_task'] ?? '') === 'first_contact' ? 'btn-danger' : 'btn-outline-danger' ?>" href="<?= seo_admin_h($admin_base) ?>/seo_leads.php?f_task=first_contact">First contact pending</a>
    <a class="btn btn-sm <?= (string) ($_GET['f_task'] ?? '') === 'followup_today' ? 'btn-danger' : 'btn-outline-danger' ?>" href="<?= seo_admin_h($admin_base) ?>/seo_leads.php?f_task=followup_today">Follow-ups waiting today</a>
    <a class="btn btn-sm <?= (string) ($_GET['f_task'] ?? '') === 'scheduled_tomorrow' ? 'btn-info' : 'btn-outline-info' ?>" href="<?= seo_admin_h($admin_base) ?>/seo_leads.php?f_task=scheduled_tomorrow">Scheduled tomorrow</a>
</div>
<?php endif; ?>

<?php if ($crmReady): ?>
<div class="row mb-3">
    <div class="col-md-6 mb-2">
        <a class="card lead-stat urgent-lead-card text-decoration-none text-dark" href="<?= seo_admin_h($admin_base) ?>/seo_leads.php?f_task=first_contact">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div><small class="text-danger font-weight-bold">New inquiries not contacted</small><div class="text-muted small">Not contacted even first time</div></div>
                <strong class="text-danger"><?= (int) ($stats['pending_first_contact'] ?? 0) ?></strong>
            </div>
        </a>
    </div>
    <div class="col-md-6 mb-2">
        <a class="card lead-stat urgent-lead-card text-decoration-none text-dark" href="<?= seo_admin_h($admin_base) ?>/seo_leads.php?f_task=followup_today">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div><small class="text-danger font-weight-bold">Follow-ups waiting today</small><div class="text-muted small">Scheduled today and not contacted today</div></div>
                <strong class="text-danger"><?= (int) ($stats['pending_followup_today'] ?? 0) ?></strong>
            </div>
        </a>
    </div>
</div>
<?php endif; ?>

<div class="row mb-3">
    <?php
    $cards = [
        ['Total leads', $stats['total'] ?? 0, '#64748b'],
        ['New', $stats['new_leads'] ?? 0, '#2563eb'],
        ['Unassigned', $stats['unassigned'] ?? 0, '#dc2626'],
        ['Assigned', $stats['assigned'] ?? 0, '#0f766e'],
        ['First contact pending', $stats['pending_first_contact'] ?? 0, '#dc2626'],
        ['Follow-up waiting today', $stats['pending_followup_today'] ?? 0, '#dc2626'],
        ['Follow-up today', $stats['follow_today'] ?? 0, '#d97706'],
        ['Scheduled tomorrow', $stats['follow_tomorrow'] ?? 0, '#2563eb'],
        ['Overdue', $stats['overdue'] ?? 0, '#b91c1c'],
        ['In progress', $stats['in_progress'] ?? 0, '#7c3aed'],
        ['Converted', $stats['converted'] ?? 0, '#15803d'],
        ['Closed', $stats['closed'] ?? 0, '#475569'],
        ['Fake/invalid', $stats['invalid'] ?? 0, '#6b7280'],
        ['Conversion value', 'â‚¹' . number_format((float) ($stats['converted_value'] ?? 0), 0), '#15803d'],
    ];
    foreach ($cards as $card):
    ?>
        <div class="col-6 col-md-3 col-xl-2 mb-2">
            <div class="card lead-stat" style="border-left-color:<?= seo_admin_h($card[2]) ?>"><div class="card-body py-2">
                <small class="text-muted"><?= seo_admin_h((string) $card[0]) ?></small>
                <strong><?= seo_admin_h((string) $card[1]) ?></strong>
            </div></div>
        </div>
    <?php endforeach; ?>
</div>

<?php if ($crmReady && !empty($performance)): ?>
<div class="card mt-1 mb-3">
    <div class="card-header py-2">Counsellor Inquiry Status</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th>Counsellor</th><th>Assigned</th><th>New not contacted</th><th>Pending today</th><th>Scheduled today</th><th>Tomorrow</th><th>Contacted</th><th>Pending</th><th>Overdue</th><th>Converted</th><th>Rate</th><th>Value</th><th>Last activity</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($performance as $p): ?>
                <?php $assigned = (int) ($p['assigned_leads'] ?? 0); $converted = (int) ($p['converted_leads'] ?? 0); ?>
                <tr>
                    <td><?= seo_admin_h((string) $p['full_name']) ?></td>
                    <td><a href="<?= seo_admin_h($admin_base) ?>/seo_leads.php?f_assigned=assigned&f_counsellor=<?= (int) $p['id'] ?>"><?= $assigned ?></a></td>
                    <td><a href="<?= seo_admin_h($admin_base) ?>/seo_leads.php?f_task=first_contact&f_counsellor=<?= (int) $p['id'] ?>" class="text-danger font-weight-bold"><?= (int) ($p['pending_first_contact'] ?? 0) ?></a></td>
                    <td><a href="<?= seo_admin_h($admin_base) ?>/seo_leads.php?f_task=followup_today&f_counsellor=<?= (int) $p['id'] ?>" class="text-danger font-weight-bold"><?= (int) ($p['pending_followup_today'] ?? 0) ?></a></td>
                    <td><a href="<?= seo_admin_h($admin_base) ?>/seo_leads.php?f_task=scheduled_today&f_counsellor=<?= (int) $p['id'] ?>"><?= (int) ($p['scheduled_today'] ?? 0) ?></a></td>
                    <td><a href="<?= seo_admin_h($admin_base) ?>/seo_leads.php?f_task=scheduled_tomorrow&f_counsellor=<?= (int) $p['id'] ?>" class="text-primary font-weight-bold"><?= (int) ($p['scheduled_tomorrow'] ?? 0) ?></a></td>
                    <td><?= (int) ($p['contacted_leads'] ?? 0) ?></td>
                    <td><?= (int) ($p['pending_leads'] ?? 0) ?></td>
                    <td><?= (int) ($p['overdue_followups'] ?? 0) ?></td>
                    <td><?= $converted ?></td>
                    <td><?= $assigned > 0 ? seo_admin_h(number_format(100 * $converted / $assigned, 1)) . '%' : '0%' ?></td>
                    <td>â‚¹<?= seo_admin_h(number_format((float) ($p['total_converted_value'] ?? 0), 0)) ?></td>
                    <td><?= seo_admin_h((string) ($p['last_activity'] ?? '')) ?></td>
                    <td><span class="badge badge-<?= (string) $p['status'] === 'active' ? 'success' : 'secondary' ?>"><?= seo_admin_h((string) $p['status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<form method="get" class="card mb-3">
    <div class="card-body row align-items-end">
        <?php if ($crmReady && in_array((string) ($_GET['f_task'] ?? ''), ['first_contact', 'followup_today', 'scheduled_today', 'scheduled_tomorrow'], true)): ?>
            <input type="hidden" name="f_task" value="<?= seo_admin_h((string) $_GET['f_task']) ?>">
        <?php endif; ?>
        <div class="col-md-3 mb-2">
            <label class="small text-muted mb-0">Search</label>
            <input type="search" name="q" class="form-control form-control-sm" value="<?= seo_admin_h((string) ($_GET['q'] ?? '')) ?>" placeholder="Name, mobile, reference">
        </div>
        <div class="col-md-2 mb-2">
            <label class="small text-muted mb-0">Status</label>
            <select name="f_status" class="form-control form-control-sm">
                <option value="">All</option>
                <?php foreach (lead_crm_statuses() as $value => $label): ?>
                    <option value="<?= seo_admin_h($value) ?>"<?= (string) ($_GET['f_status'] ?? '') === $value ? ' selected' : '' ?>><?= seo_admin_h($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($crmReady): ?>
        <div class="col-md-2 mb-2">
            <label class="small text-muted mb-0" for="f-priority">Priority</label>
            <select id="f-priority" name="f_priority" class="form-control form-control-sm">
                <?php foreach (['' => 'All', 'flagged' => 'Important & urgent'] + lead_crm_priority_labels() as $value => $label): ?>
                    <option value="<?= seo_admin_h($value) ?>"<?= (string) ($_GET['f_priority'] ?? '') === $value ? ' selected' : '' ?>><?= seo_admin_h($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 mb-2">
            <label class="small text-muted mb-0">Counsellor</label>
            <select name="f_counsellor" class="form-control form-control-sm">
                <option value="">All</option>
                <?php foreach ($counsellors as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"<?= (int) ($_GET['f_counsellor'] ?? 0) === (int) $c['id'] ? ' selected' : '' ?>><?= seo_admin_h((string) $c['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 mb-2">
            <label class="small text-muted mb-0">Assigned</label>
            <select name="f_assigned" class="form-control form-control-sm">
                <option value="">New received only</option>
                <option value="all"<?= (string) ($_GET['f_assigned'] ?? '') === 'all' ? ' selected' : '' ?>>All</option>
                <option value="assigned"<?= (string) ($_GET['f_assigned'] ?? '') === 'assigned' ? ' selected' : '' ?>>Assigned</option>
                <option value="unassigned"<?= (string) ($_GET['f_assigned'] ?? '') === 'unassigned' ? ' selected' : '' ?>>All unassigned</option>
            </select>
        </div>
        <?php endif; ?>
        <div class="col-md-2 mb-2">
            <label class="small text-muted mb-0">Course</label>
            <select name="f_course" class="form-control form-control-sm"><option value="">All</option><?php foreach ($courses as $v): ?><option value="<?= seo_admin_h($v) ?>"<?= (string) ($_GET['f_course'] ?? '') === $v ? ' selected' : '' ?>><?= seo_admin_h($v) ?></option><?php endforeach; ?></select>
        </div>
        <div class="col-md-2 mb-2">
            <label class="small text-muted mb-0">State</label>
            <select name="f_state" class="form-control form-control-sm"><option value="">All</option><?php foreach ($states as $v): ?><option value="<?= seo_admin_h($v) ?>"<?= (string) ($_GET['f_state'] ?? '') === $v ? ' selected' : '' ?>><?= seo_admin_h($v) ?></option><?php endforeach; ?></select>
        </div>
        <div class="col-md-2 mb-2">
            <label class="small text-muted mb-0">City</label>
            <select name="f_city" class="form-control form-control-sm"><option value="">All</option><?php foreach ($cities as $v): ?><option value="<?= seo_admin_h($v) ?>"<?= (string) ($_GET['f_city'] ?? '') === $v ? ' selected' : '' ?>><?= seo_admin_h($v) ?></option><?php endforeach; ?></select>
        </div>
        <div class="col-md-2 mb-2">
            <label class="small text-muted mb-0">Source</label>
            <select name="f_source" class="form-control form-control-sm"><option value="">All</option><?php foreach ($sources as $v): ?><option value="<?= seo_admin_h($v) ?>"<?= (string) ($_GET['f_source'] ?? '') === $v ? ' selected' : '' ?>><?= seo_admin_h($v) ?></option><?php endforeach; ?></select>
        </div>
        <div class="col-md-2 mb-2"><label class="small text-muted mb-0">From</label><input type="date" name="f_date_from" class="form-control form-control-sm" value="<?= seo_admin_h((string) ($_GET['f_date_from'] ?? '')) ?>"></div>
        <div class="col-md-2 mb-2"><label class="small text-muted mb-0">To</label><input type="date" name="f_date_to" class="form-control form-control-sm" value="<?= seo_admin_h((string) ($_GET['f_date_to'] ?? '')) ?>"></div>
        <?php if ($crmReady): ?>
            <div class="col-md-2 mb-2 pt-4"><label class="small"><input type="checkbox" name="f_overdue" value="1"<?= (string) ($_GET['f_overdue'] ?? '') === '1' ? ' checked' : '' ?>> Overdue only</label></div>
        <?php endif; ?>
        <div class="col-12 mb-1">
            <button class="btn btn-primary btn-sm" type="submit">Apply</button>
            <a class="btn btn-outline-secondary btn-sm" href="<?= seo_admin_h($admin_base) ?>/seo_leads.php">Reset</a>
        </div>
    </div>
</form>

<?php if ($crmReady): ?>
<form method="post" class="card mb-3" id="bulk-assign-form" onsubmit="return confirm('Assign selected leads now? Reassignment reason is required for already-assigned leads.');">
    <input type="hidden" name="return_to" value="<?= seo_admin_h($listReturnTo) ?>">
    <input type="hidden" name="action" value="bulk_assign">
    <input type="hidden" name="csrf_token" value="<?= seo_admin_h($csrf) ?>">
    <div class="card-body py-2 d-flex flex-wrap align-items-end" style="gap:10px;">
        <div><label class="small text-muted mb-0">Bulk assign to</label><select name="bulk_counsellor_id" class="form-control form-control-sm" required><option value="">Select counsellor</option><?php foreach ($counsellors as $c): ?><option value="<?= (int) $c['id'] ?>"><?= seo_admin_h((string) $c['full_name']) ?></option><?php endforeach; ?></select></div>
        <div class="flex-grow-1"><label class="small text-muted mb-0">Reason</label><input name="bulk_reason" class="form-control form-control-sm" placeholder="Required for reassignment"></div>
        <button type="submit" class="btn btn-sm btn-primary">Assign Selected</button>
    </div>
</form>
<?php endif; ?>

<div class="table-responsive">
    <table class="table table-sm table-bordered lead-table">
        <thead class="thead-light">
            <tr>
                <?php if ($crmReady): ?><th style="width:32px;"><input type="checkbox" id="check-all-leads"></th><?php endif; ?>
                <th>Lead</th>
                <th>Contact</th>
                <th>Course / Location</th>
                <th>CRM Summary</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($leads as $L): ?>
            <?php
            $id = (int) ($L['id'] ?? 0);
            $status = (string) ($L['status'] ?? 'new');
            $created = (string) ($L['created_at'] ?? '');
            $isNew = $status === 'new';
            $priority = (string) ($L['priority'] ?? 'normal');
            $priorityBadge = ['urgent' => 'danger', 'high' => 'warning', 'normal' => 'info', 'low' => 'secondary'][$priority] ?? 'secondary';
            $mobile = preg_replace('/\D+/', '', (string) ($L['mobile'] ?? ''));
            $waUrl = 'https://wa.me/91' . $mobile . '?text=' . rawurlencode('Regarding your enquiry for ' . (string) ($L['course'] ?? ''));
            $nextFollow = (string) ($L['next_follow_up_at'] ?? '');
            if ($nextFollow === '' && !empty($L['followup_date'])) {
                $nextFollow = (string) $L['followup_date'];
            }
            ?>
            <tr>
                <?php if ($crmReady): ?><td><input type="checkbox" name="lead_ids[]" value="<?= $id ?>" form="bulk-assign-form"></td><?php endif; ?>
                <td>
                    <?php if ($isNew): ?><span class="badge badge-primary lead-status">New</span><?php endif; ?>
                    <?php if ($crmReady): ?><span class="badge badge-<?= $priorityBadge ?> lead-status"><?= seo_admin_h(lead_crm_priority_labels()[$priority] ?? 'Normal') ?></span><?php endif; ?>
                    <?php if (!empty($L['is_possible_duplicate'])): ?><span class="badge badge-warning lead-status">Duplicate?</span><?php endif; ?>
                    <div class="font-weight-bold"><?= seo_admin_h((string) ($L['name'] ?? '')) ?></div>
                    <div class="small text-muted">Lead #<?= $id ?> Â· <?= seo_admin_h(substr($created, 0, 16)) ?></div>
                    <?php if (!empty($L['reference_no'])): ?><code class="small"><?= seo_admin_h((string) $L['reference_no']) ?></code><?php endif; ?>
                </td>
                <td>
                    <div><?= seo_admin_h((string) ($L['mobile'] ?? '')) ?></div>
                    <?php if (!empty($L['email'])): ?><div class="small text-break"><?= seo_admin_h((string) $L['email']) ?></div><?php endif; ?>
                    <div class="small text-muted"><?= seo_admin_h((string) ($L['source'] ?? '')) ?></div>
                    <a class="btn btn-success btn-sm mt-1" href="<?= seo_admin_h($waUrl) ?>" target="_blank" rel="noopener"><i class="fa fa-whatsapp"></i></a>
                </td>
                <td>
                    <div><?= seo_admin_h((string) ($L['course'] ?? '')) ?></div>
                    <div class="small text-muted"><?= seo_admin_h((string) ($L['state'] ?? '')) ?><?= !empty($L['city']) ? ', ' . seo_admin_h((string) $L['city']) : '' ?><?= !empty($L['district']) ? ' Â· ' . seo_admin_h((string) $L['district']) : '' ?></div>
                </td>
                <td>
                    <span class="badge badge-light border"><?= seo_admin_h(lead_crm_status_label($status)) ?></span>
                    <div class="small">Assigned: <?= seo_admin_h((string) ($L['counsellor_name'] ?? $L['assigned_to'] ?? 'Unassigned')) ?></div>
                    <div class="small">Next: <?= $nextFollow !== '' ? seo_admin_h(substr($nextFollow, 0, 16)) : '<span class="text-muted">None</span>' ?></div>
                    <div class="small">Last: <?= !empty($L['last_contacted_at']) ? seo_admin_h(substr((string) $L['last_contacted_at'], 0, 16)) : '<span class="text-muted">None</span>' ?></div>
                    <?php if ($status === 'converted' && (float) ($L['converted_value'] ?? 0) > 0): ?><div class="small text-success">â‚¹<?= seo_admin_h(number_format((float) $L['converted_value'], 2)) ?></div><?php endif; ?>
                </td>
                <td class="lead-actions">
                    <?php if ($crmReady): ?><button type="button" class="btn btn-primary btn-sm btn-block mb-1 js-manage-lead" data-id="<?= $id ?>">Manage Lead</button><?php endif; ?>
                    <a class="btn btn-outline-primary btn-sm btn-block mb-1" href="<?= seo_admin_h($admin_base) ?>/seo_lead_view.php?id=<?= $id ?>&amp;return_to=<?= rawurlencode($listReturnTo) ?>">View Details</a>
                    <?php if ($crmReady && !empty($L['assigned_counsellor_id'])): ?><button type="button" class="btn btn-outline-secondary btn-sm btn-block mb-1 js-manage-lead" data-id="<?= $id ?>">Reassign</button><?php endif; ?>
                    <?php if ($isSuperAdmin): ?>
                        <form method="post" action="<?= seo_admin_h($admin_base) ?>/seo_leads.php" onsubmit="return confirm('Delete this lead? This cannot be undone.');">
                            <input type="hidden" name="return_to" value="<?= seo_admin_h($listReturnTo) ?>">
                            <input type="hidden" name="action" value="delete_lead">
                            <input type="hidden" name="csrf_token" value="<?= seo_admin_h($csrf) ?>">
                            <input type="hidden" name="lead_id" value="<?= $id ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm btn-block">Delete</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($leads)): ?>
            <tr><td colspan="<?= $crmReady ? 6 : 5 ?>" class="text-center text-muted">No leads match filters.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="lead-drawer-backdrop" id="lead-drawer-backdrop"></div>
<aside class="lead-drawer" id="lead-drawer" aria-hidden="true">
    <div class="lead-drawer-toolbar">
        <strong>Manage Lead</strong>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="lead-drawer-close">Close</button>
    </div>
    <div class="lead-drawer-body" id="lead-drawer-body"><div class="text-muted">Loading...</div></div>
</aside>

<script>
(function(){
    var drawer = document.getElementById('lead-drawer');
    var backdrop = document.getElementById('lead-drawer-backdrop');
    var body = document.getElementById('lead-drawer-body');
    var closeBtn = document.getElementById('lead-drawer-close');
    function openDrawer(id) {
        drawer.classList.add('is-open');
        backdrop.classList.add('is-open');
        body.innerHTML = '<div class="text-muted">Loading...</div>';
        fetch('<?= seo_admin_h($admin_base) ?>/lead_ajax.php?id=' + encodeURIComponent(id), {credentials:'same-origin'})
            .then(function(r){ return r.json(); })
            .then(function(data){ body.innerHTML = data.ok ? data.html : '<div class="alert alert-danger">' + (data.error || 'Could not load lead') + '</div>'; })
            .catch(function(){ body.innerHTML = '<div class="alert alert-danger">Could not load lead.</div>'; });
    }
    function closeDrawer() {
        drawer.classList.remove('is-open');
        backdrop.classList.remove('is-open');
    }
    document.addEventListener('click', function(e){
        var btn = e.target.closest('.js-manage-lead');
        if (btn) { openDrawer(btn.getAttribute('data-id')); }
    });
    document.addEventListener('submit', function(e){
        if (e.target && e.target.id === 'lead-drawer-form') {
            e.preventDefault();
            var msg = document.getElementById('lead-drawer-save-message');
            msg.className = 'small ml-2 text-muted';
            msg.textContent = 'Saving...';
            fetch('<?= seo_admin_h($admin_base) ?>/lead_ajax.php', {method:'POST', body:new FormData(e.target), credentials:'same-origin'})
                .then(function(r){ return r.json(); })
                .then(function(data){
                    if (data.ok) {
                        body.innerHTML = data.html;
                        msg = document.getElementById('lead-drawer-save-message');
                        if (msg) { msg.className = 'small ml-2 text-success'; msg.textContent = 'Saved'; }
                    } else {
                        msg.className = 'small ml-2 text-danger';
                        msg.textContent = data.error || 'Update failed';
                    }
                })
                .catch(function(){ msg.className = 'small ml-2 text-danger'; msg.textContent = 'Update failed'; });
        }
    });
    if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
    if (backdrop) backdrop.addEventListener('click', closeDrawer);
    var checkAll = document.getElementById('check-all-leads');
    if (checkAll) {
        checkAll.addEventListener('change', function(){
            document.querySelectorAll('input[name="lead_ids[]"]').forEach(function(cb){ cb.checked = checkAll.checked; });
        });
    }
})();
</script>

<?php
include __DIR__ . '/seo/includes/layout_bottom.php';
