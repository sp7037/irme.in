<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

include_once("include/config.php");

// Secure GET parameters
$student_id = isset($_GET['student_id']) ? trim($_GET['student_id']) : '';
$course_id = isset($_GET['course_id']) ? trim($_GET['course_id']) : '';

// Fetch Student Details
$ac = mysqli_fetch_array(mysqli_query($conn, "SELECT * FROM students WHERE id='$student_id'"));

// Fetch Course Details
$course = mysqli_fetch_array(mysqli_query($conn, "SELECT * FROM course WHERE id='$course_id'"));

// Fetch Council Certificate Details
$certQuery = mysqli_query($conn, "SELECT * FROM certificate WHERE student_id='$student_id' AND course_id='$course_id' AND certificate_type='council'");
$cert = mysqli_fetch_array($certQuery);

if (!$cert) {
    die("Error: Council certificate not found. Please contact the admin.");
}
?>
<style>
.certificate-details {
    position: absolute;
    top: 45%;  /* Adjust position */
    left: 15%;
    width: 70%;
    font-family: 'Garamond', serif;
    font-size: 18px;
    font-weight: bold;
    text-align: center;
}

/* 🔹 New styling for the introductory text */
.certificate-intro {
    font-family: 'Georgia', serif;  /* Professional font */
    font-size: 20px; /* Increase readability */
    font-weight: bold;
    text-align: center;
    color: #2F4B82; /* Dark blue shade */
    padding-bottom: 10px;
    border-bottom: 2px solid #2F4B82; /* Underline effect */
    margin-bottom: 20px;
}

.enhanced-table {
    width: 100%;
    font-size: 18px;
    font-family: 'Georgia', serif;
    font-weight: bold;
    text-align: left;
    border-collapse: collapse;
}

.enhanced-table td {
    padding: 10px 15px;
}

.enhanced-table tr td:first-child {
    width: 40%;
    text-align: right;
    font-weight: bold;
}

.enhanced-table tr td:last-child {
    width: 60%;
    text-align: left;
    font-style: italic;
}
</style>
<!-- Include Header -->
<?php include('include/header.php'); ?>
<div class="container mt-4 mb-4 text-center" id="printableArea">
    <div class="certificate-wrapper mx-auto" 
         style="max-width: 900px; height: 1275px; position: relative;
                background: url('img/council_certificate/<?= ($course_id == 9) ? 'council_certificate_bams_bg.png' : 'council_certificate_bg.png'; ?>') 
                no-repeat center center; background-size: cover;">
        
        <!-- Student Details (Overlayed in the center) -->
        <div class="certificate-details">
            <!-- Introductory Text -->
            <div class="certificate-intro">
                The following candidate has been officially allotted the Council’s Registration and issued the Certificate of Registration in recognition of successful completion of the prescribed course and eligibility requirements.
            </div>

            <!-- Student Details Table -->
            <table class="enhanced-table">
                <tr>
                    <td>Student Name:</td>
                    <td><?= htmlspecialchars($ac['name']); ?></td>
                </tr>
                <tr>
                    <td>Enrollment No:</td>
                    <td><?= htmlspecialchars($ac['username']); ?></td>
                </tr>
                <tr>
                    <td>Course:</td>
                    <td><?= htmlspecialchars($course['coursename']); ?></td>
                </tr>
                <tr>
                    <td>Council Registration No:</td>
                    <td><?= $cert['council_reg_no']; ?></td>
                </tr>
                <tr>
                    <td>Certificate Serial No:</td>
                    <td><?= $cert['certificate_serial_no']; ?></td>
                </tr>
                <tr>
                    <td>Issue Date:</td>
                    <td><?= date('d-m-Y', strtotime($cert['issue_date'])); ?></td>
                </tr>
                <tr>
                    <td>Valid Until:</td>
                    <td><?= date('d-m-Y', strtotime($cert['validity_date'])); ?></td>
                </tr>
            </table>
        </div>
    </div>
</div>
<div class="text-center mt-3">
    <button class="btn btn-primary" onclick="printDiv()">Print Certificate</button>
</div>
<br>
<script>
    function printDiv() {
        var printContents = document.getElementById('printableArea').outerHTML;
        var printWindow = window.open('', '', 'height=900,width=1200');
        printWindow.document.write('<html><head><title>Print Council Registration Certificate</title>');
        printWindow.document.write('<link rel="stylesheet" href="path/to/your/bootstrap.css">');
        printWindow.document.write('<style>');
        printWindow.document.write(`
            @media print {
                /* Hide buttons, navbar, and footer */
                .btn, nav, footer {
                    display: none !important;
                }

                /* Ensure the background image prints */
                body {
                    -webkit-print-color-adjust: exact !important; /* For Safari/Chrome */
                    print-color-adjust: exact !important; /* Standard */
                }

                /* Maintain full-page background */
                .certificate-wrapper {
                    width: 900px;
                    height: 1275px;
                    position: relative;
                    background: url('img/council_certificate/<?= ($course_id == 9) ? 'council_certificate_bams_bg.png' : 'council_certificate_bg.png'; ?>') 
                    no-repeat center center;
                    background-size: cover;
                    margin: auto;
                    padding: 50px;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    page-break-inside: avoid;
                }

                /* Certificate Text Formatting */
                .certificate-details {
                    position: absolute;
                    top: 50%; /* Adjusted for better centering */
                    left: 12%;
                    width: 76%;
                    font-size: 20px;
                    font-weight: bold;
                    text-align: center;
                    color: #2F4B82;
                }

                /* Formatting the introductory text */
                .certificate-intro {
                    font-size: 22px;
                    font-weight: bold;
                    text-align: center;
                    padding-bottom: 15px;
                    border-bottom: 2px solid #2F4B82;
                    margin-bottom: 25px;
                }

                /* Table Styling for Certificate Details */
                .enhanced-table {
                    width: 100%;
                    font-size: 18px;
                    font-weight: bold;
                    text-align: left;
                    border-collapse: collapse;
                    margin-top: 15px;
                }

                .enhanced-table td {
                    padding: 12px;
                }

                .enhanced-table tr td:first-child {
                    width: 40%;
                    text-align: right;
                    font-weight: bold;
                }

                .enhanced-table tr td:last-child {
                    width: 60%;
                    text-align: left;
                    font-style: italic;
                }
            }
        `);
        printWindow.document.write('</style>');
        printWindow.document.write('</head><body>');
        printWindow.document.write(printContents);
        printWindow.document.write('</body></html>');
        printWindow.document.close();
        printWindow.print();
    }
</script>

<br>
<br>
<!-- Include Footer -->
<?php include('include/footer.php'); ?>
