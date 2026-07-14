<?php 
session_start();
include('include/config.php');

function student_confirmation($traningpartner,$email,$username,$password)
	{
		$subject = "Cneter Registration Confirmation From IRME";
		$headers = "From: soripatti@gmail.com \r\n";
		$headers .= "Reply-To: soripatti@gmail.com \r\n";
		$headers .= "MIME-Version: 1.0\r\n";
		$headers .= "Content-Type: text/html; charset=ISO-8859-1\r\n";

		$message = '<html><body>';
		$message.='<div style="width:550px;">';
		$message.='<div  style="background-color:#6CC091; color:#fff; padding:10px; font-weight:bold;"> Confirmation Email From IRME </div>';
		$message.='<div style="background-color:#fff; font-weight:bold;"><h2 style="color:black;">Welcome :- '.$traningpartner.' To IRME </h2>';
		$message.='<div style="background-color:#fff; font-weight:bold;"><h2 style="color:black;">Your Username Is:- '.$username.' </h2>';
		$message.='<div style="background-color:#fff; font-weight:bold;"><h2 style="color:black;">Your Username Is:- '.$password.' </h2>';
		$message.='<p style="margin-bottom:60px; margin-top:60px;">Thanku For Trust With IRME IF you have any queries Please Contact Us.</p>';
		$message.='<strong style="background-color:#6CC091;  padding:16px; margin:124px;">';
		
		
		$message.='</strong>';
		$message.='<p style="margin-top:60px;">If you have not signup to irme.com, please ignore this email</p>';
		$message.='<p style="margin-top:30px; margin-bottom:30px;">Thanks</p>';
		$message.='</div>';
		$message.='<div  style="background-color:#6CC091; color:#fff; padding:10px; font-weight:bold;"> The team at IRME</div>';
		$message.='</div>';
		$message.='</body></html>';
       mail($email,$subject,$message,$headers);
	}













