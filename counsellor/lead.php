<?php
declare(strict_types=1);

require_once __DIR__ . '/includes.php';

if (!$conn) {
    counsellor_layout_top('Lead');
    echo '<div class="c-alert c-alert-danger">Database unavailable.</div>';
    counsellor_layout_bottom();
    exit;
}
counsellor_require_ready($conn);
$c = counsellor_require_login($conn);
$cid = (int) $c['id'];
$base = counsellor_base_path();
$returnTo = lead_list_return_url((string) ($_POST['return_to'] ?? $_GET['return_to'] ?? ''), $base . '/leads.php', [$base . '/followups.php', $base . '/dashboard.php']);
$returnQuery = '&return_to=' . rawurlencode($returnTo);
$id = (int) ($_GET['id'] ?? $_POST['lead_id'] ?? 0);
$csrf = counsellor_csrf();
$fromQueue = (int) ($_GET['queue'] ?? $_POST['queue'] ?? 0) === 1;

$errors = [];
$old = []; // preserved submitted values on validation error
$outcomes = cw_outcomes();

// ---------------------------------------------------------------------------
// POST: map friendly outcome -> existing DB status, validate, then delegate to
// the stable lead_crm_update_lead(). PRG on success.
// ---------------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!counsellor_csrf_ok((string) ($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $outcomeKey = (string) ($_POST['outcome'] ?? '');
        $old = $_POST;
        if (!isset($outcomes[$outcomeKey])) {
            $errors[] = 'Please choose a call outcome.';
        } else {
            $oc = $outcomes[$outcomeKey];
            $typedNote = trim((string) ($_POST['notes'] ?? ''));
            $reason = trim((string) ($_POST['closure_reason'] ?? ''));

            // note rules (server-authoritative)
            if (!empty($oc['note']) && $typedNote === '') {
                $errors[] = 'A note is required for this outcome.';
            }
            if (!empty($oc['reason']) && $reason === '' && $typedNote === '') {
                $errors[] = 'Please give a reason for this outcome.';
            }
            if (($oc['followup'] ?? '') === 'required' && trim((string) ($_POST['followup_date'] ?? '')) === '') {
                $errors[] = 'A next follow-up date is required for this outcome.';
            }

            if (!$errors) {
                // compose the note: prefix the friendly label for outcomes that
                // share a DB status (No Answer / Busy / etc.), so the timeline
                // still shows exactly what happened.
                $label = (string) $oc['label'];
                if (!empty($oc['note'])) {
                    $finalNote = $typedNote;
                } else {
                    $finalNote = $label . ($typedNote !== '' ? ': ' . $typedNote : '');
                }

                $post = [
                    'lead_id'         => $id,
                    'status'          => (string) $oc['status'],
                    'notes'           => $finalNote,
                    'followup_date'   => (string) ($_POST['followup_date'] ?? ''),
                    'followup_time'   => (string) ($_POST['followup_time'] ?? ''),
                    'closure_reason'  => $reason,
                    'conversion_type' => trim((string) ($_POST['conversion_type'] ?? '')),
                    'converted_value' => trim((string) ($_POST['converted_value'] ?? '')),
                    'contact_method'  => 'phone',
                    'priority'        => in_array((string) ($_POST['priority'] ?? ''), ['low', 'normal', 'high', 'urgent'], true) ? (string) $_POST['priority'] : '',
                    'lead_quality'    => in_array((string) ($_POST['lead_quality'] ?? ''), ['hot', 'warm', 'cold', 'invalid'], true) ? (string) $_POST['lead_quality'] : '',
                ];
                $r = lead_crm_update_lead($conn, $post, 'counsellor', $cid, $cid);
                if (!empty($r['ok'])) {
                    $saveAction = (string) ($_POST['save_action_value'] ?? 'save');
                    if ($saveAction === 'next') {
                        $nextId = cw_next_actionable_id($conn, $cid, $id);
                        if ($nextId > 0) {
                            header('Location: ' . $base . '/lead.php?id=' . $nextId . '&queue=1&saved=1' . $returnQuery, true, 303);
                            exit;
                        }
                        header('Location: ' . $base . '/dashboard.php?queue_done=1', true, 303);
                        exit;
                    }
                    if ($saveAction === 'return') {
                        header('Location: ' . $returnTo . (strpos($returnTo, '?') === false ? '?' : '&') . 'saved=1', true, 303);
                        exit;
                    }
                    header('Location: ' . $base . '/lead.php?id=' . $id . '&saved=1' . $returnQuery, true, 303);
                    exit;
                }
                $errors[] = (string) ($r['error'] ?? 'Could not save the update.');
            }
        }
    }
}

