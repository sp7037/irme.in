<?php
session_start();
include("include/config.php");
if($_SESSION['aid']=='' && $_SESSION['type']=='')
{
  header('location:index.php');
}

$id=trim($_GET['id']);
$rows=mysqli_fetch_row(mysqli_query($conn,"select * from marksheet where stu_id='".$_GET['stu']."' AND semester='".$_GET['sem']."'"));

if(isset($_POST['submit']))
{
      $year=$_POST['year'];
      $session=$_POST['session'];
      $release=$_POST['release'];
      $status=$_POST['status'];
      if($rows==0)
      {
          $query=mysqli_query($conn,"insert into marksheet set stu_id='".$_GET['stu']."',semester='".$_GET['sem']."',years='".$year."',session='".$session."',date='".$release."',
          status='".$status."'");
      }
     else
      {
           $query=mysqli_query($conn,"update marksheet set years='".$year."',session='".$session."',date='".$release."',
           status='".$status."' where stu_id='".$_GET['stu']."' AND semester='".$_GET['sem']."'");
      }
       if($query)
      {
       echo '<script>alert("Assign & Update Marksheet Successfully");</script>';
	   echo '<script>window.location.href = "mark_stu.php?id='.$_GET['sem'].'";</script>';
      }
    else
    {
         echo '<script>alert("Assign & Update Marksheet Not Successfully");</script>';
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
            });
            $('#select').click(function(){
            if($(this).is(':checked'))
            {
            $('.chk').prop('checked', true);
            }
            else
            {
            $('.chk').prop('checked', false);
            }
            });
        });
    </script>
</head>

<body>
 <?php include('include/header.php'); ?>

      

        <div class="content mt-3">
            <div class="animated fadeIn">
                 <div class="row">
                     
                     
                                  <!--/.col-->

 <div class="col-lg-2">
 
 </div>
      <?php
                  if($_GET['stu']!='' & $_GET['sem']!=''){
                  $fetch=mysqli_fetch_array(mysqli_query($conn,"select * from marksheet where stu_id='".$_GET['stu']."' AND semester='".$_GET['sem']."'"));
                  ?>
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header"><strong>Assign Marksheet</strong> <strong style="color:red"><?=$msg?></strong></div>
					
							<form method="POST" enctype="multipart/form-data">
                            <div class="card-body card-block">
                               
                                    
								
								<lable>Year</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="year" placeholder="Enter Years" required value="<?=$fetch['years'];?>"/>
									</div>
									
										<lable>Session</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="session" placeholder="Enter Session" value="<?=$fetch['session'];?>" required />
									</div>
								
									<lable>Release Date</lable>   <br>
									<div class="form-group">
									   <?=$fetch['date'];?> 
									<input type="date"  class="form-control" name="release" value="<?=$fetch['date'];?>"/>
									</div>
									
										<lable>Status</lable>   <br>
									<div class="form-group">
								    <select class="form-control" name="status">
								    <option value="1" <?php if($fetch['status']==1){echo "selected";} ?>>Publish</option>   
								    <option value="0" <?php if($fetch['status']==0){echo "selected";} ?>>Not Publish</option>  
								    </select>
									</div>
									
									
                                        
									<div class="form-group" style="text-align:center">
										
										<input type="submit" class="btn btn-primary" name="submit" value="Submit">
									</div>			
													</form>
                                                </div>
                                            </div>

										  </div>
                     
                     <?php } ?>
                     
                    <div class="col-md-12" id="printableArea">
                        <div class="card">
                            
                             <div class="card-header">
                                <strong class="card-title">Student List </strong> <span style="color:red"><?=$msg?></span>
							</div>
                            
                            <div class="card-body">
                    <form method="POST">
                                <table id="bootstrap-data-table-export" class="table table-striped table-bordered" style="font-size: 13px;">
                                 <thead>
                <tr>
                  <th>S. No.</th>
                 <th>Student Name</th>
                 <th>Action</th>
                </tr>
              </thead>
                                    <tbody>
                <?php 
                $sno=1;
                $spro=mysqli_query($conn,"select * from exam where semester=".$id." group by semester");
                while($data=mysqli_fetch_array($spro))
                {
                  $ppro = explode(",", $data['stu_assign']);    
                  foreach ($ppro as $item) {
                  $pro=mysqli_fetch_array(mysqli_query($conn,"select * from students where id=".$item.""));
                  $langs=mysqli_fetch_array(mysqli_query($conn,"select * from marksheet where stu_id='".$pro['id']."' AND semester='".$id."' AND status=1"));
                ?>

                <tr class="gradeA">
                  <td><?=$sno++;?></td>
                  <td><?=$pro['name'];?></td>
                  <td><a href="mark_stu.php?stu=<?=$pro['id']?>&sem=<?=$data['semester'];?>" class="btn btn-success btn-m"><?php if($langs['status']==1){echo "Already Assign";} else {echo "Assign";}  ?></a></td>
                </tr>
              <?php }  } ?>
                
              </tbody>
              
               <tbody>
                <?php 
                $sno=1;
                $spro=mysqli_query($conn,"select * from marksheet where  semester='".$id."' order by id desc");
                while($data=mysqli_fetch_array($spro))
                {
                  $pro=mysqli_fetch_array(mysqli_query($conn,"select * from students where id=".$data['stu_id'].""));
                ?>

                <tr class="gradeA">
                  <td><?=$sno++;?></td>
                  <td><?=$pro['name'];?></td>
                  <td><span style="color:blue;">Already Assign</span></td>
                </tr>
              <?php  } ?>
                
              </tbody>
              
              
                    </table>
                    
                    
                    
                    
                    
                    
                    
                    
                    </form>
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
