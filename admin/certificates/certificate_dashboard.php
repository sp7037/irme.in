<?php
session_start();
include_once("../include/config.php");

// Check if Admin is logged in
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header("location:../index.php");
    exit();
}

$successMsg = "";
$errorMsg = "";

// Fetch Courses
$courseQuery = mysqli_query($conn, "SELECT * FROM course WHERE status=1");

// Get certificate statistics
$totalCertificates = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM certificate"))['count'];
$completionCertificates = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM certificate WHERE certificate_type='completion'"))['count'];
$councilCertificates = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM certificate WHERE certificate_type='council'"))['count'];
$recentCertificates = mysqli_query($conn, "
    SELECT c.*, s.name as student_name, s.username as enrollment_no, co.coursename 
    FROM certificate c 
    JOIN students s ON c.student_id = s.id 
    JOIN course co ON c.course_id = co.id 
    ORDER BY c.created_at DESC 
    LIMIT 10
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate Management System - IRME</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fc;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px 0;
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            margin: 5px 0;
            border-radius: 8px;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background-color: rgba(255,255,255,0.1);
            color: white;
            transform: translateX(5px);
        }
        .sidebar .nav-link i {
            margin-right: 10px;
            width: 20px;
        }
        .main-content {
            padding: 20px;
        }
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            margin-bottom: 15px;
        }
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #2c3e50;
        }
        .stat-label {
            color: #7f8c8d;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 20px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 25px;
            padding: 10px 25px;
            transition: all 0.3s;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .btn-success {
            background: linear-gradient(135deg, #56ab2f 0%, #a8e6cf 100%);
            border: none;
            border-radius: 25px;
        }
        .btn-warning {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            border: none;
            border-radius: 25px;
        }
        .table th {
            border-top: none;
            background-color: #f8f9fc;
            color: #5a5c69;
            font-weight: 600;
        }
        .badge-completion {
            background: linear-gradient(135deg, #56ab2f 0%, #a8e6cf 100%);
            color: white;
            padding: 5px 12px;
            border-radius: 15px;
        }
        .badge-council {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 5px 12px;
            border-radius: 15px;
        }
        .page-title {
            color: #2c3e50;
            font-weight: 700;
            margin-bottom: 30px;
        }
        .alert {
            border: none;
            border-radius: 10px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 sidebar">
                <div class="text-center mb-4">
                    <h4 class="text-white">Certificate System</h4>
                    <small class="text-white-50">IRME Institute</small>
                </div>
                
                <nav class="nav flex-column">
                    <a class="nav-link active" href="#dashboard" data-toggle="tab">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a class="nav-link" href="#completion-cert" data-toggle="tab">
                        <i class="fas fa-certificate"></i> Completion Certificates
                    </a>
                    <a class="nav-link" href="#council-cert" data-toggle="tab">
                        <i class="fas fa-award"></i> Council Certificates
                    </a>
                    <a class="nav-link" href="#bulk-generate" data-toggle="tab">
                        <i class="fas fa-layer-group"></i> Bulk Generation
                    </a>
                    <a class="nav-link" href="#manage-certs" data-toggle="tab">
                        <i class="fas fa-list"></i> Manage Certificates
                    </a>
                    <a class="nav-link" href="#settings" data-toggle="tab">
                        <i class="fas fa-cog"></i> Settings
                    </a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 main-content">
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
                
                <div class="tab-content">
                    <!-- Dashboard Tab -->
                    <div class="tab-pane fade show active" id="dashboard">
                        <h2 class="page-title">
                            <i class="fas fa-tachometer-alt"></i> Certificate Dashboard
                        </h2>
                        
                        <!-- Statistics Cards -->
                        <div class="row">
                            <div class="col-md-4">
                                <div class="stat-card text-center">
                                    <div class="stat-icon mx-auto" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                        <i class="fas fa-certificate"></i>
                                    </div>
                                    <div class="stat-number"><?= $totalCertificates ?></div>
                                    <div class="stat-label">Total Certificates</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="stat-card text-center">
                                    <div class="stat-icon mx-auto" style="background: linear-gradient(135deg, #56ab2f 0%, #a8e6cf 100%);">
                                        <i class="fas fa-graduation-cap"></i>
                                    </div>
                                    <div class="stat-number"><?= $completionCertificates ?></div>
                                    <div class="stat-label">Completion Certificates</div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="stat-card text-center">
                                    <div class="stat-icon mx-auto" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                                        <i class="fas fa-award"></i>
                                    </div>
                                    <div class="stat-number"><?= $councilCertificates ?></div>
                                    <div class="stat-label">Council Certificates</div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Recent Certificates -->
                        <div class="card mt-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-clock"></i> Recent Certificates</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Student Name</th>
                                                <th>Course</th>
                                                <th>Type</th>
                                                <th>Issue Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($cert = mysqli_fetch_assoc($recentCertificates)): ?>
                                            <tr>
                                                <td>
                                                    <strong><?= htmlspecialchars($cert['student_name']) ?></strong><br>
                                                    <small class="text-muted"><?= htmlspecialchars($cert['enrollment_no']) ?></small>
                                                </td>
                                                <td><?= htmlspecialchars($cert['coursename']) ?></td>
                                                <td>
                                                    <span class="badge-<?= $cert['certificate_type'] ?>">
                                                        <?= ucfirst($cert['certificate_type']) ?>
                                                    </span>
                                                </td>
                                                <td><?= date('d-m-Y', strtotime($cert['issue_date'])) ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-primary view-certificate" 
                                                            data-id="<?= $cert['id'] ?>"
                                                            data-type="<?= $cert['certificate_type'] ?>">
                                                        <i class="fas fa-eye"></i> View
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Completion Certificates Tab -->
                    <div class="tab-pane fade" id="completion-cert">
                        <h2 class="page-title">
                            <i class="fas fa-certificate"></i> Generate Completion Certificate
                        </h2>
                        
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Completion Certificate Form</h5>
                            </div>
                            <div class="card-body">
                                <form id="completion-form">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label><i class="fas fa-book"></i> Select Course *</label>
                                                <select class="form-control" name="course_id" id="completion_course_id" required>
                                                    <option value="">Select Course</option>
                                                    <?php 
                                                    mysqli_data_seek($courseQuery, 0);
                                                    while ($course = mysqli_fetch_assoc($courseQuery)): 
                                                    ?>
                                                        <option value="<?= $course['id'] ?>"><?= $course['coursename'] ?></option>
                                                    <?php endwhile; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label><i class="fas fa-calendar"></i> Session *</label>
                                                <input type="text" class="form-control" name="session" 
                                                       placeholder="e.g., 2023-2024" required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label><i class="fas fa-clock"></i> Duration *</label>
                                                <input type="text" class="form-control" name="duration" 
                                                       placeholder="e.g., 6 Months" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label><i class="fas fa-calendar-alt"></i> Issue Date *</label>
                                                <input type="date" class="form-control" name="issue_date" 
                                                       value="<?= date('Y-m-d') ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label><i class="fas fa-calendar-check"></i> Validity Date</label>
                                        <input type="date" class="form-control" name="validity_date">
                                        <small class="text-muted">Leave blank if certificate doesn't expire</small>
                                    </div>
                                </form>
                                
                                <div id="completion-student-list" class="mt-4">
                                    <p class="text-muted">Select a course to load students...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Council Certificates Tab -->
                    <div class="tab-pane fade" id="council-cert">
                        <h2 class="page-title">
                            <i class="fas fa-award"></i> Generate Council Certificate
                        </h2>
                        
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Council Certificate Form</h5>
                            </div>
                            <div class="card-body">
                                <form id="council-form">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label><i class="fas fa-book"></i> Select Course *</label>
                                                <select class="form-control" name="course_id" id="council_course_id" required>
                                                    <option value="">Select Course</option>
                                                    <?php 
                                                    mysqli_data_seek($courseQuery, 0);
                                                    while ($course = mysqli_fetch_assoc($courseQuery)): 
                                                    ?>
                                                        <option value="<?= $course['id'] ?>"><?= $course['coursename'] ?></option>
                                                    <?php endwhile; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label><i class="fas fa-calendar-alt"></i> Validity Years</label>
                                                <select class="form-control" name="validity_years">
                                                    <option value="5">5 Years (Default)</option>
                                                    <option value="3">3 Years</option>
                                                    <option value="7">7 Years</option>
                                                    <option value="10">10 Years</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                                
                                <div id="council-student-list" class="mt-4">
                                    <p class="text-muted">Select a course to load students...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Other tabs content... -->
                    <div class="tab-pane fade" id="bulk-generate">
                        <h2 class="page-title">
                            <i class="fas fa-layer-group"></i> Bulk Certificate Generation
                        </h2>
                        <div class="card">
                            <div class="card-body">
                                <p class="text-muted">Bulk generation feature will be implemented here.</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="tab-pane fade" id="manage-certs">
                        <h2 class="page-title">
                            <i class="fas fa-list"></i> Manage Certificates
                        </h2>
                        <div class="card">
                            <div class="card-body">
                                <p class="text-muted">Certificate management features will be implemented here.</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="tab-pane fade" id="settings">
                        <h2 class="page-title">
                            <i class="fas fa-cog"></i> Certificate Settings
                        </h2>
                        <div class="card">
                            <div class="card-body">
                                <p class="text-muted">Settings and configuration options will be implemented here.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
        $(document).ready(function() {
            // Load students when course is selected for completion certificates
            $("#completion_course_id").change(function() {
                loadStudentsForCompletion($(this).val());
            });
            
            // Load students when course is selected for council certificates
            $("#council_course_id").change(function() {
                loadStudentsForCouncil($(this).val());
            });
            
            // Update sidebar active state
            $('.nav-link[data-toggle="tab"]').on('click', function() {
                $('.nav-link').removeClass('active');
                $(this).addClass('active');
            });
        });
        
        function loadStudentsForCompletion(courseId) {
            if (courseId) {
                $.ajax({
                    url: "ajax/fetch_completion_students.php",
                    type: "POST",
                    data: { course_id: courseId },
                    success: function(response) {
                        $("#completion-student-list").html(response);
                    },
                    error: function() {
                        $("#completion-student-list").html('<p class="text-danger">Error loading students.</p>');
                    }
                });
            } else {
                $("#completion-student-list").html('<p class="text-muted">Select a course to load students...</p>');
            }
        }
        
        function loadStudentsForCouncil(courseId) {
            if (courseId) {
                $.ajax({
                    url: "ajax/fetch_council_students.php",
                    type: "POST",
                    data: { course_id: courseId },
                    success: function(response) {
                        $("#council-student-list").html(response);
                    },
                    error: function() {
                        $("#council-student-list").html('<p class="text-danger">Error loading students.</p>');
                    }
                });
            } else {
                $("#council-student-list").html('<p class="text-muted">Select a course to load students...</p>');
            }
        }
        
        // Handle certificate generation
        $(document).on("click", ".generate-completion", function() {
            generateCompletionCertificate($(this).data("student-id"));
        });
        
        $(document).on("click", ".generate-council", function() {
            generateCouncilCertificate($(this).data("student-id"));
        });
        
        function generateCompletionCertificate(studentId) {
            let formData = $("#completion-form").serialize();
            formData += "&student_id=" + studentId + "&action=generate_completion";
            
            if (confirm("Are you sure you want to generate a Completion Certificate for this student?")) {
                $.ajax({
                    url: "ajax/generate_completion_certificate.php",
                    type: "POST",
                    data: formData,
                    dataType: "json",
                    success: function(response) {
                        if (response.success) {
                            alert("Completion Certificate generated successfully!");
                            loadStudentsForCompletion($("#completion_course_id").val());
                        } else {
                            alert("Error: " + response.message);
                        }
                    },
                    error: function() {
                        alert("Error generating certificate. Please try again.");
                    }
                });
            }
        }
        
        function generateCouncilCertificate(studentId) {
            let formData = $("#council-form").serialize();
            formData += "&student_id=" + studentId + "&action=generate_council";
            
            if (confirm("Are you sure you want to generate a Council Certificate for this student?")) {
                $.ajax({
                    url: "ajax/generate_council_certificate.php",
                    type: "POST",
                    data: formData,
                    dataType: "json",
                    success: function(response) {
                        if (response.success) {
                            alert("Council Certificate generated successfully!");
                            loadStudentsForCouncil($("#council_course_id").val());
                        } else {
                            alert("Error: " + response.message);
                        }
                    },
                    error: function() {
                        alert("Error generating certificate. Please try again.");
                    }
                });
            }
        }
    </script>
</body>
</html>