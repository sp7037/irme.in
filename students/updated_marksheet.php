<?php
include_once("include/config.php");

// Redirect if user not logged in
if ($_SESSION['username'] == '') {
    header("location:index.php");
    exit;
}

$semester = trim($_GET['sem']); // Semester parameter
$registration_no = $_SESSION['username']; // Assuming username is registration number

// Fetch complete marksheet data using the new table structure
$marksheet_query = "
    SELECT 
        ms.registration_no,
        ms.student_name,
        ms.father_name,
        ms.roll_no,
        ms.sr_no,
        ms.course_name,
        mh.semester,
        mh.academic_year,
        mh.session,
        mh.date_of_issue,
        mh.total_max_marks,
        mh.total_obtained_marks,
        mh.percentage,
        mh.overall_result,
        mh.id as marksheet_header_id
    FROM marksheet_students ms
    JOIN marksheet_headers mh ON ms.id = mh.student_id
    WHERE ms.registration_no = '$registration_no' 
    AND mh.semester = '$semester' 
    AND ms.status = 'active' 
    AND mh.status = 'active'
";

$marksheet_result = mysqli_query($conn, $marksheet_query);
$marksheet_data = mysqli_fetch_array($marksheet_result);

if (!$marksheet_data) {
    echo "<div class='alert alert-danger'>No marksheet found for the specified semester.</div>";
    exit;
}

// Fetch subject marks
$subjects_query = "
    SELECT subject_name, max_marks, obtained_marks, result 
    FROM marksheet_subjects 
    WHERE marksheet_header_id = " . $marksheet_data['marksheet_header_id'] . "
    ORDER BY subject_order
";
$subjects_result = mysqli_query($conn, $subjects_query);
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
                        <strong>Registration No:</strong> <?= $marksheet_data['registration_no']; ?><br>
                        <strong>Candidate's Name:</strong> <?= $marksheet_data['student_name']; ?><br>
                        <strong>Father's Name:</strong> <?= $marksheet_data['father_name']; ?><br>
                        <strong>Course:</strong> <?= $marksheet_data['course_name']; ?>
                    </td>
                    <td>
                        <strong>Sr No:</strong> <?= $marksheet_data['sr_no']; ?><br>
                        <strong>Roll No:</strong> <?= $marksheet_data['roll_no']; ?><br>
                        <strong>Year:</strong> <?= $marksheet_data['academic_year']; ?><br>
                        <strong>Session:</strong> <?= $marksheet_data['session']; ?>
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
                $totalMaxMarks = 0;
                $totalObtainedMarks = 0;
                
                while ($subject = mysqli_fetch_array($subjects_result)) {
                    $totalMaxMarks += $subject['max_marks'];
                    $totalObtainedMarks += $subject['obtained_marks'];
                ?>
                    <tr>
                        <td><?= $subject['subject_name']; ?></td>
                        <td><?= $subject['max_marks']; ?></td>
                        <td><?= $subject['obtained_marks']; ?></td>
                        <td><?= $subject['result']; ?></td>
                    </tr>
                <?php } ?>
                
                <tr class="font-weight-bold">
                    <td>GRAND TOTAL</td>
                    <td><?= $marksheet_data['total_max_marks']; ?></td>
                    <td><?= $marksheet_data['total_obtained_marks']; ?></td>
                    <td><?= $marksheet_data['percentage']; ?>%</td>
                </tr>
            </tbody>
        </table>

        <!-- Result Summary -->
        <div class="row mt-3">
            <div class="col-md-6">
                <strong>Overall Result:</strong> 
                <span class="badge <?= ($marksheet_data['overall_result'] == 'PASSED') ? 'badge-success' : 'badge-danger'; ?>">
                    <?= $marksheet_data['overall_result']; ?>
                </span>
            </div>
            <div class="col-md-6 text-right">
                <strong>Percentage:</strong> <?= $marksheet_data['percentage']; ?>%
            </div>
        </div>

        <!-- Footer Section -->
        <table class="table mt-4">
            <tr>
                <td>Prepared By: <img src="img/prepared.png" alt="Prepared By"></td>
                <td><img src="img/Irme_Stamp.png" width="80" alt="Stamp"></td>
                <td class="text-right">Registrar Exam: <img src="img/ragistrar.png" alt="Registrar"></td>
            </tr>
            <tr>
                <td colspan="3" class="text-center">
                    Date Of Issue: <?= date('d-m-Y', strtotime($marksheet_data['date_of_issue'])); ?>
                </td>
            </tr>
        </table>
    </div>
</div>

<div class="text-center mt-3">
    <button class="btn btn-primary" onclick="printDiv()">Print</button>
    <a href="marksheet_list.php" class="btn btn-secondary">Back to List</a>
</div>
<br><br><br>

<!-- JavaScript -->
<script>
    function printDiv() {
        var printContents = document.getElementById('printableArea').outerHTML;
        var printWindow = window.open('', '', 'height=600,width=800');
        printWindow.document.write('<html><head><title>Print Marksheet</title>');
        printWindow.document.write('<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">');
        printWindow.document.write('<style>@media print { .btn { display: none; } body { margin: 0; } }</style>');
        printWindow.document.write('</head><body>');
        printWindow.document.write(printContents);
        printWindow.document.write('</body></html>');
        printWindow.document.close();
        printWindow.print();
    }
</script>

<!-- Include Footer -->
<?php include('include/footer.php'); ?>

