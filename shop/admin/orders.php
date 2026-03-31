<?php
/**
 * Shop admin - redirects to dashboard-integrated admin/shop/orders.php
 */
session_start();
require_once dirname(dirname(__DIR__)) . '/include/config.php';
if (!empty($_SESSION['aid'])) {
    $adminBase = (stripos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false || stripos($_SERVER['HTTP_HOST'] ?? '', '127.0.0.1') !== false) ? '/irme.in/admin' : '/admin';
    header('Location: ' . $adminBase . '/shop/orders.php' . (isset($_GET['filter']) ? '?filter=' . urlencode($_GET['filter']) : ''));
    exit;
}
require_once __DIR__ . '/../config.php';
$adminKey = 'shop_admin_irme_' . md5('irme_secret');
$isAdmin = !empty($_SESSION['aid']) || (isset($_SESSION['shop_admin']) && $_SESSION['shop_admin'] === $adminKey);
if (!$isAdmin) {
    header('Location: products.php');
    exit;
}

$orders = [];
$r = mysqli_query($conn, "SELECT * FROM shop_orders ORDER BY id DESC LIMIT 100");
while ($row = mysqli_fetch_assoc($r)) $orders[] = $row;

// Delete order (pending only in this UI)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order'])) {
    $id = (int)($_POST['order_id'] ?? 0);
    if ($id) {
        $chk = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM shop_orders WHERE id=$id AND status='pending'"));
        if ($chk) {
            mysqli_query($conn, "DELETE FROM shop_order_items WHERE order_id=$id");
            mysqli_query($conn, "DELETE FROM shop_orders WHERE id=$id");
        }
        header('Location: orders.php');
        exit;
    }
}

