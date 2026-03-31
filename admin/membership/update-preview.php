<?php
/**
 * Phase 4 — admin-only HTML preview (sanitized like member-facing output).
 */
session_start();
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header('location:../index.php');
    exit;
}

include __DIR__ . '/../include/config.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_html_sanitize.php';

$id = (int) ($_GET['id'] ?? 0);
if (!$conn || $id <= 0) {
    exit('Invalid.');
}

$row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM membership_updates WHERE id=$id LIMIT 1"));
if (!$row) {
    exit('Not found.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Preview: <?= htmlspecialchars($row['title']) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <p class="small text-muted"><a href="update-edit.php?id=<?= (int) $id ?>">← Back to edit</a></p>
    <div class="card shadow-sm">
        <div class="card-body">
            <span class="badge badge-secondary"><?= htmlspecialchars(str_replace('_', ' ', $row['category'])) ?></span>
            <span class="badge badge-info"><?= htmlspecialchars(str_replace('_', ' ', $row['access_level'])) ?></span>
            <span class="badge badge-light border"><?= htmlspecialchars($row['status']) ?></span>
            <h1 class="h4 mt-3"><?= htmlspecialchars($row['title']) ?></h1>
            <?php if (!empty($row['summary'])): ?>
                <p class="text-muted"><?= nl2br(htmlspecialchars($row['summary'])) ?></p>
            <?php endif; ?>
            <hr>
            <div class="preview-body"><?= membership_sanitize_public_html((string) ($row['content_html'] ?? '')) ?></div>
        </div>
    </div>
</div>
</body>
</html>
