<?php
/**
 * Phase 4 — create/edit membership benefit row.
 */
session_start();
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header('location:../index.php');
    exit;
}
$activeMenu = 'membership';

include __DIR__ . '/../include/config.php';
require_once __DIR__ . '/includes/admin_membership_csrf.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_benefits_helpers.php';

$admin_base = $isLocal ? '/irme.in/admin' : '/admin';
$id = (int) ($_GET['id'] ?? 0);
$error = '';
$row = [
    'slug' => '',
    'title' => '',
    'short_title' => '',
    'summary_text' => '',
    'body_html' => '',
    'icon_key' => '',
    'sort_order' => 0,
    'is_active' => 1,
    'audience_type' => 'all',
];

$audienceOptions = [
    'all' => 'Everyone (all contexts)',
    'applicant' => 'Apply page',
    'active_member' => 'Active / success / renew',
    'new_member' => 'Post-payment success',
    'renewal' => 'Renew flow',
    'book_buyer' => 'Book-buyer messaging (when fee context matches)',
];

if (!$conn) {
    $error = 'No database connection.';
} else {
    $chk = mysqli_query($conn, "SHOW TABLES LIKE 'membership_benefits'");
    if (!$chk || mysqli_num_rows($chk) === 0) {
        $error = 'Table missing — run membership SQL migrations.';
    }
}

if ($conn && $error === '' && $id > 0) {
    $r = mysqli_query($conn, "SELECT * FROM membership_benefits WHERE id=$id LIMIT 1");
    $f = $r ? mysqli_fetch_assoc($r) : null;
    if (!$f) {
        $error = 'Benefit not found.';
    } else {
        $row = array_merge($row, $f);
    }
}

if ($conn && $error === '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_membership_csrf_validate($_POST['csrf_token'] ?? '')) {
        $error = 'Security check failed. Refresh the page and try again.';
    } elseif (!empty($_POST['delete']) && $id > 0) {
        mysqli_query($conn, "DELETE FROM membership_benefits WHERE id=$id LIMIT 1");
        header('Location: benefits.php?msg=' . rawurlencode('Benefit deleted.'));
        exit;
    } else {

    $row['title'] = trim((string) ($_POST['title'] ?? ''));
    $row['slug'] = trim((string) ($_POST['slug'] ?? ''));
    if ($row['slug'] === '' && $row['title'] !== '') {
        $row['slug'] = membership_benefits_slugify($row['title']);
    }
    $row['short_title'] = trim((string) ($_POST['short_title'] ?? ''));
    $row['summary_text'] = trim((string) ($_POST['summary_text'] ?? ''));
    $row['body_html'] = (string) ($_POST['body_html'] ?? '');
    $row['icon_key'] = trim((string) ($_POST['icon_key'] ?? ''));
    $row['sort_order'] = (int) ($_POST['sort_order'] ?? 0);
    $row['is_active'] = !empty($_POST['is_active']) ? 1 : 0;
    $row['audience_type'] = trim((string) ($_POST['audience_type'] ?? 'all'));
    if (!array_key_exists($row['audience_type'], $audienceOptions)) {
        $row['audience_type'] = 'all';
    }

    if ($row['title'] === '' || $row['slug'] === '') {
        $error = 'Title and slug are required.';
    } else {
        $slugEsc = mysqli_real_escape_string($conn, $row['slug']);
        $dup = mysqli_query($conn, "SELECT id FROM membership_benefits WHERE slug='$slugEsc' AND id <> $id LIMIT 1");
        if ($dup && mysqli_fetch_row($dup)) {
            $error = 'Slug already in use. Change slug.';
        }
    }

    if ($error === '') {
        $t = mysqli_real_escape_string($conn, $row['title']);
        $st = mysqli_real_escape_string($conn, $row['short_title']);
        $sum = mysqli_real_escape_string($conn, $row['summary_text']);
        $bh = mysqli_real_escape_string($conn, $row['body_html']);
        $ik = mysqli_real_escape_string($conn, $row['icon_key']);
        $aud = mysqli_real_escape_string($conn, $row['audience_type']);
        $so = (int) $row['sort_order'];
        $ia = (int) $row['is_active'];

        if ($id <= 0) {
            mysqli_query(
                $conn,
                "INSERT INTO membership_benefits (slug, title, short_title, summary_text, body_html, icon_key, sort_order, is_active, audience_type)
                 VALUES ('$slugEsc', '$t', NULLIF('$st',''), NULLIF('$sum',''), NULLIF('$bh',''), NULLIF('$ik',''), $so, $ia, '$aud')"
            );
            $newId = (int) mysqli_insert_id($conn);
            header('Location: benefits.php?msg=' . rawurlencode('Benefit created.'));
            exit;
        }
        mysqli_query(
            $conn,
            "UPDATE membership_benefits SET slug='$slugEsc', title='$t', short_title=NULLIF('$st',''), summary_text=NULLIF('$sum',''),
             body_html=NULLIF('$bh',''), icon_key=NULLIF('$ik',''), sort_order=$so, is_active=$ia, audience_type='$aud' WHERE id=$id"
        );
        header('Location: benefits.php?msg=' . rawurlencode('Benefit saved.'));
        exit;
    }
    }
}
$adminCsrf = admin_membership_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Edit benefit - IRME Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars($admin_base) ?>/assets/admin.css">
</head>
<body>
<?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>

