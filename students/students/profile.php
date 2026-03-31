<?php
ob_start();
include_once("include/config.php");
if($_SESSION['username'] == '')
{
    header("location:index.php");
}
$userid   = $_SESSION['userid'];
$data=mysqli_fetch_array(mysqli_query($conn,"select * from students where id='".$userid."'"));
$ph=$data['photo'];
if(isset($_POST['submit']))
{
	
   $upload=$_FILES['image']['name'];
	$ext = pathinfo($upload, PATHINFO_EXTENSION);
	$file = basename($upload, ".".$ext);
	$file=md5($file);
    $imagename=$file.".".$ext;
	$uploadSize=$_FILES['image']['size'];
	$uploadTmp=$_FILES['image']['tmp_name'];
	$uploadType=$_FILES['image']['type'];
	$image_size=@getimagesize($_FILES["image"]["tmp_name"]);
	$dest="../simg/header/" .$imagename;
	
	$query=mysqli_query($conn,"update students set photo='".$imagename."' where id='".$userid."'");
	
	if($query)
	{
		 copy($uploadTmp,$dest);
		 unlink('../simg/header/'.$ph.'');
		echo '<script>alert("Profile Updated Successfully");</script>';
		echo '<script>window.location.href = "profile.php";</script>';
	}
	else
	{
		echo '<script>alert("something wrong");</script>';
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
  <title>The Tresure Tree - Profile</title>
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
              <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
              <li class="breadcrumb-item">Profile</li>
              
            </ol>
          </div>
         <form method="POST" enctype="multipart/form-data">
          <div class="row">
            <div class="col-lg-2"></div>
            <div class="col-lg-8">
			<div class="card mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                  <h6 class="m-0 font-weight-bold text-primary">Personal Details</h6>
                </div>
                <div class="card-body">
                    
                      <div class="form-group row">
                      <label for="inputEmail3" class="col-sm-3 col-form-label">User Name</label>
                      <div class="col-sm-9">
                        <input type="text" class="form-control"   readonly value="<?=$data['username'];?>">
                      </div>
                    </div>
                  
                    <div class="form-group row">
                      <label for="inputEmail3" class="col-sm-3 col-form-label">Name</label>
                      <div class="col-sm-9">
                        <input type="text" class="form-control" readonly  name="name" value="<?=$data['name'];?>">
                      </div>
                    </div>
                    
                      <div class="form-group row">
                      <label for="inputEmail3" class="col-sm-3 col-form-label">Photo</label>
                      <div class="col-sm-9">
                        <input type="file" class="form-control"  name="image">
                      </div>
                    </div>
                   
                    
                 
              
                 
                    
                </div>
              
              </div>
              <!-- Form Basic -->
              

              <!-- Form Sizing -->
              

              <!-- Horizontal Form -->
              
            </div>

        
          <!--Row-->

          <!-- Documentation Link -->
          
          
                      <div class="col-lg-12" style="text-align:center;">
                         
                        <button type="submit" name="submit"  style="text-align:center;" class="btn btn-primary">Update</button> 
                      </div>
                    
            
            
            
            
            <br><br>  <br><br>  <br><br>
            
            
            

          </div>
          
          
          </form> 
          
          
          
          
          
          
          
          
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