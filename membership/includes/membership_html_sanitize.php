<?php
/**
 * Phase 4 — constrain DB-stored HTML for member-facing output (reduce XSS).
 * Admin editors are trusted; stored content is still sanitized on public render.
 */

/**
 * Allow a small safe subset of tags for benefits / bulletin bodies.
 */
function membership_sanitize_public_html(string $html): string
{
    $html = trim($html);
    if ($html === '') {
        return '';
    }
    $allowed = '<p><br><br/><strong><b><em><i><u><ul><ol><li><h2><h3><h4><blockquote><a><div><span>';
    $out = strip_tags($html, $allowed);
    // Remove javascript:/data: in href/src (best-effort).
    $out = preg_replace_callback(
        '/<a\s+([^>]*?)>/i',
        static function (array $m): string {
            $inner = $m[1];
            if (preg_match('/\bhref\s*=\s*("\s*javascript:|\'\s*javascript:|javascript:|\s*data:)/i', $inner)) {
                return '<a>';
            }
            return '<a ' . $inner . '>';
        },
        $out
    );
    return $out;
}

/**
 * Plain text for email teaser lines (no HTML).
 */
function membership_plain_teaser(?string $text, int $maxLen = 400): string
{
    $t = trim(strip_tags((string) $text));
    if ($t === '') {
        return '';
    }
    if (function_exists('mb_substr')) {
        return mb_strlen($t) > $maxLen ? mb_substr($t, 0, $maxLen) . '…' : $t;
    }
    return strlen($t) > $maxLen ? substr($t, 0, $maxLen) . '…' : $t;
}
