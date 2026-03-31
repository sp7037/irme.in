<?php
include("include/config.php");

if (isset($_POST['course_id']) && isset($_POST['student_id'])) {
    $course_id = mysqli_real_escape_string($conn, $_POST['course_id']);
    $student_id = mysqli_real_escape_string($conn, $_POST['student_id']);

    $query = "SELECT * FROM manual_marks_entry WHERE course_id='$course_id' AND student_id='$student_id' ORDER BY exam_year, subject_name";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) > 0) {
        echo '<div class="table-responsive">
                <table class="table table-bordered text-center">
                    <thead class="thead-light">
                        <tr>
                            <th>S.N.</th>
                            <th>Subject</th>
                            <th>Max Marks</th>
                            <th>Marks Obtained</th>
                            <th>Year</th>
                            <th>Session</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>';

        $sn = 1;
        while ($row = mysqli_fetch_assoc($result)) {
            echo "<tr>
                    <td>{$sn}</td>
                    <td>{$row['subject_name']}</td>
                    <td>{$row['max_marks']}</td>
                    <td>{$row['marks_obtained']}</td>
                    <td>{$row['exam_year']}</td>
                    <td>{$row['exam_session']}</td>
                    <td>
                        <button class='btn btn-danger btn-sm delete-mark' data-id='{$row['id']}'>
                            Delete
                        </button>
                    </td>
                </tr>";
            $sn++;
        }

        echo '    </tbody>
                </table>
              </div>';
    } else {
        echo "<p class='text-danger text-center'>No marks found for this student and course.</p>";
    }
}
?>
