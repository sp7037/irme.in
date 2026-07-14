<?php
declare(strict_types=1);

/**
 * Internal linking from legacy static course PHP pages → dynamic SEO URLs (DB).
 * Also: helpers to resolve static hub URLs for dynamic SEO pages (phase 3).
 */

require_once __DIR__ . '/seo_helpers.php';
require_once __DIR__ . '/seo_render.php';

if (!function_exists('seo_scl_course_label')) {
    /** Human label when seo_render.php (seo_course_display_name) is not loaded — e.g. static *.php course pages. */
    function seo_scl_course_label(string $courseName, string $courseSlug): string
    {
        if (function_exists('seo_course_display_name')) {
            return seo_course_display_name($courseName, $courseSlug);
        }
        $n = trim($courseName);
        if ($n !== '') {
            return $n;
        }
        $parts = preg_split('/-+/', strtolower(trim($courseSlug)), -1, PREG_SPLIT_NO_EMPTY);
        $out = [];
        foreach ($parts as $p) {
            $out[] = (strlen($p) <= 5 && ctype_alpha($p)) ? strtoupper($p) : ucfirst($p);
        }

        return $out !== [] ? implode(' ', $out) : ucwords(str_replace('-', ' ', $courseSlug));
    }
}

if (!function_exists('seo_static_course_hub_file_map')) {
    /**
     * course_slug (DB) → static PHP filename in site root. Only irregular names need entries.
     *
     * @return array<string, string>
     */
    function seo_static_course_hub_file_map(): array
    {
        return [
            'cms-ed' => 'cms_ed.php',
            'first-aid' => 'first-aid.php',
            'cupping-therapy' => 'cupping_therapy.php',
            'telemedicine' => 'telemedicine.php',
        ];
    }
}

if (!function_exists('seo_resolve_static_course_hub_href')) {
    /**
     * Public path to static program hub (e.g. /bnys.php) or null if no file.
     */
    function seo_resolve_static_course_hub_href(string $courseSlug): ?string
    {
        $slug = strtolower(trim($courseSlug, '/'));
        if ($slug === '') {
            return null;
        }
        $root = dirname(__DIR__);
        $map = seo_static_course_hub_file_map();
        $candidates = [];
        if (isset($map[$slug])) {
            $candidates[] = $map[$slug];
        }
        $candidates[] = $slug . '.php';
        $candidates[] = str_replace('-', '_', $slug) . '.php';

        foreach (array_unique($candidates) as $file) {
            if ($file === '' || strpos($file, '/') !== false || strpos($file, '\\') !== false) {
                continue;
            }
            $path = $root . DIRECTORY_SEPARATOR . $file;
            if (is_file($path)) {
                return '/' . $file;
            }
        }

        return null;
    }
}

if (!function_exists('seo_static_row_indexable')) {
    function seo_static_row_indexable(array $row): bool
    {
        return !array_key_exists('is_indexable', $row) || (string) $row['is_indexable'] === '1';
    }
}

if (!function_exists('seo_static_course_slug_candidates')) {
    /**
     * Slug variants tried against seo_courses.course_slug (order preserved).
     *
     * @param array<string, string> $slugAliases lowercased static key → DB course_slug
     *
     * @return list<string>
     */
    function seo_static_course_slug_candidates(string $courseSlug, array $slugAliases = []): array
    {
        $raw = trim($courseSlug, '/');
        if ($raw === '') {
            return [];
        }
        $key = strtolower($raw);
        $candidates = array_filter([
            $slugAliases[$key] ?? null,
            $slugAliases[$raw] ?? null,
            $key,
            str_replace('_', '-', $key),
            str_replace('-', '_', $key),
        ], static fn($v) => $v !== null && $v !== '');

        return array_values(array_unique($candidates));
    }
}

