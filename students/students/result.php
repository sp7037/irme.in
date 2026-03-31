<?php
ob_start();
include_once("include/config.php");
if ($_SESSION['username'] == '') {
    header("location:index.php");
}

$userid = $_SESSION['userid'];
$color = array('danger', 'warning', 'info', 'dark', 'primary', 'success');
$curr = date('Y-m-d H:i:s');
$encodedUrl = str_rot13($_SESSION['username']);
$examtaken = mysqli_fetch_array(mysqli_query($conn, "select * from examtaken where examid='" . $_GET['examid'] . "' AND studentid='" . $userid . "'"));
$ac = mysqli_fetch_array(mysqli_query($conn, "select * from students where id=" . $userid . ""));
$exam = mysqli_fetch_array(mysqli_query($conn, "select * from exam where id=" . $_GET['examid'] . ""));
$quest = mysqli_fetch_array(mysqli_query($conn, "select COUNT(id) as ques from question where examid=" . $_GET['examid'] . ""));
$rescount = mysqli_fetch_array(mysqli_query($conn, "select COUNT(id) as totalattempt from result where examid=" . $_GET['examid'] . " AND userid='" . $userid . "' AND answer!=''"));
$correct = mysqli_fetch_array(mysqli_query($conn, "select COUNT(id) as correctanswer from result where examid=" . $_GET['examid'] . " AND userid='" . $userid . "' AND correct!=''"));
$wrong = mysqli_fetch_array(mysqli_query($conn, "select COUNT(id) as wornganswer from result where examid=" . $_GET['examid'] . " AND userid='" . $userid . "' AND wrong!='' AND answer!=''"));
$not = 100 - $rescount['totalattempt'];
$divide = $exam['marks'] / $quest['ques'];
$bomarks = $correct['correctanswer'] * $divide;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Result</title>

    <!-- Bootstrap CSS -->
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">

    <!-- Custom CSS -->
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
    <!-- Header -->
    <div class="header">
        <img src="img/logo/logo.png" alt="IRME Logo" style="max-height: 50px; margin-right: 10px;">
        <span>Exam Result</span>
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

    <!-- Main Content -->
    <div class="content-wrapper">
        <div class="container-fluid">
            <div class="d-sm-flex align-items-center justify-content-between mb-4">
                <h1 class="h3 mb-0">Welcome To Examination Section</h1>
            </div>

            <form method="POST" name="examform" action="check_exam.php">
                <div class="row">
                    <div class="container mb-5">
                        <h3 class="text-primary text-center">
                            Total Question: <span class="text-dark"><?= $quest['ques']; ?></span>, Total Attempt: <span class="text-dark"><?= $rescount['totalattempt']; ?></span>
                        </h3>
                        <br>
                        <h3 class="text-primary text-center">
                            Correct Answer: <span class="text-success"><?= $correct['correctanswer']; ?></span>, Wrong Answer: <span class="text-danger"><?= $wrong['wornganswer']; ?></span>, Not Attempted: <span class="text-info"><?= $not; ?></span>
                        </h3>
                        <br>
                        <h3 class="text-primary text-center">
                            Total Marks: <span class="text-dark"><?= $exam['marks']; ?></span>, You Obtained: <span class="text-dark"><?= $bomarks; ?></span>
                        </h3>

                        <?php if ($examtaken['summary'] == 1) { ?>
                            <div class="row">
                                <?php
                                $qq = mysqli_query($conn, "select * from result where examid=" . $_GET['examid'] . " AND userid='" . $userid . "'");
                                $no = 1;
                                while ($qdata = mysqli_fetch_assoc($qq)) {
                                    $question = mysqli_fetch_assoc(mysqli_query($conn, "select * from question where id=" . $qdata['questionid'] . ""));
                                ?>
                                    <div class="col-1"></div>
                                    <div class="col-11">
                                        <p class="fw-bold mt-5" style="color: black; font-weight: 600;"><?= $no++; ?>. <?= $question['question'] ?></p>
                                        <div>
                                            <div class="row">
                                                <div class="col-md-11" style="background: #CACACA; border-radius: 4px; margin-bottom: 20px; padding: 6px 15px;">
                                                    <span class="radi" style="color: black;">Your Answer: <?= $qdata['answer'] ?></span>
                                                    <?php if ($qdata['correct'] != '') { ?>
                                                        <span style="color:green">(<?= $qdata['correct']; ?>)</span>
                                                    <?php } ?>
                                                    <?php if ($qdata['wrong'] != '' && $qdata['answer'] != '') { ?>
                                                        <span style="color:red">(<?= $qdata['wrong']; ?>)</span>
                                                    <?php } ?>
                                                    <?php if ($qdata['answer'] == '') { ?>
                                                        <span style="color:blue">(Not Attempted)</span>
                                                    <?php } ?>
                                                </div>
                                                <div class="col-md-11" style="background: #CACACA; border-radius: 4px; margin-bottom: 20px; padding: 6px 15px;">
                                                    <span class="radi" style="color: black;">Answer: <?= $question['answer'] ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php } ?>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <p>&copy; <?= date("Y") ?> IRME. All rights reserved.</p>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
