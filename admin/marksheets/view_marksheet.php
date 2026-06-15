<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session and check admin access
session_start();
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header("location:../index.php");
    exit();
}

// Database connection and marksheet data fetching
include_once("../include/config.php");
$id = (int)($_GET['id'] ?? 0);

// Fetch marksheet data with student and course information
$stmt = $conn->prepare("SELECT m.*, 
           s.name as student_name, 
           s.fathername as father_name,
           s.username as registration_no,
           c.coursename as course_name
    FROM marksheet m
    JOIN students s ON m.student_id = s.id
    JOIN course c ON m.course_id = c.id
    WHERE m.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$marksheet = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$marksheet) {
    die("Marksheet not found");
}

// Decode subjects data from JSON
$subjects = json_decode($marksheet['subjects_data'], true);
if (!$subjects) {
    $subjects = [];
}

// Use data from marksheet table
$total_max = $marksheet['total_marks'];
$total_obtained = $marksheet['obtained_marks'];
$percentage = $marksheet['percentage'];
$overall_result = $marksheet['result'];

// Sr No on certificate = DB marksheet_serial_no (never the internal marksheet row id)
$marksheet_serial_display = trim((string) ($marksheet['marksheet_serial_no'] ?? ''));
$sr_no = $marksheet_serial_display !== '' ? $marksheet_serial_display : 'N/A';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>View Marksheet - <?= htmlspecialchars($marksheet['student_name']) ?></title>
    <meta name="description" content="Admin Dashboard">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap & FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        /* Sidebar Main Styling */
        .left-panel {
            background: #2C3E50;
            width: 250px;
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            z-index: 1000;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
            overflow-y: auto;
        }

        /* Body Adjustment for Sidebar */
        body {
            font-family: 'Times New Roman', serif;
            background: #f8f9fa;
            padding-left: 250px;
            transition: all 0.3s;
        }

        /* Main Content Area */
        .main-content {
            margin-left: 0;
            width: 100%;
            padding: 20px;
            transition: all 0.3s;
            min-height: 100vh;
        }

        /* Navbar Container */
        .navbar {
            padding: 0;
            background: transparent;
            border: none;
            flex-direction: column;
        }

        /* Brand/Header Area */
        .navbar-header {
            padding: 15px 20px;
            background: #1A252F;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            width: 100%;
            position: relative;
        }

        .navbar-brand h1 {
            color: #FFD700;
            font-size: 20px;
            font-weight: 700;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Menu Items */
        .navbar-nav {
            width: 100%;
            flex-direction: column;
        }

        .navbar-nav > li {
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            width: 100%;
        }

        .navbar-nav > li > a {
            color: #ECF0F1 !important;
            padding: 12px 20px;
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            transition: all 0.3s;
            text-decoration: none;
            border: none;
            background: none;
            width: 100%;
        }

        .navbar-nav > li > a:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #FFD700 !important;
            padding-left: 25px;
        }

        /* Icons */
        .menu-icon {
            color: #FFD700;
            margin-right: 10px;
            width: 20px;
            text-align: center;
            font-size: 16px;
        }

        /* Dropdown Menus */
        .dropdown-menu {
            background: #34495E;
            border: none;
            border-radius: 0;
            padding: 0;
            margin: 0;
            box-shadow: none;
            position: static !important;
            transform: none !important;
            float: none;
            width: auto;
            margin-top: 0;
            display: none;
        }

        .dropdown-menu.show {
            display: block;
        }

        .dropdown-menu > li {
            width: 100%;
        }

        .dropdown-menu > li > a {
            color: #ECF0F1 !important;
            padding: 10px 20px 10px 35px !important;
            font-size: 13px;
            transition: all 0.2s;
            display: block;
            text-decoration: none;
        }

        .dropdown-menu > li > a:hover {
            background: #2980B9 !important;
            color: #FFF !important;
        }

        /* Active State */
        .navbar-nav > li.active > a {
            background: rgba(255, 215, 0, 0.1);
            border-left: 4px solid #FFD700;
            color: #FFD700 !important;
        }

        /* Dropdown Arrow */
        .dropdown-toggle::after {
            float: right;
            margin-left: auto;
            transition: transform 0.3s;
        }

        .dropdown.show .dropdown-toggle::after {
            transform: rotate(180deg);
        }

        /* Toggle Button */
        .navbar-toggler {
            color: #FFD700;
            border: none;
            padding: 10px;
            font-size: 18px;
            position: absolute;
            right: -50px;
            top: 10px;
            display: none;
            cursor: pointer;
            z-index: 1001;
            background: #2C3E50;
            border-radius: 0 5px 5px 0;
        }

        /* Mobile Overlay */
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 999;
            display: none;
        }

        /* Marksheet Styling */
        .marksheet-wrapper {
            background-color: white;
            border: 2px solid #000;
            padding: 30px;
            max-width: 900px;
            margin: 30px auto;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            position: relative;
        }
        .statement-header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #2F4B82;
            padding-bottom: 15px;
        }
        .statement-header h3 {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .statement-header img {
            max-height: 90px;
        }
        .logo-row {
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 15px 0;
        }
        .logo-row img {
            max-height: 80px;
            margin: 0 20px;
        }
        .logo-text {
            max-width: 350px;
            text-align: center;
            font-weight: 500;
            margin: 0 20px;
        }
        .statement-title {
            background-color: #2F4B82;
            color: white;
            padding: 8px 0;
            margin-top: 10px;
            font-size: 24px;
            font-weight: bold;
        }
        .table-borderless td, .table-borderless th {
            border: 0;
        }
        .table-bordered {
            border: 1px solid #dee2e6;
        }
        .table-bordered th, .table-bordered td {
            border: 1px solid #dee2e6;
        }
        .thead-light th {
            background-color: #f8f9fa;
        }
        .watermark {
            position: absolute;
            opacity: 0.1;
            font-size: 120px;
            transform: rotate(-45deg);
            top: 35%;
            left: 15%;
            z-index: -1;
            font-weight: bold;
            color: #2F4B82;
        }
        .certificate-footer {
            display: flex;
            justify-content: space-between;
            margin-top: 50px;
            align-items: flex-end;
        }
        .signature-section {
            text-align: center;
            width: 200px;
        }
        .signature-line {
            border-top: 2px solid #333;
            margin-bottom: 5px;
        }
        .signature-image {
            width: 150px;
            height: 60px;
            margin-bottom: 10px;
            object-fit: contain;
        }
        .irme-seal {
            width: 100px;
            height: 100px;
            margin: 0 auto 5px;
            object-fit: contain;
            display: block;
        }
        .seal-section {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-end;
            min-height: 120px;
        }
        .logo-placeholder {
            display: inline-block;
            padding: 10px;
            border: 1px dashed #ccc;
            background-color: #f8f9fa;
            color: #666;
            font-size: 12px;
        }

        /* Responsive Adjustments */
        @media (max-width: 992px) {
            body {
                padding-left: 0;
            }
            
            .left-panel {
                left: -250px;
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            
            .left-panel.active {
                left: 0;
            }
            
            body.sidebar-active {
                overflow: hidden;
            }
            
            .navbar-toggler {
                display: block;
            }
            
            .sidebar-active .sidebar-overlay {
                display: block;
            }
        }

        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background-color: white;
                padding: 0;
                margin: 0;
            }
            .marksheet-wrapper {
                border: 2px solid #000;
                box-shadow: none;
                padding: 20px;
                margin: 0;
                max-width: 100%;
            }
            .container {
                margin: 0;
                padding: 0;
                max-width: 100%;
            }
            .left-panel {
                display: none;
            }
        }
    </style>
