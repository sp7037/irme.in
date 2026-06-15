<?php
/**
 * Core static marketing pages (indexable) — complements course/state SEO sitemaps.
 */
define('IRME_SITEMAP_MODE', true);
define('IRME_CANONICAL_HOST', 'irme.in');
require_once __DIR__ . '/include/sitemap_helpers.php';

$lastmod = gmdate('Y-m-d');
$paths = [
    '/',
    '/about.php',
    '/contact.php',
    '/cms_ed.php',
    '/cms-ed-book',
    '/courses.php',
    '/mbbs-abroad/',
    '/telemedicine.php',
    '/approvals.php',
    '/reviews.php',
    '/enquiry.php',
    '/shop/',
    '/membership.php',
];

$entries = [];
$seen = [];
foreach ($paths as $path) {
    $loc = seo_absolute_url($path);
    if (isset($seen[$loc])) {
        continue;
    }
    $seen[$loc] = true;
    $entries[] = [
        'loc' => $loc,
        'lastmod' => $lastmod,
        'changefreq' => 'weekly',
        'priority' => $path === '/' ? '1.0' : ($path === '/membership.php' ? '0.85' : '0.75'),
    ];
}

sitemap_render_urlset($entries);
