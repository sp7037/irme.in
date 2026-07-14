<?php
declare(strict_types=1);

require_once __DIR__ . '/seo/includes/bootstrap.php';
require_once __DIR__ . '/../include/seo_leads_admin_actions.php';

/**
 * @internal Admin-only: builds WHERE for list/export (escaped).
 */
function seo_leads_sql_where_clause(mysqli $conn, array $f, array $opts = []): string
{
    $e = static function (mysqli $c, string $s): string {
        return mysqli_real_escape_string($c, $s);
    };
    $fCourse = trim((string) ($f['course'] ?? ''));
    $fState = trim((string) ($f['state'] ?? ''));
    $fStatus = trim((string) ($f['status'] ?? ''));
    $fSource = trim((string) ($f['source'] ?? ''));
    $fPriority = trim((string) ($f['priority'] ?? ''));
    $fFollowupDue = trim((string) ($f['followup_due'] ?? ''));
    $fDateFrom = trim((string) ($f['date_from'] ?? ''));
    $fDateTo = trim((string) ($f['date_to'] ?? ''));

    $parts = ['1=1'];
    if ($fCourse !== '') {
        $parts[] = "course = '" . $e($conn, $fCourse) . "'";
    }
    if ($fState !== '') {
        $parts[] = "state = '" . $e($conn, $fState) . "'";
    }
    $allowedStatus = seo_leads_allowed_statuses();
    if ($fStatus !== '' && in_array($fStatus, $allowedStatus, true)) {
        $parts[] = "status = '" . $e($conn, $fStatus) . "'";
    }
    if ($fSource !== '') {
        $parts[] = "source = '" . $e($conn, $fSource) . "'";
    }
    if ($fPriority !== '' && !empty($opts['has_priority'])) {
        $parts[] = "priority = '" . $e($conn, $fPriority) . "'";
    }
    if ($fFollowupDue === '1') {
        $parts[] = "(followup_date IS NOT NULL AND followup_date <= CURDATE() AND status NOT IN ('converted','not_interested'))";
    }
    if ($fDateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fDateFrom)) {
        $parts[] = "DATE(created_at) >= '" . $e($conn, $fDateFrom) . "'";
    }
    if ($fDateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fDateTo)) {
        $parts[] = "DATE(created_at) <= '" . $e($conn, $fDateTo) . "'";
    }

    return implode(' AND ', $parts);
}

if (!$conn) {
    $pageTitle = 'Lead Management';
    include __DIR__ . '/seo/includes/layout_top.php';
    echo '<div class="alert alert-danger">Database connection unavailable.</div>';
    include __DIR__ . '/seo/includes/layout_bottom.php';
    exit;
}

seo_leads_install_or_upgrade($conn);

// Phase 3: detect which (optional/additive) columns are present so the page
// works both before and after migration 12 has been applied locally.
$leadCols = [];
$lcRes = mysqli_query($conn, 'SHOW COLUMNS FROM seo_leads');
if ($lcRes) {
    while ($lc = mysqli_fetch_assoc($lcRes)) {
        $leadCols[(string) ($lc['Field'] ?? '')] = true;
    }
}
$hasPriority = isset($leadCols['priority']);
$hasReference = isset($leadCols['reference_no']);
$hasEmail = isset($leadCols['email']);
$hasDup = isset($leadCols['is_possible_duplicate']);
$hasRelated = isset($leadCols['related_module']);

// --- POST: delete lead ---
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_lead') {
    $result = seo_leads_process_delete($conn, $_POST);
    $_SESSION['seo_leads_admin_flash'] = $result['ok']
        ? ['type' => 'success', 'msg' => 'Lead deleted successfully.']
        : ['type' => 'danger', 'msg' => (string) ($result['error'] ?? 'Lead could not be deleted.')];
    $redirectQs = array_filter([
        'f_course' => trim((string) ($_GET['f_course'] ?? '')),
        'f_state' => trim((string) ($_GET['f_state'] ?? '')),
        'f_status' => trim((string) ($_GET['f_status'] ?? '')),
        'f_date_from' => trim((string) ($_GET['f_date_from'] ?? '')),
        'f_date_to' => trim((string) ($_GET['f_date_to'] ?? '')),
    ]);
    $redirect = $admin_base . '/seo_leads.php';
    if (!empty($redirectQs)) {
        $redirect .= '?' . http_build_query($redirectQs);
    }
    header('Location: ' . $redirect, true, 302);
    exit;
}