</head>

<body>
    <!-- Sidebar Overlay (for mobile) -->
    <div class="sidebar-overlay"></div>

    <!-- Sidebar -->
    <aside id="left-panel" class="left-panel no-print">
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
                    <li class="dropdown active">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            <i class="menu-icon fa fa-graduation-cap"></i> Results
                        </a>
                        <ul class="dropdown-menu show">
                            <li><a href="index.php"><i class="fa fa-file"></i> Generate Marksheet</a></li>
                            <li><a href="#"><i class="fa fa-list"></i> Manage Marksheets</a></li>
                            <li><a href="#"><i class="fa fa-certificate"></i> Generate Diploma</a></li>
                            <li><a href="#"><i class="fa fa-chart-bar"></i> Reports</a></li>
                        </ul>
                    </li>

                    <!-- Certificate Section -->
                    <li>
                        <a href="../certificates/index.php">
                            <i class="menu-icon fa fa-certificate"></i> Generate Certificate
                        </a>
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
        <div class="container mt-5 mb-5" id="printableArea">
            <div class="marksheet-wrapper mx-auto">
                <!-- Watermark -->
                <div class="watermark">OFFICIAL</div>
                
                <!-- Header Section -->
                <div class="statement-header text-center mb-4">
                    <h3 class="d-flex justify-content-between align-items-center">
                        <!-- Logo -->
                        <img src="https://irme.in/images/logos/logo.webp" alt="IRME Logo" style="max-height: 90px;" 
                             onerror="this.outerHTML='<div class=\'logo-placeholder\' style=\'max-height: 90px; width: 90px;\'>IRME Logo</div>'">
                        
                        <span style="font-size: 28px; font-weight: 900;">INSTITUTE OF RURAL MEDICAL EDUCATION (IRME)</span>
                        
                        <!-- QR Code -->
                        <img src="https://irme.in/images/logos/qr.webp" alt="QR Code" style="width:100px; max-height: 120px;" 
                             onerror="this.outerHTML='<div class=\'logo-placeholder\' style=\'width:100px; max-height: 120px;\'>QR Code</div>'">
                    </h3>
                    
                    <div class="d-flex justify-content-center align-items-center">
                        <!-- Tarbiyat Logo -->
                        <img src="https://irme.in/images/logos/Tarbiyat_Sociotech_Foundation.webp" alt="Tarbiyat Logo" style="max-height: 80px; margin-right: 40px;" 
                             onerror="this.outerHTML='<div class=\'logo-placeholder\' style=\'max-height: 80px; width: 80px; margin-right: 40px;\'>Tarbiyat</div>'">
                        
                        <div class="text-center logo-text">
                            <p class="m-0" style="font-weight: 500;">Conducted By</p>
                            <p class="m-0" style="font-weight: 500;">Tarbiyat Sociotech Foundation</p>
                            <p class="m-0" style="font-weight: 500;">Established Under Pursuant to sub-section(2) of</p>
                            <p class="m-0" style="font-weight: 500;">Section 7 of the Act, 2013 (18 of 2013)</p>
                            <p class="m-0" style="font-weight: 500;">and Rule 18 of (Incorporation) Rules, 2014</p>
                        </div>
                        
                        <!-- WHO Logo -->
                        <img src="https://irme.in/images/logos/who-logo.webp" alt="W.H.O. Logo" style="max-height: 80px; margin-left: 40px;" 
                             onerror="this.outerHTML='<div class=\'logo-placeholder\' style=\'max-height: 80px; width: 80px; margin-left: 40px;\'>WHO</div>'">
                    </div>
                    
                    <h3 class="text-white py-2 statement-title">STATEMENT OF MARKS</h3>
                </div>
                
                <!-- Student Details -->
                <table class="table table-borderless">
                    <tbody>
                        <tr>
                            <td>
                                <strong>Registration No:</strong> <?= htmlspecialchars($marksheet['registration_no']) ?><br>
                                <strong>Candidate's Name:</strong> <?= htmlspecialchars($marksheet['student_name']) ?><br>
                                <strong>Father's Name:</strong> <?= htmlspecialchars($marksheet['father_name']) ?><br>
                                <strong>Course:</strong> <?= htmlspecialchars($marksheet['course_name']) ?>
                            </td>
                            <td>
                                <strong>Sr No:</strong> <?= htmlspecialchars($sr_no) ?><br>
                                <strong>Semester:</strong> <?= htmlspecialchars($marksheet['semester']) ?><br>
                                <strong>Academic Year:</strong> <?= htmlspecialchars($marksheet['academic_year']) ?><br>
                                <strong>Session:</strong> <?= htmlspecialchars($marksheet['session']) ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
                
                <!-- Marks Table -->
                <table class="table table-bordered text-center">
                    <thead class="thead-light">
                        <tr>
                            <th>SUBJECT</th>
                            <th>MAX MARKS</th>
                            <th>MARKS OBTAINED</th>
                            <th>RESULT</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($subjects)): ?>
                            <?php foreach ($subjects as $subject): ?>
                            <tr>
                                <td><?= htmlspecialchars($subject['name']) ?></td>
                                <td><?= $subject['max'] ?></td>
                                <td><?= $subject['obtained'] ?></td>
                                <td><?= $subject['result'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4">No subject data available</td>
                            </tr>
                        <?php endif; ?>
                        <tr class="font-weight-bold">
                            <td>GRAND TOTAL</td>
                            <td><?= $total_max ?></td>
                            <td><?= $total_obtained ?></td>
                            <td><?= $percentage ?>% - <?= $overall_result ?></td>
                        </tr>
                    </tbody>
                </table>
                
                <!-- Certificate Footer with Signatures -->
                <div class="certificate-footer">
                    <div class="signature-section">
                        <img src="https://irme.in/images/logos/prepared.webp" alt="Director Signature" class="signature-image"
                             onerror="this.outerHTML='<span class=\'logo-placeholder\'>Director Signature</span>'">
                        <div class="signature-line"></div>
                        <strong>Director</strong><br>
                        <small>IRME Institute</small>
                    </div>
                    
                    <div class="signature-section seal-section">
                        <img src="https://irme.in/images/logos/Irme_Stamp.webp" alt="IRME Institute Seal" class="irme-seal"
                             onerror="this.outerHTML='<div class=\'logo-placeholder\' style=\'width:100px; height:100px;\'>Official Seal</div>'">
                        <div style="text-align: center; margin-top: 5px;">
                            <strong>IRME Institute</strong><br>
                            <small>Official Seal</small>
                        </div>
                    </div>
                    
                    <div class="signature-section">
                        <img src="https://irme.in/images/logos/ragistrar.webp" alt="Registrar Signature" class="signature-image"
                             onerror="this.outerHTML='<span class=\'logo-placeholder\'>Registrar Signature</span>'">
                        <div class="signature-line"></div>
                        <strong>Registrar</strong><br>
                        <small>Academic Affairs</small>
                    </div>
                </div>

                <!-- Date of Issue -->
                <div style="margin-top: 30px; text-align: center;">
                    <strong>Date Of Issue:</strong> <?= date('d-m-Y', strtotime($marksheet['issue_date'])) ?>
                </div>
            </div>
        </div>

        <!-- Print and Back Buttons -->
        <div class="text-center mt-3 no-print">
            <button class="btn btn-primary" onclick="printMarksheet()">
                <i class="fas fa-print"></i> Print Marksheet
            </button>
            <a href="index.php" class="btn btn-secondary ml-2">
                <i class="fas fa-arrow-left"></i> Back to Marksheets
            </a>
            <a href="download_marksheet.php?id=<?= $marksheet['id'] ?>" class="btn btn-success ml-2" target="_blank">
                <i class="fas fa-download"></i> Download PDF
            </a>
        </div>
        <br><br><br>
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
        });

        function printMarksheet() {
            // Hide all no-print elements
            var noPrintElements = document.querySelectorAll('.no-print');
            noPrintElements.forEach(function(element) {
                element.style.display = 'none';
            });
            
            // Print the page
            window.print();
            
            // Show no-print elements again after printing
            setTimeout(function() {
                noPrintElements.forEach(function(element) {
                    element.style.display = 'block';
                });
            }, 1000);
        }

        // Alternative print function if needed
        function printDiv() {
            var printContents = document.getElementById('printableArea').innerHTML;
            var originalContents = document.body.innerHTML;
            
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            
            // Reload the page to restore functionality
            window.location.reload();
        }
    </script>
</body>
</html>