<div class="main-content">
    <header class="header-section">
        <div class="container-fluid d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><?= $id ? 'Edit' : 'Add' ?> benefit</h5>
            <a href="benefits.php" class="btn btn-sm btn-outline-secondary">← List</a>
        </div>
    </header>
    <main class="dashboard-content">
        <div class="container-fluid" style="max-width:900px">
            <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($adminCsrf) ?>">
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" class="form-control" required value="<?= htmlspecialchars($row['title']) ?>">
                </div>
                <div class="form-group">
                    <label>Slug (URL key, unique)</label>
                    <input type="text" name="slug" class="form-control" value="<?= htmlspecialchars($row['slug']) ?>" placeholder="auto from title if empty">
                </div>
                <div class="form-group">
                    <label>Short title (card heading)</label>
                    <input type="text" name="short_title" class="form-control" value="<?= htmlspecialchars($row['short_title'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Summary (plain text if no HTML body)</label>
                    <textarea name="summary_text" class="form-control" rows="2"><?= htmlspecialchars($row['summary_text'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label>Body HTML</label>
                    <textarea name="body_html" class="form-control font-monospace small" rows="8"><?= htmlspecialchars($row['body_html'] ?? '') ?></textarea>
                    <small class="text-muted">Allowed on site: basic tags only (p, lists, links, headings). Scripts are stripped on output.</small>
                </div>
                <div class="form-group">
                    <label>Icon (Font Awesome classes, e.g. <code>fa fa-book</code>)</label>
                    <input type="text" name="icon_key" class="form-control" value="<?= htmlspecialchars($row['icon_key'] ?? '') ?>" placeholder="fa fa-book">
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Sort order</label>
                        <input type="number" name="sort_order" class="form-control" value="<?= (int) $row['sort_order'] ?>">
                    </div>
                    <div class="form-group col-md-8">
                        <label>Audience</label>
                        <select name="audience_type" class="form-control">
                            <?php foreach ($audienceOptions as $k => $lab): ?>
                                <option value="<?= htmlspecialchars($k) ?>" <?= (($row['audience_type'] ?? 'all') === $k) ? 'selected' : '' ?>><?= htmlspecialchars($lab) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-check mb-3">
                    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="ia" <?= !empty($row['is_active']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="ia">Active</label>
                </div>
                <button type="submit" class="btn btn-primary">Save</button>
                <?php if ($id > 0): ?>
                    <button type="submit" name="delete" value="1" class="btn btn-outline-danger ml-2" onclick="return confirm('Delete this benefit?');">Delete</button>
                <?php endif; ?>
            </form>
        </div>
    </main>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.bundle.min.js"></script>
<script src="<?= htmlspecialchars($admin_base) ?>/assets/admin.js"></script>
</body>
</html>
