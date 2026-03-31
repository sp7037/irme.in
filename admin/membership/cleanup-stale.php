<?php
/**
 * Phase 5 — List stale unpaid memberships and cancel them one-by-one (never touches paid rows).
 */
session_start();
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header('location:../index.php');
    exit;
}
$activeMenu = 'membership';

include __DIR__ . '/../include/config.php';
require_once __DIR__ . '/includes/admin_membership_csrf.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_stale_dupes.php';

$admin_base = $isLocal ? '/irme.in/admin' : '/admin';
$msg = $_GET['msg'] ?? '';
$error = '';

if ($conn && $_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['archive_id'])) {
    if (!admin_membership_csrf_validate($_POST['csrf_token'] ?? '')) {
        $error = 'Security check failed. Refresh and try again.';
    } else {
        $mid = (int) $_POST['archive_id'];
        if (membership_admin_mark_stale_cancelled($conn, $mid, (int) ($_SESSION['aid'] ?? 0))) {
            header('Location: cleanup-stale.php?msg=' . rawurlencode('Archived membership #' . $mid));
            exit;
        }
        $error = 'Could not archive — not stale unpaid or already final.';
    }
}

$adminCsrf = admin_membership_csrf_token();

$rows = [];
if ($conn) {
    $frag = membership_sql_stale_pending_fragment('m');
    $r = mysqli_query(
        $conn,
        "SELECT m.id, m.membership_no, m.full_name, m.email, m.payment_status, m.created_at
         FROM memberships m WHERE $frag ORDER BY m.created_at ASC LIMIT 100"
    );
    if ($r) {
        while ($x = mysqli_fetch_assoc($r)) {
            $rows[] = $x;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Stale unpaid cleanup - IRME Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars($admin_base) ?>/assets/admin.css">
</head>
<body>
<?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>

<div class="main-content">
    <header class="header-section">
        <div class="container-fluid d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Stale unpaid cleanup</h5>
            <a href="list.php?filter=stale_pending" class="btn btn-sm btn-outline-secondary">List filter</a>
        </div>
    </header>
    <main class="dashboard-content">
        <div class="container-fluid">
            <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

            <p class="text-muted small">
                Rows listed: unpaid/pending/failed payment, not cancelled, created over <strong><?= (int) membership_stale_pending_days() ?></strong> days ago.
                <strong>Archive</strong> sets status cancelled and application rejected — use for abandoned checkouts only.
            </p>

            <div class="table-responsive card">
                <table class="table table-sm mb-0">
                    <thead class="thead-light"><tr><th>ID</th><th>No.</th><th>Name</th><th>Email</th><th>Pay</th><th>Created</th><th></th></tr></thead>
                    <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="7" class="text-muted p-4">No stale rows.</td></tr>
                    <?php else: foreach ($rows as $r): ?>
                        <tr>
                            <td><?= (int) $r['id'] ?></td>
                            <td><code><?= htmlspecialchars($r['membership_no']) ?></code></td>
                            <td><?= htmlspecialchars($r['full_name']) ?></td>
                            <td><small><?= htmlspecialchars($r['email']) ?></small></td>
                            <td><?= htmlspecialchars($r['payment_status']) ?></td>
                            <td><small><?= htmlspecialchars($r['created_at']) ?></small></td>
                            <td>
                                <form method="post" class="d-inline" onsubmit="return confirm('Cancel this stale record?');">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($adminCsrf) ?>">
                                    <input type="hidden" name="archive_id" value="<?= (int) $r['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Archive</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.bundle.min.js"></script>
<script src="<?= htmlspecialchars($admin_base) ?>/assets/admin.js"></script>
</body>
</html>
