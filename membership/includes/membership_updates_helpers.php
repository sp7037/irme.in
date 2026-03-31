<?php
/**
 * Phase 4 — published updates, visibility rules, slugs.
 */
require_once __DIR__ . '/membership_html_sanitize.php';
require_once __DIR__ . '/membership_rights.php';

function membership_updates_slugify(string $title): string
{
    $s = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $title), '-'));
    if ($s === '') {
        $s = 'update-' . substr(sha1((string) microtime(true)), 0, 8);
    }
    return substr($s, 0, 100);
}

/**
 * Whether a paid member row may view this update on the member portal.
 */
function membership_update_visible_for_member_row(array $update, array $member): bool
{
    $al = $update['access_level'] ?? '';
    if (membership_rights_suspended($member)) {
        return $al === 'public_teaser';
    }
    $paid = (($member['payment_status'] ?? '') === 'paid' && ($member['application_status'] ?? '') === 'approved');
    if (($member['membership_status'] ?? '') === 'cancelled') {
        return $al === 'public_teaser';
    }

    if ($al === 'public_teaser') {
        return true;
    }
    if (!$paid) {
        return false;
    }

    $today = date('Y-m-d');
    $vu = $member['valid_until'] ?? '';
    $active = $vu !== '' && $vu !== null && $vu >= $today;
    $expired = $vu !== '' && $vu !== null && $vu < $today;
    $daysLeft = 0;
    if ($vu !== '' && $vu !== null) {
        $daysLeft = (int) floor((strtotime($vu . ' 23:59:59') - strtotime($today)) / 86400);
    }

    switch ($al) {
        case 'active_members':
            return $active;
        case 'expiring_members':
            return $active && $daysLeft >= 0 && $daysLeft <= 30;
        case 'expired_members':
            return $expired;
        case 'all_paid_members':
            return true;
        case 'book_buyers_only':
            return ($member['fee_type'] ?? '') === 'discounted';
        default:
            return false;
    }
}

/**
 * @return list<array<string,mixed>>
 */
function membership_updates_fetch_public_teasers($conn, int $limit = 20): array
{
    $rows = [];
    if (!$conn) {
        return $rows;
    }
    $lim = max(1, min(50, $limit));
    $r = mysqli_query(
        $conn,
        "SELECT id, title, slug, summary, category, published_at, access_level
         FROM membership_updates WHERE status='published' AND access_level='public_teaser'
         ORDER BY published_at DESC, id DESC LIMIT $lim"
    );
    if ($r) {
        while ($row = mysqli_fetch_assoc($r)) {
            $rows[] = $row;
        }
    }
    return $rows;
}

/**
 * Published updates visible to this member (excludes public-only listing duplicates handled by caller).
 *
 * @return list<array<string,mixed>>
 */
function membership_updates_fetch_for_member_portal($conn, array $member, int $limit = 50): array
{
    $rows = [];
    if (!$conn) {
        return $rows;
    }
    $lim = max(1, min(100, $limit));
    $r = mysqli_query(
        $conn,
        "SELECT * FROM membership_updates WHERE status='published' ORDER BY published_at DESC, id DESC LIMIT 200"
    );
    if (!$r) {
        return $rows;
    }
    while ($row = mysqli_fetch_assoc($r)) {
        if (membership_update_visible_for_member_row($row, $member)) {
            $rows[] = $row;
            if (count($rows) >= $lim) {
                break;
            }
        }
    }
    return $rows;
}

/**
 * Single published update by slug if visible to member.
 */
function membership_update_get_published_by_slug($conn, string $slug, ?array $member): ?array
{
    if (!$conn || $slug === '') {
        return null;
    }
    $s = mysqli_real_escape_string($conn, $slug);
    $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM membership_updates WHERE slug='$s' AND status='published' LIMIT 1"));
    if (!$row) {
        return null;
    }
    if (($row['access_level'] ?? '') === 'public_teaser') {
        return $row;
    }
    if ($member === null) {
        return null;
    }
    return membership_update_visible_for_member_row($row, $member) ? $row : null;
}
