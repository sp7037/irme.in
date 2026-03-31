<?php
define('IRME_SITEMAP_MODE', true);
define('IRME_CANONICAL_HOST', 'irme.in');
require_once __DIR__ . '/include/sitemap_helpers.php';

$rows = seo_fetch_published_course_state_pages();
$entries = [];
$seen = [];
foreach ($rows as $row) {
    if (!seo_is_indexable($row)) {
        continue;
    }
    $stateSlug = trim((string) ($row['state_slug'] ?? ''));
    $courseSlug = trim((string) ($row['course_slug'] ?? ''));
    if ($stateSlug === '' || $courseSlug === '') {
        continue;
    }
    $loc = seo_course_state_url($stateSlug, $courseSlug);
    if (isset($seen[$loc])) {
        continue;
    }
    $seen[$loc] = true;
    $entries[] = [
        'loc' => $loc,
        'lastmod' => sitemap_lastmod($row),
        'changefreq' => 'weekly',
        'priority' => sitemap_priority_from_score($row['priority_score'] ?? null, '0.70'),
    ];
}

sitemap_render_urlset($entries);