// --- POST: full CRM update ---
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['lead_crm_update'])) {
    $result = seo_leads_process_crm_update($conn, $_POST);
    $_SESSION['seo_leads_admin_flash'] = $result['ok']
        ? ['type' => 'success', 'msg' => 'Lead updated.']
        : ['type' => 'danger', 'msg' => (string) ($result['error'] ?? 'Update failed.')];
    $redirect = (string) ($_SERVER['HTTP_REFERER'] ?? '');
    if ($redirect === '' || stripos($redirect, 'seo_lead') === false) {
        $redirect = $admin_base . '/seo_leads.php';
    } else {
        $refHost = strtolower((string) (parse_url($redirect, PHP_URL_HOST) ?? ''));
        $reqHost = strtolower(preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
        if ($refHost !== '' && $reqHost !== '' && $refHost !== $reqHost) {
            $redirect = $admin_base . '/seo_leads.php';
        }
    }
    header('Location: ' . $redirect, true, 302);
    exit;
}

$fCourse = trim((string) ($_GET['f_course'] ?? ''));
$fState = trim((string) ($_GET['f_state'] ?? ''));
$fStatus = trim((string) ($_GET['f_status'] ?? ''));
$fSource = trim((string) ($_GET['f_source'] ?? ''));
$fPriority = trim((string) ($_GET['f_priority'] ?? ''));
$fFollowupDue = trim((string) ($_GET['f_followup_due'] ?? ''));
$fDateFrom = trim((string) ($_GET['f_date_from'] ?? ''));
$fDateTo = trim((string) ($_GET['f_date_to'] ?? ''));

$leadFilters = [
    'course' => $fCourse,
    'state' => $fState,
    'status' => $fStatus,
    'source' => $fSource,
    'priority' => $fPriority,
    'followup_due' => $fFollowupDue,
    'date_from' => $fDateFrom,
    'date_to' => $fDateTo,
];
$leadWhereOpts = ['has_priority' => $hasPriority];

// --- CSV export ---
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $whereSql = seo_leads_sql_where_clause($conn, $leadFilters, $leadWhereOpts);
    $sql = 'SELECT id, name, mobile, source, course, state, city, page_url, status, notes, followup_date, assigned_to, last_contacted_at, conversion_type, converted_value, created_at FROM seo_leads WHERE ' . $whereSql . ' ORDER BY created_at DESC LIMIT 10000';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename=seo_leads_' . date('Y-m-d_His') . '.csv');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['id', 'name', 'mobile', 'source', 'course', 'state', 'city', 'page_url', 'status', 'notes', 'followup_date', 'assigned_to', 'last_contacted_at', 'conversion_type', 'converted_value', 'created_at']);
    $res = mysqli_query($conn, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            fputcsv($out, [
                $row['id'],
                $row['name'],
                $row['mobile'],
                $row['source'],
                $row['course'],
                $row['state'],
                $row['city'],
                $row['page_url'],
                $row['status'],
                $row['notes'] ?? '',
                $row['followup_date'] ?? '',
                $row['assigned_to'] ?? '',
                $row['last_contacted_at'] ?? '',
                $row['conversion_type'] ?? '',
                $row['converted_value'] ?? '',
                $row['created_at'],
            ]);
        }
    }
    fclose($out);
    exit;
}

// --- KPI cards ---
$statsNew = 0;
$statsFollowupToday = 0;
$statsConverted = 0;
$statsInterested = 0;
$statsTotal = 0;
$statsConvertedSum = 0.0;
$statsConvertedAvg = 0.0;
$convRate = 0.0;

$r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM seo_leads WHERE status = 'new'");
if ($r && $row = mysqli_fetch_assoc($r)) {
    $statsNew = (int) ($row['c'] ?? 0);
}
$r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM seo_leads WHERE followup_date = CURDATE() AND status NOT IN ('converted','not_interested')");
if ($r && $row = mysqli_fetch_assoc($r)) {
    $statsFollowupToday = (int) ($row['c'] ?? 0);
}
$r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM seo_leads WHERE status = 'converted'");
if ($r && $row = mysqli_fetch_assoc($r)) {
    $statsConverted = (int) ($row['c'] ?? 0);
}
$r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM seo_leads WHERE status = 'interested'");
if ($r && $row = mysqli_fetch_assoc($r)) {
    $statsInterested = (int) ($row['c'] ?? 0);
}
$r = mysqli_query($conn, 'SELECT COUNT(*) AS c FROM seo_leads');
if ($r && $row = mysqli_fetch_assoc($r)) {
    $statsTotal = (int) ($row['c'] ?? 0);
}
$r = mysqli_query($conn, 'SELECT COALESCE(SUM(converted_value),0) AS s, COALESCE(AVG(converted_value),0) AS a FROM seo_leads WHERE status = \'converted\' AND converted_value IS NOT NULL');
if ($r && $row = mysqli_fetch_assoc($r)) {
    $statsConvertedSum = (float) ($row['s'] ?? 0);
    $statsConvertedAvg = (float) ($row['a'] ?? 0);
}
if ($statsTotal > 0) {
    $convRate = round(100.0 * $statsConverted / $statsTotal, 1);
}

