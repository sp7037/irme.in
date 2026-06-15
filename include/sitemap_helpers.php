<?php
require_once __DIR__ . '/seo_helpers.php';

if (!function_exists('sitemap_lastmod')) {
    function sitemap_lastmod(array $row)
    {
        $ts = '';
        if (!empty($row['sitemap_lastmod_source'])) {
            $ts = (string) $row['sitemap_lastmod_source'];
        } elseif (!empty($row['updated_at'])) {
            $ts = (string) $row['updated_at'];
        } elseif (!empty($row['created_at'])) {
            $ts = (string) $row['created_at'];
        } else {
            return gmdate('Y-m-d');
        }
        $time = strtotime($ts);
        if ($time === false) {
            return gmdate('Y-m-d');
        }
        return gmdate('Y-m-d', $time);
    }
}

if (!function_exists('sitemap_priority_from_score')) {
    function sitemap_priority_from_score($score, $default = '0.70')
    {
        if (!is_numeric($score)) {
            return $default;
        }
        $n = (float) $score;
        if ($n <= 0) {
            return $default;
        }
        $mapped = max(0.10, min(1.00, $n / 100));
        return number_format($mapped, 2, '.', '');
    }
}

if (!function_exists('sitemap_render_urlset')) {
    function sitemap_render_urlset(array $entries)
    {
        header('Content-Type: application/xml; charset=UTF-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>';
        echo "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        echo "\n";
        foreach ($entries as $entry) {
            echo "  <url>\n";
            echo '    <loc>' . seo_safe_output($entry['loc']) . "</loc>\n";
            if (!empty($entry['lastmod'])) {
                echo '    <lastmod>' . seo_safe_output($entry['lastmod']) . "</lastmod>\n";
            }
            if (!empty($entry['changefreq'])) {
                echo '    <changefreq>' . seo_safe_output($entry['changefreq']) . "</changefreq>\n";
            }
            if (!empty($entry['priority'])) {
                echo '    <priority>' . seo_safe_output($entry['priority']) . "</priority>\n";
            }
            echo "  </url>\n";
        }
        echo '</urlset>';
    }
}

if (!function_exists('sitemap_render_index')) {
    function sitemap_render_index(array $entries)
    {
        header('Content-Type: application/xml; charset=UTF-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>';
        echo "\n";
        echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        echo "\n";
        foreach ($entries as $entry) {
            echo "  <sitemap>\n";
            echo '    <loc>' . seo_safe_output($entry['loc']) . "</loc>\n";
            if (!empty($entry['lastmod'])) {
                echo '    <lastmod>' . seo_safe_output($entry['lastmod']) . "</lastmod>\n";
            }
            echo "  </sitemap>\n";
        }
        echo '</sitemapindex>';
    }
}

