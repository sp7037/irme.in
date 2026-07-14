<?php
/**
 * Shop Orders - Admin dashboard layout
 */
session_start();
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header('location:../index.php');
    exit;
}
$admin_username = $_SESSION['username'] ?? 'Admin';
$activeMenu = 'shop';

include __DIR__ . '/../include/config.php';

$shopSettingsFile = __DIR__ . '/../../shop/includes/shop_settings.php';
if (!is_file($shopSettingsFile)) {
    $root = dirname(dirname(__DIR__));
    $shopSettingsFile = $root . '/shop/includes/shop_settings.php';
}
if (is_file($shopSettingsFile)) {
    require_once $shopSettingsFile;
}

if ($conn && function_exists('shop_ensure_settings_schema')) {
    @shop_ensure_settings_schema($conn);
}
if ($conn && function_exists('shop_backfill_cod_orders')) {
    @shop_backfill_cod_orders($conn);
}

$shiprocketEnabled = false;
$codShippingForJs = 80;
if ($conn && function_exists('shop_get_setting')) {
    $shiprocketEnabled = shop_get_setting($conn, 'shiprocket_enabled', '0') === '1';
    $codShippingForJs = function_exists('shop_get_cod_shipping_charge')
        ? (float) shop_get_cod_shipping_charge($conn)
        : (float) shop_get_setting($conn, 'cod_shipping_charge', '80');
}

// Run migration if needed (order status values)
@mysqli_query($conn, "ALTER TABLE shop_orders MODIFY COLUMN status ENUM('pending','paid','shiprocket_sent','failed','cancelled','dispatched') DEFAULT 'pending'");
// Backfill: orders already pushed to Shiprocket should show as Sent to Shiprocket
@mysqli_query($conn, "UPDATE shop_orders SET status='shiprocket_sent' WHERE status='paid' AND shiprocket_shipment_id IS NOT NULL AND shiprocket_shipment_id != ''");

// Reminder log for pending payment follow-ups (email / WhatsApp)
@mysqli_query($conn, "CREATE TABLE IF NOT EXISTS shop_order_reminder_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    channel ENUM('email','whatsapp') NOT NULL,
    sent_at DATETIME NOT NULL,
    KEY idx_order (order_id),
    KEY idx_sent (sent_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Update status (dispatched is handled via dispatch modal + dispatch-order.php API)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $id = (int)($_POST['order_id'] ?? 0);
    $status = trim($_POST['status'] ?? '');
    if ($id && in_array($status, ['pending', 'paid', 'failed', 'cancelled'])) {
        $statusEsc = mysqli_real_escape_string($conn, $status);
        mysqli_query($conn, "UPDATE shop_orders SET status='$statusEsc' WHERE id=$id");
        header('Location: orders.php?filter=' . urlencode($_GET['filter'] ?? '') . '&page=' . (int)($_GET['page'] ?? 1) . '&msg=updated');
        exit;
    }
}

// Delete order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order'])) {
    $id = (int)($_POST['order_id'] ?? 0);
    if ($id) {
        mysqli_query($conn, "DELETE FROM shop_order_items WHERE order_id=$id");
        mysqli_query($conn, "DELETE FROM shop_orders WHERE id=$id");
        header('Location: orders.php?filter=' . urlencode($_GET['filter'] ?? '') . '&page=' . (int)($_GET['page'] ?? 1) . '&msg=deleted');
        exit;
    }
}

// Delete all pending orders
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_pending_orders'])) {
    $pendingIds = [];
    $res = mysqli_query($conn, "SELECT id FROM shop_orders WHERE status='pending'");
    while ($r = mysqli_fetch_assoc($res)) $pendingIds[] = (int)$r['id'];
    foreach ($pendingIds as $id) {
        mysqli_query($conn, "DELETE FROM shop_order_items WHERE order_id=$id");
        mysqli_query($conn, "DELETE FROM shop_orders WHERE id=$id");
    }
    header('Location: orders.php?filter=' . urlencode($_GET['filter'] ?? '') . '&page=1&msg=deleted_pending');
    exit;
}

$filter = $_GET['filter'] ?? 'all';
$where = "1=1";
if ($filter === 'pending') $where = "status='pending'";
elseif ($filter === 'paid') $where = "status='paid'";
elseif ($filter === 'dispatched') $where = "status='dispatched'";
elseif ($filter === 'shiprocket') $where = "status='shiprocket_sent'";
elseif ($filter === 'successful') $where = "status IN ('paid','shiprocket_sent','dispatched')";

$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$countResult = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM shop_orders WHERE $where"));
$totalOrders = (int)($countResult[0] ?? 0);
$totalPages = $totalOrders ? (int)ceil($totalOrders / $perPage) : 1;
$page = min($page, max(1, $totalPages));
$offset = ($page - 1) * $perPage;

