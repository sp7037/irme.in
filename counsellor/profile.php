<?php
declare(strict_types=1);

require_once __DIR__ . '/includes.php';

if (!$conn) {
    counsellor_layout_top('Profile');
    echo '<div class="alert alert-danger">Database unavailable.</div>';
    counsellor_layout_bottom();
    exit;
}
counsellor_require_ready($conn);
$c = counsellor_require_login($conn);
counsellor_layout_top('Profile', $c, 'profile');
?>
<div class="c-card" style="max-width:640px;">
    <div class="c-card-body">
        <div class="c-flex c-gap-2 c-mb-3">
            <span class="c-avatar" style="width:44px;height:44px;font-size:1.1rem;"><?= counsellor_h(strtoupper(substr((string) $c['full_name'], 0, 1))) ?></span>
            <div>
                <h2 style="margin:0;font-size:1.15rem;"><?= counsellor_h((string) $c['full_name']) ?></h2>
                <div class="c-muted c-small"><?= counsellor_h((string) ($c['designation'] ?? 'Counsellor')) ?></div>
            </div>
        </div>
        <div class="c-row c-small">
            <div class="c-col" style="flex:1 1 160px;"><span class="c-muted">Code</span><br><b><?= counsellor_h((string) $c['counsellor_code']) ?></b></div>
            <div class="c-col" style="flex:1 1 160px;"><span class="c-muted">Mobile</span><br><?= counsellor_h((string) $c['mobile']) ?></div>
            <div class="c-col" style="flex:1 1 200px;"><span class="c-muted">Email</span><br><?= counsellor_h((string) $c['email']) ?></div>
            <div class="c-col" style="flex:1 1 200px;"><span class="c-muted">Last login</span><br><?= counsellor_h(cw_ist_short((string) ($c['last_login_at'] ?? ''), 'd M Y, h:i A')) ?: '—' ?></div>
        </div>
        <div class="c-mt-4 c-wrap-actions">
            <a class="c-btn c-btn-primary" href="<?= counsellor_h(counsellor_base_path()) ?>/change_password.php"><i class="fa fa-key" aria-hidden="true"></i> Change Password</a>
            <a class="c-btn" href="<?= counsellor_h(counsellor_base_path()) ?>/my_activity.php"><i class="fa fa-chart-line" aria-hidden="true"></i> My Activity</a>
        </div>
    </div>
</div>
<?php counsellor_layout_bottom(); ?>
