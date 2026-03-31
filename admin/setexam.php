<?php
@ob_start();
@session_start();
include("include/config.php");
if($_SESSION['aid']=='' && $_SESSION['type']=='')
{
  header('location:index.php');
}
$id=trim($_GET['id']);
$uid=trim($_GET['uid']);
$fetch=mysqli_fetch_array(mysqli_query($conn,"select * from exam where id='".$id."'"));
$stu=mysqli_fetch_array(mysqli_query($conn,"select * from students where id='".$uid."'"));
$questioncount=mysqli_fetch_array(mysqli_query($conn,"select COUNT(id) as aid from question where examid='".$id."'"));
$divide=$fetch['marks']/$questioncount['aid'];
$correct=mysqli_fetch_array(mysqli_query($conn,"select COUNT(id) as ques from result where examid=".$id." AND userid='".$uid."' AND correct!=''"));
$bomarks=$correct['ques']*$divide;
if(isset($_GET['sid']))
{
   
    $sid=$_GET['sid'];
    $fetchdata=mysqli_fetch_array(mysqli_query($conn,"select * from result where id='".$sid."'"));
    if($fetchdata['wrong']!='')
    {
       $query=mysqli_query($conn,"update result set wrong='',correct='correct' where id='".$sid."'");
    }
    else
    {
         $query=mysqli_query($conn,"update result set wrong='wrong',correct='' where id='".$sid."'");
    }
	if($query)
	{
	   if($fetchdata['answer']=='')
	   {
	       mysqli_query($conn,"update result set answer='update by admin' where id='".$sid."'");
	   }
	   echo '<script>alert("Result Update Successfully");</script>';
	   echo '<script>window.location.href = "setexam.php?id='.$fetchdata['examid'].'&uid='.$fetchdata['userid'].'";</script>';
	}
	else
	{
		 echo '<script>alert("Something Wrong..");</script>';
	  echo '<script>window.location.href = "setexam.php?id='.$fetchdata['examid'].'&uid='.$fetchdata['userid'].'";</script>';
	} 
}

?>
<html class="no-js" lang="en">
<!--<![endif]-->

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Un Active User</title>
    <meta name="description" content="">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="apple-touch-icon" href="apple-icon.png">
    <link rel="shortcut icon" href="favicon.ico">


    <link rel="stylesheet" href="vendors/bootstrap/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="vendors/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="vendors/themify-icons/css/themify-icons.css">
    <link rel="stylesheet" href="vendors/flag-icon-css/css/flag-icon.min.css">
    <link rel="stylesheet" href="vendors/selectFX/css/cs-skin-elastic.css">
    <link rel="stylesheet" href="vendors/datatables.net-bs4/css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="vendors/datatables.net-buttons-bs4/css/buttons.bootstrap4.min.css">

    <link rel="stylesheet" href="assets/css/style.css">

    <link href='https://fonts.googleapis.com/css?family=Open+Sans:400,600,700,800' rel='stylesheet' type='text/css'>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script>
        $(document).ready(function(){
            $('#stage').change(function(){
                window.location.href = "activeuser.php?stage="+$(this).val();
            })
        });
    </script>
</head>

<body>
 <?php include('include/header.php'); ?>

      

        <div class="content mt-3">
            <div class="animated fadeIn">
           

                    <div class="col-md-12" id="printableArea">
                        <div class="card">
                            
                             <div class="card-header">
                                <strong class="card-title">Subject:- <span style="color:blue;"><?=$fetch['examname']?></span> & Semester :- <span style="color:blue;"><?=$fetch['semester']?></span>
                                & Student:-<span style="color:blue;"><?=$stu['name'];?></span>  & Marks Obtained:- <span style="color:green;"><?=$bomarks;?></span>
                                </strong>  <span style="color:red"><?=$msg?></span>
							</div>
                            
                            <div class="card-body">
                                <table class="table table-striped table-bordered" style="font-size: 13px;">
                                 <thead>
                <tr>
                  <th>S. No.</th>
                 <th>Question</th>
                 <th>Answer</th>
                </tr>
                 </thead>
                 <tbody>
                <?php 
                $sno=1;
                $fetch_query=mysqli_query($conn,"select * from result where examid='".$id."' AND userid='".$uid."'");
                while($data=mysqli_fetch_array($fetch_query))
                {
                   $questioncount=mysqli_fetch_array(mysqli_query($conn,"select * from question where id='".$data['questionid']."'"));
                  
                ?>
                  <tr class="gradeA">
                  <td><?=$sno++;?></td>
                   <td><?=$questioncount['question'];?></td>
                  <td><a href="setexamresult.php?id=<?=$data['examid']?>&uid=<?=$data['userid']?>&sid=<?=$data['id'];?>"><span style="color:red"><?php if($data['wrong']!=''){echo $data['wrong']; } else ?></span><span style="color:green"><?php { echo $data['correct'];}?></span></a></td>
                  </tr>
              <?php }?>
                
              </tbody>
                                </table>
                            </div>
                        </div>
                    </div>



                </div>
            </div><!-- .animated -->
        </div><!-- .content -->


    </div><!-- /#right-panel -->

   


    <script src="vendors/jquery/dist/jquery.min.js"></script>
    <script src="vendors/popper.js/dist/umd/popper.min.js"></script>
    <script src="vendors/bootstrap/dist/js/bootstrap.min.js"></script>
    <script src="assets/js/main.js"></script>


    <script src="vendors/datatables.net/js/jquery.dataTables.min.js"></script>
    <script src="vendors/datatables.net-bs4/js/dataTables.bootstrap4.min.js"></script>
    <script src="vendors/datatables.net-buttons/js/dataTables.buttons.min.js"></script>
    <script src="vendors/datatables.net-buttons-bs4/js/buttons.bootstrap4.min.js"></script>
    <script src="vendors/jszip/dist/jszip.min.js"></script>
    <script src="vendors/pdfmake/build/pdfmake.min.js"></script>
    <script src="vendors/pdfmake/build/vfs_fonts.js"></script>
    <script src="vendors/datatables.net-buttons/js/buttons.html5.min.js"></script>
    <script src="vendors/datatables.net-buttons/js/buttons.print.min.js"></script>
    <script src="vendors/datatables.net-buttons/js/buttons.colVis.min.js"></script>
    <script src="assets/js/init-scripts/data-table/datatables-init.js"></script>


</body>

</html>
