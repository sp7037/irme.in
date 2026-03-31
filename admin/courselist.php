<?php
@ob_start();
@session_start();

if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header('location:index.php');
    exit();
}

include("include/config.php");

$admin_username   = $_SESSION['username'] ?? 'Admin';
$currentDateTime  = date('l, F j, Y - g:i A');
$time             = date('Y-m-d H:i:s');

$msg = "";

// ---------------------------
// Toggle course status
// ---------------------------
if (isset($_GET['toggle'])) {
    $id = (int) $_GET['toggle'];

    // Read current status, then flip
    $stmt = mysqli_prepare($conn, "SELECT status FROM course WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if ($row) {
        $newStatus = ((int)$row['status'] === 1) ? 0 : 1;

        $stmt = mysqli_prepare($conn, "UPDATE course SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $newStatus, $id);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $msg = $ok ? "Status updated successfully." : "Status update failed.";
    } else {
        $msg = "Course not found.";
    }

    // Redirect to avoid repeat on refresh
    header("Location: courselist.php");
    exit();
}

// ---------------------------
// Update course
// ---------------------------
if (isset($_POST['submit_update'])) {
    $id     = (int) ($_POST['id'] ?? 0);
    $course = trim($_POST['coursename'] ?? '');
    $amount = trim($_POST['amount'] ?? '');

    if ($id <= 0 || $course === '' || $amount === '') {
        $msg = "Please fill all fields correctly.";
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE course SET coursename = ?, amount = ?, created = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "sssi", $course, $amount, $time, $id);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if ($ok) {
            echo '<script>alert("Course Updated Successfully");</script>';
            echo '<script>window.location.href="courselist.php";</script>';
            exit();
        } else {
            $msg = "Course update failed. Please try again.";
        }
    }
}

// ---------------------------
// Load edit data (if needed)
// ---------------------------
$editData = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];

    $stmt = mysqli_prepare($conn, "SELECT * FROM course WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $editId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $editData = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Course List - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap & FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Shared Admin CSS -->
    <link rel="stylesheet" href="assets/admin.css">

    <!-- DataTables (CDN) -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap4.min.css">
</head>

<body>
<?php
    $activeMenu = 'courses';
    include __DIR__ . '/partials/admin_sidebar.php';
?>

<div class="main-content">
    <!-- Header -->
    <header class="header-section">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center">
                <div class="admin-profile">
                    <div class="admin-avatar"><?= strtoupper(substr($admin_username, 0, 1)) ?></div>
                    <div class="admin-info">
                        <h5><?= htmlspecialchars($admin_username) ?></h5>
                        <p>Course Management • IRME Portal</p>
                    </div>
                </div>

                <div class="d-flex align-items-center" style="gap:12px;">
                    <div class="datetime-display">
                        <i class="fas fa-clock"></i> <?= htmlspecialchars($currentDateTime) ?>
                    </div>
                    <a href="logout.php" class="btn btn-outline-danger btn-sm"
                       onclick="return confirm('Are you sure you want to logout?')">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main class="dashboard-content">
        <div class="container-fluid">

            <div class="welcome-banner fade-in">
                <h2>Course List</h2>
                <p>View, edit, and activate/deactivate courses.</p>
            </div>

            <?php if (!empty($msg)): ?>
                <div class="alert alert-info"><?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>

            <!-- Update Course Form (only when edit is set) -->
            <?php if ($editData): ?>
                <div class="dashboard-card fade-in mb-4">
                    <h5 style="font-weight:800;color:#2c3e50;">
                        <i class="fas fa-edit"></i> Update Course
                    </h5>
                    <form method="POST" class="mt-3" autocomplete="off">
                        <input type="hidden" name="id" value="<?= (int)$editData['id'] ?>">

                        <div class="form-group">
                            <label><strong>Course Name</strong></label>
                            <input type="text" class="form-control" name="coursename"
                                   value="<?= htmlspecialchars($editData['coursename'] ?? '') ?>"
                                   required>
                        </div>

                        <div class="form-group">
                            <label><strong>Fees</strong></label>
                            <input type="text" class="form-control" name="amount"
                                   value="<?= htmlspecialchars($editData['amount'] ?? '') ?>"
                                   required>
                        </div>

                        <div class="text-center">
                            <button type="submit" name="submit_update" class="btn btn-primary px-4">
                                <i class="fas fa-save"></i> Update
                            </button>
                            <a href="courselist.php" class="btn btn-outline-secondary px-4 ml-2">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Course Table -->
            <div class="dashboard-card fade-in">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="m-0" style="font-weight:800;color:#2c3e50;">
                        <i class="fas fa-list"></i> Courses
                    </h5>
                    <a href="add_course.php" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Add Course
                    </a>
                </div>

                <div class="table-responsive">
                    <table id="courseTable" class="table table-striped table-bordered" style="font-size: 14px;">
                        <thead>
                        <tr>
                            <th>S. No.</th>
                            <th>Course Name</th>
                            <th>Fees</th>
                            <th>Created</th>
                            <th>Status</th>
                            <th style="min-width: 160px;">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $sno = 1;
                        $fetch_query = mysqli_query($conn, "SELECT * FROM course ORDER BY id DESC");
                        while ($data = mysqli_fetch_assoc($fetch_query)) {
                            $isActive = ((int)($data['status'] ?? 0) === 1);
                            ?>
                            <tr>
                                <td><?= $sno++; ?></td>
                                <td><?= htmlspecialchars($data['coursename'] ?? '') ?></td>
                                <td><?= htmlspecialchars($data['amount'] ?? '') ?></td>
                                <td>
                                    <?= !empty($data['created']) ? date('d-m-Y', strtotime($data['created'])) : '-' ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?= $isActive ? 'success' : 'danger' ?>">
                                        <?= $isActive ? 'Active' : 'De Active' ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="courselist.php?toggle=<?= (int)$data['id'] ?>"
                                       class="btn btn-sm btn-secondary"
                                       onclick="return confirm('Change status for this course?');">
                                        <i class="fas fa-sync"></i> Status
                                    </a>

                                    <a href="courselist.php?edit=<?= (int)$data['id'] ?>"
                                       class="btn btn-sm btn-primary"
                                       onclick="return confirm('Edit this course?');">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>

            </div>

        </div>
    </main>
</div>

<!-- Scripts -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>

<!-- Sidebar JS -->
<script src="assets/admin.js"></script>

<!-- DataTables -->
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap4.min.js"></script>
<script>
  $(function() {
    $('#courseTable').DataTable({
      pageLength: 10,
      order: [[0, 'asc']]
    });
  });
</script>

</body>
</html>