$statsToday = 0;
$r = mysqli_query($conn, "SELECT COUNT(*) AS c FROM seo_leads WHERE DATE(created_at) = CURDATE()");
if ($r && $row = mysqli_fetch_assoc($r)) {
    $statsToday = (int) ($row['c'] ?? 0);
}

// --- Reports ---
$repByCourse = [];
$r = mysqli_query($conn, 'SELECT course, COUNT(*) AS c FROM seo_leads GROUP BY course ORDER BY c DESC LIMIT 20');
if ($r) {
    while ($row = mysqli_fetch_assoc($r)) {
        $repByCourse[] = $row;
    }
}
$repByState = [];
$r = mysqli_query($conn, 'SELECT state, COUNT(*) AS c FROM seo_leads WHERE TRIM(state) <> \'\' GROUP BY state ORDER BY c DESC LIMIT 20');
if ($r) {
    while ($row = mysqli_fetch_assoc($r)) {
        $repByState[] = $row;
    }
}
$repBySource = [];
$r = mysqli_query($conn, 'SELECT source, COUNT(*) AS c FROM seo_leads GROUP BY source ORDER BY c DESC LIMIT 20');
if ($r) {
    while ($row = mysqli_fetch_assoc($r)) {
        $repBySource[] = $row;
    }
}
$repByStatus = [];
$r = mysqli_query($conn, 'SELECT status, COUNT(*) AS c FROM seo_leads GROUP BY status ORDER BY c DESC');
if ($r) {
    while ($row = mysqli_fetch_assoc($r)) {
        $repByStatus[] = $row;
    }
}
$repTopPages = [];
$r = mysqli_query($conn, 'SELECT page_url, COUNT(*) AS c FROM seo_leads WHERE page_url IS NOT NULL AND TRIM(page_url) <> \'\' GROUP BY page_url ORDER BY c DESC LIMIT 15');
if ($r) {
    while ($row = mysqli_fetch_assoc($r)) {
        $repTopPages[] = $row;
    }
}
$repTopConverting = [];
$r = mysqli_query($conn, 'SELECT page_url, COUNT(*) AS c FROM seo_leads WHERE status = \'converted\' AND page_url IS NOT NULL AND TRIM(page_url) <> \'\' GROUP BY page_url ORDER BY c DESC LIMIT 15');
if ($r) {
    while ($row = mysqli_fetch_assoc($r)) {
        $repTopConverting[] = $row;
    }
}
$repConvByCourse = [];
$r = mysqli_query($conn, 'SELECT course, COUNT(*) AS c, COALESCE(SUM(converted_value),0) AS v FROM seo_leads WHERE status = \'converted\' GROUP BY course ORDER BY v DESC LIMIT 15');
if ($r) {
    while ($row = mysqli_fetch_assoc($r)) {
        $repConvByCourse[] = $row;
    }
}
$repConvByState = [];
$r = mysqli_query($conn, 'SELECT state, COUNT(*) AS c, COALESCE(SUM(converted_value),0) AS v FROM seo_leads WHERE status = \'converted\' AND TRIM(state) <> \'\' GROUP BY state ORDER BY v DESC LIMIT 15');
if ($r) {
    while ($row = mysqli_fetch_assoc($r)) {
        $repConvByState[] = $row;
    }
}

// --- Filter dropdowns ---
$courses = [];
$r = mysqli_query($conn, "SELECT DISTINCT course FROM seo_leads WHERE TRIM(course) <> '' ORDER BY course ASC");
if ($r) {
    while ($row = mysqli_fetch_assoc($r)) {
        $courses[] = (string) $row['course'];
    }
}
$states = [];
$r = mysqli_query($conn, "SELECT DISTINCT state FROM seo_leads WHERE TRIM(state) <> '' ORDER BY state ASC");
if ($r) {
    while ($row = mysqli_fetch_assoc($r)) {
        $states[] = (string) $row['state'];
    }
}
$sources = [];
$r = mysqli_query($conn, "SELECT DISTINCT source FROM seo_leads WHERE TRIM(source) <> '' ORDER BY source ASC");
if ($r) {
    while ($row = mysqli_fetch_assoc($r)) {
        $sources[] = (string) $row['source'];
    }
}

