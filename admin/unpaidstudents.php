<?php
include('include/config.php');
session_start();
include("include/config.php");
if($_SESSION['aid']=='' && $_SESSION['type']=='')
{
  header('location:index.php');
}



if(isset($_POST['submit']))
{
  
    $course=trim($_POST['coursename']);
    $amount=trim($_POST['amount']);
    $query=mysqli_query($conn,"update course set coursename='".$course."',amount='".$amount."',created='".$time."' where id='".$_GET['id']."'");
    if($query)
    {
       echo '<script>alert("Course Added Successfully");</script>';
        echo '<script>window.location.href = "courselist.php";</script>';
    }
    else
    {
         echo '<script>alert("Course Added Not Successfully");</script>';
    }
}


if(isset($_GET['status']) && isset($_GET['id']))
{
    $id=trim($_GET['id']);
    $status=trim($_GET['status']);
    $acstat=$status==1?0:1;
    $query=mysqli_query($conn,"update students set status='".$acstat."' where id=".$id."");
	if($query)
	{
	    echo '<script>alert("Students Active Sucessfully");</script>';
    	echo '<script>window.location.href = "activestudents.php";</script>';
		$msg="Data Updated Successfully";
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
    <title>Students List</title>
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
                                <strong class="card-title">Unn Paid Students List</strong>  <span style="color:red"><?=$msg?></span>
							</div>
                            
                            <div class="card-body">
                                <table id="bootstrap-data-table-export" class="table table-striped table-bordered" style="font-size: 13px;">
                                 <thead>
                <tr>
                  <th>S. No.</th>
                 <th>Name</th>
                 <th>Mobile</th>
                 <th>Email</th>
                 <th>Center Name</th>
                 <th>Course</th>
                <th>Created</th>
                 <th>Action</th>
                </tr>
              </thead>
                                    <tbody>
                <?php 
                $sno=1;
                $fetch_query=mysqli_query($conn,"select * from students where pay_status=0 AND status=0 order by id desc");
                while($data=mysqli_fetch_array($fetch_query))
                {
                    $center=mysqli_fetch_array(mysqli_query($conn,"select * from center where id='".$data['centerid']."'"));
                    $course=mysqli_fetch_array(mysqli_query($conn,"select * from course where id='".$data['courseid']."'"));
                ?>

                <tr class="gradeA">
                  <td><?=$sno++;?></td>
                  <td><?=$data['name'];?></td>
                  <td><?=$data['phone'];?></td>
                  <td><?=$data['email'];?></td>
                  <td><?=$center['traningpartner'];?></td>
                  <td><?=$course['coursename'];?></td>
                  <td><?=date('d-m-Y',strtotime($data['created']));?></td>
                  <td class="center">
                    <a href="students_payments.php?id=<?=$data['id']?>"  class="btn btn-success btn-sm">Details</a>
                    <a href="students.php?id=<?=$data['id']?>&status=<?=$data['status']?>" onclick="return confirm('Are you sure?');" class="btn btn-primary btn-sm">Active</a>
                   
                </tr>
              <?php }?>
                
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
