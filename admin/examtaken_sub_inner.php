<?php
include('include/config.php');
session_start();
include("include/config.php");
if($_SESSION['aid']=='' && $_SESSION['type']=='')
{
  header('location:index.php');
}
$id=trim($_GET['id']);
$fetch=mysqli_fetch_array(mysqli_query($conn,"select * from exam where id='".$id."'"));

if(isset($_GET['allow']) && isset($_GET['id']))
{
    
    $id=trim($_GET['id']);
    $fetchdata=mysqli_fetch_array(mysqli_query($conn,"select * from examtaken where id='".$id."'"));
    $status=trim($_GET['allow']);
    $acstat=$status==1?0:1;
    $query=mysqli_query($conn,"update examtaken set allow='".$acstat."' where id=".$id."");
	if($query)
	{
	   echo '<script>alert("Allow Successfully");</script>';
	   echo '<script>window.location.href = "examtaken_sub_inner.php?id='.$fetchdata['examid'].'";</script>';
	}
	else
	{
		 echo '<script>alert("Something Wrong..");</script>';
	   echo '<script>window.location.href = "examtaken_sub_inner.php?id='.$fetchdata['examid'].'";</script>';
	}
}

if(isset($_GET['summary']) && isset($_GET['id']))
{
    
    $id=trim($_GET['id']);
    $fetchdata=mysqli_fetch_array(mysqli_query($conn,"select * from examtaken where id='".$id."'"));
    $status=trim($_GET['summary']);
    $acstat=$status==1?0:1;
    $query=mysqli_query($conn,"update examtaken set summary='".$acstat."' where id=".$id."");
	if($query)
	{
	   echo '<script>alert("Allow Successfully");</script>';
	   echo '<script>window.location.href = "examtaken_sub_inner.php?id='.$fetchdata['examid'].'";</script>';
	}
	else
	{
		 echo '<script>alert("Something Wrong..");</script>';
	   echo '<script>window.location.href = "examtaken_sub_inner.php?id='.$fetchdata['examid'].'";</script>';
	}
}


if(isset($_GET['uid']) && isset($_GET['id']))
{
    $id=trim($_GET['id']);
    $uid=trim($_GET['uid']);
    $del=mysqli_query($conn,"delete from examtaken where examid='".$id."' AND studentid='".$uid."'");
    if($del)
    {
        $redel=mysqli_query($conn,"delete from result where examid='".$id."' AND userid='".$uid."'");
        if($redel)
        {
            echo '<script>alert("Exam Reset Successfully");</script>';
	        echo '<script>window.location.href = "examtaken_sub_inner.php?id='.$id.'";</script>';
        }
    }
    else
    {
        	 echo '<script>alert("Something Wrong..");</script>';
	   echo '<script>window.location.href = "examtaken_sub_inner.php?id='.$id.'";</script>';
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
                                <strong class="card-title">Subject:- <span style="color:blue;"><?=$fetch['examname']?></span> & Semester :- <span style="color:blue;"><?=$fetch['semester']?></span></strong>  <span style="color:red"><?=$msg?></span>
							</div>
                            
                            <div class="card-body">
                                <table id="bootstrap-data-table-export" class="table table-striped table-bordered" style="font-size: 13px;">
                                 <thead>
                <tr>
                  <th>S. No.</th>
                 <th>Name</th>
                 <th>Total Marks</th>
                 <th>Marks Obtained</th>
                 <th>Question</th>
                 <th>Correct</th>
                 <th>Wrong</th>
                 <th>Exam Date</th>
                 <th>Action</th>
                 </tr>
                 </thead>
                 <tbody>
                <?php 
                $sno=1;
                $fetch_query=mysqli_query($conn,"select * from examtaken where examid='".$id."'");
                while($data=mysqli_fetch_array($fetch_query))
                {
                    $stu=mysqli_fetch_array(mysqli_query($conn,"select * from students where id='".$data['studentid']."'"));
                    $questioncount=mysqli_fetch_array(mysqli_query($conn,"select COUNT(id) as aid from question where examid='".$data['examid']."'"));
                    $divide=$fetch['marks']/$questioncount['aid'];
                    $correct=mysqli_fetch_array(mysqli_query($conn,"select COUNT(id) as ques from result where examid=".$data['examid']." AND userid='".$data['studentid']."' AND correct!=''"));
                    $wrong=mysqli_fetch_array(mysqli_query($conn,"select COUNT(id) as ques from result where examid=".$data['examid']." AND userid='".$data['studentid']."' AND wrong!=''"));
                    $bomarks=$correct['ques']*$divide;
                ?>
                  <tr class="gradeA">
                  <td><?=$sno++;?></td>
                   <td><?=$stu['name'];?></td>
                  <td><?=$fetch['marks'];?></td>
                   <td><?=$bomarks;?></td>
                  <td><?=$questioncount['aid'];?></td>
                  <td><?=$correct['ques']?></td>
                  <td><?=$wrong['ques']?></td>
                  
                  <td><?=date('d-m-Y',strtotime($data['created']));?></td>
                  <td class="center">
                 <!-- <a href="examtaken_sub_inner.php?id=<?=$data['id']?>" class="btn btn-primary btn-sm">View</a>-->
                 <a href="examtaken_sub_inner.php?id=<?=$data['id']?>&allow=<?=$data['allow']?>" class="btn btn-primary btn-sm"  onclick="return confirm('Are you sure?');">
                 <?php if($data['allow']==0){echo "Allow";}else{echo "Already Allow";}?>  
                 </a>
                 <a href="setexam.php?id=<?=$data['examid']?>&uid=<?=$stu['id']?>" class="btn btn-success btn-sm"  onclick="return confirm('Are you sure?');">Set Result</a>
                 <a href="examtaken_sub_inner.php?id=<?=$data['id']?>&summary=<?=$data['summary']?>" class="btn btn-danger btn-sm"  onclick="return confirm('Are you sure?');">
                 <?php if($data['summary']==0){echo "Summary";}else{echo "Already Summary";}?>  
                 </a>
                  <a href="examtaken_sub_inner.php?id=<?=$data['examid']?>&uid=<?=$stu['id']?>" class="btn btn-success btn-sm" style="background:blue;border-color:blue;"  onclick="return confirm('Are you sure?');">Reset Exam</a>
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
