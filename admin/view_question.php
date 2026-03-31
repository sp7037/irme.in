<?php
include('include/config.php');
session_start();
include("include/config.php");
if($_SESSION['aid']=='' && $_SESSION['type']=='')
{
  header('location:index.php');
}
$examid=trim($_GET['vid']);
$exafet=mysqli_fetch_array(mysqli_query($conn,"select * from exam where id='".$examid."'"));

if(isset($_POST['submit']))
{
  
    $question=trim($_POST['question']);
    $optionone=trim($_POST['optionone']);
    $optiontwo=trim($_POST['optiontwo']);
    $optionthree=trim($_POST['optionthree']);
    $optionfour=trim($_POST['optionfour']);
    $answer=trim($_POST['answer']);
    $query=mysqli_query($conn,"update question set question='".$question."',optionone='".$optionone."',optiontwo='".$optiontwo."',
    optionthree='".$optionthree."',optionfour='".$optionfour."',answer='".$answer."',created='".$time."' where id='".$_GET['id']."'");
    if($query)
    {
       echo '<script>alert("Question Updated Successfully");</script>';
	   echo '<script>window.location.href = "view_question.php?vid='.$exafet['id'].'";</script>';
    }
    else
    {
         echo '<script>alert("Question Updated Not Successfully");</script>';
    }
}


if(isset($_GET['status']) &&  isset($_GET['id']))
{
    $id=trim($_GET['id']);
    $status=trim($_GET['status']);
    $acstat=$status==1?0:1;
    $query=mysqli_query($conn,"update question set status='".$acstat."' where id=".$id."");
	if($query)
	{
		$msg="Data Updated Successfully";
	}
	else
	{
		$msg="Data Not Updated";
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
                 <div class="row">

                
                 <?php if(isset($_GET['vid']) && isset($_GET['id']) && !isset($_GET['status'])){
                    $indata=mysqli_fetch_assoc(mysqli_query($conn,"select * from question where id=".$_GET['id'].""));
                    ?>
                    <div class="col-lg-2"></div>
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header"><strong>Update Question</strong> <strong style="color:red"></strong></div>
					
							<form method="POST" enctype="multipart/form-data">
                            <div class="card-body card-block">
                               
                                
								 
									
									<lable>Exam Name</lable>   <br>
									<div class="form-group">
								   	<input type="text"  class="form-control"  value="<?=$exafet['examname'];?>" readonly />
									</div>
									
									<lable>Question</lable>   <br>
									<div class="form-group">
									<textarea name="question" class="form-control"  placeholder="Enter Question"><?=$indata['question']?></textarea>
									</div>
								
								    
								     <lable>Option 1</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="optionone" value="<?=$indata['optionone']?>" placeholder="Enter Option 1" required />
									</div>
									
									<lable>Option 2</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="optiontwo" value="<?=$indata['optiontwo']?>" placeholder="Enter Option 2" required />
									</div>
									
									<lable>Option 3</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="optionthree" value="<?=$indata['optionthree']?>" placeholder="Enter Option 3" required />
									</div>
									
									<lable>Option 4</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="optionfour" value="<?=$indata['optionfour']?>" placeholder="Enter Option 4" required />
									</div>
									
									<lable>Answer</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="answer" value="<?=$indata['answer']?>" placeholder="Enter Answer" required />
									</div>
									
									
                                        
									<div class="form-group" style="text-align:center">
										
										<input type="submit" class="btn btn-primary" name="submit" value="Submit">
									</div>			
													</form>
                                                </div>
                                            </div><?php } ?>
                                            </div>
                   








                    <div class="col-md-12" id="printableArea">
                        <div class="card">
                            
                             <div class="card-header">
                                <strong class="card-title">View Question (Exam Name:- <?=$exafet['examname'];?>)</strong>  <span style="color:red"><?=$msg?></span>
							</div>
                            
                            <div class="card-body">
                                <table id="bootstrap-data-table-export" class="table table-striped table-bordered" style="font-size: 13px;">
                                 <thead>
                <tr>
                  <th>S. No.</th>
                  <th>Question</th>
                 <th>Option 1</th>
                 <th>Option 2</th>
                 <th>Option 3</th>
                 <th>Option 4</th>
                 <th>Answer</th>
                 <th>Created</th>
                 <th>Status</th>
                 <th>Action</th>
                </tr>
              </thead>
                                    <tbody>
                <?php 
                $sno=1;
                $fetch_query=mysqli_query($conn,"select * from question where examid='".$exafet['id']."' order by id desc");
                while($data=mysqli_fetch_array($fetch_query))
                {
                //$tdepo=mysqli_fetch_array(mysqli_query($conn,"select * from course where id=".$data['courseid'].""));
                ?>

                <tr class="gradeA">
                  <td><?=$sno++;?></td>
                  <td><?=$data['question'];?></td>
                  <td><?=$data['optionone'];?></td>
                  <td><?=$data['optiontwo'];?></td>
                  <td><?=$data['optionthree'];?></td>
                  <td><?=$data['optionfour'];?></td>
                  <td><?=$data['answer'];?></td>
                  <td><?=date('d-m-Y',strtotime($data['created']));?></td>
                  <td><span class="badge badge-<?=$data['status']==1?'success':'danger';?>"><?=$data['status']==1?'Active':'De Active';?></span></td>
                  <td class="center">
                    <a href="view_question.php?vid=<?=$exafet['id']?>&id=<?=$data['id']?>&status=<?=$data['status']?>" class="btn btn-success btn-sm" style="background:#566062;border:#566062;" onclick="return confirm('Are you sure?');">Status</a>
                    <a href="view_question.php?vid=<?=$exafet['id']?>&id=<?=$data['id']?>" class="btn btn-success btn-sm" onclick="return confirm('Are you sure Want to Edit?');">Edit</a>
                    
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
