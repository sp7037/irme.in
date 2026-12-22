<?php 
session_start();

// Check admin session
if(!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header('location:index.php');
    exit();
}

// Admin info
$adminid = $_SESSION['aid'];
$admin_username = $_SESSION['username'] ?? 'Admin';
$admin_type = $_SESSION['type'] ?? '1';

// Include config
if (file_exists("include/config.php")) {
    include("include/config.php");
}
require_once __DIR__ . '/../include/lead_counsellor_crm.php';

// Safe stats defaults
$stats = [
    'students' => 0,
    'courses' => 0,
    'centers' => 0,
    'certificates' => 0,
    'marksheets' => 0,
    'exams' => 0,
    'lead_pending_first_contact' => 0,
    'lead_pending_followup_today' => 0,
    'lead_new_received' => 0,
    'pending_applications' => 0
];

if (!function_exists('irme_admin_safe_query')) {
    function irme_admin_safe_query($conn, string $sql)
    {
        try {
            return mysqli_query($conn, $sql);
        } catch (Throwable $e) {
            error_log('[admin dashboard] query failed: ' . $e->getMessage());
            return false;
        }
    }
}

if (isset($conn) && $conn) {
    try {
        require_once dirname(__DIR__) . '/include/student_application.php';
        irme_student_application_ensure_schema($conn);
    } catch (Throwable $e) {
        error_log('[admin dashboard] schema ensure failed: ' . $e->getMessage());
    }

    // Students
    $result = irme_admin_safe_query($conn, "SELECT COUNT(*) as total FROM students WHERE status = 1 AND (application_status = 'approved' OR application_status IS NULL OR application_status = '')");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        $stats['students'] = $row['total'] ?? 0;
    }

    $result = irme_admin_safe_query($conn, "SELECT COUNT(*) as total FROM students WHERE application_status = 'pending'");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        $stats['pending_applications'] = $row['total'] ?? 0;
    }

    // Courses
    $result = irme_admin_safe_query($conn, "SELECT COUNT(*) as total FROM course");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        $stats['courses'] = $row['total'] ?? 0;
    }

    // Centers
    $result = irme_admin_safe_query($conn, "SELECT COUNT(*) as total FROM center");
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        $stats['centers'] = $row['total'] ?? 0;
    }

    // Optional tables (if exist)
    // Shop stats
    $check = irme_admin_safe_query($conn, "SHOW TABLES LIKE 'shop_products'");
    if ($check && mysqli_num_rows($check) > 0) {
        $r = irme_admin_safe_query($conn, "SELECT COUNT(*) as total FROM shop_products");
        if ($r) { $row = mysqli_fetch_assoc($r); $stats['shop_products'] = $row['total'] ?? 0; }
        $r = irme_admin_safe_query($conn, "SELECT COUNT(*) as total FROM shop_orders");
        if ($r) { $row = mysqli_fetch_assoc($r); $stats['shop_orders'] = $row['total'] ?? 0; }
    } else {
        $stats['shop_products'] = 0;
        $stats['shop_orders'] = 0;
    }

    $tables_to_check = [
        'certificate' => 'certificates',
        'marksheet_headers' => 'marksheets',
        'exam' => 'exams'
    ];

    foreach ($tables_to_check as $table => $stat_key) {
        $check = irme_admin_safe_query($conn, "SHOW TABLES LIKE '$table'");
        if ($check && mysqli_num_rows($check) > 0) {
            $count = irme_admin_safe_query($conn, "SELECT COUNT(*) as total FROM $table");
            if ($count) {
                $row = mysqli_fetch_assoc($count);
                $stats[$stat_key] = $row['total'] ?? 0;
            }
        }
    }

    try {
        if (lead_crm_module_ready($conn)) {
            $leadSql = "SELECT
                SUM(" . lead_crm_pending_first_contact_condition('sl') . ") AS lead_pending_first_contact,
                SUM(" . lead_crm_pending_followup_today_condition('sl') . ") AS lead_pending_followup_today,
                SUM(sl.assigned_counsellor_id IS NULL AND sl.status = 'new') AS lead_new_received
                FROM seo_leads sl";
            $result = irme_admin_safe_query($conn, $leadSql);
            if ($result) {
                $row = mysqli_fetch_assoc($result);
                $stats['lead_pending_first_contact'] = (int) ($row['lead_pending_first_contact'] ?? 0);
                $stats['lead_pending_followup_today'] = (int) ($row['lead_pending_followup_today'] ?? 0);
                $stats['lead_new_received'] = (int) ($row['lead_new_received'] ?? 0);
            }
        }
    } catch (Throwable $e) {
        error_log('[admin dashboard] lead stats failed: ' . $e->getMessage());
    }
}

