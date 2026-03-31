<?php
include('include/config.php');
session_start();
include("include/config.php");
if($_SESSION['aid']=='' && $_SESSION['type']=='')
{
  header('location:index.php');
}
$id=trim($_GET['id']);
$data=mysqli_fetch_array(mysqli_query($conn,"select * from center where id='".$id."'"));

if(isset($_GET['status']) && isset($_GET['id']))
{
    $id=trim($_GET['id']);
    $status=trim($_GET['status']);
    $acstat=$status==1?0:1;
    $query=mysqli_query($conn,"update center set status='".$acstat."' where id=".$id."");
	if($query)
	{
	echo '<script>alert("Status Changed Sucessfully");</script>';
	echo '<script>window.location.href = "center_payments.php";</script>';
	}
	else
	{
		$msg="Data Not Updated";
	}
}


?>
<html class="no-js" lang="en">
<!--<![endif]-->

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Center Payments </title>
    <meta name="description" content="">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="apple-touch-icon" href="apple-icon.png">
    <link rel="shortcut icon" href="favicon.ico">


    <link rel="stylesheet" href="vendors/bootstrap/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="vendors/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="vendors/themify-icons/css/themify-icons.css">
    <link rel="stylesheet" href="vendors/flag-icon-css/css/flag-icon.min.css">
    <link rel="stylesheet" href="vendors/selectFX/css/cs-skin-elastic.css">
    <link rel="stylesheet" href="vendors/datatables.net-bs4/css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="vendors/datatables.net-buttons-bs4/css/buttons.bootstrap4.min.css">

    <link rel="stylesheet" href="assets/css/style.css">

    <link href='https://fonts.googleapis.com/css?family=Open+Sans:400,600,700,800' rel='stylesheet' type='text/css'>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script>
        $(document).ready(function(){
            $('#stage').change(function(){
                window.location.href = "activeuser.php?stage="+$(this).val();
            })
        });
    </script>
</head>

<body>
 <?php include('include/header.php'); ?>

      

        <div class="content mt-3">
            <div class="animated fadeIn">
                 <div class="row">

              


                    <div class="col-md-12" id="printableArea">
                        <div class="card">
                            
                             <div class="card-header">
                                <strong class="card-title">Training Partner Head Name</strong> :- <span style="color:red"><?=$data['traningpartner']?></span>
                                 <div style="text-align:right;">   <a href="center_payments.php?id=<?=$data['id']?>&status=<?=$data['status']?>" onclick="return confirm('Are you sure?');" class="btn-sm btn btn-<?=$data['status']==1?'danger':'success';?>"><?=$data['status']==1?'Block':'Active';?></a>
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
                 <th>Experience</th>
                 <th>Created</th>
                </tr>
              </thead>
                                    <tbody>
            
                <tr class="gradeA">
                  <td><?=$data['mobile'];?></td>
                  <td><?=$data['email'];?></td>
                  <td><?=$data['age'];?></td>
                  <td><?=$data['gender'];?></td>
                  <td><?=$data['qualification'];?></td>
                  <td><?=$data['experience'];?></td>
                  <td><?=date('d-m-Y',strtotime($data['created']));?></td>
                 </tr>
              </tbody>
              
              
               <thead>
                <tr>
                  <th>Amount</th>
                 <th>Payment ID</th>
                 <th>Order Id</th>
                 <th>Personal Address</th>
                 <th>Training Address</th>
                 <th>Username</th>
                 <th>Password</th>
                </tr>
              </thead>
                                    <tbody>
            
                <tr class="gradeA">
                  <td><?=$data['amount'];?></td>
                  <td><?=$data['transactionid'];?></td>
                  <td><?=$data['orderid'];?></td>
                  <td><?=$data['addresspersonal'];?></td>
                  <td><?=$data['trainingaddress'];?></td>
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
                  <td><a target="_blank" href="../img/header/<?=$data['headphoto'];?>"><img src="../img/header/<?=$data['headphoto'];?>" style="height:150;width:150px;"></a></td>
                  <td><a target="_blank" href="../img/image1/<?=$data['image'];?>" style="color:blue;">Attach 1</a></td>
                  <td><a target="_blank" href="../img/image2/<?=$data['image1'];?>" style="color:blue;">Attach 2</a></td>
                  <td><a target="_blank" href="../img/image3/<?=$data['image2'];?>" style="color:blue;">Attach 3</a></td>
                   <td><a target="_blank" href="../img/image4/<?=$data['image3'];?>" style="color:blue;">Attach 4</a></td>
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

   


    <script src="vendors/jquery/dist/jquery.min.js"></script>
    <script src="vendors/popper.js/dist/umd/popper.min.js"></script>
    <script src="vendors/bootstrap/dist/js/bootstrap.min.js"></script>
    <script src="assets/js/main.js"></script>


    <script src="vendors/datatables.net/js/jquery.dataTables.min.js"></script>
    <script src="vendors/datatables.net-bs4/js/dataTables.bootstrap4.min.js"></script>
    <script src="vendors/datatables.net-buttons/js/dataTables.buttons.min.js"></script>
    <script src="vendors/datatables.net-buttons-bs4/js/buttons.bootstrap4.min.js"></script>
    <script src="vendors/jszip/dist/jszip.min.js"></script>
    <script src="vendors/pdfmake/build/pdfmake.min.js"></script>
    <script src="vendors/pdfmake/build/vfs_fonts.js"></script>
    <script src="vendors/datatables.net-buttons/js/buttons.html5.min.js"></script>
    <script src="vendors/datatables.net-buttons/js/buttons.print.min.js"></script>
    <script src="vendors/datatables.net-buttons/js/buttons.colVis.min.js"></script>
    <script src="assets/js/init-scripts/data-table/datatables-init.js"></script>


</body>

</html>
