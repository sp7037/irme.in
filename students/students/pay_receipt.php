<?php
ob_start();
include_once("include/config.php");
if($_SESSION['username'] == '')
{
    header("location:index.php");
}
$userid   = $_SESSION['userid'];

$payment=mysqli_fetch_array(mysqli_query($conn,"select * from payment where id='".$_GET['id']."'"));
$ac=mysqli_fetch_array(mysqli_query($conn,"select * from students where id=".$userid.""));
$cen=mysqli_fetch_array(mysqli_query($conn,"select * from center where id=".$ac['centerid'].""));
$cou=mysqli_fetch_array(mysqli_query($conn,"select * from course where id=".$ac['courseid'].""));


?>
<!DOCTYPE html>
<html lang="en">

<head><meta charset="gb18030">
  
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link href="img/logo/logo.png" rel="icon">
  <title>IRME - Pay Receipt</title>
  <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
  <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="css/ruang-admin.min.css" rel="stylesheet">
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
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
            <h1 class="h3 mb-0 text-gray-900" style="color:#3a3b45!important;">Pay Receipt</h1>
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page">Pay Receipt</li>
            </ol>
          </div>
          
          <!--Row-->
          <!--Row-->
          <!-- Modal Logout -->
          <br>
          
          
          <div class="row" id='DivIdToPrint' >
             <div class="col-sm-3"></div> 
  <div class="col-sm-6" style="border: 1px solid #1B6CD5;width:530px;">
      <div style="text-align:center;text-transform: uppercase;"><h3 style="color:blue;"><?=$ac['name'];?> PAYMENT RECEIPT</h3></div>
    <div class="card">
      <div class="card-body"  style="background:#fff;color:#fff;height: 130px;">
      <img src="../../images/logo.webp" alt="IRME" width="200" height="54" style="width:400px;height:100px;">
     <p style="margin-left: 120px;
    margin-top: -95px;"> <br><p>
     </div>
     <div class="card">
         <br>

     <p style="margin-left:10px;margin-bottom:80px;">Reg.No. <?=$ac['username']?>/<?=date('Y',strtotime($ac['created']));?></p> 
     <p style="margin-left:10px;margin-top: -70px;">Course:- <?=$cou['coursename']?></p>
     <p style="margin-left:10px;margin-top: -7px;">Order Id:- <?=$payment['orderid']?></p>
     <p style="margin-left:10px;margin-top: -7px;">Transaction Id:- <?=$payment['transactionid']?></p>
     <p style="margin-left:10px;margin-top: -7px;">Amount:- <?=$payment['amount']?></p>
     <p style="margin-left:10px;margin-top: -7px;">Pay Date & Time:- <?=date('d-m-Y H:i:s',strtotime($payment['created']));?></p>
     <p style="margin-left: 350px;margin-top: -60px;"> <img src="images/auth.jpeg" height="110" width="100"> <br> Auth Seal & Sign</p>
    
     </div>     
    </div>
  </div>
 


        

        </div></div>
         
         <br><br>
         
        <?php if($ac['status']=='1') { ?>  
        <div style="text-align:center;"><input type='button' id='btn' class="btn btn-primary" value='Print' onclick='printDiv();'></div> <?php } ?> <br><br>
        
        <!---Container Fluid-->
      </div>
      <!-- Footer -->
      <?php include('include/footer.php');?>
      <!-- Modal Center -->
          <div class="modal fade" id="exampleModalCenter" tabindex="-1" role="dialog"
            aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
              <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title" id="exampleModalCenterTitle">Cashback</h5>
                  <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                  </button>
                </div>
                <div class="modal-body">
                    <img src="img/tenor.gif">
                  You have Got Rs 5.
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-outline-primary" data-dismiss="modal">Close</button>
                </div>
              </div>
            </div>
          </div>
      <!-- Footer -->
    </div>
  </div>

  <!-- Scroll to top -->
  <a class="scroll-to-top rounded" href="#page-top">
    <i class="fas fa-angle-up"></i>
  </a>

  <script src="vendor/jquery/jquery.min.js"></script>
  <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
  <script src="js/ruang-admin.min.js"></script>
  <script src="vendor/chart.js/Chart.min.js"></script>
  <script src="js/demo/chart-area-demo.js"></script> 
  <script>
      function copyToClipboard(element) {
  var $temp = $("<input>");
  $("body").append($temp);
  $temp.val($(element).text()).select();
  document.execCommand("copy");
  $temp.remove();
}
  </script>
</body>

</html>