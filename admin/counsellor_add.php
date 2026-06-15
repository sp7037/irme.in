<?php
declare(strict_types=1);

require_once __DIR__ . '/seo/includes/bootstrap.php';
require_once __DIR__ . '/../include/lead_counsellor_crm.php';

$pageTitle = 'Add Counsellor';
$crmReady = $conn ? lead_crm_module_ready($conn) : false;
$csrf = lead_crm_admin_csrf();
$errors = [];

if ($conn && $crmReady && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!lead_crm_admin_csrf_ok((string) ($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'Invalid security token.';
    }
    $code = strtoupper(trim((string) ($_POST['counsellor_code'] ?? '')));
    $name = trim((string) ($_POST['full_name'] ?? ''));
    $mobile = preg_replace('/\D+/', '', (string) ($_POST['mobile'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $designation = trim((string) ($_POST['designation'] ?? ''));
    $notes = trim((string) ($_POST['notes'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if ($code === '' || !preg_match('/^[A-Z0-9\-]{3,30}$/', $code)) $errors[] = 'Counsellor code is required.';
    if ($name === '') $errors[] = 'Full name is required.';
    if (strlen($mobile) < 10) $errors[] = 'Valid mobile is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $adminId = lead_crm_admin_id();
        $stmt = mysqli_prepare($conn, 'INSERT INTO counsellors (counsellor_code, full_name, mobile, email, password_hash, designation, status, notes, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, "active", ?, ?, NOW(), NOW())');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'sssssssi', $code, $name, $mobile, $email, $hash, $designation, $notes, $adminId);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                $_SESSION['counsellor_flash'] = ['type' => 'success', 'msg' => 'Counsellor added.'];
                header('Location: ' . $admin_base . '/counsellors.php', true, 302);
                exit;
            }
            $errors[] = 'Could not save counsellor. Check duplicate email, mobile or code.';
            mysqli_stmt_close($stmt);
        } else {
            $errors[] = 'Could not prepare save request.';
        }
    }
}

include __DIR__ . '/seo/includes/layout_top.php';
?>
<?php if (!$crmReady): ?><div class="alert alert-warning">Run the counsellor CRM migration first.</div><?php endif; ?>
<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= seo_admin_h($e) ?></div><?php endforeach; ?>
<div class="d-flex justify-content-between mb-3"><h4>Add Counsellor</h4><a class="btn btn-outline-secondary btn-sm" href="<?= seo_admin_h($admin_base) ?>/counsellors.php">Back</a></div>
<form method="post" class="card">
    <div class="card-body">
        <input type="hidden" name="csrf_token" value="<?= seo_admin_h($csrf) ?>">
        <div class="form-row">
            <div class="col-md-4 mb-2"><label>Code</label><input name="counsellor_code" class="form-control" required></div>
            <div class="col-md-8 mb-2"><label>Full name</label><input name="full_name" class="form-control" required></div>
            <div class="col-md-4 mb-2"><label>Mobile</label><input name="mobile" class="form-control" required></div>
            <div class="col-md-4 mb-2"><label>Email</label><input type="email" name="email" class="form-control" required></div>
            <div class="col-md-4 mb-2"><label>Password</label><input type="password" name="password" class="form-control" required minlength="8"></div>
            <div class="col-md-6 mb-2"><label>Designation</label><input name="designation" class="form-control"></div>
            <div class="col-12 mb-2"><label>Notes</label><textarea name="notes" rows="3" class="form-control"></textarea></div>
        </div>
        <button class="btn btn-primary" type="submit"<?= $crmReady ? '' : ' disabled' ?>>Save</button>
    </div>
</form>
<?php include __DIR__ . '/seo/includes/layout_bottom.php'; ?>
