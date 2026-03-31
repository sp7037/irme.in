<?php
/**
 * Phase 4 — create/edit member bulletin (membership_updates).
 */
session_start();
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header('location:../index.php');
    exit;
}
$activeMenu = 'membership';

include __DIR__ . '/../include/config.php';
require_once __DIR__ . '/includes/admin_membership_csrf.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_updates_helpers.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_path_security.php';

$admin_base = $isLocal ? '/irme.in/admin' : '/admin';
$id = (int) ($_GET['id'] ?? 0);
$error = '';

$row = [
    'title' => '',
    'slug' => '',
    'summary' => '',
    'content_html' => '',
    'category' => 'general',
    'status' => 'draft',
    'access_level' => 'all_paid_members',
    'published_at' => '',
    'email_subject_override' => '',
    'whatsapp_text' => '',
    'attachment_path' => '',
];

$cats = ['medicine_updates', 'seasonal_disease', 'council_notice', 'telemedicine', 'practice_support', 'general'];
$access = ['public_teaser', 'active_members', 'expiring_members', 'expired_members', 'all_paid_members', 'book_buyers_only'];

if (!$conn) {
    $error = 'No database.';
} else {
    $chk = mysqli_query($conn, "SHOW TABLES LIKE 'membership_updates'");
    if (!$chk || mysqli_num_rows($chk) === 0) {
        $error = 'Run phase4_membership_content.sql first.';
    }
}

if ($conn && $error === '' && $id > 0) {
    $r = mysqli_query($conn, "SELECT * FROM membership_updates WHERE id=$id LIMIT 1");
    $f = $r ? mysqli_fetch_assoc($r) : null;
    if (!$f) {
        $error = 'Update not found.';
    } else {
        $row = array_merge($row, $f);
    }
}

