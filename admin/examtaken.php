<?php
include("include/config.php");
if($_SESSION['aid']=='' && $_SESSION['type']=='')
{
  header('location:index.php');
}
$msg="";
if(isset($_GET['allow']) && isset($_GET['id']))
{
    $id=trim($_GET['id']);
    $status=trim($_GET['allow']);
    $acstat=$status==1?0:1;
    $query=mysqli_query($conn,"update examtaken set allow='".$acstat."' where id=".$id."");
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<?php
$sidebar = __DIR__ . "/partials/admin_sidebar.php";
if (!file_exists($sidebar)) {
    die("Sidebar missing: " . $sidebar);
}
include_once($sidebar);
?>  
        <div class="content mt-3">
            <div class="animated fadeIn">
                    <div class="col-md-12" id="printableArea">
                        <div class="card">
                            
                             <div class="card-header">
                                <strong class="card-title">Exam Taken</strong>  <span style="color:red"><?=$msg?></span>
							</div>
                            
                            <div class="card-body">
                                <table id="bootstrap-data-table-export" class="table table-striped table-bordered" style="font-size: 13px;">
                                 <thead>
                <tr>
                  <th>S. No.</th>
                 <th>Course Name</th>
                 <th>Created</th>
                 <th>Action</th>
                 </tr>
                 </thead>
                 <tbody>
                <?php 
                $sno=1;
                $fetch_query=mysqli_query($conn,"select * from course where status=1");
                while($data=mysqli_fetch_array($fetch_query))
                {
                ?>
                  <tr class="gradeA">
                  <td><?=$sno++;?></td>
                  <td><?=$data['coursename'];?></td>
                  <td><?=date('d-m-Y',strtotime($data['created']));?></td>
                  <td class="center">
                  <a href="examtaken_inner.php?id=<?=$data['id']?>" class="btn btn-primary btn-sm">View</a>
                  <a href="marksheet.php?id=<?=$data['id']?>" class="btn btn-info btn-sm">Marksheet</a>
                 
                 <!--<a href="examtaken_inner.php?id=<?//=$data['id']?>&allow=<?//=$data['allow']?>" class="btn btn-primary btn-sm"  onclick="return confirm('Are you sure?');">View</a>
                 --> </tr>
              <?php }?>
                
              </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>
<script src="assets/admin.js"></script>
</body>
</html>