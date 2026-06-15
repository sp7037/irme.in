<?php
declare(strict_types=1);

require_once __DIR__ . '/seo/includes/bootstrap.php';
require_once __DIR__ . '/../include/lead_counsellor_crm.php';

$pageTitle = 'Lead Reports';
if (!$conn) {
    include __DIR__ . '/seo/includes/layout_top.php';
    echo '<div class="alert alert-danger">Database connection unavailable.</div>';
    include __DIR__ . '/seo/includes/layout_bottom.php';
    exit;
}

$crmReady = lead_crm_module_ready($conn);
$from = trim((string) ($_GET['from'] ?? ''));
$to = trim((string) ($_GET['to'] ?? ''));
$where = ['1=1'];
$types = '';
$values = [];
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
$whereSql = implode(' AND ', $where);

function lead_report_rows(mysqli $conn, string $sql, string $types, array $values): array
{
    return lead_crm_prepared_all($conn, $sql, $types, $values);
}

$reports = [
    'Leads by status' => lead_report_rows($conn, "SELECT sl.status AS label, COUNT(*) total, COALESCE(SUM(sl.converted_value),0) value FROM seo_leads sl WHERE {$whereSql} GROUP BY sl.status ORDER BY total DESC", $types, $values),
    'Lead source report' => lead_report_rows($conn, "SELECT sl.source AS label, COUNT(*) total, COALESCE(SUM(sl.converted_value),0) value FROM seo_leads sl WHERE {$whereSql} GROUP BY sl.source ORDER BY total DESC", $types, $values),
    'Course-wise report' => lead_report_rows($conn, "SELECT sl.course AS label, COUNT(*) total, COALESCE(SUM(sl.converted_value),0) value FROM seo_leads sl WHERE {$whereSql} GROUP BY sl.course ORDER BY total DESC LIMIT 100", $types, $values),
    'City/state report' => lead_report_rows($conn, "SELECT CONCAT(IFNULL(sl.state,''), ' / ', IFNULL(sl.city,'')) AS label, COUNT(*) total, COALESCE(SUM(sl.converted_value),0) value FROM seo_leads sl WHERE {$whereSql} GROUP BY sl.state, sl.city ORDER BY total DESC LIMIT 100", $types, $values),
    'Follow-ups due' => lead_report_rows($conn, "SELECT DATE(" . ($crmReady ? 'sl.next_follow_up_at' : 'sl.followup_date') . ") AS label, COUNT(*) total, 0 value FROM seo_leads sl WHERE {$whereSql} AND " . ($crmReady ? 'sl.next_follow_up_at' : 'sl.followup_date') . " IS NOT NULL GROUP BY DATE(" . ($crmReady ? 'sl.next_follow_up_at' : 'sl.followup_date') . ") ORDER BY label ASC LIMIT 60", $types, $values),
    'Overdue follow-ups' => lead_report_rows($conn, "SELECT sl.status AS label, COUNT(*) total, 0 value FROM seo_leads sl WHERE {$whereSql} AND " . ($crmReady ? "sl.next_follow_up_at < NOW() AND sl.status NOT IN ('converted','closed','fake','duplicate')" : "sl.followup_date < CURDATE() AND sl.status NOT IN ('converted','not_interested')") . " GROUP BY sl.status ORDER BY total DESC", $types, $values),
    'Conversion report' => lead_report_rows($conn, "SELECT IFNULL(sl.conversion_type,'') AS label, COUNT(*) total, COALESCE(SUM(sl.converted_value),0) value FROM seo_leads sl WHERE {$whereSql} AND sl.status='converted' GROUP BY sl.conversion_type ORDER BY value DESC", $types, $values),
];
if ($crmReady) {
    $reports = ['Leads by counsellor' => lead_report_rows($conn, "SELECT c.full_name AS label, COUNT(sl.id) total, COALESCE(SUM(CASE WHEN sl.status='converted' THEN sl.converted_value ELSE 0 END),0) value FROM counsellors c LEFT JOIN seo_leads sl ON sl.assigned_counsellor_id=c.id AND {$whereSql} GROUP BY c.id, c.full_name ORDER BY total DESC", $types, $values)] + $reports;
}

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename=lead_reports_' . date('Y-m-d_His') . '.csv');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['report', 'label', 'total', 'value']);
    foreach ($reports as $name => $rows) {
        foreach ($rows as $row) {
            fputcsv($out, [lead_crm_csv_cell($name), lead_crm_csv_cell($row['label'] ?? ''), (int) ($row['total'] ?? 0), (float) ($row['value'] ?? 0)]);
        }
    }
    fclose($out);
    exit;
}

include __DIR__ . '/seo/includes/layout_top.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4>Lead Reports</h4>
    <a class="btn btn-outline-secondary btn-sm" href="<?= seo_admin_h($admin_base) ?>/lead_reports.php?export=csv<?= $from !== '' ? '&from=' . seo_admin_h($from) : '' ?><?= $to !== '' ? '&to=' . seo_admin_h($to) : '' ?>">Export CSV</a>
</div>
<form method="get" class="card mb-3"><div class="card-body form-inline">
    <label class="mr-2">From</label><input type="date" name="from" value="<?= seo_admin_h($from) ?>" class="form-control form-control-sm mr-2">
    <label class="mr-2">To</label><input type="date" name="to" value="<?= seo_admin_h($to) ?>" class="form-control form-control-sm mr-2">
    <button class="btn btn-primary btn-sm">Apply</button>
</div></form>
<div class="row">
<?php foreach ($reports as $name => $rows): ?>
    <div class="col-lg-6 mb-3"><div class="card"><div class="card-header py-2"><?= seo_admin_h($name) ?></div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Label</th><th>Total</th><th>Value</th></tr></thead><tbody>
    <?php foreach ($rows as $row): ?><tr><td><?= seo_admin_h((string) ($row['label'] ?? '')) ?></td><td><?= (int) ($row['total'] ?? 0) ?></td><td>₹<?= seo_admin_h(number_format((float) ($row['value'] ?? 0), 0)) ?></td></tr><?php endforeach; ?>
    <?php if (empty($rows)): ?><tr><td colspan="3" class="text-muted">No data</td></tr><?php endif; ?>
    </tbody></table></div></div></div>
<?php endforeach; ?>
</div>
<?php include __DIR__ . '/seo/includes/layout_bottom.php'; ?>
