<?php
/**
 * Admin — Manual Lead creation (Phase 3B)
 * For WhatsApp / phone conversations that have no website form submission.
 * Reuses existing admin auth (bootstrap), CSRF, layout, and the shared
 * central_lead_capture() helper. Additive page; nothing existing is changed.
 */

declare(strict_types=1);

require_once __DIR__ . '/seo/includes/bootstrap.php';
require_once __DIR__ . '/../include/central_lead_capture.php';

$pageTitle = 'Add Lead';
$csrf = (string) ($_SESSION['seo_admin_csrf'] ?? '');
$flash = null;
$old = [];

$allowedSources = ['manual_whatsapp', 'manual_phone'];
$allowedPriority = ['low', 'normal', 'high'];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['manual_lead_add'])) {
    $token = (string) ($_POST['csrf_token'] ?? '');
    $csrfOk = $csrf !== '' && hash_equals($csrf, $token);

    $old = $_POST;
    $source = in_array((string) ($_POST['source'] ?? ''), $allowedSources, true)
        ? (string) $_POST['source'] : 'manual_phone';
    $priority = in_array((string) ($_POST['priority'] ?? ''), $allowedPriority, true)
        ? (string) $_POST['priority'] : 'normal';
    $followup = trim((string) ($_POST['followup_date'] ?? ''));
    $assigned = trim((string) ($_POST['assigned_to'] ?? ''));

    if (!$csrfOk) {
        $flash = ['type' => 'danger', 'msg' => 'Invalid security token. Refresh and try again.'];
    } elseif (!$conn) {
        $flash = ['type' => 'danger', 'msg' => 'Database connection unavailable.'];
    } elseif ($followup !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $followup)) {
        $flash = ['type' => 'danger', 'msg' => 'Invalid follow-up date.'];
    } else {
        $result = central_lead_capture($conn, [
            '_handler' => 'admin_lead_add',
            'source' => $source,
            'name' => (string) ($_POST['name'] ?? ''),
            'mobile' => (string) ($_POST['mobile'] ?? ''),
            'email' => (string) ($_POST['email'] ?? ''),
            'course' => (string) ($_POST['course'] ?? ''),
            'state' => (string) ($_POST['state'] ?? ''),
            'city' => (string) ($_POST['city'] ?? ''),
            'district' => (string) ($_POST['district'] ?? ''),
            'qualification' => (string) ($_POST['qualification'] ?? ''),
            'study_mode' => (string) ($_POST['study_mode'] ?? ''),
            'inquiry_message' => (string) ($_POST['inquiry_message'] ?? ''),
            'priority' => $priority,
            'consent' => !empty($_POST['consent']),
            'is_manual' => true,
        ]);

        if (!empty($result['success']) && !empty($result['lead_id'])) {
            // Optional: persist follow-up date / assignment onto existing columns.
            $leadId = (int) $result['lead_id'];
            if ($followup !== '' || $assigned !== '') {
                $u = mysqli_prepare($conn, 'UPDATE seo_leads SET followup_date = ?, assigned_to = ? WHERE id = ? LIMIT 1');
                if ($u) {
                    $fuVal = $followup === '' ? null : $followup;
                    $asVal = $assigned;
                    mysqli_stmt_bind_param($u, 'ssi', $fuVal, $asVal, $leadId);
                    @mysqli_stmt_execute($u);
                    mysqli_stmt_close($u);
                }
            }
            $ref = (string) ($result['reference_no'] ?? '');
            $dupMsg = !empty($result['possible_duplicate'])
                ? ' <strong>Possible duplicate</strong> — a recent lead with the same mobile exists; saved anyway for review.'
                : '';
            $_SESSION['seo_leads_admin_flash'] = [
                'type' => !empty($result['possible_duplicate']) ? 'danger' : 'success',
                'msg' => 'Lead created' . ($ref !== '' ? ' (' . $ref . ')' : '') . '.' . strip_tags($dupMsg),
            ];
            header('Location: ' . $admin_base . '/seo_lead_view.php?id=' . $leadId, true, 302);
            exit;
        }

        $code = (string) ($result['error_code'] ?? 'unknown');
        if ($code === 'disabled') {
            $flash = ['type' => 'danger', 'msg' => 'Central lead capture is currently disabled (feature flag off). Enable it locally to create leads.'];
        } elseif ($code === 'invalid_name') {
            $flash = ['type' => 'danger', 'msg' => 'Please enter the lead name.'];
        } elseif ($code === 'invalid_mobile') {
            $flash = ['type' => 'danger', 'msg' => 'Please enter a valid 10-digit mobile number.'];
        } else {
            $flash = ['type' => 'danger', 'msg' => 'Could not save the lead. Please try again.'];
        }
    }
}

