<?php
@ob_start();
@session_start();
include __DIR__ . '/include/config.php';
require_once dirname(__DIR__) . '/include/student_application.php';
require_once dirname(__DIR__) . '/include/student_payment_resume.php';

if (empty($_SESSION['aid']) && empty($_SESSION['type'])) {
    header('Location: index.php');
    exit;
}

irme_student_application_ensure_schema($conn);

$activeMenu = 'students_status';
$msg = '';
$msgType = 'info';

if (isset($_GET['reject']) && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    if ($id > 0) {
        mysqli_query($conn, "UPDATE students SET application_status = 'rejected' WHERE id = {$id} AND application_status = 'pending'");
        if (mysqli_affected_rows($conn) > 0) {
            $msg = 'Application rejected.';
            $msgType = 'warning';
        }
    }
}

$search = trim($_GET['q'] ?? '');
$centerFilter = (int) ($_GET['centerid'] ?? 0);
$courseFilter = (int) ($_GET['courseid'] ?? 0);

$centersRes = mysqli_query($conn, 'SELECT id, traningpartner FROM center ORDER BY traningpartner ASC');
$coursesRes = mysqli_query($conn, 'SELECT id, coursename FROM course ORDER BY coursename ASC');

$where = "s.application_status = 'pending'";
if ($search !== '') {
    $safe = mysqli_real_escape_string($conn, $search);
    $where .= " AND (s.name LIKE '%{$safe}%' OR s.phone LIKE '%{$safe}%' OR s.email LIKE '%{$safe}%' OR s.pan LIKE '%{$safe}%' OR s.aadhar LIKE '%{$safe}%')";
}
if ($centerFilter > 0) {
    $where .= ' AND s.centerid = ' . $centerFilter;
}
if ($courseFilter > 0) {
    $where .= ' AND s.courseid = ' . $courseFilter;
}

$sql = "
  SELECT s.*, c.traningpartner AS center_name, co.coursename AS course_name
  FROM students s
  LEFT JOIN center c ON c.id = s.centerid
  LEFT JOIN course co ON co.id = s.courseid
  WHERE {$where}
  ORDER BY s.created DESC, s.id DESC
";
$applicationsRes = mysqli_query($conn, $sql);

