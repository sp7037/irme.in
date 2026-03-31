<?php
$host = $_SERVER['HTTP_HOST'] ?? '';
$isLocal = (stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false);
if ($isLocal) {
    $conn = mysqli_connect("127.0.0.1", "root", "", "irme_web", 3310) or die("Connection Not Establish");
} else {
    $conn = mysqli_connect("localhost", "irmein_user", "Irmein@321", "irmein_web") or die("Connection Not Establish");
}
date_default_timezone_set('Asia/Kolkata');
$time = date('Y-m-d H:i:s');
?>