<?php
/**
 * Phase 5 — Stale unpaid rows and duplicate-suspicion helpers (admin tooling).
 */
require_once __DIR__ . '/membership_constants.php';
require_once __DIR__ . '/membership_input_normalize.php';

function membership_stale_pending_days(): int
{
    return (int) MEMBERSHIP_STALE_PENDING_DAYS;
}

/**
 * SQL fragment for list filters: unpaid-ish, not cancelled, older than N days.
 */
function membership_sql_stale_pending_fragment(string $alias = 'm'): string
{
    $d = membership_stale_pending_days();
    return "{$alias}.payment_status IN ('unpaid','pending','failed')
        AND {$alias}.membership_status <> 'cancelled'
        AND {$alias}.created_at < DATE_SUB(NOW(), INTERVAL {$d} DAY)";
}

/**
 * SQL: same email as another row, or same non-null linked_order_id as another row.
 */
function membership_sql_duplicate_suspicion_fragment(string $alias = 'm'): string
{
    return "(
        (TRIM({$alias}.email) <> '' AND EXISTS (
            SELECT 1 FROM memberships o WHERE o.id <> {$alias}.id
            AND LOWER(TRIM(o.email)) = LOWER(TRIM({$alias}.email))
        ))
        OR ({$alias}.linked_order_id IS NOT NULL AND EXISTS (
            SELECT 1 FROM memberships o WHERE o.id <> {$alias}.id
            AND o.linked_order_id = {$alias}.linked_order_id
        ))
    )";
}

/** SELECT list fragment: 1 if duplicate suspicion */
function membership_sql_dup_suspect_select(string $alias = 'm'): string
{
    return '(CASE WHEN ' . membership_sql_duplicate_suspicion_fragment($alias) . ' THEN 1 ELSE 0 END) AS dup_suspect';
}

/**
 * Whether this row qualifies for automated “stale pending” archive (never paid).
 */
function membership_row_is_stale_unpaid_pending(array $row): bool
{
    if (($row['payment_status'] ?? '') === 'paid') {
        return false;
    }
    if (!in_array(($row['payment_status'] ?? ''), ['unpaid', 'pending', 'failed', 'authorized'], true)) {
        return false;
    }
    if (($row['membership_status'] ?? '') === 'cancelled') {
        return false;
    }
    $ts = strtotime((string) ($row['created_at'] ?? ''));
    if ($ts === false) {
        return false;
    }
    return (time() - $ts) >= membership_stale_pending_days() * 86400;
}

/**
 * Rich duplicate / overlap hints for admin detail banner.
 *
 * @return array{warnings:list<string>,related_ids:list<int>}
 */
function membership_duplicate_analysis($conn, array $m): array
{
    $warnings = [];
    $related = [];
    if (!$conn) {
        return ['warnings' => [], 'related_ids' => []];
    }
    $id = (int) ($m['id'] ?? 0);
    if ($id <= 0) {
        return ['warnings' => [], 'related_ids' => []];
    }

    $em = membership_normalize_email($m['email'] ?? '');
    if ($em !== '') {
        $eEsc = mysqli_real_escape_string($conn, $em);
        $q = mysqli_query($conn, "SELECT id, membership_no FROM memberships WHERE id <> $id AND LOWER(TRIM(email))='$eEsc' LIMIT 8");
        if ($q) {
            while ($r = mysqli_fetch_assoc($q)) {
                $related[] = (int) $r['id'];
            }
            if (!empty($related)) {
                $warnings[] = 'Same email appears on ' . count($related) . ' other membership row(s).';
            }
        }
    }

    $m10 = membership_mobile_last10($m['mobile'] ?? '');
    if (strlen($m10) === 10) {
        $relatedM = [];
        $all = mysqli_query($conn, "SELECT id, mobile, membership_no FROM memberships WHERE id <> $id");
        if ($all) {
            while ($r = mysqli_fetch_assoc($all)) {
                if (membership_mobile_last10($r['mobile'] ?? '') === $m10) {
                    $relatedM[] = (int) $r['id'];
                }
            }
        }
        foreach ($relatedM as $rid) {
            if (!in_array($rid, $related, true)) {
                $related[] = $rid;
            }
        }
        if (!empty($relatedM)) {
            $warnings[] = 'Same mobile (last 10 digits) as other row(s).';
        }
    }

    $loid = (int) ($m['linked_order_id'] ?? 0);
    if ($loid > 0) {
        $q2 = mysqli_query($conn, "SELECT id FROM memberships WHERE id <> $id AND linked_order_id=$loid LIMIT 5");
        if ($q2) {
            $n = 0;
            while ($r = mysqli_fetch_assoc($q2)) {
                $n++;
                $rid = (int) $r['id'];
                if (!in_array($rid, $related, true)) {
                    $related[] = $rid;
                }
            }
            if ($n > 0) {
                $warnings[] = 'Another membership shares the same linked shop order id.';
            }
        }
    }

    // Overlapping paid validity (same email): both paid+approved, date ranges overlap
    if ($em !== '') {
        $eEsc = mysqli_real_escape_string($conn, $em);
        $vf = mysqli_real_escape_string($conn, (string) ($m['valid_from'] ?? ''));
        $vu = mysqli_real_escape_string($conn, (string) ($m['valid_until'] ?? ''));
        if ($vf !== '' && $vu !== '') {
            $q3 = mysqli_query(
                $conn,
                "SELECT id FROM memberships WHERE id <> $id AND LOWER(TRIM(email))='$eEsc'
                 AND payment_status='paid' AND application_status='approved'
                 AND valid_from IS NOT NULL AND valid_until IS NOT NULL
                 AND valid_from <= '$vu' AND valid_until >= '$vf' LIMIT 3"
            );
            if ($q3 && mysqli_num_rows($q3) > 0) {
                $warnings[] = 'Date overlap with another paid membership on the same email (check validity windows).';
                while ($r = mysqli_fetch_assoc($q3)) {
                    $rid = (int) $r['id'];
                    if (!in_array($rid, $related, true)) {
                        $related[] = $rid;
                    }
                }
            }
        }
    }

    return ['warnings' => $warnings, 'related_ids' => array_values(array_unique($related))];
}

/**
 * Mark stale unpaid row cancelled; returns false if not allowed.
 */
function membership_admin_mark_stale_cancelled($conn, int $membershipId, int $adminAid): bool
{
    if (!$conn || $membershipId <= 0) {
        return false;
    }
    $m = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM memberships WHERE id=$membershipId LIMIT 1"));
    if (!$m || !membership_row_is_stale_unpaid_pending($m)) {
        return false;
    }
    $line = '[admin ' . date('Y-m-d H:i') . ' aid=' . (int) $adminAid . '] Auto-cancelled stale unpaid pending (Phase 5 cleanup).';
    $newRem = ($m['remarks'] ? $m['remarks'] . "\n" : '') . $line;
    $newRemEsc = mysqli_real_escape_string($conn, $newRem);
    mysqli_query(
        $conn,
        "UPDATE memberships SET membership_status='cancelled', application_status='rejected', remarks='$newRemEsc', updated_at=NOW() WHERE id=$membershipId"
    );
    return mysqli_affected_rows($conn) > 0;
}
