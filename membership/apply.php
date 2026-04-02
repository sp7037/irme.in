<?php
/**
 * Public membership application — collects data, checkboxes, CSRF; posts to create-order.php for Razorpay.
 */
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/includes/membership_csrf.php';
require_once __DIR__ . '/includes/membership_constants.php';
require_once __DIR__ . '/includes/membership_fee_config_helpers.php';
require_once __DIR__ . '/includes/membership_coupon_helpers.php';
require_once __DIR__ . '/includes/membership_benefits_helpers.php';
require_once __DIR__ . '/includes/membership_session_hardening.php';

// Starting a new application clears stale success snapshot from a prior session.
unset($_SESSION['membership_success_snapshot'], $_SESSION['membership_success_ts']);
membership_session_on_new_application_start();

if (!isset($BASE_URL)) {
    $BASE_URL = $isLocal ? '/irme.in' : '';
}
// Same shop API base as checkout.php (PIN lookup: shop/api/pincode.php → api.postalpincode.in).
if (!isset($SHOP_BASE)) {
    $SHOP_BASE = $isLocal ? '/irme.in/shop' : '/shop';
}
$shopApiBase = $SHOP_BASE . '/api';

$pageTitle = 'Apply for Annual Membership | IRME CMS ED';
$pageDescription = 'Apply for IRME annual professional membership linked to CMS ED and council activities. Secure payment.';
$pageKeywords = 'IRME membership, CMS ED membership, annual membership apply';

$err = $_GET['err'] ?? '';
$errMsg = '';
if ($err === 'csrf') {
    $errMsg = 'Security check failed. Please refresh the page and try again.';
} elseif ($err === 'duplicate') {
    $errMsg = 'You already have an active membership on record with this email or mobile. For renewal or help, please contact us.';
} elseif ($err === 'invalid') {
    $errMsg = 'Please correct the highlighted fields and try again.';
} elseif ($err === 'db') {
    $errMsg = 'We could not save your application. Please try again later.';
} elseif ($err === 'payment') {
    $errMsg = 'Payment could not be started. Please try again or contact support.';
} elseif ($err === 'table') {
    $errMsg = 'Membership service is not fully configured yet. Please try again later.';
} elseif ($err === 'number') {
    $errMsg = 'Could not assign a membership reference. Please try again.';
} elseif ($err === 'coupon') {
    $errMsg = 'Invalid or inactive coupon code. Coupon discount applies only on regular fee.';
} elseif ($err === 'coupon_limit') {
    $errMsg = 'Coupon usage limit reached. Please continue without coupon or request a new code.';
}

$csrf = membership_csrf_token();
$benefitRows = $conn ? membership_benefits_fetch_for_context($conn, 'apply') : [];
$regularFee = $conn ? membership_fee_regular_inr($conn) : membership_fee_regular_inr(null);
$bookFee = $conn ? membership_fee_book_buyer_inr($conn) : membership_fee_book_buyer_inr(null);
$couponRow = $conn ? membership_coupon_fetch_active_row($conn) : null;
$activeCouponCode = (!empty($couponRow['is_active']) && !empty($couponRow['coupon_code'])) ? membership_coupon_normalize_code((string) $couponRow['coupon_code']) : '';
$activeCouponDiscount = (!empty($couponRow['is_active'])) ? max(0.0, (float) ($couponRow['flat_discount_inr'] ?? 0.0)) : 0.0;
$defaults = [
    'full_name' => '',
    'father_name' => '',
    'mobile' => '',
    'email' => '',
    'shipping_address' => '',
    'shipping_pincode' => '',
    'shipping_state' => '',
    'shipping_city' => '',
    'course_name' => MEMBERSHIP_DEFAULT_COURSE,
    'institute_name' => MEMBERSHIP_DEFAULT_INSTITUTE,
    'council_name' => MEMBERSHIP_DEFAULT_COUNCIL,
    'applicant_type' => 'student',
    'book_order_ref' => '',
    'remarks' => '',
];

