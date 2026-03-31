<?php

include_once("include/config.php");
if($_SESSION['username'] == '')
{
    header("location:index.php");
}

$status=array('pending','resolved','rejected','processing');
$badge=array('warning','success','danger','info');

$userid   = $_SESSION['userid'];
	if(isset($_POST['submit']))
{
    $subject=trim($_POST['subject']);
    $desc=trim($_POST['desc']);
    if($_FILES['image']['name'] != '') {
			$file=$_FILES['image']['name'];
			$tmp=$_FILES['image']['tmp_name'];
			$size=$_FILES['image']['size'];
			$ext=end(explode('.', $file));
			$filename=rand().time().'.'.$ext;
			$extension = array('jpg','jpeg','png','gif');
			if(!in_array($ext, $extension))
			{
				echo "<script>alert('Upload only image format file.')</script>";
			}else
			if($size > 1024000)
			{
				echo "<script>alert('Upload only below 1 MB')</script>";
			}else
			{  
				mysqli_query($conn,"insert into support set subject='".$subject."',description='".$desc."',image='".$filename."',userid=".$userid.",created='".$time."'");
				move_uploaded_file($tmp, 'images/support/'.$filename);
				echo '<script>alert("Support successfully submitted");</script>';
				//header ("location:support.php");
			}    
		}else{
        $query=mysqli_query($conn,"insert into support set subject='".$subject."',description='".$desc."',userid=".$userid.",created='".$time."'");
        if($query)
        {
            echo '<script>alert("Support successfully submitted");</script>';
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
            <h1 class="h3 mb-0 text-gray-800">Support</h1>
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item">Support</li>
            </ol>
          </div>

          <div class="row">
            <div class="col-lg-6">
			<div class="card mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between bg-gradient-info">
                  <h6 class="m-0 font-weight-bold text-white">Support</h6>
                </div>
                <div class="card-body">
                  <form method="post" enctype="multipart/form-data">
                    
					<div class="form-group row">
                      <label for="inputPassword3" class="col-sm-3 col-form-label">Subject</label>
                      <div class="col-sm-9">
                        <select class="form-control"  name="subject" id="exampleFormControlSelect1">
                        
                        <option>Upload</option>
                        <option>Withdrawal</option>
                        <option>Others</option>
                      </select>
                      </div>
                    </div>
                    
					<div class="form-group row">
                      <label for="inputEmail3" class="col-sm-3 col-form-label">Description</label>
                      <div class="col-sm-9">
                        <input type="text" class="form-control" id="total" required name="desc"/>
                      </div>
                    </div>
                    <div class="form-group row">
                      <label for="inputEmail3" class="col-sm-3 col-form-label">Image</label>
                      <div class="col-sm-9">
                        <input type="file" class="form-control" id="image" name="image"/>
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
          
          
          
          <div class="col-xl-12 col-lg-7 mb-4">
              <div class="card">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between bg-gradient-info">
                  <h6 class="m-0 font-weight-bold text-white">Support History</h6>
                </div>
                <div class="table-responsive">
                  <table class="table align-items-center table-flush">
                    <thead class="text-black">
                      <tr>
                        <th>S No.</th>
                        <th>Subject</th>
                        <th>Desctiption</th>
                        <th>Image</th>
                         <th>Date</th>
                        <th>Status</th>
                         <th>Action</th>
					</tr>
                    </thead>
                    <tbody>
					<?php $query=mysqli_query($conn,"select * from support where userid=".$userid." order by id");
                                $no=1;
                                while ($data=mysqli_fetch_Array($query,MYSQLI_ASSOC)) { 
                                ?>
                      <tr>
                        <td><a href="#"><?=$no++;?></a></td>
						<td><?=$data['subject']?></td>
						<td><?=$data['description']?></td>
						<td><a href="images/support/<?=$data['image']?>"><img src="images/support/<?=$data['image']?>" width="70" heignt="70"></a></td>
						<td><?=date('d-m-Y',strtotime($data['created']));?></td><td>
				     	   
				     	 <span class="badge badge-<?=$badge[$data['status']];?>"><?=$status[$data['status']];?></span>
				      </td>
				      <td><a href="supportview.php?id=<?=$data['id']?>"><button type="button" class="btn btn-primary">View</button></a></td>
					 </tr>
					<?php }?>
                    </tbody>
                  </table>
                </div>
                <div class="card-footer"></div>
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