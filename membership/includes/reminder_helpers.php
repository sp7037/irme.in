<?php
/**
 * Expiry reminder engine — selects candidates, suppresses duplicates via membership_notifications_log.
 * Timing driven by membership_constants (MEMBERSHIP_REMINDER_*).
 */
require_once __DIR__ . '/membership_constants.php';
require_once __DIR__ . '/membership_rights.php';

/**
 * Whether this template was sent recently for this membership (cooldown).
 */
function membership_reminder_recently_sent($conn, int $membershipId, string $templateKey): bool
{
    if (!$conn) {
        return true;
    }
    $tk = mysqli_real_escape_string($conn, $templateKey);
    $days = (int) MEMBERSHIP_REMINDER_COOLDOWN_DAYS;
    $q = mysqli_query(
        $conn,
        "SELECT id FROM membership_notifications_log
         WHERE membership_id=$membershipId AND template_key='$tk' AND status='sent'
           AND sent_at IS NOT NULL AND sent_at > DATE_SUB(NOW(), INTERVAL $days DAY)
         LIMIT 1"
    );
    return $q && mysqli_fetch_row($q);
}

/**
 * Log a notification attempt.
 */
function membership_notification_log_insert(
    $conn,
    int $membershipId,
    string $channel,
    string $templateKey,
    string $status,
    ?string $errorMessage = null,
    ?string $metaJson = null
): void {
    if (!$conn) {
        return;
    }
    $ch = mysqli_real_escape_string($conn, $channel);
    $tk = mysqli_real_escape_string($conn, $templateKey);
    $st = mysqli_real_escape_string($conn, $status);
    $err = $errorMessage !== null ? "'" . mysqli_real_escape_string($conn, $errorMessage) . "'" : 'NULL';
    $meta = $metaJson !== null ? "'" . mysqli_real_escape_string($conn, $metaJson) . "'" : 'NULL';
    $sent = $status === 'sent' ? 'NOW()' : 'NULL';
    mysqli_query(
        $conn,
        "INSERT INTO membership_notifications_log (membership_id, channel, template_key, status, error_message, meta_json, sent_at)
         VALUES ($membershipId, '$ch', '$tk', '$st', $err, $meta, $sent)"
    );
}

/**
 * Build list of reminder jobs: each item has membership_id, email, full_name, membership_no, valid_until, template_key, days_metric.
 *
 * @return list<array{membership_id:int,email:string,full_name:string,membership_no:string,valid_until:string,template_key:string,days_metric:int}>
 */
function membership_collect_reminder_jobs($conn): array
{
    $jobs = [];
    if (!$conn) {
        return $jobs;
    }

    $daysList = array_map('intval', MEMBERSHIP_REMINDER_DAYS_BEFORE_EXPIRY);
    $daysList = array_filter($daysList, fn ($d) => $d > 0);
    if (!empty($daysList)) {
        $in = implode(',', $daysList);
        $rs = membership_sql_rights_not_suspended($conn, '');
        $sql = "SELECT id, email, full_name, membership_no, valid_until,
                DATEDIFF(valid_until, CURDATE()) AS days_left
                FROM memberships
                WHERE payment_status='paid' AND application_status='approved'
                  AND membership_status IN ('active','pending')
                  $rs
                  AND valid_until IS NOT NULL AND valid_until >= CURDATE()
                  AND DATEDIFF(valid_until, CURDATE()) IN ($in)";
        $r = mysqli_query($conn, $sql);
        if ($r) {
            while ($row = mysqli_fetch_assoc($r)) {
                $d = (int) $row['days_left'];
                $jobs[] = [
                    'membership_id' => (int) $row['id'],
                    'email' => $row['email'],
                    'full_name' => $row['full_name'],
                    'membership_no' => $row['membership_no'],
                    'valid_until' => $row['valid_until'],
                    'template_key' => 'renewal_' . $d . 'd',
                    'days_metric' => $d,
                ];
            }
        }
    }

    $expMax = (int) MEMBERSHIP_REMINDER_EXPIRED_WITHIN_DAYS;
    if ($expMax > 0) {
        $rs = membership_sql_rights_not_suspended($conn, '');
        $sql2 = "SELECT id, email, full_name, membership_no, valid_until,
                 DATEDIFF(CURDATE(), valid_until) AS expired_days
                 FROM memberships
                 WHERE payment_status='paid' AND application_status='approved'
                   AND membership_status IN ('active','expired')
                   $rs
                   AND valid_until IS NOT NULL AND valid_until < CURDATE()
                   AND DATEDIFF(CURDATE(), valid_until) BETWEEN 1 AND $expMax";
        $r2 = mysqli_query($conn, $sql2);
        if ($r2) {
            while ($row = mysqli_fetch_assoc($r2)) {
                $jobs[] = [
                    'membership_id' => (int) $row['id'],
                    'email' => $row['email'],
                    'full_name' => $row['full_name'],
                    'membership_no' => $row['membership_no'],
                    'valid_until' => $row['valid_until'],
                    'template_key' => 'renewal_expired',
                    'days_metric' => (int) $row['expired_days'],
                ];
            }
        }
    }

    return $jobs;
}

/**
 * Execute reminders (email + log). Set $sendMail false for dry-run listing only.
 *
 * @return array{jobs:int,sent:int,skipped:int,failed:int,messages:array}
 */
function membership_run_reminder_batch($conn, bool $sendMail, string $renewUrlBase, string $verifyUrlBase): array
{
    $out = ['jobs' => 0, 'sent' => 0, 'skipped' => 0, 'failed' => 0, 'messages' => []];
    if (!$conn) {
        return $out;
    }

    require_once __DIR__ . '/send_membership_emails.php';

    $jobs = membership_collect_reminder_jobs($conn);
    foreach ($jobs as $j) {
        $out['jobs']++;
        if (membership_reminder_recently_sent($conn, $j['membership_id'], $j['template_key'])) {
            $out['skipped']++;
            continue;
        }

        $m = [
            'full_name' => $j['full_name'],
            'email' => $j['email'],
            'membership_no' => $j['membership_no'],
            'valid_until' => $j['valid_until'],
        ];

        if (!$sendMail) {
            $out['messages'][] = '[dry-run] Would send ' . $j['template_key'] . ' to ' . $j['email'] . ' (member #' . $j['membership_id'] . ')';
            continue;
        }

        $ok = membership_mail_renewal_reminder(
            $m,
            $j['template_key'],
            $j['days_metric'],
            $renewUrlBase,
            $verifyUrlBase
        );
        if ($ok) {
            membership_notification_log_insert($conn, $j['membership_id'], 'email', $j['template_key'], 'sent', null, null);
            $out['sent']++;
        } else {
            membership_notification_log_insert($conn, $j['membership_id'], 'email', $j['template_key'], 'failed', 'shop_send_mail returned false', null);
            $out['failed']++;
        }
    }

    return $out;
}