$currentDateTime = date('l, F j, Y - g:i A');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Admin Dashboard - IRME Portal</title>
    <meta name="description" content="Admin Dashboard">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap & FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Admin global CSS -->
    <link rel="stylesheet" href="assets/admin.css">
</head>

<body>
    <?php
      $activeMenu = '';
      include __DIR__ . '/partials/admin_sidebar.php';
    ?>

    <div class="main-content">
        <!-- Header -->
        <header class="header-section">
            <div class="container-fluid">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="admin-profile">
                        <div class="admin-avatar">
                            <?= strtoupper(substr($admin_username, 0, 1)) ?>
                        </div>
                        <div class="admin-info">
                            <h5>Welcome, <?= htmlspecialchars($admin_username) ?>!</h5>
                            <p>Administrator • IRME Portal</p>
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

        <!-- Dashboard Content -->
        <main class="dashboard-content">
            <div class="container-fluid">
                <div class="welcome-banner fade-in">
                    <h2>Admin Dashboard 🎓</h2>
                    <p>Manage your educational institution efficiently with comprehensive tools and insights.</p>
                </div>

                <div class="row mb-3">
                    <div class="col-lg-4 col-md-6">
                        <div class="dashboard-card fade-in" style="border-left:5px solid #dc2626;">
                            <div class="card-icon" style="background:#dc2626;color:#fff"><i class="fas fa-phone-alt"></i></div>
                            <div class="card-number" style="color:#dc2626"><?= (int)$stats['lead_pending_first_contact'] ?></div>
                            <div class="card-title">First Contact Pending</div>
                            <a href="seo_leads.php?f_task=first_contact" class="card-link">
                                <i class="fas fa-arrow-right"></i> View Inquiries
                            </a>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <div class="dashboard-card fade-in" style="border-left:5px solid #dc2626;">
                            <div class="card-icon" style="background:#dc2626;color:#fff"><i class="fas fa-bell"></i></div>
                            <div class="card-number" style="color:#dc2626"><?= (int)$stats['lead_pending_followup_today'] ?></div>
                            <div class="card-title">Follow-ups Waiting Today</div>
                            <a href="seo_leads.php?f_task=followup_today" class="card-link">
                                <i class="fas fa-arrow-right"></i> View Follow-ups
                            </a>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <div class="dashboard-card fade-in">
                            <div class="card-icon" style="background:#0f766e;color:#fff"><i class="fas fa-address-book"></i></div>
                            <div class="card-number"><?= (int)$stats['lead_new_received'] ?></div>
                            <div class="card-title">New Received Inquiries</div>
                            <a href="seo_leads.php" class="card-link">
                                <i class="fas fa-arrow-right"></i> Open Lead Management
                            </a>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-4 col-md-6">
                        <div class="dashboard-card fade-in">
                            <div class="card-icon students"><i class="fas fa-user-graduate"></i></div>
                            <div class="card-number"><?= (int)$stats['students'] ?></div>
                            <div class="card-title">Active Students</div>
                            <a href="activestudents.php" class="card-link">
                                <i class="fas fa-arrow-right"></i> Manage Students
                            </a>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <div class="dashboard-card fade-in">
                            <div class="card-icon" style="background:#f59e0b;color:#fff"><i class="fas fa-inbox"></i></div>
                            <div class="card-number"><?= (int)$stats['pending_applications'] ?></div>
                            <div class="card-title">New Applications</div>
                            <a href="new_applications.php" class="card-link">
                                <i class="fas fa-arrow-right"></i> Review Applications
                            </a>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <div class="dashboard-card fade-in">
                            <div class="card-icon courses"><i class="fas fa-book"></i></div>
                            <div class="card-number"><?= (int)$stats['courses'] ?></div>
                            <div class="card-title">Total Courses</div>
                            <a href="courselist.php" class="card-link">
                                <i class="fas fa-arrow-right"></i> Manage Courses
                            </a>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <div class="dashboard-card fade-in">
                            <div class="card-icon centers"><i class="fas fa-university"></i></div>
                            <div class="card-number"><?= (int)$stats['centers'] ?></div>
                            <div class="card-title">Total Centers</div>
                            <a href="center.php" class="card-link">
                                <i class="fas fa-arrow-right"></i> Manage Centers
                            </a>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <div class="dashboard-card fade-in">
                            <div class="card-icon certificates"><i class="fas fa-certificate"></i></div>
                            <div class="card-number"><?= (int)$stats['certificates'] ?></div>
                            <div class="card-title">Total Certificates</div>
                            <a href="certificates/" class="card-link">
                                <i class="fas fa-arrow-right"></i> Manage Certificates
                            </a>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <div class="dashboard-card fade-in">
                            <div class="card-icon marksheets"><i class="fas fa-file-alt"></i></div>
                            <div class="card-number"><?= (int)$stats['marksheets'] ?></div>
                            <div class="card-title">Total Marksheets</div>
                            <a href="marksheets/" class="card-link">
                                <i class="fas fa-arrow-right"></i> Manage Marksheets
                            </a>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <div class="dashboard-card fade-in">
                            <div class="card-icon exams"><i class="fas fa-edit"></i></div>
                            <div class="card-number"><?= (int)$stats['exams'] ?></div>
                            <div class="card-title">Total Exams</div>
                            <a href="examlist.php" class="card-link">
                                <i class="fas fa-arrow-right"></i> Manage Exams
                            </a>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <div class="dashboard-card fade-in">
                            <div class="card-icon" style="background:linear-gradient(135deg,#1e3a5f,#2c5282);color:#fff"><i class="fas fa-shopping-cart"></i></div>
                            <div class="card-number"><?= (int)($stats['shop_products'] ?? 0) ?></div>
                            <div class="card-title">Shop Products</div>
                            <a href="shop/products.php" class="card-link">
                                <i class="fas fa-arrow-right"></i> Manage Products
                            </a>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6">
                        <div class="dashboard-card fade-in">
                            <div class="card-icon" style="background:linear-gradient(135deg,#059669,#10b981);color:#fff"><i class="fas fa-receipt"></i></div>
                            <div class="card-number"><?= (int)($stats['shop_orders'] ?? 0) ?></div>
                            <div class="card-title">Shop Orders</div>
                            <a href="shop/orders.php" class="card-link">
                                <i class="fas fa-arrow-right"></i> View Orders
                            </a>
                        </div>
                    </div>
                </div>

                <div class="quick-actions fade-in">
                    <h5><i class="fas fa-bolt"></i> Quick Actions</h5>
                    <div class="text-center">
                        <a href="add_course.php" class="action-btn">
                            <i class="fas fa-plus"></i> Add Course
                        </a>
                        <a href="students.php" class="action-btn secondary">
                            <i class="fas fa-user-plus"></i> Add Student
                        </a>
                        <a href="certificates/" class="action-btn success">
                            <i class="fas fa-certificate"></i> Generate Certificate
                        </a>
                        <a href="marksheets/generate_marksheet.php" class="action-btn warning">
                            <i class="fas fa-file-alt"></i> Generate Marksheet
                        </a>
                        <a href="shop/products.php" class="action-btn" style="background:#1e3a5f;color:#fff">
                            <i class="fas fa-shopping-cart"></i> Shop Products
                        </a>
                        <a href="shop/orders.php" class="action-btn" style="background:#059669;color:#fff">
                            <i class="fas fa-receipt"></i> Shop Orders
                        </a>
                        <a href="add_exam.php" class="action-btn danger">
                            <i class="fas fa-plus"></i> Create Exam
                        </a>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- Scripts: include ONCE -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>

    <!-- Sidebar behaviour -->
    <script src="assets/admin.js"></script>

    <!-- Dashboard small UX -->
    <script>
      $(function() {
        $('.fade-in').each(function(index) {
          $(this).css('animation-delay', (index * 0.08) + 's');
        });

        $('.dashboard-card').hover(
          function() { $(this).find('.card-icon').css('transform', 'scale(1.07)'); },
          function() { $(this).find('.card-icon').css('transform', 'scale(1)'); }
        );
      });
    </script>
</body>
</html>
