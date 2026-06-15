<?php
/**
 * Shop Checkout - PIN-first address, then street
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/product_image.php';
require_once __DIR__ . '/../include/irme_whatsapp_book.php';

$slug = $_GET['product'] ?? 'cms-ed-book';
$slug = mysqli_real_escape_string($conn, $slug);
$product = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_products WHERE slug='$slug' AND is_active=1 LIMIT 1"));

if (!$product) {
    header('Location: index.php');
    exit;
}

$price = floatval($product['price']);
$discount = floatval($product['discount_percent']);
$subtotal = $price - ($price * $discount / 100);
$finalTotal = $subtotal;

$pageTitle = 'Checkout | Buy CMS ED Book | IRME Shop';
$pageDescription = 'Complete your order for the WHO-approved CMS ED medicine handbook. Secure checkout with multiple payment options. Your essential guide to rural healthcare.';
$pageKeywords = 'CMS ED book checkout, buy medicine handbook, IRME Shop, secure payment, WHO guidelines';

$checkoutCoverFallback = $SHOP_BASE . '/assets/images/books/CMSED_Book_title_front.jpeg';
$checkoutCoverSrc = shop_normalize_product_image_url($product['image_url'] ?? '', $checkoutCoverFallback, $SHOP_BASE);

include dirname(__DIR__) . '/include/head.php';
include dirname(__DIR__) . '/include/header.php';

$apiBase = $SHOP_BASE . '/api';
$errPayment = $_GET['err'] ?? '';
$errPending = isset($_GET['pending']) && $_GET['pending'] === '1';
$errMsg = '';
if ($errPayment === 'payment' && $errPending) {
    $errMsg = 'Payment pending. Please wait or try again.';
} elseif ($errPayment === 'payment' && !empty($_SESSION['shop_payment_error'])) {
    $errMsg = $_SESSION['shop_payment_error'];
    unset($_SESSION['shop_payment_error']);
} elseif ($errPayment === 'payment' && !empty($_GET['msg'])) {
    $errMsg = urldecode((string)$_GET['msg']);
} elseif ($errPayment === 'invalid') {
    $errMsg = 'Please fill all required fields correctly.';
} elseif ($errPayment === 'payment_failed') {
    $errMsg = 'Payment was not completed. Please try again.';
} elseif ($errPayment === 'db') {
    $errMsg = 'Could not save order. Please try again.';
}
?>
<section class="shop-section py-5">
    <div class="container shop-container">
        <?php if ($errMsg): ?>
        <div class="alert <?= $errPending ? 'alert-warning' : 'alert-danger' ?> alert-dismissible fade show" role="alert">
            <strong><?= $errPending ? 'Notice:' : 'Payment Error:' ?></strong> <?= htmlspecialchars($errMsg, ENT_QUOTES, 'UTF-8') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="shop-card p-4">
                    <h4 class="mb-4"><i class="fas fa-map-marker-alt me-2"></i> Shipping Address</h4>

                    <form id="checkoutForm" method="post" action="create-order.php">
                        <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                        <input type="hidden" name="product_slug" value="<?= htmlspecialchars($product['slug']) ?>">
                        <input type="hidden" name="subtotal" value="<?= $subtotal ?>">
                        <input type="hidden" name="coupon_code" id="couponCodeInput" value="">
                        <input type="hidden" name="discount_amount" id="discountAmountInput" value="0">
                        <input type="hidden" name="total" id="totalInput" value="<?= $subtotal ?>">

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Full Name *</label>
                                <input type="text" name="customer_name" class="form-control shop-input" required maxlength="150">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email *</label>
                                <input type="email" name="customer_email" class="form-control shop-input" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input type="tel" name="customer_phone" class="form-control shop-input" maxlength="20">
                            </div>

                            <div class="col-12"><hr class="my-3"></div>
                            <div class="col-12"><h6 class="text-muted">Step 1: Enter PIN Code to auto-fill State & City</h6></div>
                            <div class="col-md-4">
                                <label class="form-label">PIN Code *</label>
                                <input type="text" name="shipping_pincode" id="pincodeInput" class="form-control shop-input" pattern="[0-9]{6}" maxlength="6" placeholder="6 digits" required>
                                <div id="pincodeFeedback" class="pincode-feedback"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">State</label>
                                <input type="text" name="shipping_state" id="stateInput" class="form-control shop-input" readonly placeholder="Auto-filled">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">City / District</label>
                                <input type="text" name="shipping_city" id="cityInput" class="form-control shop-input" readonly placeholder="Auto-filled">
                            </div>

                            <div class="col-12"><h6 class="text-muted mt-2">Step 2: Enter Street Address</h6></div>
                            <div class="col-12">
                                <label class="form-label">Street / Area / Landmark *</label>
                                <textarea name="shipping_address" class="form-control shop-input" rows="3" placeholder="House/Flat no., Building, Street, Area..." required></textarea>
                            </div>

                            <div class="col-12"><hr class="my-3"></div>
                            <div class="col-md-8">
                                <label class="form-label">Coupon Code</label>
                                <input type="text" id="couponInput" class="form-control shop-input" placeholder="Enter coupon">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">&nbsp;</label>
                                <button type="button" id="applyCouponBtn" class="btn btn-outline-secondary w-100">Apply</button>
                            </div>
                            <div class="col-12" id="couponMsg"></div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="shop-card p-4 checkout-summary">
                    <h5 class="mb-3">Order Summary</h5>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <img src="<?= htmlspecialchars($checkoutCoverSrc, ENT_QUOTES, 'UTF-8') ?>" alt="" class="rounded" width="60" height="75" loading="lazy" decoding="async" style="width:60px;height:75px;object-fit:cover" onerror="this.style.display='none'">
                        <div>
                            <strong><?= htmlspecialchars($product['title']) ?></strong>
                        </div>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><span id="subtotalDisplay">₹<?= number_format($subtotal, 0) ?></span></div>
                    <div class="d-flex justify-content-between mb-2 text-success" id="discountRow" style="display:none"><span>Coupon</span><span id="discountDisplay">-₹0</span></div>
                    <hr>
                    <div class="d-flex justify-content-between fs-5 fw-bold"><span>Total</span><span id="totalDisplay">₹<?= number_format($subtotal, 0) ?></span></div>

                    <button type="submit" form="checkoutForm" id="payBtn" class="btn shop-btn-primary w-100 mt-4" disabled>
                        <i class="fas fa-lock me-2"></i> <span id="payBtnText">Proceed to Pay</span>
                    </button>
                    <p id="payBtnHint" class="small text-muted mt-2" style="display:none">Enter a valid 6-digit PIN code to enable payment</p>
                    <p class="small text-muted mt-2 text-center">Secure payment via Razorpay</p>
                    <?php if (($product['slug'] ?? '') === 'cms-ed-book'): ?>
                    <a href="<?= htmlspecialchars(irme_whatsapp_cms_ed_book_membership_url(), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-success w-100 mt-2" target="_blank" rel="noopener noreferrer" onclick="typeof trackWhatsAppClick === 'function' && trackWhatsAppClick('checkout_book_wa')"><i class="fab fa-whatsapp me-2"></i>Buy on WhatsApp</a>
                    <a href="<?= htmlspecialchars($BASE_URL . '/cms-ed-book', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary w-100 mt-2 btn-sm">Handbook &amp; membership details</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
(function() {
    const base = '<?= $apiBase ?>';
    const subtotalVal = <?= $subtotal ?>;
    let discountVal = 0, totalVal = subtotalVal;
    let pincodeValid = false;

    const pincodeInput = document.getElementById('pincodeInput');
    const stateInput = document.getElementById('stateInput');
    const cityInput = document.getElementById('cityInput');
    const pincodeFeedback = document.getElementById('pincodeFeedback');
    const payBtn = document.getElementById('payBtn');
    const couponInput = document.getElementById('couponInput');
    const applyCouponBtn = document.getElementById('applyCouponBtn');
    const couponMsg = document.getElementById('couponMsg');
    const couponCodeInput = document.getElementById('couponCodeInput');
    const discountAmountInput = document.getElementById('discountAmountInput');
    const totalInput = document.getElementById('totalInput');

    function updateTotals() {
        totalVal = Math.max(0, subtotalVal - discountVal);
        document.getElementById('subtotalDisplay').textContent = '₹' + subtotalVal.toFixed(0);
        document.getElementById('totalDisplay').textContent = '₹' + totalVal.toFixed(0);
        totalInput.value = totalVal;
        discountAmountInput.value = discountVal;
        if (discountVal > 0) {
            document.getElementById('discountRow').style.display = 'flex';
            document.getElementById('discountDisplay').textContent = '-₹' + discountVal.toFixed(0);
        } else {
            document.getElementById('discountRow').style.display = 'none';
        }
    }

    function checkPayEnabled() {
        payBtn.disabled = !pincodeValid;
        document.getElementById('payBtnHint').style.display = pincodeValid ? 'none' : 'block';
    }

    // Prevent double submit and show loading
    const checkoutForm = document.getElementById('checkoutForm');
    checkoutForm.addEventListener('submit', function() {
        payBtn.disabled = true;
        document.getElementById('payBtnText').textContent = 'Redirecting...';
    });

    // PIN code lookup
    let pincodeTimeout;
    pincodeInput.addEventListener('input', function() {
        const pin = this.value.replace(/\D/g, '');
        this.value = pin;
        stateInput.value = '';
        cityInput.value = '';
        pincodeValid = false;
        checkPayEnabled();

        if (pin.length !== 6) {
            pincodeFeedback.textContent = pin.length ? 'Enter 6 digits' : '';
            pincodeFeedback.className = 'pincode-feedback';
            return;
        }

        clearTimeout(pincodeTimeout);
        pincodeFeedback.textContent = 'Checking...';
        pincodeFeedback.className = 'pincode-feedback';

        pincodeTimeout = setTimeout(() => {
            fetch(base + '/pincode.php?pincode=' + pin)
                .then(r => r.json())
                .then(data => {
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
                    checkPayEnabled();
                })
                .catch(() => {
                    pincodeFeedback.textContent = 'Service unavailable';
                    pincodeFeedback.className = 'pincode-feedback error';
                    checkPayEnabled();
                });
        }, 400);
    });

    // Coupon
    applyCouponBtn.addEventListener('click', function() {
        const code = couponInput.value.trim();
        if (!code) return;
        couponMsg.innerHTML = '<span class="text-muted">Applying...</span>';
        const fd = new FormData();
        fd.append('code', code);
        fd.append('subtotal', String(subtotalVal));
        fetch(base + '/apply-coupon.php', { method: 'POST', body: fd })
            .then(function(r) {
                if (!r.ok) throw new Error('Request failed');
                return r.json();
            })
            .then(function(data) {
                if (data.success) {
                    discountVal = parseFloat(data.discount) || 0;
                    totalVal = parseFloat(data.total) || Math.max(0, subtotalVal - discountVal);
                    couponCodeInput.value = code;
                    couponMsg.innerHTML = '<span class="text-success">' + (data.message || 'Coupon applied!') + '</span>';
                    updateTotals();
                } else {
                    couponCodeInput.value = '';
                    discountVal = 0;
                    couponMsg.innerHTML = '<span class="text-danger">' + (data.error || 'Invalid coupon') + '</span>';
                    updateTotals();
                }
            })
            .catch(function() {
                couponMsg.innerHTML = '<span class="text-danger">Could not apply coupon. Check connection or try again.</span>';
            });
    });

    updateTotals();
})();
</script>
<link rel="stylesheet" href="<?= $SHOP_BASE ?>/assets/shop.css">
<?php include dirname(__DIR__) . '/include/footer.php'; ?>
<?php include dirname(__DIR__) . '/include/foot.php'; ?>
