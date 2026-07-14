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
$id = (int) ($_GET['id'] ?? 0);
if ($id < 1) {
    header('Location: new_applications.php');
    exit;
}

$res = mysqli_query($conn, "
  SELECT s.*, c.traningpartner AS center_name, co.coursename AS course_name
  FROM students s
  LEFT JOIN center c ON c.id = s.centerid
  LEFT JOIN course co ON co.id = s.courseid
  WHERE s.id = {$id}
  LIMIT 1
");
$app = $res ? mysqli_fetch_assoc($res) : null;

if (!$app) {
    echo '<script>alert("Application not found."); window.location.href="new_applications.php";</script>';
    exit;
}

$docLabels = irme_student_document_labels();
$isPending = ($app['application_status'] ?? '') === 'pending';
$feeSt = irme_student_reg_fee_status_label($app['registration_fee_status'] ?? 'pending');
$feePaid = ($app['registration_fee_status'] ?? '') === 'paid';
$payUrl = irme_student_registration_pay_url($id, (string) $app['email']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Review Application — <?= htmlspecialchars($app['name']) ?></title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="assets/admin.css">
  <style>
    .doc-card { border: 1px solid #dee2e6; border-radius: 8px; padding: 12px; margin-bottom: 12px; background: #fff; }
    .doc-card img { max-width: 100%; max-height: 280px; border-radius: 6px; display: block; margin: 8px auto 0; }
    .doc-card .pdf-link { display: block; text-align: center; padding: 24px; background: #f8f9fa; border-radius: 6px; margin-top: 8px; }
    .detail-table th { width: 180px; background: #f8f9fa; }
  </style>
</head>
<body>
<?php include_once __DIR__ . '/partials/admin_sidebar.php'; ?>

<div class="content mt-3">
  <div class="animated fadeIn">
    <div class="card mb-3">
      <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
        <div>
          <strong>Application Review</strong>
          <span class="badge badge-<?= $isPending ? 'warning' : (($app['application_status'] ?? '') === 'approved' ? 'success' : 'secondary') ?> ml-2">
            <?= htmlspecialchars(ucfirst($app['application_status'] ?? 'unknown')) ?>
          </span>
        </div>
        <div class="mt-2 mt-md-0">
          <a href="new_applications.php" class="btn btn-light btn-sm"><i class="fa fa-arrow-left"></i> Back</a>
          <?php if ($isPending): ?>
          <button type="button" id="btn-verify" class="btn btn-success btn-sm" data-id="<?= $id ?>" <?= $feePaid ? '' : 'disabled title="Registration fee not paid"' ?>>
            <i class="fa fa-check"></i> Verify & Approve Admission
          </button>
          <?php if (!$feePaid): ?>
          <button type="button" class="btn btn-warning btn-sm" id="btn-email-pay">Email Pay Link</button>
          <button type="button" class="btn btn-outline-success btn-sm" id="btn-wa-pay">WhatsApp Pay Link</button>
          <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
      <div class="card-body">
        <div class="row">
          <div class="col-lg-5 mb-4">
            <h6 class="text-muted text-uppercase small mb-3">Applicant Details</h6>
            <table class="table table-bordered table-sm detail-table mb-0">
              <tr><th>Name</th><td><?= htmlspecialchars($app['name']) ?></td></tr>
              <tr><th>Father's Name</th><td><?= htmlspecialchars($app['fathername']) ?></td></tr>
              <tr><th>Date of Birth</th><td><?= htmlspecialchars($app['age']) ?></td></tr>
              <tr><th>Gender</th><td><?= htmlspecialchars($app['gender']) ?></td></tr>
              <tr><th>Mobile</th><td><?= htmlspecialchars($app['phone']) ?></td></tr>
              <tr><th>Email</th><td><?= htmlspecialchars($app['email']) ?></td></tr>
              <tr><th>PAN</th><td><?= htmlspecialchars($app['pan'] ?? '—') ?></td></tr>
              <tr><th>Aadhaar</th><td><?= htmlspecialchars($app['aadhar'] ?? '—') ?></td></tr>
              <tr><th>Qualification</th><td><?= htmlspecialchars($app['qualification']) ?></td></tr>
              <tr><th>Address</th><td><?= nl2br(htmlspecialchars($app['address'])) ?></td></tr>
              <tr><th>Center</th><td><?= htmlspecialchars($app['center_name'] ?? '') ?></td></tr>
              <tr><th>Course</th><td><?= htmlspecialchars($app['course_name'] ?? '') ?></td></tr>
              <tr><th>Applied On</th><td><?= !empty($app['created']) ? date('d M Y, h:i A', strtotime($app['created'])) : '—' ?></td></tr>
              <tr><th>Registration Fee</th><td>
                <span class="badge badge-<?= $feeSt['class'] ?>"><?= htmlspecialchars($feeSt['label']) ?></span>
                — ₹<?= (int) IRME_STUDENT_REG_FEE_INR ?>
                <?php if ($feePaid && !empty($app['reg_fee_paid_at'])): ?>
                  <br><small>Paid: <?= date('d M Y, h:i A', strtotime($app['reg_fee_paid_at'])) ?></small>
                <?php endif; ?>
                <?php if (!empty($app['transactionid'])): ?>
                  <br><small>Payment ID: <code><?= htmlspecialchars($app['transactionid']) ?></code></small>
                <?php endif; ?>
                <?php if (!empty($app['orderid'])): ?>
                  <br><small>Order ID: <code><?= htmlspecialchars($app['orderid']) ?></code></small>
                <?php endif; ?>
                <?php if (!$feePaid && $isPending): ?>
                  <br><a href="<?= htmlspecialchars($payUrl) ?>" target="_blank" rel="noopener" class="small">Open payment page</a>
                <?php endif; ?>
              </td></tr>
              <?php if (!empty($app['username']) && ($app['application_status'] ?? '') === 'approved'): ?>
              <tr><th>Registration No.</th><td><strong><?= htmlspecialchars($app['username']) ?></strong></td></tr>
              <?php endif; ?>
            </table>
          </div>
          <div class="col-lg-7">
            <h6 class="text-muted text-uppercase small mb-3">Uploaded Documents</h6>
            <div class="row">
              <?php foreach ($docLabels as $field => $meta):
                $fn = trim((string) ($app[$field] ?? ''));
              ?>
              <div class="col-md-6">
                <div class="doc-card">
                  <strong><?= htmlspecialchars($meta['label']) ?></strong>
                  <?php if ($fn === ''): ?>
                    <p class="text-muted small mb-0 mt-2">Not uploaded</p>
                  <?php else:
                    $url = '../' . irme_student_doc_url($field, $fn);
                    $isImg = irme_student_is_image_file($fn);
                  ?>
                    <?php if ($isImg): ?>
                      <a href="<?= htmlspecialchars($url) ?>" target="_blank" rel="noopener">
                        <img src="<?= htmlspecialchars($url) ?>" alt="<?= htmlspecialchars($meta['label']) ?>">
                      </a>
                    <?php else: ?>
                      <a href="<?= htmlspecialchars($url) ?>" target="_blank" rel="noopener" class="pdf-link">
                        <i class="fa fa-file-pdf fa-3x text-danger"></i><br>
                        <span class="small">Open PDF</span>
                      </a>
                    <?php endif; ?>
                    <div class="text-center mt-2">
                      <a href="<?= htmlspecialchars($url) ?>" target="_blank" class="btn btn-outline-primary btn-sm">View / Download</a>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
              <?php endforeach; ?>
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
<?php if ($isPending): ?>
<script>
function postReminder(action) {
  return fetch('ajax/student_registration_reminder.php?action=' + action, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'student_id=<?= $id ?>'
  }).then(function(r) { return r.json(); });
}

var verifyBtn = document.getElementById('btn-verify');
if (verifyBtn) {
  verifyBtn.addEventListener('click', function() {
    if (this.hasAttribute('disabled')) {
      alert('Registration fee (₹<?= (int) IRME_STUDENT_REG_FEE_INR ?>) must be paid before approval.');
      return;
    }
    if (!confirm('Approve this admission? Registration number will be generated and emailed to the student.')) return;
    var btn = this;
    btn.disabled = true;
    fetch('ajax/verify_application.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'id=<?= $id ?>'
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
      alert(data.message || '');
      if (data.ok) window.location.href = 'activestudents.php';
      else btn.disabled = false;
    })
    .catch(function() { alert('Failed.'); btn.disabled = false; });
  });
}

var emailBtn = document.getElementById('btn-email-pay');
if (emailBtn) {
  emailBtn.addEventListener('click', function() {
    postReminder('send_email').then(function(data) {
      alert(data.ok ? 'Payment link emailed.' : (data.error || 'Failed'));
    });
  });
}
var waBtn = document.getElementById('btn-wa-pay');
if (waBtn) {
  waBtn.addEventListener('click', function() {
    postReminder('whatsapp_open').then(function(data) {
      if (data.ok && data.wa_url) window.open(data.wa_url, '_blank');
      else alert(data.message || data.error || 'Failed');
    });
  });
}
</script>
<?php endif; ?>
</body>
</html>
