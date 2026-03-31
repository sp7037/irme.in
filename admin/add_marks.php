<?php
include("include/config.php");
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['aid']) || empty($_SESSION['aid']) || !isset($_SESSION['type']) || empty($_SESSION['type'])) {
    header("location:index.php");
    exit();
}

$successMsg = "";
$errorMsg = "";

// Fetch Courses
$courseQuery = mysqli_query($conn, "SELECT * FROM course WHERE status=1");

// Handle Form Submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $student_id = mysqli_real_escape_string($conn, $_POST['student_id']);
    $course_id = mysqli_real_escape_string($conn, $_POST['course_id']);
    $exam_year = mysqli_real_escape_string($conn, $_POST['exam_year']);
    $exam_session = mysqli_real_escape_string($conn, $_POST['exam_session']);
    $subjects = $_POST['subject'];
    $marks_obtained = $_POST['marks_obtained'];
    $max_marks = $_POST['max_marks'];

    if (!empty($student_id) && !empty($course_id) && !empty($exam_year) && !empty($exam_session)) {
        
        // ✅ Step 1: Check if marksheet exists for the student & course
        $marksheetQuery = "SELECT id FROM marksheet WHERE stu_id='$student_id' AND courseid='$course_id'";
        $result = mysqli_query($conn, $marksheetQuery);
        
        if ($result && mysqli_num_rows($result) > 0) {
            $marksheetRow = mysqli_fetch_assoc($result);
            $marksheet_id = $marksheetRow['id']; // Use existing marksheet
        } else {
            // ✅ Step 2: If no marksheet exists, create one
            $insertMarksheet = "INSERT INTO marksheet (stu_id, courseid, years, session, status, date) 
                                VALUES ('$student_id', '$course_id', '$exam_year', '$exam_session', '1', NOW())";
            if (mysqli_query($conn, $insertMarksheet)) {
                $marksheet_id = mysqli_insert_id($conn); // Get new marksheet ID
            } else {
                $errorMsg = "Error creating marksheet: " . mysqli_error($conn);
                exit();
            }
        }

        // ✅ Step 3: Insert Marks
        $allInserted = true;
        foreach ($subjects as $index => $subject) {
            $subject = mysqli_real_escape_string($conn, $subject);
            $marks = mysqli_real_escape_string($conn, $marks_obtained[$index]);
            $max = mysqli_real_escape_string($conn, $max_marks[$index]);

            $insertQuery = "INSERT INTO manual_marks_entry 
                            (marksheet_id, student_id, course_id, subject_name, marks_obtained, max_marks, exam_year, exam_session) 
                            VALUES ('$marksheet_id', '$student_id', '$course_id', '$subject', '$marks', '$max', '$exam_year', '$exam_session')";

            if (!mysqli_query($conn, $insertQuery)) {
                $allInserted = false;
                $errorMsg .= "MySQL Error: " . mysqli_error($conn) . "<br>";
                break;
            }
        }

        if ($allInserted) {
            $successMsg = "Marks entered successfully!";
        } else {
            $errorMsg .= "Failed to insert marks. Check errors above.";
        }
    } else {
        $errorMsg = "All fields are required!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student Marks</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<?php
$sidebar = __DIR__ . "/partials/admin_sidebar.php";
if (!file_exists($sidebar)) {
    die("Sidebar missing: " . $sidebar);
}
include_once($sidebar);
?>  
<div class="content mt-3">
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-2"></div> <!-- Empty Space -->

            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header"><strong>Add Marks</strong></div>

                    <div class="card-body">
                        <?php if (!empty($successMsg)): ?>
                            <div class="alert alert-success"><?= $successMsg ?></div>
                        <?php elseif (!empty($errorMsg)): ?>
                            <div class="alert alert-danger"><?= $errorMsg ?></div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="form-group">
                                <label for="course_id">Select Course:</label>
                                <select class="form-control" name="course_id" id="course_id" required>
                                    <option value="">Select Course</option>
                                    <?php while ($course = mysqli_fetch_assoc($courseQuery)) { ?>
                                        <option value="<?= $course['id']; ?>"><?= $course['coursename']; ?></option>
                                    <?php } ?>
                                </select>
                            </div>

                            <h5>Select Student</h5>
                            <div id="studentList">
                                <p>Select a course to load students...</p>
                            </div>

                            <!-- Exam Year & Session -->
                            <div class="form-group">
                                <label for="exam_year">Exam Year:</label>
                                <input type="text" class="form-control" name="exam_year" required>
                            </div>

                            <div class="form-group">
                                <label for="exam_session">Exam Session:</label>
                                <input type="text" class="form-control" name="exam_session" required>
                            </div>

                            <h5>Enter Subject-wise Marks</h5>
                            <div id="subjects">
                                <div class="subject-entry d-flex">
                                    <input type="text" class="form-control" name="subject[]" placeholder="Subject Name" required>
                                    <input type="number" class="form-control mx-2" name="marks_obtained[]" placeholder="Marks Obtained" required>
                                    <input type="number" class="form-control" name="max_marks[]" placeholder="Max Marks" required>
                                    <span class="remove-btn">&times;</span>
                                </div>
                            </div>

                            <button type="button" class="btn btn-secondary mt-2" onclick="addSubject()">Add More Subjects</button>
                            <button type="submit" class="btn btn-primary mt-3">Save Marks</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-2"></div> <!-- Empty Space -->
        </div>
    </div>
</div>
<script>
    $(document).ready(function() {
        $("#course_id").change(function() {
            let courseId = $(this).val();
            if (courseId) {
                $.ajax({
                    url: "fetch_students.php",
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
    });

    function addSubject() {
        let subjectEntry = `<div class="subject-entry d-flex">
                                <input type="text" class="form-control" name="subject[]" placeholder="Subject Name" required>
                                <input type="number" class="form-control mx-2" name="marks_obtained[]" placeholder="Marks Obtained" required>
                                <input type="number" class="form-control" name="max_marks[]" placeholder="Max Marks" required>
                                <span class="remove-btn">&times;</span>
                            </div>`;
        $("#subjects").append(subjectEntry);
    }
</script>
<!-- Existing Marks Table -->
<div class="card mt-4">
    <div class="card-header"><strong>Existing Marks</strong></div>
    <div class="card-body">
        <div id="existingMarks">
            <p>Select a course and student to view existing marks...</p>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Load students when course is selected
    $("#course_id").change(function() {
        let courseId = $(this).val();
        if (courseId) {
            $.ajax({
                url: "fetch_students.php",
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

    // Fetch marks when student is selected (Radio button click event)
    $(document).on("change", "input[name='student_id']", function() {
        let studentId = $(this).val();
        let courseId = $("#course_id").val();

        if (studentId && courseId) {
            $.ajax({
                url: "fetch_existing_marks.php",
                type: "POST",
                data: { course_id: courseId, student_id: studentId },
                success: function(response) {
                    $("#existingMarks").html(response);
                }
            });
        }
    });

    // Delete Marks Entry
    $(document).on("click", ".delete-mark", function() {
        let markId = $(this).data("id");
        let row = $(this).closest("tr");

        if (confirm("Are you sure you want to delete this mark entry?")) {
            $.ajax({
                url: "delete_marks.php",
                type: "POST",
                data: { id: markId },
                success: function(response) {
                    if (response.trim() == "success") {
                        row.fadeOut("slow", function() { $(this).remove(); });
                    } else {
                        alert("Error deleting entry!");
                    }
                }
            });
        }
    });
});
</script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>
<script src="assets/admin.js"></script>
</body>
</html>
