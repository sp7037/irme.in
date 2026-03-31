<?php
session_start();
include("include/config.php");
if($_SESSION['aid']=='' && $_SESSION['type']=='')
{
  header('location:index.php');
}

$id=trim($_GET['sid']);
$tdepo=mysqli_fetch_array(mysqli_query($conn,"select * from exam where id=".$id.""));

if(isset($_POST['submit']))
{
  $a=array();
 $cBox=$_POST['cBox'];
  if(!empty($cBox))
  {
     
      if(is_array($cBox))
      {
          foreach($cBox as $value)
          {
               $a[]=$value;
               $checkData = implode(",", $a);
               $query=mysqli_query($conn,"update exam set stu_assign='".$checkData."' where id='".$id."'");    
                   if($query)
                   {
                     
                     echo '<script>alert("Student Assign Sucessfully. ");window.location.assign("stu_list.php?sid='.$id.'")</script>';
                   }
                else
                {
                    echo '<script>alert("Username Does Not Exits.");window.location.assign("unusedpin.php")</script>';
                }
          }
      }
      else
      {
          $msg="Something Worng";
      }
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
                    <div class="col-md-12" id="printableArea">
                        <div class="card">
                            
                             <div class="card-header">
                                <strong class="card-title">Student List (course Name:- <span style="color:blue"><?=$tdepo['coursename']?></span>)</strong>  <span style="color:red"><?=$msg?></span>
							</div>
                            
                            <div class="card-body">
                    <form method="POST">
                                <table id="bootstrap-data-table-export" class="table table-striped table-bordered" style="font-size: 13px;">
                                 <thead>
                <tr>
                  <th>S. No.</th>
                 <th>Student Name</th>
                 <th><input type="checkbox" id="select"> Action</th>
                </tr>
              </thead>
                                    <tbody>
                <?php 
                $sno=1;
                $fetch_query=mysqli_query($conn,"select * from students where courseid='".$tdepo['courseid']."'");
                while($data=mysqli_fetch_array($fetch_query))
                {
                  $spro=mysqli_fetch_array(mysqli_query($conn,"select stu_assign from exam where id=".$id.""));
                  $langs = explode(",", $spro['stu_assign']);
                ?>

                <tr class="gradeA">
                  <td><?=$sno++;?></td>
                  <td><?=$data['name'];?></td>
                  <td><input name="cBox[]" class="chk" type="checkbox" id="cBox[]" value="<?=$data['id']; ?>" <?php if (in_array($data['id'], $langs)) { echo "checked";} ?> /></td>
                </tr>
              <?php } ?>
                
              </tbody>
              <tfoot>
                <tr>
                    <td  colspan="2"></td>
                    <td colspan="9"><button type="submit" name="submit" onclick="return confirm('Are you sure?');"  class="btn btn-success btn-m"/>Submit</button></td></tr>  
              </tfoot>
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
