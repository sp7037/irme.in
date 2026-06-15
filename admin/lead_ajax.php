<?php
declare(strict_types=1);

require_once __DIR__ . '/seo/includes/bootstrap.php';
require_once __DIR__ . '/../include/seo_leads_admin_actions.php';
require_once __DIR__ . '/../include/lead_counsellor_crm.php';

header('Content-Type: application/json; charset=UTF-8');

function lead_ajax_send(array $payload): void
{
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

function lead_ajax_render_detail(mysqli $conn, int $leadId, string $adminBase): string
{
    $lead = lead_crm_get_lead_detail($conn, $leadId, null);
    if (!$lead) {
        return '<div class="alert alert-warning">Lead not found.</div>';
    }

    $counsellors = lead_crm_active_counsellors($conn);
    $csrf = lead_crm_admin_csrf();
    $status = (string) ($lead['status'] ?? 'new');
    $nextFollow = (string) ($lead['next_follow_up_at'] ?? '');
    if ($nextFollow === '' && !empty($lead['followup_date'])) {
        $nextFollow = (string) $lead['followup_date'] . ' 09:00:00';
    }
    $followDate = $nextFollow !== '' ? substr($nextFollow, 0, 10) : '';
    $followTime = $nextFollow !== '' ? substr($nextFollow, 11, 5) : '';
    $mobile = preg_replace('/\D+/', '', (string) ($lead['mobile'] ?? ''));
    $waUrl = 'https://wa.me/91' . $mobile . '?text=' . rawurlencode('Regarding your enquiry for ' . (string) ($lead['course'] ?? ''));

    ob_start();
    ?>
    <div class="lead-drawer-head">
        <div>
            <h5 class="mb-1"><?= lead_crm_h((string) ($lead['name'] ?? 'Lead')) ?></h5>
            <div class="text-muted small">#<?= (int) ($lead['id'] ?? 0) ?><?= !empty($lead['reference_no']) ? ' · ' . lead_crm_h((string) $lead['reference_no']) : '' ?></div>
        </div>
        <a class="btn btn-success btn-sm" href="<?= lead_crm_h($waUrl) ?>" target="_blank" rel="noopener"><i class="fa fa-whatsapp"></i> WhatsApp</a>
    </div>

    <div class="lead-drawer-section">
        <h6>Lead Details</h6>
        <dl class="row small mb-0">
            <dt class="col-4">Mobile</dt><dd class="col-8"><?= lead_crm_h((string) ($lead['mobile'] ?? '')) ?></dd>
            <dt class="col-4">Email</dt><dd class="col-8 text-break"><?= lead_crm_h((string) ($lead['email'] ?? '')) ?></dd>
            <dt class="col-4">Course</dt><dd class="col-8"><?= lead_crm_h((string) ($lead['course'] ?? '')) ?></dd>
            <dt class="col-4">Location</dt><dd class="col-8"><?= lead_crm_h(trim((string) ($lead['state'] ?? '') . ', ' . (string) ($lead['city'] ?? '') . ' ' . (string) ($lead['district'] ?? ''))) ?></dd>
            <dt class="col-4">Source</dt><dd class="col-8"><?= lead_crm_h((string) ($lead['source'] ?? '')) ?></dd>
            <dt class="col-4">Submitted</dt><dd class="col-8"><?= lead_crm_h((string) ($lead['created_at'] ?? '')) ?></dd>
            <?php if (!empty($lead['inquiry_message'])): ?>
                <dt class="col-4">Message</dt><dd class="col-8 text-break"><?= nl2br(lead_crm_h((string) $lead['inquiry_message'])) ?></dd>
            <?php endif; ?>
            <?php if (!empty($lead['page_url'])): ?>
                <dt class="col-4">Page</dt><dd class="col-8 text-break"><?= lead_crm_h((string) $lead['page_url']) ?></dd>
            <?php endif; ?>
        </dl>
    </div>

    <form id="lead-drawer-form">
        <input type="hidden" name="csrf_token" value="<?= lead_crm_h($csrf) ?>">
        <input type="hidden" name="lead_id" value="<?= (int) ($lead['id'] ?? 0) ?>">

        <div class="lead-drawer-section">
            <h6>Assignment</h6>
            <div class="form-row">
                <div class="col-md-7 mb-2">
                    <label class="small text-muted">Assign to counsellor</label>
                    <select name="counsellor_id" class="form-control form-control-sm">
                        <option value="">Unassigned</option>
                        <?php foreach ($counsellors as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"<?= (int) ($lead['assigned_counsellor_id'] ?? 0) === (int) $c['id'] ? ' selected' : '' ?>>
                                <?= lead_crm_h((string) $c['full_name']) ?> (<?= lead_crm_h((string) $c['counsellor_code']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5 mb-2">
                    <label class="small text-muted">Current</label>
                    <input class="form-control form-control-sm" readonly value="<?= lead_crm_h((string) ($lead['counsellor_name'] ?? $lead['assigned_to'] ?? 'Unassigned')) ?>">
                </div>
                <div class="col-12 mb-2">
                    <label class="small text-muted">Reassignment reason</label>
                    <input type="text" name="reassignment_reason" class="form-control form-control-sm" placeholder="Required when changing counsellor">
                </div>
            </div>
        </div>

        <div class="lead-drawer-section">
            <h6>CRM Update</h6>
            <div class="form-row">
                <div class="col-md-4 mb-2">
                    <label class="small text-muted">Status</label>
                    <select name="status" class="form-control form-control-sm">
                        <?php foreach (lead_crm_statuses() as $value => $label): ?>
                            <option value="<?= lead_crm_h($value) ?>"<?= $status === $value ? ' selected' : '' ?>><?= lead_crm_h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-2">
                    <label class="small text-muted">Follow-up date</label>
                    <input type="date" name="followup_date" class="form-control form-control-sm" value="<?= lead_crm_h($followDate) ?>">
                </div>
                <div class="col-md-4 mb-2">
                    <label class="small text-muted">Follow-up time</label>
                    <input type="time" name="followup_time" class="form-control form-control-sm" value="<?= lead_crm_h($followTime) ?>">
                </div>
                <div class="col-md-4 mb-2">
                    <label class="small text-muted">Priority</label>
                    <select name="priority" class="form-control form-control-sm">
                        <?php foreach (['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'] as $value => $label): ?>
                            <option value="<?= lead_crm_h($value) ?>"<?= (string) ($lead['priority'] ?? 'normal') === $value ? ' selected' : '' ?>><?= lead_crm_h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-2">
                    <label class="small text-muted">Contact method</label>
                    <select name="contact_method" class="form-control form-control-sm">
                        <?php foreach (['' => 'Select', 'phone' => 'Phone', 'whatsapp' => 'WhatsApp', 'email' => 'Email', 'walk_in' => 'Walk-in'] as $value => $label): ?>
                            <option value="<?= lead_crm_h($value) ?>"<?= (string) ($lead['contact_method'] ?? '') === $value ? ' selected' : '' ?>><?= lead_crm_h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4 mb-2">
                    <label class="small text-muted">Lead quality</label>
                    <select name="lead_quality" class="form-control form-control-sm">
                        <?php foreach (['' => 'Select', 'hot' => 'Hot', 'warm' => 'Warm', 'cold' => 'Cold', 'invalid' => 'Invalid'] as $value => $label): ?>
                            <option value="<?= lead_crm_h($value) ?>"<?= (string) ($lead['lead_quality'] ?? '') === $value ? ' selected' : '' ?>><?= lead_crm_h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-2">
                    <label class="small text-muted">Conversion type</label>
                    <input type="text" name="conversion_type" class="form-control form-control-sm" value="<?= lead_crm_h((string) ($lead['conversion_type'] ?? '')) ?>">
                </div>
                <div class="col-md-6 mb-2">
                    <label class="small text-muted">Converted value</label>
                    <input type="text" name="converted_value" class="form-control form-control-sm" value="<?= lead_crm_h((string) ($lead['converted_value'] ?? '')) ?>">
                </div>
                <div class="col-12 mb-2">
                    <label class="small text-muted">Closure / fake reason</label>
                    <input type="text" name="closure_reason" class="form-control form-control-sm" value="<?= lead_crm_h((string) ($lead['closure_reason'] ?? '')) ?>">
                </div>
                <div class="col-12 mb-2">
                    <label class="small text-muted">New note</label>
                    <textarea name="notes" rows="3" class="form-control form-control-sm" placeholder="Notes are appended to the activity history"></textarea>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Save Update</button>
            <span id="lead-drawer-save-message" class="small ml-2"></span>
        </div>
    </form>

    <div class="lead-drawer-section">
        <h6>Activity Timeline</h6>
        <div class="lead-timeline">
            <?php foreach (($lead['activities'] ?? []) as $a): ?>
                <div class="lead-timeline-item">
                    <div class="font-weight-bold"><?= lead_crm_h(ucwords(str_replace('_', ' ', (string) ($a['activity_type'] ?? 'activity')))) ?></div>
                    <div class="small text-muted"><?= lead_crm_h((string) ($a['created_at'] ?? '')) ?> · <?= lead_crm_h((string) ($a['actor_type'] ?? '')) ?><?= !empty($a['counsellor_name']) ? ' · ' . lead_crm_h((string) $a['counsellor_name']) : '' ?></div>
                    <?php if (!empty($a['old_value']) || !empty($a['new_value'])): ?><div class="small">From <?= lead_crm_h((string) ($a['old_value'] ?? '')) ?> to <?= lead_crm_h((string) ($a['new_value'] ?? '')) ?></div><?php endif; ?>
                    <?php if (!empty($a['note'])): ?><div class="small text-break"><?= nl2br(lead_crm_h((string) $a['note'])) ?></div><?php endif; ?>
                </div>
            <?php endforeach; ?>
            <?php if (empty($lead['activities'])): ?>
                <div class="text-muted small">No activity logged yet.</div>
            <?php endif; ?>
        </div>
    </div>
    <?php
    return (string) ob_get_clean();
}

if (!$conn) {
    lead_ajax_send(['ok' => false, 'error' => 'Database unavailable.']);
}

if (!lead_crm_module_ready($conn)) {
    lead_ajax_send(['ok' => false, 'error' => 'Counsellor CRM migration has not been applied yet.']);
}

$method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'GET') {
    $leadId = (int) ($_GET['id'] ?? 0);
    if ($leadId < 1) {
        lead_ajax_send(['ok' => false, 'error' => 'Invalid lead.']);
    }
    lead_ajax_send(['ok' => true, 'html' => lead_ajax_render_detail($conn, $leadId, $admin_base)]);
}

if ($method === 'POST') {
    $csrf = (string) ($_POST['csrf_token'] ?? '');
    if (!lead_crm_admin_csrf_ok($csrf)) {
        lead_ajax_send(['ok' => false, 'error' => 'Invalid security token.']);
    }
    $leadId = (int) ($_POST['lead_id'] ?? 0);
    $counsellorId = (int) ($_POST['counsellor_id'] ?? 0);
    $old = lead_crm_fetch_one_prepared($conn, 'SELECT assigned_counsellor_id FROM seo_leads WHERE id = ? LIMIT 1', 'i', [$leadId]);
    if ($counsellorId > 0 && (!$old || (int) ($old['assigned_counsellor_id'] ?? 0) !== $counsellorId)) {
        $assigned = lead_crm_assign_lead($conn, $leadId, $counsellorId, lead_crm_admin_id(), trim((string) ($_POST['reassignment_reason'] ?? '')));
        if (!$assigned['ok']) {
            lead_ajax_send(['ok' => false, 'error' => (string) ($assigned['error'] ?? 'Assignment failed.')]);
        }
    }
    $updated = lead_crm_update_lead($conn, $_POST, 'admin', lead_crm_admin_id(), null);
    if (!$updated['ok']) {
        lead_ajax_send(['ok' => false, 'error' => (string) ($updated['error'] ?? 'Update failed.')]);
    }
    lead_ajax_send(['ok' => true, 'html' => lead_ajax_render_detail($conn, $leadId, $admin_base)]);
}

lead_ajax_send(['ok' => false, 'error' => 'Unsupported request.']);
