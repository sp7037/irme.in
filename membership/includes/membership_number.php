<?php
/**
 * Unique, human-readable membership numbers — not sequential-only (reduces guessing).
 * Format: IRME-CMS-{YEAR}-{RANDOM8} where RANDOM8 is hex from 4 bytes (32-bit entropy).
 */

/**
 * Build one candidate number (no DB I/O).
 *
 * @param int|null $year Calendar year prefix; defaults to current year (Asia/Kolkata via config).
 */
function membership_generate_candidate_number(?int $year = null): string
{
    $year = $year ?? (int) date('Y');
    // 4 random bytes → 8 hex chars; uppercase for consistent display / verify input.
    $suffix = strtoupper(bin2hex(random_bytes(4)));
    return 'IRME-CMS-' . $year . '-' . $suffix;
}

/**
 * Allocate a number guaranteed unique in `memberships.membership_no` (retry on collision).
 *
 * @param mysqli|null $conn
 * @return string|null Null if DB unavailable or max attempts exhausted.
 */
function membership_allocate_unique_number($conn, int $maxAttempts = 25, ?int $year = null): ?string
{
    if (!$conn || !($conn instanceof mysqli)) {
        return null;
    }
    $year = $year ?? (int) date('Y');
    $stmt = mysqli_prepare($conn, 'SELECT 1 FROM memberships WHERE membership_no = ? LIMIT 1');
    if (!$stmt) {
        return null;
    }
    for ($i = 0; $i < $maxAttempts; $i++) {
        $candidate = membership_generate_candidate_number($year);
        mysqli_stmt_bind_param($stmt, 's', $candidate);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $exists = $res && mysqli_fetch_row($res);
        if (!$exists) {
            mysqli_stmt_close($stmt);
            return $candidate;
        }
    }
    mysqli_stmt_close($stmt);
    return null;
}

/**
 * Normalize user input for lookup (trim, uppercase, strip internal spaces/dashes collapse optional).
 */
function membership_normalize_number_input(string $raw): string
{
    $s = strtoupper(trim($raw));
    $s = preg_replace('/\s+/', '', $s);
    return $s;
}
