<?php
@ob_start();
@session_start();
include("include/config.php");
require_once dirname(__DIR__) . '/include/student_application.php';
irme_student_application_ensure_schema($conn);

if($_SESSION['aid']=='' && $_SESSION['type']=='')
{
	header('location:index.php');
}
$time= date('Y-m-d H:i:s');
$msg="";
if(isset($_POST['submit']))
{
  
  
     @$msg='';
    $upload=$_FILES['photo']['name'];
	$ext = pathinfo($upload, PATHINFO_EXTENSION);
	$file = basename($upload, ".".$ext);
	$file=date('m-d-Y_H:i:s').'_'.md5($file);
    $imagename=$file.".".$ext;
	$uploadSize=$_FILES['photo']['size'];
	$uploadTmp=$_FILES['photo']['tmp_name'];
	$uploadType=$_FILES['photo']['type'];
	$dest="../simg/header/" .$imagename;
   
	// Image 1
	
	$upload1=$_FILES['image']['name'];
	$ext1 = pathinfo($upload1, PATHINFO_EXTENSION);
	$file1 = basename($upload1, ".".$ext1);
	$file1=date('y-d-m_H:i:s').'_'.md5($file1);
    $imagename1=$file1.".".$ext1;
	$uploadSize1=$_FILES['image']['size'];
	$uploadTmp1=$_FILES['image']['tmp_name'];
	$uploadType1=$_FILES['image']['type'];
	$dest1="../simg/image1/" .$imagename1;
	
	
	// Image 2
	
	$upload2=$_FILES['image1']['name'];
	$ext2 = pathinfo($upload2, PATHINFO_EXTENSION);
	$file2 = basename($upload2, ".".$ext2);
	$file2=date('y-d-m').'_'.md5($file2);
    $imagename2=$file2.".".$ext2;
	$uploadSize2=$_FILES['image1']['size'];
	$uploadTmp2=$_FILES['image1']['tmp_name'];
	$uploadType2=$_FILES['image1']['type'];
	$dest2="../simg/image2/" .$imagename2;
	
	
	// Image 3
	
	
	$upload3=$_FILES['image2']['name'];
	$ext3 = pathinfo($upload3, PATHINFO_EXTENSION);
	$file3 = basename($upload3, ".".$ext3);
	$file3=date('y-m-d').'_'.md5($file3);
    $imagename3=$file3.".".$ext3;
	$uploadSize3=$_FILES['image2']['size'];
	$uploadTmp3=$_FILES['image2']['tmp_name'];
	$uploadType3=$_FILES['image2']['type'];
	$dest3="../simg/image3/" .$imagename3;
	
	
	// Image 4
	
	
	$upload4=$_FILES['image3']['name'];
	$ext4 = pathinfo($upload4, PATHINFO_EXTENSION);
	$file4 = basename($upload4, ".".$ext4);
	$file4=date('y-m-d_H:i:s').'_'.md5($file4);
    $imagename4=$file4.".".$ext4;
	$uploadSize4=$_FILES['image3']['size'];
	$uploadTmp4=$_FILES['image3']['tmp_name'];
	$uploadType4=$_FILES['image3']['type'];
	$dest4="../simg/image4/" .$imagename4;
	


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
	
	
	if(empty($name)){echo '<script>alert("Enter Training Partner");</script>';}
	else if(empty($fathername)){echo '<script>alert("Enter Father Name");</script>';}
	else if(empty($mobile)){echo '<script>alert("Enter Mobile No");</script>';}
	elseif(empty($email)){echo '<script>alert("Please Enter Email");</script>';}
	elseif(!preg_match("/([\w\-]+\@[\w\-]+\.[\w\-]+)/",$email)) {echo '<script>alert("Please Enter Valid Email");</script>';}
	else if(empty($age)){echo '<script>alert("Enter Age");</script>';}
	else if(empty($qualification)){echo '<script>alert("Enter Qualification");</script>';}
	else if(empty($address)){echo '<script>alert("Enter  Address");</script>';}
	else if(empty($imagename)){echo '<script>alert("Upload Students Front Face photos");</script>';}
	else if('image/jpeg'!=$uploadType && 'image/jpg'!=$uploadType && 'image/png'!=$uploadType && 'image/gif'!=$uploadType){echo '<script>alert("Please upload Front Face Photo only jpeg,jpg,png,gif image type");</script>';}
	else if($uploadSize>10485760){echo '<script>alert("Students Front Face Size cannot be exceed 10 mb';}
	else if(empty($imagename1)){echo '<script>alert("Please Upload Aadhar Card");</script>';}
	else if('image/jpeg'!=$uploadType1 && 'image/jpg'!=$uploadType1 && 'image/png'!=$uploadType1 && 'application/pdf'!=$uploadType1){echo '<script>alert("Please upload Aadhar Card only jpeg,jpg,png,pdf image type");</script>';}
	else if($uploadSize1>2097152){echo '<script>alert("Aadhar Card Size cannot be exceed 1 mb';}
	else if(empty($imagename2)){echo '<script>alert("Please Upload 10th Certificate");</script>';}
	else if('image/jpeg'!=$uploadType2 && 'image/jpg'!=$uploadType2 && 'image/png'!=$uploadType2 && 'application/pdf'!=$uploadType2){echo '<script>alert("Please upload 10th Certificate only jpeg,jpg,png,pdf image type");</script>';}
    else if($uploadSize2>2097152){echo '<script>alert("10th Certificate Size cannot be exceed 1 mb';}
    else
    {
        $username='IRME'.rand(12346789,345214586);
        $password=rand(100000,100000000); 
	    $query=mysqli_query($conn,"insert into students set centerid='".$centerid."',courseid='".$courseid."',username='".$username."',name='".$name."',fathername='".$fathername."',phone='".$mobile."',
	    email='".$email."',age='".$age."',gender='".$gender."',qualification='".$qualification."',
	    address='".$address."',photo='".$imagename."',image='".$imagename1."',image1='".$imagename2."',image2='".$imagename3."',image3='".$imagename4."',
	    password='".$password."',created='".$time."',transactionid='admin',orderid='admin',created_by='1',status='1',application_status='approved',session='".$session."'");
	    if($query)
	    { 
            // Ensure upload directories exist (local & live)
            foreach ([$dest, $dest1, $dest2, $dest3, $dest4] as $path) {
                $dir = dirname($path);
                if (!is_dir($dir)) {
                    @mkdir($dir, 0777, true);
                }
            }

	        if (!empty($uploadTmp) && is_uploaded_file($uploadTmp)) {
	            @copy($uploadTmp,$dest);
	        }
	        if (!empty($uploadTmp1) && is_uploaded_file($uploadTmp1)) {
	            @copy($uploadTmp1,$dest1);
	        }
	        if (!empty($uploadTmp2) && is_uploaded_file($uploadTmp2)) {
	            @copy($uploadTmp2,$dest2);
	        }
	        // Optional documents: only copy if provided
	        if (!empty($uploadTmp3) && is_uploaded_file($uploadTmp3)) {
	            @copy($uploadTmp3,$dest3);
	        }
	        if (!empty($uploadTmp4) && is_uploaded_file($uploadTmp4)) {
	            @copy($uploadTmp4,$dest4);
	        }
	        echo '<script>alert("Add Students Successfully"); window.location.href="activestudents.php";</script>';
	        exit;
	    }
    }
  
   
}






?>





<html class="no-js" lang="en">
<!--<![endif]-->

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Add Students</title>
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
							     	<input name="name" type="text" placeholder="Enter Name" class="form-control" required="required">
									</div>
									</div>
									
									
									  <div class="col-lg-6">
									      <lable style="color:red;">*</lable>
									<div class="form-group">
							     	 <input name="fathername" type="text" placeholder="Enter Father name" class="form-control" required="required">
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
                                       
                                        <option value="<?=$fetch_data['id']?>"><?=$fetch_data['traningpartner']?></option>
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
                                        <option value="<?=$fetch['id']?>"><?=$fetch['coursename']?></option>
                                        <?php } ?>
                                           </select>
									</div>
									</div>
									
									<div class="col-lg-6">
									    <lable style="color:red;">DOB *</lable>
									<div class="form-group">
									<input type="date"  class="form-control" name="age" placeholder="Enter DOB" required />
									</div>
									</div>
									
									
									<div class="col-lg-6">
									    <lable style="color:red;">*</lable>
									<div class="form-group">
									<input type="text"  class="form-control" name="email" placeholder="Enter Email" required />
									</div>
									</div>
									
									
									
									
										<div class="col-lg-6">
										    <lable style="color:red;">*</lable>
									<div class="form-group">
									<input type="text"  class="form-control" name="phone" placeholder="Enter Phone" required />
									</div>
									</div>
									
									<div class="col-lg-6">
									    <lable style="color:red;">*</lable>
									<div class="form-group">
									<select class="form-control" name="gender">
                                           <option>Select gender</option>
                                           '<option value="Male">Male</option>
                                           <option value="Female">Female</option>
                                           </select>
									</div>
									</div>
									
									<div class="col-lg-6">
									    <lable style="color:red;">*</lable>
									<div class="form-group">
									<input type="text"  class="form-control" name="qualification" placeholder="Enter Qualification" required />
									</div>
									</div>
									
										<div class="col-lg-6">
									    <lable style="color:red;">(optional)</lable>
									<div class="form-group">
									<input type="text"  class="form-control" name="session" placeholder="Enter Session" />
									</div>
									</div>
									
									<div class="col-lg-12">
									    <lable>Students Recent Front Face Color Photo <br> <span style="color:red;"> Max Size 100KB Format:- PNG/JPG * </span></lable>
									<div class="form-group">
									<input type="file"  class="form-control" name="photo" class="form-control"  required />
									</div>
									</div>
								
								
									
										<div class="col-lg-12">
										       <lable style="color:red;">*</lable>
									<div class="form-group">
								 <textarea name="address" placeholder="Enter Address" class="form-control" required="required"></textarea>
									</div>
									</div>
									
									 <div class="col-lg-12">
                                    <h6 style="text-align:center;margin-top:10px;">Documents Upload</h6>
                                    </div>
								
								
								    <div class="col-lg-6">
								    <lable>Aadhar Card <br><span style="color:red;">(Max Size 1MB Formart: jpg/png/pdf) *</span></lable>  
                                    <input name="image" type="file" class="form-control">
                                    </div>
                                    
                                    <div class="col-md-6">
                                    <lable>10th Certificate  <br><span style="color:red;">(Max Size 1MB Formart: jpg/png/pdf) *</span></lable>  
                                    <input name="image1" type="file" class="form-control">
                                    </div>
                                    
                                    <div class="col-md-6">
                                    <lable>12th Certificate <span style="color:green;">(Optional)</span></lable>    
                                    <input name="image2" type="file" class="form-control">
                                    </div>
                                    
                                    <div class="col-md-6">
                                   <lable>Heigher Qualification Proof <span style="color:green;">(Optional)</span></lable>  
                                    <input name="image3" type="file" class="form-control">
                                    </div>
								
							
                                        
									<div class="form-group" style="text-align:center;">
										
										<input type="submit" style="margin-top:50px;" class="btn btn-primary" name="submit" value="Submit">
									</div>			
													</form>
                                                </div>
                                            </div>

										  </div>
                                        </div><!-- .animated -->
                                    </div><!-- .content -->
                              
                            <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
                            <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>
                            <!-- Sidebar behaviour -->
                            <script src="assets/admin.js"></script>
</body>
</html>
