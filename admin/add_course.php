<?php
@ob_start();
@session_start();
include("include/config.php");

// Session check (same pattern as dashboard)
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header('location:index.php');
    exit();
}

$admin_username = $_SESSION['username'] ?? 'Admin';
$currentDateTime = date('l, F j, Y - g:i A');

$time = date('Y-m-d H:i:s');
$msg = "";

if (isset($_POST['submit'])) {

    $course = trim($_POST['coursename'] ?? '');
    $amount = trim($_POST['amount'] ?? '');

    if ($course === '' || $amount === '') {
        $msg = "Please fill all fields.";
    } else {
        // (Optional improvement) use prepared statement
        $stmt = mysqli_prepare($conn, "INSERT INTO course (coursename, amount, created) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sss", $course, $amount, $time);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if ($ok) {
            echo '<script>alert("Course Added Successfully");</script>';
            echo '<script>window.location.href = "courselist.php";</script>';
            exit();
        } else {
            $msg = "Course Not Added. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Add Course - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap & FontAwesome (CDN like dashboard) -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    <!-- Font -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Shared Admin CSS -->
    <link rel="stylesheet" href="assets/admin.css">
</head>

<body>
<?php
    // Highlight menu
    $activeMenu = 'courses';
    include __DIR__ . '/partials/admin_sidebar.php';
?>

<div class="main-content">
    <!-- Top Header like dashboard -->
    <header class="header-section">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center">
                <div class="admin-profile">
                    <div class="admin-avatar">
                        <?= strtoupper(substr($admin_username, 0, 1)) ?>
                    </div>
                    <div class="admin-info">
                        <h5><?= htmlspecialchars($admin_username) ?></h5>
                        <p>Add Course • IRME Portal</p>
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

    <!-- Page Content -->
    <main class="dashboard-content">
        <div class="container-fluid">
            <div class="welcome-banner fade-in">
                <h2>Add Course</h2>
                <p>Create a new course and set fees.</p>
            </div>

            <div class="row justify-content-center">
                <div class="col-lg-7 col-md-10">
                    <div class="dashboard-card fade-in">
                        <h5 class="mb-3" style="font-weight:800;color:#2c3e50;">
                            <i class="fas fa-plus-circle"></i> New Course Details
                        </h5>

                        <?php if (!empty($msg)): ?>
                            <div class="alert alert-warning"><?= htmlspecialchars($msg) ?></div>
                        <?php endif; ?>

                        <form method="POST" autocomplete="off">
                            <div class="form-group">
                                <label><strong>Course Name</strong></label>
                                <input type="text" class="form-control" name="coursename"
                                       placeholder="Enter Course Name" required>
                            </div>

                            <div class="form-group">
                                <label><strong>Fees</strong></label>
                                <input type="text" class="form-control" name="amount"
                                       placeholder="Enter Course Fees" required>
                            </div>

                            <div class="text-center">
                                <button type="submit" name="submit" class="btn btn-primary px-4">
                                    <i class="fas fa-save"></i> Submit
                                </button>
                                <a href="courselist.php" class="btn btn-outline-secondary px-4 ml-2">
                                    <i class="fas fa-list"></i> Course List
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </main>
</div>

<!-- Scripts (ONLY ONCE) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>

<!-- Sidebar JS -->
<script src="assets/admin.js"></script>

</body>
</html>
