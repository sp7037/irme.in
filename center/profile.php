<?php
include_once("include/config.php");
if($_SESSION['username'] == '')
{
    header("location:index.php");
}
$userid   = $_SESSION['userid'];
$data=mysqli_fetch_array(mysqli_query($conn,"select * from center where id='".$userid."'"));
//print_r($data);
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
  <title>ZAU LIFE - Profile</title>
  <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
  <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="css/ruang-admin.min.css" rel="stylesheet">
  
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>

  
  
  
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
            <h1 class="h3 mb-0 text-gray-800">Profile</h1>
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item">Profile</li>
            </ol>
          </div>

          <div class="row">
              <div class="col-lg-6">
                  
                 	<div class="card mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                 
                </div>
                <div class="card-body">
                  
                    <div class="form-group row">
                      <label for="inputEmail3" class="col-sm-3 col-form-label">Name</label>
                      <div class="col-sm-9">
                        <input type="text" class="form-control" readonly id="name" value="<?=$data['traningpartner'];?>">
                      </div>
                    </div>
                    <div class="form-group row">
                      <label for="inputEmail3" class="col-sm-3  col-form-label">Email</label>
                      <div class="col-sm-9">
                        <input type="text" class="form-control" readonly name="email"  id="inputEmail3" value="<?=$data['email'];?>">
                      </div>
                    </div>
                    
                     <div class="form-group row">
                      <label for="inputEmail3" class="col-sm-3  col-form-label">User Name</label>
                      <div class="col-sm-9">
                        <input type="text" class="form-control" readonly id="inputEmail3" value="<?=$data['username'];?>">
                      </div>
                    </div>
                    
                    
                    
                    <div class="form-group row">
                      <label for="inputEmail3" class="col-sm-3 col-form-label">Mobile</label>
                      <div class="col-sm-9">
                        <input type="text" class="form-control" readonly name="email"  id="inputEmail3" value="<?=$data['mobile'];?>">
                      </div>
                    </div>
                    
                
                </div>
              </div>
            
                  
                  
                  </div>
            <div class="col-lg-6">
			<div class="card mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                 
                </div>
                <div class="card-body">
                  
                    <div class="form-group row">
                      <label for="inputEmail3" class="col-sm-3 col-form-label">Address</label>
                      <div class="col-sm-9">
                        <textarea class="form-control" readonly name="addresspersonal" id="name"><?=$data['addresspersonal'];?></textarea>
                      </div>
                    </div>
                    <div class="form-group row">
                      <label for="inputEmail3" class="col-sm-3  col-form-label">Center Address</label>
                      <div class="col-sm-9">
                        <textarea class="form-control" readonly name="trainingaddress" id="name"><?=$data['trainingaddress'];?></textarea>
                      </div>
                    </div>
                    
               
                    
                  
                    
                      <!--  <div class="form-group row">
                      <div class="col-sm-12" style="text-align:center;">
                        <button type="submit" name="submit" class="btn btn-primary">Save</button>
                      </div>
                    </div> -->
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