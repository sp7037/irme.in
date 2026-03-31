<?php
include_once("include/config.php");

// Ensure a course ID is received
if (!isset($_POST['course_id']) || empty($_POST['course_id'])) {
    echo "<p class='text-danger'>Invalid request.</p>";
    exit();
}

$course_id = mysqli_real_escape_string($conn, $_POST['course_id']);
$studentsQuery = mysqli_query($conn, "SELECT * FROM students WHERE courseid='$course_id'");

if (mysqli_num_rows($studentsQuery) > 0) {
    echo "<table class='table table-bordered'>";
    echo "<tr><th>Name</th><th>Enrollment No.</th><th>Actions</th></tr>";

    while ($student = mysqli_fetch_assoc($studentsQuery)) {
        $student_id = $student['id'];

        // Check if certificate already exists
        $certCheck = mysqli_query($conn, "SELECT * FROM certificate WHERE student_id='$student_id' AND course_id='$course_id' AND certificate_type='council'");
        $hasCertificate = mysqli_num_rows($certCheck) > 0;

        echo "<tr>";
        echo "<td>" . htmlspecialchars($student['name']) . "</td>";
        echo "<td>" . htmlspecialchars($student['username']) . "</td>";
        
        echo "<td>";
        if ($hasCertificate) {
            echo "<a href='council_certificate.php?student_id={$student_id}&course_id={$course_id}' class='btn btn-primary btn-sm'>View Certificate</a>";
        } else {
            echo "<button class='btn btn-success btn-sm generate-certificate' data-student-id='{$student_id}'>Generate Certificate</button>";
        }
        echo "</td>";
        echo "</tr>";
    }

    echo "</table>";
} else {
    echo "<p class='text-danger'>No students found for this course.</p>";
}
?>