// --- List query ---
$whereSql = seo_leads_sql_where_clause($conn, $leadFilters, $leadWhereOpts);
// SELECT * so the list adapts to whichever additive columns exist (pre/post migration).
$sqlList = 'SELECT * FROM seo_leads WHERE ' . $whereSql . ' ORDER BY created_at DESC LIMIT 500';
$leads = [];
$res = mysqli_query($conn, $sqlList);
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $leads[] = $row;
    }
}

$pageTitle = 'Lead Management';
$filterQuery = array_filter([
    'f_course' => $fCourse,
    'f_state' => $fState,
    'f_status' => $fStatus,
    'f_source' => $fSource,
    'f_priority' => $fPriority,
    'f_followup_due' => $fFollowupDue,
    'f_date_from' => $fDateFrom,
    'f_date_to' => $fDateTo,
]);
$filterQs = http_build_query($filterQuery);

$todayYmd = date('Y-m-d');
$csrf = (string) ($_SESSION['seo_admin_csrf'] ?? '');

include __DIR__ . '/seo/includes/layout_top.php';
?>
<style>
.table-seo-lead--new > td { background: #fff9e6 !important; }
.table-seo-lead--followup > td { background: #ffe8cc !important; }
.seo-lead-badge { font-size: 0.65rem; vertical-align: middle; }
</style>

<?php if (!empty($_SESSION['seo_leads_admin_flash'])): ?>
    <?php $sf = $_SESSION['seo_leads_admin_flash']; unset($_SESSION['seo_leads_admin_flash']); ?>
    <div class="alert alert-<?= ($sf['type'] ?? '') === 'danger' ? 'danger' : 'success' ?> alert-dismissible fade show" role="alert">
        <?= seo_admin_h((string) ($sf['msg'] ?? '')) ?>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
    </div>
<?php endif; ?>

<div class="d-flex justify-content-between mb-3 flex-wrap gap-2 align-items-center">
    <h4 class="mb-0">Lead Management</h4>
    <div>
        <a class="btn btn-sm btn-primary" href="<?= seo_admin_h($admin_base) ?>/lead_add.php">+ Add Lead (WhatsApp / Phone)</a>
        <a class="btn btn-sm btn-outline-secondary" href="<?= seo_admin_h($admin_base) ?>/seo_leads.php?export=csv<?= $filterQs !== '' ? '&' . htmlspecialchars($filterQs, ENT_QUOTES, 'UTF-8') : '' ?>">Export CSV</a>
    </div>
</div>

<div class="row mb-3">
    <div class="col-6 col-md-3 mb-2">
        <div class="card border-warning"><div class="card-body py-2">
            <small class="text-muted">New leads</small>
            <h5 class="mb-0"><?= (int) $statsNew ?></h5>
        </div></div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="card border-danger"><div class="card-body py-2">
            <small class="text-muted">Follow-up due today</small>
            <h5 class="mb-0"><?= (int) $statsFollowupToday ?></h5>
        </div></div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="card border-success"><div class="card-body py-2">
            <small class="text-muted">Converted</small>
            <h5 class="mb-0"><?= (int) $statsConverted ?></h5>
        </div></div>
    </div>
    <div class="col-6 col-md-3 mb-2">
        <div class="card border-info"><div class="card-body py-2">
            <small class="text-muted">Interested</small>
            <h5 class="mb-0"><?= (int) $statsInterested ?></h5>
        </div></div>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-3 mb-2">
        <div class="card"><div class="card-body py-2">
            <small class="text-muted">Total leads</small>
            <h5 class="mb-0"><?= (int) $statsTotal ?></h5>
        </div></div>
    </div>
    <div class="col-md-3 mb-2">
        <div class="card"><div class="card-body py-2">
            <small class="text-muted">Leads today</small>
            <h5 class="mb-0"><?= (int) $statsToday ?></h5>
        </div></div>
    </div>
    <div class="col-md-2 mb-2">
        <div class="card"><div class="card-body py-2">
            <small class="text-muted">Conversion rate</small>
            <h5 class="mb-0"><?= seo_admin_h((string) $convRate) ?>%</h5>
        </div></div>
    </div>
    <div class="col-md-2 mb-2">
        <div class="card"><div class="card-body py-2">
            <small class="text-muted">Total converted value</small>
            <h5 class="mb-0">₹<?= seo_admin_h(number_format($statsConvertedSum, 2)) ?></h5>
        </div></div>
    </div>
    <div class="col-md-2 mb-2">
        <div class="card"><div class="card-body py-2">
            <small class="text-muted">Avg converted value</small>
            <h5 class="mb-0">₹<?= seo_admin_h(number_format($statsConvertedAvg, 2)) ?></h5>
        </div></div>
    </div>
</div>

<div class="row mb-3">
    <div class="col-lg-6 mb-3">
        <div class="card"><div class="card-header py-2">Leads by course</div><div class="card-body py-2" style="max-height:220px;overflow:auto;">
            <table class="table table-sm mb-0"><tbody>
            <?php foreach ($repByCourse as $row): ?>
                <tr><td><?= seo_admin_h((string) ($row['course'] ?? '')) ?></td><td class="text-right"><?= (int) ($row['c'] ?? 0) ?></td></tr>
            <?php endforeach; ?>
            <?php if (empty($repByCourse)): ?><tr><td colspan="2" class="text-muted">No data</td></tr><?php endif; ?>
            </tbody></table>
        </div></div>
    </div>
    <div class="col-lg-6 mb-3">
        <div class="card"><div class="card-header py-2">Leads by state</div><div class="card-body py-2" style="max-height:220px;overflow:auto;">
            <table class="table table-sm mb-0"><tbody>
            <?php foreach ($repByState as $row): ?>
                <tr><td><?= seo_admin_h((string) ($row['state'] ?? '')) ?></td><td class="text-right"><?= (int) ($row['c'] ?? 0) ?></td></tr>
            <?php endforeach; ?>
            <?php if (empty($repByState)): ?><tr><td colspan="2" class="text-muted">No data</td></tr><?php endif; ?>
            </tbody></table>
        </div></div>
    </div>
    <div class="col-lg-4 mb-3">
        <div class="card"><div class="card-header py-2">Leads by source</div><div class="card-body py-2">
            <table class="table table-sm mb-0"><tbody>
            <?php foreach ($repBySource as $row): ?>
                <tr><td><?= seo_admin_h((string) ($row['source'] ?? '')) ?></td><td class="text-right"><?= (int) ($row['c'] ?? 0) ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div></div>
    </div>
    <div class="col-lg-4 mb-3">
        <div class="card"><div class="card-header py-2">Leads by status</div><div class="card-body py-2">
            <table class="table table-sm mb-0"><tbody>
            <?php foreach ($repByStatus as $row): ?>
                <tr><td><?= seo_admin_h((string) ($row['status'] ?? '')) ?></td><td class="text-right"><?= (int) ($row['c'] ?? 0) ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div></div>
    </div>
    <div class="col-lg-4 mb-3">
        <div class="card"><div class="card-header py-2">Top page URLs (lead volume)</div><div class="card-body py-2" style="max-height:200px;overflow:auto;">
            <table class="table table-sm mb-0"><tbody>
            <?php foreach ($repTopPages as $row): ?>
                <tr><td class="small"><?= seo_admin_h((string) ($row['page_url'] ?? '')) ?></td><td class="text-right"><?= (int) ($row['c'] ?? 0) ?></td></tr>
            <?php endforeach; ?>
            <?php if (empty($repTopPages)): ?><tr><td colspan="2" class="text-muted">No data</td></tr><?php endif; ?>
            </tbody></table>
        </div></div>
    </div>
    <div class="col-lg-6 mb-3">
        <div class="card"><div class="card-header py-2">Top converting pages (by count)</div><div class="card-body py-2" style="max-height:200px;overflow:auto;">
            <table class="table table-sm mb-0"><tbody>
            <?php foreach ($repTopConverting as $row): ?>
                <tr><td class="small"><?= seo_admin_h((string) ($row['page_url'] ?? '')) ?></td><td class="text-right"><?= (int) ($row['c'] ?? 0) ?></td></tr>
            <?php endforeach; ?>
            <?php if (empty($repTopConverting)): ?><tr><td colspan="2" class="text-muted">No conversions with page URL yet</td></tr><?php endif; ?>
            </tbody></table>
        </div></div>
    </div>
    <div class="col-lg-3 mb-3">
        <div class="card"><div class="card-header py-2">Converted by course</div><div class="card-body py-2" style="max-height:200px;overflow:auto;">
            <table class="table table-sm mb-0"><tbody>
            <?php foreach ($repConvByCourse as $row): ?>
                <tr>
                    <td><?= seo_admin_h((string) ($row['course'] ?? '')) ?></td>
                    <td class="text-right"><?= (int) ($row['c'] ?? 0) ?></td>
                    <td class="text-right small">₹<?= seo_admin_h(number_format((float) ($row['v'] ?? 0), 0)) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($repConvByCourse)): ?><tr><td colspan="3" class="text-muted">No data</td></tr><?php endif; ?>
            </tbody></table>
        </div></div>
    </div>
    <div class="col-lg-3 mb-3">
        <div class="card"><div class="card-header py-2">Converted value by state</div><div class="card-body py-2" style="max-height:200px;overflow:auto;">
            <table class="table table-sm mb-0"><tbody>
            <?php foreach ($repConvByState as $row): ?>
                <tr>
                    <td><?= seo_admin_h((string) ($row['state'] ?? '')) ?></td>
                    <td class="text-right"><?= (int) ($row['c'] ?? 0) ?></td>
                    <td class="text-right small">₹<?= seo_admin_h(number_format((float) ($row['v'] ?? 0), 0)) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($repConvByState)): ?><tr><td colspan="3" class="text-muted">No data</td></tr><?php endif; ?>
            </tbody></table>
        </div></div>
    </div>
