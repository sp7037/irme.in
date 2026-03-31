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
$ac = mysqli_fetch_array(mysqli_query($conn, "select * from students where id=" . $userid . ""));
$cen = mysqli_fetch_array(mysqli_query($conn, "select * from center where id=" . $ac['centerid'] . ""));
$cou = mysqli_fetch_array(mysqli_query($conn, "select * from course where id=" . $ac['courseid'] . ""));
$exam = mysqli_fetch_array(mysqli_query($conn, "select * from exam where id=" . $_GET['examid'] . ""));
$examtaken = mysqli_num_rows(mysqli_query($conn, "select * from examtaken where studentid='" . $userid . "' AND examid='" . $_GET['examid'] . "'"));

if ($curr < $exam['examdate'] || $curr > $exam['endtime']) { 
    header('location:examlist.php'); 
}
if ($exam['courseid'] != $ac['courseid']) { 
    header('location:examlist.php'); 
}
$langs = explode(",", $exam['stu_assign']);
if (!in_array($ac['id'], $langs)) { 
    header('location:examlist.php'); 
}
if ($examtaken == 1) { 
    header('location:examlist.php'); 
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam</title>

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
    <script language="javascript">
        setInterval(function() { 
            var now = new Date().toLocaleTimeString();
            var end = '<?php echo $exam['endtime']; ?>';
            var diff = new Date(end).getTime() - new Date().getTime();
            var hrs = Math.floor((diff % 86400000) / 3600000);
            var min = Math.floor(((diff % 86400000) % 3600000) / 60000);
            var seconds = ((diff % 60000) / 1000).toFixed(0);
            if (now >= end || (hrs == 0 && min == 0 && seconds == 1)) {
                document.getElementById("formid").submit();
            }
            document.getElementById('left').textContent = hrs + " Hours, " + min + " Minutes, " + seconds + " Seconds";
        }, 1000);
    </script>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <img src="img/logo/logo.png" alt="IRME Logo" style="max-height: 50px; margin-right: 10px;">
        <span>Exam</span>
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
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between" style="background: #1F6AD6;">
                <h6 class="m-0 text-white">Exam Name: <?= $exam['examname']; ?> || Start Time: <?= date('d-m-Y H:i:s', strtotime($exam['examdate'])); ?>
                || End Time: <?= date('d-m-Y H:i:s', strtotime($exam['endtime'])); ?> || Duration: <?= $exam['duration']; ?> || Marks: <?= $exam['marks']; ?></h6>
            </div>

            <form method="POST" name="examform" id="formid" action="check_exam.php">
                <div class="container mb-5">
                    <h3 class="text-primary text-center">Time Left: <span class="text-danger" id="left"></span></h3>
                    <div class="row">
                        <?php
                        $qq = mysqli_query($conn, "select * from question where examid=" . $_GET['examid'] . "");
                        $no = 1;
                        while ($qdata = mysqli_fetch_assoc($qq)) {
                        ?>
                            <div class="col-1"></div>
                            <div class="col-11">
                                <p class="fw-bold mt-5" style="color: black; font-weight: 600;"><?= $no++; ?>. <?= $qdata['question'] ?></p>
                                <div class="row">
                                    <input type="hidden" name="examid" value="<?= $_GET['examid']; ?>">
                                    <input type="hidden" name="ques[]" value="<?= $qdata['id'] ?>">
                                    <div class="col-md-5 mb-3" style="background: #CACACA; border-radius: 4px; padding: 6px 15px;">
                                        <input type="radio" name="<?= $qdata['id'] ?>" value="<?= $qdata['optionone'] ?>">
                                        <span class="radi text-dark"><?= $qdata['optionone'] ?></span>
                                    </div>
                                    <div class="col-md-1"></div>
                                    <div class="col-md-5 mb-3" style="background: #CACACA; border-radius: 4px; padding: 6px 15px;">
                                        <input type="radio" name="<?= $qdata['id'] ?>" value="<?= $qdata['optiontwo'] ?>">
                                        <span class="radi text-dark"><?= $qdata['optiontwo'] ?></span>
                                    </div>
                                    <div class="col-md-1"></div>
                                    <div class="col-md-5 mb-3" style="background: #CACACA; border-radius: 4px; padding: 6px 15px;">
                                        <input type="radio" name="<?= $qdata['id'] ?>" value="<?= $qdata['optionthree'] ?>">
                                        <span class="radi text-dark"><?= $qdata['optionthree'] ?></span>
                                    </div>
                                    <div class="col-md-1"></div>
                                    <div class="col-md-5 mb-3" style="background: #CACACA; border-radius: 4px; padding: 6px 15px;">
                                        <input type="radio" name="<?= $qdata['id'] ?>" value="<?= $qdata['optionfour'] ?>">
                                        <span class="radi text-dark"><?= $qdata['optionfour'] ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                        <div class="col-12">
                            <div class="d-flex justify-content-center">
                                <button type="submit" class="btn btn-primary px-4 py-2 fw-bold" onclick="return confirm('Are you sure you want to complete this exam?');">Submit</button>
                            </div>
                        </div>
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
