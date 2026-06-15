<?php
/**
 * Guarded, idempotent runner for migration 12 (Central Lead Capture columns).
 *
 * WHY THIS EXISTS
 *   The .sql file uses MariaDB `IF NOT EXISTS`. If your local server is Oracle
 *   MySQL 5.7 that syntax fails. This runner is version-agnostic: it checks
 *   information_schema and adds ONLY the columns/indexes that are missing, so it
 *   works on both MariaDB and MySQL and is safe to run repeatedly.
 *
 * SAFETY
 *   - ADDITIVE ONLY. It never drops, renames, retypes, truncates, deletes, or
 *     resets anything. It only runs `ALTER TABLE seo_leads ADD COLUMN/INDEX`.
 *   - CLI ONLY. It refuses to run via a web request, so it can never execute
 *     during a public page load.
 *   - LOCAL ONLY. Connects to the confirmed local DB; prints DATABASE()/@@port
 *     so you can verify before/after.
 *
 * USAGE (from the project root, Windows XAMPP):
 *   C:\xampp\php\php.exe database\seo_updates\run_migration_12.php
 *   Optional dry run (shows what WOULD change, makes no changes):
 *   C:\xampp\php\php.exe database\seo_updates\run_migration_12.php --dry-run
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This migration runner is CLI-only and will not run via the web.\n");
}

$dryRun = in_array('--dry-run', $argv, true);

// ---- Local connection (adjust ONLY if your confirmed values differ) ----
// LOCAL XAMPP database is 'irmein' (NOT 'irmein_web' — that is the live/cPanel DB).
// NOTE: Migration 12 has already been applied to local 'irmein' via phpMyAdmin.
// This runner is idempotent (skips existing columns/indexes); re-running is a no-op,
// but it is not required.
$DB_HOST = '127.0.0.1';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'irmein';
$PORTS = [3310, 3306];

$conn = null;
foreach ($PORTS as $port) {
    $c = @mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, $port);
    if ($c) {
        $conn = $c;
        $usedPort = $port;
        break;
    }
}
if (!$conn) {
    exit("ERROR: could not connect to {$DB_NAME} on {$DB_HOST}:" . implode('/', $PORTS) . " — is MySQL running on the expected port?\n");
}

$logFile = __DIR__ . '/migration_12_execution_' . date('Ymd_His') . '.log';
$log = function (string $line) use ($logFile): void {
    echo $line . "\n";
    @file_put_contents($logFile, $line . "\n", FILE_APPEND);
};

$dbRow = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT DATABASE() AS d, @@port AS p, VERSION() AS v'));
$log('--- Migration 12 runner ' . date('Y-m-d H:i:s') . ($dryRun ? ' [DRY RUN]' : '') . ' ---');
$log('Connected DB=' . $dbRow['d'] . ' port=' . $dbRow['p'] . ' server=' . $dbRow['v'] . ' (connect port ' . $usedPort . ')');

$before = (int) (mysqli_fetch_assoc(mysqli_query($conn, 'SELECT COUNT(*) c FROM seo_leads'))['c'] ?? 0);
$log('seo_leads row count BEFORE: ' . $before);

// ---- helpers (read-only checks) ----
$colExists = function (string $col) use ($conn): bool {
    $esc = mysqli_real_escape_string($conn, $col);
    $r = mysqli_query($conn, "SHOW COLUMNS FROM seo_leads WHERE Field = '{$esc}'");
    return $r && mysqli_num_rows($r) > 0;
};
$idxExists = function (string $idx) use ($conn): bool {
    $esc = mysqli_real_escape_string($conn, $idx);
    $r = mysqli_query($conn, "SHOW INDEX FROM seo_leads WHERE Key_name = '{$esc}'");
    return $r && mysqli_num_rows($r) > 0;
};

// ---- additive columns (name => ADD COLUMN fragment, no IF NOT EXISTS) ----
$columns = [
    'email'                 => "ADD COLUMN `email` VARCHAR(190) NULL AFTER `mobile`",
    'district'              => "ADD COLUMN `district` VARCHAR(100) NULL AFTER `city`",
    'pin_code'              => "ADD COLUMN `pin_code` VARCHAR(10) NULL AFTER `district`",
    'qualification'         => "ADD COLUMN `qualification` VARCHAR(150) NULL AFTER `pin_code`",
    'inquiry_message'       => "ADD COLUMN `inquiry_message` TEXT NULL AFTER `notes`",
    'priority'              => "ADD COLUMN `priority` VARCHAR(20) NOT NULL DEFAULT 'normal'",
    'whatsapp_status'       => "ADD COLUMN `whatsapp_status` VARCHAR(30) NOT NULL DEFAULT 'none'",
    'utm_source'            => "ADD COLUMN `utm_source` VARCHAR(100) NULL",
    'utm_medium'            => "ADD COLUMN `utm_medium` VARCHAR(100) NULL",
    'utm_campaign'          => "ADD COLUMN `utm_campaign` VARCHAR(150) NULL",
    'referrer_url'          => "ADD COLUMN `referrer_url` VARCHAR(2000) NULL",
    'consent'               => "ADD COLUMN `consent` TINYINT(1) NOT NULL DEFAULT 0",
    'reference_no'          => "ADD COLUMN `reference_no` VARCHAR(32) NULL",
    'related_module'        => "ADD COLUMN `related_module` VARCHAR(50) NULL",
    'related_record_id'     => "ADD COLUMN `related_record_id` VARCHAR(100) NULL",
    'is_possible_duplicate' => "ADD COLUMN `is_possible_duplicate` TINYINT(1) NOT NULL DEFAULT 0",
    'duplicate_of_lead_id'  => "ADD COLUMN `duplicate_of_lead_id` INT NULL",
    'duplicate_reason'      => "ADD COLUMN `duplicate_reason` VARCHAR(255) NULL",
    'first_contacted_at'    => "ADD COLUMN `first_contacted_at` DATETIME NULL",
    'contact_attempts'      => "ADD COLUMN `contact_attempts` INT NOT NULL DEFAULT 0",
    'lead_temperature'      => "ADD COLUMN `lead_temperature` VARCHAR(20) NULL",
    'closure_reason'        => "ADD COLUMN `closure_reason` VARCHAR(255) NULL",
    'partner_institute_id'  => "ADD COLUMN `partner_institute_id` VARCHAR(100) NULL",
    'admission_status'      => "ADD COLUMN `admission_status` VARCHAR(50) NULL",
    'updated_at'            => "ADD COLUMN `updated_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
];

// ---- additive indexes (name => ADD INDEX fragment) ----
$indexes = [
    'idx_email'         => "ADD INDEX `idx_email` (`email`)",
    'idx_mobile_created' => "ADD INDEX `idx_mobile_created` (`mobile`, `created_at`)",
    'idx_priority'      => "ADD INDEX `idx_priority` (`priority`)",
    'idx_followup'      => "ADD INDEX `idx_followup` (`followup_date`)",
    'idx_related'       => "ADD INDEX `idx_related` (`related_module`, `related_record_id`)",
    'idx_reference_no'  => "ADD INDEX `idx_reference_no` (`reference_no`)",
];

$added = [];
$skipped = [];
$errors = [];

foreach ($columns as $name => $frag) {
    if ($colExists($name)) {
        $skipped[] = "column {$name} (already present)";
        continue;
    }
    if ($dryRun) {
        $added[] = "column {$name} (WOULD add)";
        continue;
    }
    if (mysqli_query($conn, "ALTER TABLE `seo_leads` {$frag}")) {
        $added[] = "column {$name}";
    } else {
        $errors[] = "column {$name}: " . mysqli_error($conn);
    }
}

// indexes added only if their columns now exist (or will, post dry-run note)
foreach ($indexes as $name => $frag) {
    if ($idxExists($name)) {
        $skipped[] = "index {$name} (already present)";
        continue;
    }
    if ($dryRun) {
        $added[] = "index {$name} (WOULD add)";
        continue;
    }
    if (mysqli_query($conn, "ALTER TABLE `seo_leads` {$frag}")) {
        $added[] = "index {$name}";
    } else {
        $errors[] = "index {$name}: " . mysqli_error($conn);
    }
}

$after = (int) (mysqli_fetch_assoc(mysqli_query($conn, 'SELECT COUNT(*) c FROM seo_leads'))['c'] ?? 0);

$log('');
$log('ADDED (' . count($added) . '):');
foreach ($added as $a) { $log('  + ' . $a); }
$log('SKIPPED (' . count($skipped) . '):');
foreach ($skipped as $s) { $log('  = ' . $s); }
if ($errors) {
    $log('ERRORS (' . count($errors) . '):');
    foreach ($errors as $e) { $log('  ! ' . $e); }
}
$log('');
$log('seo_leads row count AFTER: ' . $after . ($before === $after ? '  (UNCHANGED — data preserved)' : '  !!! ROW COUNT CHANGED — INVESTIGATE !!!'));
$log('Log written to: ' . $logFile);
$log('--- done ---');

mysqli_close($conn);
exit($errors ? 1 : 0);
