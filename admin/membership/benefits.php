<?php
/**
 * Phase 4 — list membership benefits (CMS blocks for apply/renew/success pages).
 */
session_start();
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header('location:../index.php');
    exit;
}
$admin_username = $_SESSION['username'] ?? 'Admin';
$activeMenu = 'membership';

include __DIR__ . '/../include/config.php';

$admin_base = $isLocal ? '/irme.in/admin' : '/admin';
$msg = $_GET['msg'] ?? '';
$err = '';

$rows = [];
if ($conn) {
    $chk = mysqli_query($conn, "SHOW TABLES LIKE 'membership_benefits'");
    if ($chk && mysqli_num_rows($chk) > 0) {
        $r = mysqli_query($conn, 'SELECT * FROM membership_benefits ORDER BY sort_order ASC, id ASC');
        if ($r) {
            while ($x = mysqli_fetch_assoc($r)) {
                $rows[] = $x;
            }
        }
    } else {
        $err = 'Run membership/sql/phase4_membership_content.sql (and base schema) to create membership_benefits.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Membership benefits - IRME Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="<?= htmlspecialchars($admin_base) ?>/assets/admin.css">
</head>
<body>
<?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>

<div class="main-content">
    <header class="header-section">
        <div class="container-fluid d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Membership benefits</h5>
            <div>
                <a href="benefit-edit.php" class="btn btn-sm btn-primary">Add benefit</a>
                <a href="list.php" class="btn btn-sm btn-outline-secondary">Members</a>
            </div>
        </div>
    </header>
    <main class="dashboard-content">
        <div class="container-fluid">
            <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
            <?php if ($err): ?><div class="alert alert-warning"><?= htmlspecialchars($err) ?></div><?php endif; ?>

            <p class="text-muted small">Shown on apply / renew / success where <code>audience_type</code> matches. Wording must stay informational — not licensure or guaranteed outcomes.</p>

            <div class="table-responsive card">
                <table class="table table-hover mb-0">
                    <thead class="thead-light"><tr><th>ID</th><th>Title</th><th>Audience</th><th>Sort</th><th>Active</th><th></th></tr></thead>
                    <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="6" class="text-muted p-4">No rows. <a href="benefit-edit.php">Add one</a>.</td></tr>
                    <?php else: foreach ($rows as $b): ?>
                        <tr>
                            <td><?= (int) $b['id'] ?></td>
                            <td><?= htmlspecialchars($b['title']) ?></td>
                            <td><code><?= htmlspecialchars($b['audience_type'] ?? 'all') ?></code></td>
                            <td><?= (int) $b['sort_order'] ?></td>
                            <td><?= !empty($b['is_active']) ? 'Yes' : 'No' ?></td>
                            <td><a class="btn btn-sm btn-outline-primary" href="benefit-edit.php?id=<?= (int) $b['id'] ?>">Edit</a></td>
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
