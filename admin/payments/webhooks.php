<?php
/**
 * Admin: Razorpay webhooks – one row per order, expand to see events, delete old, search by Order No.
 */
session_start();
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header('Location: ../index.php');
    exit;
}
$admin_username = $_SESSION['username'] ?? 'Admin';
$activeMenu = 'shop';

include __DIR__ . '/../include/config.php';

$admin_base = (stripos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false || stripos($_SERVER['HTTP_HOST'] ?? '', '127.0.0.1') !== false) ? '/irme.in/admin' : '/admin';
$groups = [];
$tableExists = true;
$totalGroups = 0;
$perPage = 20;
$page = max(1, (int)($_GET['page'] ?? 1));
$filterEvent = $_GET['event'] ?? 'success';
$filterDays = $_GET['days'] ?? 'all';
$filterOrderNo = trim($_GET['order_no'] ?? '');

// Delete webhooks (POST)
if ($conn && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_older_than'])) {
    $val = $_POST['delete_older_than'];
    $deleted = 0;
    if ($val === 'all') {
        $deleted = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM razorpay_webhook_events"))[0] ?? 0;
        if ($deleted > 0) {
            mysqli_query($conn, "DELETE FROM razorpay_webhook_events");
        }
    } else {
        $days = (int)$val;
        if (in_array($days, [1, 7, 30, 60, 90, 180], true)) {
            mysqli_query($conn, "DELETE FROM razorpay_webhook_events WHERE received_at < DATE_SUB(NOW(), INTERVAL $days DAY)");
            $deleted = mysqli_affected_rows($conn);
        }
    }
    $q = array_filter(['event' => $filterEvent !== 'success' ? $filterEvent : null, 'days' => $filterDays !== 'all' ? $filterDays : null, 'order_no' => $filterOrderNo !== '' ? $filterOrderNo : null, 'page' => $page > 1 ? $page : null]);
    header('Location: webhooks.php?' . http_build_query($q) . '&deleted=' . $deleted);
    exit;
}

