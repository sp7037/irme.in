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
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Given Exam</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 0;
        }
        .header {
            background-color: #1F6AD6;
            color: #fff;
            padding: 10px;
            text-align: center;
        }
        .navbar {
            background-color: #2C95B1;
        }
        .navbar .nav-link {
            color: #fff;
            margin-right: 15px;
            transition: color 0.3s;
        }
        .navbar .nav-link:hover {
            color: #d1d1d1;
        }
        .content-wrapper {
            padding: 20px;
        }
        .card {
            margin-bottom: 20px;
        }
        footer {
            background-color: #1F6AD6;
            color: #fff;
            text-align: center;
            padding: 10px;
            position: fixed;
            width: 100%;
            bottom: 0;
        }
    </style>
</head>

<body>
    <div class="header">
        <img src="img/logo/logo.png" alt="IRME Logo" style="max-height: 50px; margin-right: 10px;">
        <span>IRME Given Exam</span>
    </div>

    <!-- Horizontal Navigation Menu -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mx-auto">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="marksheet.php">Marksheet</a></li>
                <li class="nav-item"><a class="nav-link" href="certificate.php">Certificate</a></li>
                <li class="nav-item"><a class="nav-link" href="examlist.php">Exam</a></li>
                <li class="nav-item"><a class="nav-link" href="examtaken.php">Results</a></li>
                <li class="nav-item"><a class="nav-link" href="id_card.php">ID Card</a></li>
                <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="content-wrapper">
        <div class="container-fluid">
            <div class="d-sm-flex align-items-center justify-content-between mb-4">
                <h1 class="h3 mb-0">Given Exam</h1>
            </div>

            <!-- Exam Table -->
            <div class="row">
                <div class="col-lg-12">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Given Exam</h5>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>S No.</th>
                                            <th>Exam Name</th>
                                            <th>Exam Duration</th>
                                            <th>Marks</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $query = mysqli_query($conn, "SELECT * FROM `examtaken` WHERE studentid='$userid' ORDER BY id DESC");
                                        $no = 1;
                                        while ($data = mysqli_fetch_Array($query)) {
                                            $pac = mysqli_fetch_array(mysqli_query($conn, "SELECT * FROM exam WHERE id=" . $data['examid']));
                                        ?>
                                            <tr>
                                                <td><?= $no++; ?></td>
                                                <td><?= $pac['examname']; ?></td>
                                                <td><?= $pac['duration']; ?> Minutes</td>
                                                <td><?= $pac['marks']; ?></td>
                                                <td>
                                                    <?php if ($data['allow'] == 1) { ?>
                                                        <a href="result.php?examid=<?= $data['examid']; ?>" class="btn btn-success btn-sm">Result</a>
                                                    <?php } else { ?>
                                                        <a href="#" class="btn btn-primary btn-sm">Wait...</a>
                                                    <?php } ?>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <p>&copy; <?= date("Y") ?> IRME. All rights reserved.</p>
    </footer>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>

</html>
