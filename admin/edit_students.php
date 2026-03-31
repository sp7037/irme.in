<?php
@ob_start();
@session_start();
include("include/config.php");

if($_SESSION['aid']=='' && $_SESSION['type']=='')
{
	header('location:index.php');
}
$time= date('Y-m-d H:i:s');
$msg="";
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id < 1) {
	header('location: activestudents.php');
	exit;
}
$res = mysqli_query($conn, "SELECT * FROM students WHERE id=" . $id);
$data = $res ? mysqli_fetch_array($res) : null;
if (!$data) {
	echo '<script>alert("Student not found."); window.location.href="activestudents.php";</script>';
	exit;
}
/*if(isset($_POST['submit']))
{
  
   $centerid=$_POST['centerid'];
    $courseid=$_POST['courseid'];
	$name=trim($_POST['name']);
	$fathername=trim($_POST['fathername']);
	$age=trim($_POST['age']);
	$mobile=trim($_POST['phone']);
	$email=trim($_POST['email']);
	$gender=trim($_POST['gender']);
	$qualification=trim($_POST['qualification']);
	$address=trim($_POST['address']);
	
	
       $query=mysqli_query($conn,"update students set centerid='".$centerid."',courseid='".$courseid."',name='".$name."',fathername='".$fathername."',phone='".$mobile."',
	    email='".$email."',age='".$age."',gender='".$gender."',qualification='".$qualification."',
	    address='".$address."' where id='".$id."'");
	    if($query)
	    { 
	       echo '<script>alert("Students Update Successfully")</script>';
	       echo '<script>window.location.href = "activestudents.php";</script>';
	    }
 
}*/

if(isset($_POST['submit'])){

  $centerid=$_POST['centerid'];
    $courseid=$_POST['courseid'];
	$name=trim($_POST['name']);
	$fathername=trim($_POST['fathername']);
	$age=trim($_POST['age']);
	$mobile=trim($_POST['phone']);
	$email=trim($_POST['email']);
	$gender=trim($_POST['gender']);
	$qualification=trim($_POST['qualification']);
	$address=trim($_POST['address']);
	$session=trim($_POST['session']);
  $newname='';
  $flag=1;
   if($_FILES['image']['name'] == '')
  {
       $query="update students set centerid='".$centerid."',courseid='".$courseid."',name='".$name."',fathername='".$fathername."',phone='".$mobile."',
	    email='".$email."',age='".$age."',gender='".$gender."',qualification='".$qualification."',
	    address='".$address."',session='".$session."' where id=".$id;
      
      if(mysqli_query($conn,$query))
      {
          echo '<script>alert("Students Update Successfully")</script>';
	      echo '<script>window.location.href = "activestudents.php";</script>';
      }
 
 }
 else 
 {
        $filename=$_FILES['image']['name'];
        $size=$_FILES['image']['size'];
		$temp=$_FILES['image']['tmp_name'];
		$type=$_FILES['image']['type'];
		$ext=strtolower(end(explode('.',$filename)));
		$extension=array("jpeg","jpg","png");
		$newname=date('m-d-Y_H:i:s').'_'.rand().'.'.$ext;
		
		if(!in_array($ext,$extension))
		{
			echo '<script>alert("please select Jpeg,Jpg,Png image");</script>';
			$flag=0;
		}else
		if($size > 2048000)
		{
			echo '<script>alert("please upload below 2048kb");</script>';
			$flag=0;
		}else
		{
		    move_uploaded_file($temp,"../simg/header/".$newname);
		    $flag=1;
		    // exit;
		} 
  
  if($flag==1)
  {
      $query="update students set centerid='".$centerid."',courseid='".$courseid."',name='".$name."',fathername='".$fathername."',phone='".$mobile."',
	    email='".$email."',age='".$age."',gender='".$gender."',qualification='".$qualification."',
	    address='".$address."',photo='".$newname."',session='".$session."' where id=".$id;
      
      if(mysqli_query($conn,$query))
      {
           echo '<script>alert("Students Update Successfully")</script>';
	       echo '<script>window.location.href = "activestudents.php";</script>';
      }
  }
  
 }
  
}





?>