if(isset($_POST['submit']))
{
    
    $imagename=$imagename1=$imagename2=$imagename3=$imagename4='';
    
    if($_FILES['headphoto']['tmp_name'])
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
    	$dest="img/header/" .$imagename;
    }
	// Image 1
    if($_FILES['image']['tmp_name'])
    {
    	$upload1=$_FILES['image']['name'];
    	$ext1 = pathinfo($upload1, PATHINFO_EXTENSION);
    	$file1 = basename($upload1, ".".$ext1);
    	$file1=md5($file1);
        $imagename1=$file1.".".$ext1;
    	$uploadSize1=$_FILES['image']['size'];
    	$uploadTmp1=$_FILES['image']['tmp_name'];
    	$uploadType1=$_FILES['image']['type'];
    	$image_size1=@getimagesize($_FILES["image"]["tmp_name"]);
    	$dest1="img/image1/" .$imagename1;
    }
	
    	// Image 2
    if($_FILES['image1']['tmp_name'])
    {	
    	$upload2=$_FILES['image1']['name'];
    	$ext2 = pathinfo($upload2, PATHINFO_EXTENSION);
    	$file2 = basename($upload2, ".".$ext2);
    	$file2=md5($file2);
        $imagename2=$file2.".".$ext2;
    	$uploadSize2=$_FILES['image1']['size'];
    	$uploadTmp2=$_FILES['image1']['tmp_name'];
    	$uploadType2=$_FILES['image1']['type'];
    	$image_size2=@getimagesize($_FILES["image1"]["tmp_name"]);
    	$dest2="img/image2/" .$imagename2;
    }	
    	
    	// Image 3
    	
    if($_FILES['image2']['tmp_name'])
    {	
    	$upload3=$_FILES['image2']['name'];
    	$ext3 = pathinfo($upload3, PATHINFO_EXTENSION);
    	$file3 = basename($upload3, ".".$ext3);
    	$file3=md5($file3);
        $imagename3=$file3.".".$ext3;
    	$uploadSize3=$_FILES['image2']['size'];
    	$uploadTmp3=$_FILES['image2']['tmp_name'];
    	$uploadType3=$_FILES['image2']['type'];
    	$image_size3=@getimagesize($_FILES["image2"]["tmp_name"]);
    	$dest3="img/image3/" .$imagename3;
    }
    	
    	// Image 4
    	
    if($_FILES['image3']['tmp_name'])
    {	
    	$upload4=$_FILES['image3']['name'];
    	$ext4 = pathinfo($upload4, PATHINFO_EXTENSION);
    	$file4 = basename($upload4, ".".$ext4);
    	$file4=md5($file4);
        $imagename4=$file4.".".$ext4;
    	$uploadSize4=$_FILES['image3']['size'];
    	$uploadTmp4=$_FILES['image3']['tmp_name'];
    	$uploadType4=$_FILES['image3']['type'];
    	$image_size4=@getimagesize($_FILES["image3"]["tmp_name"]);
    	$dest4="img/image4/" .$imagename4;
    }


	$traningpartner=trim($_POST['traningpartner']);
	$mobile=trim(trim($_POST['mobile']));
	$email=trim($_POST['email']);
	$age=trim($_POST['age']);
	$gender=trim($_POST['gender']);
	$qualification=trim($_POST['qualification']);
	$experience=trim($_POST['experience']);
	$addresspersonal=trim($_POST['addresspersonal']);
	$trainingaddress=trim($_POST['trainingaddress']);
	$pan=trim($_POST['pan']);
	
	if(empty($traningpartner)){echo '<script>alert("Enter Training Partner");</script>';}
	else if(empty($mobile)){echo '<script>alert("Enter Mobile No");</script>';}
	elseif(empty($email)){echo '<script>alert("Please Enter Email");</script>';}
	elseif(!preg_match("/([\w\-]+\@[\w\-]+\.[\w\-]+)/",$email)) {echo '<script>alert("Please Enter Valid Email");</script>';}
	else if(empty($age)){echo '<script>alert("Enter Age");</script>';}
	else if(empty($qualification)){echo '<script>alert("Enter Qualification");</script>';}
	else if(empty($experience)){echo '<script>alert("Enter Experience");</script>';}
	else if(empty($addresspersonal)){echo '<script>alert("Enter Personal Address");</script>';}
	else if(empty($trainingaddress)){echo '<script>alert("Enter Training Address");</script>';}
	else if(empty($pan)){echo '<script>alert("Enter Pancard No.");</script>';}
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
        $existingCenterId = 0;
        $mobileDigits = preg_replace('/\D+/', '', $mobile);
        $centerDupStmt = mysqli_prepare($conn, "SELECT id FROM center WHERE mobile = ? AND email = ? AND created >= DATE_SUB(NOW(), INTERVAL 10 MINUTE) ORDER BY id DESC LIMIT 1");
        if ($centerDupStmt) {
            mysqli_stmt_bind_param($centerDupStmt, 'ss', $mobile, $email);
            if (mysqli_stmt_execute($centerDupStmt)) {
                mysqli_stmt_bind_result($centerDupStmt, $existingCenterId);
                mysqli_stmt_fetch($centerDupStmt);
            }
            mysqli_stmt_close($centerDupStmt);
        }
        if ((int) $existingCenterId > 0) {
            $_SESSION['lastid'] = (int) $existingCenterId;
            header("location:pay.php");
            exit;
        }

        $username='IRME'.rand(12346789,345214586);
        $password=rand(100000,100000000); 
	    $query=mysqli_query($conn,"insert into center set username='".$username."',traningpartner='".$traningpartner."',mobile='".$mobile."',email='".$email."',age='".$age."',gender='".$gender."',qualification='".$qualification."',experience='".$experience."',
	    addresspersonal='".$addresspersonal."',trainingaddress='".$trainingaddress."',pan='".$pan."',headphoto='".$imagename."',image='".$imagename1."',image1='".$imagename2."',image2='".$imagename3."',image3='".$imagename4."',
	    password='".$password."',created='".$time."',amount='3000'");
        if($query) {
        copy($uploadTmp,$dest);
        copy($uploadTmp1,$dest1);
        copy($uploadTmp2,$dest2);
        copy($uploadTmp3,$dest3);
        copy($uploadTmp4,$dest4); 
        $last_id = $conn->insert_id;
        $_SESSION['lastid']=$last_id;
        try {
            require_once __DIR__ . '/include/central_lead_capture.php';
            $sync = central_lead_capture($conn, [
                '_handler' => 'center_registration',
                'source' => 'center_registration',
                'form_context' => 'center_registration',
                'cta_location' => 'center_registration_form',
                'name' => $traningpartner,
                'mobile' => $mobileDigits !== '' ? $mobileDigits : $mobile,
                'email' => $email,
                'course' => 'Training Center Registration',
                'state' => '',
                'city' => '',
                'qualification' => $qualification,
                'inquiry_message' => 'Public center-registration application submitted.',
                'notes' => 'Center registration ID: ' . (string) $last_id . '; experience: ' . $experience,
                'page_url' => (string) ($_SERVER['REQUEST_URI'] ?? '/center.php'),
                'referrer_url' => (string) ($_SERVER['HTTP_REFERER'] ?? ''),
                'related_module' => 'center',
                'related_record_id' => (string) $last_id,
                'lead_bucket' => 'center_registration',
                'priority' => 'high',
                'consent' => true,
            ]);
            if (empty($sync['success'])) {
                @error_log('center_registration CRM sync failed safely');
            }
        } catch (Throwable $e) {
            @error_log('center_registration CRM sync failed safely');
        }
        student_confirmation($traningpartner,$email,$username,$password);
        header("location:pay.php");
        }
        
 }
    }        
        
