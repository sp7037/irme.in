<?php
session_start();
//require('config.php');

include('include/config.php');

if($_SESSION['username'] == '')
{
    header("location:index.php");
}
$userid   = $_SESSION['userid'];
  
require('razorpay-php/Razorpay.php');
use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;


$success = true;
$error = "Payment Failed";

if (empty($_POST['razorpay_payment_id']) === false)
{
    $api = new Api($keyId, $keySecret);

    try
    {
        // Please note that the razorpay order ID must
        // come from a trusted source (session here, but
        // could be database or something else)
        $attributes = array(
           'razorpay_order_id' => $_SESSION['razorpay_order_id'],
            'razorpay_payment_id' => $_POST['razorpay_payment_id'],
            'razorpay_signature' => $_POST['razorpay_signature']
        );

        $api->utility->verifyPaymentSignature($attributes);
    }
    catch(SignatureVerificationError $e)
    {
        $success = false;
        $error = 'Razorpay Error : ' . $e->getMessage();
    }
}
else
{
    header("location:dashboard.php");
}

if ($success === true)
{
    
	$amount=trim($_POST['amounts']); 
	$fetch=mysqli_fetch_array(mysqli_query($conn,"select * from students where id='".$userid."'"));
	$allamount=mysqli_fetch_array(mysqli_query($conn,"select sum(amount) as total from payment where userid='".$userid."' AND courseid='".$fetch['courseid']."'"));
	$_SESSION['razorpay_payment_id']=$_POST['razorpay_payment_id'];
	
        $username='stu'.rand(12346789,345214586);
        $password=rand(100000,100000000); 
	    $query=mysqli_query($conn,"insert into payment set amount='".$amount."',transactionid='".$_POST['razorpay_payment_id']."',orderid='".$_SESSION['razorpay_order_id']."',
	    userid='".$userid."',courseid='".$fetch['courseid']."',created='".$time."'");
	    
	    if($query)
	    { 
	       $finalamount=$allamount['total']+$amount;
	       $update=mysqli_query($conn,"update students set pay_status=1,amount='".$finalamount."' where id='".$userid."'");
	       if($update){
	        $_SESSION['name']=$fetch['name'];
	        $_SESSION['email']=$fetch['email'];
	        $_SESSION['username']=$fetch['username'];
	        $_SESSION['password']=$fetch['password'];
	        $_SESSION['amounts']=$amount;
	        echo '<script>window.location.assign("stusuccess.php")</script>';
	       }
	    }

}
else
{
    $_SESSION['razorpay_payment_id']=$_POST['razorpay_payment_id'];
    header("location:failure.php");
}
?>
