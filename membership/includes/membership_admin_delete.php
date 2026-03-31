<?php
/**
 * Permanent membership deletion — DB row + FK children (CASCADE). Optional certificate file on disk.
 */
require_once __DIR__ . '/membership_path_security.php';

/**
 * Delete member and dependent rows (membership_payments, renewals, notification & cert logs cascade from schema).
 *
 * @return string|null Error message, or null on success
 */
function membership_admin_permanent_delete_member(mysqli $conn, int $id): ?string
{
    $id = (int) $id;
    if ($id <= 0) {
        return 'Invalid membership id.';
    }
    $r = mysqli_query($conn, "SELECT id, certificate_path FROM memberships WHERE id=$id LIMIT 1");
    $row = $r ? mysqli_fetch_assoc($r) : null;
    if (!$row) {
        return 'Record not found.';
    }
    $cp = trim((string) ($row['certificate_path'] ?? ''));
    if ($cp !== '' && membership_is_safe_relative_content_path($cp)) {
        $siteRoot = dirname(__DIR__, 2);
        $full = $siteRoot . '/' . str_replace(['\\', "\0"], ['/', ''], $cp);
        $realFile = @realpath($full);
        $realDir = @realpath($siteRoot . '/membership/uploads/certificates');
        if ($realFile && $realDir && strpos($realFile, $realDir) === 0 && is_file($realFile)) {
            @unlink($realFile);
        }
    }
    if (!mysqli_query($conn, "DELETE FROM memberships WHERE id=$id LIMIT 1")) {
        return 'Database delete failed: ' . mysqli_error($conn);
    }
    if (mysqli_affected_rows($conn) < 1) {
        return 'No row deleted.';
    }
    return null;
}
