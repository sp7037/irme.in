<?php
define('IRME_SITEMAP_MODE', true);
define('IRME_CANONICAL_HOST', 'irme.in');
require_once __DIR__ . '/include/sitemap_helpers.php';

$lastmod = gmdate('Y-m-d');
$entries = [
    ['loc' => seo_absolute_url('/sitemap-pages.xml'), 'lastmod' => $lastmod],
    ['loc' => seo_absolute_url('/sitemap-courses.xml'), 'lastmod' => $lastmod],
    ['loc' => seo_absolute_url('/sitemap-states.xml'), 'lastmod' => $lastmod],
    ['loc' => seo_absolute_url('/sitemap-course-states.xml'), 'lastmod' => $lastmod],
    ['loc' => seo_absolute_url('/sitemap-course-cities.xml'), 'lastmod' => $lastmod],
];

sitemap_render_index($entries);