if (!function_exists('seo_static_find_seo_course')) {
    /**
     * Resolve seo_courses row by slug or aliases / underscore variant.
     *
     * @param array<string, string> $slugAliases requested key → DB course_slug
     */
    function seo_static_find_seo_course(string $courseSlug, array $slugAliases = []): ?array
    {
        foreach (seo_static_course_slug_candidates($courseSlug, $slugAliases) as $slug) {
            $row = seo_select_one('SELECT * FROM seo_courses WHERE course_slug = ? LIMIT 1', 's', $slug);
            if (!$row) {
                continue;
            }
            if (!seo_is_page_published($row) || !seo_static_row_indexable($row)) {
                continue;
            }

            return $row;
        }

        return null;
    }
}

if (!function_exists('seo_static_course_hub_debug_comment')) {
    /**
     * HTML comment for troubleshooting (view page source). Enable with options['debug' => true].
     */
    function seo_static_course_hub_debug_comment(string $courseSlug, array $options = []): string
    {
        $slugAliases = (array) ($options['slug_aliases'] ?? []);
        $lines = [];

        if (!seo_db()) {
            $lines[] = 'DB: mysqli $conn is null — include/config.php did not connect. SEO link block cannot load.';
        } else {
            $lines[] = 'DB: connected.';
        }

        $tried = seo_static_course_slug_candidates($courseSlug, $slugAliases);
        $lines[] = 'Tried seo_courses.course_slug: ' . ($tried === [] ? '(empty input)' : implode(', ', $tried));

        $matchedRow = null;
        foreach ($tried as $slug) {
            $row = seo_select_one(
                'SELECT id, course_slug, course_name, is_active, is_published, is_indexable FROM seo_courses WHERE course_slug = ? LIMIT 1',
                's',
                $slug
            );
            if ($row) {
                $matchedRow = $row;
                break;
            }
        }

        if (!$matchedRow) {
            $lines[] = 'No seo_courses row matched. Fix: admin SEO courses must use one of the slugs above, or pass slug_aliases in render_course_related_seo_links().';
        } else {
            $lines[] = sprintf(
                'Found row id=%s slug=%s is_active=%s is_published=%s is_indexable=%s',
                $matchedRow['id'] ?? '',
                $matchedRow['course_slug'] ?? '',
                $matchedRow['is_active'] ?? '',
                $matchedRow['is_published'] ?? '',
                $matchedRow['is_indexable'] ?? ''
            );
            if (!seo_is_page_published($matchedRow)) {
                $lines[] = 'BLOCKED for links: seo_is_page_published() is false — set is_active=1 and is_published=1 on seo_courses.';
            }
            if (!seo_static_row_indexable($matchedRow)) {
                $lines[] = 'BLOCKED for links: is_indexable must be 1 on seo_courses.';
            }
            $cid = (int) ($matchedRow['id'] ?? 0);
            $dbSlug = (string) ($matchedRow['course_slug'] ?? '');
            $cname = (string) ($matchedRow['course_name'] ?? '');
            if ($cid > 0 && $dbSlug !== '' && seo_is_page_published($matchedRow) && seo_static_row_indexable($matchedRow)) {
                $n = count(seo_static_fetch_course_state_link_rows($cid, $dbSlug, $cname));
                $lines[] = 'Eligible course_state_pages (published/indexable + state ok): ' . $n;
                if ($n === 0) {
                    $lines[] = 'Add rows in course_state_pages for this course_id with is_active=1, is_published=1, is_indexable=1, or fix state is_excluded.';
                }
            }
        }

        // Single-line comment avoids invalid sequences in HTML comments.
        $text = 'seo_static_course_links · ' . implode(' · ', $lines);

        return "\n<!-- " . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . " -->\n";
    }
}

