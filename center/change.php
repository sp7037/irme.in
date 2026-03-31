<?php

include_once("include/config.php");
if($_SESSION['username'] == '')
{
    header("location:index.php");
}
$userid   = $_SESSION['userid'];
	if(isset($_POST['submit']))
{
    $old=trim($_POST['old']);
    $new=trim($_POST['new']);
    $repass=trim($_POST['repass']);
    
    $row=mysqli_num_rows(mysqli_query($conn,"select password from center where password='".$old."'"));
    if($row == 0)
    {
        echo '<script>alert("Old Password wrong!");</script>';
    }
    else
    if($new != $repass)
    {
        echo '<script>alert("Password Mismatch!");</script>';
    }
    else
    {
        $query=mysqli_query($conn,"update center set password='".$new."' where id=".$userid."");
        if($query)
        {
            echo '<script>alert("password changed successfully");</script>';
        }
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
  <title>ZAU LIFE - Change password</title>
  <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
  <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="css/ruang-admin.min.css" rel="stylesheet">
</head>

<body id="page-top">
  <div id="wrapper">
    <!-- Sidebar -->
    <?php include('include/menu.php');?>
    <!-- Sidebar -->
    <div id="content-wrapper" class="d-flex flex-column">
      <div id="content">
        <!-- TopBar -->
        <?php include('include/header.php');?>
        <!-- Topbar -->

        <!-- Container Fluid-->
        <div class="container-fluid" id="container-wrapper">
          <div class="d-sm-flex align-items-center justify-content-between mb-4">
            <h1 class="h3 mb-0 text-gray-800">Change Password</h1>
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item">Change Password</li>
            </ol>
          </div>

          <div class="row">
            <div class="col-lg-6">
			<div class="card mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between bg-gradient-info">
                  <h6 class="m-0 font-weight-bold text-white">Change Passowrd</h6>
                </div>
                <div class="card-body">
                  <form method="post" enctype="multipart/form-data">
                    
					
                    
					<div class="form-group row">
                      <label for="inputEmail3" class="col-sm-3 col-form-label">Old</label>
                      <div class="col-sm-9">
                        <input type="password" class="form-control" id="old" required name="old" Placeholder="Old Password"/>
                      </div>
                    </div>
                    <div class="form-group row">
                      <label for="inputEmail3" class="col-sm-3 col-form-label">New Password</label>
                      <div class="col-sm-9">
                        <input type="password" class="form-control" id="new" required name="new" Placeholder="New Password"/>
                      </div>
                    </div>
                    <div class="form-group row">
                      <label for="inputEmail3" class="col-sm-3 col-form-label">Re Password</label>
                      <div class="col-sm-9">
                        <input type="password" class="form-control" id="repass" required name="repass" Placeholder="Re Password"/>
                      </div>
                    </div>
					<div class="form-group row">
                      <div class="col-sm-10 align-items-center">
                        <button type="submit" class="btn btn-primary" name="submit">Submit</button>
                      </div>
                    </div>
					</form>
					<div class="form-group row">
                      
                    </div>
					<div class="form-group">
                      
                    </div>
					<div class="form-group row">
                      
                    </div>
				
                  
                </div>
              </div>
              <!-- Form Basic -->
              

              <!-- Form Sizing -->
              

              <!-- Horizontal Form -->
              
            </div>
			
			
          </div>
          <!--Row-->

          <!-- Documentation Link -->
          
          <!-- Modal Logout -->
          

        </div>
        <!---Container Fluid-->
      </div>
      <!-- Footer -->
      <?php include('include/footer.php');?>
      <!-- Footer -->
    </div>
  </div>

  <!-- Scroll to top -->
  <a class="scroll-to-top rounded" href="#page-top">
    <i class="fas fa-angle-up"></i>
  </a>

  <script src="vendor/jquery/jquery.min.js"></script>
  <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
  <script src="js/ruang-admin.min.js"></script>
	<script type="text/javascript">

</script>
</body>

</html>