<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include required configurations and PHPMailer library
require('include/config.php');
require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (isset($_POST['submit'])) {
    // Initialize variables and process form data
    $upload = $_FILES['photo']['name'];
    $ext = pathinfo($upload, PATHINFO_EXTENSION);
    $file = basename($upload, "." . $ext);
    $file = date('m-d-Y_H:i:s') . '_' . md5($file);
    $imagename = $file . "." . $ext;
    $uploadTmp = $_FILES['photo']['tmp_name'];
    $dest = "simg/header/" . $imagename;

    // Repeat for other images (image1, image2, image3, image4...)
    $upload1 = $_FILES['image']['name'];
    $ext1 = pathinfo($upload1, PATHINFO_EXTENSION);
    $file1 = basename($upload1, "." . $ext1);
    $file1 = date('y-d-m_H:i:s') . '_' . md5($file1);
    $imagename1 = $file1 . "." . $ext1;
    $uploadTmp1 = $_FILES['image']['tmp_name'];
    $dest1 = "simg/image1/" . $imagename1;


    // Image 2
    $upload2 = $_FILES['image1']['name'];
    if (!empty($upload2)) {
    $ext2 = pathinfo($upload2, PATHINFO_EXTENSION);
    $file2 = basename($upload2, "." . $ext2);
    $file2 = date('y-d-m') . '_' . md5($file2);
    $imagename2 = $file2 . "." . $ext2;
    $uploadTmp2 = $_FILES['image1']['tmp_name'];
    $dest2 = "simg/image2/" . $imagename2;
    } else {
    $imagename2 = ''; // Initialize to an empty string if no image is uploaded
    }

    // Image 3
    $upload3 = $_FILES['image2']['name'];
    if (!empty($upload3)) {
    $ext3 = pathinfo($upload3, PATHINFO_EXTENSION);
    $file3 = basename($upload3, "." . $ext3);
    $file3 = date('y-m-d') . '_' . md5($file3);
    $imagename3 = $file3 . "." . $ext3;
    $uploadTmp3 = $_FILES['image2']['tmp_name'];
    $dest3 = "simg/image3/" . $imagename3;
    } else {
    $imagename3 = ''; // Initialize to an empty string if no image is uploaded
    }

    // Image 4
    $upload4 = $_FILES['image3']['name'];
    if (!empty($upload4)) {
    $ext4 = pathinfo($upload4, PATHINFO_EXTENSION);
    $file4 = basename($upload4, "." . $ext4);
    $file4 = date('y-m-d_H:i:s') . '_' . md5($file4);
    $imagename4 = $file4 . "." . $ext4;
    $uploadTmp4 = $_FILES['image3']['tmp_name'];
    $dest4 = "simg/image4/" . $imagename4;
    } else {
    $imagename4 = ''; // Initialize to an empty string if no image is uploaded
    }

    // Capture and sanitize form inputs
    $centerid = $_POST['centerid'];
    $courseid = $_POST['courseid'];
    $name = trim($_POST['name']);
    $fathername = trim($_POST['fathername']);
    $age = trim($_POST['age']);
    $mobile = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $gender = trim($_POST['gender']);
    $qualification = trim($_POST['qualification']);
    $address = trim($_POST['address']);
    $pan = trim($_POST['pan']);
    
    // Retrieve the course name using courseid
    $course_query = mysqli_query($conn, "SELECT coursename FROM course WHERE id='$courseid'");
    $course_data = mysqli_fetch_array($course_query);
    $course = $course_data['coursename']; // Assign the course name

    // Check if the student is already registered
    $check_query = mysqli_query($conn, "SELECT * FROM students WHERE name='$name' AND fathername='$fathername' AND age='$age' AND phone='$mobile' AND email='$email'");

    if (mysqli_num_rows($check_query) > 0) {
        // Student exists, check if they are registering for a new course
        $existing_data = mysqli_fetch_array($check_query);
        $existing_course_query = mysqli_query($conn, "SELECT * FROM students WHERE name='$name' AND fathername='$fathername' AND phone='$mobile' AND email='$email' AND courseid='$courseid'");
        
        if (mysqli_num_rows($existing_course_query) > 0) {
            echo '<script>alert("You have already submitted a form for this course.");</script>';
        } else {
            // User is registering for a new course; use existing registration number and password
            $username = $existing_data['username'];
            $password = $existing_data['password'];

            $query = mysqli_query($conn, "INSERT INTO students SET centerid='$centerid', courseid='$courseid', username='$username', name='$name', fathername='$fathername', phone='$mobile',
                email='$email', age='$age', gender='$gender', qualification='$qualification', address='$address', pan=" . (empty($pan) ? "NULL" : "'$pan'") . ", photo='$imagename', image='$imagename1', 
                image1='$imagename2', image2='$imagename3', image3='$imagename4', password='$password', created=NOW()");

            if ($query) {
                sendEmail($email, $name, $username, $password, $course);
                echo '<script>alert("Your form has been submitted successfully. An email has been sent with your details.");</script>';
            }
        }
    } else {
        // Register new student
        $username = 'IRME' . rand(12346789, 345214586);
        $password = rand(100000, 100000000);

        $query = mysqli_query($conn, "INSERT INTO students SET centerid='$centerid', courseid='$courseid', username='$username', name='$name', fathername='$fathername', phone='$mobile',
            email='$email', age='$age', gender='$gender', qualification='$qualification', address='$address', pan=" . (empty($pan) ? "NULL" : "'$pan'") . ", photo='$imagename', image='$imagename1', 
            image1='$imagename2', image2='$imagename3', image3='$imagename4', password='$password', created=NOW()");

        if ($query) {
            sendEmail($email, $name, $username, $password, $course);
            echo '<script>alert("Your form has been submitted successfully. An email has been sent with your details.");</script>';
        }
    }
}
  // Function to send email using PHPMailer
function sendEmail($email, $name, $username, $password, $course) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'srworld.dev2024@gmail.com';
        $mail->Password = 'wyay iwgv efqn eodo'; 
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('srworld.dev2024@gmail.com', 'Student Registration');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = "Student Registration Confirmation IRME";
        $message = "<html><body>
        <div style='width:550px;'>
            <div style='background-color:#6CC091; color:#fff; padding:10px; font-weight:bold;'>Confirmation Email From IRME!</div>
            <div style='background-color:#fff; padding:22px;'>
                <p>Dear Mr. $name,</p>
                <p>Thank you for choosing IRME Institute! We hope you are doing well.</p>
                <p>Congratulations! Your registration with IRME Institute is successful.</p>
                <p>Your Registration No is: <strong>$username</strong></p>
                <p>Your Password is: <strong>$password</strong></p>
                <p>Course Name: <strong>$course</strong></p>
                <p>We are delighted to have you join us and look forward to supporting your academic journey.</p>
                <p>You can log in using this link: <a href='https://irme.in/students/index.php'>IRME Institute Student's Login</a></p>
                <br><br>
                <p>Regards,<br>
                Dr. Adil<br>
                Director and Controller of Admissions<br>
                IRME Institute<br>
                GreenCity, Deoband, Saharanpur,<br>
                Uttar Pradesh-247554<br>
                Contact No: +91 79827 62202<br>
                Email: admissions@irme.in</p>
            </div>
        </div>
        </body></html>";

        $mail->Body = $message;
        $mail->send();
    } catch (Exception $e) {
        echo '<script>alert("Message could not be sent. Mailer Error: ' . $mail->ErrorInfo . '");</script>';
    }
}
?>
  
