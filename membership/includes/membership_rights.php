<?php
/**
 * Admin “rights suspended” flag — blocks verification-as-active, portal, certificate, renewals, emails.
 */
function membership_rights_suspended(array $m): bool
{
    return !empty($m['rights_suspended']);
}

/** True after `membership_rights_suspended.sql` has been applied. */
function membership_db_has_rights_suspended_column(?mysqli $conn): bool
{
    static $done = false;
    static $yes = false;
    if ($done) {
        return $yes;
    }
    $done = true;
    if (!$conn) {
        return false;
    }
    $r = @mysqli_query($conn, "SHOW COLUMNS FROM memberships LIKE 'rights_suspended'");
    $yes = (bool) ($r && mysqli_num_rows($r) > 0);

    return $yes;
}

/**
 * SQL fragment excluding suspended rows (empty string if column not installed yet).
 *
 * @param string $tableAlias '' for `rights_suspended`, or e.g. 'm' for `m.rights_suspended`
 */
function membership_sql_rights_not_suspended(?mysqli $conn, string $tableAlias = ''): string
{
    if (!membership_db_has_rights_suspended_column($conn)) {
        return '';
    }
    $c = $tableAlias === '' ? 'rights_suspended' : $tableAlias . '.rights_suspended';

    return " AND COALESCE($c,0)=0";
}
