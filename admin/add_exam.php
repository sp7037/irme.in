<?php

include("include/config.php");

if($_SESSION['aid']=='' && $_SESSION['type']=='')
{
	header('location:index.php');
}
$time= date('Y-m-d H:i:s');
$msg="";
if(isset($_POST['submit']))
{
  
    $course=trim($_POST['course']);
    $examname=trim($_POST['examname']);
    $semester=trim($_POST['semester']);
    $examdate=trim($_POST['examdate']);
    $duration=trim($_POST['duration']);
    $marks=trim($_POST['marks']);
    $date = $examdate;
    $currentDate = strtotime($date);
    $futureDate = $currentDate+(60*$duration);
    $formatDate = date("Y-m-d H:i:s", $futureDate);
    $query=mysqli_query($conn,"insert into exam set courseid='".$course."',examname='".$examname."',created='".$time."',semester='".$semester."',duration='".$duration."',
    examdate='".$examdate."',marks='".$marks."',endtime='".$formatDate."'");
    if($query)
    {
       echo '<script>alert("Exam Added Successfully");</script>';
	   echo '<script>window.location.href = "examlist.php";</script>';
    }
    else
    {
         echo '<script>alert("Exam Added Not Successfully");</script>';
    }
}

?>

<html class="no-js" lang="en">
<!--<![endif]-->

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Add Question</title>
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
                  
                    <!--/.col-->

 <div class="col-lg-2">
 
 </div>
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header"><strong>Add Exam</strong> <strong style="color:red"><?=$msg?></strong></div>
					
							<form method="POST" enctype="multipart/form-data">
                            <div class="card-body card-block">
                               
                                
								   <lable>Exam Name</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="examname" placeholder="Enter Exam Name" required />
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
									<option value="<?=$fetch['id'];?>"><?=$fetch['coursename'];?></option>
									<?php } ?>
									</select>
									</div>
									
									   <lable>Semester</lable>   <br>
									<div class="form-group">
									<select name="semester" class="form-control">
									<option>Select Semester</option>    
								    <option value="1">1</option>
								    <option value="2">2</option>
								    <option value="3">3</option>
								    <option value="4">4</option>
								    <option value="5">5</option>
								    <option value="6">6</option>
									</select>
									</div>
									
									 <lable>Exam Date</lable>   <br>
									<div class="form-group">
									<input type="datetime-local"  class="form-control" name="examdate" required />
									</div>
									
									<lable>Duration</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="duration" pleaceholder="Enter Exam Duration" required/>
									</div>
									
									<lable>Marks</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="marks" pleaceholder="Enter Exam Marks" required/>
									</div>
									
									<div class="form-group" style="text-align:center">
										
										<input type="submit" class="btn btn-primary" name="submit" value="Submit">
									</div>			
													</form>
                                                </div>
                                            </div>

										  </div>
                                        </div><!-- .animated -->
                                    </div><!-- .content -->
                               <!-- /#right-panel -->
                                <!-- Right Panel -->
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>
<script src="assets/admin.js"></script>
</body>
</html>
