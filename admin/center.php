<?php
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
	echo '<script>alert("Status Update Sucessfully");</script>';
	echo '<script>window.location.href = "center.php";</script>';
	}
	else
	{
		$msg="Data Not Updated";
	}
}
$msg = '';

if(isset($_GET['del']))
{
    $id=trim($_GET['del']);
   
    $query=mysqli_query($conn,"delete from center  where id=".$id."");
	if($query)
	{
	    echo '<script>alert("Students Delete Successfully");</script>';
	    echo '<script>window.location.href = "students.php";</script>';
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
                                <strong class="card-title">Center List</strong>  <span style="color:red"><?=$msg?></span>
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
                 <th>Pay Status</th>
                 <th>Status</th>
                 <th>Action</th>
                </tr>
              </thead>
                                    <tbody>
                <?php 
                $sno=1;
                $fetch_query=mysqli_query($conn,"select * from center order by id desc");
                while($data=mysqli_fetch_array($fetch_query))
                {
                ?>

                <tr class="gradeA">
                  <td><?=$sno++;?></td>
                  <td><?=$data['traningpartner'];?></td>
                  <td><?=$data['mobile'];?></td>
                  <td><?=$data['email'];?></td>
                  <td><?=date('d-m-Y',strtotime($data['created']));?></td>
                  <td><span class="badge badge-<?=$data['pay_status']==1?'success':'danger';?>"><?=$data['pay_status']==1?'Paid':'UnPaid';?></span></td>
                  <td><span class="badge badge-<?=$data['status']==1?'success':'danger';?>"><?=$data['status']==1?'Active':'Not Active';?></span></td>
                  <td class="center">
                    <a href="center_payments.php?id=<?=$data['id']?>"  class="btn btn-primary btn-sm">Details</a>
                     <a href="center.php?id=<?=$data['id']?>&status=<?=$data['status']?>" onclick="return confirm('Are you sure?');" class="btn-sm btn btn-<?=$data['status']==1?'danger':'success';?>"><?=$data['status']==1?'Block':'Active';?></a>
                   <a href="center.php?del=<?=$data['id']?>" onclick="return confirm('Are you sure?');" class="btn btn-dark btn-sm">Delete</a>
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


    </div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>

<!-- Sidebar behaviour -->
<script src="assets/admin.js"></script>

</body>

</html>
