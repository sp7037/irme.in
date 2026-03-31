<?php
session_start();
include("include/config.php");
if($_SESSION['aid']=='' && $_SESSION['type']=='')
{
  header('location:index.php');
}

$id=trim($_GET['id']);
$rows=mysqli_fetch_array(mysqli_query($conn,"select * from students where id='".$id."'"));


if(isset($_POST['submit']))
{
      $transactionid=$_POST['transactionid'];
      $orderid=$_POST['orderid'];
      $amount=$_POST['amount'];
    
       $query=mysqli_query($conn,"insert into payment set transactionid='".$transactionid."',orderid='".$orderid."',amount='".$amount."',userid='".$id."',courseid='".$rows['courseid']."'
       ,created='".$time."'");
       if($query)
       {
       $finalamount=$rows['amount']+$amount;     
       mysqli_query($conn,"update students set amount='".$finalamount."' where id='".$id."'")  ;     
       echo '<script>alert("Assign & Update Marksheet Successfully");</script>';
	   echo '<script>window.location.href = "payments.php?id='.$id.'";</script>';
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
                  if($_GET['edit']!=''){
                  $fetch=mysqli_fetch_array(mysqli_query($conn,"select * from marksheet where stu_id='".$_GET['stu']."' AND semester='".$_GET['sem']."'"));
                  ?>
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header"><strong>update Payments</strong> <strong style="color:red"><?=$msg?></strong></div>
					       <form method="POST" enctype="multipart/form-data">
                            <div class="card-body card-block">
                               <lable>Transaction ID</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="year" placeholder="Enter Years" required value="<?=$fetch['years'];?>"/>
									</div>
									
										<lable>Order ID</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="session" placeholder="Enter Session" value="<?=$fetch['session'];?>" required />
									</div>
								
									<lable>Amount</lable>   <br>
									<div class="form-group">
									   <?=$fetch['date'];?> 
									<input type="date"  class="form-control" name="release" value="<?=$fetch['date'];?>"/>
									</div>
									
									<div class="form-group" style="text-align:center">
									<input type="submit" class="btn btn-primary" name="update" value="Update">
									</div>			
									</form>
                                      </div>
                                    </div>
                                   </div>
                     
                     <?php } else { ?>
                     
                     <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header"><strong>Add Payments (<?=$rows['name']?> Already Paid <?=$rows['amount']?>)</strong> <strong style="color:red"><?=$msg?></strong></div>
					       <form method="POST" enctype="multipart/form-data">
                            <div class="card-body card-block">
                               <lable>Transaction ID</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="transactionid" placeholder="Enter Transaction ID" required />
									</div>
									
										<lable>Order ID</lable>   <br>
									<div class="form-group">
									<input type="text"  class="form-control" name="orderid" placeholder="Enter Order ID"required />
									</div>
								
									<lable>Amount</lable>   <br>
									<div class="form-group">
									   <?=$fetch['date'];?> 
									<input type="text"  class="form-control" name="amount" placeholder="Enter Amount" required/>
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
                                <strong class="card-title">Payment List </strong> <span style="color:red"><?=$msg?></span>
							</div>
                            
                            <div class="card-body">
                            <form method="POST">
                            <table id="bootstrap-data-table-export" class="table table-striped table-bordered" style="font-size: 13px;">
                            <thead>
                  <tr>
                  <th>S. No.</th>
                 <th>Transaction ID</th>
                 <th>Order ID</th>
                 <th>Amount</th>
                 <th>Created</th>
                </tr>
              </thead>
                                    <tbody>
                <?php 
                $sno=1;
                $spro=mysqli_query($conn,"select * from payment where userid=".$id." order by id desc");
                while($data=mysqli_fetch_array($spro))
                {
                 
                ?>

                <tr class="gradeA">
                  <td><?=$sno++;?></td>
                  <td><?=$data['transactionid'];?></td>
                  <td><?=$data['orderid'];?></td>
                  <td><?=$data['amount'];?></td>
                  <td><?=date('d-m-Y',strtotime($data['created']));?></td>
                </tr>
              <?php }  ?>
                
              </tbody>
                    </table></form>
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
