<?php
ob_start();
include_once("include/config.php");

// Redirect if session is not valid
if ($_SESSION['username'] == '') {
    header("location:index.php");
    exit;
}

$userid = $_SESSION['userid'];
$encodedUrl = str_rot13($_SESSION['username']);

// Fetch student data
$ac_query = mysqli_query($conn, "SELECT * FROM students WHERE id = $userid");
$ac = mysqli_fetch_array($ac_query);

// Fetch center data
$cen_query = mysqli_query($conn, "SELECT * FROM center WHERE id = " . $ac['centerid']);
$cen = mysqli_fetch_array($cen_query);

// Fetch course data
$cou_query = mysqli_query($conn, "SELECT * FROM course WHERE id = " . $ac['courseid']);
$cou = mysqli_fetch_array($cou_query);
?>

<!-- Include Header -->
<?php include('include/header.php'); ?>
<!-- ID Card Section -->
<div class="id-card-container d-flex justify-content-center mt-4">
    <div class="id-card">
        <div class="id-card-header text-center">
            <img src="../../images/logo.webp" alt="IRME Logo" width="400" height="108">
            <h5 class="mt-5">ID Card</h5>
        </div>
        <div class="id-card-details d-flex justify-content-between align-items-center">
            <div>
                <p><strong>Reg. No.:</strong> <?= $ac['username']; ?></p>
                <p><strong>Name:</strong> <?= $ac['name']; ?></p>
                <p><strong>DOB:</strong> <?= date('d-m-Y', strtotime($ac['age'])); ?></p>
                <p><strong>Course:</strong> <?= $cou['coursename']; ?></p>
                <p><strong>Center:</strong> <?= $cen['traningpartner']; ?></p>
                <p><strong>Session:</strong> <?= $ac['session'] ? $ac['session'] : date('Y', strtotime($ac['created'])); ?></p>
                <p class="status <?= $ac['status'] ? 'active' : 'inactive'; ?>">
                    <strong>Status:</strong> <?= $ac['status'] ? 'Active' : 'Not Active'; ?>
                </p>
            </div>
            <div class="photo-container">
                <img src="../simg/header/<?= $ac['photo']; ?>" alt="Student Photo" class="student-photo">
            </div>
        </div>
        <div class="id-card-footer text-right">
            <img src="images/auth.jpeg" alt="Auth Seal & Sign" height="80">
            <p>Auth Seal & Sign</p>
        </div>
    </div>
</div>

<!-- Print Button -->
<?php if ($ac['status'] == '1') { ?>
    <div class="text-center mt-4">
        <button class="btn btn-primary" onclick="window.print();">Print</button>
    </div>
<?php } ?>
<br><br><br>
<!-- Include Footer -->
<?php include('include/footer.php'); ?>

<style>
    .id-card-container {
        display: flex;
        justify-content: center;
        margin-top: 20px;
    }
    .id-card {
        position: relative;
        border: 1px solid #1B6CD5;
        width: 540px;
        padding: 20px;
        background-color: #fff;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    }
    .id-card-header {
        text-align: center;
        margin-bottom: 20px;
    }
    .id-card-header img {
        width: 400px;
        height: auto;
    }
    .id-card-details {
        display: flex;
        justify-content: space-between;
        align-items: center;
        position: relative;
    }
.photo-container {
    position: relative;
    width: 180px; /* Increased width */
    height: 240px; /* Increased height */
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border-radius: 5px;
    background-color: #fff;
}

.student-photo {
    width: 100%;
    height: 100%;
    object-fit: contain; /* Ensures full visibility without cropping */
    border: 0px solid #ddd;
    border-radius: 0px;
    
    transform: scale(1.3); /* Further enlarges the photo */
}


    .id-card-footer {
        text-align: right;
        margin-top: 20px;
    }
    .id-card-footer img {
        height: 80px;
        width: auto;
    }
    .status {
        font-weight: bold;
    }
    .status.active {
        color: green;
    }
    .status.inactive {
        color: red;
    }
</style>
