<?php
include_once("include/config.php");

$course_id = $_POST['course_id'];

$query = mysqli_query($conn, "SELECT * FROM students WHERE courseid='$course_id' ORDER BY name ASC");

echo '<table class="table table-bordered">';
echo '<tr><th>Name</th><th>Enrollment No</th><th>Action</th></tr>';

while ($student = mysqli_fetch_assoc($query)) {
    echo "<tr>
            <td>{$student['name']}</td>
            <td>{$student['username']}</td>
            <td>
                <button class='btn btn-success issue-certificate' data-student-id='{$student['id']}'>Issue Certificate</button>
            </td>
          </tr>";
}
echo '</table>';
?>
