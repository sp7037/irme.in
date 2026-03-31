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
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Certificate Management System - IRME</title>
    <meta name="description" content="Admin Dashboard">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap & FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    
</head>

<body>
    <!-- Sidebar Overlay (for mobile) -->
    <div class="sidebar-overlay"></div>

    <!-- Sidebar -->
    <aside id="left-panel" class="left-panel">
        <nav class="navbar navbar-expand-sm navbar-default">
            <div class="navbar-header">
                <button class="navbar-toggler" type="button" id="mobile-toggle">
                    <i class="fa fa-bars"></i>
                </button>
                <a class="navbar-brand" href="../dashboard.php"><h1>ADMIN PANEL</h1></a>
            </div>

            <div id="main-menu" class="main-menu">
                <ul class="nav navbar-nav">
                    <!-- Courses Section -->
                    <li class="dropdown">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            <i class="menu-icon fa fa-book"></i> Courses
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="../add_course.php"><i class="fa fa-plus"></i> Add Course</a></li>
                            <li><a href="../courselist.php"><i class="fa fa-list"></i> Course List</a></li>
                        </ul>
                    </li>

                    <!-- Results Section -->
                    <li class="dropdown">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            <i class="menu-icon fa fa-graduation-cap"></i> Results
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="../marksheets/index.php"><i class="fa fa-file"></i> Generate Marksheet</a></li>
                            <li><a href="#"><i class="fa fa-list"></i> Manage Marksheets</a></li>
                            <li><a href="#"><i class="fa fa-certificate"></i> Generate Diploma</a></li>
                            <li><a href="#"><i class="fa fa-chart-bar"></i> Reports</a></li>
                        </ul>
                    </li>

                    <!-- Certificate Section -->
                    <li class="dropdown active">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            <i class="menu-icon fa fa-certificate"></i> Certificates
                        </a>
                        <ul class="dropdown-menu show">
                            <li><a href="add_certificate.php"><i class="fa fa-plus"></i> Generate Certificate</a></li>
                            <li><a href="manage_certificates.php"><i class="fa fa-plus"></i> ManageCertificate</a></li>
                        </ul>
                    </li>

                    <!-- Center & Students -->
                    <li class="dropdown">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            <i class="menu-icon fa fa-university"></i> Management
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="../center.php"><i class="fa fa-university"></i> Center</a></li>
                            <li><a href="../students.php"><i class="fa fa-user"></i> Students</a></li>
                        </ul>
                    </li>

                    <!-- Active Status -->
                    <li class="dropdown">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            <i class="menu-icon fa fa-check-circle"></i> Active Status
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="../activecenter.php"><i class="fa fa-building"></i> Active Centers</a></li>
                            <li><a href="../activestudents.php"><i class="fa fa-user-check"></i> Active Students</a></li>
                        </ul>
                    </li>

                    <!-- Exams Section -->
                    <li class="dropdown">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            <i class="menu-icon fa fa-edit"></i> Exams
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="../add_exam.php"><i class="fa fa-plus"></i> Create Exam</a></li>
                            <li><a href="../examlist.php"><i class="fa fa-list"></i> Exam List</a></li>
                            <li><a href="../examtaken.php"><i class="fa fa-check"></i> Exam Taken</a></li>
                            <li><a href="../add_marks.php"><i class="fa fa-edit"></i> Add Marks</a></li>
                        </ul>
                    </li>

                    <!-- Account Section -->
                    <li>
                        <a href="../change_password.php">
                            <i class="menu-icon fa fa-key"></i> Change Password
                        </a>
                    </li>
                    <li>
                        <a href="../logout.php">
                            <i class="menu-icon fa fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </nav>
    </aside>

    <!-- Main Content Wrapper -->
    <div class="main-content">
        <div class="container-fluid">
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

            <!-- Certificate Sub-Navigation -->
            <div class="certificate-nav">
                <ul class="nav nav-tabs" id="certificateTab" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="dashboard-tab" data-toggle="tab" href="#dashboard" role="tab">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="completion-tab" data-toggle="tab" href="#completion-cert" role="tab">
                            <i class="fas fa-certificate"></i> Completion Certificate
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="council-tab" data-toggle="tab" href="#council-cert" role="tab">
                            <i class="fas fa-award"></i> Council Certificate
                        </a>
                    </li>
                </ul>
            </div>
            
            <!-- Tab Content -->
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
                                                <a href="view_certificate.php?id=<?= $cert['id'] ?>&type=<?= $cert['certificate_type'] ?>" 
                                                   class="btn btn-sm btn-primary" target="_blank">
                                                    <i class="fas fa-eye"></i> View
                                                </a>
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
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>
    <script>
        $(document).ready(function() {
            // Mobile toggle button
            $('#mobile-toggle').click(function(e) {
                e.preventDefault();
                e.stopPropagation();
                $('.left-panel').toggleClass('active');
                $('body').toggleClass('sidebar-active');
            });
            
            // Close sidebar when clicking overlay
            $('.sidebar-overlay').click(function() {
                $('.left-panel').removeClass('active');
                $('body').removeClass('sidebar-active');
            });
            
            // Handle dropdown toggles
            $('.dropdown-toggle').click(function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                // Close all other dropdowns
                $('.dropdown').not($(this).parent()).removeClass('show');
                $('.dropdown-menu').not($(this).siblings('.dropdown-menu')).removeClass('show');
                
                // Toggle current dropdown
                $(this).parent('.dropdown').toggleClass('show');
                $(this).siblings('.dropdown-menu').toggleClass('show');
            });
            
            // Close dropdowns when clicking outside
            $(document).click(function(e) {
                if (!$(e.target).closest('.dropdown').length) {
                    $('.dropdown').removeClass('show');
                    $('.dropdown-menu').removeClass('show');
                }
            });
            
            // Close sidebar when clicking any non-dropdown link (mobile only)
            $('.navbar-nav a').not('.dropdown-toggle').click(function() {
                if ($(window).width() <= 992) {
                    $('.left-panel').removeClass('active');
                    $('body').removeClass('sidebar-active');
                }
            });
            
            // Handle window resize
            $(window).on('resize', function() {
                if ($(window).width() > 992) {
                    $('.left-panel').removeClass('active');
                    $('body').removeClass('sidebar-active');
                }
            });
            
            // Prevent dropdown menu clicks from bubbling up
            $('.dropdown-menu').click(function(e) {
                e.stopPropagation();
            });

            // Test AJAX connectivity on page load
            testAjaxConnectivity();
            
            // Add a test button for manual debugging
            if ($('#debug-test-btn').length === 0) {
                $('body').append('<button id="debug-test-btn" style="position: fixed; top: 10px; right: 10px; z-index: 9999; background: red; color: white; padding: 10px; border: none; border-radius: 5px;">Test AJAX</button>');
                
                $('#debug-test-btn').click(function() {
                    console.log('Manual AJAX test triggered');
                    testAjaxConnectivity();
                    loadCoursesForFilter();
                    loadCertificates();
                });
            }
        });

        // Enhanced tab switching function with debugging
        function showTab(tabId) {
            console.log('Switching to tab:', tabId);
            
            // Hide all tabs
            $('.tab-pane').removeClass('show active');
            
            // Show selected tab
            $('#' + tabId).addClass('show active');
            
            // Update sidebar active state
            $('.sidebar .nav-link').removeClass('active');
            $('#' + tabId + '-link').addClass('active');
            
            // Load data when switching to manage certificates tab
            if (tabId === 'manage-certificates') {
                console.log('Loading manage certificates data...');
                loadCoursesForFilter();
                loadCertificates();
            }
        }

        // Load certificates function with debugging
        function loadCertificates(page = 1) {
            console.log('loadCertificates called with page:', page);
            
            const search = $('#searchInput').val();
            const filterType = $('#filterType').val();
            const filterCourse = $('#filterCourse').val();
            
            console.log('Search params:', {
                search: search,
                filterType: filterType,
                filterCourse: filterCourse,
                page: page
            });
            
            $.ajax({
                url: 'ajax/fetch_certificates.php',
                type: 'POST',
                data: {
                    search: search,
                    filter_type: filterType,
                    filter_course: filterCourse,
                    page: page,
                    limit: 20
                },
                dataType: 'json',
                beforeSend: function() {
                    console.log('AJAX request started...');
                    $('#certificatesTableBody').html(`
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                <i class="fas fa-spinner fa-spin fa-2x text-muted mb-3"></i><br>
                                <h5 class="text-muted">Loading certificates...</h5>
                            </td>
                        </tr>
                    `);
                },
                success: function(response) {
                    console.log('AJAX success response:', response);
                    if (response.success) {
                        updateCertificatesTable(response.data.certificates);
                        updatePagination(response.data.pagination);
                        $('#certificateCount').text(response.data.pagination.total);
                    } else {
                        console.error('Server returned error:', response.message);
                        showManageAlert('danger', response.message || 'Error loading certificates');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error Details:', {
                        status: status,
                        error: error,
                        responseText: xhr.responseText,
                        statusCode: xhr.status
                    });
                    showManageAlert('danger', 'Error loading certificates. Check console for details.');
                    
                    // Show error details in the table
                    $('#certificatesTableBody').html(`
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                <i class="fas fa-exclamation-triangle fa-3x text-danger mb-3"></i><br>
                                <h5 class="text-danger">Error Loading Certificates</h5>
                                <p class="text-muted">Status: ${xhr.status} - ${status}</p>
                                <p class="text-muted">Error: ${error}</p>
                                <small class="text-muted">Check browser console for more details</small>
                            </td>
                        </tr>
                    `);
                }
            });
        }
        
        // Load courses for filter with debugging
        function loadCoursesForFilter() {
            console.log('loadCoursesForFilter called...');
            
            $.ajax({
                url: 'ajax/fetch_courses.php',
                type: 'GET',
                dataType: 'json',
                beforeSend: function() {
                    console.log('Loading courses...');
                },
                success: function(response) {
                    console.log('Courses loaded:', response);
                    if (response.success) {
                        const select = $('#filterCourse');
                        select.find('option:not(:first)').remove();
                        response.data.forEach(course => {
                            select.append(`<option value="${course.id}">${course.coursename}</option>`);
                        });
                    } else {
                        console.error('Error loading courses:', response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error loading courses:', {
                        status: status,
                        error: error,
                        responseText: xhr.responseText,
                        statusCode: xhr.status
                    });
                }
            });
        }
        
        // Update certificates table (keeping existing function but with logging)
        function updateCertificatesTable(certificates) {
            console.log('Updating table with certificates:', certificates);
            const tbody = $('#certificatesTableBody');
            tbody.empty();
            
            if (certificates.length === 0) {
                tbody.html(`
                    <tr>
                        <td colspan="7" class="text-center py-4">
                            <i class="fas fa-certificate fa-3x text-muted mb-3"></i><br>
                            <h5 class="text-muted">No certificates found</h5>
                            <p class="text-muted">Try adjusting your search or filter criteria</p>
                        </td>
                    </tr>
                `);
                return;
            }
            
            certificates.forEach(cert => {
                const isExpired = cert.validity_date && new Date(cert.validity_date) < new Date();
                const statusBadge = isExpired ? 
                    '<span class="badge badge-danger">Expired</span>' : 
                    '<span class="badge badge-success">Active</span>';
                
                const certificateDetails = `
                    <div class="certificate-details" style="font-size: 12px; color: #6c757d;">
                        <strong>Cert No:</strong> ${cert.certificate_serial_no || 'N/A'}<br>
                        ${cert.certificate_type === 'council' ? `<strong>Reg No:</strong> ${cert.council_reg_no || 'N/A'}<br>` : ''}
                        <strong>Session:</strong> ${cert.session}<br>
                        <strong>Duration:</strong> ${cert.duration}
                    </div>
                `;
                
                const validityInfo = cert.validity_date ? 
                    `<br><small class="text-muted">Valid till: ${formatDate(cert.validity_date)}</small>` : '';
                
                const row = `
                    <tr>
                        <td>
                            <div class="student-info" style="display: flex; align-items: center;">
                                <div class="student-avatar" style="width: 35px; height: 35px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; margin-right: 10px; font-size: 14px;">
                                    ${cert.student_name.charAt(0).toUpperCase()}
                                </div>
                                <div>
                                    <strong>${cert.student_name}</strong><br>
                                    <small class="text-muted">${cert.enrollment_no}</small>
                                </div>
                            </div>
                        </td>
                        <td><strong>${cert.coursename}</strong></td>
                        <td>
                            <span class="badge-${cert.certificate_type}" style="background: linear-gradient(135deg, ${cert.certificate_type === 'completion' ? '#56ab2f 0%, #a8e6cf 100%' : '#667eea 0%, #764ba2 100%'}); color: white; padding: 5px 12px; border-radius: 15px;">
                                ${cert.certificate_type.charAt(0).toUpperCase() + cert.certificate_type.slice(1)}
                            </span>
                        </td>
                        <td>${certificateDetails}</td>
                        <td>
                            ${formatDate(cert.issue_date)}${validityInfo}
                        </td>
                        <td>${statusBadge}</td>
                        <td>
                            <a href="view_certificate.php?id=${cert.id}&type=${cert.certificate_type}" 
                               class="btn btn-primary btn-sm" target="_blank" style="margin: 2px; border-radius: 20px; padding: 5px 12px; font-size: 12px;">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="download_certificate.php?id=${cert.id}&type=${cert.certificate_type}" 
                               class="btn btn-success btn-sm" target="_blank" style="margin: 2px; border-radius: 20px; padding: 5px 12px; font-size: 12px;">
                                <i class="fas fa-download"></i>
                            </a>
                            <button class="btn btn-warning btn-sm" onclick="regenerateCertificate(${cert.id})"
                                    style="margin: 2px; border-radius: 20px; padding: 5px 12px; font-size: 12px;">
                                <i class="fas fa-redo"></i>
                            </button>
                            <button class="btn btn-danger btn-sm" onclick="deleteCertificate(${cert.id}, '${cert.student_name}')"
                                    style="margin: 2px; border-radius: 20px; padding: 5px 12px; font-size: 12px;">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
                tbody.append(row);
            });
            console.log('Table updated successfully');
        }
        
        // Update pagination (same as before)
        function updatePagination(pagination) {
            const paginationContainer = $('#certificatePagination');
            paginationContainer.empty();
            
            if (pagination.total_pages <= 1) return;
            
            // Previous button
            if (pagination.current_page > 1) {
                paginationContainer.append(`
                    <li class="page-item">
                        <a class="page-link" href="#" onclick="loadCertificates(${pagination.current_page - 1})" style="border-radius: 50px; margin: 0 2px; border: none; color: #667eea;">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    </li>
                `);
            }
            
            // Page numbers
            const startPage = Math.max(1, pagination.current_page - 2);
            const endPage = Math.min(pagination.total_pages, pagination.current_page + 2);
            
            for (let i = startPage; i <= endPage; i++) {
                const isActive = i === pagination.current_page;
                const activeClass = isActive ? 'active' : '';
                const activeStyle = isActive ? 'background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none;' : '';
                
                paginationContainer.append(`
                    <li class="page-item ${activeClass}">
                        <a class="page-link" href="#" onclick="loadCertificates(${i})" 
                           style="border-radius: 50px; margin: 0 2px; border: none; color: #667eea; ${activeStyle}">
                            ${i}
                        </a>
                    </li>
                `);
            }
            
            // Next button
            if (pagination.current_page < pagination.total_pages) {
                paginationContainer.append(`
                    <li class="page-item">
                        <a class="page-link" href="#" onclick="loadCertificates(${pagination.current_page + 1})" style="border-radius: 50px; margin: 0 2px; border: none; color: #667eea;">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                `);
            }
        }
        
        // Format date helper
        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('en-GB', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric'
            });
        }
        
        // Show alert for manage section
        function showManageAlert(type, message) {
            const alertContainer = $('#manageCertificateMessages');
            const alertHtml = `
                <div class="alert alert-${type} alert-custom alert-dismissible fade show">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}"></i> ${message}
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            `;
            alertContainer.html(alertHtml);
            
            // Auto dismiss after 5 seconds
            setTimeout(() => {
                alertContainer.find('.alert').alert('close');
            }, 5000);
        }
        
        // Delete certificate function with debugging
        function deleteCertificate(certId, studentName) {
            console.log('Delete certificate called:', certId, studentName);
            
            if (confirm(`Are you sure you want to delete the certificate for ${studentName}?\n\nThis action cannot be undone.`)) {
                $.ajax({
                    url: 'ajax/manage_certificate_actions.php',
                    type: 'POST',
                    data: {
                        action: 'delete_certificate',
                        cert_id: certId
                    },
                    dataType: 'json',
                    success: function(response) {
                        console.log('Delete response:', response);
                        if (response.success) {
                            showManageAlert('success', 'Certificate deleted successfully!');
                            loadCertificates(); // Reload the table
                        } else {
                            showManageAlert('danger', response.message || 'Error deleting certificate');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Delete AJAX Error:', {
                            status: status,
                            error: error,
                            responseText: xhr.responseText,
                            statusCode: xhr.status
                        });
                        showManageAlert('danger', 'Error deleting certificate. Check console for details.');
                    }
                });
            }
        }
        
        // Regenerate certificate function with debugging
        function regenerateCertificate(certId) {
            console.log('Regenerate certificate called:', certId);
            
            if (confirm('Are you sure you want to regenerate this certificate?\n\nThis will update the issue date to today.')) {
                $.ajax({
                    url: 'ajax/manage_certificate_actions.php',
                    type: 'POST',
                    data: {
                        action: 'regenerate_certificate',
                        cert_id: certId
                    },
                    dataType: 'json',
                    success: function(response) {
                        console.log('Regenerate response:', response);
                        if (response.success) {
                            showManageAlert('success', 'Certificate regenerated successfully!');
                            loadCertificates(); // Reload the table
                        } else {
                            showManageAlert('danger', response.message || 'Error regenerating certificate');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Regenerate AJAX Error:', {
                            status: status,
                            error: error,
                            responseText: xhr.responseText,
                            statusCode: xhr.status
                        });
                        showManageAlert('danger', 'Error regenerating certificate. Check console for details.');
                    }
                });
            }
        }

        // Test AJAX connectivity function
        function testAjaxConnectivity() {
            console.log('Testing AJAX connectivity...');
            
            // Test fetch_certificates.php
            $.ajax({
                url: 'ajax/fetch_certificates.php',
                type: 'POST',
                data: { test: true },
                success: function(response) {
                    console.log('fetch_certificates.php is accessible');
                },
                error: function(xhr, status, error) {
                    console.error('fetch_certificates.php is NOT accessible:', {
                        status: xhr.status,
                        statusText: xhr.statusText,
                        error: error
                    });
                }
            });
            
            // Test fetch_courses.php
            $.ajax({
                url: 'ajax/fetch_courses.php',
                type: 'GET',
                success: function(response) {
                    console.log('fetch_courses.php is accessible');
                },
                error: function(xhr, status, error) {
                    console.error('fetch_courses.php is NOT accessible:', {
                        status: xhr.status,
                        statusText: xhr.statusText,
                        error: error
                    });
                }
            });
        }
    </script>
    
<script src="../assets/admin.js"></script>

</body>
</html>