</div>

<form method="get" class="card mb-3">
    <div class="card-body row align-items-end">
        <div class="col-md-3 mb-2">
            <label class="small text-muted mb-0">Course</label>
            <select name="f_course" class="form-control form-control-sm">
                <option value="">All</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= seo_admin_h($c) ?>"<?= $fCourse === $c ? ' selected' : '' ?>><?= seo_admin_h($c) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 mb-2">
            <label class="small text-muted mb-0">State</label>
            <select name="f_state" class="form-control form-control-sm">
                <option value="">All</option>
                <?php foreach ($states as $s): ?>
                    <option value="<?= seo_admin_h($s) ?>"<?= $fState === $s ? ' selected' : '' ?>><?= seo_admin_h($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 mb-2">
            <label class="small text-muted mb-0">Status</label>
            <select name="f_status" class="form-control form-control-sm">
                <option value="">All</option>
                <?php foreach (seo_leads_allowed_statuses() as $st): ?>
                    <option value="<?= seo_admin_h($st) ?>"<?= $fStatus === $st ? ' selected' : '' ?>><?= seo_admin_h($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 mb-2">
            <label class="small text-muted mb-0">Source</label>
            <select name="f_source" class="form-control form-control-sm">
                <option value="">All</option>
                <?php foreach ($sources as $src): ?>
                    <option value="<?= seo_admin_h($src) ?>"<?= $fSource === $src ? ' selected' : '' ?>><?= seo_admin_h($src) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($hasPriority): ?>
        <div class="col-md-2 mb-2">
            <label class="small text-muted mb-0">Priority</label>
            <select name="f_priority" class="form-control form-control-sm">
                <option value="">All</option>
                <?php foreach (['low', 'normal', 'high'] as $pri): ?>
                    <option value="<?= seo_admin_h($pri) ?>"<?= $fPriority === $pri ? ' selected' : '' ?>><?= seo_admin_h($pri) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="col-md-2 mb-2">
            <label class="small text-muted mb-0">Follow-up</label>
            <select name="f_followup_due" class="form-control form-control-sm">
                <option value="">All</option>
                <option value="1"<?= $fFollowupDue === '1' ? ' selected' : '' ?>>Due / overdue</option>
            </select>
        </div>
        <div class="col-md-2 mb-2">
            <label class="small text-muted mb-0">From</label>
            <input type="date" name="f_date_from" class="form-control form-control-sm" value="<?= seo_admin_h($fDateFrom) ?>">
        </div>
        <div class="col-md-2 mb-2">
            <label class="small text-muted mb-0">To</label>
            <input type="date" name="f_date_to" class="form-control form-control-sm" value="<?= seo_admin_h($fDateTo) ?>">
        </div>
        <div class="col-12 mb-1">
            <button type="submit" class="btn btn-primary btn-sm">Apply filters</button>
            <a class="btn btn-outline-secondary btn-sm" href="<?= seo_admin_h($admin_base) ?>/seo_leads.php">Reset</a>
        </div>
    </div>
</form>

<div class="table-responsive">
    <table class="table table-sm table-bordered">
        <thead class="thead-light">
            <tr>
                <th>Lead</th>
                <th>Contact</th>
                <th>Location</th>
                <th>CRM</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($leads as $L): ?>
            <?php
            $mob = preg_replace('/\D+/', '', (string) ($L['mobile'] ?? ''));
            $courseDisp = (string) ($L['course'] ?? '');
            $waText = 'Regarding your enquiry for ' . $courseDisp;
            $waUrl = 'https://wa.me/91' . $mob . '?text=' . rawurlencode($waText);
            $st = (string) ($L['status'] ?? 'new');
            $fu = (string) ($L['followup_date'] ?? '');
            $createdTs = strtotime((string) ($L['created_at'] ?? '')) ?: 0;
            $isNew24h = ($st === 'new') && ($createdTs > strtotime('-1 day'));
            $fuToday = ($fu === $todayYmd);
            $rowClass = '';
            if ($st !== 'converted' && $st !== 'not_interested' && $fuToday) {
                $rowClass = 'table-seo-lead--followup';
            } elseif ($st === 'new') {
                $rowClass = 'table-seo-lead--new';
            }
            $isHot = !in_array($st, ['converted', 'not_interested'], true)
                && (($st === 'interested') || $fuToday || ($isNew24h && $st === 'new'));
            ?>
            <tr class="<?= seo_admin_h($rowClass) ?>">
                <td style="min-width:140px;">
                    <?php if ($st === 'converted'): ?>
                        <span class="badge badge-success seo-lead-badge">CONVERTED</span>
                    <?php endif; ?>
                    <?php if ($st === 'new'): ?>
                        <span class="badge badge-warning seo-lead-badge">NEW</span>
                    <?php endif; ?>
                    <?php if ($isHot): ?>
                        <span class="badge badge-danger seo-lead-badge">HOT</span>
                    <?php endif; ?>
                    <?php if (!empty($L['is_possible_duplicate'])): ?>
                        <span class="badge badge-danger seo-lead-badge" title="<?= seo_admin_h((string) ($L['duplicate_reason'] ?? '')) ?>">POSSIBLE DUPLICATE</span>
                        <?php if (!empty($L['duplicate_of_lead_id'])): ?>
                            <a class="badge badge-light border seo-lead-badge" href="<?= seo_admin_h($admin_base) ?>/seo_lead_view.php?id=<?= (int) $L['duplicate_of_lead_id'] ?>">Original #<?= (int) $L['duplicate_of_lead_id'] ?></a>
                        <?php endif; ?>
                    <?php endif; ?>
                    <div class="font-weight-bold"><?= seo_admin_h((string) ($L['name'] ?? '')) ?></div>
                    <div class="small text-muted">#<?= (int) ($L['id'] ?? 0) ?> · <?= seo_admin_h(substr((string) ($L['created_at'] ?? ''), 0, 16)) ?></div>
                    <?php if (!empty($L['reference_no'])): ?><div class="small"><code><?= seo_admin_h((string) $L['reference_no']) ?></code></div><?php endif; ?>
                </td>
                <td style="min-width:120px;">
                    <?= seo_admin_h((string) ($L['mobile'] ?? '')) ?>
                    <?php if (!empty($L['email'])): ?><div class="small text-break"><?= seo_admin_h((string) $L['email']) ?></div><?php endif; ?>
                    <div class="small"><?= seo_admin_h((string) ($L['source'] ?? '')) ?></div>
                    <?php if (!empty($L['priority']) && $L['priority'] !== 'normal'): ?><span class="badge badge-info seo-lead-badge">Priority: <?= seo_admin_h((string) $L['priority']) ?></span><?php endif; ?>
                </td>
                <td style="min-width:160px;">
                    <div><?= seo_admin_h($courseDisp) ?></div>
                    <div class="small"><?= seo_admin_h((string) ($L['state'] ?? '')) ?><?php if (trim((string) ($L['city'] ?? '')) !== ''): ?>, <?= seo_admin_h((string) ($L['city'] ?? '')) ?><?php endif; ?><?php if (!empty($L['district'])): ?> · <?= seo_admin_h((string) $L['district']) ?><?php endif; ?></div>
                    <?php if (!empty($L['qualification'])): ?><div class="small text-muted"><?= seo_admin_h((string) $L['qualification']) ?></div><?php endif; ?>
                    <?php if (!empty($L['related_module'])): ?><div class="small text-muted">Linked: <?= seo_admin_h((string) $L['related_module']) ?><?= !empty($L['related_record_id']) ? ' #' . seo_admin_h((string) $L['related_record_id']) : '' ?></div><?php endif; ?>
                    <?php if (!empty($L['inquiry_message'])): ?><div class="small text-muted" title="<?= seo_admin_h((string) $L['inquiry_message']) ?>"><?= seo_admin_h(mb_strimwidth((string) $L['inquiry_message'], 0, 60, '…')) ?></div><?php endif; ?>
                </td>
                <td style="min-width:320px;">
                    <form method="post" class="seo-lead-crm-form">
                        <input type="hidden" name="lead_crm_update" value="1">
                        <input type="hidden" name="csrf_token" value="<?= seo_admin_h($csrf) ?>">
                        <input type="hidden" name="lead_id" value="<?= (int) ($L['id'] ?? 0) ?>">
                        <div class="form-row">
                            <div class="col-md-6 mb-1">
                                <label class="small mb-0 text-muted">Status</label>
                                <select name="status" class="form-control form-control-sm">
                                    <?php foreach (seo_leads_allowed_statuses() as $opt): ?>
                                        <option value="<?= seo_admin_h($opt) ?>"<?= $st === $opt ? ' selected' : '' ?>><?= seo_admin_h($opt) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-1">
                                <label class="small mb-0 text-muted">Follow-up date</label>
                                <input type="date" name="followup_date" class="form-control form-control-sm" value="<?= seo_admin_h($fu) ?>">
                            </div>
                            <div class="col-12 mb-1">
                                <label class="small mb-0 text-muted">Notes</label>
                                <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Call notes, next steps..."><?= seo_admin_h((string) ($L['notes'] ?? '')) ?></textarea>
                            </div>
                            <div class="col-md-6 mb-1">
                                <label class="small mb-0 text-muted">Assigned to</label>
                                <input type="text" name="assigned_to" class="form-control form-control-sm" value="<?= seo_admin_h((string) ($L['assigned_to'] ?? '')) ?>" placeholder="Agent name">
                            </div>
                            <div class="col-md-6 mb-1">
                                <label class="small mb-0 text-muted">Conversion type</label>
                                <input type="text" name="conversion_type" class="form-control form-control-sm" value="<?= seo_admin_h((string) ($L['conversion_type'] ?? '')) ?>" placeholder="membership, book, premium...">
                            </div>
                            <div class="col-md-6 mb-1">
                                <label class="small mb-0 text-muted">Converted value (₹)</label>
                                <input type="text" name="converted_value" class="form-control form-control-sm" value="<?= isset($L['converted_value']) && $L['converted_value'] !== null ? seo_admin_h((string) $L['converted_value']) : '' ?>" placeholder="0.00">
                            </div>
                            <div class="col-md-6 mb-1 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary btn-sm">Update</button>
                            </div>
                        </div>
                    </form>
                </td>
                <td style="min-width:100px;">
                    <a class="btn btn-success btn-sm btn-block mb-1" href="<?= seo_admin_h($waUrl) ?>" target="_blank" rel="noopener">WhatsApp</a>
                    <a class="btn btn-outline-primary btn-sm btn-block mb-1" href="<?= seo_admin_h($admin_base) ?>/seo_lead_view.php?id=<?= (int) ($L['id'] ?? 0) ?>">View</a>
                    <form method="post" action="<?= seo_admin_h($admin_base) ?>/seo_leads.php<?= $filterQs !== '' ? '?' . htmlspecialchars($filterQs, ENT_QUOTES, 'UTF-8') : '' ?>" class="mb-0"
                          onsubmit="return confirm('Are you sure you want to delete this lead? This action cannot be undone.');">
                        <input type="hidden" name="action" value="delete_lead">
                        <input type="hidden" name="csrf_token" value="<?= seo_admin_h($csrf) ?>">
                        <input type="hidden" name="lead_id" value="<?= (int) ($L['id'] ?? 0) ?>">
                        <button type="submit" class="btn btn-danger btn-sm btn-block">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($leads)): ?>
            <tr><td colspan="5" class="text-center text-muted">No leads match filters.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<p class="small text-muted mb-0">Row colours: <span class="badge" style="background:#fff9e6;">&nbsp;</span> new &nbsp; <span class="badge" style="background:#ffe8cc;">&nbsp;</span> follow-up due today (not closed). Last contacted is set on each Update. Export CSV includes all CRM fields.</p>

<?php
include __DIR__ . '/seo/includes/layout_bottom.php';