$pendingCount = 0;
$cntRes = mysqli_query($conn, "SELECT COUNT(*) AS c FROM students WHERE application_status = 'pending'");
if ($cntRes) {
    $pendingCount = (int) (mysqli_fetch_assoc($cntRes)['c'] ?? 0);
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>New Applications | IRME Admin</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="assets/admin.css">
  <style>
    .doc-thumb { width: 48px; height: 48px; object-fit: cover; border-radius: 4px; border: 1px solid #dee2e6; }
    .doc-pill { display: inline-block; font-size: 11px; padding: 2px 8px; border-radius: 12px; background: #e9ecef; margin: 2px; }
    .badge-pending { background: #ffc107; color: #212529; }
  </style>
</head>
<body>
<?php
$sidebar = __DIR__ . '/partials/admin_sidebar.php';
include_once $sidebar;
?>

<div class="content mt-3">
  <div class="animated fadeIn">
    <div class="row">
      <div class="col-md-12">
        <div class="card">
          <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
            <div>
              <strong class="card-title">New Applications</strong>
              <span class="badge badge-pending ml-2"><?= $pendingCount ?> pending</span>
              <?php if ($msg): ?>
              <span class="ml-2 text-<?= $msgType === 'warning' ? 'warning' : 'success' ?>"><?= htmlspecialchars($msg) ?></span>
              <?php endif; ?>
            </div>
            <form method="get" class="form-inline mt-2 mt-md-0">
              <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" class="form-control form-control-sm mr-2" placeholder="Name, mobile, PAN, Aadhaar…" style="min-width:200px;">
              <select name="centerid" class="form-control form-control-sm mr-2">
                <option value="0">All Centers</option>
                <?php mysqli_data_seek($centersRes, 0); while ($c = mysqli_fetch_assoc($centersRes)): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $centerFilter === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['traningpartner']) ?></option>
                <?php endwhile; ?>
              </select>
              <select name="courseid" class="form-control form-control-sm mr-2">
                <option value="0">All Courses</option>
                <?php mysqli_data_seek($coursesRes, 0); while ($co = mysqli_fetch_assoc($coursesRes)): ?>
                <option value="<?= (int)$co['id'] ?>" <?= $courseFilter === (int)$co['id'] ? 'selected' : '' ?>><?= htmlspecialchars($co['coursename']) ?></option>
                <?php endwhile; ?>
              </select>
              <button type="submit" class="btn btn-primary btn-sm mr-1">Filter</button>
              <a href="new_applications.php" class="btn btn-light btn-sm">Reset</a>
            </form>
          </div>

          <div class="card-body">
            <p class="text-muted small mb-3">Applications submitted via the public registration form. Review documents and verify to generate registration number and activate the student.</p>
            <div class="table-responsive">
              <table class="table table-striped table-bordered mb-0" style="font-size:13px;">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Applicant</th>
                    <th>Contact</th>
                    <th>Center / Course</th>
                    <th>PAN / Aadhaar</th>
                    <th>Reg. Fee ₹<?= (int) IRME_STUDENT_REG_FEE_INR ?></th>
                    <th>Documents</th>
                    <th>Applied</th>
                    <th style="min-width:200px;">Action</th>
                  </tr>
                </thead>
                <tbody>
                <?php
                $sno = 1;
                if ($applicationsRes && mysqli_num_rows($applicationsRes) > 0):
                  while ($row = mysqli_fetch_assoc($applicationsRes)):
                    $id = (int) $row['id'];
                    $docLabels = irme_student_document_labels();
                    $feeSt = irme_student_reg_fee_status_label($row['registration_fee_status'] ?? 'pending');
                    $feePaid = ($row['registration_fee_status'] ?? '') === 'paid';
                ?>
                  <tr>
                    <td><?= $sno++ ?></td>
                    <td>
                      <strong><?= htmlspecialchars($row['name']) ?></strong><br>
                      <small class="text-muted">S/o <?= htmlspecialchars($row['fathername']) ?></small>
                    </td>
                    <td>
                      <?= htmlspecialchars($row['phone']) ?><br>
                      <small><?= htmlspecialchars($row['email']) ?></small>
                    </td>
                    <td>
                      <?= htmlspecialchars($row['center_name'] ?? '') ?><br>
                      <small class="text-primary"><?= htmlspecialchars($row['course_name'] ?? '') ?></small>
                    </td>
                    <td>
                      <small>PAN: <?= htmlspecialchars($row['pan'] ?? '—') ?></small><br>
                      <small>Aadhaar: <?= htmlspecialchars($row['aadhar'] ?? '—') ?></small>
                    </td>
                    <td>
                      <span class="badge badge-<?= $feeSt['class'] ?>"><?= htmlspecialchars($feeSt['label']) ?></span>
                      <?php if ($feePaid && !empty($row['transactionid'])): ?>
                        <br><small class="text-muted" title="Razorpay payment ID"><?= htmlspecialchars(substr($row['transactionid'], 0, 18)) ?>…</small>
                      <?php endif; ?>
                      <?php if (!$feePaid): ?>
                        <br>
                        <button type="button" class="btn btn-link btn-sm p-0 btn-resend-email" data-id="<?= $id ?>">Email link</button>
                        <button type="button" class="btn btn-link btn-sm p-0 btn-resend-wa" data-id="<?= $id ?>">WhatsApp</button>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php foreach ($docLabels as $field => $meta):
                        $fn = trim((string) ($row[$field] ?? ''));
                        if ($fn === '') continue;
                        $url = '../' . irme_student_doc_url($field, $fn);
                      ?>
                        <a href="<?= htmlspecialchars($url) ?>" target="_blank" rel="noopener" class="doc-pill" title="<?= htmlspecialchars($meta['label']) ?>">
                          <?= htmlspecialchars($meta['label']) ?>
                        </a>
                      <?php endforeach; ?>
                    </td>
                    <td><?= !empty($row['created']) ? date('d-m-Y', strtotime($row['created'])) : '' ?></td>
                    <td>
                      <div class="d-flex flex-wrap" style="gap:4px;">
                        <a href="view_application.php?id=<?= $id ?>" class="btn btn-info btn-sm"><i class="fa fa-eye"></i> Review</a>
                        <button type="button" class="btn btn-success btn-sm btn-verify-app" data-id="<?= $id ?>" data-name="<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>" data-paid="<?= $feePaid ? '1' : '0' ?>" <?= $feePaid ? '' : 'disabled title="Registration fee not paid"' ?>>
                          <i class="fa fa-check"></i> Verify
                        </button>
                        <a href="new_applications.php?reject=1&id=<?= $id ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Reject this application?');">Reject</a>
                      </div>
                    </td>
                  </tr>
                <?php endwhile; else: ?>
                  <tr><td colspan="9" class="text-center text-muted py-4">No pending applications.</td></tr>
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

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>
<script src="assets/admin.js"></script>
<script>
document.querySelectorAll('.btn-verify-app').forEach(function(btn) {
  btn.addEventListener('click', function() {
    if (this.dataset.paid !== '1') {
      alert('Registration fee must be paid before verifying admission.');
      return;
    }
    var id = this.dataset.id;
    var name = this.dataset.name || 'this applicant';
    if (!confirm('Approve admission for ' + name + '? Registration number will be generated and email sent.')) return;
    var el = this;
    el.disabled = true;
    fetch('ajax/verify_application.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'id=' + encodeURIComponent(id)
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
      alert(data.message || (data.ok ? 'Approved' : 'Failed'));
      if (data.ok) location.reload();
      else el.disabled = false;
    })
    .catch(function() {
      alert('Request failed. Please try again.');
      el.disabled = false;
    });
  });
});

function postReminder(action, studentId, btn) {
  btn.disabled = true;
  fetch('ajax/student_registration_reminder.php?action=' + encodeURIComponent(action), {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'student_id=' + encodeURIComponent(studentId)
  })
  .then(function(r) {
    return r.text().then(function(text) {
      try {
        return { ok: r.ok, data: JSON.parse(text) };
      } catch (e) {
        throw new Error(text ? text.substring(0, 200) : ('HTTP ' + r.status));
      }
    });
  })
  .then(function(res) {
    var data = res.data;
    if (action === 'whatsapp_open' && data.ok && data.wa_url) {
      window.open(data.wa_url, '_blank');
      alert('WhatsApp opened — send the payment link to the student.');
    } else if (data.ok) {
      alert(data.message || 'Sent successfully.');
    } else {
      var msg = data.error || data.message || 'Failed';
      if (data.detail) msg += '\n\n' + data.detail;
      alert(msg);
    }
    btn.disabled = false;
  })
  .catch(function(err) {
    alert('Request failed: ' + (err && err.message ? err.message : 'Please try again.'));
    btn.disabled = false;
  });
}

document.querySelectorAll('.btn-resend-email').forEach(function(btn) {
  btn.addEventListener('click', function() { postReminder('send_email', this.dataset.id, this); });
});
document.querySelectorAll('.btn-resend-wa').forEach(function(btn) {
  btn.addEventListener('click', function() { postReminder('whatsapp_open', this.dataset.id, this); });
});
</script>
</body>
</html>
