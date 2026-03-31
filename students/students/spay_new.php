<?php
@session_start();
include('include/config.php');
require('razorpay-php/Razorpay.php');
if($_SESSION['username'] == '')
{
    header("location:index.php");
}
  $userid   = $_SESSION['userid'];
// error_reporting(E_ALL);
 //ini_set('display_errors', '1');
// Create the Razorpay Order

use Razorpay\Api\Api;

      
      
         $stu=mysqli_fetch_array(mysqli_query($conn,"select * from students where id='".$userid."'"));
         $amount=$_SESSION['type'];
      //  echo "$amount";
         //exit;
        
         if($userid!='')
         {
            
         $api = new Api($keyId, $keySecret);
        //file_get_contents($url);
        //
        // We create an razorpay order using orders api
        // Docs: https://docs.razorpay.com/docs/orders
        //
        $orderData = [
            'receipt'         => 3456,
            'amount'          => $amount * 100, // 2000 rupees in paise
            'currency'        => 'INR',
            'payment_capture' => 1 // auto capture
        ];
         
        $razorpayOrder = $api->order->create($orderData);
        exit;
        $razorpayOrderId = $razorpayOrder['id'];
        
        $_SESSION['razorpay_order_id'] = $razorpayOrderId;
         
        
       
        $displayAmount = $amount = $orderData['amount'];
        
        if ($displayCurrency !== 'INR')
        {
            $url = "https://api.fixer.io/latest?symbols=$displayCurrency&base=INR";
            $exchange = json_decode(file_get_contents($url), true);
        
            $displayAmount = $exchange['rates'][$displayCurrency] * $amount / 100;
        }
        
        $checkout = 'manual';
        
        // if (isset($_GET['checkout']) and in_array($_GET['checkout'], ['automatic', 'manual'], true))
        // {
        //     $checkout = $_GET['checkout'];
        // }
         
        $data = [
            "key"               => $keyId,
            "amount"            => $amount,
            "name"              => $traningpartner,
            "description"       => "Students Registration",
            "image"             => "http://vadv.in/sachin/member/images/logo.jpg",
            "prefill"           => [
            "name"              => $stu['name'],
            "email"             => $stu['email'],
            "contact"           => $stu['phone']
            ],
            "notes"             => [
            "address"           => "",
            "merchant_order_id" => rand(12544,87545),
            ],
            "theme"             => [
            "color"             => "#F37254"
            ],
            "order_id"          => $razorpayOrderId,
        ];
        
        if ($displayCurrency !== 'INR')
        {
            $data['display_currency']  = $displayCurrency;
            $data['display_amount']    = $displayAmount;
        }
        
        $json = json_encode($data);require("checkout/{$checkout}.php");
}
else
{
    header("location:dashboard.php");
}


?>
