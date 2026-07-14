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

counsellor_layout_top('Change Password', $c);
?>
<?php if ($flash): ?><div class="alert alert-<?= counsellor_h($flash[0]) ?>"><?= counsellor_h($flash[1]) ?></div><?php endif; ?>
<form method="post" class="card app-card"><div class="card-body">
    <input type="hidden" name="csrf_token" value="<?= counsellor_h($csrf) ?>">
    <div class="form-group"><label>Current password</label><input type="password" name="current_password" class="form-control" required></div>
    <div class="form-group"><label>New password</label><input type="password" name="new_password" class="form-control" required minlength="8"></div>
    <div class="form-group"><label>Confirm new password</label><input type="password" name="confirm_password" class="form-control" required minlength="8"></div>
    <button class="btn btn-primary" type="submit">Change Password</button>
</div></form>
<?php counsellor_layout_bottom(); ?>
