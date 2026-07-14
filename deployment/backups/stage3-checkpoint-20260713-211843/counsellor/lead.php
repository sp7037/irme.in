<?php
declare(strict_types=1);

require_once __DIR__ . '/includes.php';

if (!$conn) {
    counsellor_layout_top('Lead');
    echo '<div class="alert alert-danger">Database unavailable.</div>';
    counsellor_layout_bottom();
    exit;
}
counsellor_require_ready($conn);
$c = counsellor_require_login($conn);
$cid = (int) $c['id'];
$id = (int) ($_GET['id'] ?? $_POST['lead_id'] ?? 0);
$csrf = counsellor_csrf();
$flash = null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!counsellor_csrf_ok((string) ($_POST['csrf_token'] ?? ''))) {
        $flash = ['danger', 'Invalid security token.'];
    } else {
        $r = lead_crm_update_lead($conn, $_POST, 'counsellor', $cid, $cid);
        $flash = $r['ok'] ? ['success', 'Lead updated.'] : ['danger', (string) ($r['error'] ?? 'Update failed.')];
    }
}

$lead = lead_crm_get_lead_detail($conn, $id, $cid);
if (!$lead) {
    counsellor_layout_top('Lead', $c);
    echo '<div class="alert alert-warning">Lead not found or not assigned to you.</div>';
    counsellor_layout_bottom();
    exit;
}
$status = (string) ($lead['status'] ?? 'new');
$next = (string) ($lead['next_follow_up_at'] ?? '');
$date = $next !== '' ? substr($next, 0, 10) : '';
$time = $next !== '' ? substr($next, 11, 5) : '';
$wa = 'https://wa.me/91' . preg_replace('/\D+/', '', (string) $lead['mobile']) . '?text=' . rawurlencode('Regarding your enquiry for ' . (string) $lead['course']);

counsellor_layout_top('Lead', $c);
?>
<?php if ($flash): ?><div class="alert alert-<?= counsellor_h($flash[0]) ?>"><?= counsellor_h($flash[1]) ?></div><?php endif; ?>
<div class="d-flex justify-content-between mb-3"><h4><?= counsellor_h((string) $lead['name']) ?></h4><a class="btn btn-success btn-sm" href="<?= counsellor_h($wa) ?>" target="_blank" rel="noopener"><i class="fa fa-whatsapp"></i> WhatsApp</a></div>
<div class="row">
    <div class="col-lg-5 mb-3"><div class="card app-card"><div class="card-header py-2">Lead Information</div><div class="card-body small">
        <dl class="row mb-0">
            <dt class="col-4">Mobile</dt><dd class="col-8"><?= counsellor_h((string) $lead['mobile']) ?></dd>
            <dt class="col-4">Email</dt><dd class="col-8 text-break"><?= counsellor_h((string) ($lead['email'] ?? '')) ?></dd>
            <dt class="col-4">Course</dt><dd class="col-8"><?= counsellor_h((string) $lead['course']) ?></dd>
            <dt class="col-4">Location</dt><dd class="col-8"><?= counsellor_h((string) $lead['state']) ?><?= !empty($lead['city']) ? ', ' . counsellor_h((string) $lead['city']) : '' ?></dd>
            <dt class="col-4">Source</dt><dd class="col-8"><?= counsellor_h((string) $lead['source']) ?></dd>
            <dt class="col-4">Reference</dt><dd class="col-8"><?= counsellor_h((string) ($lead['reference_no'] ?? '')) ?></dd>
            <?php if (!empty($lead['inquiry_message'])): ?><dt class="col-4">Details</dt><dd class="col-8 text-break"><?= nl2br(counsellor_h((string) $lead['inquiry_message'])) ?></dd><?php endif; ?>
        </dl>
    </div></div></div>
    <div class="col-lg-7 mb-3"><form method="post" class="card app-card"><div class="card-header py-2">Update Lead</div><div class="card-body">
        <input type="hidden" name="csrf_token" value="<?= counsellor_h($csrf) ?>"><input type="hidden" name="lead_id" value="<?= (int) $lead['id'] ?>">
        <div class="form-row">
            <div class="col-md-4 mb-2"><label>Status</label><select name="status" class="form-control form-control-sm"><?php foreach (lead_crm_statuses() as $v => $l): ?><option value="<?= counsellor_h($v) ?>"<?= $status === $v ? ' selected' : '' ?>><?= counsellor_h($l) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-4 mb-2"><label>Next follow-up date</label><input type="date" name="followup_date" class="form-control form-control-sm" value="<?= counsellor_h($date) ?>"></div>
            <div class="col-md-4 mb-2"><label>Next follow-up time</label><input type="time" name="followup_time" class="form-control form-control-sm" value="<?= counsellor_h($time) ?>"></div>
            <div class="col-md-4 mb-2"><label>Contact method</label><select name="contact_method" class="form-control form-control-sm"><option value="">Select</option><option value="phone">Phone</option><option value="whatsapp">WhatsApp</option><option value="email">Email</option><option value="walk_in">Walk-in</option></select></div>
            <div class="col-md-4 mb-2"><label>Lead quality</label><select name="lead_quality" class="form-control form-control-sm"><option value="">Select</option><option value="hot">Hot</option><option value="warm">Warm</option><option value="cold">Cold</option><option value="invalid">Invalid</option></select></div>
            <div class="col-md-4 mb-2"><label>Priority</label><select name="priority" class="form-control form-control-sm"><option value="normal">Normal</option><option value="high">High</option><option value="urgent">Urgent</option><option value="low">Low</option></select></div>
            <div class="col-md-6 mb-2"><label>Conversion recommendation</label><input name="conversion_type" class="form-control form-control-sm" value="<?= counsellor_h((string) ($lead['conversion_type'] ?? '')) ?>"></div>
            <div class="col-md-6 mb-2"><label>Converted amount</label><input name="converted_value" class="form-control form-control-sm" value="<?= counsellor_h((string) ($lead['converted_value'] ?? '')) ?>"></div>
            <div class="col-12 mb-2"><label>Closure/fake reason</label><input name="closure_reason" class="form-control form-control-sm" value="<?= counsellor_h((string) ($lead['closure_reason'] ?? '')) ?>"></div>
            <div class="col-12 mb-2"><label>Counselling notes</label><textarea name="notes" rows="4" class="form-control form-control-sm" required></textarea></div>
        </div>
        <button class="btn btn-primary" type="submit">Save Update</button>
    </div></form></div>
</div>
<div class="card app-card mb-3"><div class="card-header py-2">Activity Timeline</div><div class="card-body">
    <?php foreach (($lead['activities'] ?? []) as $a): ?><div class="lead-row"><strong><?= counsellor_h(ucwords(str_replace('_', ' ', (string) $a['activity_type']))) ?></strong><div class="small text-muted"><?= counsellor_h((string) $a['created_at']) ?> · <?= counsellor_h((string) $a['actor_type']) ?></div><?php if (!empty($a['note'])): ?><div class="small"><?= nl2br(counsellor_h((string) $a['note'])) ?></div><?php endif; ?></div><?php endforeach; ?>
    <?php if (empty($lead['activities'])): ?><div class="text-muted small">No activity logged yet.</div><?php endif; ?>
</div></div>
<?php counsellor_layout_bottom(); ?>