include __DIR__ . '/seo/includes/layout_top.php';
$v = static function (string $k) use ($old): string {
    return seo_admin_h((string) ($old[$k] ?? ''));
};
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 class="mb-0">Add Lead (WhatsApp / Phone)</h4>
    <a class="btn btn-sm btn-outline-secondary" href="<?= seo_admin_h($admin_base) ?>/seo_leads.php">&larr; Back to Lead Management</a>
</div>

<?php if ($flash !== null): ?>
    <div class="alert alert-<?= $flash['type'] === 'danger' ? 'danger' : 'success' ?>"><?= seo_admin_h((string) $flash['msg']) ?></div>
<?php endif; ?>

<?php if (!central_lead_capture_enabled()): ?>
    <div class="alert alert-warning">Note: <code>CENTRAL_LEAD_CAPTURE_ENABLED</code> is currently <strong>off</strong>. Turn it on locally (include/central_lead_config.php) after applying migration 12 to save leads.</div>
<?php endif; ?>

<form method="post" class="card">
    <div class="card-header">New lead details</div>
    <div class="card-body">
        <input type="hidden" name="manual_lead_add" value="1">
        <input type="hidden" name="csrf_token" value="<?= seo_admin_h($csrf) ?>">
        <div class="form-row">
            <div class="col-md-6 mb-2">
                <label class="small">Name *</label>
                <input type="text" name="name" class="form-control form-control-sm" required value="<?= $v('name') ?>">
            </div>
            <div class="col-md-6 mb-2">
                <label class="small">Mobile * (10 digits)</label>
                <input type="text" name="mobile" class="form-control form-control-sm" required value="<?= $v('mobile') ?>">
            </div>
            <div class="col-md-6 mb-2">
                <label class="small">Email</label>
                <input type="email" name="email" class="form-control form-control-sm" value="<?= $v('email') ?>">
            </div>
            <div class="col-md-6 mb-2">
                <label class="small">Course of interest</label>
                <input type="text" name="course" class="form-control form-control-sm" value="<?= $v('course') ?>">
            </div>
            <div class="col-md-4 mb-2">
                <label class="small">State</label>
                <input type="text" name="state" class="form-control form-control-sm" value="<?= $v('state') ?>">
            </div>
            <div class="col-md-4 mb-2">
                <label class="small">City</label>
                <input type="text" name="city" class="form-control form-control-sm" value="<?= $v('city') ?>">
            </div>
            <div class="col-md-4 mb-2">
                <label class="small">District</label>
                <input type="text" name="district" class="form-control form-control-sm" value="<?= $v('district') ?>">
            </div>
            <div class="col-md-4 mb-2">
                <label class="small">Qualification</label>
                <input type="text" name="qualification" class="form-control form-control-sm" value="<?= $v('qualification') ?>">
            </div>
            <div class="col-md-4 mb-2">
                <label class="small">Study mode</label>
                <input type="text" name="study_mode" class="form-control form-control-sm" value="<?= $v('study_mode') ?>" placeholder="online / regular / distance">
            </div>
            <div class="col-md-4 mb-2">
                <label class="small">Source *</label>
                <select name="source" class="form-control form-control-sm">
                    <option value="manual_phone"<?= (($old['source'] ?? '') === 'manual_phone') ? ' selected' : '' ?>>manual_phone</option>
                    <option value="manual_whatsapp"<?= (($old['source'] ?? '') === 'manual_whatsapp') ? ' selected' : '' ?>>manual_whatsapp</option>
                </select>
            </div>
            <div class="col-md-4 mb-2">
                <label class="small">Priority</label>
                <select name="priority" class="form-control form-control-sm">
                    <?php foreach ($allowedPriority as $p): ?>
                        <option value="<?= seo_admin_h($p) ?>"<?= (($old['priority'] ?? 'normal') === $p) ? ' selected' : '' ?>><?= seo_admin_h($p) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 mb-2">
                <label class="small">Next follow-up</label>
                <input type="date" name="followup_date" class="form-control form-control-sm" value="<?= $v('followup_date') ?>">
            </div>
            <div class="col-md-4 mb-2">
                <label class="small">Assigned counsellor</label>
                <input type="text" name="assigned_to" class="form-control form-control-sm" value="<?= $v('assigned_to') ?>">
            </div>
            <div class="col-12 mb-2">
                <label class="small">Inquiry message / notes</label>
                <textarea name="inquiry_message" class="form-control form-control-sm" rows="3"><?= $v('inquiry_message') ?></textarea>
            </div>
            <div class="col-12 mb-2">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="consent" id="consentChk" value="1"<?= !empty($old['consent']) ? ' checked' : '' ?>>
                    <label class="form-check-label small" for="consentChk">Lead gave consent to be contacted</label>
                </div>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Create Lead</button>
    </div>
</form>

<?php
include __DIR__ . '/seo/includes/layout_bottom.php';
