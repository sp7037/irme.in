<?php

include_once("include/config.php");
if($_SESSION['username'] == '')
{
    header("location:index.php");
}
$userid   = $_SESSION['userid'];
$id=trim($_GET['id']);
$data=mysqli_fetch_array(mysqli_query($conn,"select * from students where status=1 and centerid='".$userid."' AND id='".$id."'"));
$course=mysqli_fetch_array(mysqli_query($conn,"select * from course where id='".$data['courseid']."'"));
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
  <title>Used Pin - ZAU LIFE</title>
  <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
  <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="css/ruang-admin.min.css" rel="stylesheet">
  <link href="vendor/datatables/dataTables.bootstrap4.min.css" rel="stylesheet">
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
            <h1 class="h3 mb-0 text-gray-800">Student Details </h1>
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item">Student Details</li>
            </ol>
          </div>

          <!-- Row -->
          <div class="row">
            <!-- Datatables -->
            
            <!-- DataTable with Hover -->
            <div class="col-lg-12">
              <div class="card mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between bg-gradient-info">
                  <h6 class="m-0 font-weight-bold text-white">Students Name <?=$data['name'];?></h6>
                </div>
                <div class="table-responsive p-3">
                  <table class="table align-items-center table-flush table-hover" id="dataTableHover">
                    <thead class="thead-light">
                      <tr>
                 <th>Course</th> 
                 <th>Mobile</th>
                 <th>Email</th>
                 <th>Age</th>
                 <th>Gender</th>
                 <th>Created</th>
                 <th>Pay Status</th>
                
                </tr>
                    </thead>
                    <tbody>
              

                <tr class="gradeA">
                  <td><?=$course['coursename'];?></td>
                  <td><?=$data['phone'];?></td>
                  <td><?=$data['email'];?></td>
                  <td><?=date('d-m-Y',strtotime($data['age']));?></td>
                  <td><?=$data['gender'];?></td>
                  <td><?=date('d-m-Y',strtotime($data['created']));?></td>
                   <td><span class="badge badge-<?=$data['pay_status']!=0?'success':'danger';?>"><?=$data['pay_status']!=0?'Paid':'UnPaid';?></span></td>
                 </tr>
            
              </tbody>
              
              
              
              
              
              
               <thead class="thead-light">
                      <tr>
                 <th>Qualification</th> 
                 <th>Address</th>
                 <th> Photo</th>
                 <th>Aadhar Card</th>
                 <th>10th Certificate</th>
                 <th>12th Certificate</th>
                 <th>Heigher Qualification Proof</th>
                
                </tr>
                    </thead>
                    <tbody>
              

                <tr class="gradeA">
                  <td><?=$data['qualification'];?></td>
                  <td><?=$data['address'];?></td>
                  <td><a href="../simg/header/<?=$data['photo'];?>" targte="_blank">Photo</a></td>
                  <td><a href="../simg/image1/<?=$data['image'];?>" targte="_blank">Aadhar Card</a></td>
                  <td><a href="../simg/image2/<?=$data['image1'];?>" targte="_blank">10th Certificate</a></td>
                  <td><a href="../simg/image3/<?=$data['image2'];?>" targte="_blank">12th Certificate</a></td>
                  <td><a href="../simg/image4/<?=$data['image3'];?>" targte="_blank">Heigher Qualification Proof</a></td>
                 </tr>
            
              </tbody>
              
              
              
              
              
              
              
              
              
              
              
              
                  </table>
                </div>
              </div>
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
  <!-- Page level plugins -->
  <script src="vendor/datatables/jquery.dataTables.min.js"></script>
  <script src="vendor/datatables/dataTables.bootstrap4.min.js"></script>

  <!-- Page level custom scripts -->
  <script>
    $(document).ready(function () {
      $('#dataTable').DataTable(); // ID From dataTable 
      $('#dataTableHover').DataTable(); // ID From dataTable with Hover
    });
  </script>

</body>

</html>