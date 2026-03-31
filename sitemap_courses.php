<?php
define('IRME_SITEMAP_MODE', true);
define('IRME_CANONICAL_HOST', 'irme.in');
require_once __DIR__ . '/include/sitemap_helpers.php';

$rows = seo_fetch_published_courses();
$entries = [];
$seen = [];
foreach ($rows as $row) {
    if (!seo_is_indexable($row)) {
        continue;
    }
    $slug = trim((string) ($row['course_slug'] ?? ''));
    if ($slug === '') {
        continue;
    }
    $loc = seo_course_url($slug);
    if (isset($seen[$loc])) {
        continue;
    }
    $seen[$loc] = true;
    $entries[] = [
        'loc' => $loc,
        'lastmod' => sitemap_lastmod($row),
        'changefreq' => 'weekly',
        'priority' => '0.80',
    ];
}

sitemap_render_urlset($entries);
