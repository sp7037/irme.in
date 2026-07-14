<?php
include('include/config.php');
require_once dirname(__DIR__) . '/include/student_application.php';
irme_student_application_ensure_schema($conn);
$activeMenu = 'students_status';
if($_SESSION['aid']=='' && $_SESSION['type']=='')
{
  header('location:index.php');
}

$msg = '';

// Bulk actions: activate or delete selected inactive students
if (!empty($_POST['ids']) && is_array($_POST['ids'])) {
    $ids = array_map('intval', $_POST['ids']);
    $ids = array_filter($ids, function($v) { return $v > 0; });
    if (!empty($ids)) {
        $idList = implode(',', $ids);

        if (isset($_POST['bulk_activate'])) {
            $bulkQuery = mysqli_query($conn, "UPDATE students SET status=1 WHERE id IN ($idList)");
            if ($bulkQuery) {
                $msg = "Selected students activated successfully.";
            } else {
                $msg = "Failed to activate selected students.";
            }
        } elseif (isset($_POST['bulk_delete'])) {
            $bulkQuery = mysqli_query($conn, "DELETE FROM students WHERE id IN ($idList)");
            if ($bulkQuery) {
                $msg = "Selected students deleted successfully.";
            } else {
                $msg = "Failed to delete selected students.";
            }
        }
    }
}


if(isset($_GET['status']) && isset($_GET['id']))
{
    $id=trim($_GET['id']);
    $status=trim($_GET['status']);
    $acstat=$status==1?0:1;
    $query=mysqli_query($conn,"update students set status='".$acstat."' where id=".$id."");
	if($query)
	{
	    echo '<script>alert("Status Changed Sucessfully");</script>';
    	echo '<script>window.location.href = "blocktudents.php";</script>';
		//$msg="Data Updated Successfully";
	}
	else
	{
		$msg="Data Not Updated";
	}
}

if(isset($_GET['del']))
{
    // Ensure we only ever delete a single, specific student row by numeric ID
    $id = isset($_GET['del']) ? (int) $_GET['del'] : 0;
    if ($id > 0) {
        $query=mysqli_query($conn,"DELETE FROM students WHERE id={$id} LIMIT 1");
        if($query)
        {
            echo '<script>alert("Students Delete Successfully");</script>';
            echo '<script>window.location.href = "blocktudents.php";</script>';
        }
        else
        {
            echo '<script>alert("Students Delete Not Successfully");</script>';
        }
    }
}

?>
<html class="no-js" lang="en">
<!--<![endif]-->

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Inactive Students List</title>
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
                            
                             <div class="card-header d-flex justify-content-between align-items-center">
                                <div>
                                    <strong class="card-title">Inactive Students</strong>
                                <small class="text-muted ml-2">(Archived / suspended by admin)</small>  <span style="color:red"><?=$msg?></span>
                                </div>
                                <div>
                                    <!-- Bulk actions -->
                                    <button form="bulkForm" type="submit" name="bulk_activate" class="btn btn-primary btn-sm" onclick="return confirm('Make selected students active?');">Make Active</button>
                                    <button form="bulkForm" type="submit" name="bulk_delete" class="btn btn-danger btn-sm" onclick="return confirm('Delete selected students? This cannot be undone.');">Delete Selected</button>
                                </div>
							</div>
                            
                            <div class="card-body">
                                <form method="post" id="bulkForm">
                                <table id="bootstrap-data-table-export" class="table table-striped table-bordered" style="font-size: 13px;">
                                 <thead>
                <tr>
                  <th><input type="checkbox" id="checkAll"></th>
                  <th>S. No.</th>
                 <th>Name</th>
                 <th>Mobile</th>
                 <th>Email</th>
                 <th>Center Name</th>
                 <th>Course</th>
                <th>Created</th>
                 <th>Action</th>
                </tr>
              </thead>
                                    <tbody>
                <?php 
                $sno=1;
                $fetch_query=mysqli_query($conn,"SELECT * FROM students WHERE status = 0 AND application_status = 'approved' ORDER BY id DESC");
                while($data=mysqli_fetch_array($fetch_query))
                {
                    $center=mysqli_fetch_array(mysqli_query($conn,"select * from center where id='".$data['centerid']."'"));
                    $course=mysqli_fetch_array(mysqli_query($conn,"select * from course where id='".$data['courseid']."'"));
                ?>

                <tr class="gradeA">
                  <td><input type="checkbox" name="ids[]" value="<?=$data['id']?>"></td>
                  <td><?=$sno++;?></td>
                  <td><?=$data['name'];?></td>
                  <td><?=$data['phone'];?></td>
                  <td><?=$data['email'];?></td>
                  <td><?=$center['traningpartner'];?></td>
                  <td><?=$course['coursename'];?></td>
                  <td><?=date('d-m-Y',strtotime($data['created']));?></td>
                  <td class="center">
                    <a href="students_payments.php?id=<?=$data['id']?>"  class="btn btn-success btn-sm">Details</a>
                    <a href="blocktudents.php?id=<?=$data['id']?>&status=<?=$data['status']?>" onclick="return confirm('Are you sure?');" class="btn btn-primary btn-sm">Active</a>
                   <a href="blocktudents.php?del=<?=$data['id']?>" onclick="return confirm('Are you sure?');" class="btn btn-dark btn-sm">Delete</a>
                </tr>
              <?php }?>
                
              </tbody>
                                </table>
                                </form>
                            </div>
                        </div>
                    </div>



                </div>
            </div><!-- .animated -->
        </div><!-- .content -->


    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>
    <!-- Sidebar behaviour -->
    <script src="assets/admin.js"></script>
    <script>
        // Select / deselect all checkboxes
        $(document).ready(function() {
            $('#checkAll').on('click', function() {
                $('input[name="ids[]"]').prop('checked', this.checked);
            });
        });
    </script>
</body>

</html>
