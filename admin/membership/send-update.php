<?php
/**
 * Phase 4 — Email bulletins to a chosen membership audience (shop mailer + notification log).
 */
session_start();
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header('location:../index.php');
    exit;
}
$activeMenu = 'membership';

include __DIR__ . '/../include/config.php';
require_once __DIR__ . '/includes/admin_membership_csrf.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_audience_queries.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_html_sanitize.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_broadcast_email.php';
require_once dirname(__DIR__, 2) . '/membership/includes/membership_broadcast_helpers.php';

if (!isset($BASE_URL)) {
    $BASE_URL = $isLocal ? '/irme.in' : '';
}

$admin_base = $isLocal ? '/irme.in/admin' : '/admin';
$adminAid = (int) ($_SESSION['aid'] ?? 0);

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
$scheme = $https ? 'https' : 'http';
$host = preg_replace('/:\d+$/', '', strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost')));
$origin = $scheme . '://' . $host . ($BASE_URL ?? '');
$portalUrl = $origin . '/membership/member-access.php';

$labels = membership_audience_labels();
$result = null;
$error = '';

$publishedUpdates = [];
if ($conn) {
    $chk = mysqli_query($conn, "SHOW TABLES LIKE 'membership_updates'");
    if ($chk && mysqli_num_rows($chk) > 0) {
        $r = mysqli_query($conn, "SELECT id, title, slug FROM membership_updates WHERE status='published' ORDER BY published_at DESC, id DESC LIMIT 100");
        if ($r) {
            while ($x = mysqli_fetch_assoc($r)) {
                $publishedUpdates[] = $x;
            }
        }
    }
}

if ($conn && $_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['run'])) {
    if (!admin_membership_csrf_validate($_POST['csrf_token'] ?? '')) {
        $error = 'Security check failed. Refresh the page and try again.';
    } else {
    $mode = $_POST['run'] === 'send' ? 'send' : 'dry';
    $audience = trim((string) ($_POST['audience'] ?? ''));
    if (!array_key_exists($audience, $labels)) {
        $error = 'Invalid audience.';
    }

    $source = ($_POST['source'] ?? '') === 'custom' ? 'custom' : 'update';
    $updateId = (int) ($_POST['update_id'] ?? 0);
    $customSubject = trim((string) ($_POST['custom_subject'] ?? ''));
    $customHtml = (string) ($_POST['custom_html'] ?? '');
    $skipDup = !empty($_POST['skip_if_delivered']);

    $updateRow = null;
    if ($error === '' && $source === 'update') {
        if ($updateId <= 0) {
            $error = 'Select a published update.';
        } else {
            $updateRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM membership_updates WHERE id=$updateId AND status='published' LIMIT 1"));
            if (!$updateRow) {
                $error = 'That update is not published or does not exist.';
            }
        }
    }
    if ($error === '' && $source === 'custom') {
        if ($customSubject === '' || trim(strip_tags($customHtml)) === '') {
            $error = 'Custom mode requires subject and body.';
        }
    }

    $members = [];
    if ($error === '') {
        $members = membership_audience_fetch_members($conn, $audience);
    }

    $intended = count($members);
    $sent = 0;
    $failed = 0;
    $skipped = 0;
    $sampleEmails = array_slice(array_map(static function ($m) {
        return $m['email'] ?? '';
    }, $members), 0, 8);

    if ($error === '' && $mode === 'dry') {
        $result = [
            'dry' => true,
            'intended' => $intended,
            'sent' => 0,
            'failed' => 0,
            'skipped' => 0,
            'sample' => $sampleEmails,
            'subject' => $source === 'update' && $updateRow
                ? ($updateRow['email_subject_override'] ?: $updateRow['title'])
                : $customSubject,
        ];
    }

    if ($error === '' && $mode === 'send' && $intended === 0) {
        $error = 'No recipients for this audience.';
    }

    if ($error === '' && $mode === 'send') {
        $bbChk = mysqli_query($conn, "SHOW TABLES LIKE 'membership_broadcast_batches'");
        if (!$bbChk || mysqli_num_rows($bbChk) === 0) {
            $error = 'Run phase4_membership_content.sql (membership_broadcast_batches).';
        }
    }

    if ($error === '' && $mode === 'send') {
        $sourceType = $source === 'update' ? 'published_update' : 'custom_notice';
        $subSnap = $source === 'update' && $updateRow
            ? (string) ($updateRow['email_subject_override'] ?: $updateRow['title'])
            : $customSubject;
        $batchId = membership_broadcast_batch_start(
            $conn,
            $adminAid,
            $sourceType,
            $source === 'update' ? $updateId : null,
            $audience,
            $subSnap,
            false,
            $intended
        );
        if (!$batchId) {
            $error = 'Could not create broadcast batch row.';
        } else {
            $templateKey = $source === 'update' ? 'member_update_delivery:' . $updateId : 'custom_broadcast:' . $batchId;

            foreach ($members as $m) {
                $mid = (int) $m['id'];
                if ($source === 'update' && $skipDup && membership_update_delivery_exists($conn, $mid, $updateId)) {
                    $skipped++;
                    continue;
                }

                if ($source === 'update' && $updateRow) {
                    $inner = '';
                    if (!empty($updateRow['summary'])) {
                        $inner .= '<p style="color:#64748b;font-size:15px">' . htmlspecialchars($updateRow['summary']) . '</p>';
                    }
                    $inner .= '<h2 style="font-size:20px;margin-top:12px">' . htmlspecialchars($updateRow['title']) . '</h2>';
                    $inner .= membership_sanitize_public_html((string) ($updateRow['content_html'] ?? ''));
                    $subject = (string) ($updateRow['email_subject_override'] ?: $updateRow['title']);
                } else {
                    $inner = membership_sanitize_public_html($customHtml);
                    $subject = $customSubject;
                }

                $html = membership_build_broadcast_email_html($inner, $portalUrl);
                $meta = json_encode([
                    'batch_id' => $batchId,
                    'audience' => $audience,
                    'source' => $source,
                    'update_id' => $source === 'update' ? $updateId : null,
                ], JSON_UNESCAPED_UNICODE);

                $ok = membership_send_broadcast_email((string) $m['email'], (string) ($m['full_name'] ?? 'Member'), $subject, $html);
                if ($ok) {
                    membership_notification_log_insert($conn, $mid, 'email', $templateKey, 'sent', null, $meta);
                    $sent++;
                } else {
                    membership_notification_log_insert($conn, $mid, 'email', $templateKey, 'failed', 'shop_send_mail failed', $meta);
                    $failed++;
                }
            }

            membership_broadcast_batch_finish($conn, (int) $batchId, $sent, $failed, $skipped);
            $result = [
                'dry' => false,
                'intended' => $intended,
                'sent' => $sent,
                'failed' => $failed,
                'skipped' => $skipped,
                'batch_id' => $batchId,
            ];
        }
    }
    }
}
$adminCsrf = admin_membership_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Send member update - IRME Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= htmlspecialchars($admin_base) ?>/assets/admin.css">
</head>
<body>
<?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>

