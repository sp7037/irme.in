<?php 
session_start();
include('include/config.php');

if (!isset($_SESSION['center_registration_tokens']) || !is_array($_SESSION['center_registration_tokens'])) {
    $_SESSION['center_registration_tokens'] = [];
}

function center_registration_issue_token(): string
{
    $token = bin2hex(random_bytes(32));
    $_SESSION['center_registration_tokens'][$token] = time();
    $_SESSION['center_registration_current_token'] = $token;

    return $token;
}

function center_registration_form_token(): string
{
    $current = (string) ($_SESSION['center_registration_current_token'] ?? '');
    if ($current !== '' && isset($_SESSION['center_registration_tokens'][$current])) {
        return $current;
    }

    return center_registration_issue_token();
}

function center_registration_token_hash(string $token): string
{
    return hash('sha256', $token);
}

function center_registration_lookup_token(mysqli $conn, string $tokenHash): int
{
    $stmt = mysqli_prepare($conn, "SELECT center_id FROM center_registration_submissions WHERE token_hash = ? AND status = 'consumed' AND center_id IS NOT NULL LIMIT 1");
    if (!$stmt) {
        return 0;
    }
    mysqli_stmt_bind_param($stmt, 's', $tokenHash);
    $centerId = 0;
    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_bind_result($stmt, $centerId);
        mysqli_stmt_fetch($stmt);
    }
    mysqli_stmt_close($stmt);

    return (int) $centerId;
}

function center_registration_redirect_to_payment(int $centerId): void
{
    $_SESSION['lastid'] = $centerId;
    header('location:pay.php');
    exit;
}

function center_registration_uploaded_file(string $field, string $label, array $allowedExts, array $allowedMimes, bool $requireImage): array
{
    if (empty($_FILES[$field]['tmp_name']) || !is_uploaded_file($_FILES[$field]['tmp_name'])) {
        return ['ok' => false, 'error' => 'Please Upload ' . $label];
    }

    $name = (string) ($_FILES[$field]['name'] ?? '');
    $tmp = (string) $_FILES[$field]['tmp_name'];
    $size = (int) ($_FILES[$field]['size'] ?? 0);
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExts, true)) {
        return ['ok' => false, 'error' => 'Please upload ' . $label . ' only ' . implode(',', $allowedExts) . ' file type'];
    }
    if ($size <= 0 || $size > 2097152) {
        return ['ok' => false, 'error' => $label . ' Size cannot exceed 2 MB'];
    }
    if ($requireImage && @getimagesize($tmp) === false) {
        return ['ok' => false, 'error' => 'Please upload ' . $label . ' only jpeg,jpg,png image type'];
    }

    $mime = (string) ($_FILES[$field]['type'] ?? '');
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $detected = finfo_file($finfo, $tmp);
            if (is_string($detected) && $detected !== '') {
                $mime = $detected;
            }
            finfo_close($finfo);
        }
    }
    if (!in_array($mime, $allowedMimes, true)) {
        return ['ok' => false, 'error' => 'Please upload ' . $label . ' only allowed file type'];
    }

    return ['ok' => true, 'tmp' => $tmp, 'ext' => $ext, 'label' => $label];
}

function center_registration_file_name(int $centerId, string $field, string $ext): string
{
    return 'center_' . $centerId . '_' . $field . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
}

function center_registration_alert(string $message): void
{
    echo '<script>alert("' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '");</script>';
}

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













$centerFormToken = center_registration_form_token();

