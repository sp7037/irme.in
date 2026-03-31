<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session and output buffering
session_start();
ob_start();

include_once("include/config.php");

// Check admin access
if (!isset($_SESSION['aid']) || empty($_SESSION['aid']) || !isset($_SESSION['type']) || empty($_SESSION['type'])) {
    header("location:index.php");
    exit();
}

// Include header
include('include/header.php');

// Fetch marksheets
$marksheets = $conn->query("
    SELECT mh.id, mh.semester, mh.academic_year, mh.date_of_issue, 
           mh.percentage, mh.overall_result,
           ms.student_name, ms.registration_no, ms.course_name
    FROM marksheet_headers mh
    JOIN marksheet_students ms ON mh.student_id = ms.id
    WHERE mh.status = 'active'
    ORDER BY mh.date_of_issue DESC
");
?>

<div class="content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header card-header-primary">
                        <div class="row">
                            <div class="col-md-6">
                                <h4 class="card-title">
                                    <i class="fa fa-file-alt"></i> Manage Marksheets
                                </h4>
                                <p class="card-category">View and manage all generated marksheets</p>
                            </div>
                            <div class="col-md-6 text-right">
                                <a href="generate_marksheet.php" class="btn btn-success btn-sm">
                                    <i class="fa fa-plus-circle"></i> Generate New
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_SESSION['success_msg'])): ?>
                            <div class="alert alert-success alert-dismissible fade show">
                                <i class="fa fa-check-circle"></i> <?= $_SESSION['success_msg'] ?>
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                            </div>
                            <?php unset($_SESSION['success_msg']); ?>
                        <?php endif; ?>
                        
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="text-primary">
                                    <tr>
                                        <th>#</th>
                                        <th>Student Name</th>
                                        <th>Registration No</th>
                                        <th>Course</th>
                                        <th>Semester</th>
                                        <th>Percentage</th>
                                        <th>Result</th>
                                        <th>Date</th>
                                        <th class="text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($marksheets->num_rows > 0): ?>
                                        <?php $counter = 1; ?>
                                        <?php while ($row = $marksheets->fetch_assoc()): ?>
                                            <tr>
                                                <td><?= $counter++ ?></td>
                                                <td><?= htmlspecialchars($row['student_name']) ?></td>
                                                <td><?= htmlspecialchars($row['registration_no']) ?></td>
                                                <td><?= htmlspecialchars($row['course_name']) ?></td>
                                                <td><?= htmlspecialchars($row['semester']) ?></td>
                                                <td>
                                                    <div class="progress" style="height: 20px;">
                                                        <div class="progress-bar <?= $row['percentage'] >= 35 ? 'bg-success' : 'bg-danger' ?>" 
                                                             role="progressbar" 
                                                             style="width: <?= $row['percentage'] ?>%;" 
                                                             aria-valuenow="<?= $row['percentage'] ?>" 
                                                             aria-valuemin="0" 
                                                             aria-valuemax="100">
                                                            <?= number_format($row['percentage'], 2) ?>%
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge badge-<?= $row['overall_result'] == 'PASSED' ? 'success' : 'danger' ?>">
                                                        <?= $row['overall_result'] ?>
                                                    </span>
                                                </td>
                                                <td><?= date('d M Y', strtotime($row['date_of_issue'])) ?></td>
                                                <td class="td-actions text-right">
                                                    <a href="view_admin_marksheet.php?id=<?= $row['id'] ?>" 
                                                       class="btn btn-info btn-link btn-sm" 
                                                       data-toggle="tooltip" 
                                                       data-placement="top" 
                                                       title="View Marksheet">
                                                        <i class="fa fa-eye"></i>
                                                    </a>
                                                    <a href="edit_marksheet.php?id=<?= $row['id'] ?>" 
                                                       class="btn btn-warning btn-link btn-sm" 
                                                       data-toggle="tooltip" 
                                                       data-placement="top" 
                                                       title="Edit Marksheet">
                                                        <i class="fa fa-edit"></i>
                                                    </a>
                                                    <button type="button" 
                                                            class="btn btn-danger btn-link btn-sm" 
                                                            data-toggle="modal" 
                                                            data-target="#deleteModal<?= $row['id'] ?>"
                                                            title="Delete Marksheet">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                    
                                                    <!-- Delete Confirmation Modal -->
                                                    <div class="modal fade" id="deleteModal<?= $row['id'] ?>" tabindex="-1" role="dialog">
                                                        <div class="modal-dialog" role="document">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title">Confirm Deletion</h5>
                                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                                        <span aria-hidden="true">&times;</span>
                                                                    </button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <p>Are you sure you want to delete the marksheet for <?= htmlspecialchars($row['student_name']) ?>?</p>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                                    <a href="delete_marksheet.php?id=<?= $row['id'] ?>" class="btn btn-danger">Delete</a>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="9" class="text-center">
                                                <div class="alert alert-info">
                                                    <i class="fa fa-info-circle"></i> No marksheets found. Generate a new marksheet to get started.
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div class="stats">
                            <i class="fa fa-history"></i> Last updated <?= date('d M Y H:i:s') ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include('include/footer.php'); ?>

<script>
// Initialize tooltips
$(document).ready(function(){
    $('[data-toggle="tooltip"]').tooltip();
    
    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
        $('.alert').alert('close');
    }, 5000);
});
</script>