<html class="no-js" lang="en">
<!--<![endif]-->

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Update Students</title>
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

 <div class="col-lg-1">
 
 </div>
                    <div class="col-lg-10">
                        <div class="card">
                            <div class="card-header"><strong>Add Students</strong> <strong style="color:red"><?=$msg?></strong></div>
					
							<form method="POST" enctype="multipart/form-data">
                            <div class="card-body card-block">
                               
                                   <div class="col-lg-6">
                                       <lable style="color:red;">*</lable>
									<div class="form-group">
							     	<input name="name" type="text" placeholder="Enter Name" class="form-control" required="required" value="<?=$data['name'];?>">
									</div>
									</div>
									
									
									  <div class="col-lg-6">
									      <lable style="color:red;">*</lable>
									<div class="form-group">
							     	 <input name="fathername" type="text" placeholder="Enter Father name" class="form-control" required="required" value="<?=$data['fathername'];?>">
									</div>
									</div>
									
									<div class="col-lg-6">
									    <lable style="color:red;">*</lable>
									<div class="form-group">
									  <select name="centerid" class="form-control">
                                        <option>Select Center</option> 
                                        <?php 
                                        $center=mysqli_query($conn,"select * from center where status=1 order by traningpartner");
                                        while($fetch_data=mysqli_fetch_array($center))
                                        {
                                        ?>
                                       
                                        <option value="<?=$fetch_data['id']?>" <?php if($fetch_data['id']==$data['centerid']){echo "selected";} ?>><?=$fetch_data['traningpartner']?></option>
                                        <?php } ?>
                                           </select>
									</div>
									</div>
									
									
									<div class="col-lg-6">
									    <lable style="color:red;">*</lable>
									<div class="form-group">
									 <select name="courseid" class="form-control">
                                        <option>Select Course</option> 
                                         <?php 
                                        $course=mysqli_query($conn,"select * from course where status=1 order by coursename");
                                        while($fetch=mysqli_fetch_array($course))
                                        {
                                        ?>
                                        <option value="<?=$fetch['id']?>" <?php if($fetch['id']==$data['courseid']){echo "selected";} ?>><?=$fetch['coursename']?></option>
                                        <?php } ?>
                                           </select>
									</div>
									</div>
									
									<div class="col-lg-6">
									    <lable style="color:red;">DOB *</lable>
									<div class="form-group">
									<input type="date"  class="form-control" name="age" placeholder="Enter DOB" value="<?=$data['age'];?>" required />
									</div>
									</div>
									
									
									<div class="col-lg-6">
									    <lable style="color:red;">*</lable>
									<div class="form-group">
									<input type="text"  class="form-control" name="email" placeholder="Enter Email" value="<?=$data['email'];?>" required />
									</div>
									</div>
									
									
									
									
										<div class="col-lg-6">
										    <lable style="color:red;">*</lable>
									<div class="form-group">
									<input type="text"  class="form-control" name="phone"  value="<?=$data['phone'];?>" placeholder="Enter Phone" required />
									</div>
									</div>
									
									<div class="col-lg-6">
									    <lable style="color:red;">*</lable>
									<div class="form-group">
									<select class="form-control" name="gender">
                                           <option>Select gender</option>
                                           <option value="Male" <?php if($data['gender']=='Male'){echo "selected";}?>>Male</option>
                                           <option value="Female" <?php if($data['gender']=='Female'){echo "selected";}?>>Female</option>
                                           </select>
									</div>
									</div>
									
									
									
											<div class="col-lg-6">
									    <lable style="color:red;">(optional)</lable>
									<div class="form-group">
									<input type="text"  class="form-control" name="session" value="<?=$data['session'];?>" placeholder="Enter Session" />
									</div>
									</div>
									
									
									<div class="col-lg-6">
									    <lable style="color:red;">*</lable>
									<div class="form-group">
									<input type="text"  class="form-control" name="qualification" placeholder="Enter Qualification" value="<?=$data['qualification'];?>" required />
									</div>
									</div>
									
								
								
									
										<div class="col-lg-12">
										       <lable style="color:red;">*</lable>
									<div class="form-group">
								 <textarea name="address" placeholder="Enter Address" class="form-control" required="required"><?=$data['address'];?></textarea>
									</div>
									</div>
									
							
										<div class="col-lg-6">
									
									<div class="form-group">
								    <input type="file" class="form-control"  name="image"/> <img src="../simg/header/<?=$data['photo']?>" style="width:50px;height:50px">
									</div>
									</div>
									
								
									<div class="form-group" style="text-align:center;">
										
										<input type="submit" style="margin-top:50px;" class="btn btn-primary" name="submit" value="Update">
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
                            <!-- Sidebar behaviour -->
                            <script src="assets/admin.js"></script>
</body>
</html>
