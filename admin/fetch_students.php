<?php
session_start();
include_once("include/config.php");

if (!isset($_POST['course_id']) || empty($_POST['course_id'])) {
    echo "<p class='text-danger'>No course selected.</p>";
    exit();
}

$course_id = $_POST['course_id'];
$limit = 100;  // Number of students per page
$page = isset($_POST['page']) ? $_POST['page'] : 1;
$offset = ($page - 1) * $limit;

// Fetch total students for pagination
$totalQuery = mysqli_query($conn, "SELECT COUNT(*) as total FROM students WHERE courseid='$course_id' AND status=1");
$totalStudents = mysqli_fetch_assoc($totalQuery)['total'];
$totalPages = ceil($totalStudents / $limit);

// Fetch students
$studentQuery = mysqli_query($conn, "SELECT * FROM students WHERE courseid='$course_id' AND status=1 LIMIT $limit OFFSET $offset");

if (mysqli_num_rows($studentQuery) > 0) {
    echo '<table class="table table-bordered">
            <thead class="thead-light">
                <tr>
                    <th>Select</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                </tr>
            </thead>
            <tbody>';
    
    while ($student = mysqli_fetch_assoc($studentQuery)) {
        echo "<tr>
                <td><input type='radio' name='student_id' value='{$student['id']}' required></td>
                <td>{$student['name']}</td>
                <td>{$student['email']}</td>
                <td>{$student['phone']}</td>
              </tr>";
    }

    echo '</tbody></table>';

    // Pagination
    if ($totalPages > 1) {
        echo '<nav><ul class="pagination">';
        for ($i = 1; $i <= $totalPages; $i++) {
            echo "<li class='page-item'><a href='#' class='page-link student-pagination' data-page='$i'>$i</a></li>";
        }
        echo '</ul></nav>';
    }
} else {
    echo "<p class='text-danger'>No students found for this course.</p>";
}
?>

<script>
    $(".student-pagination").click(function(e) {
        e.preventDefault();
        let page = $(this).data("page");
        let courseId = $("#course_id").val();

        $.ajax({
            url: "fetch_students.php",
            type: "POST",
            data: { course_id: courseId, page: page },
            success: function(response) {
                $("#studentList").html(response);
            }
        });
    });
</script>
