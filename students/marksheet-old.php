<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session and check student access
session_start();
if (empty($_SESSION['username']) || empty($_SESSION['userid'] ?? null)) {
    header("location:index.php");
    exit();
}

// Database connection
include_once("include/config.php");

// Get marksheet ID from URL and student ID from session
$id = (int)($_GET['id'] ?? 0);
$userid = $_SESSION['userid'];

// Fetch marksheet data with security check (student can only view their own marksheets)
$stmt = $conn->prepare("SELECT m.*, 
           s.name as student_name, 
           s.fathername as father_name,
           s.username as registration_no,
           s.email as student_email,
           c.coursename as course_name
    FROM marksheet m
    JOIN students s ON m.student_id = s.id
    JOIN course c ON m.course_id = c.id
    WHERE m.id = ? AND m.student_id = ?");
$stmt->bind_param("ii", $id, $userid);
$stmt->execute();
$marksheet = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$marksheet) {
    die("Marksheet not found or you don't have permission to view it");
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

// Sr No on certificate = DB marksheet_serial_no (never the internal marksheet row id / URL id)
$marksheet_serial_display = trim((string) ($marksheet['marksheet_serial_no'] ?? ''));
$sr_no = $marksheet_serial_display !== '' ? $marksheet_serial_display : 'N/A';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Marksheet - <?= htmlspecialchars($marksheet['student_name']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        body {
            font-family: 'Times New Roman', serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px 0;
        }

        /* Student Header */
        .student-header {
            background: rgba(255, 255, 255, 0.95);
            padding: 15px 0;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .student-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .student-info {
            display: flex;
            align-items: center;
        }

        .student-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 20px;
            margin-right: 15px;
        }

        .student-details h5 {
            margin: 0;
            color: #2c3e50;
            font-weight: 600;
        }

        .student-details small {
            color: #7f8c8d;
        }

        .nav-buttons .btn {
            margin-left: 10px;
            border-radius: 25px;
            font-weight: 500;
        }

        /* Marksheet Container */
        .marksheet-container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        /* Marksheet Styling */
        .marksheet-wrapper {
            background-color: white;
            border: 2px solid #000;
            padding: 30px;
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
            text-align: center;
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

        /* Action Buttons */
        .action-buttons {
            text-align: center;
            padding: 30px;
            background: #f8f9fc;
        }

        .btn-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 25px;
            font-weight: 600;
            margin: 0 10px;
            transition: all 0.3s;
        }

        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            color: white;
        }

        .btn-success-custom {
            background: linear-gradient(135deg, #56ab2f 0%, #a8e6cf 100%);
        }

        .btn-warning-custom {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        /* Result Highlight */
        .result-highlight {
            background: linear-gradient(135deg, #56ab2f 0%, #a8e6cf 100%);
            color: white;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            margin: 20px 0;
        }

        .result-highlight.failed {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .statement-header h3 {
                flex-direction: column;
                text-align: center;
            }

            .statement-header h3 span {
                font-size: 20px !important;
                margin: 10px 0;
            }

            .logo-row {
                flex-direction: column;
            }

            .logo-row img {
                margin: 10px 0;
            }

            .certificate-footer {
                flex-direction: column;
                text-align: center;
            }

            .signature-section {
                margin: 20px 0;
                width: 100%;
            }

            .student-nav {
                flex-direction: column;
                text-align: center;
            }

            .nav-buttons {
                margin-top: 15px;
            }

            .nav-buttons .btn {
                margin: 5px;
            }
        }

        @media print {
            body {
                background: white !important;
                padding: 0;
            }

            .student-header, .action-buttons, .no-print {
                display: none !important;
            }

            .marksheet-container {
                box-shadow: none;
                border-radius: 0;
            }

            .marksheet-wrapper {
                border: 2px solid #000;
                margin: 0;
                padding: 20px;
            }
        }
    </style>
</head>

<body>
    <!-- Student Header -->
    <div class="student-header no-print">
        <div class="student-nav">
            <div class="student-info">
                <div class="student-avatar">
                    <?= strtoupper(substr($marksheet['student_name'], 0, 1)) ?>
                </div>
                <div class="student-details">
                    <h5><?= htmlspecialchars($marksheet['student_name']) ?></h5>
                    <small><?= htmlspecialchars($marksheet['registration_no']) ?> | <?= htmlspecialchars($marksheet['course_name']) ?></small>
                </div>
            </div>
            <div class="nav-buttons">
                <a href="dashboard.php" class="btn btn-outline-primary">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="my_marksheets.php" class="btn btn-outline-secondary">
                    <i class="fas fa-list"></i> My Marksheets
                </a>
                <a href="logout.php" class="btn btn-outline-danger">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </div>

    <!-- Marksheet Container -->
    <div class="container">
        <!-- Result Highlight -->
        <div class="result-highlight <?= $overall_result == 'FAILED' ? 'failed' : '' ?> no-print">
            <h4 class="mb-2">
                <i class="fas fa-<?= $overall_result == 'PASSED' ? 'check-circle' : 'times-circle' ?>"></i>
                Result: <?= $overall_result ?>
            </h4>
            <p class="mb-0">
                You scored <?= $total_obtained ?> out of <?= $total_max ?> marks (<?= $percentage ?>%)
                <?php if ($overall_result == 'PASSED'): ?>
                    <br><strong>Congratulations on successfully completing your course!</strong>
                <?php else: ?>
                    <br><strong>You need to retake the examination to pass.</strong>
                <?php endif; ?>
            </p>
        </div>

        <div class="marksheet-container" id="printableArea">
            <div class="marksheet-wrapper">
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
                                <strong>Total Semester:</strong> <?= htmlspecialchars($marksheet['semester']) ?><br>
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
                                <td>
                                    <span class="badge <?= $subject['result'] == 'PASSED' ? 'badge-success' : 'badge-danger' ?>">
                                        <?= $subject['result'] ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4">No subject data available</td>
                            </tr>
                        <?php endif; ?>
                        <tr class="font-weight-bold" style="background-color: #f8f9fa;">
                            <td>GRAND TOTAL</td>
                            <td><?= $total_max ?></td>
                            <td><?= $total_obtained ?></td>
                            <td>
                                <span class="badge <?= $overall_result == 'PASSED' ? 'badge-success' : 'badge-danger' ?> p-2">
                                    <?= $percentage ?>% - <?= $overall_result ?>
                                </span>
                            </td>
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

        <!-- Action Buttons -->
        <div class="action-buttons no-print">
            <button class="btn btn-custom" onclick="printMarksheet()">
                <i class="fas fa-print"></i> Print Marksheet
            </button>
            <button class="btn btn-custom btn-success-custom" onclick="downloadPDF()">
                <i class="fas fa-download"></i> Download PDF
            </button>
            <a href="share_marksheet.php?id=<?= $marksheet['id'] ?>" class="btn btn-custom btn-warning-custom">
                <i class="fas fa-share"></i> Share Marksheet
            </a>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>
    <script>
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

        function downloadPDF() {
            // You can implement PDF generation here
            // For now, we'll open the print dialog
            printMarksheet();
        }

        // Add some interactive effects
        $(document).ready(function() {
            // Add hover effects to result badges
            $('.badge').hover(
                function() {
                    $(this).css('transform', 'scale(1.1)');
                },
                function() {
                    $(this).css('transform', 'scale(1)');
                }
            );

            // Add loading effect to buttons
            $('.btn-custom').click(function() {
                var btn = $(this);
                var originalText = btn.html();
                
                btn.prop('disabled', true);
                btn.html('<i class="fas fa-spinner fa-spin"></i> Processing...');
                
                setTimeout(function() {
                    btn.prop('disabled', false);
                    btn.html(originalText);
                }, 2000);
            });

            // Success/failure message based on result
            <?php if ($overall_result == 'PASSED'): ?>
                console.log('Congratulations! You have passed the examination.');
            <?php else: ?>
                console.log('You need to retake the examination to pass.');
            <?php endif; ?>
        });

        // Mobile responsive table
        $(window).resize(function() {
            if ($(window).width() < 768) {
                $('.table-bordered').addClass('table-responsive');
            } else {
                $('.table-bordered').removeClass('table-responsive');
            }
        });
    </script>
</body>
</html>