<?php
include_once("include/config.php");

// Redirect if user not logged in
if (empty($_SESSION['username'])) {
    header("location:index.php");
    exit;
}

$marksheet_id = trim($_GET['marksheet_id']); // Marksheet ID
$exam_year = trim($_GET['year']); // Exam Year
$userid = $_SESSION['userid'];

// Fetch user details
$ac = mysqli_fetch_array(mysqli_query($conn, "SELECT * FROM students WHERE id='$userid'"));

// Fetch course details
$course = mysqli_fetch_array(mysqli_query($conn, "SELECT * FROM course WHERE id='" . $ac['courseid'] . "'"));

// Fetch marksheet details
$rel = mysqli_fetch_array(mysqli_query($conn, "SELECT * FROM marksheet WHERE id='$marksheet_id'"));

// Fetch the correct exam session for the selected year
$examSessionQuery = mysqli_query($conn, "SELECT DISTINCT exam_session 
                                         FROM manual_marks_entry 
                                         WHERE marksheet_id='$marksheet_id' 
                                         AND student_id='$userid' 
                                         AND exam_year='$exam_year'
                                         LIMIT 1");

$examSession = mysqli_fetch_array($examSessionQuery);
$examSessionValue = isset($examSession['exam_session']) ? htmlspecialchars($examSession['exam_session']) : 'N/A';

// Fetch current year marks
$marksQuery = mysqli_query($conn, "SELECT * FROM manual_marks_entry 
                                    WHERE marksheet_id='$marksheet_id' 
                                    AND student_id='$userid' 
                                    AND exam_year='$exam_year'");

// Fetch total max marks and obtained marks for previous years
$previousYearsQuery = mysqli_query($conn, "SELECT exam_year, SUM(max_marks) AS total_max, SUM(marks_obtained) AS total_obtained
                                           FROM manual_marks_entry 
                                           WHERE student_id='$userid' 
                                           AND course_id='" . $ac['courseid'] . "'
                                           AND exam_year < '$exam_year' 
                                           GROUP BY exam_year
                                           ORDER BY exam_year ASC");

$previousYearsSummary = [];
$totalMaxMarksAllYears = 0;
$totalObtainedMarksAllYears = 0;

while ($prevYear = mysqli_fetch_array($previousYearsQuery)) {
    $previousYearsSummary[] = [
        'year' => $prevYear['exam_year'],
        'max_marks' => $prevYear['total_max'],
        'obtained_marks' => $prevYear['total_obtained']
    ];

    $totalMaxMarksAllYears += $prevYear['total_max'];
    $totalObtainedMarksAllYears += $prevYear['total_obtained'];
}

// Calculate total for current year and add to overall total
$totalMarks = 0;
$totalMaxMarks = 0;

while ($marksData = mysqli_fetch_array($marksQuery)) {
    $totalMarks += (int) $marksData['marks_obtained'];
    $totalMaxMarks += (int) $marksData['max_marks'];
}

// Add current year marks to the total summary
$totalMaxMarksAllYears += $totalMaxMarks;
$totalObtainedMarksAllYears += $totalMarks;

// Calculate final percentage
$finalPercentage = ($totalMaxMarksAllYears > 0) ? round(($totalObtainedMarksAllYears / $totalMaxMarksAllYears) * 100, 2) : 0;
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
                        <strong>Registration No:</strong> <?= htmlspecialchars($ac['username']); ?><br>
                        <strong>Candidate's Name:</strong> <?= htmlspecialchars($ac['name']); ?><br>
                        <strong>Father's Name:</strong> <?= htmlspecialchars($ac['fathername']); ?><br>
                        <strong>Course:</strong> <?= htmlspecialchars($course['coursename']); ?>
                    </td>
                    <td>
                        <strong>Sr No:</strong> <?= htmlspecialchars(trim((string)($rel['marksheet_serial_no'] ?? '')) !== '' ? (string) $rel['marksheet_serial_no'] : 'N/A'); ?><br>
                        <strong>Year:</strong> <?= htmlspecialchars($exam_year); ?><br>
                        <strong>Session:</strong> <?= $examSessionValue; ?>
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Current Year Marks -->
        <h4 class="text-center mt-4">Current Year Marks</h4>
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
                mysqli_data_seek($marksQuery, 0);
                while ($marksData = mysqli_fetch_array($marksQuery)) { ?>
                    <tr>
                        <td><?= htmlspecialchars($marksData['subject_name']); ?></td>
                        <td><?= $marksData['max_marks']; ?></td>
                        <td><?= $marksData['marks_obtained']; ?></td>
                        <td><?= ($marksData['marks_obtained'] >= 35) ? 'PASSED' : 'FAILED'; ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>

<!-- Previous Years' Summary (Only if previous years exist) -->
<?php if (!empty($previousYearsSummary)) { ?>
    <h5 class="text-center mt-4">Previous Years Summary</h5>
    <table class="table table-sm table-bordered text-center summary-table">
        <thead class="thead-light">
            <tr>
                <th>Year</th>
                <th>Total Max Marks</th>
                <th>Total Obtained Marks</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($previousYearsSummary as $prevYear) { ?>
                <tr>
                    <td><?= 'Year ' . htmlspecialchars($prevYear['year']); ?></td>
                    <td><?= $prevYear['max_marks']; ?></td>
                    <td><?= $prevYear['obtained_marks']; ?></td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
<?php } ?>


<!-- Final Total Summary -->
<h5 class="text-center mt-4">Final Marks Summary</h5>
<table class="table table-sm table-bordered text-center summary-table">
    <thead class="thead-light">
        <tr>
            <th>Total Max Marks (All Years)</th>
            <th>Total Obtained Marks (All Years)</th>
            <th>Final Average Percentage</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><?= $totalMaxMarksAllYears; ?></td>
            <td><?= $totalObtainedMarksAllYears; ?></td>
            <td><?= $finalPercentage; ?>%</td>
        </tr>
    </tbody>
</table>

        <!-- Footer Section with Stamp & Signature -->
        <table class="table mt-4 text-center">
            <tr>
                <td>Prepared By: <img src="img/prepared.png" alt="Prepared By"></td>
                <td><img src="img/Irme_Stamp.png" width="80" alt="Stamp"></td>
                <td class="text-right">Registrar Exam: <img src="img/ragistrar.png" alt="Registrar"></td>
            </tr>
        </table>

    </div>
</div>
<div class="text-center mt-3">
    <button class="btn btn-primary" onclick="printDiv()">Print</button>
</div>
<br><br><br>
<script>
    function printDiv() {
        var printContents = document.getElementById('printableArea').outerHTML;
        var printWindow = window.open('', '', 'height=600,width=800');
        printWindow.document.write('<html><head><title>Print</title>');
        printWindow.document.write('<link rel="stylesheet" href="path/to/your/bootstrap.css">');
        printWindow.document.write('<style>');
        printWindow.document.write(`
            @media print {
                /* Hide buttons, navbar, and footer */
                .btn, nav, footer {
                    display: none !important;
                }

                /* Fit content within page */
                body, html {
                    width: 100%;
                    margin: 0;
                    padding: 0;
                }

                /* Fix Header Alignment */
                .statement-header {
                    text-align: center;
                    margin-bottom: 10px !important; /* Increase bottom space */
                }

                .statement-header h3 {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                }

                /* Fix Logo Heights */
                .statement-header img {
                    max-height: 90px;
                }

                /* Recognition Section */
                .d-flex {
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    margin-top: 10px !important; /* Increased space between header and contents */
                }

                .text-center p {
                    font-size: 11px;
                    margin: 0;
                }

                /* Increase Space Between Sections */
                .marksheet-wrapper {
                    margin: 0 auto;
                    max-width: 900px;
                    padding: 20px !important; /* Increase Padding */
                }

                /* Increase Space Between Tables */
                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-bottom: 15px !important; /* Add space below each table */
                }

                table, th, td {
                    border: 1px solid black !important;
                    padding: 5px !important; /* Increase cell padding */
                    font-size: 12px; /* Maintain Readability */
                    line-height: 1.4; /* Increase Row Height */
                }

                /* Increase Space Between Marks Section */
                .marks-table {
                    margin-top: 20px !important;
                    margin-bottom: 20px !important;
                }

                /* Increase Summary Table Space */
                .summary-table {
                    margin-top: 25px !important;
                    margin-bottom: 20px !important;
                }

                /* Increase Footer/Signature Space */
                .footer-section {
                    margin-top: 30px !important; /* More space above the signatures */
                }

                /* Prevent Page Breaks in Important Sections */
                .summary-table, .marksheet-wrapper {
                    page-break-inside: avoid;
                }

                /* Adjust Heading Spaces */
                h3, h4, h5, p {
                    margin: 8px 0 !important; /* Increased space between headings */
                    padding: 0 !important;
                }

                /* Ensure Print Consistency */
                * {
                    box-sizing: border-box;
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


<!-- Include Footer -->
<?php include('include/footer.php'); ?>
