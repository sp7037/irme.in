<?php
session_start();
ob_start();
include_once("include/config.php");

// Check if Admin is logged in
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header("location:index.php");
    exit();
}

// Function to generate unique numbers
function generateUniqueNumber($prefix, $length = 6) {
    return $prefix . str_pad(mt_rand(1, 999999), $length, '0', STR_PAD_LEFT);
}

$successMsg = "";
$errorMsg = "";

// Fetch Courses
$courseQuery = mysqli_query($conn, "SELECT * FROM course WHERE status=1");

// Handle Certificate Generation
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['generate_certificate'])) {
    $student_id = mysqli_real_escape_string($conn, $_POST['student_id']);
    $course_id = mysqli_real_escape_string($conn, $_POST['course_id']);
    $issue_date = mysqli_real_escape_string($conn, $_POST['issue_date']);
    $validity_date = mysqli_real_escape_string($conn, $_POST['validity_date']);

    // Generate unique Council Reg. No. and Serial No.
    $council_reg_no = generateUniqueNumber("IRME");
    $certificate_serial_no = generateUniqueNumber("CERT");

    // Check if the certificate already exists
    $checkCert = mysqli_query($conn, "SELECT * FROM certificate WHERE student_id='$student_id' AND course_id='$course_id' AND certificate_type='council'");
    
    if (mysqli_num_rows($checkCert) > 0) {
        $errorMsg = "Council Certificate already exists for this student.";
    } else {
        // Insert new Council Certificate
        $insertQuery = "INSERT INTO certificate (student_id, course_id, session, duration, issue_date, certificate_type, council_reg_no, certificate_serial_no, validity_date) 
                        VALUES ('$student_id', '$course_id', '', '', '$issue_date', 'council', '$council_reg_no', '$certificate_serial_no', '$validity_date')";

        if (mysqli_query($conn, $insertQuery)) {
            $successMsg = "Council Certificate generated successfully!";
        } else {
            $errorMsg = "Error generating certificate: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Council Certificate</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .content-wrapper { padding: 20px; }
        .student-list { max-height: 300px; overflow-y: auto; }
        .hidden { display: none; }
    </style>
</head>
<body>

<!-- Include Header -->
<?php include('include/header.php'); ?>

<div class="content-wrapper">
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Generate Council Certificate</h5>

                <!-- Success/Error Messages -->
                <?php if (!empty($successMsg)): ?>
                    <div class="alert alert-success"><?= $successMsg ?></div>
                <?php elseif (!empty($errorMsg)): ?>
                    <div class="alert alert-danger"><?= $errorMsg ?></div>
                <?php endif; ?>

                <!-- Select Course -->
                <div class="form-group">
                    <label for="course_id">Select Course:</label>
                    <select class="form-control" name="course_id" id="course_id" required>
                        <option value="">Select Course</option>
                        <?php while ($course = mysqli_fetch_assoc($courseQuery)) { ?>
                            <option value="<?= $course['id']; ?>"><?= $course['coursename']; ?></option>
                        <?php } ?>
                    </select>
                </div>

                <!-- Student List -->
                <h5>Select Student</h5>
                <div id="studentList" class="student-list">
                    <p>Select a course to load students...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Include Footer -->
<?php include('include/footer.php'); ?>

<!-- jQuery & Bootstrap JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

<script>
$(document).ready(function() {
    // Load students when course is selected
    $("#course_id").change(function() {
        let courseId = $(this).val();
        
        if (courseId) {
            $.ajax({
                url: "fetch_council_students.php", // ✅ Updated file
                type: "POST",
                data: { course_id: courseId },
                success: function(response) {
                    $("#studentList").html(response);
                }
            });
        } else {
            $("#studentList").html("<p>Select a course to load students...</p>");
        }
    });

    // Handle Generate Certificate button click
    $(document).on("click", ".generate-certificate", function() {
        let studentId = $(this).data("student-id");
        let courseId = $("#course_id").val();

        if (confirm("Are you sure you want to generate a Council Certificate for this student?")) {
            $.post("generate_council_certificate_action.php", 
                { student_id: studentId, course_id: courseId },
                function(response) {
                    alert(response.message);
                    location.reload();
                }, "json"
            );
        }
    });
});
</script>


</body>
</html>
