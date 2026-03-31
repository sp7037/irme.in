<?php
/**
 * Phase 4 — load active membership benefits for public contexts (apply / renew / success).
 */
require_once __DIR__ . '/membership_html_sanitize.php';

/**
 * @return list<array<string,mixed>>
 */
function membership_benefits_audience_types_for_context(string $context, string $feeType = ''): array
{
    $types = ['all'];
    if ($context === 'apply') {
        $types[] = 'applicant';
        $types[] = 'book_buyer';
    } elseif ($context === 'renew') {
        $types[] = 'active_member';
        $types[] = 'renewal';
    } elseif ($context === 'success') {
        $types[] = 'active_member';
        $types[] = 'new_member';
        if ($feeType === 'discounted') {
            $types[] = 'book_buyer';
        }
    }
    return array_values(array_unique($types));
}

/**
 * Fetch active benefits for a page context.
 *
 * @return list<array<string,mixed>>
 */
function membership_benefits_fetch_for_context($conn, string $context, string $feeType = ''): array
{
    $rows = [];
    if (!$conn) {
        return $rows;
    }
    $chk = mysqli_query($conn, "SHOW TABLES LIKE 'membership_benefits'");
    if (!$chk || mysqli_num_rows($chk) === 0) {
        return $rows;
    }
    $types = membership_benefits_audience_types_for_context($context, $feeType);
    $sql = 'SELECT * FROM membership_benefits WHERE is_active=1 ORDER BY sort_order ASC, id ASC';
    $r = mysqli_query($conn, $sql);
    if (!$r) {
        return $rows;
    }
    while ($row = mysqli_fetch_assoc($r)) {
        $aud = isset($row['audience_type']) ? (string) $row['audience_type'] : 'all';
        if ($aud !== 'all' && !in_array($aud, $types, true)) {
            continue;
        }
        $rows[] = $row;
    }
    return $rows;
}

/**
 * URL-friendly slug from title.
 */
function membership_benefits_slugify(string $title): string
{
    $s = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $title), '-'));
    if ($s === '') {
        $s = 'benefit-' . substr(sha1((string) microtime(true)), 0, 8);
    }
    return substr($s, 0, 90);
}
