<?php

require 'src/Exception.php';
require 'src/PHPMailer.php';
require 'src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;
 


// Instantiation and passing `true` enables exceptions
$mail = new PHPMailer(true);
            $mail->IsSMTP(); // telling the class to use SMTP
            //$mail->Host       = "smtp.gmail.com"; // SMTP server
            $mail->SMTPDebug  = 1;                     // enables SMTP debug information (for testing)
                                // 1 = errors and messages
                                                                           // 2 = messages only
             $mail->SMTPAuth   = true;                  // enable SMTP authentication
             $mail->SMTPSecure = "ssl";                 // sets the prefix to the servier
             $mail->Host       = "mail.irme.in";      // sets  as the SMTP server
             $mail->Port       = 465;                   // set the SMTP port for the server
             $mail->Username   = 'info@irme.in';
			$mail->Password   = 'Infoirme@321';              // password

            $mail->SetFrom('contact@example.co.in', 'Contact');

            $mail->Subject    = "Test Message By IRME.IN";



            $mail->MsgHTML('This is test message by developer');

            $address = 'mdjaffara@gmail.com';
            $mail->AddAddress($address, 'uuuuuu');
           
            if(!$mail->Send()) {
            echo "Mailer Error: " . $mail->ErrorInfo;
            } else {
            echo "Message sent!";
            }
            
            ?>