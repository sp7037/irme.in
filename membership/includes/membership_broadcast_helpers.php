<?php
/**
 * Phase 4 — broadcast batch metadata + idempotent update delivery checks.
 */
require_once __DIR__ . '/reminder_helpers.php';

function membership_update_delivery_exists($conn, int $membershipId, int $updateId): bool
{
    if (!$conn || $membershipId <= 0 || $updateId <= 0) {
        return false;
    }
    $tk = 'member_update_delivery:' . $updateId;
    $tkEsc = mysqli_real_escape_string($conn, $tk);
    $q = mysqli_query(
        $conn,
        "SELECT id FROM membership_notifications_log WHERE membership_id=$membershipId AND template_key='$tkEsc' AND status='sent' LIMIT 1"
    );
    return $q && mysqli_fetch_row($q);
}

/**
 * @return int|false inserted batch id
 */
function membership_broadcast_batch_start(
    $conn,
    int $adminAid,
    string $sourceType,
    ?int $sourceUpdateId,
    string $audienceKey,
    ?string $subjectSnapshot,
    bool $dryRun,
    int $intendedCount
) {
    if (!$conn) {
        return false;
    }
    $st = mysqli_real_escape_string($conn, $sourceType);
    $ak = mysqli_real_escape_string($conn, $audienceKey);
    $sub = $subjectSnapshot !== null ? "'" . mysqli_real_escape_string($conn, $subjectSnapshot) . "'" : 'NULL';
    $sid = $sourceUpdateId !== null ? (int) $sourceUpdateId : 'NULL';
    $dry = $dryRun ? 1 : 0;
    mysqli_query(
        $conn,
        "INSERT INTO membership_broadcast_batches (admin_user_id, source_type, source_update_id, audience_key, subject_snapshot, was_dry_run, intended_count)
         VALUES (" . (int) $adminAid . ", '$st', $sid, '$ak', $sub, $dry, " . (int) $intendedCount . ")"
    );
    return mysqli_insert_id($conn);
}

function membership_broadcast_batch_finish(
    $conn,
    int $batchId,
    int $sent,
    int $failed,
    int $skipped
): void {
    if (!$conn || $batchId <= 0) {
        return;
    }
    mysqli_query(
        $conn,
        "UPDATE membership_broadcast_batches SET sent_count=" . (int) $sent . ", failed_count=" . (int) $failed . ", skipped_count=" . (int) $skipped . " WHERE id=" . (int) $batchId
    );
}
