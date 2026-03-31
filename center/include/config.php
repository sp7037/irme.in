<?php 
@ob_start();
@session_start();
$conn = mysqli_connect("localhost","irmein_user","Irmein@321","irmein_web") or die ("Connection Not Establish");
//$conn = mysqli_connect("localhost","root","","test") or die ("Connection Not Establish");
	date_default_timezone_set('Asia/Kolkata');
	$time= date('Y-m-d H:i:s');
	

	
?>