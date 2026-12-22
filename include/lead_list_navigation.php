<?php
declare(strict_types=1);

/** Keep return navigation on an approved list page within this workspace. */
function lead_list_return_url(string $candidate, string $fallback, array $otherPaths = []): string
{
    $parts = parse_url($candidate);
    if ($parts === false || preg_match('/[\x00-\x20\x7f\\\\]/', $candidate)
        || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user'])
        || !in_array($parts['path'] ?? '', array_merge([$fallback], $otherPaths), true)) {
        return $fallback;
    }

    parse_str($parts['query'] ?? '', $query);
    $query = array_filter($query, 'is_scalar');
    unset($query['return_to'], $query['export'], $query['action']);
    return $parts['path'] . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
}