$lead = lead_crm_get_lead_detail($conn, $id, $cid);
if (!$lead) {
    counsellor_layout_top('Lead', $c, 'leads');
    echo '<div class="c-alert c-alert-danger">Lead not found or not assigned to you.</div>';
    echo '<a class="c-btn c-mt-3" href="' . cw_h($returnTo) . '">&larr; Back to list</a>';
    counsellor_layout_bottom();
    exit;
}

$status = (string) ($lead['status'] ?? 'new');
$next = (string) ($lead['next_follow_up_at'] ?? '');
$defOutcome = (string) ($old['outcome'] ?? cw_outcome_default_for_status($status));
$fuDate = (string) ($old['followup_date'] ?? ($next !== '' ? substr($next, 0, 10) : ''));
$fuTime = (string) ($old['followup_time'] ?? ($next !== '' ? substr($next, 11, 5) : ''));
$tel = cw_tel_url((string) $lead['mobile']);
$wa = cw_wa_url((string) $lead['mobile'], (string) $lead['course']);
$saved = isset($_GET['saved']);
$loc = trim((string) ($lead['state'] ?? '') . (empty($lead['city']) ? '' : ', ' . (string) $lead['city']), ', ');

counsellor_layout_top('Lead · ' . (string) $lead['name'], $c, 'leads');
?>
<a class="c-small c-muted" href="<?= cw_h($returnTo) ?>">&larr; Back to filtered list</a>

<?php if ($saved): ?><div class="c-alert c-alert-success c-mt-3" role="status" aria-live="polite"><i class="fa fa-circle-check" aria-hidden="true"></i> Lead updated.</div><?php endif; ?>
<?php if ($errors): ?>
    <div class="c-alert c-alert-danger c-mt-3" role="alert" aria-live="assertive">
        <b>Please fix:</b>
        <ul style="margin:.3rem 0 0 1rem;padding:0;"><?php foreach ($errors as $e): ?><li><?= cw_h($e) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="c-card c-mt-3 c-mb-3">
    <div class="c-card-body">
        <div class="c-flex c-between" style="flex-wrap:wrap;gap:10px;">
            <div>
                <h2 style="margin:0;font-size:1.2rem;"><?= cw_h((string) $lead['name']) ?>
                    <span class="c-pill <?= cw_h(cw_status_pill_class($status)) ?>"><?= cw_h(lead_crm_status_label($status)) ?></span>
                    <span class="c-prio <?= cw_h(cw_priority_class((string) ($lead['priority'] ?? 'normal'))) ?>"><i class="fa fa-flag" aria-hidden="true"></i> <?= cw_h(lead_crm_priority_labels()[$lead['priority'] ?? 'normal'] ?? 'Normal') ?></span>
                </h2>
                <div class="c-muted c-small">#<?= (int) $lead['id'] ?><?= !empty($lead['reference_no']) ? ' · ' . cw_h((string) $lead['reference_no']) : '' ?> · <?= cw_h((string) $lead['course']) ?><?= $loc !== '' ? ' · ' . cw_h($loc) : '' ?></div>
            </div>
            <div class="c-wrap-actions">
                <?php if ($tel !== ''): ?><a class="c-btn c-btn-primary" href="<?= cw_h($tel) ?>"><i class="fa fa-phone" aria-hidden="true"></i> Call</a><?php endif; ?>
                <?php if ($wa !== ''): ?><a class="c-btn c-btn-wa" href="<?= cw_h($wa) ?>" target="_blank" rel="noopener"><i class="fab fa-whatsapp" aria-hidden="true"></i> WhatsApp</a><?php endif; ?>
                <button type="button" class="c-btn" data-c-copy="<?= cw_h((string) $lead['mobile']) ?>" title="Copy phone number"><i class="fa fa-copy" aria-hidden="true"></i> Copy</button>
            </div>
        </div>
        <div class="c-row c-mt-3 c-small">
            <div class="c-col" style="flex:1 1 200px;"><span class="c-muted">Mobile</span><br><b><?= cw_h((string) $lead['mobile']) ?></b></div>
            <div class="c-col" style="flex:1 1 200px;"><span class="c-muted">Email</span><br><?= cw_h((string) ($lead['email'] ?? '—')) ?></div>
            <div class="c-col" style="flex:1 1 160px;"><span class="c-muted">Source</span><br><?= cw_h((string) ($lead['source'] ?? '—')) ?></div>
            <div class="c-col" style="flex:1 1 160px;"><span class="c-muted">Assigned</span><br><?= cw_h(cw_ist_short((string) ($lead['created_at'] ?? ''), 'd M Y')) ?></div>
            <div class="c-col" style="flex:1 1 160px;"><span class="c-muted">Last contact</span><br><?= $lead['last_contacted_at'] ? cw_h(cw_ist_short((string) $lead['last_contacted_at'])) : 'Never' ?></div>
            <div class="c-col" style="flex:1 1 160px;"><span class="c-muted">Next follow-up</span><br><?= $next !== '' ? cw_h(cw_ist_short($next)) : '—' ?></div>
        </div>
        <?php if (!empty($lead['inquiry_message'])): ?>
            <div class="c-mt-3 c-small"><span class="c-muted">Enquiry:</span> <?= nl2br(cw_h((string) $lead['inquiry_message'])) ?></div>
        <?php endif; ?>
    </div>