?>





<!doctype html>
<html lang="en">
<head>
   
    <!--====== Required meta tags ======-->
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="description" content="">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    
    <!--====== Title ======-->
    <title>IRME</title>
    
    <!--====== Favicon Icon ======-->
    <link rel="icon" href="images/favicon.webp" type="image/webp">

    <!--====== Slick css ======-->
    <link rel="stylesheet" href="css/slick.css">

    <!--====== Animate css ======-->
    <link rel="stylesheet" href="css/animate.css">
    
    <!--====== Nice Select css ======-->
    <link rel="stylesheet" href="css/nice-select.css">
    
    <!--====== Nice Number css ======-->
    <link rel="stylesheet" href="css/jquery.nice-number.min.css">

    <!--====== Magnific Popup css ======-->
    <link rel="stylesheet" href="css/magnific-popup.css">

    <!--====== Bootstrap css ======-->
    <link rel="stylesheet" href="css/bootstrap.min.css">
    
    <!--====== Fontawesome css ======-->
    <link rel="stylesheet" href="css/font-awesome.min.css">
    
    <!--====== Default css ======-->
    <link rel="stylesheet" href="css/default.css">
    
    <!--====== Style css ======-->
    <link rel="stylesheet" href="css/style.css">
    
    <!--====== Responsive css ======-->
    <link rel="stylesheet" href="css/responsive.css">
  
  <style>
    .form-control {
    display: block;
    width: 100%;
    height: 50px;
    padding: .375rem .75rem;
    font-size: 1rem;
    line-height: 2;
    color: #495057;
    background-color: #fff;
    background-clip: padding-box;
    border: 1px solid #ced4da;
    border-radius: .25rem;
    -webkit-transition: border-color .15s ease-in-out,-webkit-box-shadow .15s ease-in-out;
    transition: border-color .15s ease-in-out,-webkit-box-shadow .15s ease-in-out;
    transition: border-color .15s ease-in-out,box-shadow .15s ease-in-out;
    transition: border-color .15s ease-in-out,box-shadow .15s ease-in-out,-webkit-box-shadow .15s ease-in-out;
}  
  </style>
</head>

