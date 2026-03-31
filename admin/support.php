<?php
include('include/config.php');
session_start();
include("include/config.php");
if($_SESSION['aid']=='' && $_SESSION['type']=='')
{
  header('location:index.php');
}
?>
<html class="no-js" lang="en">
<!--<![endif]-->

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Support Pending</title>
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
</head>

<body>
 <?php include('include/header.php'); ?>

      

        <div class="content mt-3">
            <div class="animated fadeIn">
                <div class="row">

                    <div class="col-md-12" id="printableArea">
                        <div class="card">
                            <div class="card-header">
                                <strong class="card-title">Pending Support</strong> 
							</div>
                         
                            <div class="card-body">
                                <table id="bootstrap-data-table-export" class="table table-striped table-bordered" style="font-size: 13px;">
                                <thead>
                <tr>
                 
                  <th style="width:10%;">#</th>
                  <th>Username</th>
                  <th>Mobile</th>
                  <th>Mail</th>
                  <th>Subject</th>
                  <th>Message</th>
                  <th>Image</th>
                  <th>Date</th>
                  <th>Reply</th>
                </tr>
              </thead>
              <tbody>
			  <?php 
			  $no=1;
			  $fetch_query=mysqli_query($conn,"select s.image,s.id,r.mobile,r.username,r.mail,s.subject,s.description,s.created from support s inner join registration r on s.userid=r.id where s.status=0 order by s.id asc");
			  while($fetch_data=mysqli_fetch_array($fetch_query))
			  {
			   
			  ?>
                <tr>
                  <td><?=$no++;?></td>
                  <td><?=$fetch_data['username']?></td>
                  <td><?=$fetch_data['mobile']?></td>
                  <td><?=$fetch_data['mail']?></td>
                  <td><?=$fetch_data['subject']?></td>
                  <td><?=$fetch_data['description']?></td>
                  <td><a href="../member/images/support/<?=$fetch_data['image'];?>" target="_blank"><img src="../member/images/support/<?=$fetch_data['image']?>" width="70" heignt="70"></a></td>
				  <td><?php echo date('d-m-Y',strtotime($fetch_data['created'])); ?></td>
				  <td>
			      <a href="mail.php?id=<?=$fetch_data['id']?>" class="btn btn-mini btn-warning">Reply</a></td>
                </tr>
			  <?php } ?>
              </tbody>
                                </table>
                            </div>
                        </div>
                    </div>



                </div>
            </div><!-- .animated -->
        </div><!-- .content -->


    </div><!-- /#right-panel -->

    <!-- Right Panel -->
 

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
