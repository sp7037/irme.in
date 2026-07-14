<?php
@ob_start();
@session_start();
include('include/config.php');
require_once dirname(__DIR__) . '/include/student_application.php';
irme_student_application_ensure_schema($conn);
$activeMenu = 'students_status';

if($_SESSION['aid']=='' && $_SESSION['type']=='') {
  header('location:index.php');
  exit;
}

$msg = '';

// Toggle status (block/unblock)
if(isset($_GET['status']) && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $status = (int) $_GET['status'];
    $acstat = ($status == 1) ? 0 : 1;

    $query = mysqli_query($conn, "UPDATE students SET status='{$acstat}' WHERE id={$id}");
    if($query) {
        echo '<script>alert("Status Changed Successfully");</script>';
        echo '<script>window.location.href = "activestudents.php";</script>';
        exit;
    } else {
        $msg = "Data Not Updated";
    }
}

// Delete
if(isset($_GET['del'])) {
    $id = (int) $_GET['del'];
    $query = mysqli_query($conn, "DELETE FROM students WHERE id={$id}");
    if($query) {
        echo '<script>alert("Student Deleted Successfully");</script>';
        echo '<script>window.location.href = "activestudents.php";</script>';
        exit;
    } else {
        echo '<script>alert("Student Delete Not Successfully");</script>';
    }
}

/**
 * Filters
 */
$search = trim($_GET['q'] ?? '');
$centerFilter = (int)($_GET['centerid'] ?? 0);
$courseFilter = (int)($_GET['courseid'] ?? 0);

// Dropdown data
$centersRes = mysqli_query($conn, "SELECT id, traningpartner FROM center ORDER BY traningpartner ASC");
$coursesRes = mysqli_query($conn, "SELECT id, coursename FROM course ORDER BY coursename ASC");

// Build WHERE clause safely
$where = "s.status = 1 AND (s.application_status = 'approved' OR s.application_status IS NULL OR s.application_status = '')";
if($search !== '') {
    $safe = mysqli_real_escape_string($conn, $search);
    $where .= " AND (s.name LIKE '%{$safe}%' OR s.phone LIKE '%{$safe}%' OR s.email LIKE '%{$safe}%' OR s.username LIKE '%{$safe}%')";
}
if($centerFilter > 0) {
    $where .= " AND s.centerid = {$centerFilter}";
}
if($courseFilter > 0) {
    $where .= " AND s.courseid = {$courseFilter}";
}

// Fetch students with joins (faster + avoids N+1 queries)
$sql = "
  SELECT
    s.*,
    c.traningpartner AS center_name,
    co.coursename AS course_name
  FROM students s
  LEFT JOIN center c ON c.id = s.centerid
  LEFT JOIN course co ON co.id = s.courseid
  WHERE {$where}
  ORDER BY s.id DESC
";
$studentsRes = mysqli_query($conn, $sql);
?>
<!doctype html>
<html class="no-js" lang="en">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Active Students List</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="assets/admin.css">
</head>

<body>

<?php
// ✅ correct include path (do not change sidebar file)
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
          <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
            <div>
              <strong class="card-title">Active Students List</strong>
              <?php if(!empty($msg)): ?>
                <span class="ml-2" style="color:red"><?= htmlspecialchars($msg) ?></span>
              <?php endif; ?>
            </div>

            <div class="d-flex align-items-center mt-2 mt-md-0">
            <!-- Filters -->
            <form method="get" class="form-inline mb-0 mr-2">
              <input
                type="text"
                name="q"
                value="<?= htmlspecialchars($search) ?>"
                class="form-control form-control-sm mr-2"
                placeholder="Name, mobile, email, or registration no."
                style="min-width: 220px;"
              >

              <select name="centerid" class="form-control form-control-sm mr-2">
                <option value="0">All Centers</option>
                <?php while($c = mysqli_fetch_assoc($centersRes)): ?>
                  <option value="<?= (int)$c['id'] ?>" <?= ($centerFilter==(int)$c['id'])?'selected':'' ?>>
                    <?= htmlspecialchars($c['traningpartner']) ?>
                  </option>
                <?php endwhile; ?>
              </select>

              <select name="courseid" class="form-control form-control-sm mr-2">
                <option value="0">All Courses</option>
                <?php while($co = mysqli_fetch_assoc($coursesRes)): ?>
                  <option value="<?= (int)$co['id'] ?>" <?= ($courseFilter==(int)$co['id'])?'selected':'' ?>>
                    <?= htmlspecialchars($co['coursename']) ?>
                  </option>
                <?php endwhile; ?>
              </select>

              <button type="submit" class="btn btn-primary btn-sm mr-2">Apply</button>
              <a href="activestudents.php" class="btn btn-light btn-sm mr-2">Reset</a>
            </form>
            <a href="add_students.php" class="btn btn-success btn-sm">Add New Student</a>
            </div>
          </div>

          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-striped table-bordered mb-0" style="font-size: 13px;">
                <thead>
                  <tr>
                    <th style="width:70px;">S. No.</th>
                    <th>Name</th>
                    <th style="width:130px;">Mobile</th>
                    <th>Email</th>
                    <th>Center</th>
                    <th>Course</th>
                    <th style="width:110px;">Created</th>
                    <th style="width:260px;">Action</th>
                  </tr>
                </thead>

                <tbody>
                <?php
                  $sno = 1;
                  if($studentsRes && mysqli_num_rows($studentsRes) > 0):
                    while($data = mysqli_fetch_assoc($studentsRes)):
                      $id = (int)$data['id'];
                ?>
                  <tr>
                    <td><?= $sno++; ?></td>
                    <td><?= htmlspecialchars($data['name'] ?? '') ?></td>
                    <td><?= htmlspecialchars($data['phone'] ?? '') ?></td>
                    <td><?= htmlspecialchars($data['email'] ?? '') ?></td>
                    <td><?= htmlspecialchars($data['center_name'] ?? '') ?></td>
                    <td><?= htmlspecialchars($data['course_name'] ?? '') ?></td>
                    <td><?= !empty($data['created']) ? date('d-m-Y', strtotime($data['created'])) : '' ?></td>
                    <td class="center">
                      <div class="d-flex flex-wrap" style="gap:6px;">
                        <a href="students_payments.php?id=<?= $id ?>" class="btn btn-success btn-sm">Details</a>
                        <a href="activestudents.php?id=<?= $id ?>&status=<?= (int)$data['status'] ?>"
                           onclick="return confirm('Are you sure?');"
                           class="btn btn-danger btn-sm">Block</a>
                        <a href="edit_students.php?id=<?= $id ?>"
                           onclick="return confirm('Are you sure?');"
                           class="btn btn-primary btn-sm">Edit</a>
                        <a href="payments.php?id=<?= $id ?>"
                           class="btn btn-info btn-sm">Payments</a>
                        <a href="activestudents.php?del=<?= $id ?>"
                           onclick="return confirm('Are you sure?');"
                           class="btn btn-dark btn-sm">Delete</a>
                      </div>
                    </td>
                  </tr>

                <?php
                    endwhile;
                  else:
                ?>
                  <tr>
                    <td colspan="8" class="text-center">No active students found.</td>
                  </tr>
                <?php endif; ?>
                </tbody>

              </table>
            </div>
          </div>

        </div>

      </div>
    </div>
  </div>
</div>

<!-- Scripts (same pattern you used to fix dropdowns) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>
<script src="assets/admin.js"></script>

</body>
</html>
