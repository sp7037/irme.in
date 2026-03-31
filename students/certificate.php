<?php
ob_start();
include_once("include/config.php");

// Redirect if user not logged in
if ($_SESSION['username'] == '') {
    header("location:index.php");
    exit();
}

$userid = $_SESSION['userid'];
?>

<!-- Include Header -->
<?php include('include/header.php'); ?>

<div class="container mt-5 mb-5">
    <div>
        <!-- Page Title -->
        <h3 class="text-center text-white py-2" style="background:#2F4B82; font-weight: bold;">
            VIEW YOUR CERTIFICATES
        </h3>

        <!-- Certificate Table -->
        <div class="table-responsive">
            <table class="table table-bordered text-center mt-3 shadow-sm" style="background: #fff;">
                <thead class="thead-dark">
                    <tr>
                        <th style="width: 10%;">S.N.</th>
                        <th style="width: 40%;">Course Name</th>
                        <th style="width: 25%;">Certificate Type</th>
                        <th style="width: 25%;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Fetch courses for the logged-in student
                    $query = mysqli_query($conn, "SELECT DISTINCT c.id, c.coursename 
                                                  FROM course c 
                                                  INNER JOIN students s ON c.id = s.courseid
                                                  WHERE s.id = '$userid'
                                                  ORDER BY c.coursename ASC");

                    $no = 1;
                    while ($data = mysqli_fetch_array($query)) {
                        $course_id = $data['id'];

                        // Check if Completion Certificate Exists
                        $completionCertQuery = mysqli_query($conn, "SELECT * FROM certificate 
                                                                    WHERE student_id='$userid' 
                                                                    AND course_id='$course_id' 
                                                                    AND (certificate_type IS NULL OR certificate_type = 'completion')");

                        // Check if Council Certificate Exists
                        $councilCertQuery = mysqli_query($conn, "SELECT * FROM certificate 
                                                                 WHERE student_id='$userid' 
                                                                 AND course_id='$course_id' 
                                                                 AND certificate_type='council'");

                        $hasCompletionCert = mysqli_num_rows($completionCertQuery) > 0;
                        $hasCouncilCert = mysqli_num_rows($councilCertQuery) > 0;
                    ?>
                        <tr>
                            <td class="font-weight-bold"><?= $no++; ?></td>
                            <td class="font-weight-bold text-primary"><?= htmlspecialchars($data['coursename']); ?></td>
                            <td>
                                <span class="badge badge-success">Completion</span>
                            </td>
                            <td>
                                <a href="view_certificate.php?course_id=<?= $course_id; ?>" class="btn btn-primary btn-sm">
                                    <i class="fa fa-eye"></i> View Completion Certificate
                                </a>
                            </td>
                        </tr>

                        <!-- Only Show Council Certificate Row if it Exists -->
                        <?php if ($hasCouncilCert) { ?>
                            <tr>
                                <td class="font-weight-bold"><?= $no++; ?></td>
                                <td class="font-weight-bold text-primary"><?= htmlspecialchars($data['coursename']); ?></td>
                                <td>
                                    <span class="badge badge-info">Council</span>
                                </td>
                                <td>
                                    <a href="view_council_certificate.php?student_id=<?= $userid; ?>&course_id=<?= $course_id; ?>" class="btn btn-info btn-sm">
                                        <i class="fa fa-eye"></i> View Council Certificate
                                    </a>
                                </td>
                            </tr>
                        <?php } ?>

                    <?php } ?>

                    <?php if ($no == 1) { ?>
                        <tr>
                            <td colspan="4" class="text-center text-danger font-weight-bold">No certificates available.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Include Footer -->
<?php 
include('include/footer.php'); 
ob_end_flush(); // Ensure the footer displays correctly
?>