if (!function_exists('seo_static_fetch_course_state_link_rows')) {
    /**
     * @return list<array{url:string,title:string,state_slug:string}>
     */
    function seo_static_fetch_course_state_link_rows(int $courseId, string $courseSlug, string $courseName): array
    {
        if (!seo_table_exists('course_state_pages') || !seo_table_exists('seo_states')) {
            return [];
        }
        $rows = seo_select_all(
            "SELECT csp.title, ss.state_slug, ss.state_name
             FROM course_state_pages csp
             INNER JOIN seo_courses sc ON sc.id = csp.course_id
             INNER JOIN seo_states ss ON ss.id = csp.state_id
             WHERE csp.course_id = ?
               AND csp.is_active = 1 AND csp.is_published = 1 AND csp.is_indexable = 1
               AND sc.is_active = 1 AND sc.is_published = 1 AND sc.is_indexable = 1
               AND ss.is_active = 1 AND ss.is_excluded = 0
             ORDER BY ss.state_name ASC",
            'i',
            $courseId
        );
        $out = [];
        $seen = [];
        foreach ($rows as $row) {
            $stateSlug = trim((string) ($row['state_slug'] ?? ''));
            if ($stateSlug === '') {
                continue;
            }
            $url = seo_course_state_url($stateSlug, $courseSlug);
            if (isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;
            $title = trim((string) ($row['title'] ?? ''));
            if ($title === '') {
                $disp = seo_scl_course_label($courseName, $courseSlug);
                $title = $disp . ' Admission in ' . trim((string) ($row['state_name'] ?? ucwords(str_replace('-', ' ', $stateSlug))));
            }
            $out[] = ['url' => $url, 'title' => $title, 'state_slug' => $stateSlug];
        }

        return $out;
    }
}

if (!function_exists('seo_static_course_city_table_columns')) {
    /** @return array<string, true> */
    function seo_static_course_city_table_columns(): array
    {
        $db = seo_db();
        if (!$db || !seo_table_exists('course_city_pages')) {
            return [];
        }
        $out = [];
        $res = mysqli_query($db, 'SHOW COLUMNS FROM course_city_pages');
        while ($res && ($row = mysqli_fetch_assoc($res))) {
            $out[(string) $row['Field']] = true;
        }

        return $out;
    }
}

if (!function_exists('seo_static_fetch_course_city_link_rows')) {
    /**
     * @return list<array{state_name:string,state_slug:string,city_name:string,city_slug:string,url:string,title:string}>
     */
    function seo_static_fetch_course_city_link_rows(int $courseId, string $courseSlug, int $limit = 48): array
    {
        $cols = seo_static_course_city_table_columns();
        if ($cols === [] || empty($cols['course_id']) || empty($cols['state_id'])) {
            return [];
        }
        $hasCityId = !empty($cols['city_id']) && seo_table_exists('seo_cities');
        $lim = (int) max(1, min(200, $limit));

        if ($hasCityId) {
            $sql = "SELECT ss.state_slug, ss.state_name,
                    IFNULL(ci.city_slug, '') AS city_slug,
                    IFNULL(ci.city_name, '') AS city_name
                FROM course_city_pages ccp
                INNER JOIN seo_courses sc ON sc.id = ccp.course_id
                INNER JOIN seo_states ss ON ss.id = ccp.state_id
                LEFT JOIN seo_cities ci ON ci.id = ccp.city_id
                WHERE ccp.course_id = ?
                  AND ccp.is_active = 1 AND ccp.is_published = 1 AND ccp.is_indexable = 1
                  AND sc.is_active = 1 AND sc.is_published = 1
                  AND (sc.is_indexable = 1 OR sc.course_slug = 'mbbs-abroad')
                  AND ss.is_active = 1 AND ss.is_excluded = 0
                  AND (ci.id IS NULL OR ci.is_active = 1)
                ORDER BY ss.state_name ASC, IFNULL(ci.city_name, '') ASC
                LIMIT {$lim}";
        } elseif (!empty($cols['city_slug'])) {
            $nameExpr = !empty($cols['city_name']) ? 'ccp.city_name' : "''";
            $sql = "SELECT ss.state_slug, ss.state_name,
                    ccp.city_slug AS city_slug,
                    {$nameExpr} AS city_name
                FROM course_city_pages ccp
                INNER JOIN seo_courses sc ON sc.id = ccp.course_id
                INNER JOIN seo_states ss ON ss.id = ccp.state_id
                WHERE ccp.course_id = ?
                  AND ccp.is_active = 1 AND ccp.is_published = 1 AND ccp.is_indexable = 1
                  AND sc.is_active = 1 AND sc.is_published = 1
                  AND (sc.is_indexable = 1 OR sc.course_slug = 'mbbs-abroad')
                  AND ss.is_active = 1 AND ss.is_excluded = 0
                ORDER BY ss.state_name ASC, city_name ASC
                LIMIT {$lim}";
        } else {
            return [];
        }

        $rows = seo_select_all($sql, 'i', $courseId);
        $out = [];
        $seen = [];
        foreach ($rows as $row) {
            $stateSlug = trim((string) ($row['state_slug'] ?? ''));
            $citySlug = trim((string) ($row['city_slug'] ?? ''));
            if ($stateSlug === '' || $citySlug === '') {
                continue;
            }
            $url = seo_course_state_url($stateSlug, $courseSlug) . '?city=' . rawurlencode($citySlug);
            if (isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;
            $cityName = trim((string) ($row['city_name'] ?? ''));
            if ($cityName === '') {
                $cityName = ucwords(str_replace('-', ' ', $citySlug));
            }
            $disp = seo_scl_course_label('', $courseSlug);
            $title = $disp . ' in ' . $cityName . ', ' . trim((string) ($row['state_name'] ?? ''));
            $out[] = [
                'state_name' => (string) ($row['state_name'] ?? ''),
                'state_slug' => $stateSlug,
                'city_name' => $cityName,
                'city_slug' => $citySlug,
                'url' => $url,
                'title' => $title,
            ];
        }

        return $out;
    }
}

if (!function_exists('seo_fetch_course_city_links_for_course_state')) {
    /**
     * City links for one course × one state (course_city_pages + seo_cities), for dynamic
     * course-state pages e.g. /karnataka/bnys-admission → ?city=bengaluru
     *
     * Filters match seo_static_fetch_course_city_link_rows (active/published/indexable only).
     * Does not require canonical_url, content_html, quality_score, or source_page_path.
     *
     * @return list<array{title:string,url:string}>
     */
    function seo_fetch_course_city_links_for_course_state(string $stateSlug, string $courseSlug, int $limit = 16): array
    {
        $stateSlug = trim($stateSlug);
        $courseSlug = trim($courseSlug);
        if ($stateSlug === '' || $courseSlug === '' || !seo_table_exists('course_city_pages')) {
            return [];
        }
        $cols = seo_static_course_city_table_columns();
        if ($cols === [] || empty($cols['course_id']) || empty($cols['state_id'])) {
            return [];
        }
        $lim = (int) max(1, min(50, $limit));

        $excludedSql = '';
        if (function_exists('seo_city_has_is_excluded_column') && seo_city_has_is_excluded_column()) {
            $excludedSql = ' AND (ci.id IS NULL OR ci.is_excluded = 0)';
        }

        $cityJoin = '';
        $citySelect = '';
        if (!empty($cols['city_id']) && seo_table_exists('seo_cities')) {
            $cityJoin = 'LEFT JOIN seo_cities ci ON ci.id = ccp.city_id';
            $citySelect = "IFNULL(ci.city_slug, '') AS city_slug, IFNULL(ci.city_name, '') AS city_name";
        } elseif (!empty($cols['seo_city_id']) && seo_table_exists('seo_cities')) {
            $cityJoin = 'LEFT JOIN seo_cities ci ON ci.id = ccp.seo_city_id';
            $citySelect = "IFNULL(ci.city_slug, '') AS city_slug, IFNULL(ci.city_name, '') AS city_name";
        }

        if ($cityJoin !== '' && $citySelect !== '') {
            $sql = "SELECT ss.state_slug, ss.state_name, {$citySelect}
                FROM course_city_pages ccp
                INNER JOIN seo_courses sc ON sc.id = ccp.course_id
                INNER JOIN seo_states ss ON ss.id = ccp.state_id
                {$cityJoin}
                WHERE ss.state_slug = ?
                  AND sc.course_slug = ?
                  AND ccp.is_active = 1 AND ccp.is_published = 1 AND ccp.is_indexable = 1
                  AND sc.is_active = 1 AND sc.is_published = 1
                  AND (sc.is_indexable = 1 OR sc.course_slug = 'mbbs-abroad')
                  AND ss.is_active = 1 AND ss.is_excluded = 0
                  AND (ci.id IS NULL OR ci.is_active = 1)
                  {$excludedSql}
                ORDER BY IFNULL(ci.city_name, '') ASC
                LIMIT {$lim}";
            $rows = seo_select_all($sql, 'ss', $stateSlug, $courseSlug);
        } elseif (!empty($cols['city_slug'])) {
            $nameExpr = !empty($cols['city_name']) ? 'ccp.city_name' : "''";
            $sql = "SELECT ss.state_slug, ss.state_name,
                    ccp.city_slug AS city_slug,
                    {$nameExpr} AS city_name
                FROM course_city_pages ccp
                INNER JOIN seo_courses sc ON sc.id = ccp.course_id
                INNER JOIN seo_states ss ON ss.id = ccp.state_id
                WHERE ss.state_slug = ?
                  AND sc.course_slug = ?
                  AND ccp.is_active = 1 AND ccp.is_published = 1 AND ccp.is_indexable = 1
                  AND sc.is_active = 1 AND sc.is_published = 1
                  AND (sc.is_indexable = 1 OR sc.course_slug = 'mbbs-abroad')
                  AND ss.is_active = 1 AND ss.is_excluded = 0
                ORDER BY city_name ASC
                LIMIT {$lim}";
            $rows = seo_select_all($sql, 'ss', $stateSlug, $courseSlug);
        } else {
            return [];
        }

        $out = [];
        $seen = [];
        foreach ($rows as $row) {
            $st = trim((string) ($row['state_slug'] ?? ''));
            $citySlug = trim((string) ($row['city_slug'] ?? ''));
            if ($st === '' || $citySlug === '') {
                continue;
            }
            $url = seo_course_state_url($st, $courseSlug) . '?city=' . rawurlencode($citySlug);
            if (isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;
            $cityName = trim((string) ($row['city_name'] ?? ''));
            if ($cityName === '') {
                $cityName = ucwords(str_replace('-', ' ', $citySlug));
            }
            $title = seo_link_course_admission_in_city('', $courseSlug, $cityName);
            $out[] = ['title' => $title, 'url' => $url];
        }

        return $out;
    }
}

if (!function_exists('render_course_related_seo_links')) {
    /**
     * Renders a dedicated internal-linking block for static course hub pages.
     *
     * Options:
     * - slug_aliases (array): extra slug → DB course_slug mappings
     * - show_states (bool, default true): Phase 1 — course_state_pages
     * - show_cities (bool, default false): Phase 2 — course_city_pages (grouped by state)
     * - states_heading (string|null): override "Explore {Course} Admission by State"
     * - cities_heading (string|null): override "Popular cities for {Course}"
     * - city_max_total (int, default 36): cap city links
     * - city_max_per_state (int, default 6): cap per state group
     * - max_states_for_cities (int, default 12): max state subsections
     * - section_class (string): extra CSS class on outer section
     * - list_columns (string): Bootstrap col class for list items (default col-md-4 col-sm-6)
     * - debug (bool): if true, append HTML comment (View Source) explaining DB/slug/eligible page counts when block is empty
     */
    function render_course_related_seo_links(string $courseSlug, array $options = []): string
    {
        $slugAliases = (array) ($options['slug_aliases'] ?? []);
        $showStates = (bool) ($options['show_states'] ?? true);
        $showCities = (bool) ($options['show_cities'] ?? false);
        $cityMaxTotal = (int) ($options['city_max_total'] ?? 36);
        $cityMaxPerState = (int) ($options['city_max_per_state'] ?? 6);
        $maxStatesForCities = (int) ($options['max_states_for_cities'] ?? 12);
        $sectionClass = trim((string) ($options['section_class'] ?? 'seo-static-hub-links py-4 bg-light border-top'));
        $colClass = trim((string) ($options['list_columns'] ?? 'col-md-4 col-sm-6'));
        $debug = !empty($options['debug']);

        $course = seo_static_find_seo_course($courseSlug, $slugAliases);
        if (!$course) {
            return $debug ? seo_static_course_hub_debug_comment($courseSlug, $options) : '';
        }
        $courseId = (int) ($course['id'] ?? 0);
        $dbSlug = trim((string) ($course['course_slug'] ?? ''));
        $courseName = trim((string) ($course['course_name'] ?? ''));
        if ($courseId <= 0 || $dbSlug === '') {
            return $debug ? seo_static_course_hub_debug_comment($courseSlug, $options) : '';
        }

        $dispName = seo_scl_course_label($courseName, $dbSlug);

        $statesHeading = $options['states_heading'] ?? null;
        if (!is_string($statesHeading) || $statesHeading === '') {
            $statesHeading = 'Explore ' . $dispName . ' Admission by State';
        }
        $citiesHeading = $options['cities_heading'] ?? null;
        if (!is_string($citiesHeading) || $citiesHeading === '') {
            $citiesHeading = 'Popular cities for ' . $dispName;
        }

        $html = '<section class="' . seo_safe_output($sectionClass) . '" aria-label="Related admission pages"><div class="container">';

        $hasBlock = false;

        if ($showStates) {
            $stateLinks = seo_static_fetch_course_state_link_rows($courseId, $dbSlug, $courseName);
            if ($stateLinks !== []) {
                $hasBlock = true;
                $html .= '<h2 class="h4 mb-3">' . seo_safe_output($statesHeading) . '</h2>';
                $html .= '<nav aria-label="Admission by state"><ul class="row list-unstyled g-2 mb-0">';
                foreach ($stateLinks as $link) {
                    $html .= '<li class="' . seo_safe_output($colClass) . '">';
                    $html .= '<a class="text-decoration-none d-block py-1" href="' . seo_safe_output($link['url']) . '">';
                    $html .= seo_safe_output($link['title']);
                    $html .= '</a></li>';
                }
                $html .= '</ul></nav>';
            }
        }

        if ($showCities) {
            $cityRows = seo_static_fetch_course_city_link_rows($courseId, $dbSlug, $cityMaxTotal + $cityMaxPerState * $maxStatesForCities + 20);
            if ($cityRows !== []) {
                $groups = [];
                $stateKeysSeen = [];
                $totalCities = 0;
                foreach ($cityRows as $r) {
                    if ($totalCities >= $cityMaxTotal) {
                        break;
                    }
                    $sk = $r['state_slug'];
                    if (!isset($groups[$sk])) {
                        if (count($stateKeysSeen) >= $maxStatesForCities) {
                            continue;
                        }
                        $stateKeysSeen[$sk] = true;
                        $groups[$sk] = [
                            'label' => $r['state_name'] !== '' ? $r['state_name'] : ucwords(str_replace('-', ' ', $sk)),
                            'links' => [],
                        ];
                    }
                    if (count($groups[$sk]['links']) >= $cityMaxPerState) {
                        continue;
                    }
                    $groups[$sk]['links'][] = $r;
                    $totalCities++;
                }

                if ($totalCities > 0) {
                    $hasBlock = true;
                    $html .= '<h2 class="h4 mt-4 mb-3">' . seo_safe_output($citiesHeading) . '</h2>';
                    foreach ($groups as $g) {
                        if (($g['links'] ?? []) === []) {
                            continue;
                        }
                        $html .= '<div class="mb-3"><h3 class="h6 text-muted mb-2">' . seo_safe_output((string) $g['label']) . '</h3>';
                        $html .= '<ul class="row list-unstyled g-2 mb-0">';
                        foreach ($g['links'] as $link) {
                            $html .= '<li class="' . seo_safe_output($colClass) . '">';
                            $html .= '<a class="text-decoration-none d-block py-1" href="' . seo_safe_output($link['url']) . '">';
                            $html .= seo_safe_output($link['title']);
                            $html .= '</a></li>';
                        }
                        $html .= '</ul></div>';
                    }
                }
            }
        }

        $html .= '</div></section>';

        if (!$hasBlock) {
            return $debug ? seo_static_course_hub_debug_comment($courseSlug, $options) : '';
        }

        return $html;
    }
}