include dirname(__DIR__) . '/include/head.php';
include dirname(__DIR__) . '/include/header.php';
?>
<style>
/* Match shop/assets/shop.css .pincode-feedback (avoid loading full shop.css on site pages). */
.pincode-feedback { font-size: 0.9rem; margin-top: 6px; }
.pincode-feedback.success { color: #059669; }
.pincode-feedback.error { color: #dc2626; }
</style>

<nav aria-label="breadcrumb" class="bg-light py-2">
  <div class="container">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="<?= htmlspecialchars($BASE_URL ?: '') ?>/index.php">Home</a></li>
      <li class="breadcrumb-item"><a href="<?= htmlspecialchars(MEMBERSHIP_BASE_URL) ?>/verify.php">Verify membership</a></li>
      <li class="breadcrumb-item active" aria-current="page">Apply</li>
    </ol>
  </div>
</nav>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-9">
      <h1 class="h3 mb-2">Annual membership application</h1>
      <p class="text-muted small mb-4">
        Professional membership for candidates aligned with <strong>CMS ED</strong> and council activities under
        <strong>ALL INDIA PARAMEDICAL COUNCIL (I.R.M.E)</strong>, institute context <strong>IRME INSTITUTE</strong>.
        Your fee is determined automatically: verified CMS ED book buyers pay a reduced annual fee; others pay the standard fee.
        Membership supports association, updates, and records — it is not a substitute for statutory qualification, licensure, or specialist supervision.
      </p>
      <div class="alert alert-info small">
        Learn more about the <strong>6 key benefits of membership</strong>:
        <a href="<?= htmlspecialchars($BASE_URL . '/membership.php#benefits', ENT_QUOTES, 'UTF-8') ?>">View membership benefits</a>
      </div>

      <?php if ($errMsg): ?>
        <div class="alert alert-warning"><?= htmlspecialchars($errMsg) ?></div>
      <?php endif; ?>

      <?php if (!$conn): ?>
        <div class="alert alert-danger">Service temporarily unavailable.</div>
      <?php else: ?>

      <form method="post" action="create-order.php" class="card card-body shadow-sm" id="membershipApplyForm" novalidate>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

        <h2 class="h5 mt-0">Your details</h2>
        <div class="form-row">
          <div class="form-group col-md-6">
            <label for="full_name">Full name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="full_name" name="full_name" required maxlength="200" value="<?= htmlspecialchars($defaults['full_name']) ?>">
          </div>
          <div class="form-group col-md-6">
            <label for="father_name">Father’s name</label>
            <input type="text" class="form-control" id="father_name" name="father_name" maxlength="200" value="<?= htmlspecialchars($defaults['father_name']) ?>">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group col-md-6">
            <label for="email">Email <span class="text-danger">*</span></label>
            <input type="email" class="form-control" id="email" name="email" required maxlength="190" value="<?= htmlspecialchars($defaults['email']) ?>">
          </div>
          <div class="form-group col-md-6">
            <label for="mobile">Mobile <span class="text-danger">*</span></label>
            <input type="tel" class="form-control" id="mobile" name="mobile" required maxlength="20" placeholder="10+ digits" value="<?= htmlspecialchars($defaults['mobile']) ?>">
          </div>
        </div>
        <div class="form-group">
          <h6 class="text-muted mb-2">Step 1: Enter PIN code to auto-fill State &amp; City (same as book checkout)</h6>
          <div class="form-row">
            <div class="form-group col-md-4">
              <label for="pincodeInput">PIN code <span class="text-danger">*</span></label>
              <input type="text" name="shipping_pincode" id="pincodeInput" class="form-control" pattern="[0-9]{6}" maxlength="6" placeholder="6 digits" required autocomplete="postal-code" value="<?= htmlspecialchars($defaults['shipping_pincode']) ?>">
              <div id="pincodeFeedback" class="pincode-feedback" role="status" aria-live="polite"></div>
            </div>
            <div class="form-group col-md-4">
              <label for="stateInput">State</label>
              <input type="text" name="shipping_state" id="stateInput" class="form-control" readonly placeholder="Auto-filled" value="<?= htmlspecialchars($defaults['shipping_state']) ?>">
            </div>
            <div class="form-group col-md-4">
              <label for="cityInput">City / District</label>
              <input type="text" name="shipping_city" id="cityInput" class="form-control" readonly placeholder="Auto-filled" value="<?= htmlspecialchars($defaults['shipping_city']) ?>">
            </div>
          </div>
          <p id="pincodeHint" class="small text-muted">Enter a valid 6-digit PIN code to enable the submit button. If lookup fails, check the PIN or try again — the same India Post lookup service is used for shop orders.</p>
        </div>
        <div class="form-group">
          <h6 class="text-muted mb-2">Step 2: Street address</h6>
          <label for="shipping_address">Street / area / landmark <span class="text-danger">*</span></label>
          <textarea class="form-control" id="shipping_address" name="shipping_address" rows="3" placeholder="House/Flat no., Building, Street, Area…" required maxlength="2000"><?= htmlspecialchars($defaults['shipping_address']) ?></textarea>
        </div>

        <h2 class="h5 mt-4">Program context</h2>
        <div class="form-row">
          <div class="form-group col-md-4">
            <label for="course_name">Course name</label>
            <input type="text" class="form-control" id="course_name" name="course_name" maxlength="200" value="<?= htmlspecialchars($defaults['course_name']) ?>">
          </div>
          <div class="form-group col-md-4">
            <label for="institute_name">Institute name</label>
            <input type="text" class="form-control" id="institute_name" name="institute_name" maxlength="255" value="<?= htmlspecialchars($defaults['institute_name']) ?>">
          </div>
          <div class="form-group col-md-4">
            <label for="council_name">Council name</label>
            <input type="text" class="form-control" id="council_name" name="council_name" maxlength="255" value="<?= htmlspecialchars($defaults['council_name']) ?>">
          </div>
        </div>
        <div class="form-group">
          <label for="applicant_type">Applicant type <span class="text-danger">*</span></label>
          <select class="form-control" id="applicant_type" name="applicant_type" required>
            <option value="student">Student</option>
            <option value="practitioner">Practitioner</option>
            <option value="other">Other</option>
          </select>
          <small class="form-text text-muted">If you qualify as a verified CMS ED book buyer (by our records), your type will be recorded as book buyer and the reduced fee applied automatically.</small>
        </div>
        <div class="form-group">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="has_book_ref" name="has_book_ref" value="1">
            <label class="form-check-label" for="has_book_ref">
              Have already bought CMS ED Handbook W.H.O recommended
            </label>
          </div>
        </div>
        <div class="form-group" id="bookRefWrap" style="display:none;">
          <label for="book_order_ref">Book order reference (optional)</label>
          <input type="text" class="form-control" id="book_order_ref" name="book_order_ref" maxlength="40" placeholder="e.g. IRME-XXXXXX if you have it" value="<?= htmlspecialchars($defaults['book_order_ref']) ?>">
          <small class="form-text text-muted">
            If provided, we match it to a paid shop order for this email. The discount is never applied from this field alone — it must match our records.
            <a href="https://irme.in/shop" target="_blank" rel="noopener">Buy now</a>
          </small>
        </div>
        <div class="form-group">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="has_coupon" name="has_coupon" value="1">
            <label class="form-check-label" for="has_coupon">Have coupon</label>
          </div>
        </div>
        <div class="form-group" id="couponWrap" style="display:none;">
          <label for="coupon_code">Coupon code</label>
          <input type="text" class="form-control" id="coupon_code" name="coupon_code" maxlength="40" placeholder="Enter coupon code">
          <div id="couponInputStatus" class="small mt-1" style="display:none;"></div>
          <small class="form-text text-muted">Flat coupon discount applies only on regular fee. It never applies when Book buyer discounted fee is used.</small>
        </div>
        <div class="alert alert-light border small" id="feePreviewBox">
          <div><strong>Regular membership fee:</strong> ₹<span id="regularFeeDisplay"><?= htmlspecialchars(number_format((float) $regularFee, 2)) ?></span></div>
          <div class="mt-1"><strong>Estimated payable now:</strong> ₹<span id="payableFeeDisplay"><?= htmlspecialchars(number_format((float) $regularFee, 2)) ?></span></div>
          <div id="feeReasonLine" class="text-muted"></div>
        </div>
        <div class="form-group">
          <label for="remarks">Remarks (optional)</label>
          <textarea class="form-control" id="remarks" name="remarks" rows="2" maxlength="2000"><?= htmlspecialchars($defaults['remarks']) ?></textarea>
        </div>

        <h2 class="h5 mt-4">Declarations <span class="text-danger">*</span></h2>
        <p class="small text-muted">All boxes must be ticked to proceed.</p>
        <div class="form-check mb-2">
          <input class="form-check-input" type="checkbox" name="decl_info_correct" value="1" required id="d1">
          <label class="form-check-label" for="d1">I confirm that the information submitted is correct.</label>
        </div>
        <div class="form-check mb-2">
          <input class="form-check-input" type="checkbox" name="decl_terms" value="1" required id="d2">
          <label class="form-check-label" for="d2">I accept the terms and conditions applicable to IRME membership.</label>
        </div>
        <div class="form-check mb-2">
          <input class="form-check-input" type="checkbox" name="decl_council" value="1" required id="d3">
          <label class="form-check-label" for="d3">I acknowledge that membership is subject to council and institutional rules as communicated by IRME.</label>
        </div>
        <div class="form-check mb-2">
          <input class="form-check-input" type="checkbox" name="decl_informational" value="1" required id="d4">
          <label class="form-check-label" for="d4">I understand that educational and professional updates are informational and are not a substitute for lawful qualification, registration, or specialist supervision where required.</label>
        </div>
        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" name="decl_updates" value="1" required id="d5">
          <label class="form-check-label" for="d5">I consent to receive membership-related updates by email and, where used, WhatsApp.</label>
        </div>

        <button type="submit" class="btn btn-primary btn-lg" id="membershipSubmitBtn" disabled>Continue to secure payment</button>
        <p class="small text-muted mt-3 mb-0">You will see the exact fee on the next step before the Razorpay window opens. Payments are processed securely; IRME does not store your card details.</p>
      </form>

      <?php endif; ?>
    </div>
  </div>
</div>

<?php if ($conn): ?>
<script>
(function() {
    // Mirrors shop/checkout.php PIN lookup: same endpoint, debounce, messages, readonly state/city until valid.
    var base = <?= json_encode($shopApiBase) ?>;
    var pincodeInput = document.getElementById('pincodeInput');
    var stateInput = document.getElementById('stateInput');
    var cityInput = document.getElementById('cityInput');
    var pincodeFeedback = document.getElementById('pincodeFeedback');
    var submitBtn = document.getElementById('membershipSubmitBtn');
    var pincodeHint = document.getElementById('pincodeHint');
    var pincodeValid = false;
    var pincodeTimeout;
    var regularFee = <?= json_encode((float) $regularFee) ?>;
    var bookFee = <?= json_encode((float) $bookFee) ?>;
    var activeCouponCode = <?= json_encode($activeCouponCode) ?>;
    var activeCouponDiscount = <?= json_encode((float) $activeCouponDiscount) ?>;
    var bookOrderRefInput = document.getElementById('book_order_ref');
    var couponInput = document.getElementById('coupon_code');
    var hasBookRefCheck = document.getElementById('has_book_ref');
    var hasCouponCheck = document.getElementById('has_coupon');
    var bookRefWrap = document.getElementById('bookRefWrap');
    var couponWrap = document.getElementById('couponWrap');
    var payableFeeDisplay = document.getElementById('payableFeeDisplay');
    var couponInputStatus = document.getElementById('couponInputStatus');
    var feeReasonLine = document.getElementById('feeReasonLine');

    function fmtInr(v) {
        return Number(v).toFixed(2);
    }

    function refreshFeePreview() {
        var hasBookRef = !!(hasBookRefCheck && hasBookRefCheck.checked && bookOrderRefInput && bookOrderRefInput.value.trim() !== '');
        var couponTyped = (hasCouponCheck && hasCouponCheck.checked && couponInput) ? couponInput.value.trim().toUpperCase() : '';
        var payable = regularFee;
        var reason = 'Regular fee applies until a valid paid book order is matched.';
        var couponMsg = '';
        var couponOk = false;

        if (hasBookRef) {
            payable = bookFee;
            reason = 'Book order reference entered: discounted fee will apply only if backend match succeeds.';
            if (couponTyped !== '') {
                couponMsg = 'Coupon ignored on discounted Book buyer fee.';
            }
        } else if (couponTyped !== '' && activeCouponCode !== '' && couponTyped === activeCouponCode && activeCouponDiscount > 0) {
            var disc = Math.min(activeCouponDiscount, regularFee);
            payable = Math.max(0, regularFee - disc);
            couponMsg = 'Coupon ' + activeCouponCode + ' applied: -₹' + fmtInr(disc) + ' on regular fee.';
            couponOk = true;
        } else if (couponTyped !== '') {
            couponMsg = 'Coupon not valid/active. Regular fee shown.';
        }

        if (payableFeeDisplay) payableFeeDisplay.textContent = fmtInr(payable);
        if (couponInputStatus) {
            var showStatus = !!(hasCouponCheck && hasCouponCheck.checked && couponTyped !== '');
            couponInputStatus.style.display = showStatus ? 'block' : 'none';
            if (showStatus) {
                couponInputStatus.className = 'small mt-1 ' + (couponOk ? 'text-success' : 'text-danger');
                couponInputStatus.textContent = (couponOk ? '✓ ' : '✗ ') + couponMsg;
            } else {
                couponInputStatus.textContent = '';
            }
        }
        if (feeReasonLine) feeReasonLine.textContent = reason;
    }

    function checkSubmitEnabled() {
        var ok = pincodeValid;
        submitBtn.disabled = !ok;
        if (pincodeHint) {
            pincodeHint.style.display = ok ? 'none' : 'block';
        }
    }

    if (!pincodeInput || !submitBtn) return;

    pincodeInput.addEventListener('input', function() {
        var pin = this.value.replace(/\D/g, '');
        this.value = pin;
        stateInput.value = '';
        cityInput.value = '';
        pincodeValid = false;
        checkSubmitEnabled();

        if (pin.length !== 6) {
            pincodeFeedback.textContent = pin.length ? 'Enter 6 digits' : '';
            pincodeFeedback.className = 'pincode-feedback';
            return;
        }

        clearTimeout(pincodeTimeout);
        pincodeFeedback.textContent = 'Checking…';
        pincodeFeedback.className = 'pincode-feedback';

        pincodeTimeout = setTimeout(function() {
            fetch(base + '/pincode.php?pincode=' + pin)
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.success) {
                        stateInput.value = data.state || '';
                        cityInput.value = data.city || '';
                        pincodeValid = true;
                        pincodeFeedback.textContent = '✓ Valid';
                        pincodeFeedback.className = 'pincode-feedback success';
                    } else {
                        pincodeFeedback.textContent = data.error || 'Invalid PIN';
                        pincodeFeedback.className = 'pincode-feedback error';
                    }
                    checkSubmitEnabled();
                })
                .catch(function() {
                    pincodeFeedback.textContent = 'Service unavailable';
                    pincodeFeedback.className = 'pincode-feedback error';
                    checkSubmitEnabled();
                });
        }, 400);
    });

    // If browser restored fields (bfcache), re-validate PIN when 6 digits present
    if (pincodeInput.value.replace(/\D/g, '').length === 6) {
        pincodeInput.dispatchEvent(new Event('input'));
    }

    document.getElementById('membershipApplyForm').addEventListener('submit', function() {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Please wait…';
    });

    if (bookOrderRefInput) {
        bookOrderRefInput.addEventListener('input', refreshFeePreview);
    }
    if (couponInput) {
        couponInput.addEventListener('input', refreshFeePreview);
    }
    if (hasBookRefCheck) {
        hasBookRefCheck.addEventListener('change', function () {
            if (bookRefWrap) {
                bookRefWrap.style.display = hasBookRefCheck.checked ? 'block' : 'none';
            }
            if (!hasBookRefCheck.checked && bookOrderRefInput) {
                bookOrderRefInput.value = '';
            }
            refreshFeePreview();
        });
    }
    if (hasCouponCheck) {
        hasCouponCheck.addEventListener('change', function () {
            if (couponWrap) {
                couponWrap.style.display = hasCouponCheck.checked ? 'block' : 'none';
            }
            if (!hasCouponCheck.checked && couponInput) {
                couponInput.value = '';
            }
            refreshFeePreview();
        });
    }

    if (bookRefWrap && hasBookRefCheck) {
        bookRefWrap.style.display = hasBookRefCheck.checked ? 'block' : 'none';
    }
    if (couponWrap && hasCouponCheck) {
        couponWrap.style.display = hasCouponCheck.checked ? 'block' : 'none';
    }

    checkSubmitEnabled();
    refreshFeePreview();
})();
</script>
<?php endif; ?>

<?php include dirname(__DIR__) . '/include/footer.php'; ?>