if(isset($_POST['submit']))
{
    $postedToken = (string) ($_POST['center_registration_token'] ?? '');
    $tokenHash = $postedToken !== '' ? center_registration_token_hash($postedToken) : '';
    if ($tokenHash !== '') {
        $existingTokenCenterId = center_registration_lookup_token($conn, $tokenHash);
        if ($existingTokenCenterId > 0) {
            center_registration_redirect_to_payment($existingTokenCenterId);
        }
    }

	$traningpartner=trim((string) ($_POST['traningpartner'] ?? ''));
	$mobile=trim((string) ($_POST['mobile'] ?? ''));
	$email=trim((string) ($_POST['email'] ?? ''));
	$age=trim((string) ($_POST['age'] ?? ''));
	$gender=trim((string) ($_POST['gender'] ?? ''));
	$qualification=trim((string) ($_POST['qualification'] ?? ''));
	$experience=trim((string) ($_POST['experience'] ?? ''));
	$addresspersonal=trim((string) ($_POST['addresspersonal'] ?? ''));
	$trainingaddress=trim((string) ($_POST['trainingaddress'] ?? ''));
	$pan=trim((string) ($_POST['pan'] ?? ''));
    $mobileDigits = preg_replace('/\D+/', '', $mobile);
	
	if($postedToken === '' || !isset($_SESSION['center_registration_tokens'][$postedToken])){center_registration_alert('Please refresh the form and submit again.');}
	elseif(empty($traningpartner)){center_registration_alert('Enter Training Partner');}
	else if(empty($mobile)){center_registration_alert('Enter Mobile No');}
	elseif(empty($email)){center_registration_alert('Please Enter Email');}
	elseif(!preg_match("/([\w\-]+\@[\w\-]+\.[\w\-]+)/",$email)) {center_registration_alert('Please Enter Valid Email');}
	else if(empty($age)){center_registration_alert('Enter Age');}
	else if(empty($qualification)){center_registration_alert('Enter Qualification');}
	else if(empty($experience)){center_registration_alert('Enter Experience');}
	else if(empty($addresspersonal)){center_registration_alert('Enter Personal Address');}
	else if(empty($trainingaddress)){center_registration_alert('Enter Training Address');}
	else if(empty($pan)){center_registration_alert('Enter Pancard No.');}
    else
    {
        $files = [
            'headphoto' => center_registration_uploaded_file('headphoto', 'Training Partner Head photo', ['jpg', 'jpeg', 'png'], ['image/jpeg', 'image/png'], true),
            'image' => center_registration_uploaded_file('image', 'Aadhar Card', ['jpg', 'jpeg', 'png', 'pdf'], ['image/jpeg', 'image/png', 'application/pdf'], false),
            'image1' => center_registration_uploaded_file('image1', 'High School Certificate', ['jpg', 'jpeg', 'png', 'pdf'], ['image/jpeg', 'image/png', 'application/pdf'], false),
            'image2' => center_registration_uploaded_file('image2', 'Center Registration Certificate', ['pdf'], ['application/pdf'], false),
            'image3' => center_registration_uploaded_file('image3', 'Bank Account Passbook', ['jpg', 'jpeg', 'png', 'pdf'], ['image/jpeg', 'image/png', 'application/pdf'], false),
        ];
        foreach ($files as $fileCheck) {
            if (empty($fileCheck['ok'])) {
                center_registration_alert((string) $fileCheck['error']);
                $files = [];
                break;
            }
        }

        if (!empty($files)) {
            $movedFiles = [];
            $last_id = 0;
            try {
                mysqli_begin_transaction($conn);

                $sessionId = session_id();
                $insertToken = mysqli_prepare($conn, "INSERT IGNORE INTO center_registration_submissions (token_hash, session_id, status, created_at, updated_at) VALUES (?, ?, 'pending', NOW(), NOW())");
                if (!$insertToken) {
                    throw new RuntimeException('token_prepare_failed');
                }
                mysqli_stmt_bind_param($insertToken, 'ss', $tokenHash, $sessionId);
                if (!mysqli_stmt_execute($insertToken)) {
                    mysqli_stmt_close($insertToken);
                    throw new RuntimeException('token_insert_failed');
                }
                mysqli_stmt_close($insertToken);

                $lockToken = mysqli_prepare($conn, "SELECT center_id FROM center_registration_submissions WHERE token_hash = ? LIMIT 1 FOR UPDATE");
                if (!$lockToken) {
                    throw new RuntimeException('token_lock_prepare_failed');
                }
                $tokenCenterId = 0;
                mysqli_stmt_bind_param($lockToken, 's', $tokenHash);
                if (!mysqli_stmt_execute($lockToken)) {
                    mysqli_stmt_close($lockToken);
                    throw new RuntimeException('token_lock_failed');
                }
                mysqli_stmt_bind_result($lockToken, $tokenCenterId);
                mysqli_stmt_fetch($lockToken);
                mysqli_stmt_close($lockToken);
                if ((int) $tokenCenterId > 0) {
                    mysqli_commit($conn);
                    center_registration_redirect_to_payment((int) $tokenCenterId);
                }

                $existingCenterId = 0;
                $centerDupStmt = mysqli_prepare($conn, "SELECT id FROM center WHERE mobile = ? AND email = ? AND traningpartner = ? AND created >= DATE_SUB(NOW(), INTERVAL 10 MINUTE) ORDER BY id DESC LIMIT 1 FOR UPDATE");
                if ($centerDupStmt) {
                    mysqli_stmt_bind_param($centerDupStmt, 'sss', $mobile, $email, $traningpartner);
                    if (mysqli_stmt_execute($centerDupStmt)) {
                        mysqli_stmt_bind_result($centerDupStmt, $existingCenterId);
                        mysqli_stmt_fetch($centerDupStmt);
                    }
                    mysqli_stmt_close($centerDupStmt);
                }
                if ((int) $existingCenterId > 0) {
                    $consumeExisting = mysqli_prepare($conn, "UPDATE center_registration_submissions SET center_id = ?, status = 'consumed', consumed_at = NOW(), updated_at = NOW() WHERE token_hash = ? LIMIT 1");
                    if (!$consumeExisting) {
                        throw new RuntimeException('token_existing_prepare_failed');
                    }
                    mysqli_stmt_bind_param($consumeExisting, 'is', $existingCenterId, $tokenHash);
                    if (!mysqli_stmt_execute($consumeExisting)) {
                        mysqli_stmt_close($consumeExisting);
                        throw new RuntimeException('token_existing_update_failed');
                    }
                    mysqli_stmt_close($consumeExisting);
                    mysqli_commit($conn);
                    center_registration_redirect_to_payment((int) $existingCenterId);
                }

                $username='IRME'.random_int(12346789,345214586);
                $password=(string) random_int(100000,100000000);
                $emptyFile = '';
                $amount = '3000';
                $insertCenter = mysqli_prepare($conn, "INSERT INTO center (username, traningpartner, mobile, email, age, gender, qualification, experience, addresspersonal, trainingaddress, pan, headphoto, image, image1, image2, image3, password, created, amount) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                if (!$insertCenter) {
                    throw new RuntimeException('center_prepare_failed');
                }
                mysqli_stmt_bind_param($insertCenter, 'sssssssssssssssssss', $username, $traningpartner, $mobile, $email, $age, $gender, $qualification, $experience, $addresspersonal, $trainingaddress, $pan, $emptyFile, $emptyFile, $emptyFile, $emptyFile, $emptyFile, $password, $time, $amount);
                if (!mysqli_stmt_execute($insertCenter)) {
                    mysqli_stmt_close($insertCenter);
                    throw new RuntimeException('center_insert_failed');
                }
                mysqli_stmt_close($insertCenter);

                $last_id = (int) mysqli_insert_id($conn);
                if ($last_id <= 0) {
                    throw new RuntimeException('center_insert_id_invalid');
                }

                $imagename = center_registration_file_name($last_id, 'headphoto', (string) $files['headphoto']['ext']);
                $imagename1 = center_registration_file_name($last_id, 'aadhar', (string) $files['image']['ext']);
                $imagename2 = center_registration_file_name($last_id, 'school', (string) $files['image1']['ext']);
                $imagename3 = center_registration_file_name($last_id, 'certificate', (string) $files['image2']['ext']);
                $imagename4 = center_registration_file_name($last_id, 'bank', (string) $files['image3']['ext']);

                $updateFiles = mysqli_prepare($conn, 'UPDATE center SET headphoto = ?, image = ?, image1 = ?, image2 = ?, image3 = ? WHERE id = ? LIMIT 1');
                if (!$updateFiles) {
                    throw new RuntimeException('center_file_update_prepare_failed');
                }
                mysqli_stmt_bind_param($updateFiles, 'sssssi', $imagename, $imagename1, $imagename2, $imagename3, $imagename4, $last_id);
                if (!mysqli_stmt_execute($updateFiles) || mysqli_stmt_affected_rows($updateFiles) !== 1) {
                    mysqli_stmt_close($updateFiles);
                    throw new RuntimeException('center_file_update_failed');
                }
                mysqli_stmt_close($updateFiles);

                $destinations = [
                    'headphoto' => 'img/header/' . $imagename,
                    'image' => 'img/image1/' . $imagename1,
                    'image1' => 'img/image2/' . $imagename2,
                    'image2' => 'img/image3/' . $imagename3,
                    'image3' => 'img/image4/' . $imagename4,
                ];
                foreach ($destinations as $field => $destination) {
                    if (!move_uploaded_file((string) $files[$field]['tmp'], $destination)) {
                        throw new RuntimeException('upload_move_failed_' . $field);
                    }
                    $movedFiles[] = $destination;
                }

                $consumeToken = mysqli_prepare($conn, "UPDATE center_registration_submissions SET center_id = ?, status = 'consumed', consumed_at = NOW(), updated_at = NOW() WHERE token_hash = ? LIMIT 1");
                if (!$consumeToken) {
                    throw new RuntimeException('token_consume_prepare_failed');
                }
                mysqli_stmt_bind_param($consumeToken, 'is', $last_id, $tokenHash);
                if (!mysqli_stmt_execute($consumeToken) || mysqli_stmt_affected_rows($consumeToken) < 1) {
                    mysqli_stmt_close($consumeToken);
                    throw new RuntimeException('token_consume_failed');
                }
                mysqli_stmt_close($consumeToken);

                mysqli_commit($conn);
                unset($_SESSION['center_registration_tokens'][$postedToken], $_SESSION['center_registration_current_token']);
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
                        @error_log('center_registration CRM sync failed safely for center_id=' . (string) $last_id);
                    }
                } catch (Throwable $e) {
                    @error_log('center_registration CRM sync failed safely for center_id=' . (string) $last_id);
                }
                student_confirmation($traningpartner,$email,$username,$password);
                header("location:pay.php");
                exit;
            } catch (Throwable $e) {
                mysqli_rollback($conn);
                foreach ($movedFiles as $filePath) {
                    if (is_file($filePath)) {
                        @unlink($filePath);
                    }
                }
                @error_log('center_registration submit failed safely: ' . $e->getMessage());
                center_registration_alert('Unable to submit right now. Please refresh the form and try again.');
            }
        }
    }
}

$centerFormToken = center_registration_form_token();
        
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
                                <input type="hidden" name="center_registration_token" value="<?= htmlspecialchars($centerFormToken, ENT_QUOTES, 'UTF-8') ?>">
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
