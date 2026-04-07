<?php
define('IRME_SITEMAP_MODE', true);
define('IRME_CANONICAL_HOST', 'irme.in');
require_once __DIR__ . '/include/sitemap_helpers.php';

$rows = seo_fetch_published_course_city_pages_for_sitemap();
$entries = [];
$seen = [];
foreach ($rows as $row) {
    $canonical = trim((string) ($row['canonical_url'] ?? ''));
    if ($canonical === '') {
        continue;
    }
    $loc = seo_normalize_public_canonical_url($canonical, '');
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
