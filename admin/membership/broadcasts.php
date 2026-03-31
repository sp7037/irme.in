<?php
/**
 * Phase 5 — Recent email broadcast batches (membership_broadcast_batches).
 */
session_start();
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header('location:../index.php');
    exit;
}
$activeMenu = 'membership';

include __DIR__ . '/../include/config.php';

$admin_base = $isLocal ? '/irme.in/admin' : '/admin';

$rows = [];
$err = '';
if ($conn) {
    $chk = mysqli_query($conn, "SHOW TABLES LIKE 'membership_broadcast_batches'");
    if (!$chk || mysqli_num_rows($chk) === 0) {
        $err = 'Run phase4_membership_content.sql — membership_broadcast_batches missing.';
    } else {
        $r = mysqli_query($conn, 'SELECT * FROM membership_broadcast_batches ORDER BY id DESC LIMIT 80');
        if ($r) {
            while ($x = mysqli_fetch_assoc($r)) {
                $rows[] = $x;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Broadcast batches - IRME Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars($admin_base) ?>/assets/admin.css">
</head>
<body>
<?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>

<div class="main-content">
    <header class="header-section">
        <div class="container-fluid d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Broadcast batches</h5>
            <div>
                <a href="send-update.php" class="btn btn-sm btn-primary">Send bulletin</a>
                <a href="dashboard.php" class="btn btn-sm btn-outline-secondary">Summary</a>
            </div>
        </div>
    </header>
    <main class="dashboard-content">
        <div class="container-fluid">
            <?php if ($err): ?><div class="alert alert-warning"><?= htmlspecialchars($err) ?></div><?php endif; ?>
            <p class="text-muted small">Live sends only (<code>was_dry_run=0</code>). Counts: intended / sent / failed / skipped at run time.</p>
            <div class="table-responsive card">
                <table class="table table-sm table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>ID</th><th>When</th><th>Source</th><th>Update id</th><th>Audience</th><th>Dry</th>
                            <th>Intended</th><th>Sent</th><th>Failed</th><th>Skipped</th><th>Subject</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="11" class="text-muted p-4">No batches yet.</td></tr>
                    <?php else: foreach ($rows as $b): ?>
                        <tr class="<?= !empty($b['was_dry_run']) ? 'table-secondary' : '' ?>">
                            <td><?= (int) $b['id'] ?></td>
                            <td><small><?= htmlspecialchars($b['created_at']) ?></small></td>
                            <td><?= htmlspecialchars($b['source_type']) ?></td>
                            <td><?= $b['source_update_id'] ? (int) $b['source_update_id'] : '—' ?></td>
                            <td><code><?= htmlspecialchars($b['audience_key']) ?></code></td>
                            <td><?= !empty($b['was_dry_run']) ? 'yes' : 'no' ?></td>
                            <td><?= (int) $b['intended_count'] ?></td>
                            <td><?= (int) $b['sent_count'] ?></td>
                            <td><?= (int) $b['failed_count'] ?></td>
                            <td><?= (int) $b['skipped_count'] ?></td>
                            <td><small><?= htmlspecialchars($b['subject_snapshot'] ?? '') ?></small></td>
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