<body>
   
 <?php include('include/header.php'); ?>
   
    <!--====== PAGE BANNER PART START ======-->
    
    <section id="page-banner" class="pt-105 pb-130 bg_cover" data-overlay="8" style="background-image: url(images/page-banner-6.jpg)">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="page-banner-cont">
                        <h2>Training partner Registration</h2>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb">
                                <li class="breadcrumb-item"><a href="#">Home</a></li>
                                <li class="breadcrumb-item active" aria-current="page">Training partner Registration</li>
                            </ol>
                        </nav>
                    </div>  <!-- page banner cont -->
                </div>
            </div> <!-- row -->
        </div> <!-- container -->
    </section>
    
    <!--====== PAGE BANNER PART ENDS ======-->
    
    <!--====== CONTACT PART START ======-->
    
    <section id="contact-page" class="pt-90 pb-120 gray-bg">
        <div class="container">
            <div class="row">
                <div class="col-lg-1">
                    </div>
                <div class="col-lg-10">
                    <div class="contact-from mt-30">
                        <div class="section-title">
                            <h5>Training partner Registration</h5>
                        </div> <!-- section title -->
                        <div class="main-form pt-45">
                            <form  method="post" data-toggle="validator" enctype="multipart/form-data">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="singel-form form-group">
                                            <lable style="color:red;">*</lable>
                                            <input name="traningpartner" type="text" placeholder="Enter Training Partner head name" data-error="Training Partner head name is required." required="required">
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form -->
                                    </div>
                                    
                                     <div class="col-md-6">
                                        <div class="singel-form form-group">
                                            <lable style="color:red;">*</lable>
                                            <input name="pan" type="text" placeholder="Enter Pancard" data-error="Pancard is required." required="required">
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form -->
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="singel-form form-group">
                                            <lable style="color:red;">*</lable>
                                            <input name="mobile" type="text" placeholder="Enter Mobile" data-error="Mobile is required." required="required">
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form -->
                                    </div>
                                    
                                    
                                    <div class="col-md-6">
                                        <div class="singel-form form-group">
                                            <lable style="color:red;">*</lable>
                                            <input name="email" type="email" placeholder="Enter Email" data-error="Valid email is required." required="required">
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form -->
                                    </div>
                                    <div class="col-md-6">
                                        <div class="singel-form form-group">
                                            <lable style="color:red;">*</lable>
                                            <input name="age" type="text" placeholder="Enter Age" data-error="Age is required." required="required">
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form --> 
                                    </div>
                                    <div class="col-md-6">
                                        <div class="singel-form form-group">
                                            <lable style="color:red;">*</lable>
                                           <select class="form-control" name="gender">
                                           <option>Select gender</option>
                                           '<option value="Male">Male</option>
                                           <option value="Female">Female</option>
                                           </select>
                                        </div> <!-- singel form -->
                                    </div>
                                    
                                   
                                    <div class="col-md-6">
                                        <div class="singel-form form-group">
                                            <lable style="color:red;">*</lable>
                                            <input name="qualification" type="text" placeholder="Enter Qualification" data-error="Qualification is required." required="required">
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form --> 
                                    </div>
                                    
                                      <div class="col-md-6">
                                        <div class="singel-form form-group">
                                            <lable style="color:red;">*</lable>
                                            <input name="experience" type="text" placeholder="Enter Education/training Experience" data-error="Experience is required." required="required">
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form --> 
                                    </div>
                                    
                                      
                                    
                                    <div class="col-md-6">
                                        <div class="singel-form form-group">
                                             <lable>Training Partner Head photo <span style="color:red;">(Upload Only jpg/png) *</span></lable>
                                            <input name="headphoto" type="file" placeholder="Training Partner Head photo" data-error="Training Partner Head photo." required="required">
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form --> 
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="singel-form form-group">
                                            </div></div>
                                    
                                    <div class="col-md-6">
                                        <div class="singel-form form-group">
                                              <lable style="color:red;">*</lable>
                                            <textarea name="addresspersonal" placeholder="Enter Personal Address" data-error="Personal Address Is required." required="required"></textarea>
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form -->
                                    </div>
                                    
                                     <div class="col-md-6">
                                        <div class="singel-form form-group">
                                              <lable style="color:red;">*</lable>
                                            <textarea name="trainingaddress" placeholder="Enter Training center address" data-error="Training center address Is Required." required="required"></textarea>
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form -->
                                    </div>
                                    
                                     <div class="col-md-12">
                                    <h6 style="text-align:center;margin-top:10px;">Documents Upload</h6>
                                    </div>
                                
                                    <div class="col-md-6">
                                        <div class="singel-form form-group">
                                             <lable>Aadhar Card <br><span style="color:red;">(Max Size 1MB Formart: jpg/png/pdf) *</span></lable>
                                            <input name="image" type="file">
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form --> 
                                    </div>
                                    
                                  
                                    
                                    <div class="col-md-6">
                                        <div class="singel-form form-group">
                                            <lable> High School Certificate <br><span style="color:red;">(Max Size 1MB Formart: jpg/png/pdf)*</span></lable>
                                            <input name="image1" type="file" required>
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form --> 
                                    </div>
                                    
                                 
                                    
                                    <div class="col-md-6">
                                        <div class="singel-form form-group">
                                            <lable> Center Registration Certificate  <br><span style="color:red;">(Max Size 1MB Formart: pdf only)*</span></lable>
                                            <input name="image2" type="file" required>
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form --> 
                                    </div>
                                    
                                    
                                    <div class="col-md-6">
                                        <div class="singel-form form-group">
                                            <lable> Bank Account Passbook  <br><span style="color:red;">(Max Size 1MB Formart: jpg/png/pdf)*</span></lable>
                                            <input name="image3" type="file" required>
                                            <div class="help-block with-errors"></div>
                                        </div> <!-- singel form --> 
                                    </div>
                                    
                                    
                                    
                                    
                                    <p class="form-message"></p>
                                    <div class="col-md-12">
                                        <div class="singel-form" style="text-align:center;">
                                            <button type="submit" class="main-btn" name="submit" style="color:#fff;">Submit</button>
                                        </div> <!-- singel form -->
                                    </div> 
                                </div> <!-- row -->
                            </form>
                        </div> <!-- main form -->
                    </div> <!--  contact from -->
                </div>
            
            </div> <!-- row -->
        </div> <!-- container -->
    </section>
    
    <!--====== CONTACT PART ENDS ======-->
   
    <!--====== FOOTER PART START ======-->
 <?php include('include/footer.php'); ?>
 <!--====== FOOTER PART ENDS ======-->
   
    <!--====== BACK TO TOP PART START ======-->
    
    <a href="#" class="back-to-top"><i class="fa fa-angle-up"></i></a>
    
    <!--====== BACK TO TOP PART ENDS ======-->
    
    
    
    
    
    
    
    <!--====== jquery js ======-->
    <script src="js/vendor/modernizr-3.6.0.min.js"></script>
    <script src="js/vendor/jquery-1.12.4.min.js"></script>

    <!--====== Bootstrap js ======-->
    <script src="js/bootstrap.min.js"></script>
    
    <!--====== Slick js ======-->
    <script src="js/slick.min.js"></script>
    
    <!--====== Magnific Popup js ======-->
    <script src="js/jquery.magnific-popup.min.js"></script>
    
    <!--====== Counter Up js ======-->
    <script src="js/waypoints.min.js"></script>
    <script src="js/jquery.counterup.min.js"></script>
    
    <!--====== Nice Select js ======-->
    <script src="js/jquery.nice-select.min.js"></script>
    
    <!--====== Nice Number js ======-->
    <script src="js/jquery.nice-number.min.js"></script>
    
    <!--====== Count Down js ======-->
    <script src="js/jquery.countdown.min.js"></script>
    
    <!--====== Validator js ======-->
    <script src="js/validator.min.js"></script>
    
    <!--====== Ajax Contact js ======-->
    <script src="js/ajax-contact.js"></script>
    
    <!--====== Main js ======-->
    <script src="js/main.js"></script>
    
    <!--====== Map js ======-->
    <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDC3Ip9iVC0nIxC6V14CKLQ1HZNF_65qEQ"></script>
    <script src="js/map-script.js"></script>

</body>
</html>
