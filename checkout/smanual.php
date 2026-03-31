<?php session_start(); 


$type=$_SESSION['type']==1?'Full':'Half';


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
    <title>Edubin - LMS Education HTML Template</title>
    
    <script src="//code.jquery.com/jquery-1.11.1.min.js"></script>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    
    <!--====== Favicon Icon ======-->
    <link rel="shortcut icon" href="images/favicon.png" type="image/png">

    <!--====== Slick css ======-->
    <link rel="stylesheet" href="./css/slick.css">

    <!--====== Animate css ======-->
    <link rel="stylesheet" href="./css/animate.css">
    
    <!--====== Nice Select css ======-->
    <link rel="stylesheet" href="./css/nice-select.css">
    
    <!--====== Nice Number css ======-->
    <link rel="stylesheet" href="./css/jquery.nice-number.min.css">

    <!--====== Magnific Popup css ======-->
    <link rel="stylesheet" href="./css/magnific-popup.css">

    <!--====== Bootstrap css ======-->
    <link rel="stylesheet" href="./css/bootstrap.min.css">
    
    <!--====== Fontawesome css ======-->
    <link rel="stylesheet" href="./css/font-awesome.min.css">
    
    <!--====== Default css ======-->
    <link rel="stylesheet" href="./css/default.css">
    
    <!--====== Style css ======-->
    <link rel="stylesheet" href="./css/style.css">
    
    <!--====== Responsive css ======-->
    <link rel="stylesheet" href="./css/responsive.css">
  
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
   
    <!--====== PAGE BANNER PART ENDS ======-->
    
    <!--====== CONTACT PART START ======-->
    
    <section id="contact-page" class="pt-90 pb-120 gray-bg">
        <div class="container">
            <div class="row">
                <div class="col-lg-2">
                    </div>
                <div class="col-lg-8" style="background: #fff;">
                    
                    
                    
                    <form name='razorpayform' action="sverify.php" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="razorpay_payment_id" id="razorpay_payment_id">
    <input type="hidden" name="razorpay_signature"  id="razorpay_signature">
     <input type="hidden" name="ddd" value="2356">
    
     
    <input type="hidden" name="lid" value="<?=$_SESSION['lastids']?>">
    <input type="hidden" name="amounts" value="<?=$_SESSION['amount']?>">
    <input type="hidden" name="type" value="<?=$_SESSION['type'];?>">
 
            
    <div class="panel panel-default">
        <br>
  <div class="panel-heading"><h1 class="panel-title" style="text-align:center;font-size: 24px;color:green;">Pay <?=$data['amount']/100;?> INR You Choosed (<?=$type;?>) Payments</h1></div><br>
  <div class="panel-body">
    <?php 
     $stu=mysqli_fetch_array(mysqli_query($conn,"select * from students where id='".$_SESSION['lastids']."'"));
    $que=mysqli_fetch_array(mysqli_query($conn,"select * from course where id='".$stu['courseid']."'")); ?>
	<div id="attributes">

						<p style="text-align:center;"> <?=$que['coursename']?> Course Registration Charges Only <?=$que['amount'];?> INR </p>
	<br>
 
<div style="text-align:center;"><button id="rzp-button1" class="btn btn-primary" style="background:#8BC24A;border-color:#8BC24A;color:#fff;margin-top:30px;">Click for Pay</button></div>
			    <br>
							    </div>      
     </form> 
  
  </div>
</div>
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
<script>
// Checkout details as a json
var options = <?php echo $json?>;

/**
 * The entire list of Checkout fields is available at
 * https://docs.razorpay.com/docs/checkout-form#checkout-fields
 */
options.handler = function (response){
    document.getElementById('razorpay_payment_id').value = response.razorpay_payment_id;
    document.getElementById('razorpay_signature').value = response.razorpay_signature;
    document.razorpayform.submit();
};

// Boolean whether to show image inside a white frame. (default: true)
options.theme.image_padding = false;

options.modal = {
    ondismiss: function() {
        console.log("This code runs when the popup is closed");
    },
    // Boolean indicating whether pressing escape key 
    // should close the checkout form. (default: true)
    escape: true,
    // Boolean indicating whether clicking translucent blank
    // space outside checkout form should close the form. (default: false)
    backdropclose: false
};

var rzp = new Razorpay(options);

document.getElementById('rzp-button1').onclick = function(e){
    rzp.open();
    e.preventDefault();
}
</script>

</body>
</html>




















































