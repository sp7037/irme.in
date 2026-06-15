<?php
/**
 * Phase 5 — Lightweight membership metrics for daily ops.
 */
session_start();
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header('location:../index.php');
    exit;
}
$activeMenu = 'membership';

include __DIR__ . '/../include/config.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_constants.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_stale_dupes.php';

$admin_base = $isLocal ? '/irme.in/admin' : '/admin';

$secWarnings = membership_security_environment_warnings(empty($isLocal));

$metrics = [];
$tblM = $conn ? mysqli_query($conn, "SHOW TABLES LIKE 'memberships'") : null;
if ($tblM && mysqli_num_rows($tblM) > 0) {
    $one = static function ($conn, string $sql): int {
        $r = mysqli_query($conn, $sql);
        if (!$r) {
            return 0;
        }
        $row = mysqli_fetch_row($r);
        return (int) ($row[0] ?? 0);
    };
    $staleFrag = membership_sql_stale_pending_fragment('m');
    $metrics = [
        'total' => $one($conn, 'SELECT COUNT(*) FROM memberships'),
        'annual' => $one($conn, "SELECT COUNT(*) FROM memberships WHERE COALESCE(NULLIF(TRIM(membership_plan),''),'annual')='annual'"),
        'legacy' => $one($conn, "SELECT COUNT(*) FROM memberships WHERE membership_plan='legacy_5_year'"),
        'active' => $one($conn, "SELECT COUNT(*) FROM memberships WHERE membership_status='active' AND payment_status='paid' AND application_status='approved' AND (valid_until IS NULL OR valid_until >= CURDATE())"),
        'expired' => $one($conn, 'SELECT COUNT(*) FROM memberships WHERE valid_until IS NOT NULL AND valid_until < CURDATE() AND payment_status=\'paid\''),
        'bulletin' => $one($conn, "SELECT COUNT(*) FROM memberships WHERE COALESCE(bulletin_opt_in,1)=1"),
        // Pay-before-approve flow: new rows are application_status=submitted until Razorpay succeeds (then approved+paid).
        // Align with list.php filter=pending_payment (NULL-safe for legacy rows)
        'pending_pay' => $one($conn, "SELECT COUNT(*) FROM memberships WHERE payment_status IN ('unpaid','pending','failed','authorized') AND COALESCE(NULLIF(TRIM(membership_status),''),'pending') <> 'cancelled' AND COALESCE(NULLIF(TRIM(application_status),''),'draft') <> 'rejected'"),
        'renewed' => $one($conn, 'SELECT COUNT(*) FROM memberships m WHERE EXISTS (SELECT 1 FROM membership_renewals r WHERE r.membership_id = m.id)'),
        'book_buyers' => $one($conn, "SELECT COUNT(*) FROM memberships WHERE fee_type='discounted' AND payment_status='paid'"),
        'certs' => $one($conn, "SELECT COUNT(*) FROM memberships WHERE certificate_path IS NOT NULL AND TRIM(certificate_path) <> ''"),
        'exp30' => $one($conn, "SELECT COUNT(*) FROM memberships WHERE payment_status='paid' AND application_status='approved' AND valid_until IS NOT NULL AND valid_until >= CURDATE() AND DATEDIFF(valid_until, CURDATE()) BETWEEN 0 AND 30"),
        'stale_unpaid' => $one($conn, "SELECT COUNT(*) FROM memberships m WHERE $staleFrag"),
        'dup_suspect' => $one($conn, 'SELECT COUNT(*) FROM memberships m WHERE ' . membership_sql_duplicate_suspicion_fragment('m')),
    ];
}

$bulletins = 0;
$batches = 0;
if ($conn) {
    $tu = mysqli_query($conn, "SHOW TABLES LIKE 'membership_updates'");
    if ($tu && mysqli_num_rows($tu) > 0) {
        $r = mysqli_query($conn, "SELECT COUNT(*) FROM membership_updates WHERE status='published'");
        if ($r) {
            $bulletins = (int) (mysqli_fetch_row($r)[0] ?? 0);
        }
    }
    $tb = mysqli_query($conn, "SHOW TABLES LIKE 'membership_broadcast_batches'");
    if ($tb && mysqli_num_rows($tb) > 0) {
        $r = mysqli_query($conn, 'SELECT COUNT(*) FROM membership_broadcast_batches WHERE was_dry_run=0');
        if ($r) {
            $batches = (int) (mysqli_fetch_row($r)[0] ?? 0);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Membership summary - IRME Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars($admin_base) ?>/assets/admin.css">
</head>
<body>
<?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>

<div class="main-content">
    <header class="header-section">
        <div class="container-fluid d-flex justify-content-between align-items-center flex-wrap" style="gap:8px">
            <h5 class="mb-0">Membership summary</h5>
            <div>
                <a href="list.php" class="btn btn-sm btn-primary">Member list</a>
                <a href="add_offline_member.php" class="btn btn-sm btn-success">Add member (offline)</a>
                <a href="broadcasts.php" class="btn btn-sm btn-outline-secondary">Broadcasts</a>
                <a href="cleanup-stale.php" class="btn btn-sm btn-outline-secondary">Stale cleanup</a>
            </div>
        </div>
    </header>
    <main class="dashboard-content">
        <div class="container-fluid">
            <?php foreach ($secWarnings as $w): ?>
                <div class="alert alert-warning small"><?= htmlspecialchars($w) ?></div>
            <?php endforeach; ?>

            <div class="row">
                <?php
                $cards = [
                    ['Total Members', $metrics['total'] ?? 0],
                    ['Annual Members', $metrics['annual'] ?? 0],
                    ['Legacy 5-Year Members', $metrics['legacy'] ?? 0],
                    ['Active Members', $metrics['active'] ?? 0],
                    ['Expired Members', $metrics['expired'] ?? 0],
                    ['Members eligible for bulletin', $metrics['bulletin'] ?? 0],
                    ['Pending payment', $metrics['pending_pay'] ?? 0],
                    ['Stale unpaid (≥' . membership_stale_pending_days() . 'd)', $metrics['stale_unpaid'] ?? 0],
                    ['Duplicate suspicion', $metrics['dup_suspect'] ?? 0],
                    ['Renewed (ever)', $metrics['renewed'] ?? 0],
                    ['Paid book-buyer fee', $metrics['book_buyers'] ?? 0],
                    ['Cert file on disk', $metrics['certs'] ?? 0],
                    ['Expiring ≤30d', $metrics['exp30'] ?? 0],
                    ['Published bulletins', $bulletins],
                    ['Live broadcast batches', $batches],
                ];
                foreach ($cards as $c):
                ?>
                <div class="col-md-4 mb-3">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body py-3">
                            <div class="text-muted small"><?= htmlspecialchars($c[0]) ?></div>
                            <div class="h4 mb-0"><?= (int) $c[1] ?></div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="alert alert-info small">
                Legacy 5-year members are imported historical students. Their certificate is issued only on renewal, not during legacy period import.
            </div>
        </div>
    </main>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.bundle.min.js"></script>
<script src="<?= htmlspecialchars($admin_base) ?>/assets/admin.js"></script>
</body>
</html>