<body>
     <?php include('include/head.php'); ?>
    <?php include('include/header.php'); ?>
    <section id="page-banner" class="pt-105 pb-130 bg_cover" data-overlay="8" style="background-image: url(images/page-banner-6.jpg)">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="page-banner-cont">
                        <h2>Student Registration</h2>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="#">Home</a></li>
                                <li class="breadcrumb-item active" aria-current="page">Students Registration</li>
                            </ol>
                        </nav>
                    </div>
                            </ol>
                        </nav>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="contact-page" class="pt-90 pb-120 gray-bg">
        <div class="container">
            <div class="row">
                <div class="col-lg-1">
                    </div>
                <div class="col-lg-10">
                    <div class="contact-from mt-30">
                        <div class="section-title">
                            <h5>Student Registration</h5>
                        </div> <!-- section title -->
                        <div class="main-form pt-45">
                            <form method="post"  data-toggle="validator" enctype="multipart/form-data">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="singel-form form-group">
                                            <lable style="color:red;">*</lable>
                                            <input name="name" type="text" placeholder="Enter Name" data-error="Students Name is required." required="required">
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form -->
                                    </div>
                                    
                                    
                                      <div class="col-md-6">
                                        <div class="singel-form form-group">
                                            <lable style="color:red;"></lable>
                                            <input name="pan" type="text" placeholder="Enter Pancard" data-error="Pancard is required.">
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form -->
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="singel-form form-group">
                                            <lable style="color:red;">*</lable>
                                            <input name="fathername" type="text" placeholder="Enter Father name" data-error="Father Name is required." required="required">
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form -->
                                    </div>
                                    
                                    
                                      <div class="col-md-6">
                                        <div class="singel-form form-group">
                                            <lable style="color:red;">*</lable>
                                           <select name="centerid" class="form-control">
                                        <option>Select Center</option> 
                                        <?php 
                                        $center=mysqli_query($conn,"select * from center where status=1 order by traningpartner");
                                        while($fetch_data=mysqli_fetch_array($center))
                                        {
                                        ?>
                                       
                                        <option value="<?=$fetch_data['id']?>"><?=$fetch_data['traningpartner']?></option>
                                        <?php } ?>
                                           </select>
                                        </div> <!-- singel form -->
                                    </div>
                                    
                                       <div class="col-md-6">
                                        <div class="singel-form form-group">
                                            <lable style="color:red;">*</lable>
                                           <select name="courseid" class="form-control">
                                        <option>Select Course</option> 
                                         <?php 
                                        $course=mysqli_query($conn,"select * from course where status=1 order by coursename");
                                        while($fetch=mysqli_fetch_array($course))
                                        {
                                        ?>
                                        <option value="<?=$fetch['id']?>"><?=$fetch['coursename']?></option>
                                        <?php } ?>
                                           </select>
                                        </div> <!-- singel form -->
                                    </div>
                                       <div class="col-md-6">
                                        <div class="singel-form form-group">
                                            <lable style="color:red;"> D.O.B *</lable>
                                            <input name="age" type="date" placeholder="DOB" data-error="Age is required." required="required">
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form -->
                                    </div>
                                    <div class="col-md-6">
                                        <div class="singel-form form-group">
                                             <lable style="color:red;">*</lable>
                                            <input name="email" type="email" placeholder="Enter Email" data-error="Valid email is required." required="required">
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form -->
                                    </div>
                                      <div class="col-md-6">
                                        <div class="singel-form form-group">
                                             <lable style="color:red;">*</lable>
                                            <input name="phone" type="text" placeholder="Enter Mobile" data-error="Phone is required." required="required">
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form -->
                                    </div>
                                       <div class="col-md-6">
                                        <div class="singel-form form-group">
                                             <lable style="color:red;">*</lable>
                                              <select name="gender" class="form-control">
                                        <option>Select Gender</option> 
                                        <option value="Male">Male</option>
                                        <option value="FeMale">FeMale</option>
                                           </select>
                                        </div> <!-- singel form -->
                                    </div>
                                    <div class="col-md-6">
                                        <div class="singel-form form-group">
                                             <lable style="color:red;">*</lable> 
                                            <input name="qualification" type="text" placeholder="Enter Qualification" data-error="Qualification is required." required="required">
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form --> 
                                    </div>
                                    <div class="col-md-6">
                                        <div class="singel-form form-group">
                                             <lable>Students Recent Front Face Color Photo <br> <span style="color:red;"> Max Size 100KB Format:- PNG/JPG * </span></lable>
                                            <input name="photo" type="file" placeholder=" Head photo" data-error=" Head photo." required="required">
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form --> 
                                    </div>
                                    <div class="col-md-12">
                                        <div class="singel-form form-group">
                                            <lable style="color:red;">*</lable> 
                                            <textarea name="address" placeholder="Enter Address" data-error="Address." required="required"></textarea>
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form -->
                                    </div>
                                     <div class="col-md-12">
                                    <h6 style="text-align:center;margin-top:10px;">Documents Upload</h6>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="singel-form form-group">
                                             <lable>Aadhar Card <br><span style="color:red;">(Max Size 1MB Formart: jpg/png/pdf) *</span></lable>
                                            <input name="image" type="file" required>
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form --> 
                                    </div>
                                    <div class="col-md-6">
                                        <div class="singel-form form-group">
                                            <lable>10th Certificate  <br><span style="color:red;">(Max Size 1MB Formart: jpg/png/pdf) *</span></lable>
                                            <input name="image1" type="file" required>
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form --> 
                                    </div>
                                    <div class="col-md-6">
                                        <div class="singel-form form-group">
                                                <lable>12th Certificate <span style="color:green;">(Optional)</span></lable>
                                            <input name="image2" type="file">
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form --> 
                                    </div>
                                    <div class="col-md-6">
                                        <div class="singel-form form-group">
                                             <lable>Heigher Qualification Proof <span style="color:green;">(Optional)</span></lable>
                                            <input name="image3" type="file">
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form --> 
                                    </div>
                                    <p class="form-message"></p>
                                     <div class="col-md-12">
                                        <div class="singel-form" style="text-align:center;">
                                            <button type="submit" class="main-btn" name="submit" style="color:#fff;">Submit</button>
                                        </div> <!-- singel form -->
                                    </div> 
                                </div> <!-- row -->
                            </form>
                        </div> <!-- main form -->
                    </div> <!--  contact from -->
                </div>
            
            </div> <!-- row -->
        </div> <!-- container -->
    </section>
    <?php include('include/footer.php'); ?>
</body>
</html>
