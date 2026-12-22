<?php
declare(strict_types=1);

require_once __DIR__ . '/seo/includes/bootstrap.php';
require_once __DIR__ . '/../include/irme_auth.php';
require_once __DIR__ . '/../include/lead_counsellor_crm.php';

$pageTitle = 'Users';
$activeMenu = 'users';
$role = (string) ($_GET['role'] ?? 'student');
if (!in_array($role, ['admin', 'counsellor', 'student'], true)) {
    $role = 'student';
}
$q = trim((string) ($_GET['q'] ?? ''));
$statusFilter = (string) ($_GET['status'] ?? 'all');
$csrf = lead_crm_admin_csrf();
$flash = '';
$flashType = 'success';

if (!$conn) {
    include __DIR__ . '/seo/includes/layout_top.php';
    echo '<div class="alert alert-danger">Database connection unavailable.</div>';
    include __DIR__ . '/seo/includes/layout_bottom.php';
    exit;
}

irme_auth_ensure_schema($conn);
$crmReady = lead_crm_module_ready($conn);
$currentAdminId = (int) ($_SESSION['aid'] ?? 0);

function irme_users_redirect(string $role, string $msg, string $type = 'success'): void
{
    global $admin_base;
    $_SESSION['users_flash'] = ['msg' => $msg, 'type' => $type];
    header('Location: users.php?role=' . urlencode($role), true, 302);
    exit;
}

