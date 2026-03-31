<?php
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

$pageTitle = "Course Inquiry | IRME Institute";
$pageDescription = "Fill out the inquiry form to get more information about our courses and programs.";

session_start();

// ✅ process first (before any HTML output)
require __DIR__ . '/process_enquiry_form.php';

include('include/head.php');
include('include/header.php');
?>

<section class="py-2" style="background:#f3f6fb;border-bottom:1px solid #e6ebf2;">
  <div class="container">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0" style="background:transparent;padding:0;">
        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
        <li class="breadcrumb-item active" aria-current="page">Course Inquiry</li>
      </ol>
    </nav>
  </div>
</section>

<section class="enquiry-form py-5" style="background:#fff;">
  <div class="container">

    <div class="d-flex align-items-center justify-content-between flex-wrap mb-4 p-3"
         style="background:#0b3d91;border-radius:10px;">
      <div class="text-white">
        <h1 class="h4 mb-1">Course Inquiry</h1>
        <div style="opacity:.9;">Submit your details and our counsellor will contact you.</div>
      </div>
      <div class="text-white mt-3 mt-md-0" style="opacity:.9;font-size:.95rem;">
        WhatsApp: <strong>+91 7037444888</strong>
      </div>
    </div>

    <?php if (!empty($_SESSION['flash_success'])): ?>
      <div class="alert alert-success">
        <?= htmlspecialchars($_SESSION['flash_success']); ?>
      </div>
      <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['flash_error'])): ?>
      <div class="alert alert-danger">
        <?= htmlspecialchars($_SESSION['flash_error']); ?>
      </div>
      <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <div class="row">
      <div class="col-md-7">
        <div class="card shadow-sm border-0" style="border-radius:12px;">
          <div class="card-body p-4">
            <h2 class="h5 mb-4" style="color:#0b3d91;">Apply / Enquiry Form</h2>

            <form method="POST" novalidate>
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">
              <input type="hidden" name="submit_enquiry" value="1">

              <div class="mb-3">
                <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="name" name="name" required maxlength="80"
                       value="<?= htmlspecialchars($_POST['name'] ?? ''); ?>">
              </div>

              <div class="mb-3">
                <label for="mobile" class="form-label">Mobile Number <span class="text-danger">*</span></label>
                <input type="tel" class="form-control" id="mobile" name="mobile" required
                       inputmode="numeric" pattern="[0-9]{10}" maxlength="10"
                       value="<?= htmlspecialchars($_POST['mobile'] ?? ''); ?>">
              </div>

              <div class="mb-3">
                <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                <input type="email" class="form-control" id="email" name="email" required maxlength="120"
                       value="<?= htmlspecialchars($_POST['email'] ?? ''); ?>">
              </div>

              <div class="mb-3">
                <label for="course" class="form-label">Course of Interest <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="course" name="course" required maxlength="120"
                       value="<?= htmlspecialchars($_POST['course'] ?? ''); ?>">
              </div>

              <div class="mb-3">
                <label for="message" class="form-label">Message/Comments</label>
                <textarea class="form-control" id="message" name="message" rows="4" maxlength="500"
                          placeholder="Write your message or comments here..."><?= htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
              </div>

              <div class="row">
                <div class="col-md-6 mb-3">
                  <label for="pin" class="form-label">PIN Code <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" id="pin" name="pin" required
                         inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                         value="<?= htmlspecialchars($_POST['pin'] ?? ''); ?>">
                </div>
                <div class="col-md-6 mb-3">
                  <label for="village" class="form-label">Town/Village <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" id="village" name="village" required maxlength="120"
                         value="<?= htmlspecialchars($_POST['village'] ?? ''); ?>">
                </div>
              </div>

              <div class="row">
                <div class="col-md-6 mb-3">
                  <label for="state" class="form-label">State <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" id="state" name="state" readonly
                         value="<?= htmlspecialchars($_POST['state'] ?? ''); ?>">
                  <small class="text-muted">Auto-filled based on PIN</small>
                </div>
                <div class="col-md-6 mb-3">
                  <label for="district" class="form-label">District <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" id="district" name="district" readonly
                         value="<?= htmlspecialchars($_POST['district'] ?? ''); ?>">
                  <small class="text-muted">Auto-filled based on PIN</small>
                </div>
              </div>

              <button type="submit" class="btn btn-primary w-100"
                      style="background:#0b3d91;border-color:#0b3d91;">
                Submit Inquiry
              </button>
            </form>

          </div>
        </div>
      </div>

      <div class="col-md-5">
        <div class="card border-0 shadow-sm" style="border-radius:12px;">
          <div class="card-body p-4">
            <h3 class="h6 mb-3" style="color:#0b3d91;">Welcome to IRME Institute!</h3>
            <p class="text-muted">
              After you submit the inquiry form, our counsellor will contact you to answer questions about
              fees, duration, eligibility, career prospects, and admissions.
            </p>
            <p class="text-muted mb-0">
              If you need urgent help, WhatsApp us at <strong>+91 7037444888</strong>.
            </p>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>

<?php include('include/footer.php'); ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const pinInput = document.getElementById('pin');
  const stateInput = document.getElementById('state');
  const districtInput = document.getElementById('district');

  const fillFromPin = async (pin) => {
    try {
      const res = await fetch(`https://api.postalpincode.in/pincode/${pin}`);
      const data = await res.json();
      if (data?.[0]?.Status === "Success") {
        const po = data[0].PostOffice?.[0];
        stateInput.value = po?.State || "";
        districtInput.value = po?.District || "";
      } else {
        stateInput.value = "";
        districtInput.value = "";
      }
    } catch {
      stateInput.value = "";
      districtInput.value = "";
    }
  };

  pinInput.addEventListener('blur', () => {
    const pin = pinInput.value.trim();
    if (/^\d{6}$/.test(pin)) fillFromPin(pin);
  });
});
</script>

</body>
</html>
