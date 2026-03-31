<?php
include_once("include/config.php");

if ($_SESSION['username'] == '') {
    header("location:index.php");
}

$id = trim($_GET['sem']);
$userid = $_SESSION['userid'];
$ac = mysqli_fetch_array(mysqli_query($conn, "SELECT * FROM students WHERE id=" . $userid));
$course = mysqli_fetch_array(mysqli_query($conn, "SELECT * FROM course WHERE id=" . $ac['courseid']));
$rel = mysqli_fetch_array(mysqli_query($conn, "SELECT * FROM marksheet WHERE stu_id=" . $userid . " AND semester='" . $id . "'"));
?>

<!-- Include Header -->
<?php include('include/header.php'); ?>

<!-- Diploma Certificate Content -->
<div class="container mt-5 mb-5">
    <div class="certificate-wrapper mx-auto">
        <!-- Certificate Header -->
        <div class="certificate-header text-center">
            <img src="img/logo/Logo_new.png" alt="IRME Logo">
            <div class="d-flex justify-content-center align-items-center mt-3">
                <img src="img/logo/tarbiyat.png" alt="Tarbiyat Logo" style="max-height: 80px; margin-right: 20px;">
                <div class="text-center" style="max-width: 300px;">
                    <p class="m-0">Conducted By <strong>Tarbiyat Sociotech Foundation</strong></p>
                    <p class="m-0">Under Section 7 of the Act, 2013 (18 of 2013)</p>
                    <p class="m-0">and Rule 18 of (Incorporation) Rules, 2014</p>
                </div>
                <img src="img/logo/who.png" alt="W.H.O. Logo" style="max-height: 80px; margin-left: 20px;">
            </div>
            <h1 class="certificate-title mt-4">Diploma Certificate</h1>
        </div>
        
        <!-- Certificate Body -->
        <div class="certificate-body">
            <p>This is to certify that</p>
            <h2><strong><?= $ac['name']; ?></strong></h2>
            <p>s/o Mr. <?= $ac['fathername']; ?> has successfully completed</p>
            <h3><strong><?= $course['coursename']; ?></strong></h3>
            <p>during Year: <?= $rel['years']; ?>, Session: <?= $rel['session']; ?></p>
            <p>Date of Issue: <?= date('d-m-Y', strtotime($rel['date'])); ?></p>
        </div>
        
        <!-- Certificate Footer -->
        <div class="certificate-footer mt-4">
            <div class="signature">
                <img src="img/ragistrar.png" alt="Registrar's Signature" style="max-height: 80px;">
                <p>Registrar</p>
            </div>
            <div class="qr-code text-center">
                <img src="img/logo/qr_code_scanner.png" alt="QR Code" style="max-height: 100px;">
            </div>
            <div class="seal">
                <img src="img/Irme_Stamp.png" alt="Official Seal" style="max-height: 100px;">
            </div>
        </div>
    </div>

    <!-- Instructions Section -->
    <div class="instructions mt-5 p-4 bg-light rounded">
        <h5>Instructions:</h5>
        <ul>
            <li>This certificate is valid only when it is sealed and signed by the Registrar.</li>
            <li>Keep this certificate safe and secure. Any tampering will render it invalid.</li>
            <li>For verification, scan the QR code using a QR code scanner app.</li>
            <li>Contact the institute for any inquiries or verification purposes.</li>
        </ul>
    </div>
</div>
<br>
<!-- Include Footer -->
<?php include('include/footer.php'); ?>
