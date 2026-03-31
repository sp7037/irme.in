<?php
include("include/config.php");
if($_SESSION['aid']=='' && $_SESSION['type']=='')
{
  header('location:index.php');
}

if(isset($_POST['submit']))
{
  
    $course=trim($_POST['course']);
    $examname=trim($_POST['examname']);
    $duration=trim($_POST['duration']);
    $examdate=trim($_POST['examdate']);
    $marks=trim($_POST['marks']);
    $date = $examdate;
    $currentDate = strtotime($date);
    $futureDate = $currentDate+(60*$duration);
    $formatDate = date("Y-m-d H:i:s", $futureDate);
    
    if($examdate!=''){
    $query=mysqli_query($conn,"update exam set courseid='".$course."',examname='".$examname."',duration='".$duration."',examdate='".$examdate."',marks='".$marks."',endtime='".$formatDate."',created='".$time."' where id='".$_GET['id']."'");
    }else
    {
         $query=mysqli_query($conn,"update exam set courseid='".$course."',examname='".$examname."',duration='".$duration."',marks='".$marks."',created='".$time."' where id='".$_GET['id']."'");
    }
    
    if($query)
    {
       echo '<script>alert("Exam Updated Successfully");</script>';
        echo '<script>window.location.href = "examlist.php";</script>';
    }
    else
    {
         echo '<script>alert("Exam Updated Not Successfully");</script>';
    }
}
$msg="";

if(isset($_GET['status']) && isset($_GET['id']))
{
    $id=trim($_GET['id']);
    $status=trim($_GET['status']);
    $acstat=$status==1?0:1;
    $query=mysqli_query($conn,"update exam set status='".$acstat."' where id=".$id."");
	if($query)
	{
		$msg="Data Updated Successfully";
	}
	else
	{
		$msg="Data Not Updated";
	}
}
?>
<html class="no-js" lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Un Active User</title>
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
                    $indata=mysqli_fetch_assoc(mysqli_query($conn,"select * from exam where id=".$_GET['id'].""));
                    ?>
                    <div class="col-lg-2"></div>
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header"><strong>Update Exam</strong> <strong style="color:red"></strong></div>
						<form method="POST" enctype="multipart/form-data">
                            <div class="card-body card-block">
								   <lable>Exam Name</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="examname" value="<?=$indata['examname'];?>" placeholder="Enter Exam Name" required />
									</div>
									<lable>Course</lable>   <br>
									<div class="form-group">
									<select name="course" class="form-control">
									<option>Select Course</option>    
									<?php 
									$query=mysqli_query($conn,"select * from course where status=1");
									while($fetch=mysqli_fetch_array($query))
									{
									?>
									<option value="<?=$fetch['id'];?>" <?php if($fetch['id']==$indata['courseid']) {echo "selected";}?>><?=$fetch['coursename'];?></option>
									<?php } ?>
									</select>
									</div>
									<lable>Exam Date</lable>   <br>
									<div class="form-group">
									<input type="datetime-local"  class="form-control" name="examdate" />
									</div>
									
									<lable>Duration</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="duration" pleaceholder="Enter Exam Duration" value="<?=$indata['duration'];?>" required/>
									</div>
									
										<lable>Marks</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="marks" value="<?=$indata['marks'];?>" pleaceholder="Enter Exam Marks" required/>
									</div>
									
									<div class="form-group" style="text-align:center">
										
										<input type="submit" class="btn btn-primary" name="submit" value="Submit">
									</div>			
													</form>
                                                </div>
                                            </div><?php } ?>
                                            </div>
                    <div class="col-md-12" id="printableArea">
                        <div class="card">
                             <div class="card-header">
                            <strong class="card-title">Exam List</strong>  <span style="color:red"><?=$msg?></span>
							</div>   
                <div class="card-body">
                <table id="bootstrap-data-table-export" class="table table-striped table-bordered" style="font-size: 13px;">
                <thead>
                <tr>
                  <th>S. No.</th>
                 <th>Course Name</th>
                 <th>Exam Name</th>
                 <th>Created</th>
                 <th>Status</th>
                 <th>Action</th>
                </tr>
                </thead>
                <tbody>
                <?php 
                $sno=1;
                $fetch_query=mysqli_query($conn,"select * from exam order by id desc");
                while($data=mysqli_fetch_array($fetch_query))
                {
                $tdepo=mysqli_fetch_array(mysqli_query($conn,"select * from course where id=".$data['courseid'].""));
                ?>
                <tr class="gradeA">
                  <td><?=$sno++;?></td>
                  <td><?=$tdepo['coursename'];?></td>
                  <td><?=$data['examname'];?></td>
                  <td><?=date('d-m-Y',strtotime($data['created']));?></td>
                  <td><span class="badge badge-<?=$data['status']==1?'success':'danger';?>"><?=$data['status']==1?'Active':'De Active';?></span></td>
                  <td class="center">
                    <a href="examlist.php?id=<?=$data['id']?>&status=<?=$data['status']?>" class="btn btn-success btn-sm" style="background:#566062;border:#566062;" onclick="return confirm('Are you sure?');">Status</a>
                    <a href="examlist.php?id=<?=$data['id']?>" class="btn btn-success btn-sm" onclick="return confirm('Are you sure Want to Edit?');">Edit</a>
                    <a href="add_question.php?id=<?=$data['id']?>" class="btn btn-success btn-sm" style="background:#5969DB;border:#5969DB;" onclick="return confirm('Are you sure?');">Add Ques</a>
                    <a href="view_question.php?vid=<?=$data['id']?>" class="btn btn-success btn-sm" style="background:#0099FF;border:#0099FF;" onclick="return confirm('Are you sure?');">View Ques</a>
                    <a href="stu_list.php?sid=<?=$data['id']?>" class="btn btn-success btn-sm" style="background:#12653E;border:#12653E;" onclick="return confirm('Are you sure?');">Assign</a>
                </tr>
              <?php }?>
              </tbody>
                </table>
                </div>
                </div>
                </div>
                </div>
            </div>
        </div>
    </div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>
<script src="assets/admin.js"></script>
</body>
</html>