$orders = [];
$r = mysqli_query($conn, "SELECT * FROM shop_orders WHERE $where ORDER BY id DESC LIMIT $perPage OFFSET $offset");
while ($row = mysqli_fetch_assoc($r)) $orders[] = $row;

$reminderLast = [];
$pendingIds = [];
foreach ($orders as $o) {
    if (($o['status'] ?? '') === 'pending') {
        $pendingIds[] = (int) $o['id'];
    }
}
if ($conn && !empty($pendingIds)) {
    $in = implode(',', array_map('intval', $pendingIds));
    $rq = mysqli_query($conn, "SELECT order_id, channel, MAX(sent_at) AS last_at FROM shop_order_reminder_log WHERE order_id IN ($in) GROUP BY order_id, channel");
    if ($rq) {
        while ($lr = mysqli_fetch_assoc($rq)) {
            $oid = (int) $lr['order_id'];
            if (!isset($reminderLast[$oid])) {
                $reminderLast[$oid] = ['email' => null, 'whatsapp' => null];
            }
            $reminderLast[$oid][$lr['channel']] = $lr['last_at'];
        }
    }
}

$admin_base = (stripos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false || stripos($_SERVER['HTTP_HOST'] ?? '', '127.0.0.1') !== false) ? '/irme.in/admin' : '/admin';
$shop_base = (stripos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false || stripos($_SERVER['HTTP_HOST'] ?? '', '127.0.0.1') !== false) ? '/irme.in/shop' : '/shop';
$currentDateTime = date('l, F j, Y - g:i A');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Shop Orders - IRME Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="<?= $admin_base ?>/assets/admin.css">
    <style>
        .pending-reminder-bar {
            background: linear-gradient(90deg, #fff9e6 0%, #fff3cd 100%);
            border-left: 4px solid #f0ad4e;
            padding: 10px 14px;
            margin: 0;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px 14px;
        }
        .pending-reminder-bar .btn-remind-email { background: #1e3a5f; border-color: #1e3a5f; color: #fff; }
        .pending-reminder-bar .btn-remind-email:hover { background: #152a45; color: #fff; }
        .pending-reminder-bar .btn-remind-wa { background: #25D366; border-color: #25D366; color: #fff; }
        .pending-reminder-bar .btn-remind-wa:hover { background: #1da851; color: #fff; }
        .pending-reminder-bar .remind-meta { font-size: 12px; color: #6c5d3a; line-height: 1.4; }
        .pending-reminder-bar .remind-meta strong { color: #5a4a2a; }
        .pending-reminder-subrow td { background: #fffdf8; }
        .pending-reminder-bar .btn-outline-history { border-color: #856404; color: #856404; }
        .pending-reminder-bar .btn-outline-history:hover { background: #856404; color: #fff; }
    </style>
</head>
<body>
<?php $activeMenu = 'shop'; include __DIR__ . '/../partials/admin_sidebar.php'; ?>

<div class="main-content">
    <header class="header-section">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center">
                <div class="admin-profile">
                    <div class="admin-avatar"><?= strtoupper(substr($admin_username, 0, 1)) ?></div>
                    <div class="admin-info">
                        <h5>Shop Orders</h5>
                        <p>Manage book orders • IRME Portal</p>
                    </div>
                </div>
                <div class="d-flex align-items-center" style="gap:12px;">
                    <span class="datetime-display"><i class="fas fa-clock"></i> <?= $currentDateTime ?></span>
                    <a href="<?= $admin_base ?>/dashboard.php" class="btn btn-outline-secondary btn-sm">Dashboard</a>
        <a href="<?= $admin_base ?>/shop/products.php" class="btn btn-outline-primary btn-sm">Products</a>
                </div>
            </div>
        </div>
    </header>

    <main class="dashboard-content">
        <div class="container-fluid">
            <?php if (!empty($_GET['msg'])): ?>
            <div class="alert alert-success alert-dismissible"><?= $_GET['msg'] === 'deleted_pending' ? 'Pending orders deleted.' : ($_GET['msg'] === 'deleted' ? 'Order deleted.' : 'Status updated.') ?> <button type="button" class="close" data-dismiss="alert">&times;</button></div>
            <?php endif; ?>

            <div class="d-flex flex-wrap align-items-center justify-content-between mb-4" style="gap:12px;">
                <h4 class="mb-0">Orders</h4>
                <div class="d-flex align-items-center" style="gap:8px;">
                    <?php
                    $pendingCount = (int)mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM shop_orders WHERE status='pending'"))[0];
                    if ($pendingCount > 0):
                    ?>
                    <form method="post" class="d-inline" onsubmit="return confirm('Delete all <?= $pendingCount ?> pending order(s)? This cannot be undone.');">
                        <input type="hidden" name="delete_pending_orders" value="1">
                        <button type="submit" class="btn btn-sm btn-danger">Delete pending orders (<?= $pendingCount ?>)</button>
                    </form>
                    <?php endif; ?>
                    <div class="btn-group btn-group-sm" role="group">
                        <a href="?filter=all" class="btn btn-<?= $filter === 'all' ? 'primary' : 'outline-secondary' ?>">All</a>
                        <a href="?filter=pending" class="btn btn-<?= $filter === 'pending' ? 'warning' : 'outline-secondary' ?>">Pending</a>
                        <a href="?filter=paid" class="btn btn-<?= $filter === 'paid' ? 'success' : 'outline-secondary' ?>">Paid</a>
                        <a href="?filter=shiprocket" class="btn btn-<?= $filter === 'shiprocket' ? 'primary' : 'outline-secondary' ?>">Sent to Shiprocket</a>
                        <a href="?filter=dispatched" class="btn btn-<?= $filter === 'dispatched' ? 'info' : 'outline-secondary' ?>">Dispatched</a>
                        <a href="?filter=successful" class="btn btn-<?= $filter === 'successful' ? 'success' : 'outline-secondary' ?>">Paid + Dispatched</a>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>Sr. No.</th>
                                    <th>Order #</th>
                                    <th>Customer</th>
                                    <th>Phone</th>
                                    <th>Total</th>
                                    <th>Payment</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php
                            $srNo = $offset + 1;
                            foreach ($orders as $o):
                                $statusLabels = ['pending'=>'Pending','paid'=>'Paid','shiprocket_sent'=>'Sent to Shiprocket','dispatched'=>'Dispatched','failed'=>'Failed','cancelled'=>'Cancelled'];
                                $statusClass = ['pending'=>'warning','paid'=>'success','shiprocket_sent'=>'primary','dispatched'=>'info','failed'=>'danger','cancelled'=>'secondary'][$o['status']] ?? 'secondary';
                                $oid = (int) $o['id'];
                                $rl = $reminderLast[$oid] ?? ['email' => null, 'whatsapp' => null];
                                $lastEmailLbl = !empty($rl['email']) ? date('d M Y, g:i A', strtotime($rl['email'])) : 'Never sent';
                                $lastWaLbl = !empty($rl['whatsapp']) ? date('d M Y, g:i A', strtotime($rl['whatsapp'])) : 'Never sent';
                            ?>
                            <tr class="order-row" style="cursor:pointer" data-id="<?= $oid ?>">
                                <td><?= $srNo++ ?></td>
                                <td><strong><?= htmlspecialchars($o['order_number']) ?></strong></td>
                                <td>
                                    <?= htmlspecialchars($o['customer_name']) ?><br>
                                    <small class="text-muted"><?= htmlspecialchars($o['customer_email']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($o['customer_phone'] ?? '-') ?></td>
                                <td>₹<?= number_format($o['total'], 0) ?></td>
                                <td>
                                    <?php if (function_exists('shop_order_is_cod') && shop_order_is_cod($o, $conn)): ?>
                                    <span class="badge badge-secondary">COD</span>
                                    <?php else: ?>
                                    <span class="badge badge-light border">Online</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="post" class="d-inline status-form" onclick="event.stopPropagation()" data-order-id="<?= $oid ?>" data-current-status="<?= htmlspecialchars($o['status']) ?>">
                                        <input type="hidden" name="update_status" value="1">
                                        <input type="hidden" name="order_id" value="<?= $oid ?>">
                                        <select name="status" class="form-control form-control-sm status-select" style="width:auto;min-width:130px">
                                            <?php foreach ($statusLabels as $stVal => $stLbl):
                                                if ($stVal === 'shiprocket_sent' && $o['status'] !== 'shiprocket_sent') continue;
                                            ?>
                                            <option value="<?= htmlspecialchars($stVal) ?>" <?= $o['status']===$stVal?'selected':'' ?>><?= htmlspecialchars($stLbl) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </td>
                                <td><?= date('d M Y H:i', strtotime($o['created_at'])) ?></td>
                                <td>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-primary view-order-btn" data-order-id="<?= $oid ?>">View details</button>
                                    <?php if ($o['status'] === 'pending'): ?>
                                    <form method="post" class="d-inline" onclick="event.stopPropagation()" onsubmit="return confirm('Delete this pending order? This cannot be undone.');">
                                        <input type="hidden" name="delete_order" value="1">
                                        <input type="hidden" name="order_id" value="<?= $oid ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete pending order"><i class="fas fa-trash-alt"></i></button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php if ($o['status'] === 'pending'): ?>
                            <tr class="pending-reminder-subrow order-row" style="cursor:pointer" data-id="<?= $oid ?>" title="Open order details">
                                <td colspan="9" class="p-0 border-top-0">
                                    <div class="pending-reminder-bar">
                                        <div class="d-flex flex-wrap align-items-center" style="gap:8px;">
                                            <span class="badge badge-warning text-dark mr-1">Pending payment</span>
                                            <span class="small text-dark"><i class="fas fa-info-circle text-primary mr-1"></i>Click this row or the order above to open <strong>order details</strong>, then use <strong>Send payment email</strong>, <strong>Open WhatsApp</strong>, or <strong>History</strong> there.</span>
                                        </div>
                                        <div class="remind-meta flex-grow-1">
                                            <span class="mr-3"><strong>Last email reminder:</strong> <span class="last-email-at" data-order-id="<?= $oid ?>"><?= htmlspecialchars($lastEmailLbl) ?></span></span>
                                            <span><strong>Last WhatsApp reminder:</strong> <span class="last-wa-at" data-order-id="<?= $oid ?>"><?= htmlspecialchars($lastWaLbl) ?></span></span>
                                            <span class="d-block text-muted mt-1 small">WhatsApp uses a valid 10-digit Indian mobile on the order; message includes product summary and pay link.</span>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endif; ?>
                            <?php endforeach; ?>
                            <?php if (empty($orders)): ?>
                            <tr><td colspan="9" class="text-center text-muted py-4">No orders found.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if ($totalPages > 1): ?>
                    <div class="card-footer d-flex justify-content-between align-items-center py-2">
                        <small class="text-muted">Showing <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalOrders) ?> of <?= $totalOrders ?> orders</small>
                        <nav>
                            <ul class="pagination pagination-sm mb-0">
                                <?php
                                $baseUrl = '?filter=' . urlencode($filter) . '&page=';
                                if ($page > 1): ?>
                                <li class="page-item"><a class="page-link" href="<?= $baseUrl . ($page - 1) ?>">&laquo; Prev</a></li>
                                <?php endif;
                                for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="<?= $baseUrl . $i ?>"><?= $i ?></a></li>
                                <?php endfor;
                                if ($page < $totalPages): ?>
                                <li class="page-item"><a class="page-link" href="<?= $baseUrl . ($page + 1) ?>">Next &raquo;</a></li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Dispatch details modal (required when marking as dispatched) -->
<div class="modal fade" id="dispatchModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Enter Dispatch Details</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <p class="text-muted small">Courier service, tracking ID and dispatch date are required to mark order as dispatched.</p>
                <form id="dispatchForm">
                    <input type="hidden" name="order_id" id="dispatchOrderId">
                    <div class="form-group">
                        <label>Courier Service *</label>
                        <select name="courier_service" id="courierService" class="form-control" required>
                            <option value="">-- Select --</option>
                            <option value="Indian Post">Indian Post</option>
                            <option value="Delhivery">Delhivery</option>
                            <option value="Blue Dart">Blue Dart</option>
                            <option value="DTDC">DTDC</option>
                            <option value="India Post (Speed Post)">India Post (Speed Post)</option>
                            <option value="XpressBees">XpressBees</option>
                            <option value="Ecom Express">Ecom Express</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tracking ID *</label>
                        <input type="text" name="tracking_id" id="trackingId" class="form-control" required placeholder="Enter tracking/AWB number">
                    </div>
                    <div class="form-group">
                        <label>Date of Dispatch *</label>
                        <input type="date" name="dispatch_date" id="dispatchDate" class="form-control" required value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label>Remark <small class="text-muted">(Optional)</small></label>
                        <textarea name="remark" id="dispatchRemark" class="form-control" rows="2" placeholder="Any additional details"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Courier Receipt <small class="text-muted">(Optional)</small></label>
                        <input type="file" name="receipt" id="dispatchReceipt" class="form-control-file" accept=".jpg,.jpeg,.png,.pdf,.gif">
                    </div>
                    <div id="dispatchError" class="alert alert-danger d-none"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="dispatchSubmitBtn">Mark as Dispatched</button>
            </div>
        </div>
    </div>
</div>

<!-- Order detail modal -->
<div class="modal fade" id="orderModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Order <span id="modalOrderNo"></span></h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" id="modalBody"></div>
        </div>
    </div>
</div>

<!-- Reminder history (email + WhatsApp log) -->
<div class="modal fade" id="reminderHistoryModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title mb-0">Reminder history — <span id="reminderHistOrderNo"></span></h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body py-2" id="reminderHistoryBody">
                <p class="text-muted small mb-0">Loading…</p>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.bundle.min.js"></script>
<script src="<?= $admin_base ?>/assets/admin.js"></script>
<script>
var apiBase = '<?= $shop_base ?>/api';
var reminderApi = '<?= $admin_base ?>/shop/pending-reminder-api.php';
var shiprocketEnabled = <?= $shiprocketEnabled ? 'true' : 'false' ?>;
var codShippingCharge = <?= json_encode($codShippingForJs) ?>;

function updateReminderLabels(orderId, lastEmailAt, lastWaAt) {
    if (lastEmailAt) {
        document.querySelectorAll('.last-email-at[data-order-id="' + orderId + '"]').forEach(function(el) { el.textContent = formatReminderDt(lastEmailAt); });
    }
    if (lastWaAt) {
        document.querySelectorAll('.last-wa-at[data-order-id="' + orderId + '"]').forEach(function(el) { el.textContent = formatReminderDt(lastWaAt); });
    }
}
function formatReminderDt(isoOrMysql) {
    if (!isoOrMysql) return 'Never sent';
    var d = new Date((isoOrMysql + '').replace(' ', 'T'));
    if (isNaN(d.getTime())) return isoOrMysql;
    return d.toLocaleString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: 'numeric', minute: '2-digit', hour12: true });
}

$(document).on('click', '.send-pending-email-btn', function(e) {
    e.preventDefault();
    e.stopPropagation();
    var btn = $(this);
    var orderId = btn.data('order-id');
    var orderNo = btn.data('order-no') || '';
    if (!orderId || btn.prop('disabled')) return;
    if (!confirm('Send “complete payment” email to the customer for order ' + orderNo + '?')) return;
    btn.prop('disabled', true);
    var fd = new FormData();
    fd.append('action', 'send_email');
    fd.append('order_id', String(orderId));
    fetch(reminderApi, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            btn.prop('disabled', false);
            if (data.ok) {
                updateReminderLabels(orderId, data.last_email_at, null);
                alert('Email sent successfully.');
            } else {
                alert(data.error || 'Could not send email.');
            }
        })
        .catch(function() { btn.prop('disabled', false); alert('Network error.'); });
});

$(document).on('click', '.open-pending-wa-btn', function(e) {
    e.preventDefault();
    e.stopPropagation();
    var btn = $(this);
    var orderId = btn.data('order-id');
    if (!orderId || btn.prop('disabled')) return;
    btn.prop('disabled', true);
    var fd = new FormData();
    fd.append('action', 'whatsapp_open');
    fd.append('order_id', String(orderId));
    fetch(reminderApi, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            btn.prop('disabled', false);
            if (data.ok && data.wa_url) {
                window.open(data.wa_url, '_blank', 'noopener,noreferrer');
                if (data.last_whatsapp_at) updateReminderLabels(orderId, null, data.last_whatsapp_at);
            } else if (data.error === 'whatsapp_inactive') {
                alert(data.message || 'WhatsApp is not available for this phone number.');
            } else {
                alert(data.error || data.message || 'Could not prepare WhatsApp link.');
            }
        })
        .catch(function() { btn.prop('disabled', false); alert('Network error.'); });
});

$(document).on('click', '.reminder-history-btn', function(e) {
    e.preventDefault();
    e.stopPropagation();
    var orderId = $(this).data('order-id');
    var orderNo = $(this).data('order-no') || '';
    document.getElementById('reminderHistOrderNo').textContent = orderNo;
    document.getElementById('reminderHistoryBody').innerHTML = '<p class="text-muted small">Loading…</p>';
    $('#reminderHistoryModal').modal('show');
    fetch(reminderApi + '?action=history&order_id=' + encodeURIComponent(orderId), { credentials: 'same-origin' })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.ok || !data.items || !data.items.length) {
                document.getElementById('reminderHistoryBody').innerHTML = '<p class="text-muted mb-0">No reminders logged yet.</p>';
                return;
            }
            var rows = data.items.map(function(it) {
                var rawCh = (it.channel || '').toString().trim().toLowerCase();
                var ch;
                if (rawCh === 'email') {
                    ch = '<span class="badge badge-primary"><i class="fas fa-envelope mr-1"></i>Email reminder</span>';
                } else if (rawCh === 'whatsapp') {
                    ch = '<span class="badge badge-success"><i class="fab fa-whatsapp mr-1"></i>WhatsApp reminder</span>';
                } else {
                    ch = '<span class="badge badge-secondary">' + escapeHtml(it.channel || '?') + '</span>';
                }
                var dt = formatReminderDt(it.sent_at);
                return '<tr><td>' + ch + '</td><td>' + escapeHtml(dt) + '</td></tr>';
            }).join('');
            document.getElementById('reminderHistoryBody').innerHTML =
                '<table class="table table-sm table-bordered mb-0"><thead><tr><th>Type</th><th>Sent at</th></tr></thead><tbody>' + rows + '</tbody></table>';
        })
        .catch(function() {
            document.getElementById('reminderHistoryBody').innerHTML = '<p class="text-danger small mb-0">Failed to load history.</p>';
        });
});

function orderIsCod(o) {
    if (!o) return false;
    if (o.payment_method === 'cod' || o.gateway === 'cod') return true;
    if (o.razorpay_payment_id) return false;
    var sub = parseFloat(o.subtotal) || 0;
    var disc = parseFloat(o.discount_amount) || 0;
    var total = parseFloat(o.total) || 0;
    var ship = parseFloat(o.shipping_charge) || 0;
    var net = Math.max(0, sub - disc);
    if (ship > 0 && Math.abs(total - (net + ship)) < 0.02) return true;
    if (total > net + 0.01 && codShippingCharge > 0 && Math.abs(total - (net + codShippingCharge)) < 0.02) return true;
    return false;
}

function openOrderModal(id) {
    if (!id) return;
    document.getElementById('modalBody').innerHTML = '<p class="text-muted">Loading...</p>';
    $('#orderModal').modal('show');
    fetch(apiBase + '/order-detail.php?id=' + id)
        .then(function(r) { return r.json(); })
        .then(function(o) {
            if (o.error) { document.getElementById('modalBody').innerHTML = '<p class="text-danger">' + o.error + '</p>'; return; }
            document.getElementById('modalOrderNo').textContent = o.order_number;
            var items = (o.items || []).map(function(i) {
                return '<tr><td>' + escapeHtml(i.product_title) + '</td><td>' + i.quantity + '</td><td>₹' + parseFloat(i.total).toFixed(0) + '</td></tr>';
            }).join('');
            var isCod = orderIsCod(o);
            var statusLabels = {pending:'Pending',paid:'Paid',shiprocket_sent:'Sent to Shiprocket',dispatched:'Dispatched',failed:'Failed',cancelled:'Cancelled'};
            var statusCls = {pending:'warning',paid:'success',shiprocket_sent:'primary',dispatched:'info',failed:'danger',cancelled:'secondary'}[o.status] || 'secondary';
            var statusLabel = statusLabels[o.status] || o.status;
            if (isCod && o.status === 'paid') statusLabel = 'Confirmed (COD)';
            var payMethod = isCod ? 'Cash on Delivery' : 'Online (Razorpay)';
            var shipCharge = parseFloat(o.shipping_charge || 0);
            if (isCod && shipCharge <= 0) {
                var net = Math.max(0, (parseFloat(o.subtotal) || 0) - (parseFloat(o.discount_amount) || 0));
                shipCharge = Math.max(0, (parseFloat(o.total) || 0) - net);
            }
            var html = '<table class="table table-sm mb-3"><thead><tr><th>Item</th><th>Qty</th><th>Amount</th></tr></thead><tbody>' + items + '</tbody></table>' +
                '<table class="table table-sm">' +
                '<tr><th>Customer</th><td>' + escapeHtml(o.customer_name) + '</td></tr>' +
                '<tr><th>Email</th><td>' + escapeHtml(o.customer_email) + '</td></tr>' +
                '<tr><th>Phone</th><td>' + escapeHtml(o.customer_phone || '-') + '</td></tr>' +
                '<tr><th>Payment</th><td>' + (isCod ? '<span class="badge badge-secondary">COD</span> ' : '') + escapeHtml(payMethod) + '</td></tr>' +
                '<tr><th>Subtotal</th><td>₹' + parseFloat(o.subtotal).toFixed(0) + '</td></tr>' +
                '<tr><th>Discount</th><td>' + (parseFloat(o.discount_amount) > 0 ? '-₹' + parseFloat(o.discount_amount).toFixed(0) + (o.coupon_code ? ' (' + escapeHtml(o.coupon_code) + ')' : '') : '-') + '</td></tr>' +
                (isCod && shipCharge > 0 ? '<tr><th>COD Shipping</th><td>₹' + shipCharge.toFixed(0) + '</td></tr>' : '') +
                (!isCod ? '<tr><th>Delivery</th><td class="text-success">Free</td></tr>' : '') +
                '<tr><th>Total</th><td><strong>₹' + parseFloat(o.total).toFixed(0) + '</strong>' + (isCod ? ' <small class="text-muted">(collect on delivery)</small>' : '') + '</td></tr>' +
                '<tr><th>Status</th><td><span id="modalOrderStatus" class="badge badge-' + statusCls + '">' + escapeHtml(statusLabel) + '</span></td></tr>' +
                '<tr><th>Shipping Address</th><td>' + escapeHtml(o.shipping_address) + '<br>' + escapeHtml(o.shipping_city) + ', ' + escapeHtml(o.shipping_state) + ' - ' + escapeHtml(o.shipping_pincode) + '</td></tr>' +
                (!isCod && o.razorpay_payment_id ? '<tr><th>Payment ID</th><td><small>' + escapeHtml(o.razorpay_payment_id) + '</small></td></tr>' : '') +
                (o.shiprocket_awb ? '<tr><th>Shiprocket AWB</th><td>' + escapeHtml(o.shiprocket_awb) + '</td></tr>' : '') +
                (o.dispatch ? '<tr><th>Courier</th><td>' + escapeHtml(o.dispatch.courier_service) + '</td></tr><tr><th>Tracking ID</th><td>' + escapeHtml(o.dispatch.tracking_id) + '</td></tr><tr><th>Dispatch Date</th><td>' + escapeHtml(o.dispatch.dispatch_date) + '</td></tr>' + (o.dispatch.remark ? '<tr><th>Remark</th><td>' + escapeHtml(o.dispatch.remark) + '</td></tr>' : '') + dispatchReceiptRow(o.dispatch) : '') +
                '</table>';
            if (o.status === 'paid' || o.status === 'shiprocket_sent' || o.status === 'dispatched') {
                html += '<hr class="my-3"><div class="border rounded p-3 bg-light">' +
                    '<h6 class="mb-2"><i class="fas fa-shipping-fast mr-1"></i> Shiprocket</h6>';
                if (shiprocketEnabled) {
                    html += '<p class="small text-muted mb-2">Push this order to Shiprocket to create a shipment and assign AWB automatically.</p>' +
                        '<button type="button" class="btn btn-sm btn-outline-primary shiprocket-push-btn" data-order-id="' + o.id + '">' +
                        (o.shiprocket_shipment_id ? '<i class="fas fa-redo mr-1"></i> Refresh Shiprocket' : '<i class="fas fa-paper-plane mr-1"></i> Push to Shiprocket') +
                        '</button><span class="small text-muted ml-2 shiprocket-status" data-order-id="' + o.id + '"></span>';
                } else {
                    html += '<p class="small text-muted mb-0">Enable Shiprocket in <strong>Admin → Shop → Products → Shop Settings</strong>, then save your API email, password, and pickup location.</p>';
                }
                html += '</div>';
            }
            if (o.status === 'pending') {
                html += '<hr class="my-3">' +
                    '<div class="border rounded p-3 bg-light">' +
                    '<h6 class="text-warning mb-2"><i class="fas fa-exclamation-circle"></i> Payment pending — send reminder</h6>' +
                    '<p class="small text-muted mb-2">Email and WhatsApp include a short <strong>product summary</strong>, link to review checkout, and the secure pay link. WhatsApp needs a valid 10-digit Indian mobile on the order.</p>' +
                    '<div class="d-flex flex-wrap" style="gap:8px;">' +
                    '<button type="button" class="btn btn-sm btn-remind-email send-pending-email-btn" data-order-id="' + o.id + '" data-order-no="' + escapeAttr(o.order_number) + '"><i class="fas fa-envelope mr-1"></i> Send payment email</button>' +
                    '<button type="button" class="btn btn-sm btn-remind-wa open-pending-wa-btn" data-order-id="' + o.id + '"><i class="fab fa-whatsapp mr-1"></i> Open WhatsApp</button>' +
                    '<button type="button" class="btn btn-sm btn-outline-secondary reminder-history-btn" data-order-id="' + o.id + '" data-order-no="' + escapeAttr(o.order_number) + '"><i class="fas fa-history mr-1"></i> History</button>' +
                    '</div></div>';
            }
            document.getElementById('modalBody').innerHTML = html;
        })
        .catch(function() { document.getElementById('modalBody').innerHTML = '<p class="text-danger">Failed to load.</p>'; });
}

$(document).on('click', '.view-order-btn', function(e) {
    e.preventDefault();
    e.stopPropagation();
    openOrderModal($(this).data('order-id'));
});

document.querySelectorAll('.order-row').forEach(function(row) {
    row.addEventListener('click', function(e) {
        if (e.target.closest('select, form, button, .status-form, .view-order-btn')) return;
        openOrderModal(this.getAttribute('data-id'));
    });
});

function orderStatusLabel(status, isCod) {
    var labels = {pending:'Pending',paid:'Paid',shiprocket_sent:'Sent to Shiprocket',dispatched:'Dispatched',failed:'Failed',cancelled:'Cancelled'};
    if (isCod && status === 'paid') return 'Confirmed (COD)';
    return labels[status] || status;
}
function orderStatusBadgeClass(status) {
    return {pending:'warning',paid:'success',shiprocket_sent:'primary',dispatched:'info',failed:'danger',cancelled:'secondary'}[status] || 'secondary';
}
function updateOrderStatusInList(orderId, status) {
    var form = document.querySelector('.status-form[data-order-id="' + orderId + '"]');
    if (!form) return;
    var sel = form.querySelector('.status-select');
    if (!sel) return;
    if (!sel.querySelector('option[value="' + status + '"]')) {
        var opt = document.createElement('option');
        opt.value = status;
        opt.textContent = orderStatusLabel(status, false);
        sel.appendChild(opt);
    }
    sel.value = status;
    form.setAttribute('data-current-status', status);
}

$(document).on('click', '.shiprocket-push-btn', function(e) {
    e.preventDefault();
    e.stopPropagation();
    var btn = $(this);
    var orderId = btn.data('order-id');
    var statusEl = $('.shiprocket-status[data-order-id="' + orderId + '"]');
    if (!orderId || btn.prop('disabled')) return;
    btn.prop('disabled', true);
    statusEl.text('Sending to Shiprocket…');
    var fd = new FormData();
    fd.append('order_id', String(orderId));
    fetch(apiBase + '/shiprocket-create.php', { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            btn.prop('disabled', false);
            if (data.success) {
                var msg = data.already_created ? 'Already on Shiprocket' : 'Shipment created';
                if (data.awb) msg += ' — AWB: ' + data.awb;
                if (data.courier_name) msg += ' (' + data.courier_name + ')';
                statusEl.html('<span class="text-success">' + escapeHtml(msg) + '</span>');
                if (data.awb && !$('#trackingId').val()) {
                    $('#trackingId').val(data.awb);
                    if (data.courier_name) $('#courierService').val(data.courier_name);
                }
                var newStatus = data.status || (data.shipment_id && !data.already_created ? 'shiprocket_sent' : '');
                if (newStatus === 'shiprocket_sent') {
                    updateOrderStatusInList(orderId, newStatus);
                    var badge = document.getElementById('modalOrderStatus');
                    if (badge) {
                        badge.className = 'badge badge-' + orderStatusBadgeClass(newStatus);
                        badge.textContent = orderStatusLabel(newStatus, false);
                    }
                    btn.html('<i class="fas fa-redo mr-1"></i> Refresh Shiprocket');
                }
            } else {
                statusEl.html('<span class="text-danger">' + escapeHtml(data.error || 'Shiprocket failed') + '</span>');
            }
        })
        .catch(function() {
            btn.prop('disabled', false);
            statusEl.html('<span class="text-danger">Network error</span>');
        });
});

function escapeHtml(s) { return (s || '').toString().replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
function escapeAttr(s) { return (s || '').toString().replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;'); }
var siteRoot = '<?= preg_replace('#/shop/?$#', '', $shop_base) ?>';
function dispatchReceiptUrl(dispatch) {
    if (!dispatch) return '';
    if (dispatch.receipt_url) return dispatch.receipt_url;
    if (!dispatch.receipt_path) return '';
    return (siteRoot ? siteRoot : '') + '/' + String(dispatch.receipt_path).replace(/^\//, '');
}
function dispatchReceiptRow(dispatch) {
    var url = dispatchReceiptUrl(dispatch);
    if (!url) return '';
    var name = (dispatch.receipt_path || '').split('/').pop() || 'Courier receipt';
    var ext = (name.split('.').pop() || '').toLowerCase();
    var isImg = ['jpg', 'jpeg', 'png', 'gif', 'webp'].indexOf(ext) >= 0;
    var cell = '<a href="' + escapeAttr(url) + '" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary"><i class="fas fa-file-alt mr-1"></i>View receipt</a> <span class="text-muted small">(' + escapeHtml(name) + ')</span>';
    if (isImg) {
        cell += '<br><a href="' + escapeAttr(url) + '" target="_blank" rel="noopener"><img src="' + escapeAttr(url) + '" alt="Courier receipt" class="img-thumbnail mt-2" style="max-width:280px;max-height:220px;"></a>';
    }
    return '<tr><th>Courier Receipt</th><td>' + cell + '</td></tr>';
}

// Status change: dispatched opens modal, others submit form
document.querySelectorAll('.status-form').forEach(function(form) {
    var sel = form.querySelector('.status-select');
    var currentStatus = form.getAttribute('data-current-status');
    sel.addEventListener('change', function() {
        if (this.value === 'dispatched') {
            document.getElementById('dispatchOrderId').value = form.getAttribute('data-order-id');
            document.getElementById('courierService').value = '';
            document.getElementById('trackingId').value = '';
            document.getElementById('dispatchDate').value = '<?= date("Y-m-d") ?>';
            document.getElementById('dispatchRemark').value = '';
            document.getElementById('dispatchReceipt').value = '';
            document.getElementById('dispatchError').classList.add('d-none');
            $('#dispatchModal').modal('show');
            this.value = currentStatus;
            return;
        }
        form.submit();
    });
});

document.getElementById('dispatchSubmitBtn').addEventListener('click', function() {
    var form = document.getElementById('dispatchForm');
    if (!form.checkValidity()) { form.reportValidity(); return; }
    var fd = new FormData(form);
    var btn = this;
    btn.disabled = true;
    document.getElementById('dispatchError').classList.add('d-none');
    fetch(apiBase + '/dispatch-order.php', { method: 'POST', body: fd })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                $('#dispatchModal').modal('hide');
                location.reload();
            } else {
                document.getElementById('dispatchError').textContent = data.error || 'Failed to update.';
                document.getElementById('dispatchError').classList.remove('d-none');
                btn.disabled = false;
            }
        })
        .catch(function() {
            document.getElementById('dispatchError').textContent = 'Network error. Please try again.';
            document.getElementById('dispatchError').classList.remove('d-none');
            btn.disabled = false;
        });
});

<?php if (!empty($_GET['dispatch'])): ?>
$(function() { $('#dispatchModal').modal('show'); document.getElementById('dispatchOrderId').value = '<?= (int)$_GET['dispatch'] ?>'; });
<?php endif; ?>
</script>
</body>
</html>
