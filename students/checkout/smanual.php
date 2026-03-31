<?php session_start(); 


$type=$_SESSION['type']==1?'Full':'Half';
 $userid   = $_SESSION['userid'];

?>



<!DOCTYPE html>
<html lang="en">

<head><meta charset="gb18030">
  
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link href="img/logo/logo.png" rel="icon">
  <title>MINDBOOK RESEARCH - Dashboard</title>
  <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
  <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="css/ruang-admin.min.css" rel="stylesheet">
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
   <script src="//code.jquery.com/jquery-1.11.1.min.js"></script>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
  <script type="text/javascript">
  
        $(document).ready(function(){
             $('#copy').click(function(){
                 $(this).text('copied');
                 
             })
            var count='<?=$cashcount;?>';
            if(count==0)
            {
                //$('#exampleModalCenter').modal('show');
            }
        });
    </script>
    <style>
    .text-xs {
    font-size: .9rem;
    color: #fff !important;
}    

.text-gray-900 {
    color: #fff !important;
}
.font-weight-bold {
    font-weight: 800!important;
}
.wrapper {
  width: 520px;
  max-width: 100%;
}

.progress-bar {
  height: 30px;
  width: 100%;
  background-color: #6777ef !important;
  border-radius: 20px;
  overflow: hidden;
  box-shadow: 2px 0 10px inset rgba(0,0,0,0.2);
  position: relative;
}

* + .progress-bar {
  margin-top: 2rem;
}

.bar {
  width: 0;
  height: 100%;
  background-color: #8A037B;
  
  /*Lollipop background gradient*/
  background-image: linear-gradient(
    -45deg,
    rgba(255, 255, 255, .2) 25%,
    transparent 25%,
    transparent 50%,
    rgba(255, 255, 255, .2) 50%,
    rgba(255, 255, 255, .2) 75%,
    transparent 75%,
    transparent
  );
 
  background-size: 30px 30px;
  animation: move 2s linear infinite;
  box-shadow: 2px 0 10px inset rgba(0,0,0,0.2);
  transition: width 2s ease-out;
}

/*Lollipop background gradient animation*/
@keyframes move {
  0% {
    background-position: 0 0;
  }
  100% {
    background-position: 30px 30px;
  }
}

.perc {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  color: #fff;
  font-weight: bold;
}

    </style>
<script>
function loading() {
  document.querySelectorAll(".bar").forEach(function(current) {
    let startWidth = 0;
    const endWidth = current.dataset.size;
    
    /* 
    setInterval() time sholud be set as trasition time / 100. 
    In our case, 2 seconds / 100 = 20 milliseconds. 
    */
    const interval = setInterval(frame, 40);

    function frame() {
      if (startWidth >= endWidth) {
        clearInterval(interval);
      } else {
          startWidth++;
          current.style.width = `${endWidth}%`;
          current.firstElementChild.innerText = `${startWidth}%`;
        }
     }
  });
}

setTimeout(loading, 1000);    
</script>   
<script>
function printDiv() 
{

  var divToPrint=document.getElementById('DivIdToPrint');

  var newWin=window.open('','Print-Window');

  newWin.document.open();

  newWin.document.write('<html><body onload="window.print()">'+divToPrint.innerHTML+'</body></html>');

  newWin.document.close();

  setTimeout(function(){newWin.close();},10);

}    
</script>
</head>

<body id="page-top">
  <div id="wrapper">
    <!-- Sidebar -->
    <?php include('include/menu.php');?>
    <!-- Sidebar -->
    <div id="content-wrapper" class="d-flex flex-column">
      <div id="content">
        <!-- TopBar -->
        <?php include('include/header.php');?>
        <!-- Topbar -->

        <!-- Container Fluid-->
        <div class="container-fluid" id="container-wrapper">
          <div class="d-sm-flex align-items-center justify-content-between mb-4">
            <h1 class="h3 mb-0 text-gray-900" style="color:#3a3b45!important;">Dashboard</h1>
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
            </ol>
          </div>
   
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
    
     
   
    <input type="hidden" name="amounts" value="<?=$_SESSION['amount']?>">
    <input type="hidden" name="type" value="<?=$_SESSION['type'];?>">
 
            
    <div class="panel panel-default">
        <br>
  <div class="panel-heading"><h1 class="panel-title" style="text-align:center;font-size: 24px;color:green;">Pay <?=$data['amount']/100;?> INR You Choosed (<?=$type;?>) Payments</h1></div><br>
  <div class="panel-body">
    <?php 
     $stu=mysqli_fetch_array(mysqli_query($conn,"select * from students where id='".$userid."'"));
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
 <?php //include('include/footer.php'); ?>
 
 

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




















































