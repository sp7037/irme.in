<?php
include_once("include/config.php");

// Redirect if user is not logged in
if ($_SESSION['username'] == '') {
    header("location:index.php");
    exit;
}

$course_id = isset($_GET['course_id']) ? (int) $_GET['course_id'] : 0;
$userid = isset($_SESSION['userid']) ? (int) $_SESSION['userid'] : 0;

// Fetch student details
$ac = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM students WHERE id='$userid'"));

// Fetch course details
$course = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM course WHERE id='$course_id'"));

// Fetch completion certificate only
$certQuery = mysqli_query($conn, "
    SELECT * 
    FROM certificate 
    WHERE student_id='$userid'
      AND course_id='$course_id'
      AND certificate_type='completion'
      AND status='active'
    ORDER BY id DESC
    LIMIT 1
");
$cert = mysqli_fetch_assoc($certQuery);

?>

<!-- Include Header -->
<?php include('include/header.php'); ?>

<div class="container mt-5 mb-5">
    <div class="certificate-wrapper mx-auto" style="max-width: 900px;">
        
        <?php if ($cert) { ?> 
            <!-- Display Certificate If It Exists -->
            <div id="printableArea">
                <!-- Certificate Details Header -->
                <div style="display: flex; justify-content: space-between; margin-bottom: 20px; border-bottom: 1px solid #ddd; padding-bottom: 10px;">
                    <div>
                        <strong>Certificate No:</strong> 
                        <span><?= htmlspecialchars($cert['certificate_serial_no']); ?></span>
                    </div>
                    
                    <div>
                       
                       <strong>Issue Date:</strong> 
                        <span>
                        <?= date('d-m-Y', strtotime($cert['issue_date'])); ?></span>
                    </div>
                
                </div>

                <div class="certificate-header text-center mb-4">
                    <h3 class="d-flex justify-content-between align-items-center">
                        <img src="img/logo/logo.png" alt="Logo" style="max-height: 90px;">
                        <span style="font-size: 30px; font-weight: 900;">INSTITUTE OF RURAL MEDICAL EDUCATION (IRME)</span>
                        <img src="img/logo/qr_code_scanner.png" width="100" style="max-height: 120px;">
                    </h3>
                    <div class="d-flex justify-content-center align-items-center">
                        <img src="img/logo/tarbiyat.png" alt="Tarbiyat Logo" style="max-height: 80px; margin-right: 40px;">
                        <div class="text-center" style="max-width: 350px;">
                            <p class="m-0" style="font-weight: 500;">Conducted By</p>
                            <p class="m-0" style="font-weight: 500;">Tarbiyat Sociotech Foundation</p>
                            <p class="m-0" style="font-weight: 500;">Established Under Pursuant to sub-section(2) of</p>
                            <p class="m-0" style="font-weight: 500;">Section 7 of the Act, 2013 (18 of 2013)</p>
                            <p class="m-0" style="font-weight: 500;">and Rule 18 of (Incorporation) Rules, 2014</p>
                        </div>
                        <img src="img/logo/who.png" alt="W.H.O. Logo" style="max-height: 80px; margin-left: 40px;">
                    </div>
                    <h3 class="text-white py-2" style="background:#2F4B82;">CERTIFICATE OF COMPLETION</h3>
                </div>

                <!-- Certificate Content -->
                <div class="certificate-content text-center" style="font-family: 'Garamond', 'Georgia', serif; font-size: 20px;">
                    <p style="text-align: justify; text-indent: 40px; line-height: 1.8; font-size: 22px;">
                        This is to certify that <span style="font-weight: bold; font-size: 26px; text-decoration: underline;">
                            <?= htmlspecialchars($ac['name']); ?></span>, 
                        registered with enrollment cum registration number 
                        <span style="font-weight: bold; font-size: 24px;"><?= htmlspecialchars($ac['username']); ?></span>, 
                        has successfully completed the 
                        <span style="font-size: 24px; font-weight: bold; text-transform: uppercase;">
                            <?= htmlspecialchars($course['coursename']); ?>
                        </span>
                         course during the session 
                        <span style="font-weight: bold; text-decoration: underline;">
                           <?= htmlspecialchars($cert['session']); ?>
                        </span>. The duration of the course was 
                        <span style="font-weight: bold;"><?= htmlspecialchars($cert['duration']); ?></span>, 
                        and the certificate has been issued on 
                        <span style="font-weight: bold;"><?= date('d-m-Y', strtotime($cert['issue_date'])); ?></span>.
                    </p>
                </div>

                <!-- Certificate Footer with Signatures -->
                <div class="certificate-footer mt-5">
                    <table style="width: 100%; margin-top: 50px;">
                        <tr>
                            <td style="width: 33%; text-align: left; vertical-align: top;">
                                <div style="display: flex; flex-direction: column; align-items: flex-start;">
                                    <img src="img/prepared.png" alt="Prepared By" style="height: 80px; margin-bottom: 10px;">
                                    <div style="border-top: 1px solid #000; width: 200px; padding-top: 5px;">
                                        Prepared By
                                    </div>
                                </div>
                            </td>
                            <td style="width: 33%; text-align: center; vertical-align: top;">
                                <img src="img/Irme_Stamp.png" alt="Official Seal" style="height: 120px;">
                            </td>
                            <td style="width: 33%; text-align: right; vertical-align: top;">
                                <div style="display: flex; flex-direction: column; align-items: flex-end;">
                                    <img src="img/ragistrar.png" alt="Registrar" style="height: 80px; margin-bottom: 10px;">
                                    <div style="border-top: 1px solid #000; width: 200px; padding-top: 5px; text-align: right;">
                                        Authorized Signatory
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <div class="text-center mt-3">
                <button class="btn btn-primary" onclick="printDiv()">Print Certificate</button>
            </div>
            
        <?php } else { ?>  
            <!-- Display Message If Certificate Does Not Exist -->
            <div class="alert alert-warning text-center">
                <h4>Certificate Not Available</h4>
                <p>Your Certificate of Completion has not been generated yet.</p>
                <p>Please wait until the certificate is issued, or contact the administration at <a href="mailto:info@irme.in">info@irme.in</a> for further details.</p>
            </div>
        <?php } ?>
    </div>
</div>

<!-- JavaScript for Printing -->
<script>
    function printDiv() {
        var printContents = document.getElementById('printableArea').outerHTML;
        var printWindow = window.open('', '', 'height=900,width=1200');
        printWindow.document.write('<html><head><title>Print Certificate</title>');
        printWindow.document.write('<link rel="stylesheet" href="path/to/your/bootstrap.css">');
        printWindow.document.write('<style>');
        printWindow.document.write(`
            @media print {
                /* Hide buttons, navbar, and footer */
                .btn, nav, footer {
                    display: none !important;
                }

                /* Ensure Full Page Printing */
                body, html {
                    width: 100%;
                    margin: 0;
                    padding: 0;
                    font-family: 'Garamond', 'Georgia', serif;
                    -webkit-print-color-adjust: exact !important;
                    print-color-adjust: exact !important;
                }

                /* Certificate Details Header */
                #printableArea > div:first-child {
                    display: flex;
                    justify-content: space-between;
                    margin-bottom: 20px;
                    border-bottom: 1px solid #ddd;
                    padding-bottom: 10px;
                    font-size: 14px;
                }

                /* Header Section */
                .certificate-header {
                    text-align: center;
                    margin-bottom: 5px !important;
                }

                .certificate-header h3 {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                }

                /* Logo & QR Code Fix */
                .certificate-header img {
                    max-height: 80px !important;
                }

                /* Centered Recognition Section */
                .d-flex {
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    margin-top: 5px !important;
                }

                .text-center p {
                    font-size: 12px;
                    margin: 0;
                }

                /* Certificate Content Adjustments */
                .certificate-content {
                    font-size: 22px;
                    line-height: 1.5;
                    text-align: justify;
                    padding: 10px 30px;
                    margin-top: 5px;
                }

                .certificate-content p {
                    font-size: 24px;
                    text-indent: 40px;
                    margin-bottom: 10px;
                }

                .certificate-content span {
                    font-weight: bold;
                }

                /* Footer Section */
                .certificate-footer {
                    margin-top: 50px !important;
                }

                .certificate-footer table {
                    width: 100%;
                    border-collapse: collapse;
                }

                .certificate-footer td {
                    vertical-align: top;
                }

                .certificate-footer img {
                    height: 80px;
                }

                /* Signature lines */
                .certificate-footer div[style*="border-top"] {
                    border-top: 1px solid #000 !important;
                    width: 200px !important;
                    padding-top: 5px !important;
                }

                /* Ensures Everything Prints Properly */
                .certificate-wrapper {
                    max-width: 900px;
                    page-break-inside: avoid;
                    padding: 20px;
                    margin: auto;
                    border: none;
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
<br><br><br>
<!-- Include Footer -->
<?php include('include/footer.php'); ?>