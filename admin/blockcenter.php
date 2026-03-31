<?php
include('include/config.php');
session_start();
include("include/config.php");
if($_SESSION['aid']=='' && $_SESSION['type']=='')
{
  header('location:index.php');
}

if(isset($_GET['status']) && isset($_GET['id']))
{
    $id=trim($_GET['id']);
    $status=trim($_GET['status']);
    $acstat=$status==1?0:1;
    $query=mysqli_query($conn,"update center set status='".$acstat."' where id=".$id."");
	if($query)
	{
	echo '<script>alert("Status Changed Sucessfully");</script>';
	echo '<script>window.location.href = "blockcenter.php";</script>';
	}
	else
	{
		$msg="Data Not Updated";
	}
}


if(isset($_GET['del']))
{
    $id=trim($_GET['del']);
   
    $query=mysqli_query($conn,"delete from center  where id=".$id."");
	if($query)
	{
	    echo '<script>alert("Students Delete Successfully");</script>';
	    echo '<script>window.location.href = "activecenter.php";</script>';
	}
	else
	{
		echo '<script>alert("Students Delete Not Successfully");</script>';
	}
}
?>
<html class="no-js" lang="en">
<!--<![endif]-->

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Center List</title>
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

                
                 <?php if(isset($_GET['id']) && !isset($_GET['status'])){
                    $indata=mysqli_fetch_assoc(mysqli_query($conn,"select * from course where id=".$_GET['id'].""));
                    ?>
                    <div class="col-lg-2"></div>
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header"><strong>Update Category</strong> <strong style="color:red"></strong></div>
					
							<form method="POST" enctype="multipart/form-data">
                            <div class="card-body card-block">
                               
                                    
                                  	<lable>Course Name</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="coursename" value="<?=$indata['coursename']?>" placeholder="Enter Course Name" required />
									</div>
									
										<lable>Fees</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="amount" value="<?=$indata['amount']?>" placeholder="Enter Course Fees" required />
									</div>
								
								
							    
								    	<div class="form-group" style="text-align:center">
										
										<input type="submit" name="submit" value="Update"></div>
                                           
										</div>			
													</form>
                                                </div>
                                            </div><?php }?>
                   








                    <div class="col-md-12" id="printableArea">
                        <div class="card">
                            
                             <div class="card-header">
                                <strong class="card-title">UnActive Center List</strong>  <span style="color:red"><?=$msg?></span>
							</div>
                            
                            <div class="card-body">
                                <table id="bootstrap-data-table-export" class="table table-striped table-bordered" style="font-size: 13px;">
                                 <thead>
                <tr>
                  <th>S. No.</th>
                 <th>Training Partner Name</th>
                 <th>Mobile</th>
                 <th>Email</th>
                <th>Created</th>
                 <th>Action</th>
                </tr>
              </thead>
                                    <tbody>
                <?php 
                $sno=1;
                $fetch_query=mysqli_query($conn,"select * from center where Status=0 order by id desc");
                while($data=mysqli_fetch_array($fetch_query))
                {
                ?>

                <tr class="gradeA">
                  <td><?=$sno++;?></td>
                  <td><?=$data['traningpartner'];?></td>
                  <td><?=$data['mobile'];?></td>
                  <td><?=$data['email'];?></td>
                  <td><?=date('d-m-Y',strtotime($data['created']));?></td>
                  <td class="center">
                    <a href="center_payments.php?id=<?=$data['id']?>"  class="btn btn-success btn-sm">Details</a>
                     <a href="blockcenter.php?id=<?=$data['id']?>&status=<?=$data['status']?>" onclick="return confirm('Are you sure?');" class="btn btn-primary btn-sm">Active</a>
                    <a href="blockcenter.php?del=<?=$data['id']?>" onclick="return confirm('Are you sure?');" class="btn btn-dark btn-sm">Delete</a>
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