if ($conn) {
    $where = ['1=1'];
    if ($filterDays === '7') {
        $where[] = "w.received_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    } elseif ($filterDays === '30') {
        $where[] = "w.received_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
    }
    if ($filterEvent === 'success') {
        $where[] = "w.event_name IN ('order.paid', 'payment.captured')";
    } elseif ($filterEvent === 'failed') {
        $where[] = "w.event_name = 'payment.failed'";
    } elseif ($filterEvent === 'authorized') {
        $where[] = "w.event_name = 'payment.authorized'";
    } elseif ($filterEvent === 'refund') {
        $where[] = "w.event_name LIKE 'refund.%'";
    }
    if ($filterOrderNo !== '') {
        $orderNoEsc = mysqli_real_escape_string($conn, $filterOrderNo);
        $where[] = "(o.order_number LIKE '%$orderNoEsc%' OR w.payment_id LIKE '%$orderNoEsc%')";
    }
    $whereSql = implode(' AND ', $where);

    $tableCheck = @mysqli_query($conn, "SELECT 1 FROM razorpay_webhook_events LIMIT 1");
    if ($tableCheck === false && mysqli_errno($conn) === 1146) {
        $tableExists = false;
    } else {
        $r = mysqli_query($conn, "SELECT w.*, o.order_number FROM razorpay_webhook_events w LEFT JOIN shop_orders o ON o.id = w.order_id WHERE $whereSql ORDER BY w.received_at DESC LIMIT 2000");
        $allEvents = [];
        if ($r) {
            while ($row = mysqli_fetch_assoc($r)) {
                $allEvents[] = $row;
            }
        }
        // Group by order (order_id if set, else payment_id)
        $groupMap = [];
        foreach ($allEvents as $e) {
            $key = !empty($e['order_id']) ? 'o_' . (int)$e['order_id'] : 'p_' . ($e['payment_id'] ?? 'unknown');
            if (!isset($groupMap[$key])) {
                $groupMap[$key] = [
                    'order_id'   => $e['order_id'] ? (int)$e['order_id'] : null,
                    'order_number' => $e['order_number'] ?? '–',
                    'payment_id' => $e['payment_id'] ?? '–',
                    'last_at'    => $e['received_at'],
                    'events'     => []
                ];
            }
            $groupMap[$key]['events'][] = $e;
            if (strtotime($e['received_at']) > strtotime($groupMap[$key]['last_at'])) {
                $groupMap[$key]['last_at'] = $e['received_at'];
            }
        }
        $groups = array_values($groupMap);
        usort($groups, function ($a, $b) { return strcmp($b['last_at'], $a['last_at']); });
        $totalGroups = count($groups);
        $totalPages = $totalGroups ? (int)ceil($totalGroups / $perPage) : 1;
        $page = min($page, max(1, $totalPages));
        $groups = array_slice($groups, ($page - 1) * $perPage, $perPage);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Razorpay Webhooks - IRME Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="<?= $admin_base ?>/assets/admin.css">
    <style>
        .webhook-row { cursor: pointer; }
        .webhook-row:hover { background-color: #f8f9fa !important; }
        .webhook-detail { display: none; background: #f8f9fa; }
        .webhook-detail table { margin: 0; font-size: 0.9rem; }
        .webhook-detail td, .webhook-detail th { padding: 0.35rem 0.5rem; }
        .expand-icon { transition: transform 0.2s; }
        .webhook-row.expanded .expand-icon { transform: rotate(90deg); }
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
                        <h5>Razorpay Webhooks</h5>
                        <p>One row per order – click to see events</p>
                    </div>
                </div>
                <div class="d-flex align-items-center" style="gap:12px;">
                    <a href="<?= $admin_base ?>/shop/orders.php" class="btn btn-outline-primary btn-sm">Shop Orders</a>
                    <a href="<?= $admin_base ?>/dashboard.php" class="btn btn-outline-secondary btn-sm">Dashboard</a>
                </div>
            </div>
        </div>
    </header>

    <main class="dashboard-content">
        <div class="container-fluid">
            <?php if (isset($_GET['deleted'])): $d = (int)$_GET['deleted']; ?>
            <div class="alert alert-<?= $d > 0 ? 'success' : 'info' ?> alert-dismissible">
                <?php if ($d > 0): ?>Deleted <?= $d ?> webhook event(s).<?php else: ?>No events were deleted. (All events are within the selected period, or the table is empty.)<?php endif; ?>
                <button type="button" class="close" data-dismiss="alert">&times;</button>
            </div>
            <?php endif; ?>
            <?php if (!$tableExists): ?>
            <div class="alert alert-warning">
                <strong>Table not found.</strong> Run the Razorpay webhook migration first: <code>/shop/migrate-razorpay-webhook.php</code>
            </div>
            <?php else: ?>
            <div class="card mb-3">
                <div class="card-body py-2">
                    <form method="get" class="form-inline flex-wrap align-items-center" style="gap:10px;">
                        <label class="mb-0">Order No. / Payment ID:</label>
                        <input type="text" name="order_no" class="form-control form-control-sm" placeholder="e.g. IRME-20260210-A4C8EF" value="<?= htmlspecialchars($filterOrderNo) ?>" style="width:180px;">
                        <label class="mb-0 ml-1">Event:</label>
                        <select name="event" class="form-control form-control-sm" style="width:auto;">
                            <option value="success" <?= $filterEvent === 'success' ? 'selected' : '' ?>>Payment success</option>
                            <option value="failed" <?= $filterEvent === 'failed' ? 'selected' : '' ?>>payment.failed</option>
                            <option value="authorized" <?= $filterEvent === 'authorized' ? 'selected' : '' ?>>payment.authorized</option>
                            <option value="refund" <?= $filterEvent === 'refund' ? 'selected' : '' ?>>Refund (refund.*)</option>
                            <option value="all" <?= $filterEvent === 'all' ? 'selected' : '' ?>>All events</option>
                        </select>
                        <label class="mb-0 ml-1">Period:</label>
                        <select name="days" class="form-control form-control-sm" style="width:auto;">
                            <option value="all" <?= $filterDays === 'all' ? 'selected' : '' ?>>All time</option>
                            <option value="7" <?= $filterDays === '7' ? 'selected' : '' ?>>Last 7 days</option>
                            <option value="30" <?= $filterDays === '30' ? 'selected' : '' ?>>Last 30 days</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-primary">Apply</button>
                    </form>
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-body py-2">
                    <form method="post" class="form-inline align-items-center" id="deleteForm">
                        <label class="mb-0 mr-2">Delete events older than:</label>
                        <select name="delete_older_than" class="form-control form-control-sm" style="width:auto;" id="deleteSelect">
                            <option value="1">1 day</option>
                            <option value="7">7 days</option>
                            <option value="30">30 days</option>
                            <option value="60">60 days</option>
                            <option value="90">90 days</option>
                            <option value="180">180 days</option>
                            <option value="all">All events</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-danger ml-2">Delete</button>
                    </form>
                    <small class="text-muted">Older events are removed from the table. “All events” clears the whole log.</small>
                </div>
            </div>
            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width:36px;"></th>
                                    <th>#</th>
                                    <th>Order No.</th>
                                    <th>Payment ID</th>
                                    <th>Last event</th>
                                    <th>Events</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if (empty($groups)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">No orders match the filter.</td></tr>
                                <?php
                                else:
                                    $i = ($page - 1) * $perPage + 1;
                                    foreach ($groups as $g):
                                        $orderNo = $g['order_number'] !== '–' ? htmlspecialchars($g['order_number']) : '–';
                                        $payId = $g['payment_id'] !== '–' ? htmlspecialchars(substr($g['payment_id'], 0, 22)) . '…' : '–';
                                        $rowId = 'grp-' . $i;
                                ?>
                                <tr class="webhook-row" data-row="<?= $rowId ?>" onclick="toggleDetail('<?= $rowId ?>')">
                                    <td><i class="fas fa-chevron-right expand-icon text-muted"></i></td>
                                    <td><?= $i++ ?></td>
                                    <td><strong><?= $orderNo ?></strong></td>
                                    <td><code class="small"><?= $payId ?></code></td>
                                    <td><?= htmlspecialchars($g['last_at']) ?></td>
                                    <td><span class="badge badge-secondary"><?= count($g['events']) ?> event(s)</span></td>
                                </tr>
                                <tr id="<?= $rowId ?>" class="webhook-detail">
                                    <td colspan="6" class="p-3">
                                        <table class="table table-sm table-bordered bg-white mb-0">
                                            <thead><tr><th>Event ID</th><th>Event</th><th>Received at</th><th>Processed</th></tr></thead>
                                            <tbody>
                                                <?php foreach ($g['events'] as $e): ?>
                                                <tr>
                                                    <td><code class="small"><?= htmlspecialchars(substr($e['event_id'], 0, 28)) ?>…</code></td>
                                                    <td><span class="badge badge-info"><?= htmlspecialchars($e['event_name']) ?></span></td>
                                                    <td><?= htmlspecialchars($e['received_at']) ?></td>
                                                    <td><span class="badge badge-<?= $e['processed'] ? 'success' : 'secondary' ?>"><?= $e['processed'] ? 'Yes' : 'No' ?></span></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php if ($totalGroups > $perPage): ?>
                <div class="card-footer d-flex justify-content-between align-items-center">
                    <span class="text-muted">Showing <?= count($groups) ?> of <?= $totalGroups ?> order(s)</span>
                    <nav>
                        <ul class="pagination pagination-sm mb-0">
                            <?php
                            $qs = array_filter(['event' => $filterEvent !== 'success' ? $filterEvent : null, 'days' => $filterDays !== 'all' ? $filterDays : null, 'order_no' => $filterOrderNo !== '' ? $filterOrderNo : null]);
                            if ($page > 1): ?>
                            <li class="page-item"><a class="page-link" href="?<?= http_build_query($qs + ['page' => $page - 1]) ?>">Prev</a></li>
                            <?php endif;
                            for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                            <li class="page-item <?= $p === $page ? 'active' : '' ?>"><a class="page-link" href="?<?= http_build_query($qs + ['page' => $p]) ?>"><?= $p ?></a></li>
                            <?php endfor;
                            if ($page < $totalPages): ?>
                            <li class="page-item"><a class="page-link" href="?<?= http_build_query($qs + ['page' => $page + 1]) ?>">Next</a></li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
                <?php endif; ?>
            </div>
            <?php
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? '';
            $isLocal = (stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false);
            $webhookPath = $isLocal ? '/irme.in/razorpay/webhook.php' : '/razorpay/webhook.php';
            $webhookUrl = $scheme . '://' . $host . $webhookPath;
            ?>
            <p class="text-muted small mt-2">Click a row to expand and see all webhook events for that order. Search by Order No. or Payment ID. Webhook URL: <code><?= htmlspecialchars($webhookUrl) ?></code></p>
            <?php endif; ?>
        </div>
    </main>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.bundle.min.js"></script>
<script>
function toggleDetail(rowId) {
    var row = document.querySelector('.webhook-row[data-row="' + rowId + '"]');
    var detail = document.getElementById(rowId);
    if (!row || !detail) return;
    var isHidden = detail.style.display === 'none' || !detail.style.display;
    detail.style.display = isHidden ? 'table-row' : 'none';
    row.classList.toggle('expanded', isHidden);
}
document.getElementById('deleteForm').addEventListener('submit', function(e) {
    var v = document.getElementById('deleteSelect').value;
    if (v === 'all' && !confirm('Delete ALL webhook events? This cannot be undone.')) e.preventDefault();
    else if (v !== 'all' && !confirm('Delete events older than ' + (v === '1' ? '1 day' : v + ' days') + '? This cannot be undone.')) e.preventDefault();
});
</script>
</body>
</html>
