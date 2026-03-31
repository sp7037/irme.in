<?php
session_start();
//require('config.php');

require('include/config.php');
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
    header("location:center.php");
}

if ($success === true)
{
    
        $lastid=trim($_POST['lid']);
        $fetch=mysqli_fetch_array(mysqli_query($conn,"select * from center where id='".$lastid."'"));
   	    $_SESSION['razorpay_payment_id']=$_POST['razorpay_payment_id'];
	    $query=mysqli_query($conn,"update center set transactionid='".$_POST['razorpay_payment_id']."',orderid='".$_SESSION['razorpay_order_id']."',pay_status='1' where id='".$lastid."'");
	    if($query)
	    { 
	        $_SESSION['name']=$fetch['traningpartner'];
	        $_SESSION['email']=$fetch['email'];
	        $_SESSION['username']=$fetch['username'];
	        $_SESSION['password']=$fetch['password'];
	        echo '<script>window.location.assign("success.php")</script>';
	    }

}
else 
{
     $_SESSION['razorpay_payment_id']=$_POST['razorpay_payment_id'];
    header("location:failure.php");
}

?>
