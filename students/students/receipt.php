<?php
include_once("include/config.php");

// Redirect if user not logged in
if ($_SESSION['username'] == '') {
    header("location:index.php");
    exit;
}

$id = trim($_GET['sem']); // Semester ID
$userid = $_SESSION['userid'];

// Fetch user details
$ac = mysqli_fetch_array(mysqli_query($conn, "SELECT * FROM students WHERE id=" . $userid));
$exam = mysqli_query($conn, "SELECT * FROM exam WHERE semester=" . $id . " AND status=1");
$course = mysqli_fetch_array(mysqli_query($conn, "SELECT * FROM course WHERE id=" . $ac['courseid']));
$rel = mysqli_fetch_array(mysqli_query($conn, "SELECT * FROM marksheet WHERE stu_id=" . $userid . " AND semester='" . $id . "'"));
?>

<!-- Include Header -->
<?php include('include/header.php'); ?>

<div class="container mt-5 mb-5" id="printableArea">
    <div class="marksheet-wrapper mx-auto" style="max-width: 900px;">
        <!-- Header Section -->
        <div class="statement-header text-center mb-4">
            <h3 class="d-flex justify-content-between align-items-center">
                <img src="img/logo/logo.png" alt="Logo" style="max-height: 90px;">
                <span style="font-size: 28px; font-weight: 900;">INSTITUTE OF RURAL MEDICAL EDUCATION (IRME)</span>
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
            <h3 class="text-white py-2" style="background:#2F4B82;">STATEMENT OF MARKS</h3>
        </div>

        <!-- Student Details -->
        <table class="table table-borderless">
            <tbody>
                <tr>
                    <td>
                        <strong>Registration No:</strong> <?= $ac['username']; ?><br>
                        <strong>Candidate's Name:</strong> <?= $ac['name']; ?><br>
                        <strong>Father's Name:</strong> <?= $ac['fathername']; ?><br>
                        <strong>Course:</strong> <?= $course['coursename']; ?>
                    </td>
                    <td>
                        <strong>Sr No:</strong> <?= $ac['id']; ?><br>
                        <strong>Year:</strong> <?= $rel['years']; ?><br>
                        <strong>Session:</strong> <?= $rel['session']; ?>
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
                <?php
                $totalMarks = 0;
                $totalSubjects = 0;
                while ($examdata = mysqli_fetch_array($exam)) {
                    $totalSubjects++;
                    $questionCount = mysqli_fetch_array(mysqli_query($conn, "SELECT COUNT(id) as total FROM question WHERE examid='" . $examdata['id'] . "'"));
                    $correctAnswers = mysqli_fetch_array(mysqli_query($conn, "SELECT COUNT(id) as correct FROM result WHERE examid=" . $examdata['id'] . " AND userid='" . $userid . "' AND correct!=''"));
                    $marksPerQuestion = $examdata['marks'] / $questionCount['total'];
                    $marksObtained = round($marksPerQuestion * $correctAnswers['correct']);
                    $totalMarks += $marksObtained;
                ?>
                    <tr>
                        <td><?= $examdata['examname']; ?></td>
                        <td>100</td>
                        <td><?= $marksObtained; ?></td>
                        <td><?= ($marksObtained >= 35) ? 'PASSED' : 'FAILED'; ?></td>
                    </tr>
                <?php } ?>
                <tr class="font-weight-bold">
                    <td>GRAND TOTAL</td>
                    <td><?= $totalSubjects * 100; ?></td>
                    <td><?= $totalMarks; ?></td>
                    <td><?= round(($totalMarks / ($totalSubjects * 100)) * 100); ?>%</td>
                </tr>
            </tbody>
        </table>

        <!-- Footer Section -->
        <table class="table mt-4">
            <tr>
                <td>Prepared By: <img src="img/prepared.png" alt="Prepared By"></td>
                <td><img src="img/Irme_Stamp.png" width="80" alt="Stamp"></td>
                <td class="text-right">Registrar Exam: <img src="img/ragistrar.png" alt="Registrar"></td>
            </tr>
            <tr>
                <td colspan="3" class="text-center">Date Of Issue: <?= date('d-m-Y', strtotime($rel['date'])); ?></td>
            </tr>
        </table>
    </div>
</div>

<div class="text-center mt-3">
    <button class="btn btn-primary" onclick="printDiv()">Print</button>
</div>
<br><br><br>

<!-- JavaScript -->
<script>
    function printDiv() {
        var printContents = document.getElementById('printableArea').outerHTML;
        var printWindow = window.open('', '', 'height=600,width=800');
        printWindow.document.write('<html><head><title>Print</title>');
        printWindow.document.write('<link rel="stylesheet" href="path/to/your/bootstrap.css">');
        printWindow.document.write('<style>@media print { .btn { display: none; } }</style>'); // Hide buttons
        printWindow.document.write('</head><body>');
        printWindow.document.write(printContents);
        printWindow.document.write('</body></html>');
        printWindow.document.close();
        printWindow.print();
    }
</script>

<!-- Include Footer -->
<?php include('include/footer.php'); ?>
