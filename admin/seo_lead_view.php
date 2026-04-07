<?php
declare(strict_types=1);

require_once __DIR__ . '/seo/includes/bootstrap.php';
require_once __DIR__ . '/../include/seo_leads_admin_actions.php';

if (!$conn) {
    $pageTitle = 'Lead';
    include __DIR__ . '/seo/includes/layout_top.php';
    echo '<div class="alert alert-danger">Database connection unavailable.</div>';
    include __DIR__ . '/seo/includes/layout_bottom.php';
    exit;
}

seo_leads_install_or_upgrade($conn);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_lead') {
    $result = seo_leads_process_delete($conn, $_POST);
    if ($result['ok']) {
        $_SESSION['seo_leads_admin_flash'] = ['type' => 'success', 'msg' => 'Lead deleted successfully.'];
        header('Location: ' . $admin_base . '/seo_leads.php', true, 302);
        exit;
    }
    $_SESSION['seo_leads_admin_flash'] = ['type' => 'danger', 'msg' => (string) ($result['error'] ?? 'Lead could not be deleted.')];
    $backId = (int) ($_POST['lead_id'] ?? 0);
    if ($backId > 0) {
        header('Location: ' . $admin_base . '/seo_lead_view.php?id=' . $backId, true, 302);
    } else {
        header('Location: ' . $admin_base . '/seo_leads.php', true, 302);
    }
    exit;
}

$id = (int) ($_GET['id'] ?? 0);
if ($id < 1) {
    header('Location: ' . $admin_base . '/seo_leads.php', true, 302);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['lead_crm_update'])) {
    $result = seo_leads_process_crm_update($conn, $_POST);
    $_SESSION['seo_leads_admin_flash'] = $result['ok']
        ? ['type' => 'success', 'msg' => 'Lead updated.']
        : ['type' => 'danger', 'msg' => (string) ($result['error'] ?? 'Update failed.')];
    header('Location: ' . $admin_base . '/seo_lead_view.php?id=' . $id, true, 302);
    exit;
}

$res = mysqli_query($conn, 'SELECT * FROM seo_leads WHERE id = ' . $id . ' LIMIT 1');
$lead = $res ? mysqli_fetch_assoc($res) : null;

if (!$lead) {
    header('Location: ' . $admin_base . '/seo_leads.php', true, 302);
    exit;
}

$mob = preg_replace('/\D+/', '', (string) ($lead['mobile'] ?? ''));
$courseDisp = (string) ($lead['course'] ?? '');
$waUrl = 'https://wa.me/91' . $mob . '?text=' . rawurlencode('Regarding your enquiry for ' . $courseDisp);
$csrf = (string) ($_SESSION['seo_admin_csrf'] ?? '');
$pageTitle = 'Lead #' . $id;

