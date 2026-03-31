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

if (!isset($_GET['id']) || !isset($_GET['type'])) {
    die("Invalid certificate request");
}

$cert_id = mysqli_real_escape_string($conn, $_GET['id']);
$cert_type = mysqli_real_escape_string($conn, $_GET['type']);

// Fetch certificate data with student and course information - USING CORRECT COLUMN NAME
$query = "
    SELECT c.*, 
           s.name as student_name, 
           s.username as enrollment_no, 
           s.email,
           s.fathername,
           s.address,
           co.coursename
    FROM certificate c 
    JOIN students s ON c.student_id = s.id 
    JOIN course co ON c.course_id = co.id 
    WHERE c.id = '$cert_id' 
    AND c.certificate_type = '$cert_type'
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Database error: " . mysqli_error($conn));
}

if (mysqli_num_rows($result) == 0) {
    die("Certificate not found");
}

$cert = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= ucfirst($cert_type) ?> Certificate - <?= htmlspecialchars($cert['student_name']) ?></title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fc;
            font-family: 'Times New Roman', serif;
        }
        .certificate-container {
            max-width: 800px;
            margin: 20px auto;
            background: white;
            border: 15px solid #1e3d59;
            border-image: linear-gradient(45deg, #1e3d59, #f5f5f5, #1e3d59) 1;
            padding: 40px;
            box-shadow: 0 0 30px rgba(0,0,0,0.1);
            position: relative;
        }
        .certificate-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .institute-logo {
            width: 80px;
            height: 80px;
            margin: 0 auto 15px;
            display: block;
            object-fit: contain;
        }
        .institute-name {
            font-size: 28px;
            font-weight: bold;
            color: #1e3d59;
            margin-bottom: 5px;
        }
        .institute-subtitle {
            font-size: 14px;
            color: #666;
            margin-bottom: 20px;
        }
        .certificate-title {
            font-size: 36px;
            font-weight: bold;
            color: #8B4513;
            margin-bottom: 20px;
            text-decoration: underline;
        }
        .certificate-body {
            font-size: 16px;
            line-height: 1.8;
            text-align: justify;
            margin-bottom: 30px;
        }
        .student-name {
            font-size: 24px;
            font-weight: bold;
            color: #1e3d59;
            text-decoration: underline;
            display: inline-block;
            margin: 0 10px;
        }
        .course-name {
            font-weight: bold;
            color: #8B4513;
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
        .certificate-details {
            background: #f8f9fc;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .certificate-seal {
            position: absolute;
            right: 20px;
            top: 20px;
            width: 100px;
            height: 100px;
        }
        .certificate-seal img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 120px;
            color: rgba(0,0,0,0.05);
            z-index: 1;
            pointer-events: none;
        }
        @media print {
            .no-print { display: none !important; }
            .certificate-container { border: 5px solid #1e3d59; margin: 0; }
            body { background: white; }
        }
    </style>
</head>
<body>
    <!-- Action Buttons -->
    <div class="container-fluid no-print">
        <div class="row">
            <div class="col-12 text-center py-3">
                <button onclick="window.print()" class="btn btn-primary me-2">
                    <i class="fas fa-print"></i> Print Certificate
                </button>
                <a href="download_certificate.php?id=<?= $cert['id'] ?>&type=<?= $cert_type ?>" class="btn btn-success me-2" target="_blank">
                    <i class="fas fa-download"></i> Download PDF
                </a>
                <a href="manage_certificates.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to Certificates
                </a>
                <a href="index.php" class="btn btn-info">
                    <i class="fas fa-home"></i> Dashboard
                </a>
            </div>
        </div>
    </div>

    <!-- Certificate -->
    <div class="certificate-container">
        <!-- Watermark -->
        <div class="watermark">IRME</div>
        
        <!-- Certificate Seal - Red circular seal in top right corner -->
        <div class="certificate-seal">
            <img src="irme_logos/red_seal.png" alt="Official Seal">
        </div>

        <!-- Header -->
        <div class="certificate-header">
            <img src="irme_logos/irme_logo_new.png" alt="IRME Logo" class="institute-logo">
            <div class="institute-name">IRME INSTITUTE</div>
            <div class="institute-subtitle">
                Institute of Research and Management Education<br>
                (Recognized by Government of India)
            </div>
            <div class="certificate-title">
                CERTIFICATE OF <?= strtoupper($cert_type) ?>
            </div>
        </div>

        <!-- Certificate Details Box -->
        <div class="certificate-details">
            <div class="row">
                <div class="col-md-6">
                    <strong>Certificate No:</strong> <?= htmlspecialchars($cert['certificate_serial_no'] ?? 'N/A') ?><br>
                    <strong>Issue Date:</strong> <?= date('d F, Y', strtotime($cert['issue_date'])) ?><br>
                    <?php if ($cert_type == 'council'): ?>
                        <strong>Registration No:</strong> <?= htmlspecialchars($cert['council_reg_no'] ?? 'N/A') ?><br>
                    <?php endif; ?>
                </div>
                <div class="col-md-6">
                    <strong>Session:</strong> <?= htmlspecialchars($cert['session'] ?? 'N/A') ?><br>
                    <strong>Duration:</strong> <?= htmlspecialchars($cert['duration'] ?? 'N/A') ?><br>
                    <?php if ($cert['validity_date']): ?>
                        <strong>Valid Until:</strong> <?= date('d F, Y', strtotime($cert['validity_date'])) ?><br>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Certificate Body -->
        <div class="certificate-body">
            <p style="text-align: center; font-size: 18px; margin-bottom: 25px;">
                <strong>This is to certify that</strong>
            </p>
            
            <p style="text-align: center; margin-bottom: 25px;">
                <span class="student-name"><?= htmlspecialchars($cert['student_name']) ?></span>
            </p>
            
            <p style="text-align: center; margin-bottom: 25px;">
                <strong>Son/Daughter of <?= htmlspecialchars($cert['fathername'] ?? 'N/A') ?></strong>
            </p>
            
            <p style="text-align: center; margin-bottom: 25px;">
                Enrollment No: <strong><?= htmlspecialchars($cert['enrollment_no']) ?></strong>
            </p>

            <?php if ($cert_type == 'completion'): ?>
                <p>
                    has successfully completed the course of study in 
                    <span class="course-name"><?= htmlspecialchars($cert['coursename']) ?></span> 
                    for the session <?= htmlspecialchars($cert['session'] ?? 'N/A') ?> with duration of 
                    <?= htmlspecialchars($cert['duration'] ?? 'N/A') ?> and has fulfilled all the requirements 
                    prescribed by the Institute.
                </p>
                
                <p>
                    This certificate is awarded in recognition of the successful completion of the course 
                    and is valid for all purposes as per the rules and regulations of the Institute.
                </p>
            <?php else: // council certificate ?>
                <p>
                    has successfully completed the course of study in 
                    <span class="course-name"><?= htmlspecialchars($cert['coursename']) ?></span> 
                    and is hereby registered with the Council under Registration Number 
                    <strong><?= htmlspecialchars($cert['council_reg_no'] ?? 'N/A') ?></strong>.
                </p>
                
                <p>
                    This certificate authorizes the holder to practice in the field of study as per 
                    the guidelines and regulations laid down by the Council. This registration is 
                    valid until <?= $cert['validity_date'] ? date('d F, Y', strtotime($cert['validity_date'])) : 'lifetime' ?>.
                </p>
            <?php endif; ?>
        </div>

        <!-- Certificate Footer with Signatures -->
        <div class="certificate-footer">
            <div class="signature-section">
                <img src="irme_logos/director_signature.png" alt="Director Signature" class="signature-image">
                <div class="signature-line"></div>
                <strong>Director</strong><br>
                <small>IRME Institute</small>
            </div>
            
            <div class="signature-section seal-section">
                <img src="irme_logos/irme_seal.png" alt="IRME Institute Seal" class="irme-seal">
                <div style="text-align: center; margin-top: 5px;">
                    <strong>IRME Institute</strong><br>
                    <small>Official Seal</small>
                </div>
            </div>
            
            <?php if ($cert_type == 'council'): ?>
            <div class="signature-section">
                <img src="irme_logos/chairman_signature.png" alt="Chairman Signature" class="signature-image">
                <div class="signature-line"></div>
                <strong>Council Chairman</strong><br>
                <small>Registration Authority</small>
            </div>
            <?php endif; ?>
        </div>

        <!-- Verification Note -->
        <div style="margin-top: 30px; font-size: 12px; text-align: center; color: #666;">
            <p>
                <strong>Verification:</strong> This certificate can be verified online at www.irme.in 
                using Certificate No: <?= htmlspecialchars($cert['certificate_serial_no'] ?? 'N/A') ?>
                <?php if ($cert_type == 'council'): ?>
                or Registration No: <?= htmlspecialchars($cert['council_reg_no'] ?? 'N/A') ?>
                <?php endif; ?>
            </p>
        </div>
    </div>

    <script>
        // Auto-focus for printing
        window.addEventListener('load', function() {
            // Optional: Uncomment to auto-print
            // window.print();
        });
    </script>
</body>
</html>