<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session and check admin access
session_start();
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header("location:index.php");
    exit();
}

// Database connection and marksheet data fetching
include_once("include/config.php");
$id = (int)($_GET['id'] ?? 0);

// Fetch marksheet data
$stmt = $conn->prepare("SELECT mh.*, ms.student_name, ms.father_name, ms.registration_no, 
       ms.roll_no, ms.sr_no, ms.course_name
    FROM marksheet_headers mh
    JOIN marksheet_students ms ON mh.student_id = ms.id
    WHERE mh.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$marksheet = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$marksheet) {
    die("Marksheet not found");
}

// Fetch subjects
$stmt = $conn->prepare("SELECT subject_name, max_marks, obtained_marks, result 
    FROM marksheet_subjects 
    WHERE marksheet_header_id = ?
    ORDER BY subject_order");
$stmt->bind_param("i", $id);
$stmt->execute();
$subjects = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Calculate totals
$total_max = array_sum(array_column($subjects, 'max_marks'));
$total_obtained = array_sum(array_column($subjects, 'obtained_marks'));
$percentage = $total_max > 0 ? round(($total_obtained / $total_max) * 100, 2) : 0;
$overall_result = $percentage >= 35 ? 'PASSED' : 'FAILED';

// Include header
include('include/header.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Marksheet - <?= htmlspecialchars($marksheet['student_name']) ?></title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Times New Roman', serif;
            background-color: #f8f9fa;
        }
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
        .signature-img, .stamp-img {
            max-height: 50px;
            width: auto;
        }
        .logo-placeholder {
            display: inline-block;
            padding: 10px;
            border: 1px dashed #ccc;
            background-color: #f8f9fa;
            color: #666;
            font-size: 12px;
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
        }
    </style>
</head>
<body>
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
                        <strong>Sr No:</strong> <?= htmlspecialchars($marksheet['sr_no']) ?><br>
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
                <?php foreach ($subjects as $subject): ?>
                <tr>
                    <td><?= htmlspecialchars($subject['subject_name']) ?></td>
                    <td><?= $subject['max_marks'] ?></td>
                    <td><?= $subject['obtained_marks'] ?></td>
                    <td><?= $subject['result'] ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="font-weight-bold">
                    <td>GRAND TOTAL</td>
                    <td><?= $total_max ?></td>
                    <td><?= $total_obtained ?></td>
                    <td><?= $percentage ?>%</td>
                </tr>
            </tbody>
        </table>
        
        <!-- Footer Section -->
        <table class="table mt-4 table-borderless">
            <tr>
                <td>
                    <strong>Prepared By:</strong><br>
                    <img src="https://irme.in/images/logos/prepared.webp" alt="Prepared By" class="signature-img" 
                         onerror="this.outerHTML='<span class=\'logo-placeholder\'>Prepared Signature</span>'">
                </td>
                <td class="text-center">
                    <img src="https://irme.in/images/logos/Irme_Stamp.webp" alt="Official Stamp" class="stamp-img" style="width:90px; height:110px;" 
                         onerror="this.outerHTML='<div class=\'logo-placeholder\' style=\'width:90px; height:140px;\'>Official Stamp</div>'">
                </td>
                <td class="text-right">
                    <strong>Registrar Exam:</strong><br>
                    <img src="https://irme.in/images/logos/ragistrar.webp" alt="Registrar Signature" class="signature-img" 
                         onerror="this.outerHTML='<span class=\'logo-placeholder\'>Registrar Signature</span>'">
                </td>
            </tr>
            <tr>
                <td colspan="3" class="text-center pt-3">
                    <strong>Date Of Issue:</strong> <?= date('d-m-Y', strtotime($marksheet['date_of_issue'])) ?>
                </td>
            </tr>
        </table>
    </div>
</div>

<!-- Print and Back Buttons -->
<div class="text-center mt-3 no-print">
    <button class="btn btn-primary" onclick="printMarksheet()">
        <i class="fas fa-print"></i> Print Marksheet
    </button>
    <a href="generate_marksheet.php" class="btn btn-secondary ml-2">
        <i class="fas fa-arrow-left"></i> Back to Marksheets
    </a>
</div>
<br><br><br>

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

<?php include('include/footer.php'); ?>
</body>
</html>