include __DIR__ . '/seo/includes/layout_top.php';
?>
<?php if (!empty($_SESSION['seo_leads_admin_flash'])): ?>
    <?php $sf = $_SESSION['seo_leads_admin_flash']; unset($_SESSION['seo_leads_admin_flash']); ?>
    <div class="alert alert-<?= ($sf['type'] ?? '') === 'danger' ? 'danger' : 'success' ?> alert-dismissible fade show" role="alert">
        <?= seo_admin_h((string) ($sf['msg'] ?? '')) ?>
        <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
    </div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 class="mb-0">Lead #<?= (int) $id ?></h4>
    <div class="d-flex flex-wrap gap-2 align-items-center">
        <a class="btn btn-sm btn-outline-secondary" href="<?= seo_admin_h($admin_base) ?>/seo_leads.php">&larr; Back to list</a>
        <a class="btn btn-sm btn-success" href="<?= seo_admin_h($waUrl) ?>" target="_blank" rel="noopener">WhatsApp</a>
        <form method="post" action="<?= seo_admin_h($admin_base) ?>/seo_lead_view.php?id=<?= (int) $id ?>" class="d-inline"
              onsubmit="return confirm('Are you sure you want to delete this lead? This action cannot be undone.');">
            <input type="hidden" name="action" value="delete_lead">
            <input type="hidden" name="csrf_token" value="<?= seo_admin_h($csrf) ?>">
            <input type="hidden" name="lead_id" value="<?= (int) $id ?>">
            <button type="submit" class="btn btn-sm btn-danger">Delete Lead</button>
        </form>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <dl class="row mb-0 small">
            <dt class="col-sm-3">Name</dt><dd class="col-sm-9"><?= seo_admin_h((string) ($lead['name'] ?? '')) ?></dd>
            <dt class="col-sm-3">Mobile</dt><dd class="col-sm-9"><?= seo_admin_h((string) ($lead['mobile'] ?? '')) ?></dd>
            <dt class="col-sm-3">Source</dt><dd class="col-sm-9"><?= seo_admin_h((string) ($lead['source'] ?? '')) ?></dd>
            <dt class="col-sm-3">Course</dt><dd class="col-sm-9"><?= seo_admin_h((string) ($lead['course'] ?? '')) ?></dd>
            <dt class="col-sm-3">State / City</dt><dd class="col-sm-9"><?= seo_admin_h((string) ($lead['state'] ?? '')) ?><?php if (trim((string) ($lead['city'] ?? '')) !== ''): ?>, <?= seo_admin_h((string) ($lead['city'] ?? '')) ?><?php endif; ?></dd>
            <dt class="col-sm-3">Page URL</dt><dd class="col-sm-9 text-break"><?= seo_admin_h((string) ($lead['page_url'] ?? '')) ?></dd>
            <dt class="col-sm-3">Created</dt><dd class="col-sm-9"><?= seo_admin_h((string) ($lead['created_at'] ?? '')) ?></dd>
            <dt class="col-sm-3">Last contacted</dt><dd class="col-sm-9"><?= seo_admin_h((string) ($lead['last_contacted_at'] ?? '')) ?></dd>
        </dl>
    </div>
</div>

<form method="post" class="card">
    <div class="card-header">Update CRM</div>
    <div class="card-body">
        <input type="hidden" name="lead_crm_update" value="1">
        <input type="hidden" name="csrf_token" value="<?= seo_admin_h($csrf) ?>">
        <input type="hidden" name="lead_id" value="<?= (int) $id ?>">
        <div class="form-row">
            <div class="col-md-4 mb-2">
                <label class="small">Status</label>
                <select name="status" class="form-control form-control-sm">
                    <?php foreach (seo_leads_allowed_statuses() as $opt): ?>
                        <option value="<?= seo_admin_h($opt) ?>"<?= ((string) ($lead['status'] ?? '')) === $opt ? ' selected' : '' ?>><?= seo_admin_h($opt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 mb-2">
                <label class="small">Follow-up date</label>
                <input type="date" name="followup_date" class="form-control form-control-sm" value="<?= seo_admin_h((string) ($lead['followup_date'] ?? '')) ?>">
            </div>
            <div class="col-md-4 mb-2">
                <label class="small">Assigned to</label>
                <input type="text" name="assigned_to" class="form-control form-control-sm" value="<?= seo_admin_h((string) ($lead['assigned_to'] ?? '')) ?>">
            </div>
            <div class="col-md-6 mb-2">
                <label class="small">Conversion type</label>
                <input type="text" name="conversion_type" class="form-control form-control-sm" value="<?= seo_admin_h((string) ($lead['conversion_type'] ?? '')) ?>" placeholder="membership, book, premium consultation...">
            </div>
            <div class="col-md-6 mb-2">
                <label class="small">Converted value (₹)</label>
                <input type="text" name="converted_value" class="form-control form-control-sm" value="<?= isset($lead['converted_value']) && $lead['converted_value'] !== null ? seo_admin_h((string) $lead['converted_value']) : '' ?>">
            </div>
            <div class="col-12 mb-2">
                <label class="small">Notes</label>
                <textarea name="notes" class="form-control form-control-sm" rows="5"><?= seo_admin_h((string) ($lead['notes'] ?? '')) ?></textarea>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Save</button>
    </div>
</form>

<?php
include __DIR__ . '/seo/includes/layout_bottom.php';
