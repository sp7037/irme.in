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
    $query=mysqli_query($conn,"update students set status='".$acstat."' where id=".$id."");
	if($query)
	{
	echo '<script>alert("Status Changed Sucessfully");</script>';
	echo '<script>window.location.href = "students.php";</script>';
	}
	else
	{
		$msg="Data Not Updated";
	}
}
$msg = '';
if(isset($_GET['del']))
{
    // Ensure we only ever delete a single, specific student row by numeric ID
    $id = isset($_GET['del']) ? (int) $_GET['del'] : 0;
    if ($id > 0) {
        $query = mysqli_query($conn,"DELETE FROM students WHERE id={$id} LIMIT 1");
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
}

?>
<!DOCTYPE html>
<html class="no-js" lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Students List</title>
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
<!-- Main Content - This will be positioned correctly now -->
<div class="content mt-3">
    <div class="animated fadeIn">
        <div class="row">
            <div class="col-md-12" id="printableArea">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div>
                            <strong class="card-title">Paid Students List</strong>  
                            <span style="color:red"><?=$msg?></span>
                        </div>
                        <a href="add_students.php" class="btn btn-primary btn-sm">Add New Student</a>
                    </div>
                    
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="bootstrap-data-table-export" class="table table-striped table-bordered" style="font-size: 13px;">
                                <thead>
                                    <tr>
                                        <th>S. No.</th>
                                        <th>Name</th>
                                        <th>Mobile</th>
                                        <th>Center Name</th>
                                        <th>Course</th>
                                        <th>Created</th>
                                        <th>Pay Status</th>
                                        <th>Pay Type</th>
                                        <th>Amount Paid</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $sno=1;
                                    $fetch_query=mysqli_query($conn,"select * from students order by id desc");
                                    while($data=mysqli_fetch_array($fetch_query))
                                    {
                                        $center=mysqli_fetch_array(mysqli_query($conn,"select * from center where id='".$data['centerid']."'"));
                                        $course=mysqli_fetch_array(mysqli_query($conn,"select * from course where id='".$data['courseid']."'"));
                                    ?>
                                    <tr class="gradeA">
                                        <td><?=$sno++;?></td>
                                        <td><?=$data['name'];?></td>
                                        <td><?=$data['phone'];?></td>
                                        <td><?=$center['traningpartner'];?></td>
                                        <td><?=$course['coursename'];?></td>
                                        <td><?=date('d-m-Y',strtotime($data['created']));?></td>
                                        <td><span class="badge badge-<?=$data['pay_status']!=0?'success':'danger';?>"><?=$data['pay_status']!=0?'Paid':'UnPaid';?></span></td>
                                        <td><?php if($data['pay_status']==1){echo 'Full';}?> <?php  if($data['pay_status']==4){echo 'Half';}?></td>
                                        <td><?=$data['amount'];?> </td>
                                        <td><span class="badge badge-<?=$data['status']==1?'success':'danger';?>"><?=$data['status']==1?'Active':'Not Active';?></span></td>
                                        <td class="center">
                                            <a href="students_payments.php?id=<?=$data['id']?>"  class="btn btn-primary btn-sm">Details</a>
                                            <a href="students.php?id=<?=$data['id']?>&status=<?=$data['status']?>" onclick="return confirm('Are you sure?');" class="btn-sm btn btn-<?=$data['status']==1?'danger':'success';?>"><?=$data['status']==1?'Block':'Active';?></a>
                                            <a href="students.php?del=<?=$data['id']?>" onclick="return confirm('Are you sure?');" class="btn btn-dark btn-sm">Delete</a>
                                        </td>
                                    </tr>
                                    <?php }?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div><!-- .animated -->
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>

<!-- Sidebar behaviour -->
<script src="assets/admin.js"></script>
</body>
</html>