if ($conn && $error === '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_membership_csrf_validate($_POST['csrf_token'] ?? '')) {
        $error = 'Security check failed. Refresh the page and try again.';
    } elseif (!empty($_POST['delete']) && $id > 0) {
        mysqli_query($conn, "DELETE FROM membership_updates WHERE id=$id LIMIT 1");
        header('Location: updates.php?msg=' . rawurlencode('Update deleted.'));
        exit;
    } else {

    $row['title'] = trim((string) ($_POST['title'] ?? ''));
    $row['slug'] = trim((string) ($_POST['slug'] ?? ''));
    if ($row['slug'] === '' && $row['title'] !== '') {
        $row['slug'] = membership_updates_slugify($row['title']);
    }
    $row['summary'] = trim((string) ($_POST['summary'] ?? ''));
    $row['content_html'] = (string) ($_POST['content_html'] ?? '');
    $row['category'] = (string) ($_POST['category'] ?? 'general');
    $row['access_level'] = (string) ($_POST['access_level'] ?? 'all_paid_members');
    $row['email_subject_override'] = trim((string) ($_POST['email_subject_override'] ?? ''));
    $row['whatsapp_text'] = trim((string) ($_POST['whatsapp_text'] ?? ''));
    $row['attachment_path'] = trim((string) ($_POST['attachment_path'] ?? ''));
    if ($row['attachment_path'] !== '' && !membership_is_safe_relative_content_path($row['attachment_path'])) {
        $error = 'Attachment path must be a safe relative path under membership/uploads/.';
    }

    if (!in_array($row['category'], $cats, true)) {
        $row['category'] = 'general';
    }
    if (!in_array($row['access_level'], $access, true)) {
        $row['access_level'] = 'all_paid_members';
    }

    $publish = !empty($_POST['publish_now']);
    $row['status'] = $publish ? 'published' : (trim((string) ($_POST['status'] ?? 'draft')) === 'published' ? 'published' : 'draft');
    if ($publish && empty($row['published_at'])) {
        $row['published_at'] = date('Y-m-d H:i:s');
    } elseif (!empty($_POST['published_at'])) {
        $row['published_at'] = trim((string) $_POST['published_at']);
    }

    if ($row['title'] === '' || $row['slug'] === '') {
        $error = 'Title and slug required.';
    } else {
        $slugEsc = mysqli_real_escape_string($conn, $row['slug']);
        $dup = mysqli_query($conn, "SELECT id FROM membership_updates WHERE slug='$slugEsc' AND id <> $id LIMIT 1");
        if ($dup && mysqli_fetch_row($dup)) {
            $error = 'Slug already used.';
        }
    }

    if ($error === '') {
        $t = mysqli_real_escape_string($conn, $row['title']);
        $su = mysqli_real_escape_string($conn, $row['summary']);
        $ch = mysqli_real_escape_string($conn, $row['content_html']);
        $cat = mysqli_real_escape_string($conn, $row['category']);
        $al = mysqli_real_escape_string($conn, $row['access_level']);
        $st = mysqli_real_escape_string($conn, $row['status']);
        $eso = mysqli_real_escape_string($conn, $row['email_subject_override']);
        $wa = mysqli_real_escape_string($conn, $row['whatsapp_text']);
        $ap = mysqli_real_escape_string($conn, $row['attachment_path']);
        $pub = $row['published_at'] !== '' && $row['published_at'] !== null
            ? "'" . mysqli_real_escape_string($conn, $row['published_at']) . "'" : 'NULL';

        if ($id <= 0) {
            mysqli_query(
                $conn,
                "INSERT INTO membership_updates (title, slug, summary, content_html, category, status, access_level, published_at, email_subject_override, whatsapp_text, attachment_path)
                 VALUES ('$t', '$slugEsc', NULLIF('$su',''), NULLIF('$ch',''), '$cat', '$st', '$al', $pub, NULLIF('$eso',''), NULLIF('$wa',''), NULLIF('$ap',''))"
            );
            header('Location: updates.php?msg=' . rawurlencode('Update created.'));
            exit;
        }
        mysqli_query(
            $conn,
            "UPDATE membership_updates SET title='$t', slug='$slugEsc', summary=NULLIF('$su',''), content_html=NULLIF('$ch',''),
             category='$cat', status='$st', access_level='$al', published_at=$pub,
             email_subject_override=NULLIF('$eso',''), whatsapp_text=NULLIF('$wa',''), attachment_path=NULLIF('$ap','') WHERE id=$id"
        );
        header('Location: updates.php?msg=' . rawurlencode('Update saved.'));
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
    <title>Edit bulletin - IRME Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars($admin_base) ?>/assets/admin.css">
</head>
<body>
<?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>

<div class="main-content">
    <header class="header-section">
        <div class="container-fluid d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><?= $id ? 'Edit' : 'New' ?> bulletin</h5>
            <div>
                <?php if ($id): ?>
                    <a class="btn btn-sm btn-outline-secondary" target="_blank" href="update-preview.php?id=<?= (int) $id ?>">Preview</a>
                <?php endif; ?>
                <a href="updates.php" class="btn btn-sm btn-outline-secondary">← List</a>
            </div>
        </div>
    </header>
    <main class="dashboard-content">
        <div class="container-fluid" style="max-width:960px">
            <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

            <div class="alert alert-info small">
                Use <strong>informational</strong> language: educational support, awareness, council notices — not guaranteed treatment outcomes or statutory authority.
                <code>whatsapp_text</code> is for a future gateway; admins can copy/paste to WhatsApp manually until then.
            </div>

            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($adminCsrf) ?>">
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" class="form-control" required value="<?= htmlspecialchars($row['title']) ?>">
                </div>
                <div class="form-group">
                    <label>Slug</label>
                    <input type="text" name="slug" class="form-control" value="<?= htmlspecialchars($row['slug']) ?>">
                </div>
                <div class="form-group">
                    <label>Summary (plain teaser)</label>
                    <textarea name="summary" class="form-control" rows="3"><?= htmlspecialchars($row['summary'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label>Content HTML</label>
                    <textarea name="content_html" class="form-control font-monospace small" rows="14"><?= htmlspecialchars($row['content_html'] ?? '') ?></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label>Category</label>
                        <select name="category" class="form-control">
                            <?php foreach ($cats as $c): ?>
                                <option value="<?= htmlspecialchars($c) ?>" <?= ($row['category'] ?? '') === $c ? 'selected' : '' ?>><?= htmlspecialchars(str_replace('_', ' ', $c)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label>Web access (member portal)</label>
                        <select name="access_level" class="form-control">
                            <?php foreach ($access as $a): ?>
                                <option value="<?= htmlspecialchars($a) ?>" <?= ($row['access_level'] ?? '') === $a ? 'selected' : '' ?>><?= htmlspecialchars(str_replace('_', ' ', $a)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="draft" <?= ($row['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
                            <option value="published" <?= ($row['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option>
                        </select>
                    </div>
                    <div class="form-group col-md-8">
                        <label>Published at (optional)</label>
                        <input type="text" name="published_at" class="form-control" value="<?= htmlspecialchars($row['published_at'] ?? '') ?>" placeholder="YYYY-MM-DD HH:MM:SS">
                    </div>
                </div>
                <div class="form-group">
                    <label>Email subject override (optional)</label>
                    <input type="text" name="email_subject_override" class="form-control" value="<?= htmlspecialchars($row['email_subject_override'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>WhatsApp short text (future / manual copy)</label>
                    <textarea name="whatsapp_text" class="form-control" rows="3"><?= htmlspecialchars($row['whatsapp_text'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label>Attachment path (placeholder)</label>
                    <input type="text" name="attachment_path" class="form-control" value="<?= htmlspecialchars($row['attachment_path'] ?? '') ?>">
                </div>
                <div class="form-check mb-3">
                    <input type="checkbox" name="publish_now" value="1" class="form-check-input" id="pn">
                    <label class="form-check-label" for="pn">Publish now (set published + timestamp if empty)</label>
                </div>
                <button type="submit" class="btn btn-primary">Save</button>
                <?php if ($id > 0): ?>
                    <button type="submit" name="delete" value="1" class="btn btn-outline-danger ml-2" onclick="return confirm('Delete this update?');">Delete</button>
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
