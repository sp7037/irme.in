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
if(isset($_POST['submit']))
{
  
  
   $upload=$_FILES['headphoto']['name'];
	$ext = pathinfo($upload, PATHINFO_EXTENSION);
	$file = basename($upload, ".".$ext);
	$file=md5($file);
    $imagename=$file.".".$ext;
	$uploadSize=$_FILES['headphoto']['size'];
	$uploadTmp=$_FILES['headphoto']['tmp_name'];
	$uploadType=$_FILES['headphoto']['type'];
	$image_size=@getimagesize($_FILES["headphoto"]["tmp_name"]);
	$dest="../img/header/" .$imagename;
 //  echo "$dest"; exit;
	// Image 1
	
	$upload1=$_FILES['image']['name'];
	$ext1 = pathinfo($upload1, PATHINFO_EXTENSION);
	$file1 = basename($upload1, ".".$ext1);
	$file1=md5($file1);
    $imagename1=$file1.".".$ext1;
	$uploadSize1=$_FILES['image']['size'];
	$uploadTmp1=$_FILES['image']['tmp_name'];
	$uploadType1=$_FILES['image']['type'];
	$image_size1=@getimagesize($_FILES["image"]["tmp_name"]);
	$dest1="../img/image1/" .$imagename1;
	
	
	// Image 2
	
	$upload2=$_FILES['image1']['name'];
	$ext2 = pathinfo($upload2, PATHINFO_EXTENSION);
	$file2 = basename($upload2, ".".$ext2);
	$file2=md5($file2);
    $imagename2=$file2.".".$ext2;
	$uploadSize2=$_FILES['image1']['size'];
	$uploadTmp2=$_FILES['image1']['tmp_name'];
	$uploadType2=$_FILES['image1']['type'];
	$image_size2=@getimagesize($_FILES["image1"]["tmp_name"]);
	$dest2="../img/image2/" .$imagename2;
	
	
	// Image 3
	
	
	$upload3=$_FILES['image2']['name'];
	$ext3 = pathinfo($upload3, PATHINFO_EXTENSION);
	$file3 = basename($upload3, ".".$ext3);
	$file3=md5($file3);
    $imagename3=$file3.".".$ext3;
	$uploadSize3=$_FILES['image2']['size'];
	$uploadTmp3=$_FILES['image2']['tmp_name'];
	$uploadType3=$_FILES['image2']['type'];
	$image_size3=@getimagesize($_FILES["image2"]["tmp_name"]);
	$dest3="../img/image3/" .$imagename3;
	
	
	// Image 4
	
	
	$upload4=$_FILES['image3']['name'];
	$ext4 = pathinfo($upload4, PATHINFO_EXTENSION);
	$file4 = basename($upload4, ".".$ext4);
	$file4=md5($file4);
    $imagename4=$file4.".".$ext4;
	$uploadSize4=$_FILES['image3']['size'];
	$uploadTmp4=$_FILES['image3']['tmp_name'];
	$uploadType4=$_FILES['image3']['type'];
	$image_size4=@getimagesize($_FILES["image3"]["tmp_name"]);
	$dest4="../img/image4/" .$imagename4;

	$traningpartner=trim($_POST['traningpartner']);
	$mobile=trim(trim($_POST['mobile']));
	$email=trim($_POST['email']);
	$age=trim($_POST['age']);
	$gender=trim($_POST['gender']);
	$qualification=trim($_POST['qualification']);
	$experience=trim($_POST['experience']);
	$addresspersonal=trim($_POST['addresspersonal']);
	$trainingaddress=trim($_POST['trainingaddress']);
	
	if(empty($traningpartner)){echo '<script>alert("Enter Training Partner");</script>';}
	else if(empty($mobile)){echo '<script>alert("Enter Mobile No");</script>';}
	elseif(empty($email)){echo '<script>alert("Please Enter Email");</script>';}
	elseif(!preg_match("/([\w\-]+\@[\w\-]+\.[\w\-]+)/",$email)) {echo '<script>alert("Please Enter Valid Email");</script>';}
	else if(empty($age)){echo '<script>alert("Enter Age");</script>';}
	else if(empty($qualification)){echo '<script>alert("Enter Qualification");</script>';}
	else if(empty($experience)){echo '<script>alert("Enter Experience");</script>';}
	else if(empty($addresspersonal)){echo '<script>alert("Enter Personal Address");</script>';}
	else if(empty($trainingaddress)){echo '<script>alert("Enter Training Address");</script>';}
	else if(empty($imagename)){echo '<script>alert("Enter Training Partner Head photos");</script>';}
	else if('image/jpeg'!=$uploadType && 'image/jpg'!=$uploadType && 'image/png'!=$uploadType){echo '<script>alert("Please upload Training Partner Head photo only jpeg,jpg,png image type");</script>';}
	else if($uploadSize>2097152){echo '<script>alert("Training Partner Head Size cannot be exceed 1 mb';}
	else if(empty($imagename1)){echo '<script>alert("Please Upload Aadhar Card");</script>';}
	else if('image/jpeg'!=$uploadType1 && 'image/jpg'!=$uploadType1 && 'image/png'!=$uploadType1 && 'application/pdf'!=$uploadType1){echo '<script>alert("Please upload Aadhar Card only jpeg,jpg,png,pdf image type");</script>';}
	else if($uploadSize1>2097152){echo '<script>alert("Aadhar Card Size cannot be exceed 1 mb';}
	else if(empty($imagename2)){echo '<script>alert("Please Upload High School Certificate");</script>';}
	else if('image/jpeg'!=$uploadType2 && 'image/jpg'!=$uploadType2 && 'image/png'!=$uploadType2 && 'application/pdf'!=$uploadType2){echo '<script>alert("Please upload High School Certificate only jpeg,jpg,png,pdf image type");</script>';}
    else if($uploadSize2>2097152){echo '<script>alert("High School Certificate Size cannot be exceed 1 mb';}
    else if(empty($imagename3)){echo '<script>alert("Please Upload Center Registration Certificate");</script>';}
    else if('application/pdf'!=$uploadType3){echo '<script>alert("Please upload Center Registration Certificate only pdf type");</script>';}
    else if($uploadSize3>2097152){echo '<script>alert("Center Registration Certificate Size cannot be exceed 1 mb';}
    else if(empty($imagename4)){echo '<script>alert("Please Upload Bank Account Passbook");</script>';}
    else if('image/jpeg'!=$uploadType4 && 'image/jpg'!=$uploadType4 && 'image/png'!=$uploadType4 && 'application/pdf'!=$uploadType4){echo '<script>alert("Please upload Bank Account Passbook only jpeg,jpg,png,pdf image type");</script>';}
    else if($uploadSize4>2097152){echo '<script>alert("Center Upload Bank Account Passbook Size cannot be exceed 1 mb';}
    else
    {
        $username='IRME'.rand(12346789,345214586);
        $password=rand(100000,100000000); 
	    $query=mysqli_query($conn,"insert into center set username='".$username."',traningpartner='".$traningpartner."',mobile='".$mobile."',email='".$email."',age='".$age."',gender='".$gender."',qualification='".$qualification."',experience='".$experience."',
	    addresspersonal='".$addresspersonal."',trainingaddress='".$trainingaddress."',headphoto='".$imagename."',image='".$imagename1."',image1='".$imagename2."',image2='".$imagename3."',image3='".$imagename4."',
	    password='".$password."',created='".$time."',amount='3000',transactionid='admin',orderid='admin',created_by='1',status='1'");
	    if($query)
	    { 
	        copy($uploadTmp,$dest);
	        copy($uploadTmp1,$dest1);
	        copy($uploadTmp2,$dest2);
	        copy($uploadTmp3,$dest3);
	        copy($uploadTmp4,$dest4);
	        echo '<script>alert("Add center Successfully")</script>';
	    }
    }
  
   
}






?>





<html class="no-js" lang="en">
<!--<![endif]-->

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Add Course</title>
    <meta name="description" content="">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="apple-touch-icon" href="apple-icon.png">
    <link rel="shortcut icon" href="favicon.ico">


    <link rel="stylesheet" href="vendors/bootstrap/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="vendors/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="vendors/themify-icons/css/themify-icons.css">
    <link rel="stylesheet" href="vendors/flag-icon-css/css/flag-icon.min.css">
    <link rel="stylesheet" href="vendors/selectFX/css/cs-skin-elastic.css">

    <link rel="stylesheet" href="assets/css/style.css">

    <link href='https://fonts.googleapis.com/css?family=Open+Sans:400,600,700,800' rel='stylesheet' type='text/css'>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>


</head>

<body>
    <!-- Left Panel -->

 <?php include('include/header.php'); ?>
	 <!-- Header-->

    

        <div class="content mt-3">
            <div class="animated fadeIn">


                <div class="row">
                  
                    <!--/.col-->

 <div class="col-lg-1">
 
 </div>
                    <div class="col-lg-10">
                        <div class="card">
                            <div class="card-header"><strong>Add Center</strong> <strong style="color:red"><?=$msg?></strong></div>
					
							<form method="POST" enctype="multipart/form-data">
                            <div class="card-body card-block">
                               
                                   <div class="col-lg-6">
                                       <lable style="color:red;">*</lable>
									<div class="form-group">
									<input name="traningpartner" type="text" placeholder="Enter Training Partner head name" class="form-control" required />
									</div>
									</div>
									
									<div class="col-lg-6">
									    <lable style="color:red;">*</lable>
									<div class="form-group">
									<input type="text"  class="form-control" name="mobile" placeholder="Enter Mobile" required />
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
									<input type="text"  class="form-control" name="age" placeholder="Enter Age" required />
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
									    <lable style="color:red;">*</lable>
									<div class="form-group">
									<input type="text"  class="form-control" name="experience" placeholder="Enter Education/training Experience" required />
									</div>
									</div>
									
									
									<div class="col-lg-6">
									    <lable>Training Partner Head photo<span style="color:red;">(Upload Only jpg/png) *</span></lable>
									<div class="form-group">
									<input type="file"  class="form-control" name="headphoto" class="form-control"  required />
									</div>
									</div>
								
									<div class="col-lg-6">
									       <lable style="color:red;">*</lable>
									<div class="form-group">
								 <textarea name="addresspersonal" placeholder="Enter Personal Address"  class="form-control" required="required"></textarea>
									</div>
									</div>
									
										<div class="col-lg-6">
										       <lable style="color:red;">*</lable>
									<div class="form-group">
								 <textarea name="trainingaddress" placeholder="Enter Training Address" class="form-control" required="required"></textarea>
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
                                   <lable> High School Certificate <br><span style="color:red;">(Max Size 1MB Formart: jpg/png/pdf)*</span></lable>   
                                    <input name="image1" type="file" class="form-control">
                                    </div>
                                    
                                    <div class="col-md-6">
                                    <lable> Center Registration Certificate  <br><span style="color:red;">(Max Size 1MB Formart: pdf only)*</span></lable>  
                                    <input name="image2" type="file" class="form-control">
                                    </div>
                                    
                                    <div class="col-md-6">
                                    <lable> Bank Account Passbook  <br><span style="color:red;">(Max Size 1MB Formart: jpg/png/pdf)*</span></lable> 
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
                               <!-- /#right-panel -->
                                <!-- Right Panel -->
</div>

                              




                            <script src="vendors/jquery/dist/jquery.min.js"></script>
                            <script src="vendors/popper.js/dist/umd/popper.min.js"></script>

                            <script src="vendors/jquery-validation/dist/jquery.validate.min.js"></script>
                            <script src="vendors/jquery-validation-unobtrusive/dist/jquery.validate.unobtrusive.min.js"></script>

                            <script src="vendors/bootstrap/dist/js/bootstrap.min.js"></script>
                            <script src="assets/js/main.js"></script>
</body>
</html>
