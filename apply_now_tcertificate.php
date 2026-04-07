<?php

ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require __DIR__ . '/process_telemedicine_certificate.php';
$pageTitle = "Apply Now | Certificate in Telemedicine Assistant | IRME Institute";
$pageDescription = "Apply for the Certificate in Telemedicine Assistant program. Submit your details and we will contact you shortly.";

include('include/head.php');
include('include/header.php');
?>

<body>

<!-- Government-style breadcrumb bar (clean + consistent) -->
<section class="py-2" style="background:#f3f6fb;border-bottom:1px solid #e6ebf2;">
  <div class="container">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0" style="background:transparent;padding:0;">
        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
        <li class="breadcrumb-item"><a href="telemedicine.php">Telemedicine</a></li>
        <li class="breadcrumb-item"><a href="telemedicine_center.php">Open Telemedicine Center</a></li>
        <li class="breadcrumb-item active" aria-current="page">Apply Now</li>
      </ol>
    </nav>
  </div>
</section>

<section class="py-5" style="background:#ffffff;">
  <div class="container">

    <!-- Page Header (new theme style) -->
    <div class="d-flex align-items-center justify-content-between flex-wrap mb-4 p-3"
         style="background:#0b3d91;border-radius:10px;">
      <div class="d-flex align-items-center gap-3">
        <img src="images/logos/IRME_Telemedicine_Logo.webp" alt="IRME Telemedicine Logo"
             width="200" height="124"
             style="height:56px;width:auto;background:#fff;padding:6px;border-radius:8px;">
        <div class="text-white">
          <h1 class="h4 mb-1">Certificate in Telemedicine Assistant</h1>
          <div style="opacity:.9;">Apply / Enquiry Form</div>
        </div>
      </div>
      <div class="text-white mt-3 mt-md-0" style="opacity:.9;font-size:.95rem;">
        Helpline: <strong>+91 79827 62202</strong> &nbsp;|&nbsp; Email: <strong>info@irme.in</strong>
      </div>
    </div>

    <!-- Flash message (after POST redirect) -->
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

    <div class="row g-4">
      <!-- Form -->
      <div class="col-lg-7">
        <div class="card shadow-sm border-0" style="border-radius:12px;">
          <div class="card-body p-4">
            <h2 class="h5 mb-3" style="color:#0b3d91;">Submit your details</h2>
            <p class="text-muted mb-4">We’ll contact you with eligibility, fee details, and next steps.</p>

            <form method="POST" novalidate>
              <!-- CSRF -->
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">
              <input type="hidden" name="redirect_to" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']); ?>">
              <input type="hidden" name="submit_application" value="1">


              <div class="mb-3">
                <label class="form-label" for="name">Full Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="name" name="name" required maxlength="80"
                       value="<?= htmlspecialchars($_POST['name'] ?? ''); ?>">
              </div>

              <div class="mb-3">
                <label class="form-label" for="email">Email <span class="text-danger">*</span></label>
                <input type="email" class="form-control" id="email" name="email" required maxlength="120"
                       value="<?= htmlspecialchars($_POST['email'] ?? ''); ?>">
              </div>

              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label" for="mobile">Mobile <span class="text-danger">*</span></label>
                  <input type="tel" class="form-control" id="mobile" name="mobile" required
                         inputmode="numeric" pattern="[0-9]{10}" maxlength="10"
                         value="<?= htmlspecialchars($_POST['mobile'] ?? ''); ?>">
                  <small class="text-muted">10-digit number</small>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label" for="pin">PIN Code <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" id="pin" name="pin" required
                         inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                         value="<?= htmlspecialchars($_POST['pin'] ?? ''); ?>">
                  <small class="text-muted">Used to auto-fill district/state</small>
                </div>
              </div>

              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label" for="state">State <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" id="state" name="state" readonly
                         value="<?= htmlspecialchars($_POST['state'] ?? ''); ?>">
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label" for="district">District <span class="text-danger">*</span></label>
                  <input type="text" class="form-control" id="district" name="district" readonly
                         value="<?= htmlspecialchars($_POST['district'] ?? ''); ?>">
                </div>
              </div>

              <div class="mb-3">
                <label class="form-label" for="qualification">Highest Qualification</label>
                <input type="text" class="form-control" id="qualification" name="qualification" maxlength="80"
                       value="<?= htmlspecialchars($_POST['qualification'] ?? ''); ?>">
              </div>

              <div class="mb-3">
                <label class="form-label" for="remarks">Remarks / Questions</label>
                <textarea class="form-control" id="remarks" name="remarks" rows="3" maxlength="500"><?= htmlspecialchars($_POST['remarks'] ?? ''); ?></textarea>
              </div>

              <button type="submit" name="submit_application" class="btn btn-primary w-100"
                      style="background:#0b3d91;border-color:#0b3d91;">
                Submit Application
              </button>

              <div class="mt-3 text-muted" style="font-size:.9rem;">
                By submitting, you agree to be contacted by IRME Institute regarding this programme.
              </div>
            </form>

          </div>
        </div>
      </div>

      <!-- Right info cards -->
      <div class="col-lg-5">

        <div class="card shadow-sm border-0 mb-4" style="border-radius:12px;">
          <div class="card-body p-4">
            <h3 class="h6 mb-3" style="color:#0b3d91;">Contact Information</h3>
            <div class="text-muted">
              <div><strong>Email:</strong> info@irme.in</div>
              <div><strong>Phone:</strong> +91 79827 62202</div>
              <div><strong>Address:</strong> IRME Institute, Saharanpur, Uttar Pradesh, India</div>
            </div>
          </div>
        </div>

        <div class="card shadow-sm border-0" style="border-radius:12px;">
          <div class="card-body p-4">
            <h3 class="h6 mb-3" style="color:#0b3d91;">Required Documents (for admission)</h3>
            <ul class="mb-0 text-muted">
              <li>Proof of Identity (Aadhaar / Passport etc.)</li>
              <li>Proof of Address</li>
              <li>Educational Certificates</li>
              <li>Passport-size photograph</li>
            </ul>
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
    } catch (e) {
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
