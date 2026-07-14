<?php
/**
 * Shop Checkout - PIN-first address, then street
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/product_image.php';
require_once __DIR__ . '/includes/shop_settings.php';
require_once __DIR__ . '/../include/irme_whatsapp_book.php';

$shopCheckout = shop_get_checkout_settings($conn);
$codEnabled = $shopCheckout['cod_enabled'];
$codShippingCharge = $shopCheckout['cod_shipping_charge'];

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
                        <input type="hidden" name="shipping_charge" id="shippingChargeInput" value="0">
                        <input type="hidden" name="payment_method" id="paymentMethodInput" value="razorpay">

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
                                <label class="form-label">Phone <span id="phoneRequiredMark" class="text-danger" style="display:none">*</span></label>
                                <input type="tel" name="customer_phone" id="customerPhone" class="form-control shop-input" maxlength="20">
                                <small id="phoneCodHint" class="text-muted" style="display:none">Required for Cash on Delivery</small>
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
                            <div class="col-12">
                                <button type="button" class="coupon-toggle-link" id="couponToggleBtn" aria-expanded="false" aria-controls="couponFormWrap">
                                    <i class="fas fa-tag me-1"></i> Have a coupon code?
                                </button>
                                <div class="coupon-form-wrap is-hidden" id="couponFormWrap">
                                    <p class="coupon-form-hint mb-2">Please enter your coupon if you have one.</p>
                                    <div class="row g-2">
                                        <div class="col-md-8">
                                            <input type="text" id="couponInput" class="form-control shop-input" placeholder="Enter coupon code" autocomplete="off">
                                        </div>
                                        <div class="col-md-4">
                                            <button type="button" id="applyCouponBtn" class="btn btn-outline-secondary w-100">Apply</button>
                                        </div>
                                    </div>
                                    <div id="couponMsg" class="mt-2"></div>
                                </div>
                            </div>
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
                    <div class="checkout-summary-row"><span>Subtotal</span><span id="subtotalDisplay">₹<?= number_format($subtotal, 0) ?></span></div>
                    <div class="checkout-summary-row text-success is-hidden" id="discountRow"><span>Coupon</span><span id="discountDisplay">-₹0</span></div>
                    <div class="checkout-summary-row is-hidden" id="shippingRow"><span>COD shipping</span><span id="shippingDisplay">₹0</span></div>
                    <div class="checkout-summary-row text-success" id="freeDeliveryRow"><span><i class="fas fa-truck me-1"></i> Delivery</span><span>Free</span></div>
                    <hr>
                    <div class="d-flex justify-content-between fs-5 fw-bold"><span>Total</span><span id="totalDisplay">₹<?= number_format($subtotal, 0) ?></span></div>

                    <div class="payment-methods mt-4">
                        <p class="payment-methods-label mb-2">Choose payment</p>
                        <div class="payment-option payment-option--active" data-method="razorpay" role="button" tabindex="0" aria-pressed="true">
                            <div class="payment-option__main">
                                <span class="payment-option__radio"></span>
                                <div>
                                    <strong>Pay Now</strong>
                                    <span class="payment-option__badge">Recommended</span>
                                    <p class="payment-option__hint mb-0">UPI, cards, netbanking · <span class="text-success">Free delivery</span></p>
                                </div>
                            </div>
                            <i class="fas fa-shield-alt payment-option__icon"></i>
                        </div>
                        <?php if ($codEnabled): ?>
                        <div class="payment-option payment-option--cod" data-method="cod" role="button" tabindex="0" aria-pressed="false">
                            <div class="payment-option__main">
                                <span class="payment-option__radio"></span>
                                <div>
                                    <strong>Cash on Delivery</strong>
                                    <p class="payment-option__hint mb-0">Pay when you receive · +₹<?= number_format($codShippingCharge, 0) ?> shipping</p>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" form="checkoutForm" id="payBtn" class="btn shop-btn-primary shop-pay-btn w-100 mt-3" disabled>
                        <i class="fas fa-lock me-2" id="payBtnIcon"></i> <span id="payBtnText">Pay Now — ₹<?= number_format($subtotal, 0) ?></span>
                    </button>
                    <p id="payBtnHint" class="small text-muted mt-2" style="display:none">Enter a valid 6-digit PIN code to continue</p>
                    <p class="small text-muted mt-2 text-center" id="paymentFooterNote">Secure checkout powered by Razorpay</p>
                    <?php if (($product['slug'] ?? '') === 'cms-ed-book'): ?>
                    <a href="<?= htmlspecialchars(irme_whatsapp_cms_ed_book_membership_url(), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-success w-100 mt-2" target="_blank" rel="noopener noreferrer" onclick="typeof trackWhatsAppClick === 'function' && trackWhatsAppClick('checkout_book_wa')"><i class="fab fa-whatsapp me-2"></i>Buy on WhatsApp</a>
                    <a href="<?= htmlspecialchars($BASE_URL . '/cms-ed-book', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary w-100 mt-2 btn-sm">Handbook &amp; membership details</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<link rel="stylesheet" href="<?= $SHOP_BASE ?>/assets/shop.css?v=3">
<script>
(function() {
    const base = '<?= $apiBase ?>';
    const subtotalVal = <?= $subtotal ?>;
    const codShipping = <?= $codEnabled ? $codShippingCharge : 0 ?>;
    const codEnabled = <?= $codEnabled ? 'true' : 'false' ?>;
    let discountVal = 0, shippingVal = 0, totalVal = subtotalVal;
    let pincodeValid = false;
    let paymentMethod = 'razorpay';

    const pincodeInput = document.getElementById('pincodeInput');
    const stateInput = document.getElementById('stateInput');
    const cityInput = document.getElementById('cityInput');
    const pincodeFeedback = document.getElementById('pincodeFeedback');
    const payBtn = document.getElementById('payBtn');
    const payBtnText = document.getElementById('payBtnText');
    const payBtnIcon = document.getElementById('payBtnIcon');
    const couponInput = document.getElementById('couponInput');
    const applyCouponBtn = document.getElementById('applyCouponBtn');
    const couponMsg = document.getElementById('couponMsg');
    const couponCodeInput = document.getElementById('couponCodeInput');
    const discountAmountInput = document.getElementById('discountAmountInput');
    const totalInput = document.getElementById('totalInput');
    const shippingChargeInput = document.getElementById('shippingChargeInput');
    const paymentMethodInput = document.getElementById('paymentMethodInput');
    const paymentOptions = document.querySelectorAll('.payment-option');
    const discountRow = document.getElementById('discountRow');
    const shippingRow = document.getElementById('shippingRow');
    const freeDeliveryRow = document.getElementById('freeDeliveryRow');
    const couponToggleBtn = document.getElementById('couponToggleBtn');
    const couponFormWrap = document.getElementById('couponFormWrap');

    if (couponToggleBtn && couponFormWrap) {
        couponToggleBtn.addEventListener('click', function() {
            const open = couponFormWrap.classList.toggle('is-hidden');
            couponToggleBtn.setAttribute('aria-expanded', open ? 'false' : 'true');
            couponToggleBtn.classList.toggle('coupon-toggle-link--open', !open);
            if (!open) {
                document.getElementById('couponInput').focus();
            }
        });
    }

    function formatRs(n) { return '₹' + Math.round(n).toLocaleString('en-IN'); }

    function showRow(el, show) {
        if (!el) return;
        el.classList.toggle('is-hidden', !show);
    }

    function updatePaymentUI() {
        const baseTotal = Math.max(0, subtotalVal - discountVal);
        shippingVal = (paymentMethod === 'cod' && codEnabled) ? codShipping : 0;
        totalVal = baseTotal + shippingVal;

        document.getElementById('subtotalDisplay').textContent = formatRs(subtotalVal);
        document.getElementById('totalDisplay').textContent = formatRs(totalVal);
        totalInput.value = totalVal;
        discountAmountInput.value = discountVal;
        shippingChargeInput.value = shippingVal;
        paymentMethodInput.value = paymentMethod;

        if (paymentMethod === 'cod' && shippingVal > 0) {
            showRow(shippingRow, true);
            showRow(freeDeliveryRow, false);
            document.getElementById('shippingDisplay').textContent = formatRs(shippingVal);
        } else {
            showRow(shippingRow, false);
            showRow(freeDeliveryRow, true);
        }

        if (discountVal > 0) {
            showRow(discountRow, true);
            document.getElementById('discountDisplay').textContent = '-' + formatRs(discountVal);
        } else {
            showRow(discountRow, false);
        }

        if (paymentMethod === 'cod') {
            payBtnText.textContent = 'Place COD Order — ' + formatRs(totalVal);
            payBtnIcon.className = 'fas fa-box me-2';
            document.getElementById('paymentFooterNote').textContent = 'You pay cash when the book is delivered';
            document.getElementById('phoneRequiredMark').style.display = 'inline';
            document.getElementById('phoneCodHint').style.display = 'block';
            document.getElementById('customerPhone').setAttribute('required', 'required');
        } else {
            payBtnText.textContent = 'Pay Now — ' + formatRs(totalVal);
            payBtnIcon.className = 'fas fa-lock me-2';
            document.getElementById('paymentFooterNote').textContent = 'Secure checkout powered by Razorpay';
            document.getElementById('phoneRequiredMark').style.display = 'none';
            document.getElementById('phoneCodHint').style.display = 'none';
            document.getElementById('customerPhone').removeAttribute('required');
        }
    }

    function setPaymentMethod(method) {
        if (method === 'cod' && !codEnabled) return;
        paymentMethod = method;
        paymentOptions.forEach(function(opt) {
            const active = opt.getAttribute('data-method') === method;
            opt.classList.toggle('payment-option--active', active);
            opt.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        updatePaymentUI();
    }

    paymentOptions.forEach(function(opt) {
        opt.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            setPaymentMethod(opt.getAttribute('data-method'));
        });
        opt.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                setPaymentMethod(opt.getAttribute('data-method'));
            }
        });
    });

    function checkPayEnabled() {
        const ready = pincodeValid;
        payBtn.disabled = !ready;
        payBtn.classList.toggle('shop-pay-btn--ready', ready);
        document.getElementById('payBtnHint').style.display = ready ? 'none' : 'block';
    }

    const checkoutForm = document.getElementById('checkoutForm');
    checkoutForm.addEventListener('submit', function() {
        payBtn.disabled = true;
        payBtn.classList.remove('shop-pay-btn--ready');
        payBtnText.textContent = paymentMethod === 'cod' ? 'Placing order…' : 'Redirecting to payment…';
    });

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
                    couponCodeInput.value = code;
                    couponMsg.innerHTML = '<span class="text-success">' + (data.message || 'Coupon applied!') + '</span>';
                } else {
                    couponCodeInput.value = '';
                    discountVal = 0;
                    couponMsg.innerHTML = '<span class="text-danger">' + (data.error || 'Invalid coupon') + '</span>';
                }
                updatePaymentUI();
            })
            .catch(function() {
                couponMsg.innerHTML = '<span class="text-danger">Could not apply coupon. Check connection or try again.</span>';
            });
    });

    updatePaymentUI();
    checkPayEnabled();
})();
</script>
<?php include dirname(__DIR__) . '/include/footer.php'; ?>
<?php include dirname(__DIR__) . '/include/foot.php'; ?>
