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
counsellor_layout_top('Profile', $c);
?>
<div class="card app-card"><div class="card-body">
    <h4><?= counsellor_h((string) $c['full_name']) ?></h4>
    <dl class="row">
        <dt class="col-sm-3">Code</dt><dd class="col-sm-9"><?= counsellor_h((string) $c['counsellor_code']) ?></dd>
        <dt class="col-sm-3">Mobile</dt><dd class="col-sm-9"><?= counsellor_h((string) $c['mobile']) ?></dd>
        <dt class="col-sm-3">Email</dt><dd class="col-sm-9"><?= counsellor_h((string) $c['email']) ?></dd>
        <dt class="col-sm-3">Designation</dt><dd class="col-sm-9"><?= counsellor_h((string) ($c['designation'] ?? '')) ?></dd>
        <dt class="col-sm-3">Last login</dt><dd class="col-sm-9"><?= counsellor_h((string) ($c['last_login_at'] ?? '')) ?></dd>
    </dl>
    <a class="btn btn-primary btn-sm" href="<?= counsellor_h(counsellor_base_path()) ?>/change_password.php">Change Password</a>
</div></div>
<?php counsellor_layout_bottom(); ?>
