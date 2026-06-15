<?php
session_start();
require('include/config.php');
require('razorpay-php/Razorpay.php');

// error_reporting(E_ALL);
// ini_set('display_errors', '1');
// Create the Razorpay Order

use Razorpay\Api\Api;

$centerId = (int) ($_SESSION['lastid'] ?? 0);
if ($centerId > 0) {
        $center = null;
        $stmt = mysqli_prepare($conn, 'SELECT id, traningpartner, email, mobile, amount, pay_status FROM center WHERE id = ? LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $centerId);
            if (mysqli_stmt_execute($stmt)) {
                $dbId = 0;
                $dbTrainingPartner = '';
                $dbEmail = '';
                $dbMobile = '';
                $dbAmount = '0';
                $dbPayStatus = 0;
                mysqli_stmt_bind_result($stmt, $dbId, $dbTrainingPartner, $dbEmail, $dbMobile, $dbAmount, $dbPayStatus);
                if (mysqli_stmt_fetch($stmt)) {
                    $center = [
                        'id' => $dbId,
                        'traningpartner' => $dbTrainingPartner,
                        'email' => $dbEmail,
                        'mobile' => $dbMobile,
                        'amount' => $dbAmount,
                        'pay_status' => $dbPayStatus,
                    ];
                }
            }
            mysqli_stmt_close($stmt);
        }
        if (!$center) {
            header("location:center.php");
            exit;
        }

        $amountRupees = (float) ($center['amount'] ?? 3000);
        if ($amountRupees <= 0) {
            $amountRupees = 3000;
        }
        $amountPaise = (int) round($amountRupees * 100);

        if (!isset($_SESSION['center_payment_orders']) || !is_array($_SESSION['center_payment_orders'])) {
            $_SESSION['center_payment_orders'] = [];
        }

        $storedOrder = $_SESSION['center_payment_orders'][$centerId] ?? null;
        if (is_array($storedOrder) && !empty($storedOrder['order_id']) && (int) ($storedOrder['amount'] ?? 0) === $amountPaise) {
            $razorpayOrderId = (string) $storedOrder['order_id'];
        } else {
            $api = new Api($keyId, $keySecret);
            $orderData = [
                'receipt'         => 'center_' . $centerId,
                'amount'          => $amountPaise,
                'currency'        => 'INR',
                'payment_capture' => 1
            ];
            $razorpayOrder = $api->order->create($orderData);
            $razorpayOrderId = (string) $razorpayOrder['id'];
            $_SESSION['center_payment_orders'][$centerId] = [
                'order_id' => $razorpayOrderId,
                'amount' => $amountPaise,
                'created_at' => time(),
            ];
        }

        $_SESSION['razorpay_order_id'] = $razorpayOrderId;

        $displayAmount = $amount = $amountPaise;
        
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
            "name"              => (string) $center['traningpartner'],
            "description"       => "Center Registration",
            "image"             => "https://irme.in/images/logo.webp",
            "prefill"           => [
            "name"              => (string) $center['traningpartner'],
            "email"             => (string) $center['email'],
            "contact"           => (string) $center['mobile']
            ],
            "notes"             => [
            "address"           => "",
            "merchant_order_id" => 'center_' . $centerId,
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
    header("location:center.php");
}


?>
