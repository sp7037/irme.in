<?php 
@ob_start();
@session_start();
$host = $_SERVER['HTTP_HOST'] ?? '';
if (stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false) {
    $conn = mysqli_connect("127.0.0.1", "root", "", "irme_web", 3310) or die("Connection Not Establish");
} else {
    $conn = mysqli_connect("localhost", "irmein_user", "Irmein@321", "irmein_web") or die("Connection Not Establish");
}
	date_default_timezone_set('Asia/Kolkata');
	$time= date('Y-m-d H:i:s');
	
	$keyId = 'rzp_live_PYsTI1U7vayQcI';
    $keySecret = '8M4WPITT7tQF9FLvYmx45OdH';
    
    
   // $keyId = 'rzp_test_hedDCqYlEYWw2l';
  //$keySecret = 'tIXovfKiAHNYI6q7DC9ELWXL';
    $displayCurrency = 'INR';
	
?>