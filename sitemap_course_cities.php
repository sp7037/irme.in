<?php
define('IRME_SITEMAP_MODE', true);
define('IRME_CANONICAL_HOST', 'irme.in');
require_once __DIR__ . '/include/sitemap_helpers.php';

// Avoid stale intermediary caches while verifying deployments (CDN/proxy honouring varies).
header('Cache-Control: no-store, no-cache, must-revalidate');

$rows = seo_fetch_published_course_city_pages_for_sitemap();
$entries = [];
$seen = [];
foreach ($rows as $row) {
    $loc = seo_course_city_row_sitemap_loc($row);
    if ($loc === '') {
        continue;
    }
    if (isset($seen[$loc])) {
        continue;
    }
    $seen[$loc] = true;
    $entries[] = [
        'loc' => $loc,
        'lastmod' => sitemap_lastmod($row),
        'changefreq' => 'weekly',
        'priority' => sitemap_priority_from_score($row['priority_score'] ?? null, '0.65'),
    ];
}

sitemap_render_urlset($entries);
