<?php
/**
 * Phase 5 — Validate relative paths stored in DB (certificate uploads, future attachments).
 * Blocks directory traversal and absolute URLs.
 */
function membership_is_safe_relative_content_path(string $path): bool
{
    $path = str_replace('\\', '/', trim($path));
    if ($path === '' || $path[0] === '/' || preg_match('#\.\.(/|$)#', $path)) {
        return false;
    }
    if (preg_match('#^(https?|php|data|file):#i', $path)) {
        return false;
    }
    $allowedPrefixes = ['membership/uploads/', 'membership/uploads/certificates/'];
    foreach ($allowedPrefixes as $pfx) {
        if (strncasecmp($path, $pfx, strlen($pfx)) === 0) {
            return true;
        }
    }
    // Legacy or mis-prefixed rows: still require no traversal
    return strpos($path, '..') === false && $path[0] !== '/';
}