<div class="main-content">
    <header class="header-section">
        <div class="container-fluid d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Send bulletin (email)</h5>
            <a href="updates.php" class="btn btn-sm btn-outline-secondary">← Updates</a>
        </div>
    </header>
    <main class="dashboard-content">
        <div class="container-fluid" style="max-width:820px">
            <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

            <?php if ($result): ?>
                <div class="alert alert-<?= $result['dry'] ? 'info' : ($result['failed'] > 0 ? 'warning' : 'success') ?>">
                    <?php if ($result['dry']): ?>
                        <strong>Dry run.</strong> Intended recipients: <?= (int) $result['intended'] ?>.
                        <?php if (!empty($result['sample'])): ?>
                            <br><small>Sample emails: <?= htmlspecialchars(implode(', ', $result['sample'])) ?></small>
                        <?php endif; ?>
                        <br><small>Subject preview: <?= htmlspecialchars($result['subject'] ?? '') ?></small>
                    <?php else: ?>
                        <strong>Batch <?= (int) ($result['batch_id'] ?? 0) ?> complete.</strong>
                        Intended <?= (int) $result['intended'] ?> ·
                        Sent <?= (int) $result['sent'] ?> ·
                        Failed <?= (int) $result['failed'] ?> ·
                        Skipped <?= (int) $result['skipped'] ?>
                        <br><a href="broadcasts.php" class="small">View broadcast log →</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="alert alert-secondary small">
                Each recipient is logged in <code>membership_notifications_log</code> with a stable template key for published updates
                (<code>member_update_delivery:ID</code>) so you can skip duplicates. WhatsApp API is not wired — use the update’s <code>whatsapp_text</code> manually if needed.
            </div>

            <form method="post" class="card card-body">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($adminCsrf) ?>">
                <div class="form-group">
                    <label>Source</label>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="source" id="src_u" value="update" checked>
                        <label class="form-check-label" for="src_u">Published update</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="source" id="src_c" value="custom">
                        <label class="form-check-label" for="src_c">One-time notice (custom HTML)</label>
                    </div>
                </div>

                <div class="form-group" id="wrap_update">
                    <label>Update</label>
                    <select name="update_id" class="form-control">
                        <option value="0">— Select —</option>
                        <?php foreach ($publishedUpdates as $u): ?>
                            <option value="<?= (int) $u['id'] ?>"><?= htmlspecialchars($u['title']) ?> (#<?= (int) $u['id'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" id="wrap_custom" style="display:none">
                    <label>Subject</label>
                    <input type="text" name="custom_subject" class="form-control" placeholder="One-time email subject">
                    <label class="mt-2">Body HTML</label>
                    <textarea name="custom_html" class="form-control font-monospace small" rows="8" placeholder="<p>...</p>"></textarea>
                </div>

                <div class="form-group">
                    <label>Audience</label>
                    <select name="audience" class="form-control" required>
                        <?php foreach ($labels as $k => $lab): ?>
                            <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($lab) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-check mb-3">
                    <input type="checkbox" class="form-check-input" name="skip_if_delivered" value="1" id="sk">
                    <label class="form-check-label" for="sk">Skip members who already received this <strong>published update</strong> (same update id)</label>
                </div>

                <button type="submit" name="run" value="dry" class="btn btn-outline-primary">Dry run</button>
                <button type="submit" name="run" value="send" class="btn btn-danger ml-2" onclick="return confirm('Send emails now?');">Send emails</button>
            </form>
        </div>
    </main>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.bundle.min.js"></script>
<script>
(function() {
    function sync() {
        var c = document.getElementById('src_c').checked;
        document.getElementById('wrap_custom').style.display = c ? 'block' : 'none';
        document.getElementById('wrap_update').style.display = c ? 'none' : 'block';
        document.getElementById('sk').disabled = c;
    }
    document.getElementById('src_u').addEventListener('change', sync);
    document.getElementById('src_c').addEventListener('change', sync);
    sync();
})();
</script>
<script src="<?= htmlspecialchars($admin_base) ?>/assets/admin.js"></script>
</body>
</html>