</div>

<div class="c-row" style="align-items:flex-start;">
    <!-- Timeline -->
    <div class="c-col" style="flex:1 1 340px;order:2;">
        <div class="c-card">
            <div class="c-card-head"><h2><i class="fa fa-timeline" aria-hidden="true"></i> Activity Timeline</h2></div>
            <div class="c-card-body">
                <?php $acts = array_slice((array) ($lead['activities'] ?? []), 0, 40); ?>
                <?php if (empty($acts)): ?>
                    <?php cw_render_empty('No activity recorded yet.', 'fa-clock'); ?>
                <?php else: ?>
                    <ul class="c-timeline">
                        <?php foreach ($acts as $a): ?>
                            <?php
                            $type = (string) ($a['activity_type'] ?? '');
                            $isNote = $type === 'note_added';
                            $actor = (string) ($a['actor_type'] ?? 'system');
                            $cls = $isNote ? 'is-note' : ($actor === 'counsellor' ? '' : 'is-system');
                            $icon = $isNote ? 'fa-pen' : ($type === 'status_changed' ? 'fa-arrows-rotate' : ($type === 'follow_up_scheduled' ? 'fa-calendar-check' : ($type === 'conversion_recorded' ? 'fa-circle-check' : 'fa-circle-info')));
                            ?>
                            <li class="c-tl-item <?= $cls ?>">
                                <span class="c-tl-dot"><i class="fa <?= $icon ?>" aria-hidden="true"></i></span>
                                <div class="c-tl-body">
                                    <div class="c-tl-head"><?= cw_h(ucwords(str_replace('_', ' ', $type))) ?>
                                        <?php if (!empty($a['old_value']) || !empty($a['new_value'])): ?>
                                            <span class="c-muted" style="font-weight:400"><?= cw_h((string) ($a['old_value'] ?? '')) ?><?= !empty($a['new_value']) ? ' → ' . cw_h((string) $a['new_value']) : '' ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="c-tl-time"><?= cw_h(cw_ist_short((string) $a['created_at'], 'd M Y, h:i A')) ?> · <?= cw_h($actor) ?></div>
                                    <?php if (!empty($a['note'])): ?><div class="c-tl-note is-clamped"><?= cw_h((string) $a['note']) ?></div><button type="button" class="c-readmore" style="display:none">Read more</button><?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Sticky outcome panel -->
    <div class="c-col" style="flex:1 1 380px;order:1;">
        <form method="post" action="<?= cw_h($base) ?>/lead.php?id=<?= (int) $lead['id'] ?><?= cw_h($returnQuery) ?>" class="c-card c-sticky" data-c-guard>
            <input type="hidden" name="csrf_token" value="<?= cw_h($csrf) ?>">
            <input type="hidden" name="lead_id" value="<?= (int) $lead['id'] ?>">
            <input type="hidden" name="save_action_value" value="save">
            <?php if ($fromQueue): ?><input type="hidden" name="queue" value="1"><?php endif; ?>
            <div class="c-card-head"><h2><i class="fa fa-headset" aria-hidden="true"></i> Record Call Outcome</h2></div>
            <div class="c-card-body">
                <div class="c-field">
                    <label class="c-req">Outcome</label>
                    <div class="c-outcomes" role="radiogroup" aria-label="Call outcome">
                        <?php foreach ($outcomes as $key => $oc): ?>
                            <div class="c-outcome">
                                <input type="radio" id="oc-<?= cw_h($key) ?>" name="outcome" value="<?= cw_h($key) ?>"<?= $defOutcome === $key ? ' checked' : '' ?>>
                                <label for="oc-<?= cw_h($key) ?>"><?= cw_h((string) $oc['label']) ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Follow-up (shown for follow-up type outcomes) -->
                <div class="c-cond" data-show-for="follow_up callback interested no_answer busy switched_off">
                    <div class="c-row">
                        <div class="c-col c-field"><label for="fu-date">Next follow-up date</label><input id="fu-date" type="date" name="followup_date" class="form-control form-control-sm" value="<?= cw_h($fuDate) ?>" data-req-when="follow_up callback" min="<?= date('Y-m-d') ?>"></div>
                        <div class="c-col c-field"><label for="fu-time">Time</label><input id="fu-time" type="time" name="followup_time" class="form-control form-control-sm" value="<?= cw_h($fuTime) ?>"></div>
                    </div>
                </div>

                <fieldset class="c-field">
                    <legend class="c-priority-legend">Inquiry priority</legend>
                    <div class="c-priority-options">
                        <?php $curPrio = (string) ($old['priority'] ?? ($lead['priority'] ?? 'normal')); ?>
                        <?php foreach (lead_crm_priority_labels() as $value => $label): ?>
                            <label class="c-prio <?= cw_h(cw_priority_class($value)) ?>">
                                <input type="radio" name="priority" value="<?= cw_h($value) ?>"<?= $curPrio === $value ? ' checked' : '' ?>>
                                <?= cw_h($label) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <!-- Conversion (admission confirmed) -->
                <div class="c-cond" data-show-for="converted">
                    <div class="c-field"><label for="cv-type" class="c-req">Conversion type</label><input id="cv-type" name="conversion_type" class="form-control form-control-sm" value="<?= cw_h((string) ($old['conversion_type'] ?? '')) ?>" placeholder="e.g. Admission, Registration" data-req-when="converted"></div>
                    <div class="c-field" style="margin-bottom:0;"><label for="cv-val" class="c-req">Amount / value (₹)</label><input id="cv-val" name="converted_value" class="form-control form-control-sm" inputmode="decimal" value="<?= cw_h((string) ($old['converted_value'] ?? '')) ?>" placeholder="e.g. 25000" data-req-when="converted"></div>
                </div>

                <!-- Reason (not interested / wrong number / invalid) -->
                <div class="c-cond" data-show-for="not_interested wrong_number invalid">
                    <div class="c-field" style="margin-bottom:0;"><label for="cl-reason" class="c-req">Reason</label><input id="cl-reason" name="closure_reason" class="form-control form-control-sm" value="<?= cw_h((string) ($old['closure_reason'] ?? '')) ?>" placeholder="Why is this lead being closed/invalidated?"></div>
                </div>

                <div class="c-field c-mt-3">
                    <label for="note">Counselling note <span class="c-help">(required for connected/closed outcomes)</span></label>
                    <textarea id="note" name="notes" rows="4" class="form-control form-control-sm" placeholder="What did the student say? Next step?"><?= cw_h((string) ($old['notes'] ?? '')) ?></textarea>
                </div>
            </div>
            <div class="c-card-body" style="border-top:1px solid var(--c-border);display:flex;gap:8px;flex-wrap:wrap;">
                <button type="submit" name="save_action" value="next" class="c-btn c-btn-primary"><i class="fa fa-forward" aria-hidden="true"></i> Save &amp; Next</button>
                <button type="submit" name="save_action" value="save" class="c-btn">Save</button>
                <button type="submit" name="save_action" value="return" class="c-btn">Save &amp; Return</button>
                <a class="c-btn" href="<?= cw_h($base) ?>/leads.php">Cancel</a>
            </div>
        </form>
    </div>
</div>
<?php counsellor_layout_bottom(); ?>
