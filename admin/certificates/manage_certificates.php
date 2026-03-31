<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once("../include/config.php");

// Check if Admin is logged in
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header("location:../index.php");
    exit();
}

$successMsg = "";
$errorMsg = "";

// Handle certificate actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'delete_certificate':
                $cert_id = mysqli_real_escape_string($conn, $_POST['cert_id']);
                $deleteQuery = "UPDATE certificate SET status = 'deleted' WHERE id = '$cert_id'";
                if (mysqli_query($conn, $deleteQuery)) {
                    $successMsg = "Certificate deleted successfully!";
                } else {
                    $errorMsg = "Error deleting certificate: " . mysqli_error($conn);
                }
                break;
                
            case 'regenerate_certificate':
                $cert_id = mysqli_real_escape_string($conn, $_POST['cert_id']);
                $updateQuery = "UPDATE certificate SET issue_date = NOW(), updated_at = NOW() WHERE id = '$cert_id'";
                if (mysqli_query($conn, $updateQuery)) {
                    $successMsg = "Certificate regenerated successfully!";
                } else {
                    $errorMsg = "Error regenerating certificate: " . mysqli_error($conn);
                }
                break;
                
            case 'edit_certificate':
                $cert_id = mysqli_real_escape_string($conn, $_POST['cert_id']);
                $student_id = mysqli_real_escape_string($conn, $_POST['student_id']);
                $course_id = mysqli_real_escape_string($conn, $_POST['course_id']);
                $certificate_type = mysqli_real_escape_string($conn, $_POST['certificate_type']);
                $session = mysqli_real_escape_string($conn, $_POST['session']);
                $duration = mysqli_real_escape_string($conn, $_POST['duration']);
                $issue_date = mysqli_real_escape_string($conn, $_POST['issue_date']);
                $validity_date = !empty($_POST['validity_date']) ? "'" . mysqli_real_escape_string($conn, $_POST['validity_date']) . "'" : 'NULL';
                $certificate_serial_no = mysqli_real_escape_string($conn, $_POST['certificate_serial_no']);
                $council_reg_no = !empty($_POST['council_reg_no']) ? "'" . mysqli_real_escape_string($conn, $_POST['council_reg_no']) . "'" : 'NULL';
                
                $updateQuery = "UPDATE certificate SET 
                    student_id = '$student_id',
                    course_id = '$course_id',
                    certificate_type = '$certificate_type',
                    session = '$session',
                    duration = '$duration',
                    issue_date = '$issue_date',
                    validity_date = $validity_date,
                    certificate_serial_no = '$certificate_serial_no',
                    council_reg_no = $council_reg_no,
                    updated_at = NOW()
                    WHERE id = '$cert_id'";
                
                if (mysqli_query($conn, $updateQuery)) {
                    $successMsg = "Certificate updated successfully!";
                } else {
                    $errorMsg = "Error updating certificate: " . mysqli_error($conn);
                }
                break;
        }
    }
}

// Pagination setup
$limit = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Search functionality
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$filter_type = isset($_GET['filter_type']) ? mysqli_real_escape_string($conn, $_GET['filter_type']) : '';
$filter_course = isset($_GET['filter_course']) ? mysqli_real_escape_string($conn, $_GET['filter_course']) : '';

// Build query
$whereClause = "WHERE c.id IS NOT NULL";
if ($search) {
    $whereClause .= " AND (s.name LIKE '%$search%' OR s.username LIKE '%$search%' OR c.certificate_serial_no LIKE '%$search%' OR c.council_reg_no LIKE '%$search%')";
}
if ($filter_type) {
    $whereClause .= " AND c.certificate_type = '$filter_type'";
}
if ($filter_course) {
    $whereClause .= " AND c.course_id = '$filter_course'";
}

// Count total records
$countQuery = "
    SELECT COUNT(*) as total 
    FROM certificate c 
    JOIN students s ON c.student_id = s.id 
    JOIN course co ON c.course_id = co.id 
    $whereClause AND (c.status IS NULL OR c.status != 'deleted')
";
$countResult = mysqli_query($conn, $countQuery);
$totalRecords = mysqli_fetch_assoc($countResult)['total'];
$totalPages = ceil($totalRecords / $limit);

// Fetch certificates
$certificatesQuery = "
    SELECT c.*, 
           s.name as student_name, 
           s.username as enrollment_no, 
           s.email,
           co.coursename
    FROM certificate c 
    JOIN students s ON c.student_id = s.id 
    JOIN course co ON c.course_id = co.id 
    $whereClause AND (c.status IS NULL OR c.status != 'deleted')
    ORDER BY c.created_at DESC 
    LIMIT $limit OFFSET $offset
";
$certificates = mysqli_query($conn, $certificatesQuery);

