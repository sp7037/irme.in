<?php
/**
 * Phase 4 — list professional / educational bulletins for members.
 */
session_start();
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header('location:../index.php');
    exit;
}
$activeMenu = 'membership';

include __DIR__ . '/../include/config.php';

$admin_base = $isLocal ? '/irme.in/admin' : '/admin';
$fcat = $_GET['category'] ?? '';
$fstat = $_GET['status'] ?? '';

$where = '1=1';
if ($conn && $fcat !== '' && preg_match('/^[a-z_]+$/', $fcat)) {
    $where .= " AND category='" . mysqli_real_escape_string($conn, $fcat) . "'";
}
if ($conn && ($fstat === 'published' || $fstat === 'draft')) {
    $where .= " AND status='" . mysqli_real_escape_string($conn, $fstat) . "'";
}

$rows = [];
$err = '';
if ($conn) {
    $chk = mysqli_query($conn, "SHOW TABLES LIKE 'membership_updates'");
    if ($chk && mysqli_num_rows($chk) > 0) {
        $r = mysqli_query($conn, "SELECT * FROM membership_updates WHERE $where ORDER BY updated_at DESC, id DESC LIMIT 200");
        if ($r) {
            while ($x = mysqli_fetch_assoc($r)) {
                $rows[] = $x;
            }
        }
    } else {
        $err = 'Run membership/sql/phase4_membership_content.sql to create membership_updates.';
    }
}

$cats = ['medicine_updates', 'seasonal_disease', 'council_notice', 'telemedicine', 'practice_support', 'general'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Membership updates - IRME Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars($admin_base) ?>/assets/admin.css">
</head>
<body>
<?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>

<div class="main-content">
    <header class="header-section">
        <div class="container-fluid d-flex justify-content-between align-items-center flex-wrap" style="gap:8px">
            <h5 class="mb-0">Member bulletins</h5>
            <div>
                <a href="update-edit.php" class="btn btn-sm btn-primary">New update</a>
                <a href="send-update.php" class="btn btn-sm btn-success">Send to audience</a>
                <a href="list.php" class="btn btn-sm btn-outline-secondary">Members</a>
            </div>
        </div>
    </header>
    <main class="dashboard-content">
        <div class="container-fluid">
            <?php if (!empty($_GET['msg'])): ?><div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div><?php endif; ?>
            <?php if ($err): ?><div class="alert alert-warning"><?= htmlspecialchars($err) ?></div><?php endif; ?>

            <form method="get" class="form-inline mb-3">
                <select name="category" class="form-control form-control-sm mr-2">
                    <option value="">All categories</option>
                    <?php foreach ($cats as $c): ?>
                        <option value="<?= htmlspecialchars($c) ?>" <?= $fcat === $c ? 'selected' : '' ?>><?= htmlspecialchars(str_replace('_', ' ', $c)) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="status" class="form-control form-control-sm mr-2">
                    <option value="">All statuses</option>
                    <option value="draft" <?= $fstat === 'draft' ? 'selected' : '' ?>>Draft</option>
                    <option value="published" <?= $fstat === 'published' ? 'selected' : '' ?>>Published</option>
                </select>
                <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
            </form>

            <div class="table-responsive card">
                <table class="table table-sm table-hover mb-0">
                    <thead class="thead-light">
                        <tr><th>ID</th><th>Title</th><th>Category</th><th>Access</th><th>Status</th><th>Published</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="7" class="text-muted p-4">No rows.</td></tr>
                    <?php else: foreach ($rows as $u): ?>
                        <tr>
                            <td><?= (int) $u['id'] ?></td>
                            <td><?= htmlspecialchars($u['title']) ?></td>
                            <td><?= htmlspecialchars(str_replace('_', ' ', $u['category'])) ?></td>
                            <td><small><?= htmlspecialchars(str_replace('_', ' ', $u['access_level'])) ?></small></td>
                            <td><?= htmlspecialchars($u['status']) ?></td>
                            <td><small><?= $u['published_at'] ? htmlspecialchars($u['published_at']) : '—' ?></small></td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary" href="update-edit.php?id=<?= (int) $u['id'] ?>">Edit</a>
                                <a class="btn btn-sm btn-outline-secondary" target="_blank" href="update-preview.php?id=<?= (int) $u['id'] ?>">Preview</a>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <p class="small text-muted mt-3">
                <strong>WhatsApp:</strong> optional <code>whatsapp_text</code> is stored for future API integration. Shop orders use manual <code>wa.me</code> links only — no Business API in this project yet.
            </p>
        </div>
    </main>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.bundle.min.js"></script>
<script src="<?= htmlspecialchars($admin_base) ?>/assets/admin.js"></script>
</body>
</html>
