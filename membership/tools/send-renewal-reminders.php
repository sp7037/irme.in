<?php
/**
 * Phase 3 — CLI or secret-key web trigger for renewal reminder batch.
 * - CLI: php send-renewal-reminders.php [--dry-run]
 * - Web: only if MEMBERSHIP_CRON_SECRET is set and ?key=SECRET matches (optional &dry_run=1)
 * Do not expose without setting MEMBERSHIP_CRON_SECRET in production.
 */
require_once dirname(__DIR__) . '/bootstrap.php';
require_once dirname(__DIR__) . '/includes/reminder_helpers.php';

$isCli = (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg');
$dryRun = false;

if ($isCli) {
    global $argv;
    $dryRun = in_array('--dry-run', $argv ?? [], true) || in_array('-n', $argv ?? [], true);
} else {
    $secret = membership_cron_secret();
    if ($secret === '' || (string) ($_GET['key'] ?? '') !== $secret) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo "Forbidden\n";
        exit;
    }
    $dryRun = isset($_GET['dry_run']) && $_GET['dry_run'] !== '' && $_GET['dry_run'] !== '0';
}

if (!isset($BASE_URL)) {
    $BASE_URL = !empty($isLocal) ? '/irme.in' : '';
}
if ($isCli) {
    $site = getenv('MEMBERSHIP_PUBLIC_SITE_URL');
    $site = ($site !== false && $site !== '') ? rtrim($site, '/') : 'https://irme.in';
    $pfx = getenv('MEMBERSHIP_PUBLIC_PATH_PREFIX');
    $pfx = ($pfx !== false && $pfx !== '') ? $pfx : '';
    $origin = $site . $pfx;
} else {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
    $scheme = $https ? 'https' : 'http';
    $host = preg_replace('/:\d+$/', '', strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost')));
    $origin = $scheme . '://' . $host . $BASE_URL;
}
$renewUrl = $origin . '/membership/renew.php';
$verifyUrl = $origin . '/membership/verify.php';

if (!$conn) {
    if ($isCli) {
        fwrite(STDERR, "No database connection.\n");
        exit(1);
    }
    http_response_code(500);
    echo "No database connection.\n";
    exit;
}

$r = membership_run_reminder_batch($conn, !$dryRun, $renewUrl, $verifyUrl);
$line = sprintf(
    "jobs=%d sent=%d skipped=%d failed=%d dry_run=%s\n",
    $r['jobs'],
    $r['sent'],
    $r['skipped'],
    $r['failed'],
    $dryRun ? 'yes' : 'no'
);

if ($isCli) {
    echo $line;
    if (!empty($r['messages'])) {
        foreach ($r['messages'] as $m) {
            echo $m . "\n";
        }
    }
    exit($r['failed'] > 0 ? 2 : 0);
}

header('Content-Type: text/plain; charset=UTF-8');
echo $line;
if (!empty($r['messages'])) {
    foreach ($r['messages'] as $m) {
        echo $m . "\n";
    }
}
