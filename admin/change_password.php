<?php
@ob_start();
@session_start();
include("include/config.php");

if($_SESSION['aid']=='' && $_SESSION['type']=='')
{
	header('location:index.php');
}

$fetch=mysqli_fetch_array(mysqli_query($conn,"select * from admin where id='".$_SESSION['aid']."'"));
$msg="";
if(isset($_POST['submit']))
{
  
    require_once dirname(__DIR__) . '/include/irme_auth.php';
    $username=trim($_POST['username']);
    $password=trim($_POST['password']);
    $hash = irme_auth_hash_password($password);
    $aid = (int) $_SESSION['aid'];
    $stmt = mysqli_prepare($conn, 'UPDATE admin SET username = ?, password = ? WHERE id = ? LIMIT 1');
    $query = false;
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'ssi', $username, $hash, $aid);
        $query = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    if($query)
    {
        $msg="Changed Sucess.";
    }
    else
    {
        $msg="Something Error.";
    }
}






?>





<html class="no-js" lang="en">
<!--<![endif]-->

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Change Password</title>
    <meta name="description" content="">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="apple-touch-icon" href="apple-icon.png">
    <link rel="shortcut icon" href="favicon.ico">


    <link rel="stylesheet" href="vendors/bootstrap/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="vendors/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="vendors/themify-icons/css/themify-icons.css">
    <link rel="stylesheet" href="vendors/flag-icon-css/css/flag-icon.min.css">
    <link rel="stylesheet" href="vendors/selectFX/css/cs-skin-elastic.css">

    <link rel="stylesheet" href="assets/css/style.css">

    <link href='https://fonts.googleapis.com/css?family=Open+Sans:400,600,700,800' rel='stylesheet' type='text/css'>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>


</head>

<body>
    <!-- Left Panel -->

 <?php include('include/header.php'); ?>
	 <!-- Header-->

    

        <div class="content mt-3">
            <div class="animated fadeIn">


                <div class="row">
                  
                    <!--/.col-->

 <div class="col-lg-2">
 
 </div>
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header"><strong>Change Username And Password</strong> <strong style="color:red"><?=$msg?></strong></div>
					
							<form method="POST" enctype="multipart/form-data">
                            <div class="card-body card-block">
                               
                                    
								
								<lable>Username</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="username"  value="<?=$fetch['username'];?>" required />
									</div>
									
										<lable>Password</lable>   <br>
									<div class="form-group">
									<input type="password"  class="form-control" name="password"  value="<?=$fetch['password'];?>" required />
									</div>
								
                                        
									<div class="form-group" style="text-align:center">
										
										<input type="submit" class="btn btn-primary" name="submit" value="Submit">
									</div>			
													</form>
                                                </div>
                                            </div>

										  </div>
                                        </div><!-- .animated -->
                                    </div><!-- .content -->
                               <!-- /#right-panel -->
                                <!-- Right Panel -->
</div>

                              




                            <script src="vendors/jquery/dist/jquery.min.js"></script>
                            <script src="vendors/popper.js/dist/umd/popper.min.js"></script>

                            <script src="vendors/jquery-validation/dist/jquery.validate.min.js"></script>
                            <script src="vendors/jquery-validation-unobtrusive/dist/jquery.validate.unobtrusive.min.js"></script>

                            <script src="vendors/bootstrap/dist/js/bootstrap.min.js"></script>
                            <script src="assets/js/main.js"></script>
</body>
</html>
