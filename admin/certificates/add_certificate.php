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

// Fetch courses and students for add certificate form
$coursesForAdd = mysqli_query($conn, "SELECT * FROM course WHERE status = 1 ORDER BY coursename");
$coursesForCouncil = mysqli_query($conn, "SELECT * FROM course WHERE status = 1 ORDER BY coursename");
$studentsForAdd = mysqli_query($conn, "SELECT id, name, username, email FROM students WHERE status = 1 ORDER BY name");
$studentsForCouncil = mysqli_query($conn, "SELECT id, name, username, email FROM students WHERE status = 1 ORDER BY name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Generate Certificate - IRME Admin Panel</title>
    <meta name="description" content="Admin Dashboard">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap & FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/admin.css">

    <style>
        /* Tighter, contained layout for certificate forms */
        .certificate-page-wrapper {
            max-width: 1100px;
            margin: 0 auto;
        }

        .certificate-card-body {
            padding: 1.5rem 2rem;
        }

        .certificate-form {
            max-width: 900px;
            margin: 0 auto;
        }

        .certificate-form .form-group {
            margin-bottom: 1rem;
        }

        @media (max-width: 768px) {
            .certificate-card-body {
                padding: 1.25rem;
            }

            .certificate-form {
                max-width: 100%;
            }
        }
    </style>

</head>

<body>
    <?php
$sidebar = __DIR__ . "/../partials/admin_sidebar.php";
if (!file_exists($sidebar)) {
    die("Sidebar missing: " . $sidebar);
}
include_once($sidebar);
?>

    <!-- Main Content Wrapper -->
    <div class="main-content">
        <div class="container-fluid certificate-page-wrapper">
            <!-- Success/Error Messages -->
            <div id="alertContainer"></div>
            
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

            <!-- Page Title -->
            <h2 class="page-title">
                <i class="fas fa-plus-circle"></i> Generate New Certificate
            </h2>
            
            <!-- Certificate Generation Cards -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-certificate"></i> Certificate Generation
                    </h5>
                    <small>Select the type of certificate you want to generate</small>
                </div>
                <div class="card-body certificate-card-body">
                    <!-- Certificate Type Tabs -->
                    <ul class="nav nav-tabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" data-toggle="tab" href="#completion-tab" role="tab">
                                <i class="fas fa-graduation-cap"></i> Completion Certificate
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-toggle="tab" href="#council-tab" role="tab">
                                <i class="fas fa-certificate"></i> Council Certificate
                            </a>
                        </li>
                    </ul>

                    <!-- Tab Content -->
                    <div class="tab-content">
                        <!-- Completion Certificate Tab -->
                        <div class="tab-pane fade show active" id="completion-tab" role="tabpanel">
                            <div class="certificate-form">
                                <div class="text-center mb-4">
                                    <i class="fas fa-graduation-cap certificate-icon"></i>
                                    <h4>Completion Certificate</h4>
                                    <p class="text-muted">Generate a completion certificate for a student who has finished their course</p>
                                </div>
                                
                                <form id="completionCertificateForm">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label><i class="fas fa-user"></i> Student <span class="required">*</span></label>
                                                <select class="form-control" name="student_id" id="completion_student_id" required>
                                                    <option value="">First select a course</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label><i class="fas fa-book"></i> Course <span class="required">*</span></label>
                                                <select class="form-control" name="course_id" id="completion_course_id" required>
                                                    <option value="">Select Course</option>
                                                    <?php while ($course = mysqli_fetch_assoc($coursesForAdd)): ?>
                                                        <option value="<?= $course['id'] ?>">
                                                            <?= htmlspecialchars($course['coursename']) ?>
                                                        </option>
                                                    <?php endwhile; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label><i class="fas fa-calendar"></i> Session <span class="required">*</span></label>
                                                <input type="text" class="form-control" name="session" required 
                                                       placeholder="e.g., 2024-2025" value="<?= date('Y') . '-' . (date('Y') + 1) ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label><i class="fas fa-clock"></i> Duration <span class="required">*</span></label>
                                                <input type="text" class="form-control" name="duration" required 
                                                       placeholder="e.g., 6 Months">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label><i class="fas fa-calendar-alt"></i> Issue Date <span class="required">*</span></label>
                                                <input type="date" class="form-control" name="issue_date" 
                                                       value="<?= date('Y-m-d') ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label><i class="fas fa-calendar-check"></i> Validity Date</label>
                                                <input type="date" class="form-control" name="validity_date"
                                                       placeholder="Optional - Leave blank for no expiry">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-center mt-4">
                                        <button type="submit" class="btn btn-generate">
                                            <i class="fas fa-certificate"></i> Generate Completion Certificate
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Council Certificate Tab -->
                        <div class="tab-pane fade" id="council-tab" role="tabpanel">
                            <div class="certificate-form">
                                <div class="text-center mb-4">
                                    <i class="fas fa-certificate certificate-icon"></i>
                                    <h4>Council Certificate</h4>
                                    <p class="text-muted">Generate an official council certificate with registration number</p>
                                </div>
                                
                                <form id="councilCertificateForm">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label><i class="fas fa-user"></i> Student <span class="required">*</span></label>
                                                <select class="form-control" name="student_id" id="council_student_id" required>
                                                    <option value="">First select a course</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label><i class="fas fa-book"></i> Course <span class="required">*</span></label>
                                                <select class="form-control" name="course_id" id="council_course_id" required>
                                                    <option value="">Select Course</option>
                                                    <?php while ($course = mysqli_fetch_assoc($coursesForCouncil)): ?>
                                                        <option value="<?= $course['id'] ?>">
                                                            <?= htmlspecialchars($course['coursename']) ?>
                                                        </option>
                                                    <?php endwhile; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label><i class="fas fa-calendar"></i> Session <span class="required">*</span></label>
                                                <input type="text" class="form-control" name="session" required 
                                                       placeholder="e.g., 2024-2025" value="<?= date('Y') . '-' . (date('Y') + 1) ?>">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label><i class="fas fa-clock"></i> Duration <span class="required">*</span></label>
                                                <input type="text" class="form-control" name="duration" required 
                                                       placeholder="e.g., 6 Months">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label><i class="fas fa-id-card"></i> Council Registration No <span class="required">*</span></label>
                                                <input type="text" class="form-control" name="council_reg_no" required 
                                                       placeholder="e.g., CR2025001" id="councilRegNo">
                                                <small class="text-muted">Must be unique and at least 5 characters</small>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label><i class="fas fa-certificate"></i> Certificate Serial No <span class="required">*</span></label>
                                                <input type="text" class="form-control" name="certificate_serial_no" required 
                                                       placeholder="e.g., CS2025001" id="certSerialNo">
                                                <small class="text-muted">Must be unique and at least 5 characters</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label><i class="fas fa-calendar-alt"></i> Issue Date <span class="required">*</span></label>
                                                <input type="date" class="form-control" name="issue_date" 
                                                       value="<?= date('Y-m-d') ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label><i class="fas fa-calendar-check"></i> Validity Date</label>
                                                <input type="date" class="form-control" name="validity_date"
                                                       placeholder="Optional - Leave blank for no expiry">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="text-center">
                                                <button type="button" class="btn btn-outline-primary mr-2" onclick="generateNumbers()">
                                                    <i class="fas fa-magic"></i> Auto Generate Numbers
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-center mt-4">
                                        <button type="submit" class="btn btn-generate">
                                            <i class="fas fa-certificate"></i> Generate Council Certificate
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <!-- jQuery + Bootstrap (must load before custom scripts) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>

    <script>
        $(document).ready(function() {

        // Show alert function
        function showAlert(type, message) {
            const alertContainer = document.getElementById('alertContainer');
            const alertHtml = `
                <div class="alert alert-${type} alert-custom alert-dismissible fade show">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}"></i> ${message}
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            `;
            alertContainer.innerHTML = alertHtml;
            
            // Auto dismiss after 5 seconds
            setTimeout(() => {
                $('.alert').alert('close');
            }, 5000);
        }

        // Generate unique numbers for council certificate
        function generateNumbers() {
            const currentYear = new Date().getFullYear();
            const timestamp = Date.now().toString().slice(-6);
            
            document.getElementById('councilRegNo').value = `CR${currentYear}${timestamp}`;
            document.getElementById('certSerialNo').value = `CS${currentYear}${timestamp}`;
        }

        // Load students for a given course (filtered dropdown)
        function loadStudentsForCourse(formType) {
            const courseSelectId = formType === 'completion' ? 'completion_course_id' : 'council_course_id';
            const studentSelectId = formType === 'completion' ? 'completion_student_id' : 'council_student_id';

            const courseSelect = document.getElementById(courseSelectId);
            const studentSelect = document.getElementById(studentSelectId);
            const courseId = courseSelect ? courseSelect.value : '';

            if (!studentSelect) {
                return;
            }

            if (!courseId) {
                studentSelect.innerHTML = '<option value=\"\">First select a course</option>';
                studentSelect.disabled = true;
                return;
            }

            studentSelect.disabled = true;
            studentSelect.innerHTML = '<option value=\"\">Loading students...</option>';

            // Reuse existing endpoint from marksheet module
            fetch('../marksheets/get_students.php?course_id=' + encodeURIComponent(courseId))
                .then(response => response.json())
                .then(data => {
                    studentSelect.innerHTML = '<option value=\"\">Select Student</option>';
                    data.forEach(student => {
                        const opt = document.createElement('option');
                        // Show name + username, which you liked
                        opt.value = student.id;
                        opt.textContent = `${student.name} (${student.username})`;
                        studentSelect.appendChild(opt);
                    });

                    studentSelect.disabled = false;
                })
                .catch(error => {
                    console.error('Error loading students:', error);
                    studentSelect.innerHTML = '<option value=\"\">Error loading students</option>';
                    studentSelect.disabled = false;
                });
        }

        // Auto-load students when course changes
        $('#completion_course_id').on('change', function () {
            loadStudentsForCourse('completion');
        });

        $('#council_course_id').on('change', function () {
            loadStudentsForCourse('council');
        });

        // Initialize student dropdowns on page load
        loadStudentsForCourse('completion');
        loadStudentsForCourse('council');

        // Handle Completion Certificate Form Submission
        $('#completionCertificateForm').on('submit', function(e) {
            e.preventDefault();
            
            const formData = $(this).serialize() + '&action=generate_completion';
            const submitBtn = $(this).find('button[type="submit"]');
            const originalText = submitBtn.html();
            
            // Show loading state
            submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Generating...');
            submitBtn.prop('disabled', true);
            
            $.ajax({
                url: 'ajax/generate_completion_certificate.php',
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showAlert('success', 'Completion certificate generated successfully!');
                        $('#completionCertificateForm')[0].reset();
                        // Reset form to default values
                        $('#completionCertificateForm input[name="session"]').val('<?= date('Y') . '-' . (date('Y') + 1) ?>');
                        $('#completionCertificateForm input[name="issue_date"]').val('<?= date('Y-m-d') ?>');
                        
                        // Show view certificate option
                        if (response.certificate_id) {
                            showAlert('success', `Certificate generated successfully! <br>
                                <a href="view_certificate.php?id=${response.certificate_id}&type=completion" 
                                   target="_blank" class="btn btn-sm btn-light mt-2">
                                   <i class="fas fa-eye"></i> View Certificate
                                </a>`);
                        }
                    } else if (response.error_type === 'already_exists' && response.certificate_id) {
                        // Completion certificate already exists for this student/course
                        let message = response.message || 'Completion certificate already exists for this student and course.';
                        message += `<br>
                            <a href="view_certificate.php?id=${response.certificate_id}&type=completion" 
                               target="_blank" class="btn btn-sm btn-light mt-2">
                               <i class="fas fa-eye"></i> View Existing Certificate
                            </a>
                            <a href="manage_certificates.php" 
                               class="btn btn-sm btn-warning mt-2">
                               <i class="fas fa-edit"></i> Edit Certificate
                            </a>`;
                        showAlert('danger', message);
                    } else {
                        showAlert('danger', response.message || 'Failed to generate certificate');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                    console.error('Response Text:', xhr.responseText);
                    showAlert('danger', 'Error generating certificate. Please try again.');
                },
                complete: function() {
                    // Reset button state
                    submitBtn.html(originalText);
                    submitBtn.prop('disabled', false);
                }
            });
        });

        // Handle Council Certificate Form Submission
        $('#councilCertificateForm').on('submit', function(e) {
            e.preventDefault();
            
            const formData = $(this).serialize() + '&action=generate_council';
            const submitBtn = $(this).find('button[type="submit"]');
            const originalText = submitBtn.html();
            
            // Show loading state
            submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Generating...');
            submitBtn.prop('disabled', true);
            
            $.ajax({
                url: 'ajax/generate_council_certificate.php',
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showAlert('success', 'Council certificate generated successfully!');
                        $('#councilCertificateForm')[0].reset();
                        // Reset form to default values
                        $('#councilCertificateForm input[name="session"]').val('<?= date('Y') . '-' . (date('Y') + 1) ?>');
                        $('#councilCertificateForm input[name="issue_date"]').val('<?= date('Y-m-d') ?>');
                        
                        // Show view certificate option
                        if (response.certificate_id) {
                            showAlert('success', `Certificate generated successfully! <br>
                                <a href="view_certificate.php?id=${response.certificate_id}&type=council" 
                                   target="_blank" class="btn btn-sm btn-light mt-2">
                                   <i class="fas fa-eye"></i> View Certificate
                                </a>`);
                        }
                    } else if (response.error_type === 'already_exists' && response.certificate_id) {
                        // Council certificate already exists
                        let message = response.message || 'Council certificate already exists for this student and course.';
                        message += `<br>
                            <a href="view_certificate.php?id=${response.certificate_id}&type=council" 
                               target="_blank" class="btn btn-sm btn-light mt-2">
                               <i class="fas fa-eye"></i> View Existing Certificate
                            </a>
                            <a href="manage_certificates.php" 
                               class="btn btn-sm btn-warning mt-2">
                               <i class="fas fa-edit"></i> Edit Certificate
                            </a>`;
                        showAlert('danger', message);
                    } else {
                        showAlert('danger', response.message || 'Failed to generate certificate');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                    console.error('Response Text:', xhr.responseText);
                    showAlert('danger', 'Error generating certificate. Please try again.');
                },
                complete: function() {
                    // Reset button state
                    submitBtn.html(originalText);
                    submitBtn.prop('disabled', false);
                }
            });
        });

        // Form validation enhancements
        $('form').on('submit', function(e) {
            let isValid = true;
            
            // Check required fields
            $(this).find('[required]').each(function() {
                if (!$(this).val()) {
                    isValid = false;
                    $(this).addClass('is-invalid');
                    
                    // Remove invalid class after user starts typing
                    $(this).one('input change', function() {
                        $(this).removeClass('is-invalid');
                    });
                }
            });
            
            // Check council certificate specific validations
            if ($(this).attr('id') === 'councilCertificateForm') {
                const regNo = $('#councilRegNo').val();
                const serialNo = $('#certSerialNo').val();
                
                if (regNo && regNo.length < 5) {
                    isValid = false;
                    $('#councilRegNo').addClass('is-invalid');
                    showAlert('danger', 'Council Registration Number must be at least 5 characters long');
                }
                
                if (serialNo && serialNo.length < 5) {
                    isValid = false;
                    $('#certSerialNo').addClass('is-invalid');
                    showAlert('danger', 'Certificate Serial Number must be at least 5 characters long');
                }
            }
            
            if (!isValid) {
                e.preventDefault();
                showAlert('danger', 'Please fill in all required fields correctly');
            }
        });

        // Auto-generate numbers when council tab is activated
        $('a[href="#council-tab"]').on('shown.bs.tab', function() {
            // Auto-generate if fields are empty
            if (!$('#councilRegNo').val() && !$('#certSerialNo').val()) {
                generateNumbers();
            }
        });

        // Real-time validation feedback
        $('input[required], select[required]').on('blur', function() {
            if (!$(this).val()) {
                $(this).addClass('is-invalid');
            } else {
                $(this).removeClass('is-invalid');
            }
        });

        // Council number validation
        $('#councilRegNo, #certSerialNo').on('input', function() {
            const value = $(this).val();
            if (value.length > 0 && value.length < 5) {
                $(this).addClass('is-invalid');
            } else {
                $(this).removeClass('is-invalid');
            }
        });

        // End of document.ready
        });
    </script>

    <!-- Sidebar behaviour -->
    <script src="../assets/admin.js"></script>
</body>
</html>