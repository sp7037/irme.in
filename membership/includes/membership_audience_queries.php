<?php
/**
 * Phase 4 — resolve member rows for email audiences (no login portal required).
 */
require_once __DIR__ . '/membership_rights.php';

/**
 * @return list<array<string,mixed>> Distinct membership rows (id, email, full_name, …)
 */
function membership_audience_fetch_members($conn, string $audienceKey): array
{
    $out = [];
    if (!$conn) {
        return $out;
    }

    $sql = '';
    $rs = membership_sql_rights_not_suspended($conn, '');
    $rsm = membership_sql_rights_not_suspended($conn, 'm');
    switch ($audienceKey) {
        case 'all_active':
            $sql = "SELECT * FROM memberships WHERE payment_status='paid' AND application_status='approved'
                    AND membership_status IN ('active','pending') AND valid_until IS NOT NULL AND valid_until >= CURDATE()
                    AND membership_status <> 'cancelled' AND COALESCE(bulletin_opt_in,1)=1 $rs";
            break;
        case 'expiring_soon':
            $sql = "SELECT * FROM memberships WHERE payment_status='paid' AND application_status='approved'
                    AND membership_status IN ('active','pending') AND valid_until IS NOT NULL AND valid_until >= CURDATE()
                    AND DATEDIFF(valid_until, CURDATE()) BETWEEN 0 AND 30 AND COALESCE(bulletin_opt_in,1)=1 $rs";
            break;
        case 'expired':
            $sql = "SELECT * FROM memberships WHERE payment_status='paid' AND application_status='approved'
                    AND valid_until IS NOT NULL AND valid_until < CURDATE() AND COALESCE(bulletin_opt_in,1)=1 $rs";
            break;
        case 'renewed':
            $sql = "SELECT m.* FROM memberships m
                    WHERE m.payment_status='paid' AND m.application_status='approved'
                    AND COALESCE(m.bulletin_opt_in,1)=1
                    $rsm
                    AND EXISTS (SELECT 1 FROM membership_renewals r WHERE r.membership_id = m.id)";
            break;
        case 'book_buyers':
            $sql = "SELECT * FROM memberships WHERE payment_status='paid' AND application_status='approved'
                    AND fee_type='discounted' AND COALESCE(bulletin_opt_in,1)=1 $rs";
            break;
        case 'all_paid':
            $sql = "SELECT * FROM memberships WHERE payment_status='paid' AND application_status='approved'
                    AND membership_status <> 'cancelled' AND COALESCE(bulletin_opt_in,1)=1 $rs";
            break;
        default:
            return $out;
    }

    $r = mysqli_query($conn, $sql);
    if ($r) {
        $seen = [];
        while ($row = mysqli_fetch_assoc($r)) {
            $id = (int) $row['id'];
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            if (filter_var($row['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
                $out[] = $row;
            }
        }
    }
    return $out;
}

/** @return array<string,string> key => human label */
function membership_audience_labels(): array
{
    return [
        'all_active' => 'All currently active members (paid, in validity)',
        'expiring_soon' => 'Expiring within 30 days (paid, approved)',
        'expired' => 'Expired term (paid history, past valid-through date)',
        'renewed' => 'Has at least one renewal on record',
        'book_buyers' => 'Discounted fee / verified CMS ED book buyer (paid)',
        'all_paid' => 'All paid + approved (excludes cancelled)',
    ];
}
