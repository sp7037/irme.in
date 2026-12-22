<?php
declare(strict_types=1);

require_once __DIR__ . '/seo/includes/bootstrap.php';
require_once __DIR__ . '/../include/seo_leads_admin_actions.php';
require_once __DIR__ . '/../include/lead_list_navigation.php';

if (!$conn) {
    $pageTitle = 'Lead';
    include __DIR__ . '/seo/includes/layout_top.php';
    echo '<div class="alert alert-danger">Database connection unavailable.</div>';
    include __DIR__ . '/seo/includes/layout_bottom.php';
    exit;
}

seo_leads_install_or_upgrade($conn);
$returnTo = lead_list_return_url((string) ($_POST['return_to'] ?? $_GET['return_to'] ?? ''), $admin_base . '/seo_leads.php');
$returnQuery = '&return_to=' . rawurlencode($returnTo);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_lead') {
    $result = seo_leads_process_delete($conn, $_POST);
    if ($result['ok']) {
        $_SESSION['seo_leads_admin_flash'] = ['type' => 'success', 'msg' => 'Lead deleted successfully.'];
        header('Location: ' . $returnTo, true, 302);
        exit;
    }
    $_SESSION['seo_leads_admin_flash'] = ['type' => 'danger', 'msg' => (string) ($result['error'] ?? 'Lead could not be deleted.')];
    $backId = (int) ($_POST['lead_id'] ?? 0);
    if ($backId > 0) {
        header('Location: ' . $admin_base . '/seo_lead_view.php?id=' . $backId . $returnQuery, true, 302);
    } else {
        header('Location: ' . $returnTo, true, 302);
    }
    exit;
}

$id = (int) ($_GET['id'] ?? 0);
if ($id < 1) {
    header('Location: ' . $returnTo, true, 302);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['lead_crm_update'])) {
    $result = seo_leads_process_crm_update($conn, $_POST);
    $_SESSION['seo_leads_admin_flash'] = $result['ok']
        ? ['type' => 'success', 'msg' => 'Lead updated.']
        : ['type' => 'danger', 'msg' => (string) ($result['error'] ?? 'Update failed.')];
    header('Location: ' . $admin_base . '/seo_lead_view.php?id=' . $id . $returnQuery, true, 302);
    exit;
}

$res = mysqli_query($conn, 'SELECT * FROM seo_leads WHERE id = ' . $id . ' LIMIT 1');
$lead = $res ? mysqli_fetch_assoc($res) : null;