// Fetch data for modals
$coursesQuery = mysqli_query($conn, "SELECT * FROM course WHERE status = 1 ORDER BY coursename");
$coursesForModal = mysqli_query($conn, "SELECT * FROM course WHERE status = 1 ORDER BY coursename");
$studentsQuery = mysqli_query($conn, "SELECT id, name, username, email FROM students ORDER BY name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Certificates - IRME</title>
       <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/admin.css">
</head>
<body>
   
    <?php
$sidebar = __DIR__ . "/../partials/admin_sidebar.php";
if (!file_exists($sidebar)) {
    die("Sidebar missing: " . $sidebar);
}
include_once($sidebar);
?>

<div class="main-content">
        <!-- Success/Error Messages -->
        <?php if ($successMsg): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle"></i> <?= $successMsg ?>
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        <?php endif; ?>
        
        <?php if ($errorMsg): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle"></i> <?= $errorMsg ?>
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
        <?php endif; ?>

        <!-- Search and Filter Section -->
        <div class="search-box">
            <form method="GET" action="">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label><i class="fas fa-search"></i> Search</label>
                            <input type="text" class="form-control" name="search" 
                                   value="<?= htmlspecialchars($search) ?>"
                                   placeholder="Student name, enrollment no, certificate no...">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label><i class="fas fa-filter"></i> Certificate Type</label>
                            <select class="form-control" name="filter_type">
                                <option value="">All Types</option>
                                <option value="completion" <?= $filter_type == 'completion' ? 'selected' : '' ?>>Completion</option>
                                <option value="council" <?= $filter_type == 'council' ? 'selected' : '' ?>>Council</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label><i class="fas fa-book"></i> Course</label>
                            <select class="form-control" name="filter_course">
                                <option value="">All Courses</option>
                                <?php while ($course = mysqli_fetch_assoc($coursesQuery)): ?>
                                    <option value="<?= $course['id'] ?>" <?= $filter_course == $course['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($course['coursename']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label>&nbsp;</label>
                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="fas fa-search"></i> Search
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Certificates Table -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-certificate"></i> All Certificates 
                    <span class="badge badge-light ml-2"><?= $totalRecords ?></span>
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Course</th>
                                <th>Type</th>
                                <th>Certificate Details</th>
                                <th>Issue Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($certificates) > 0): ?>
                                <?php while ($cert = mysqli_fetch_assoc($certificates)): ?>
                                <tr>
                                    <td>
                                        <div class="student-info">
                                            <div class="student-avatar">
                                                <?= strtoupper(substr($cert['student_name'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <strong><?= htmlspecialchars($cert['student_name']) ?></strong><br>
                                                <small class="text-muted"><?= htmlspecialchars($cert['enrollment_no']) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($cert['coursename']) ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge-<?= $cert['certificate_type'] ?>">
                                            <?= ucfirst($cert['certificate_type']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="certificate-details">
                                            <strong>Cert No:</strong> <?= htmlspecialchars($cert['certificate_serial_no'] ?? 'N/A') ?><br>
                                            <?php if ($cert['certificate_type'] == 'council'): ?>
                                                <strong>Reg No:</strong> <?= htmlspecialchars($cert['council_reg_no'] ?? 'N/A') ?><br>
                                            <?php endif; ?>
                                            <strong>Session:</strong> <?= htmlspecialchars($cert['session']) ?><br>
                                            <strong>Duration:</strong> <?= htmlspecialchars($cert['duration']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?= date('d-m-Y', strtotime($cert['issue_date'])) ?><br>
                                        <?php if ($cert['validity_date']): ?>
                                            <small class="text-muted">
                                                Valid till: <?= date('d-m-Y', strtotime($cert['validity_date'])) ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $isExpired = $cert['validity_date'] && strtotime($cert['validity_date']) < time();
                                        if ($isExpired): ?>
                                            <span class="badge badge-danger">Expired</span>
                                        <?php else: ?>
                                            <span class="badge badge-success">Active</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="view_certificate.php?id=<?= $cert['id'] ?>&type=<?= $cert['certificate_type'] ?>" 
                                           class="btn btn-primary btn-action" target="_blank" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <button class="btn btn-info btn-action" 
                                                onclick="editCertificate(<?= $cert['id'] ?>)" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="download_certificate.php?id=<?= $cert['id'] ?>&type=<?= $cert['certificate_type'] ?>" 
                                           class="btn btn-success btn-action" target="_blank" title="Download">
                                            <i class="fas fa-download"></i>
                                        </a>
                                        <button class="btn btn-warning btn-action" 
                                                onclick="regenerateCertificate(<?= $cert['id'] ?>)" title="Regenerate">
                                            <i class="fas fa-redo"></i>
                                        </button>
                                        <button class="btn btn-danger btn-action" 
                                                onclick="deleteCertificate(<?= $cert['id'] ?>, '<?= htmlspecialchars($cert['student_name']) ?>')" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <i class="fas fa-certificate fa-3x text-muted mb-3"></i><br>
                                        <h5 class="text-muted">No certificates found</h5>
                                        <p class="text-muted">Try adjusting your search or filter criteria</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <nav aria-label="Certificate pagination" class="mt-4">
                <ul class="pagination">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&filter_type=<?= urlencode($filter_type) ?>&filter_course=<?= urlencode($filter_course) ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&filter_type=<?= urlencode($filter_type) ?>&filter_course=<?= urlencode($filter_course) ?>">
                                <?= $i ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $totalPages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&filter_type=<?= urlencode($filter_type) ?>&filter_course=<?= urlencode($filter_course) ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
</div><!-- /.main-content -->

    <!-- INCLUDE PART 2 HERE -->
    <?php include 'manage_certificates_modals.php'; ?>

    <!-- Scripts -->
     <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>

<!-- Sidebar behaviour -->
<script src="../assets/admin.js"></script>
    <script src="js/manage_certificates.js"></script>
</body>
</html>