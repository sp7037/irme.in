<?php
declare(strict_types=1);

session_start();
if (empty($_SESSION['seo_admin_csrf'])) {
    $_SESSION['seo_admin_csrf'] = bin2hex(random_bytes(32));
}
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header('location:../index.php');
    exit;
}

$admin_username = $_SESSION['username'] ?? 'Admin';
$admin_type = (string) ($_SESSION['type'] ?? '1');
$activeMenu = 'seo_management';

require_once __DIR__ . '/../../include/config.php';
require_once __DIR__ . '/../../../include/seo_helpers.php';
require_once __DIR__ . '/../../../include/seo_audit_service.php';
require_once __DIR__ . '/../../../include/seo_leads_schema.php';

$admin_base = (stripos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false || stripos($_SERVER['HTTP_HOST'] ?? '', '127.0.0.1') !== false) ? '/irme.in/admin' : '/admin';
$currentDateTime = date('l, F j, Y - g:i A');

if ($conn) {
    @mysqli_query($conn, "CREATE TABLE IF NOT EXISTS seo_audit_cache (
        id INT AUTO_INCREMENT PRIMARY KEY,
        cache_key VARCHAR(100) NOT NULL UNIQUE,
        payload LONGTEXT NOT NULL,
        generated_at DATETIME NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @mysqli_query($conn, "CREATE TABLE IF NOT EXISTS seo_admin_notes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        page_key VARCHAR(100) NOT NULL,
        note_text TEXT NOT NULL,
        mark_for_review TINYINT(1) NOT NULL DEFAULT 0,
        created_by INT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uk_page_key (page_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    @seo_leads_install_or_upgrade($conn);
}

function seo_admin_h(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}

function seo_admin_public_base_path(): string
{
    return seo_base_path();
}

function seo_admin_public_url(string $path): string
{
    return seo_absolute_url($path);
}

function seo_admin_row_public_url(array $row): string
{
    $type = (string) ($row['page_type'] ?? '');
    if ($type === 'course') {
        return seo_admin_public_url('/courses/' . trim((string) ($row['course_slug'] ?? ''), '/'));
    }
    if ($type === 'state') {
        return seo_admin_public_url('/' . trim((string) ($row['state_slug'] ?? ''), '/'));
    }
    if ($type === 'course_state') {
        return seo_admin_public_url('/' . trim((string) ($row['state_slug'] ?? ''), '/') . '/' . trim((string) ($row['course_slug'] ?? ''), '/') . '-admission');
    }
    if ($type === 'course_city') {
        $ss = trim((string) ($row['state_slug'] ?? ''), '/');
        $cs = trim((string) ($row['course_slug'] ?? ''), '/');
        $city = trim((string) ($row['city_slug'] ?? ''), '/');
        if ($ss !== '' && $cs !== '' && $city !== '') {
            return seo_admin_public_url('/' . $ss . '/' . $cs . '-admission?city=' . rawurlencode($city));
        }
    }
    return (string) ($row['url'] ?? '');
}

function seo_admin_is_super_admin(): bool
{
    return (string) ($_SESSION['type'] ?? '1') === '1';
}

function seo_admin_get_note(mysqli $conn, string $pageKey): array
{
    $stmt = mysqli_prepare($conn, "SELECT note_text, mark_for_review FROM seo_admin_notes WHERE page_key = ? LIMIT 1");
    if (!$stmt) {
        return ['note_text' => '', 'mark_for_review' => 0];
    }
    mysqli_stmt_bind_param($stmt, 's', $pageKey);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return $row ?: ['note_text' => '', 'mark_for_review' => 0];
}

function seo_admin_save_note(mysqli $conn, string $pageKey, string $note, int $mark, int $adminId): void
{
    $stmt = mysqli_prepare($conn, "INSERT INTO seo_admin_notes (page_key, note_text, mark_for_review, created_by)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE note_text = VALUES(note_text), mark_for_review = VALUES(mark_for_review), created_by = VALUES(created_by)");
    if (!$stmt) {
        return;
    }
    mysqli_stmt_bind_param($stmt, 'ssii', $pageKey, $note, $mark, $adminId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

function seo_admin_get_cached_audit(mysqli $conn): ?array
{
    $res = mysqli_query($conn, "SELECT payload FROM seo_audit_cache WHERE cache_key='global' LIMIT 1");
    $row = $res ? mysqli_fetch_assoc($res) : null;
    if (!$row || empty($row['payload'])) {
        return null;
    }
    $data = json_decode((string) $row['payload'], true);
    return is_array($data) ? $data : null;
}

function seo_admin_invalidate_audit_cache(mysqli $conn): void
{
    if (!$conn) {
        return;
    }
    @mysqli_query($conn, "DELETE FROM seo_audit_cache WHERE cache_key = 'global'");
}

function seo_admin_refresh_cache(mysqli $conn, bool $includeAuditDebug = false): array
{
    $autofillApplied = null;
    $audit = seo_audit_run($conn, false, false, $autofillApplied, $includeAuditDebug);
    $toStore = $audit;
    unset($toStore['summary']['audit_debug']);
    $payload = json_encode($toStore, JSON_UNESCAPED_SLASHES);
    $now = date('Y-m-d H:i:s');
    $stmt = mysqli_prepare($conn, "INSERT INTO seo_audit_cache (cache_key, payload, generated_at) VALUES ('global', ?, ?)
        ON DUPLICATE KEY UPDATE payload = VALUES(payload), generated_at = VALUES(generated_at)");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'ss', $payload, $now);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    return $audit;
}

function seo_admin_load_audit(mysqli $conn, bool $force = false, bool $includeAuditDebug = false): array
{
    if ($force || $includeAuditDebug) {
        return seo_admin_refresh_cache($conn, $includeAuditDebug);
    }
    $cached = seo_admin_get_cached_audit($conn);
    if ($cached) {
        return $cached;
    }
    return seo_admin_refresh_cache($conn, false);
}