if (!$lead) {
    header('Location: ' . $returnTo, true, 302);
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
        <a class="btn btn-sm btn-outline-secondary" href="<?= seo_admin_h($returnTo) ?>">&larr; Back to filtered list</a>
        <a class="btn btn-sm btn-success" href="<?= seo_admin_h($waUrl) ?>" target="_blank" rel="noopener">WhatsApp</a>
        <form method="post" action="<?= seo_admin_h($admin_base) ?>/seo_lead_view.php?id=<?= (int) $id ?><?= seo_admin_h($returnQuery) ?>" class="d-inline"
              onsubmit="return confirm('Are you sure you want to delete this lead? This action cannot be undone.');">
            <input type="hidden" name="action" value="delete_lead">
            <input type="hidden" name="csrf_token" value="<?= seo_admin_h($csrf) ?>">
            <input type="hidden" name="lead_id" value="<?= (int) $id ?>">
            <button type="submit" class="btn btn-sm btn-danger">Delete Lead</button>
        </form>
    </div>
</div>

<?php if (!empty($lead['is_possible_duplicate'])): ?>
    <div class="alert alert-warning">
        <strong>Possible duplicate.</strong>
        <?= seo_admin_h((string) ($lead['duplicate_reason'] ?? '')) ?>
        <?php if (!empty($lead['duplicate_of_lead_id'])): ?>
            (see <a href="<?= seo_admin_h($admin_base) ?>/seo_lead_view.php?id=<?= (int) $lead['duplicate_of_lead_id'] ?><?= seo_admin_h($returnQuery) ?>">lead #<?= (int) $lead['duplicate_of_lead_id'] ?></a>)
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="card mb-3">
    <div class="card-body">
        <dl class="row mb-0 small">
            <?php if (!empty($lead['reference_no'])): ?><dt class="col-sm-3">Reference</dt><dd class="col-sm-9"><code><?= seo_admin_h((string) $lead['reference_no']) ?></code></dd><?php endif; ?>
            <dt class="col-sm-3">Name</dt><dd class="col-sm-9"><?= seo_admin_h((string) ($lead['name'] ?? '')) ?></dd>
            <dt class="col-sm-3">Mobile</dt><dd class="col-sm-9"><?= seo_admin_h((string) ($lead['mobile'] ?? '')) ?></dd>
            <?php if (array_key_exists('email', $lead) && trim((string) $lead['email']) !== ''): ?><dt class="col-sm-3">Email</dt><dd class="col-sm-9"><?= seo_admin_h((string) $lead['email']) ?></dd><?php endif; ?>
            <dt class="col-sm-3">Source</dt><dd class="col-sm-9"><?= seo_admin_h((string) ($lead['source'] ?? '')) ?><?php if (!empty($lead['priority']) && $lead['priority'] !== 'normal'): ?> · <span class="badge badge-info">Priority: <?= seo_admin_h(lead_crm_priority_labels()[$lead['priority']] ?? 'Normal') ?></span><?php endif; ?></dd>
            <dt class="col-sm-3">Course</dt><dd class="col-sm-9"><?= seo_admin_h((string) ($lead['course'] ?? '')) ?><?php if (!empty($lead['study_mode'])): ?> · <?= seo_admin_h((string) $lead['study_mode']) ?><?php endif; ?></dd>
            <dt class="col-sm-3">State / City</dt><dd class="col-sm-9"><?= seo_admin_h((string) ($lead['state'] ?? '')) ?><?php if (trim((string) ($lead['city'] ?? '')) !== ''): ?>, <?= seo_admin_h((string) ($lead['city'] ?? '')) ?><?php endif; ?><?php if (!empty($lead['district'])): ?> · District: <?= seo_admin_h((string) $lead['district']) ?><?php endif; ?><?php if (!empty($lead['pin_code'])): ?> · PIN: <?= seo_admin_h((string) $lead['pin_code']) ?><?php endif; ?></dd>
            <?php if (!empty($lead['qualification'])): ?><dt class="col-sm-3">Qualification</dt><dd class="col-sm-9"><?= seo_admin_h((string) $lead['qualification']) ?></dd><?php endif; ?>
            <?php if (!empty($lead['inquiry_message'])): ?><dt class="col-sm-3">Inquiry message</dt><dd class="col-sm-9 text-break"><?= nl2br(seo_admin_h((string) $lead['inquiry_message'])) ?></dd><?php endif; ?>
            <?php if (!empty($lead['related_module'])): ?><dt class="col-sm-3">Linked record</dt><dd class="col-sm-9"><?= seo_admin_h((string) $lead['related_module']) ?><?= !empty($lead['related_record_id']) ? ' #' . seo_admin_h((string) $lead['related_record_id']) : '' ?></dd><?php endif; ?>
            <?php if (!empty($lead['admission_status'])): ?><dt class="col-sm-3">Admission status</dt><dd class="col-sm-9"><?= seo_admin_h((string) $lead['admission_status']) ?></dd><?php endif; ?>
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
                    <?php foreach (lead_crm_statuses() as $opt => $label): ?>
                        <option value="<?= seo_admin_h($opt) ?>"<?= ((string) ($lead['status'] ?? '')) === $opt ? ' selected' : '' ?>><?= seo_admin_h($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (lead_crm_module_ready($conn)): ?>
            <div class="col-md-4 mb-2">
                <label class="small" for="lead-priority">Priority</label>
                <select id="lead-priority" name="priority" class="form-control form-control-sm">
                    <?php foreach (lead_crm_priority_labels() as $value => $label): ?>
                        <option value="<?= seo_admin_h($value) ?>"<?= ($lead['priority'] ?? 'normal') === $value ? ' selected' : '' ?>><?= seo_admin_h($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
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