function irme_users_count_admins(mysqli $conn): int
{
    $res = mysqli_query($conn, 'SELECT COUNT(*) AS total FROM admin');
    $row = $res ? mysqli_fetch_assoc($res) : null;
    return (int) ($row['total'] ?? 0);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!lead_crm_admin_csrf_ok((string) ($_POST['csrf_token'] ?? ''))) {
        irme_users_redirect($role, 'Invalid security token.', 'danger');
    }
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'add_admin') {
        $username = trim((string) ($_POST['username'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        if ($username === '' || !irme_auth_valid_email($email) || strlen($password) < 8) {
            irme_users_redirect('admin', 'Username, valid email, and password of at least 8 characters are required.', 'danger');
        }
        $hash = irme_auth_hash_password($password);
        $type = '1';
        $status = 1;
        $stmt = mysqli_prepare($conn, 'INSERT INTO admin (type, username, email, password, status) VALUES (?, ?, ?, ?, ?)');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ssssi', $type, $username, $email, $hash, $status);
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            irme_users_redirect('admin', $ok ? 'Admin user added.' : 'Could not add admin. Username may already exist.', $ok ? 'success' : 'danger');
        }
        irme_users_redirect('admin', 'Could not add admin.', 'danger');
    }

    if ($action === 'save_admin' && $id > 0) {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $username = trim((string) ($_POST['username'] ?? ''));
        if ($username === '' || !irme_auth_valid_email($email)) {
            irme_users_redirect('admin', 'Username and a valid email are required.', 'danger');
        }
        $stmt = mysqli_prepare($conn, 'UPDATE admin SET username = ?, email = ? WHERE id = ? LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ssi', $username, $email, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        irme_users_redirect('admin', 'Admin details updated.');
    }

    if ($action === 'toggle_admin' && $id > 0) {
        if ($id === $currentAdminId) {
            irme_users_redirect('admin', 'You cannot deactivate your own admin account.', 'danger');
        }
        $stmt = mysqli_prepare($conn, 'UPDATE admin SET status = IF(status = 1, 0, 1) WHERE id = ? LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        irme_users_redirect('admin', 'Admin status updated.');
    }

    if ($action === 'delete_admin' && $id > 0) {
        if ($id === $currentAdminId) {
            irme_users_redirect('admin', 'You cannot remove your own admin account.', 'danger');
        }
        if (irme_users_count_admins($conn) <= 1) {
            irme_users_redirect('admin', 'Keep at least one admin account.', 'danger');
        }
        $stmt = mysqli_prepare($conn, 'DELETE FROM admin WHERE id = ? LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        irme_users_redirect('admin', 'Admin user removed.');
    }

    if ($action === 'reset_admin' && $id > 0) {
        $stmt = mysqli_prepare($conn, 'SELECT * FROM admin WHERE id = ? LIMIT 1');
        $row = null;
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $row = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
        }
        if (!$row) {
            irme_users_redirect('admin', 'Admin not found.', 'danger');
        }
        $sent = irme_auth_create_reset($conn, 'admin', $id, (string) ($row['email'] ?? ''), (string) $row['username']);
        irme_users_redirect('admin', $sent['ok'] ? 'Password reset code sent to the admin email.' : $sent['error'], $sent['ok'] ? 'success' : 'danger');
    }

    if ($action === 'add_counsellor') {
        if (!$crmReady) {
            irme_users_redirect('counsellor', 'Counsellor module is not ready yet.', 'danger');
        }
        $code = strtoupper(trim((string) ($_POST['counsellor_code'] ?? '')));
        $name = trim((string) ($_POST['full_name'] ?? ''));
        $mobile = preg_replace('/\D+/', '', (string) ($_POST['mobile'] ?? '')) ?? '';
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        if ($code === '' || $name === '' || strlen($mobile) < 10 || !irme_auth_valid_email($email) || strlen($password) < 8) {
            irme_users_redirect('counsellor', 'Code, name, mobile, email, and password of at least 8 characters are required.', 'danger');
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $adminId = $currentAdminId;
        $empty = '';
        $stmt = mysqli_prepare($conn, 'INSERT INTO counsellors (counsellor_code, full_name, mobile, email, password_hash, designation, status, notes, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, "active", ?, ?, NOW(), NOW())');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'sssssssi', $code, $name, $mobile, $email, $hash, $empty, $empty, $adminId);
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            irme_users_redirect('counsellor', $ok ? 'Counsellor added.' : 'Could not add counsellor. Check duplicate email, mobile, or code.', $ok ? 'success' : 'danger');
        }
        irme_users_redirect('counsellor', 'Could not add counsellor.', 'danger');
    }

    if ($action === 'toggle_counsellor' && $id > 0 && $crmReady) {
        $stmt = mysqli_prepare($conn, "UPDATE counsellors SET status = IF(status = 'active', 'inactive', 'active'), updated_at = NOW() WHERE id = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        irme_users_redirect('counsellor', 'Counsellor status updated.');
    }

    if ($action === 'delete_counsellor' && $id > 0 && $crmReady) {
        $stmt = mysqli_prepare($conn, 'DELETE FROM counsellors WHERE id = ? LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $id);
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            irme_users_redirect('counsellor', $ok ? 'Counsellor removed.' : 'Could not remove counsellor. Deactivate the account if leads are still assigned.', $ok ? 'success' : 'danger');
        }
        irme_users_redirect('counsellor', 'Could not remove counsellor.', 'danger');
    }

    if ($action === 'reset_counsellor' && $id > 0 && $crmReady) {
        $stmt = mysqli_prepare($conn, 'SELECT * FROM counsellors WHERE id = ? LIMIT 1');
        $row = null;
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $row = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
        }
        if (!$row) {
            irme_users_redirect('counsellor', 'Counsellor not found.', 'danger');
        }
        $sent = irme_auth_create_reset($conn, 'counsellor', $id, (string) $row['email'], (string) $row['full_name']);
        irme_users_redirect('counsellor', $sent['ok'] ? 'Password reset code sent to the counsellor email.' : $sent['error'], $sent['ok'] ? 'success' : 'danger');
    }

    if ($action === 'add_student') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $phone = preg_replace('/\D+/', '', (string) ($_POST['phone'] ?? '')) ?? '';
        $password = (string) ($_POST['password'] ?? '');
        $username = strtoupper(trim((string) ($_POST['username'] ?? '')));
        if ($name === '' || !irme_auth_valid_email($email) || strlen($phone) < 10 || strlen($password) < 6) {
            irme_users_redirect('student', 'Name, email, mobile, and password of at least 6 characters are required.', 'danger');
        }
        if ($username === '') {
            $username = 'IRME' . (string) random_int(100000000, 999999999);
        }
        $hash = irme_auth_hash_password($password);
        $created = date('Y-m-d H:i:s');
        $stmt = mysqli_prepare($conn, "INSERT INTO students SET centerid=0, courseid=0, name=?, fathername='-', age='2000-01-01', email=?, phone=?, gender='-', qualification='-', photo='', image='', image1='', address='-', created=?, status=1, username=?, password=?, created_by=1, transactionid='admin', orderid='admin'");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ssssss', $name, $email, $phone, $created, $username, $hash);
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            if ($ok && irme_auth_column_exists($conn, 'students', 'application_status')) {
                $newId = (int) mysqli_insert_id($conn);
                @mysqli_query($conn, "UPDATE students SET application_status='approved' WHERE id={$newId} LIMIT 1");
            }
            irme_users_redirect('student', $ok ? 'Student added. Username: ' . $username : 'Could not add student.', $ok ? 'success' : 'danger');
        }
        irme_users_redirect('student', 'Could not add student.', 'danger');
    }

    if ($action === 'toggle_student' && $id > 0) {
        $stmt = mysqli_prepare($conn, 'UPDATE students SET status = IF(status = 1, 0, 1) WHERE id = ? LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        irme_users_redirect('student', 'Student status updated.');
    }

    if ($action === 'delete_student' && $id > 0) {
        $stmt = mysqli_prepare($conn, 'DELETE FROM students WHERE id = ? LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        irme_users_redirect('student', 'Student removed.');
    }

    if ($action === 'reset_student' && $id > 0) {
        $stmt = mysqli_prepare($conn, 'SELECT id, name, email FROM students WHERE id = ? LIMIT 1');
        $row = null;
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $row = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
        }
        if (!$row) {
            irme_users_redirect('student', 'Student not found.', 'danger');
        }
        $sent = irme_auth_create_reset($conn, 'student', $id, (string) $row['email'], (string) $row['name']);
        irme_users_redirect('student', $sent['ok'] ? 'Password reset code sent to the student email.' : $sent['error'], $sent['ok'] ? 'success' : 'danger');
    }
}

if (!empty($_SESSION['users_flash'])) {
    $flash = (string) ($_SESSION['users_flash']['msg'] ?? '');
    $flashType = (string) ($_SESSION['users_flash']['type'] ?? 'success');
    unset($_SESSION['users_flash']);
}

$admins = [];
$counsellors = [];
$students = [];
$like = '%' . $q . '%';

if ($role === 'admin') {
    $sql = 'SELECT id, username, email, status, type FROM admin';
    if ($q !== '') {
        $sql .= ' WHERE username LIKE ? OR email LIKE ?';
    }
    $sql .= ' ORDER BY id ASC';
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        if ($q !== '') {
            mysqli_stmt_bind_param($stmt, 'ss', $like, $like);
        }
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($res && ($row = mysqli_fetch_assoc($res))) {
            if ($statusFilter === 'active' && (int) ($row['status'] ?? 1) !== 1) {
                continue;
            }
            if ($statusFilter === 'inactive' && (int) ($row['status'] ?? 1) === 1) {
                continue;
            }
            $admins[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
}

if ($role === 'counsellor' && $crmReady) {
    $sql = 'SELECT id, counsellor_code, full_name, mobile, email, status FROM counsellors';
    $where = [];
    if ($q !== '') {
        $where[] = '(full_name LIKE ? OR email LIKE ? OR mobile LIKE ? OR counsellor_code LIKE ?)';
    }
    if ($statusFilter === 'active' || $statusFilter === 'inactive') {
        $where[] = 'status = ?';
    }
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY id DESC';
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        if ($q !== '' && ($statusFilter === 'active' || $statusFilter === 'inactive')) {
            mysqli_stmt_bind_param($stmt, 'sssss', $like, $like, $like, $like, $statusFilter);
        } elseif ($q !== '') {
            mysqli_stmt_bind_param($stmt, 'ssss', $like, $like, $like, $like);
        } elseif ($statusFilter === 'active' || $statusFilter === 'inactive') {
            mysqli_stmt_bind_param($stmt, 's', $statusFilter);
        }
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($res && ($row = mysqli_fetch_assoc($res))) {
            $counsellors[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
}

if ($role === 'student') {
    $sql = 'SELECT id, name, email, phone, username, status FROM students';
    $where = [];
    if ($q !== '') {
        $where[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ? OR username LIKE ?)';
    }
    if ($statusFilter === 'active') {
        $where[] = 'status = 1';
    } elseif ($statusFilter === 'inactive') {
        $where[] = 'status = 0';
    }
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY id DESC LIMIT 300';
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        if ($q !== '') {
            mysqli_stmt_bind_param($stmt, 'ssss', $like, $like, $like, $like);
        }
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($res && ($row = mysqli_fetch_assoc($res))) {
            $students[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
}

include __DIR__ . '/seo/includes/layout_top.php';
?>
<link rel="stylesheet" href="assets/admin.css">
<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= $flashType === 'danger' ? 'danger' : 'success' ?>"><?= seo_admin_h($flash) ?></div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap" style="gap:10px;">
    <div>
        <h4 class="mb-1">Users</h4>
        <p class="text-muted mb-0">See admins, counsellors, and students in one place. Activate, pause, remove, or email a reset code.</p>
    </div>
</div>

<ul class="nav nav-pills mb-3">
    <li class="nav-item"><a class="nav-link <?= $role === 'admin' ? 'active' : '' ?>" href="?role=admin">Admins</a></li>
    <li class="nav-item"><a class="nav-link <?= $role === 'counsellor' ? 'active' : '' ?>" href="?role=counsellor">Counsellors</a></li>
    <li class="nav-item"><a class="nav-link <?= $role === 'student' ? 'active' : '' ?>" href="?role=student">Students</a></li>
</ul>

<form method="get" class="form-row mb-3">
    <input type="hidden" name="role" value="<?= seo_admin_h($role) ?>">
    <div class="col-md-5 mb-2">
        <input class="form-control" type="search" name="q" value="<?= seo_admin_h($q) ?>" placeholder="Search name, email, mobile, username">
    </div>
    <div class="col-md-3 mb-2">
        <select class="form-control" name="status">
            <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All statuses</option>
            <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
    </div>
    <div class="col-md-2 mb-2">
        <button class="btn btn-primary btn-block" type="submit">Filter</button>
    </div>
</form>

<?php if ($role === 'admin'): ?>
    <div class="card mb-3">
        <div class="card-body">
            <h5 class="card-title">Add admin</h5>
            <form method="post" class="form-row">
                <input type="hidden" name="csrf_token" value="<?= seo_admin_h($csrf) ?>">
                <input type="hidden" name="action" value="add_admin">
                <div class="col-md-3 mb-2"><input class="form-control" name="username" placeholder="Username" required></div>
                <div class="col-md-3 mb-2"><input class="form-control" type="email" name="email" placeholder="Admin email for OTP" required></div>
                <div class="col-md-3 mb-2"><input class="form-control" type="password" name="password" placeholder="Password, min 8" minlength="8" required></div>
                <div class="col-md-3 mb-2"><button class="btn btn-primary btn-block" type="submit">Add admin</button></div>
            </form>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-bordered">
            <thead class="thead-light"><tr><th>Username</th><th>Email for OTP</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($admins as $row): ?>
                <tr>
                    <td>
                        <form method="post" class="form-inline" style="gap:6px;">
                            <input type="hidden" name="csrf_token" value="<?= seo_admin_h($csrf) ?>">
                            <input type="hidden" name="action" value="save_admin">
                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                            <input class="form-control form-control-sm" name="username" value="<?= seo_admin_h((string) $row['username']) ?>" required>
                    </td>
                    <td>
                            <input class="form-control form-control-sm" type="email" name="email" value="<?= seo_admin_h((string) ($row['email'] ?? '')) ?>" required>
                            <button class="btn btn-outline-primary btn-sm" type="submit">Save</button>
                        </form>
                    </td>
                    <td><span class="badge badge-<?= (int) ($row['status'] ?? 1) === 1 ? 'success' : 'secondary' ?>"><?= (int) ($row['status'] ?? 1) === 1 ? 'Active' : 'Inactive' ?></span></td>
                    <td>
                        <form method="post" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?= seo_admin_h($csrf) ?>">
                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                            <button class="btn btn-outline-secondary btn-sm mb-1" name="action" value="toggle_admin" type="submit"><?= (int) ($row['status'] ?? 1) === 1 ? 'Deactivate' : 'Activate' ?></button>
                            <button class="btn btn-outline-info btn-sm mb-1" name="action" value="reset_admin" type="submit" onclick="return confirm('Email a password reset code to this admin?');">Email reset code</button>
                            <button class="btn btn-outline-danger btn-sm mb-1" name="action" value="delete_admin" type="submit" onclick="return confirm('Remove this admin user?');">Remove</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$admins): ?><tr><td colspan="4" class="text-center text-muted">No admin users found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php if ($role === 'counsellor'): ?>
    <?php if (!$crmReady): ?>
        <div class="alert alert-warning">Counsellor CRM tables are not ready yet. Run the counsellor migration, then reload this page.</div>
    <?php else: ?>
        <div class="card mb-3">
            <div class="card-body">
                <h5 class="card-title">Add counsellor</h5>
                <form method="post" class="form-row">
                    <input type="hidden" name="csrf_token" value="<?= seo_admin_h($csrf) ?>">
                    <input type="hidden" name="action" value="add_counsellor">
                    <div class="col-md-2 mb-2"><input class="form-control" name="counsellor_code" placeholder="Code" required></div>
                    <div class="col-md-3 mb-2"><input class="form-control" name="full_name" placeholder="Full name" required></div>
                    <div class="col-md-2 mb-2"><input class="form-control" name="mobile" placeholder="Mobile" required></div>
                    <div class="col-md-3 mb-2"><input class="form-control" type="email" name="email" placeholder="Counsellor email" required></div>
                    <div class="col-md-2 mb-2"><input class="form-control" type="password" name="password" placeholder="Password" minlength="8" required></div>
                    <div class="col-md-12"><button class="btn btn-primary" type="submit">Add counsellor</button></div>
                </form>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-bordered">
                <thead class="thead-light"><tr><th>Code</th><th>Name</th><th>Email</th><th>Mobile</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($counsellors as $row): ?>
                    <tr>
                        <td><?= seo_admin_h((string) $row['counsellor_code']) ?></td>
                        <td><?= seo_admin_h((string) $row['full_name']) ?></td>
                        <td><?= seo_admin_h((string) $row['email']) ?></td>
                        <td><?= seo_admin_h((string) $row['mobile']) ?></td>
                        <td><span class="badge badge-<?= (string) $row['status'] === 'active' ? 'success' : 'secondary' ?>"><?= (string) $row['status'] === 'active' ? 'Active' : 'Inactive' ?></span></td>
                        <td>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="csrf_token" value="<?= seo_admin_h($csrf) ?>">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <button class="btn btn-outline-secondary btn-sm mb-1" name="action" value="toggle_counsellor" type="submit"><?= (string) $row['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                                <button class="btn btn-outline-info btn-sm mb-1" name="action" value="reset_counsellor" type="submit" onclick="return confirm('Email a password reset code to this counsellor?');">Email reset code</button>
                                <button class="btn btn-outline-danger btn-sm mb-1" name="action" value="delete_counsellor" type="submit" onclick="return confirm('Remove this counsellor?');">Remove</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$counsellors): ?><tr><td colspan="6" class="text-center text-muted">No counsellors found.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php if ($role === 'student'): ?>
    <div class="card mb-3">
        <div class="card-body">
            <h5 class="card-title">Add student</h5>
            <p class="small text-muted">Quick add for login access. Use Add New Student if you also need documents and course details.</p>
            <form method="post" class="form-row">
                <input type="hidden" name="csrf_token" value="<?= seo_admin_h($csrf) ?>">
                <input type="hidden" name="action" value="add_student">
                <div class="col-md-3 mb-2"><input class="form-control" name="name" placeholder="Full name" required></div>
                <div class="col-md-3 mb-2"><input class="form-control" type="email" name="email" placeholder="Student email" required></div>
                <div class="col-md-2 mb-2"><input class="form-control" name="phone" placeholder="Mobile" required></div>
                <div class="col-md-3 mb-2"><input class="form-control" name="username" placeholder="Username optional"></div>
                <div class="col-md-3 mb-2"><input class="form-control" type="password" name="password" placeholder="Password" minlength="6" required></div>
                <div class="col-md-12"><button class="btn btn-primary" type="submit">Add student</button> <a class="btn btn-outline-secondary" href="<?= seo_admin_h($admin_base) ?>/add_students.php">Full student form</a></div>
            </form>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-bordered">
            <thead class="thead-light"><tr><th>Name</th><th>Username</th><th>Email</th><th>Mobile</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($students as $row): ?>
                <tr>
                    <td><?= seo_admin_h((string) $row['name']) ?></td>
                    <td><?= seo_admin_h((string) $row['username']) ?></td>
                    <td><?= seo_admin_h((string) $row['email']) ?></td>
                    <td><?= seo_admin_h((string) $row['phone']) ?></td>
                    <td><span class="badge badge-<?= (int) $row['status'] === 1 ? 'success' : 'secondary' ?>"><?= (int) $row['status'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                    <td>
                        <form method="post" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?= seo_admin_h($csrf) ?>">
                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                            <button class="btn btn-outline-secondary btn-sm mb-1" name="action" value="toggle_student" type="submit"><?= (int) $row['status'] === 1 ? 'Deactivate' : 'Activate' ?></button>
                            <button class="btn btn-outline-info btn-sm mb-1" name="action" value="reset_student" type="submit" onclick="return confirm('Email a password reset code to this student?');">Email reset code</button>
                            <button class="btn btn-outline-danger btn-sm mb-1" name="action" value="delete_student" type="submit" onclick="return confirm('Remove this student?');">Remove</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$students): ?><tr><td colspan="6" class="text-center text-muted">No students found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/seo/includes/layout_bottom.php'; ?>
