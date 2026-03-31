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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Certificate Generation - IRME</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fc;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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
        .page-title {
            color: #2c3e50;
            font-weight: 700;
            margin-bottom: 30px;
        }
        .feature-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }
        .feature-card:hover {
            transform: translateY(-5px);
        }
        .feature-icon {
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
    </style>
</head>
<body>
    <div class="container-fluid px-4">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center py-3">
            <h2 class="page-title">
                <i class="fas fa-layer-group"></i> Bulk Certificate Generation
            </h2>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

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

        <div class="row">
            <!-- Bulk Completion Certificates -->
            <div class="col-md-6">
                <div class="feature-card">
                    <div class="feature-icon mx-auto" style="background: linear-gradient(135deg, #56ab2f 0%, #a8e6cf 100%);">
                        <i class="fas fa-certificate"></i>
                    </div>
                    <h4 class="text-center mb-3">Bulk Completion Certificates</h4>
                    <p class="text-muted text-center mb-4">Generate completion certificates for multiple students at once</p>
                    
                    <form id="bulk-completion-form">
                        <div class="form-group">
                            <label><i class="fas fa-book"></i> Select Course *</label>
                            <select class="form-control" name="course_id" id="bulk_completion_course_id" required>
                                <option value="">Select Course</option>
                                <?php 
                                mysqli_data_seek($courseQuery, 0);
                                while ($course = mysqli_fetch_assoc($courseQuery)): 
                                ?>
                                    <option value="<?= $course['id'] ?>"><?= $course['coursename'] ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><i class="fas fa-calendar"></i> Session *</label>
                                    <input type="text" class="form-control" name="session" 
                                           placeholder="e.g., 2023-2024" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><i class="fas fa-clock"></i> Duration *</label>
                                    <input type="text" class="form-control" name="duration" 
                                           placeholder="e.g., 6 Months" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><i class="fas fa-calendar-alt"></i> Issue Date *</label>
                                    <input type="date" class="form-control" name="issue_date" 
                                           value="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><i class="fas fa-calendar-check"></i> Validity Date</label>
                                    <input type="date" class="form-control" name="validity_date">
                                </div>
                            </div>
                        </div>
                        
                        <div id="bulk-completion-students" class="mb-3">
                            <p class="text-muted">Select a course to load students...</p>
                        </div>
                        
                        <button type="button" class="btn btn-success btn-block" id="generate-bulk-completion" disabled>
                            <i class="fas fa-layer-group"></i> Generate Selected Certificates
                        </button>
                    </form>
                </div>
            </div>

            <!-- Bulk Council Certificates -->
            <div class="col-md-6">
                <div class="feature-card">
                    <div class="feature-icon mx-auto" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <i class="fas fa-award"></i>
                    </div>
                    <h4 class="text-center mb-3">Bulk Council Certificates</h4>
                    <p class="text-muted text-center mb-4">Generate council certificates for students with completion certificates</p>
                    
                    <form id="bulk-council-form">
                        <div class="form-group">
                            <label><i class="fas fa-book"></i> Select Course *</label>
                            <select class="form-control" name="course_id" id="bulk_council_course_id" required>
                                <option value="">Select Course</option>
                                <?php 
                                mysqli_data_seek($courseQuery, 0);
                                while ($course = mysqli_fetch_assoc($courseQuery)): 
                                ?>
                                    <option value="<?= $course['id'] ?>"><?= $course['coursename'] ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-calendar-alt"></i> Validity Years</label>
                            <select class="form-control" name="validity_years">
                                <option value="5">5 Years (Default)</option>
                                <option value="3">3 Years</option>
                                <option value="7">7 Years</option>
                                <option value="10">10 Years</option>
                            </select>
                        </div>
                        
                        <div id="bulk-council-students" class="mb-3">
                            <p class="text-muted">Select a course to load eligible students...</p>
                        </div>
                        
                        <button type="button" class="btn btn-primary btn-block" id="generate-bulk-council" disabled>
                            <i class="fas fa-layer-group"></i> Generate Selected Certificates
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Progress Modal -->
        <div class="modal fade" id="progressModal" tabindex="-1" role="dialog">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Generating Certificates...</h5>
                    </div>
                    <div class="modal-body">
                        <div class="progress mb-3">
                            <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                        </div>
                        <div id="progress-text">Preparing...</div>
                        <div id="progress-log" class="mt-3" style="max-height: 200px; overflow-y: auto;"></div>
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
            // Load students for bulk completion certificates
            $("#bulk_completion_course_id").change(function() {
                loadBulkCompletionStudents($(this).val());
            });
            
            // Load students for bulk council certificates
            $("#bulk_council_course_id").change(function() {
                loadBulkCouncilStudents($(this).val());
            });
            
            // Generate bulk completion certificates
            $("#generate-bulk-completion").click(function() {
                generateBulkCompletionCertificates();
            });
            
            // Generate bulk council certificates
            $("#generate-bulk-council").click(function() {
                generateBulkCouncilCertificates();
            });
        });
        
        function loadBulkCompletionStudents(courseId) {
            if (courseId) {
                $.ajax({
                    url: "ajax/fetch_bulk_completion_students.php",
                    type: "POST",
                    data: { course_id: courseId },
                    success: function(response) {
                        $("#bulk-completion-students").html(response);
                        updateCompletionButton();
                    },
                    error: function() {
                        $("#bulk-completion-students").html('<p class="text-danger">Error loading students.</p>');
                    }
                });
            } else {
                $("#bulk-completion-students").html('<p class="text-muted">Select a course to load students...</p>');
                $("#generate-bulk-completion").prop('disabled', true);
            }
        }
        
        function loadBulkCouncilStudents(courseId) {
            if (courseId) {
                $.ajax({
                    url: "ajax/fetch_bulk_council_students.php",
                    type: "POST",
                    data: { course_id: courseId },
                    success: function(response) {
                        $("#bulk-council-students").html(response);
                        updateCouncilButton();
                    },
                    error: function() {
                        $("#bulk-council-students").html('<p class="text-danger">Error loading students.</p>');
                    }
                });
            } else {
                $("#bulk-council-students").html('<p class="text-muted">Select a course to load eligible students...</p>');
                $("#generate-bulk-council").prop('disabled', true);
            }
        }
        
        function updateCompletionButton() {
            const checkedCount = $("#bulk-completion-students input[type='checkbox']:checked").length;
            $("#generate-bulk-completion").prop('disabled', checkedCount === 0);
            $("#generate-bulk-completion").text(`Generate ${checkedCount} Certificate(s)`);
        }
        
        function updateCouncilButton() {
            const checkedCount = $("#bulk-council-students input[type='checkbox']:checked").length;
            $("#generate-bulk-council").prop('disabled', checkedCount === 0);
            $("#generate-bulk-council").text(`Generate ${checkedCount} Certificate(s)`);
        }
        
        // Update button when checkboxes change
        $(document).on('change', '#bulk-completion-students input[type="checkbox"]', updateCompletionButton);
        $(document).on('change', '#bulk-council-students input[type="checkbox"]', updateCouncilButton);
        
        function generateBulkCompletionCertificates() {
            const selectedStudents = [];
            $("#bulk-completion-students input[type='checkbox']:checked").each(function() {
                selectedStudents.push($(this).val());
            });
            
            if (selectedStudents.length === 0) {
                alert("Please select at least one student");
                return;
            }
            
            if (!confirm(`Generate completion certificates for ${selectedStudents.length} student(s)?`)) {
                return;
            }
            
            const formData = $("#bulk-completion-form").serialize() + "&selected_students=" + selectedStudents.join(',');
            
            $("#progressModal").modal('show');
            $("#progress-text").text("Starting bulk generation...");
            $("#progress-log").html("");
            
            $.ajax({
                url: "ajax/bulk_generate_completion.php",
                type: "POST",
                data: formData,
                dataType: "json",
                success: function(response) {
                    $("#progressModal").modal('hide');
                    if (response.success) {
                        alert(`Successfully generated ${response.generated_count} certificate(s)!`);
                        loadBulkCompletionStudents($("#bulk_completion_course_id").val());
                    } else {
                        alert("Error: " + response.message);
                    }
                },
                error: function() {
                    $("#progressModal").modal('hide');
                    alert("Error generating certificates. Please try again.");
                }
            });
        }
        
        function generateBulkCouncilCertificates() {
            const selectedStudents = [];
            $("#bulk-council-students input[type='checkbox']:checked").each(function() {
                selectedStudents.push($(this).val());
            });
            
            if (selectedStudents.length === 0) {
                alert("Please select at least one student");
                return;
            }
            
            if (!confirm(`Generate council certificates for ${selectedStudents.length} student(s)?`)) {
                return;
            }
            
            const formData = $("#bulk-council-form").serialize() + "&selected_students=" + selectedStudents.join(',');
            
            $("#progressModal").modal('show');
            $("#progress-text").text("Starting bulk generation...");
            $("#progress-log").html("");
            
            $.ajax({
                url: "ajax/bulk_generate_council.php",
                type: "POST",
                data: formData,
                dataType: "json",
                success: function(response) {
                    $("#progressModal").modal('hide');
                    if (response.success) {
                        alert(`Successfully generated ${response.generated_count} certificate(s)!`);
                        loadBulkCouncilStudents($("#bulk_council_course_id").val());
                    } else {
                        alert("Error: " + response.message);
                    }
                },
                error: function() {
                    $("#progressModal").modal('hide');
                    alert("Error generating certificates. Please try again.");
                }
            });
        }
    </script>
</body>
</html>