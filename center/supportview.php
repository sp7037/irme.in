<?php

include_once("include/config.php");
if($_SESSION['username'] == '')
{
    header("location:index.php");
}
$status=array('pending','resolved','rejected','processing');
$badge=array('warning','success','danger','info');
$sid   = $_GET['id'];
$query=mysqli_fetch_array(mysqli_query($conn,"select * from support where id=".$sid.""));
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
  <title>ZAU LIFE - Support</title>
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
            <h1 class="h3 mb-0 text-gray-800">subject : - <?=$query['subject']?></h1>
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item">Support</li>
            </ol>
          </div>

          <div class="row">
            <div class="col-lg-10">
			<div class="card mb-4">
               <div class="card-body">
                  <form method="post" enctype="multipart/form-data">
                   	<div class="form-group row">
                      <label for="inputEmail3" class="col-sm-3 col-form-label">Description</label>
                      <div class="col-sm-9">
                        <texarea readonly class="form-control"><?=$query['description']?></textarea>
                      </div>
                    </div>
                    <div class="form-group row">
                      <label for="inputEmail3" class="col-sm-3 col-form-label">Image</label>
                      <div class="col-sm-9">
                     <a href="images/support/<?=$query['image']?>"><img src="images/support/<?=$query['image']?>" width="70" heignt="70"></a>
                      </div>
                    </div>
                    
                    <div class="form-group row">
                      <label for="inputEmail3" class="col-sm-3 col-form-label">Status</label>
                      <div class="col-sm-9">
                     <span class="badge badge-<?=$badge[$query['status']];?>"><?=$status[$query['status']];?></span>
                      </div>
                    </div>
                    
                    <?php if($query['status']==1) { ?>
                    <div class="form-group row">
                      <label for="inputEmail3" class="col-sm-3 col-form-label">Reply</label>
                      <div class="col-sm-9">
                        <texarea readonly class="form-control"><?=$query['reply']?></textarea>
                      </div>
                    </div>
                    <div class="form-group row">
                      <label for="inputEmail3" class="col-sm-3 col-form-label">Reply Image</label>
                      <div class="col-sm-9">
                     <a href="images/support/<?=$query['replyimage']?>"><img src="images/support/<?=$query['replyimage']?>" width="70" heignt="70"></a>
                      </div>
                    </div>
                   <?php } ?> 
                    
					<div class="form-group row">
					     <label for="inputEmail3" class="col-sm-3 col-form-label"></label>
                      <div class="col-sm-10 align-items-center">
                      <a href="support.php"><button type="button"  class="btn btn-success">Back</button></a>
                      </div>
                    </div>
					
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