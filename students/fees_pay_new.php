<?php
include_once("include/config.php");
if($_SESSION['username'] == '')
{
    header("location:index.php");
}
$userid   = $_SESSION['userid'];
$encodedUrl = str_rot13($_SESSION['userid']);
$ac=mysqli_fetch_array(mysqli_query($conn,"select * from students where id=".$userid.""));
$cen=mysqli_fetch_array(mysqli_query($conn,"select * from center where id=".$ac['centerid'].""));
$cou=mysqli_fetch_array(mysqli_query($conn,"select * from course where id=".$ac['courseid'].""));
$amount=$ac['amount'];
$leftamount=$cou['amount']-$amount;
if(isset($_POST['submit']))
{
        
	    $_SESSION['type']=$_POST['type'];
	    
	    header("location:spay_new.php");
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
 <form method="POST">
          <div class="row">
             <div class="col-lg-3"></div>
            <div class="col-lg-6">
			<div class="card mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                  <h6 class="m-0 font-weight-bold text-primary">Choose Payments ( <span style="color:green;"><?php if($ac['pay_status']=='1'){ echo "You Have Already Paid $amount";} else {echo "You Dont't Have  Paid Any Fess"; }?> ) </span></h6>
                </div>
                 <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Course Fees:- <span style="color:green">(<?=$cou['amount'];?>)</span>  You Have Left Fees( <span style="color:green;"><?=$leftamount;?></span> )</h6>
                </div>
                <div class="card-body">
                    
                      <div class="form-group row">
                      <div class="col-md-12">
                      <div style="text-align:center;">
                      <input type="radio" name="type" value="<?php echo 10/100*$leftamount;?> "> <?php echo 10/100*$leftamount;?> 
                      <input type="radio" name="type" value="<?php echo 20/100*$leftamount;?>"> <?php echo 20/100*$leftamount;?> 
                      <input type="radio" name="type" value="<?php echo 30/100*$leftamount;?> "> <?php echo 30/100*$leftamount;?> 
                      <input type="radio" name="type" value="<?php echo 50/100*$leftamount;?>"> <?php echo 50/100*$leftamount;?>  
                      <input type="radio" name="type" value="<?php echo 70/100*$leftamount;?>"> <?php echo 70/100*$leftamount;?>  
                      <input type="radio" name="type" value="<?php echo 100/100*$leftamount;?>"> <?php echo 100/100*$leftamount;?>  
                      </div>
                      </div>
                    </div>
                  
                      <div class="col-lg-12" style="text-align:center;">
                      <button type="submit" name="submit"  style="text-align:center;" class="btn btn-primary">Submit</button> 
                      </div>
                    
                      </div>
                      </div>
              <!-- Form Basic -->
              

              <!-- Form Sizing -->
              

              <!-- Horizontal Form -->
              
            </div>

        
          <!--Row-->

          <!-- Documentation Link -->
          
         
            
            
                  
            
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