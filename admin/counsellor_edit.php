<?php
declare(strict_types=1);

require_once __DIR__ . '/seo/includes/bootstrap.php';
require_once __DIR__ . '/../include/lead_counsellor_crm.php';

$pageTitle = 'Edit Counsellor';
$crmReady = $conn ? lead_crm_module_ready($conn) : false;
$csrf = lead_crm_admin_csrf();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];

if (!$conn || !$crmReady || $id < 1) {
    include __DIR__ . '/seo/includes/layout_top.php';
    echo '<div class="alert alert-warning">Counsellor unavailable or migration pending.</div>';
    include __DIR__ . '/seo/includes/layout_bottom.php';
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!lead_crm_admin_csrf_ok((string) ($_POST['csrf_token'] ?? ''))) $errors[] = 'Invalid security token.';
    $name = trim((string) ($_POST['full_name'] ?? ''));
    $mobile = preg_replace('/\D+/', '', (string) ($_POST['mobile'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $designation = trim((string) ($_POST['designation'] ?? ''));
    $status = in_array((string) ($_POST['status'] ?? 'active'), ['active', 'inactive'], true) ? (string) $_POST['status'] : 'active';
    $notes = trim((string) ($_POST['notes'] ?? ''));
    $newPassword = (string) ($_POST['new_password'] ?? '');
    if ($name === '') $errors[] = 'Full name is required.';
    if (strlen($mobile) < 10) $errors[] = 'Valid mobile is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if ($newPassword !== '' && strlen($newPassword) < 8) $errors[] = 'New password must be at least 8 characters.';
    if (!$errors) {
        if ($newPassword !== '') {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, 'UPDATE counsellors SET full_name=?, mobile=?, email=?, designation=?, status=?, notes=?, password_hash=?, failed_login_count=0, locked_until=NULL, updated_at=NOW() WHERE id=? LIMIT 1');
            mysqli_stmt_bind_param($stmt, 'sssssssi', $name, $mobile, $email, $designation, $status, $notes, $hash, $id);
        } else {
            $stmt = mysqli_prepare($conn, 'UPDATE counsellors SET full_name=?, mobile=?, email=?, designation=?, status=?, notes=?, updated_at=NOW() WHERE id=? LIMIT 1');
            mysqli_stmt_bind_param($stmt, 'ssssssi', $name, $mobile, $email, $designation, $status, $notes, $id);
        }
        if ($stmt && mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            $_SESSION['counsellor_flash'] = ['type' => 'success', 'msg' => 'Counsellor updated.'];
            header('Location: ' . $admin_base . '/counsellor_view.php?id=' . $id, true, 302);
            exit;
        }
        $errors[] = 'Could not update counsellor. Check duplicate email or mobile.';
        if ($stmt) mysqli_stmt_close($stmt);
    }
}

$c = lead_crm_get_counsellor($conn, $id);
if (!$c) {
    header('Location: ' . $admin_base . '/counsellors.php', true, 302);
    exit;
}

include __DIR__ . '/seo/includes/layout_top.php';
?>
<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= seo_admin_h($e) ?></div><?php endforeach; ?>
<div class="d-flex justify-content-between mb-3"><h4>Edit Counsellor</h4><a class="btn btn-outline-secondary btn-sm" href="<?= seo_admin_h($admin_base) ?>/counsellors.php">Back</a></div>
<form method="post" class="card">
    <div class="card-body">
        <input type="hidden" name="csrf_token" value="<?= seo_admin_h($csrf) ?>">
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <div class="form-row">
            <div class="col-md-4 mb-2"><label>Code</label><input class="form-control" value="<?= seo_admin_h((string) $c['counsellor_code']) ?>" readonly></div>
            <div class="col-md-8 mb-2"><label>Full name</label><input name="full_name" class="form-control" value="<?= seo_admin_h((string) $c['full_name']) ?>" required></div>
            <div class="col-md-4 mb-2"><label>Mobile</label><input name="mobile" class="form-control" value="<?= seo_admin_h((string) $c['mobile']) ?>" required></div>
            <div class="col-md-4 mb-2"><label>Email</label><input type="email" name="email" class="form-control" value="<?= seo_admin_h((string) $c['email']) ?>" required></div>
            <div class="col-md-4 mb-2"><label>Status</label><select name="status" class="form-control"><option value="active"<?= (string) $c['status'] === 'active' ? ' selected' : '' ?>>Active</option><option value="inactive"<?= (string) $c['status'] === 'inactive' ? ' selected' : '' ?>>Inactive</option></select></div>
            <div class="col-md-6 mb-2"><label>Designation</label><input name="designation" class="form-control" value="<?= seo_admin_h((string) ($c['designation'] ?? '')) ?>"></div>
            <div class="col-md-6 mb-2"><label>Reset password</label><input type="password" name="new_password" class="form-control" placeholder="Leave blank to keep current password"></div>
            <div class="col-12 mb-2"><label>Notes</label><textarea name="notes" rows="3" class="form-control"><?= seo_admin_h((string) ($c['notes'] ?? '')) ?></textarea></div>
        </div>
        <button class="btn btn-primary" type="submit">Save Changes</button>
    </div>
</form>
<?php include __DIR__ . '/seo/includes/layout_bottom.php'; ?>
