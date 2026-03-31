<?php
@ob_start();
@session_start();
include_once("include/config.php");
if($_SESSION['username'] == '')
{
    header("location:index.php");
}
$userid=$_SESSION['userid'];

$ac=mysqli_fetch_array(mysqli_query($conn,"select * from students where id=".$userid.""));
$right=0;
$wrong=0;

$examtaken=mysqli_num_rows(mysqli_query($conn,"select * from examtaken where examid='".$_POST['examid']."' AND studentid='".$userid."'"));
if($examtaken==1)
{
   echo '<script>alert("This Exam Taken Already By You Thanks");window.location.assign("dashboard.php")</script>';
}
else
{
foreach($_POST['ques'] as $key=>$ques)
{
    $quedata=mysqli_fetch_assoc(mysqli_query($conn,"select * from question where id=".$ques.""));
    
    if(trim($quedata['answer'] == $_POST[$ques]))
    {
        $right ++;
      $connect=mysqli_query($conn,"insert into result set userid='".$userid."',examid='".$quedata['examid']."',questionid='".$quedata['id']."',correct='Correct',answer='".$_POST[$ques]."'");
    }
    else
    {
        $wrong++;
        $connect=mysqli_query($conn,"insert into result set userid='".$userid."',examid='".$quedata['examid']."',questionid='".$quedata['id']."',wrong='Wrong',answer='".$_POST[$ques]."'");
    }
}
if($_POST['examid'])
{
     mysqli_query($conn,"insert into examtaken set examid='".$_POST['examid']."',studentid='".$userid."',created='".$time."'");
}
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <meta name="description" content="">
  <meta name="author" content="">
  <link href="img/logo/logo.png" rel="icon">
  <title>Exam</title>
  <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
  <link href="vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet" type="text/css">
  <link href="css/ruang-admin.min.css" rel="stylesheet">
  
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
  <style>

  @import url('https://fonts.googleapis.com/css2?family=Roboto&display=swap');

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Roboto', sans-serif
}


.container {
    margin: 30px auto;
    background: white;
    padding: 20px 15px
}

label.box {
    display: flex;
    margin-top: 10px;
    padding: 10px 12px;
    border-radius: 5px;
    cursor: pointer;
    border: 1px solid #ddd
}

#one:checked~label.first,
#two:checked~label.second,
#three:checked~label.third,
#four:checked~label.forth,
#five:checked~label.fifth,
#six:checked~label.sixth,
#seven:checked~label.seveth,
#eight:checked~label.eighth {
    border-color: #8e498e
}

#one:checked~label.first .circle,
#two:checked~label.second .circle,
#three:checked~label.third .circle,
#four:checked~label.forth .circle,
#five:checked~label.fifth .circle,
#six:checked~label.sixth .circle,
#seven:checked~label.seveth .circle,
#eight:checked~label.eighth .circle {
    border: 6px solid #8e498e;
    background-color: #fff
}

label.box:hover {
    background: #d5bbf7
}

label.box .course {
    display: flex;
    align-items: center;
    width: 100%
}

label.box .circle {
    height: 22px;
    width: 22px;
    border-radius: 50%;
    margin-right: 15px;
    border: 2px solid #ddd;
    display: inline-block
}



.btn.btn-primary {
    border-radius: 25px;
    margin-top: 20px
}

@media(max-width: 450px) {
    .subject {
        font-size: 12px
    }
}     
      
  </style>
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
            <h3 class="h3 mb-0 text-gray-800">Exam Complete</h3>
            <ol class="breadcrumb">
              <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
              <li class="breadcrumb-item">Online Exam</li>
              
            </ol>
          </div>
          
 <form method="POST" name="examform" action="check_exam.php">
          <div class="row">
             
        <div class="container mb-5">
             <h3 class="m-0 text-primary" style="color:blue !important;text-align:center;">Thanku <?=$ac['name'];?> Giving The Exam</h3>
             <br>
             <p style="color:blue !important;text-align:center;">All content goes here....</p>
             
   
</div>   
            

          </div>
          
          
          </form> 
          
          
          
          
          
          
          
          
          <!-- Modal Logout -->
          

        </div>
        <!---Container Fluid-->
      </div>
      <!-- Footer -->
      <?php include('include/footer.php');?>
      <!-- Footer -->
    </div>
  </div>

  <!-- Scroll to top -->
  <a class="scroll-to-top rounded" href="#page-top">
    <i class="fas fa-angle-up"></i>
  </a>

  <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="vendor/jquery-easing/jquery.easing.min.js"></script>
  <script src="js/ruang-admin.min.js"></script>
<script type="text/javascript">

</script>
</body>

</html>