// Delete all pending orders
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_pending_orders'])) {
    $pendingIds = [];
    $res = mysqli_query($conn, "SELECT id FROM shop_orders WHERE status='pending'");
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) $pendingIds[] = (int)$r['id'];
        foreach ($pendingIds as $id) {
            mysqli_query($conn, "DELETE FROM shop_order_items WHERE order_id=$id");
            mysqli_query($conn, "DELETE FROM shop_orders WHERE id=$id");
        }
    }
    header('Location: orders.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Shop Orders - IRME</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4" style="gap:10px;">
        <h1 class="mb-0">Shop Orders</h1>
        <div class="d-flex align-items-center" style="gap:8px;">
            <?php
            $pendingCount = 0;
            if ($conn) {
                $cr = mysqli_query($conn, "SELECT COUNT(*) FROM shop_orders WHERE status='pending'");
                if ($cr) $pendingCount = (int)mysqli_fetch_row($cr)[0];
            }
            if ($pendingCount > 0):
            ?>
            <form method="post" class="d-inline" onsubmit="return confirm('Delete all <?= $pendingCount ?> pending order(s)? This cannot be undone.');">
                <input type="hidden" name="delete_pending_orders" value="1">
                <button type="submit" class="btn btn-sm btn-danger">Delete pending orders (<?= $pendingCount ?>)</button>
            </form>
            <?php endif; ?>
            <a href="products.php" class="btn btn-outline-secondary">Products</a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered table-hover">
            <thead>
                <tr><th>Sr. No.</th><th>Order #</th><th>Customer</th><th>Phone</th><th>Total</th><th>Status</th><th>Date</th><th></th></tr>
            </thead>
            <tbody>
            <?php $srNo = 1; foreach ($orders as $o): ?>
            <tr class="order-row" style="cursor:pointer" data-id="<?= (int)$o['id'] ?>">
                <td><?= $srNo++ ?></td>
                <td><?= htmlspecialchars($o['order_number']) ?></td>
                <td>
                    <?= htmlspecialchars($o['customer_name']) ?><br>
                    <small class="text-muted"><?= htmlspecialchars($o['customer_email']) ?></small>
                </td>
                <td><?= htmlspecialchars($o['customer_phone'] ?? '-') ?></td>
                <td>₹<?= number_format($o['total'], 0) ?></td>
                <td><span class="badge bg-<?= $o['status'] === 'paid' ? 'success' : ($o['status'] === 'pending' ? 'warning' : 'secondary') ?>"><?= $o['status'] ?></span></td>
                <td><?= date('d M Y H:i', strtotime($o['created_at'])) ?></td>
                <td onclick="event.stopPropagation()">
                    <small class="text-primary">View details</small>
                    <?php if ($o['status'] === 'pending'): ?>
                    <form method="post" class="d-inline ms-2" onsubmit="return confirm('Delete this pending order?');">
                        <input type="hidden" name="delete_order" value="1">
                        <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete pending order">Delete</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Order detail modal -->
<div class="modal fade" id="orderModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Order <span id="modalOrderNo"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="modalBody">
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.order-row').forEach(function(row) {
    row.addEventListener('click', function() {
        var id = this.getAttribute('data-id');
        document.getElementById('modalBody').innerHTML = '<p class="text-muted">Loading...</p>';
        new bootstrap.Modal(document.getElementById('orderModal')).show();
        fetch('../api/order-detail.php?id=' + id)
            .then(function(r) { return r.json(); })
            .then(function(o) {
                if (o.error) { document.getElementById('modalBody').innerHTML = '<p class="text-danger">' + o.error + '</p>'; return; }
                document.getElementById('modalOrderNo').textContent = o.order_number;
                var items = (o.items || []).map(function(i) {
                    return '<tr><td>' + escapeHtml(i.product_title) + '</td><td>' + i.quantity + '</td><td>₹' + parseFloat(i.total).toFixed(0) + '</td></tr>';
                }).join('');
                var html = '<table class="table table-sm mb-3"><thead><tr><th>Item</th><th>Qty</th><th>Amount</th></tr></thead><tbody>' + items + '</tbody></table>' +
                    '<table class="table table-sm">' +
                    '<tr><th>Customer</th><td>' + escapeHtml(o.customer_name) + '</td></tr>' +
                    '<tr><th>Email</th><td>' + escapeHtml(o.customer_email) + '</td></tr>' +
                    '<tr><th>Phone</th><td>' + escapeHtml(o.customer_phone || '-') + '</td></tr>' +
                    '<tr><th>Subtotal</th><td>₹' + parseFloat(o.subtotal).toFixed(0) + '</td></tr>' +
                    '<tr><th>Discount</th><td>' + (parseFloat(o.discount_amount) > 0 ? '-₹' + parseFloat(o.discount_amount).toFixed(0) + (o.coupon_code ? ' (' + escapeHtml(o.coupon_code) + ')' : '') : '-') + '</td></tr>' +
                    '<tr><th>Total</th><td><strong>₹' + parseFloat(o.total).toFixed(0) + '</strong></td></tr>' +
                    '<tr><th>Status</th><td><span class="badge bg-' + (o.status === 'paid' ? 'success' : (o.status === 'pending' ? 'warning' : 'secondary')) + '">' + o.status + '</span></td></tr>' +
                    '<tr><th>Shipping Address</th><td>' + escapeHtml(o.shipping_address) + '<br>' + escapeHtml(o.shipping_city) + ', ' + escapeHtml(o.shipping_state) + ' - ' + escapeHtml(o.shipping_pincode) + '</td></tr>' +
                    (o.razorpay_payment_id ? '<tr><th>Payment ID</th><td><small>' + escapeHtml(o.razorpay_payment_id) + '</small></td></tr>' : '') +
                    '</table>';
                document.getElementById('modalBody').innerHTML = html;
            })
            .catch(function() { document.getElementById('modalBody').innerHTML = '<p class="text-danger">Failed to load.</p>'; });
    });
});
function escapeHtml(s) { return (s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
</script>
</body>
</html>
