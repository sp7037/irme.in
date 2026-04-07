<?php
ob_start();
include_once("include/config.php");
if($_SESSION['username'] == '')
{
    header("location:index.php");
}

//$scount=array(0,6,24,96,384,1536);

$setting=mysqli_fetch_array(mysqli_query($conn,"select * from setting"));
$userid   = $_SESSION['userid'];

$color=array('danger','warning','info','dark','primary','success');

$encodedUrl = str_rot13($_SESSION['username']);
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
  <title>IRME - Dashboard</title>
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
            <h1 class="h3 mb-0 text-gray-900" style="color:#3a3b45!important;">Dashboard</h1>
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="./">Home</a></li>
              <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
            </ol>
          </div>
          
          <?php  if($ac['status']==0) {?>
          <h3 style="color:red;">You haven't been verified by admin yet.. Please Wait For Admin Verifcation...</h3>
          <?php } ?>
          
           <?php  if($ac['pay_status']==0) {?>
          <h3 style="color:green;">You have Not Paid Course Fees ... <a href="fees_pay.php" style="color:blue;">Pay Now</a></h3>
          <?php } ?>
          
          <?php  if($ac['pay_status']==4) {?>
          <h3 style="color:green;">You have Paid Only Half Fees ... <a href="fees_pay.php" style="color:blue;">Pay Now</a></h3>
          <?php } ?>
          
           <br>
          <div class="row mb-3">
            <!-- Earnings (Monthly) Card Example -->
            <div class="col-xl-3 col-md-6 mb-4 ">
              <div class="card h-100 bg-gradient-warning" style="background:#1F6AD6;">
                <div class="card-body">
                  <div class="row align-items-center">
                    <div class="col mr-2">
                      <div class="text-xs font-weight-bold text-uppercase mb-1">Center Name</div>
                      <div class="h5 mb-0 font-weight-bold text-gray-900"><?=$cen['traningpartner']?></div>
                      <div class="mt-2 mb-0 text-muted text-xs">Mobile:
                       <div class="h5 mb-0 font-weight-bold text-gray-900"><?=$ac['phone']?></div>Email:
                       <div class="h5 mb-0 mr-3 font-weight-bold text-gray-900"><?=$ac['email']?></div>Date of Admission
                       <div class="h5 mb-0 font-weight-bold text-gray-900"><?=date('d-m-Y',strtotime($ac['created']));?></div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <!-- Earnings (Annual) Card Example -->
            <div class="col-xl-12 col-md-6 mb-4">
              <div class="card h-100 bg-gradient-info" style="background:#1F6AD6;">
                <div class="card-body">
                  <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                      <div class="text-xs font-weight-bold text-uppercase mb-1">Important Points (FAQs)</div>
                      <li><a href="#" style="color:yellow";>Q1 What shall I learn From The Course?</a></li>
                      <li><a href="#" style="color:yellow";>Q2.Can I open my own Clinic?</a></li>
                       <li><a href="#" style="color:yellow";>Q3 .Does Indian government recognize CMS ED course?</a></li>
                       <li><a href="#" style="color:yellow";>Q4. What are other similar courses?</a></li>
                      
                      <div class="mt-2 mb-0 text-muted text-xs">
                      </div>
                    </div>
                    
                  </div>
                </div>
              </div>
            </div>
            <!-- New User Card Example -->
            <div class="col-xl-3 col-md-6 mb-4">
              <div class="card h-100 bg-gradient-warning" style="background:#1F6AD6;">
                <div class="card-body">
                  <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                      <div class="text-xs font-weight-bold text-uppercase mb-1">Study Material</div>
                      <ul>
                          <li><a href="https://drive.google.com/file/d/11EfRDp2IFZYpG8CDSIqVUFFoZbGg6XRe/view" style="color:yellow";>Text Book on Anatomy & Physiology(English)</a></li>
                      <li><a href="https://drive.google.com/file/d/1TsfWR-6WVswFqpJ3NCWVSnbUzuL9PXXc/view" style="color:yellow";> Anatomy & Physiology(Hindi Notes)</a></li>
                    <li><a href="https://drive.google.com/file/d/1x52UKUIYRX_LdYys0fVjAG7huSSfh0zO/view" style="color:yellow";> Basic Pathology</a></li>
                    <li><a href="https://nios.ac.in/media/documents/secscicour/English/Chapter-32.pdf" style="color:yellow";>Health & Hygiene</a></li>
                     <li><a href="MedicalJusprudence.pdf" style="color:yellow";>MEDICAL JURISPRUDENCE AND TOXICOLOGY </a></li>
                      <li><a href="http://clinicalestablishments.gov.in/WriteReadData/4571.pdf" style="color:yellow";>OBSTETRICS & GYNAECOLOGY </a></li>
                      <li><a href="https://www.who.int/docs/default-source/primary-health/vision.pdf" style="color:yellow";>Primary Health Care </a></li>
                      <li><a href="http://download2263.mediafire.com/wlcmdgfyvzig/psqn1i46ezesekl/Davidson+23rd+Edition%7Cwww.paulkavinpk.blogspot.com.pdf" style="color:yellow";>Practice of Medicines </a></li>
                      <li><a href="CMSED_Book.pdf" style="color:yellow";>Essential Drugs By W.H.O. </a></li>
                      </ul>
                      
                      <div class="mt-2 mb-0 text-muted text-xs">
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <!-- Pending Requests Card Example -->
            <div class="col-xl-3 col-md-6 mb-4">
              <div class="card h-100 bg-gradient-info" style="background:#1F6AD6;">
                <div class="card-body">
                  <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                      <div class="text-xs font-weight-bold text-uppercase mb-1">Examination</div>
                      <a href="IRME-CMS ED.pdf" style="color:yellow";>CMS & ED Complete Syllabus</a>
                  </div>
                </div>
              </div>
            </div>
        
            <!-- Message From Customer-->
            
           
            
          </div>
          <!--Row-->
 <div style="text-align:center;"><h3 style="color:blue;"><?=$ac['name'];?> Your ID Card</h3></div>
          <!--Row-->
          <!-- Modal Logout -->
          <br>
          
          
          <div class="row" id='DivIdToPrint' >
             <div class="col-sm-3"></div> 
  <div class="col-sm-6" style="border: 1px solid #1B6CD5;width:500px;">
    <div class="card">
      <div class="card-body"  style="background:#fff;color:#fff;height: 130px;">
      <img src="../../images/logo.webp" alt="IRME" width="200" height="54" style="width:400px;height:100px;">
     <p style="margin-left: 120px;
    margin-top: -95px;"> <br><p>
     </div>
     <div class="card">
         <br>

     <p style="margin-left:10px;">Reg.No. <?=$ac['username']?>/<?=date('Y',strtotime($ac['created']));?></p>   <img src="../simg/header/<?=$ac['photo'];?>" style="width:150px;height:150px;margin-left:350px;margin-top:-50px;">
     <p style="margin-top:-100px;margin-left:10px;">Name:- <?=$ac['name']?></p>
     <p style="margin-left:10px;">DOB:-<?=date('d-m-Y',strtotime($ac['age']));?></p>
     <p style="margin-left:10px;">Course:- <?=$cou['coursename']?></p>
     <p style="margin-left:10px;">Center:- <?=$cen['traningpartner']?></p>
     <p style="margin-left:10px;">Session:- <?=date('Y',strtotime($ac['created']));?></p>
      <p style="margin-left:10px;">Status:- <?php  if($ac['status']==0) { ?><span style="color:red;">Not Active</span><?php } if($ac['status']==1) { ?><span style="color:green;">Active</span><?php } ?></p>
     <p style="margin-left:10px;">Fees:- <?php  if($ac['pay_status']==0) {?><span style="color:red;">Not Paid</span><?php } if($ac['pay_status']==4) {echo "<span style='color:blue;'>Half Paid</span>";;} if($ac['pay_status']==1) { echo "<span style='color:green;'>Paid</span>"; }?></p>
     <p style="margin-left: 450px;margin-top: -60px;"> Dr SS Choudhary <br> Auth Seal & Sign</p>
    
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