<?php
include("include/config.php");
require_once dirname(__DIR__) . '/include/student_application.php';
if($_SESSION['aid']=='' && $_SESSION['type']=='')
{
  header('location:index.php');
}
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id < 1) {
  header('location: students.php');
  exit;
}
$res = $conn ? mysqli_query($conn, "SELECT * FROM students WHERE id=" . $id) : false;
$data = $res && mysqli_num_rows($res) ? mysqli_fetch_array($res) : null;
if (!$data) {
  echo '<script>alert("Student not found."); window.location.href="students.php";</script>';
  exit;
}
$center=mysqli_fetch_array(mysqli_query($conn,"select * from center where id='".$data['centerid']."'"));
$course=mysqli_fetch_array(mysqli_query($conn,"select * from course where id='".$data['courseid']."'"));

if(isset($_GET['status']) && isset($_GET['id']))
{
    $id = (int)$_GET['id'];
    $status=trim($_GET['status']);
    $acstat=$status==1?0:1;
    $query=mysqli_query($conn,"update students set status='".$acstat."' where id=".$id);
	if($query)
	{
	echo '<script>alert("Status Changed Sucessfully");</script>';
	echo '<script>window.location.href = "students_payments.php";</script>';
	}
	else
	{
		$msg="Data Not Updated";
	}
}
$msg = '';
?>
<html class="no-js" lang="en">
<!--<![endif]-->

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Center Payments </title>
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
                 <div class="row">

              


                    <div class="col-md-12" id="printableArea">
                        <div class="card">
                            
                             <div class="card-header">
                                <strong class="card-title">Training Partner Head Name</strong> :- <span style="color:red"><?=$data['name']?></span>
                                 <div style="text-align:right;">  <a href="students_payments.php?id=<?=$data['id']?>&status=<?=$data['status']?>" onclick="return confirm('Are you sure?');" class="btn-sm btn btn-<?=$data['status']==1?'danger':'success';?>"><?=$data['status']==1?'Block':'Active';?></a>
                               </div>	 
							</div>
                            
                            <div class="card-body">
                                <table class="table table-striped table-bordered" style="font-size: 13px;">
                                 <thead>
                <tr>
                  <th>Mobile</th>
                 <th>Email</th>
                 <th>Age</th>
                 <th>Gender</th>
                 <th>Qualification</th>
                 <th>Center Name</th>
                 <th>Created</th>
                </tr>
              </thead>
                                    <tbody>
            
                <tr class="gradeA">
                  <td><?=$data['phone'];?></td>
                  <td><?=$data['email'];?></td>
                  <td><?=$data['age'];?></td>
                  <td><?=$data['gender'];?></td>
                  <td><?=$data['qualification'];?></td>
                  <td><?=$center['traningpartner'];?></td>
                  <td><?=date('d-m-Y',strtotime($data['created']));?></td>
                 </tr>
              </tbody>
              
              
               <thead>
                <tr>
                  <th>Amount</th>
                 <th>Payment ID</th>
                 <th>Order Id</th>
                 <th>Address</th>
                 <th>Course</th>
                 <th>Username</th>
                 <th>Password</th>
                </tr>
              </thead>
                                    <tbody>
            
                <tr class="gradeA">
                  <td><?=$data['amount'];?></td>
                  <td><?=$data['transactionid'];?></td>
                  <td><?=$data['orderid'];?></td>
                  <td><?=$data['address'];?></td>
                  <td><?=$course['coursename'];?></td>
                  <td><?=$data['username'];?></td>
                  <td><?=$data['password'];?></td>
                 </tr>
                 
                 
                 
                  <tr>
                  <th>Photo</th>
                 <th>PAN Doc</th>
                 <th>Aadhaar</th>
                 <th>10th</th>
                 <th>12th</th>
                 <th>Higher Qual.</th>
                </tr>
              </thead>
                                    <tbody>
                <?php
                $docLabels = irme_student_document_labels();
                ?>
                <tr class="gradeA">
                  <?php foreach (array_keys($docLabels) as $docField):
                    $fn = trim((string)($data[$docField] ?? ''));
                    $url = $fn !== '' ? '../' . irme_student_doc_url($docField, $fn) : '';
                    $label = $docLabels[$docField]['label'];
                  ?>
                  <td>
                    <?php if ($fn === ''): ?>
                      <span class="text-muted">—</span>
                    <?php elseif ($docField === 'photo' && irme_student_is_image_file($fn)): ?>
                      <a target="_blank" href="<?= htmlspecialchars($url) ?>"><img src="<?= htmlspecialchars($url) ?>" alt="<?= htmlspecialchars($label) ?>" style="height:120px;width:120px;object-fit:cover;border-radius:4px;"></a>
                    <?php elseif (irme_student_is_image_file($fn)): ?>
                      <a target="_blank" href="<?= htmlspecialchars($url) ?>"><img src="<?= htmlspecialchars($url) ?>" alt="<?= htmlspecialchars($label) ?>" style="max-height:80px;max-width:100px;object-fit:cover;"></a><br>
                      <small><a target="_blank" href="<?= htmlspecialchars($url) ?>"><?= htmlspecialchars($label) ?></a></small>
                    <?php else: ?>
                      <a target="_blank" href="<?= htmlspecialchars($url) ?>" class="btn btn-sm btn-outline-primary"><i class="fa fa-file-pdf"></i> <?= htmlspecialchars($label) ?></a>
                    <?php endif; ?>
                  </td>
                  <?php endforeach; ?>
               </tr>
                 
                 
              </tbody>
              
              
                                </table>
                            </div>
                        </div>
                    </div>



                </div>
            </div><!-- .animated -->
        </div><!-- .content -->


    </div><!-- /#right-panel -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>

<!-- Sidebar behaviour -->
<script src="assets/admin.js"></script>
</body>

</html>
