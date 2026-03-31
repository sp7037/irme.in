<?php
ob_start();
include_once("include/config.php");
if ($_SESSION['username'] == '') {
    header("location:index.php");
}
$userid = $_SESSION['userid'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IRME Marksheet</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <?php include('include/header.php'); ?>
    <style>
        /* ... (Existing styles from dashboard.php) */
    </style>
</head>
<body>
 
    <div class="container mt-5 mb-5">
        <div>
            <table class="table table-bordered text-center mt-3">
                <thead class="thead-light">
                    <tr>
                        <th>S.N.</th>
                        <th>Course Name</th>
                        <th>Year</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Fetch created marksheets for the logged-in student
                    $query = mysqli_query($conn, "SELECT mm.marksheet_id, mm.exam_year, c.coursename 
                                                    FROM manual_marks_entry mm 
                                                    INNER JOIN marksheet m ON mm.marksheet_id = m.id
                                                    INNER JOIN course c ON m.courseid = c.id
                                                    WHERE mm.student_id='$userid' 
                                                    GROUP BY mm.marksheet_id, mm.exam_year, c.coursename
                                                    ORDER BY mm.exam_year ASC");

                    $no = 1;
                    while ($data = mysqli_fetch_array($query)) { ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><?= htmlspecialchars($data['coursename']); ?></td>
                            <td> <?= htmlspecialchars($data['exam_year']); ?></td>
                            <td>
                                <a href="view_marksheet.php?marksheet_id=<?= $data['marksheet_id']; ?>&year=<?= $data['exam_year']; ?>" 
                                   class="btn btn-primary btn-sm">
                                    View Marksheet
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                    <?php if ($no == 1) { ?>
                        <tr><td colspan="4" class="text-center text-danger">No marksheets available.</td></tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php include('include/footer.php'); ?>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>