<?php
/**
 * Thank you page after successful checkout
 */
require_once __DIR__ . '/config.php';

$orderId = (int)($_GET['order'] ?? 0);
$paymentFailed = isset($_GET['payment']) && $_GET['payment'] === 'failed';
$pendingConfirm = isset($_GET['pending']) && $_GET['pending'] === '1';
$isCod = isset($_GET['cod']) && $_GET['cod'] === '1';
$order = null;
if ($orderId) {
    $order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_orders WHERE id=$orderId"));
}

$pageTitle = 'Thank You for Your Order | IRME Shop';
$pageDescription = 'Your order has been placed successfully. Check your email for confirmation. Thank you for choosing IRME Institute for your healthcare education needs.';
$pageKeywords = 'order confirmed, IRME Shop thank you, CMS ED book order';
include dirname(__DIR__) . '/include/head.php';
include dirname(__DIR__) . '/include/header.php';
?>
<section class="shop-section py-5">
    <div class="container shop-container">
        <div class="shop-card p-5 thank-you-box mx-auto" style="max-width: 560px;">
            <?php if ($paymentFailed): ?>
            <div class="mb-4"><i class="fas fa-exclamation-triangle text-warning" style="font-size: 4rem;"></i></div>
            <h2 class="mb-2">Payment Not Completed</h2>
            <p class="text-muted mb-4">Your payment was not completed. Order #<?= htmlspecialchars($order['order_number'] ?? '') ?> is saved. You can retry payment by placing a new order.</p>
            <?php elseif ($pendingConfirm): ?>
            <div class="mb-4"><i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i></div>
            <h2 class="mb-2">Payment Received</h2>
            <p class="text-muted mb-4">We have received your payment. Your order will be confirmed shortly and you will get an email. If you have already paid, no further action is needed.</p>
            <?php elseif ($isCod): ?>
            <div class="mb-4"><i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i></div>
            <h2 class="mb-2">Order Placed!</h2>
            <p class="text-muted mb-4">Your Cash on Delivery order is confirmed. Please keep the exact amount ready when the courier delivers your book.</p>
            <?php else: ?>
            <div class="mb-4"><i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i></div>
            <h2 class="mb-2">Thank You!</h2>
            <p class="text-muted mb-4">Your order has been placed successfully.</p>
            <?php endif; ?>
            <?php if ($order && ($pendingConfirm || !$paymentFailed)): ?>
            <p><strong>Order No:</strong> <?= htmlspecialchars($order['order_number']) ?></p>
            <p><strong>Amount:</strong> ₹<?= number_format($order['total'], 0) ?><?php if (!empty($order['shipping_charge']) && floatval($order['shipping_charge']) > 0): ?> <small class="text-muted">(incl. ₹<?= number_format($order['shipping_charge'], 0) ?> COD shipping)</small><?php endif; ?></p>
            <?php if (($order['payment_method'] ?? '') === 'cod'): ?>
            <p><strong>Payment:</strong> Cash on Delivery</p>
            <?php endif; ?>
            <p><strong>Email:</strong> <?= htmlspecialchars($order['customer_email']) ?></p>
            <?php if (!empty($order['customer_phone'])): ?>
            <p><strong>Phone:</strong> <?= htmlspecialchars($order['customer_phone']) ?></p>
            <?php endif; ?>
            <?php if (!$pendingConfirm): ?>
            <p class="small text-muted">A confirmation email has been sent to <?= htmlspecialchars($order['customer_email']) ?></p>
            <?php endif; ?>
            <?php endif; ?>
            <a href="<?= $isLocal ? '/irme.in' : '' ?>/<?= $paymentFailed ? 'shop/checkout.php?product=cms-ed-book' : 'index.php' ?>" class="btn shop-btn-primary mt-3"><?= $paymentFailed ? 'Try Again' : 'Continue to Home' ?></a>
        </div>
    </div>
</section>
<link rel="stylesheet" href="<?= $SHOP_BASE ?>/assets/shop.css">
<?php include dirname(__DIR__) . '/include/footer.php'; ?>
<?php include dirname(__DIR__) . '/include/foot.php'; ?>
