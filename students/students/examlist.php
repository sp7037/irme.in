<?php
ob_start();
include_once("include/config.php");
if ($_SESSION['username'] == '') {
    header("location:index.php");
}
$userid = $_SESSION['userid'];
$Fetch_course = mysqli_fetch_array(mysqli_query($conn, "SELECT * FROM students WHERE id='" . $userid . "'"));
$courseid = $Fetch_course['courseid'];
$curr = date('Y-m-d H:i:s');
?>

<!-- Include Header -->
<?php include('include/header.php'); ?>

<div class="content-wrapper">
    <div class="container-fluid">
        <div class="d-sm-flex align-items-center justify-content-between mb-4">
            <h1 class="h3 mb-0">Upcoming Exam</h1>
        </div>

        <!-- Upcoming Exam Table -->
        <div class="row">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Upcoming Exam</h5>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="thead-light">
                                    <tr>
                                        <th>S No.</th>
                                        <th>Exam Name</th>
                                        <th>Start Date/Time</th>
                                        <th>Exam Duration</th>
                                        <th>Marks</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $query = mysqli_query($conn, "SELECT * FROM `exam` WHERE status=1 AND courseid='$courseid' AND endtime > '$curr'");
                                    $no = 1;
                                    while ($data = mysqli_fetch_array($query)) {
                                        $examtaken = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM examtaken WHERE studentid='$userid' AND examid='{$data['id']}'"));
                                        $langs = explode(",", $data['stu_assign']);
                                        if (in_array($Fetch_course['id'], $langs)) {
                                    ?>
                                        <tr>
                                            <td><?= $no++; ?></td>
                                            <td><?= $data['examname']; ?></td>
                                            <td><?= date('d-m-Y H:i:s', strtotime($data['examdate'])); ?></td>
                                            <td><?= $data['duration']; ?> Minutes</td>
                                            <td><?= $data['marks']; ?></td>
                                            <td>
                                                <?php if ($examtaken == 1) { ?>
                                                    <a href="#" class="btn btn-danger btn-sm">Already Taken</a>
                                                <?php } else if ($curr >= $data['examdate'] && $curr < $data['endtime']) { ?>
                                                    <a href="exam.php?examid=<?= $data['id']; ?>" class="btn btn-primary btn-sm">Start Exam</a>
                                                <?php } else { ?>
                                                    <a href="#" class="btn btn-success btn-sm">Upcoming</a>
                                                <?php } ?>
                                            </td>
                                        </tr>
                                    <?php } } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Include Footer -->
<?php include('include/footer.php'); ?>
