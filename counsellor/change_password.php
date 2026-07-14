<?php
declare(strict_types=1);

require_once __DIR__ . '/includes.php';

if (!$conn) {
    counsellor_layout_top('Change Password');
    echo '<div class="alert alert-danger">Database unavailable.</div>';
    counsellor_layout_bottom();
    exit;
}
counsellor_require_ready($conn);
$c = counsellor_require_login($conn);
$csrf = counsellor_csrf();
$flash = null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!counsellor_csrf_ok((string) ($_POST['csrf_token'] ?? ''))) {
        $flash = ['danger', 'Invalid security token.'];
    } elseif (!password_verify((string) ($_POST['current_password'] ?? ''), (string) $c['password_hash'])) {
        $flash = ['danger', 'Current password is incorrect.'];
    } elseif (strlen((string) ($_POST['new_password'] ?? '')) < 8 || (string) ($_POST['new_password'] ?? '') !== (string) ($_POST['confirm_password'] ?? '')) {
        $flash = ['danger', 'New password must match and be at least 8 characters.'];
    } else {
        $hash = password_hash((string) $_POST['new_password'], PASSWORD_DEFAULT);
        $id = (int) $c['id'];
        $stmt = mysqli_prepare($conn, 'UPDATE counsellors SET password_hash = ?, updated_at = NOW() WHERE id = ? LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'si', $hash, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $flash = ['success', 'Password changed.'];
        }
    }
}

counsellor_layout_top('Change Password', $c, 'profile');
?>
<a class="c-small c-muted" href="<?= counsellor_h(counsellor_base_path()) ?>/profile.php">&larr; Back to profile</a>
<?php if ($flash): ?><div class="c-alert c-alert-<?= counsellor_h($flash[0]) ?> c-mt-3" role="status" aria-live="polite"><?= counsellor_h($flash[1]) ?></div><?php endif; ?>
<form method="post" class="c-card c-mt-3" data-c-guard style="max-width:460px;"><div class="c-card-body">
    <input type="hidden" name="csrf_token" value="<?= counsellor_h($csrf) ?>">
    <div class="c-field"><label for="cp-cur">Current password</label><input id="cp-cur" type="password" name="current_password" class="form-control form-control-sm" required autocomplete="current-password"></div>
    <div class="c-field"><label for="cp-new">New password</label><input id="cp-new" type="password" name="new_password" class="form-control form-control-sm" required minlength="8" autocomplete="new-password"></div>
    <div class="c-field"><label for="cp-conf">Confirm new password</label><input id="cp-conf" type="password" name="confirm_password" class="form-control form-control-sm" required minlength="8" autocomplete="new-password"></div>
    <button class="c-btn c-btn-primary" type="submit">Change Password</button>
</div></form>
<?php counsellor_layout_bottom(); ?>
