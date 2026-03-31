<?php
@ob_start();
@session_start();
include("include/config.php");

if($_SESSION['aid']=='' && $_SESSION['type']=='')
{
	header('location:index.php');
}
$time= date('Y-m-d H:i:s');
$examid=trim($_GET['id']);
$exafet=mysqli_fetch_array(mysqli_query($conn,"select * from exam where id='".$examid."'"));
$msg="";
if(isset($_POST['submit']))
{
  
    
    $question=trim($_POST['question']);
    $optionone=trim($_POST['optionone']);
    $optiontwo=trim($_POST['optiontwo']);
    $optionthree=trim($_POST['optionthree']);
    $optionfour=trim($_POST['optionfour']);
    $answer=trim($_POST['answer']);
    $query=mysqli_query($conn,"insert into question set examid='".$examid."',question='".$question."',optionone='".$optionone."',optiontwo='".$optiontwo."',
    optionthree='".$optionthree."',optionfour='".$optionfour."',answer='".$answer."',created='".$time."'");
    if($query)
    {
       echo '<script>alert("Question Added Successfully");</script>';
	   echo '<script>window.location.href = "add_question.php?id='.$examid.'";</script>';
    }
    else
    {
         echo '<script>alert("Question Added Not Successfully");</script>';
    }
}






?>





<html class="no-js" lang="en">
<!--<![endif]-->

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Add Question</title>
    <meta name="description" content="">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="apple-touch-icon" href="apple-icon.png">
    <link rel="shortcut icon" href="favicon.ico">


    <link rel="stylesheet" href="vendors/bootstrap/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="vendors/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="vendors/themify-icons/css/themify-icons.css">
    <link rel="stylesheet" href="vendors/flag-icon-css/css/flag-icon.min.css">
    <link rel="stylesheet" href="vendors/selectFX/css/cs-skin-elastic.css">

    <link rel="stylesheet" href="assets/css/style.css">

    <link href='https://fonts.googleapis.com/css?family=Open+Sans:400,600,700,800' rel='stylesheet' type='text/css'>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>


</head>

<body>
    <!-- Left Panel -->

 <?php include('include/header.php'); ?>
	 <!-- Header-->

    

        <div class="content mt-3">
            <div class="animated fadeIn">


                <div class="row">
                  
                    <!--/.col-->

 <div class="col-lg-2">
 
 </div>
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header"><strong>Add Question</strong> <strong style="color:red"><?=$msg?></strong></div>
					
							<form method="POST" enctype="multipart/form-data">
                            <div class="card-body card-block">
                               
                                
								 
									
									<lable>Exam Name</lable>   <br>
									<div class="form-group">
								   	<input type="text"  class="form-control"  value="<?=$exafet['examname'];?>" readonly />
									</div>
									
									<lable>Question</lable>   <br>
									<div class="form-group">
									<textarea name="question" class="form-control" placeholder="Enter Question"></textarea>
									</div>
								
								    
								     <lable>Option 1</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="optionone" placeholder="Enter Option 1" required />
									</div>
									
									<lable>Option 2</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="optiontwo" placeholder="Enter Option 2" required />
									</div>
									
									<lable>Option 3</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="optionthree" placeholder="Enter Option 3" required />
									</div>
									
									<lable>Option 4</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="optionfour" placeholder="Enter Option 4" required />
									</div>
									
									<lable>Answer</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="answer" placeholder="Enter Answer" required />
									</div>
									
									
                                        
									<div class="form-group" style="text-align:center">
										
										<input type="submit" class="btn btn-primary" name="submit" value="Submit">
									</div>			
													</form>
                                                </div>
                                            </div>

										  </div>
                                        </div><!-- .animated -->
                                    </div><!-- .content -->
                               <!-- /#right-panel -->
                                <!-- Right Panel -->
                                
                                
                                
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

                              




                            <script src="vendors/jquery/dist/jquery.min.js"></script>
                            <script src="vendors/popper.js/dist/umd/popper.min.js"></script>

                            <script src="vendors/jquery-validation/dist/jquery.validate.min.js"></script>
                            <script src="vendors/jquery-validation-unobtrusive/dist/jquery.validate.unobtrusive.min.js"></script>

                            <script src="vendors/bootstrap/dist/js/bootstrap.min.js"></script>
                            <script src="assets/js/main.js"></script>
</body>
</html>
