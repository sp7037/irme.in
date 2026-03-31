<?php
// header.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IRME Dashboard</title>
    <!-- Bootstrap CSS -->
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
        }
        .header {
            background-color: #ffffff; /* White background */
            padding: 10px;
            text-align: center;
        }
        .header img {
            max-height: 150px;
            margin-right: 10px;
            width: 300px; /* Set logo width */
        }
        .navbar {
            background-color: #006699;
        }
        .navbar .nav-link {
            color: #F5F5F5 !important; /* Force the color to white */
            margin-right: 15px;
            transition: color 0.3s;
        }
        .navbar .nav-link:hover {
            color: #d1d1d1;
        }
    .marksheet-wrapper {
    border: 10px solid #3F3F90;
    border-radius: 12px;
    padding: 20px;
    background-color: #fff;
}

.statement-header h3 {
    font-weight: 900; /* Bold IRME Title */
    color: #3F3F90;
    font-size: 28px;
}

.d-flex img {
    max-height: 100px;
}

.d-flex div.text-center p {
    margin: 0;
    font-weight: 500; /* Ensure consistent font weight */
}

 }
.table-bordered th, .table-bordered td {
            vertical-align: middle;
}
 .certificate-wrapper {
    max-width: 800px; /* Reduce width */
    margin: auto;
    padding: 30px; /* Adjust padding for better alignment */
    border: 6px solid #3F3F90; /* Slightly thinner border */
    border-radius: 10px;
    background-color: #fff;
    font-family: 'Times New Roman', serif;
}

.certificate-header {
    text-align: center;
    margin-bottom: 15px;
}

.certificate-header img {
    max-height: 90px; /* Slightly reduce size */
    margin: 0 15px;
}

.certificate-title {
    font-size: 38px; /* Adjust font size */
    color: #3F3F90;
    font-weight: bold;
    text-transform: uppercase;
    font-family: 'Baskerville', serif;
    margin-bottom: 10px;
}

.certificate-body {
    text-align: center;
    margin-top: 20px; /* Reduce top margin */
    font-size: 20px;
    line-height: 1.5; /* Adjust line height for balance */
}

.certificate-footer {
    display: flex;
    justify-content: center; /* Center items */
    align-items: center;
    gap: 20px; /* Add spacing between items */
    margin-top: 40px;
}

.qr-code img {
    max-height: 100px;
    margin: 0 auto;
}

.signature,
.seal,
.qr-code {
    flex: 1;
    text-align: center;
}


.instructions {
    margin-top: 30px; /* Adjust spacing */
    padding: 15px; /* Reduce padding */
    background-color: #f9f9f9;
    border: 1px solid #ddd; /* Add subtle border */
    border-radius: 5px;
    font-family: 'Palatino Linotype', serif;
    font-size: 16px; /* Adjust font size */
}

    </style>
</head>
<body>
    <!-- Header with Logo and Institute Name -->
    <div class="header">
        <img src="img/logo/Logo_new.png" alt="IRME Logo">
    </div>

    <!-- Horizontal Navigation Menu -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav mx-auto">
            <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>

            <?php
            // Ensure session is set
            if (isset($_SESSION['userid'])) {
                $userid = $_SESSION['userid'];

                // Fetch Student Course ID
                $studentQuery = mysqli_query($conn, "SELECT courseid FROM students WHERE id='$userid'");
                $student = mysqli_fetch_assoc($studentQuery);

                // Determine Marksheet Page (If BAMS (AM) course -> marksheet.php, otherwise marksheet-old.php)
                $marksheet_page = (isset($student['courseid']) && $student['courseid'] == 9) ? "marksheet.php" : "my_marksheets.php";
            } else {
                // Default case if session is not set
                $marksheet_page = "marksheet-old.php";
            }
            ?>

            <li class="nav-item"><a class="nav-link" href="<?= $marksheet_page; ?>">Marksheet</a></li>
            <li class="nav-item"><a class="nav-link" href="my_certificates.php">Certificates</a></li>
            <li class="nav-item"><a class="nav-link" href="examlist.php">Exam</a></li>
            <li class="nav-item"><a class="nav-link" href="id_card.php">ID Card</a></li>
            <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
        </ul>
    </div>
</nav>


