<?php
include("include/config.php");
if($_SESSION['aid']=='' && $_SESSION['type']=='')
{
  header('location:index.php');
}
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id < 1) {
  header('location: students.php');
  exit;
}
$res = $conn ? mysqli_query($conn, "SELECT * FROM students WHERE id=" . $id) : false;
$data = $res && mysqli_num_rows($res) ? mysqli_fetch_array($res) : null;
if (!$data) {
  echo '<script>alert("Student not found."); window.location.href="students.php";</script>';
  exit;
}
$center=mysqli_fetch_array(mysqli_query($conn,"select * from center where id='".$data['centerid']."'"));
$course=mysqli_fetch_array(mysqli_query($conn,"select * from course where id='".$data['courseid']."'"));

if(isset($_GET['status']) && isset($_GET['id']))
{
    $id = (int)$_GET['id'];
    $status=trim($_GET['status']);
    $acstat=$status==1?0:1;
    $query=mysqli_query($conn,"update students set status='".$acstat."' where id=".$id);
	if($query)
	{
	echo '<script>alert("Status Changed Sucessfully");</script>';
	echo '<script>window.location.href = "students_payments.php";</script>';
	}
	else
	{
		$msg="Data Not Updated";
	}
}
$msg = '';
?>
<html class="no-js" lang="en">
<!--<![endif]-->

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Center Payments </title>
    <meta name="description" content="">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/admin.css">
</head>

<body>
<?php
$sidebar = __DIR__ . "/partials/admin_sidebar.php";
if (!file_exists($sidebar)) {
    die("Sidebar missing: " . $sidebar);
}
include_once($sidebar);
?>
        <div class="content mt-3">
            <div class="animated fadeIn">
                 <div class="row">

              


                    <div class="col-md-12" id="printableArea">
                        <div class="card">
                            
                             <div class="card-header">
                                <strong class="card-title">Training Partner Head Name</strong> :- <span style="color:red"><?=$data['name']?></span>
                                 <div style="text-align:right;">  <a href="students_payments.php?id=<?=$data['id']?>&status=<?=$data['status']?>" onclick="return confirm('Are you sure?');" class="btn-sm btn btn-<?=$data['status']==1?'danger':'success';?>"><?=$data['status']==1?'Block':'Active';?></a>
                               </div>	 
							</div>
                            
                            <div class="card-body">
                                <table class="table table-striped table-bordered" style="font-size: 13px;">
                                 <thead>
                <tr>
                  <th>Mobile</th>
                 <th>Email</th>
                 <th>Age</th>
                 <th>Gender</th>
                 <th>Qualification</th>
                 <th>Center Name</th>
                 <th>Created</th>
                </tr>
              </thead>
                                    <tbody>
            
                <tr class="gradeA">
                  <td><?=$data['phone'];?></td>
                  <td><?=$data['email'];?></td>
                  <td><?=$data['age'];?></td>
                  <td><?=$data['gender'];?></td>
                  <td><?=$data['qualification'];?></td>
                  <td><?=$center['traningpartner'];?></td>
                  <td><?=date('d-m-Y',strtotime($data['created']));?></td>
                 </tr>
              </tbody>
              
              
               <thead>
                <tr>
                  <th>Amount</th>
                 <th>Payment ID</th>
                 <th>Order Id</th>
                 <th>Address</th>
                 <th>Course</th>
                 <th>Username</th>
                 <th>Password</th>
                </tr>
              </thead>
                                    <tbody>
            
                <tr class="gradeA">
                  <td><?=$data['amount'];?></td>
                  <td><?=$data['transactionid'];?></td>
                  <td><?=$data['orderid'];?></td>
                  <td><?=$data['address'];?></td>
                  <td><?=$course['coursename'];?></td>
                  <td><?=$data['username'];?></td>
                  <td><?=$data['password'];?></td>
                 </tr>
                 
                 
                 
                  <tr>
                  <th>Head Photo</th>
                 <th>Attach 1</th>
                 <th>Attach 2</th>
                 <th>Attach 3</th>
                 <th>Attach 4</th>
                
                </tr>
              </thead>
                                    <tbody>
            
                <tr class="gradeA">
                  <td><a target="_blank" href="../simg/header/<?=$data['photo'];?>"><img src="../simg/header/<?=$data['photo'];?>" style="height:150;width:150px;"></a></td>
                  <td><a target="_blank" href="../simg/image1/<?=$data['image'];?>" style="color:blue;">Attach 1</a></td>
                  <td><a target="_blank" href="../simg/image2/<?=$data['image1'];?>" style="color:blue;">Attach 2</a></td>
                  <td><a target="_blank" href="../simg/image3/<?=$data['image2'];?>" style="color:blue;">Attach 3</a></td>
                   <td><a target="_blank" href="../simg/image4/<?=$data['image3'];?>" style="color:blue;">Attach 4</a></td>
               </tr>
                 
                 
              </tbody>
              
              
                                </table>
                            </div>
                        </div>
                    </div>



                </div>
            </div><!-- .animated -->
        </div><!-- .content -->


    </div><!-- /#right-panel -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>

<!-- Sidebar behaviour -->
<script src="assets/admin.js"></script>
</body>

</html>
