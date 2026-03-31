<?php
include_once("include/config.php");
require 'src/Exception.php';
require 'src/PHPMailer.php';
require 'src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

if(isset($_POST['submit']))
{
    $username=trim($_POST['username']);
    $query=mysqli_query($conn,"select name,email,password,username from students where username='".$username."' and status=1");
    $row=mysqli_num_rows($query);
    $data=mysqli_fetch_array($query);
    if($row == 1)
    {
           //  echo "Jaffer"; exit;
              ///  Mail Functionality here 
        
        // Instantiation and passing `true` enables exceptions
             $mail = new PHPMailer(true);
             $mail->IsSMTP(); // telling the class to use SMTP
            //$mail->Host       = "smtp.gmail.com"; // SMTP server
            // $mail->SMTPDebug  = 0;                     // enables SMTP debug information (for testing)
                                // 1 = errors and messages
                                                                           // 2 = messages only
             $mail->SMTPAuth   = true;                  // enable SMTP authentication
             $mail->SMTPSecure = "ssl";                 // sets the prefix to the servier
             $mail->Host       = "mail.irme.in";      // sets  as the SMTP server
             $mail->Port       = 465;                   // set the SMTP port for the server
             $mail->Username   = 'info@irme.in';
			$mail->Password   = 'Infoirme@321';              // password

            $mail->SetFrom('info@irme.in', 'IRME Forgot Password');

             $mail->Subject    = "Forgot Password Confirmation IRME";
             $message="Dear ".$data['name']." , Your username name is ".$username." and your password is ".$data['password']."";
             $mail->MsgHTML($message);
             $mail->AddAddress($data['email'], 'uuuuuu');
             if(!$mail->Send()) {
             echo '<script>alert("Oh Sorry Email Not Delivered.");</script>';
            } else {
            //echo "Message sent!";
            echo '<script>alert("Password send to your registered email.");</script>';
            }
             
   }
   else
   {
       echo '<script>alert("User Id is Not Valid");</script>';
   }
}


?>

<!DOCTYPE html>
<html lang="en">

<head>

  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link href="img/logo/logo.png" rel="icon">
  <title>MINDBOOK - Forget Password</title>
  <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
  <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="css/ruang-admin.min.css" rel="stylesheet">

</head>

<body class="bg-gradient-primary">
  <!-- Login Content -->
  <div class="container-login">
    <div class="row justify-content-center">
      <div class="col-xl-10 col-lg-12 col-md-9">
        <div class="card shadow-sm my-5 bg-gradient-primary">
          <div class="card-body p-0">
            <div class="row">
              <div class="col-lg-12">
                <div class="login-form">
                  <div class="text-center">
                    <h1 class="h4 text-gray-900 mb-4" style="color:#fff !important;">Forget Pasword</h1>
                  </div>
                  <form class="user" method="post">
                    <div class="form-group">
                      <input type="text" class="form-control" id="username" name="username" aria-describedby="emailHelp"
                        placeholder="Enter Username">
                    </div>
                    
                    
                    <div class="form-group">
                      <input type="submit" name="submit" value="Submit" class="btn btn-success  btn-block">
                    </div>
                    <hr>
                    
                  </form>
                  
                  <div class="text-center">
                    <a class="font-weight-bold small" href="index.php" style="color:#fff;">Login</a>
                  </div>
                  
                  <?php if(isset($msg)){?>
                  <div class="text-center">
                    <a class="font-weight-bold small" href="register.php"><?=$msg;?></a>
                  </div>
                  <?php }?>
                  <div class="text-center">
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <!-- Login Content -->
  <script src="vendor/jquery/jquery.min.js"></script>
  <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
  <script src="js/ruang-admin.min.js"></script>
</body>

</html>