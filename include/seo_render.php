<?php
require_once __DIR__ . '/seo_helpers.php';

/**
 * State (location) pages: fill title / meta / h1 when DB values are empty or only the bare state name.
 * head.php reads $pageTitle / $pageDescription from the resolved SEO row (og + twitter use the same).
 */
if (!function_exists('seo_location_seo_fallbacks')) {
    function seo_location_seo_fallbacks(array $row, array $context, $title, $h1, $metaDescription, $metaKeywords)
    {
        $stateName = trim((string) ($row['state_name'] ?? ''));
        if ($stateName === '' && !empty($context['location_slug'])) {
            $stateName = ucwords(str_replace('-', ' ', (string) $context['location_slug']));
        }
        if ($stateName === '') {
            return [$title, $h1, $metaDescription, $metaKeywords];
        }

        $slugTitle = !empty($context['location_slug'])
            ? ucwords(str_replace('-', ' ', (string) $context['location_slug']))
            : '';
        $bareStateTitle = ($title === '' || $title === $stateName || ($slugTitle !== '' && $title === $slugTitle));

        if ($bareStateTitle) {
            $title = $stateName . ' Medical & Paramedical Admission 2026 | IRME';
        }
        if ($h1 === '' || $h1 === $stateName || ($slugTitle !== '' && $h1 === $slugTitle)) {
            $h1 = $stateName . ' – Courses & Admission Guidance 2026';
        }
        if ($metaDescription === '') {
            $metaDescription = 'Explore medical, paramedical and healthcare course admission guidance in ' . $stateName
                . ' for 2026 with IRME. Get eligibility, process and application support.';
            $metaDescription = mb_substr($metaDescription, 0, 160);
        }
        if ($metaKeywords === '') {
            $metaKeywords = 'IRME Institute, ' . $stateName . ', admission, paramedical courses, healthcare courses';
        }

        return [$title, $h1, $metaDescription, $metaKeywords];
    }
}

if (!function_exists('seo_render_meta_tags')) {
    /**
     * Extra head tags for SEO pages. Robots are output once in include/head.php via $metaRobots — do not duplicate here.
     */
    function seo_render_meta_tags(array $seoData)
    {
        return '';
    }
}

if (!function_exists('seo_render_open_graph')) {
    function seo_render_open_graph(array $seoData)
    {
        // Core OG tags already come from include/head.php.
        // Keep this for compatibility/extensions.
        return '';
    }
}

if (!function_exists('seo_render_twitter_tags')) {
    function seo_render_twitter_tags(array $seoData)
    {
        // Twitter tags are already rendered in include/head.php.
        return '';
    }
}

if (!function_exists('seo_render_schema')) {
    function seo_render_schema(array $seoData)
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => $seoData['title'] ?? '',
            'description' => $seoData['meta_description'] ?? '',
            'url' => $seoData['canonical'] ?? seo_build_canonical_url(),
        ];
        return '<script type="application/ld+json">' .
            json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) .
            '</script>';
    }
}

if (!function_exists('seo_render_breadcrumb_schema')) {
    function seo_render_breadcrumb_schema(array $breadcrumbs)
    {
        if (empty($breadcrumbs)) {
            return '';
        }
        $items = [];
        $position = 1;
        foreach ($breadcrumbs as $crumb) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => $crumb['name'],
                'item' => $crumb['url'],
            ];
        }
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items,
        ];
        return '<script type="application/ld+json">' .
            json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) .
            '</script>';
    }
}

if (!function_exists('seo_render_faq_schema')) {
    function seo_render_faq_schema(array $faqs)
    {
        if (empty($faqs)) {
            return '';
        }
        $entity = [];
        foreach ($faqs as $faq) {
            if (empty($faq['question']) || empty($faq['answer'])) {
                continue;
            }
            $entity[] = [
                '@type' => 'Question',
                'name' => $faq['question'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $faq['answer'],
                ],
            ];
        }
        if (empty($entity)) {
            return '';
        }
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entity,
        ];
        return '<script type="application/ld+json">' .
            json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) .
            '</script>';
    }
}

if (!function_exists('seo_is_city_context_page')) {
    function seo_is_city_context_page(array $seoData): bool
    {
        return !empty($seoData['context']['city_slug']) && !empty($seoData['context']['city_name']);
    }
}

if (!function_exists('seo_build_city_course_url')) {
    function seo_build_city_course_url(string $stateSlug, string $courseSlug, string $citySlug): string
    {
        return seo_course_state_url($stateSlug, $courseSlug) . '?city=' . rawurlencode($citySlug);
    }
}

if (!function_exists('seo_build_city_state_url')) {
    function seo_build_city_state_url(string $stateSlug, string $citySlug): string
    {
        return seo_state_url($stateSlug) . '?city=' . rawurlencode($citySlug);
    }
}

if (!function_exists('seo_format_course_abbreviation')) {
    function seo_format_course_abbreviation(string $token): string
    {
        $map = [
            'gnm' => 'GNM',
            'anm' => 'ANM',
            'bpt' => 'BPT',
            'dpt' => 'DPT',
            'bmlt' => 'BMLT',
            'dmlt' => 'DMLT',
            'bnys' => 'BNYS',
            'bams' => 'BAMS',
            'mbbs' => 'MBBS',
            'bems' => 'BEMS',
            'emt' => 'EMT',
            'ott' => 'OTT',
            'mlt' => 'MLT',
            'cms' => 'CMS',
            'ed' => 'ED',
            'cch' => 'CCH',
        ];
        $k = strtolower(trim($token));
        return $map[$k] ?? '';
    }
}

if (!function_exists('seo_course_display_name')) {
    function seo_course_display_name(string $courseName, string $courseSlug): string
    {
        $label = trim($courseName);
        if ($label === '') {
            $parts = array_values(array_filter(explode('-', strtolower(trim($courseSlug))), static function ($p) {
                return $p !== '';
            }));
            $words = [];
            foreach ($parts as $part) {
                $abbr = seo_format_course_abbreviation($part);
                if ($abbr !== '') {
                    $words[] = $abbr;
                } elseif ($part === 'bsc') {
                    $words[] = 'B.Sc';
                } elseif ($part === 'msc') {
                    $words[] = 'M.Sc';
                } else {
                    $words[] = ucwords($part);
                }
            }
            $label = implode(' ', $words);
        }
        return trim((string) preg_replace('/\b(admission)\s+\1\b/i', '$1', $label));
    }
}

if (!function_exists('seo_strip_trailing_admission_phrase')) {
    /**
     * Avoid "GNM Nursing Admission admission in City" when the display label already ends with "Admission".
     */
    function seo_strip_trailing_admission_phrase(string $label): string
    {
        return trim((string) preg_replace('/\s+Admission\s*$/iu', '', trim($label)));
    }
}

if (!function_exists('seo_normalize_text_with_course')) {
    /**
     * Replace slug-like course tokens (e.g. cms-ed, cms ed) with the canonical display name in titles/meta.
     */
    function seo_normalize_text_with_course(string $text, string $displayName, string $courseSlug): string
    {
        $text = trim($text);
        if ($text === '' || $displayName === '' || $courseSlug === '') {
            return $text;
        }
        $slug = trim($courseSlug);
        $variants = array_unique(array_filter([
            $slug,
            str_replace('-', ' ', $slug),
            str_replace('-', '', $slug),
        ], static function ($v) {
            return $v !== null && $v !== '';
        }));
        $out = $text;
        foreach ($variants as $v) {
            if (mb_strlen($v) < 2) {
                continue;
            }
            $out = preg_replace(
                '/(?<![A-Za-z0-9])' . preg_quote($v, '/') . '(?![A-Za-z0-9])/iu',
                $displayName,
                $out
            );
        }
        if (stripos($slug, 'cms') !== false && stripos($slug, 'ed') !== false) {
            $out = preg_replace('/\bcms\s*ed\b/iu', $displayName, $out);
            $out = preg_replace('/\bcms-ed\b/iu', $displayName, $out);
        }

        return $out;
    }
}

if (!function_exists('seo_normalize_text_with_state_slug')) {
    /**
     * Replace state slug tokens in strings with the proper state display name.
     */
    function seo_normalize_text_with_state_slug(string $text, string $stateName, string $stateSlug): string
    {
        $text = trim($text);
        if ($text === '' || $stateName === '' || $stateSlug === '') {
            return $text;
        }
        $out = preg_replace('/\b' . preg_quote($stateSlug, '/') . '\b/iu', $stateName, $text);
        $spaced = str_replace('-', ' ', $stateSlug);
        if ($spaced !== '' && $spaced !== $stateSlug) {
            $out = preg_replace('/\b' . preg_quote($spaced, '/') . '\b/iu', $stateName, $out);
        }

        return $out;
    }
}

if (!function_exists('seo_finalize_seo_view')) {
    /**
     * Single pass: human-readable course names in title/H1/meta/OG/Twitter/schema inputs; duplicate-word cleanup.
     */
    function seo_finalize_seo_view(array $seoData): array
    {
        $type = (string) ($seoData['type'] ?? '');
        $svc = trim((string) ($seoData['context']['service_slug'] ?? ''));
        $raw = $seoData['raw'] ?? [];
        $courseNameRaw = (string) ($raw['course_name'] ?? '');
        $display = '';
        if ($svc !== '') {
            $display = seo_course_display_name($courseNameRaw, $svc);
        }

        $locSlug = trim((string) ($seoData['context']['location_slug'] ?? ''));
        $stateName = trim((string) ($raw['state_name'] ?? $seoData['context']['state_name'] ?? ''));
        if ($stateName === '' && $locSlug !== '') {
            $stateName = ucwords(str_replace('-', ' ', $locSlug));
        }

        $fields = ['title', 'h1', 'meta_description', 'og_title', 'twitter_title', 'og_description', 'twitter_description'];
        foreach ($fields as $f) {
            if (empty($seoData[$f])) {
                continue;
            }
            $v = (string) $seoData[$f];
            if ($display !== '') {
                $v = seo_normalize_text_with_course($v, $display, $svc);
            }
            if ($stateName !== '' && $locSlug !== '' && in_array($type, ['location', 'service_location', 'city'], true)) {
                $v = seo_normalize_text_with_state_slug($v, $stateName, $locSlug);
            }
            $seoData[$f] = seo_clean_seo_phrase($v);
        }

        return $seoData;
    }
}

if (!function_exists('seo_link_course_admission_in_city')) {
    function seo_link_course_admission_in_city(string $courseName, string $courseSlug, string $cityName): string
    {
        $disp = seo_course_display_name($courseName, $courseSlug);
        $base = seo_strip_trailing_admission_phrase($disp);

        return trim($base) . ' admission in ' . trim($cityName);
    }
}

if (!function_exists('seo_link_course_admission_in_state')) {
    function seo_link_course_admission_in_state(string $courseName, string $courseSlug, string $stateName): string
    {
        $disp = seo_course_display_name($courseName, $courseSlug);
        $base = seo_strip_trailing_admission_phrase($disp);

        return trim($base) . ' admission in ' . trim($stateName);
    }
}

if (!function_exists('seo_link_course_in_state')) {
    /** "CMS ED in Karnataka" (no duplicate "admission"). */
    function seo_link_course_in_state(string $courseName, string $courseSlug, string $stateName): string
    {
        $disp = seo_course_display_name($courseName, $courseSlug);
        $base = seo_strip_trailing_admission_phrase($disp);

        return trim($base) . ' in ' . trim($stateName);
    }
}

if (!function_exists('seo_pretty_internal_link_title')) {
    /**
     * Prefer cleaned DB title; fallback must already be human-readable.
     */
    function seo_pretty_internal_link_title(?string $dbTitle, string $fallback, string $courseName, string $courseSlug, ?string $stateName = null, ?string $stateSlug = null): string
    {
        $disp = seo_course_display_name($courseName, $courseSlug);
        $t = trim((string) $dbTitle);
        if ($t !== '') {
            $t = seo_normalize_text_with_course($t, $disp, $courseSlug);
            if ($stateName !== null && $stateName !== '' && $stateSlug !== null && $stateSlug !== '') {
                $t = seo_normalize_text_with_state_slug($t, $stateName, $stateSlug);
            }
            $t = seo_clean_seo_phrase($t);
            if ($t !== '') {
                return $t;
            }
        }

        return $fallback;
    }
}

if (!function_exists('seo_get_city_courses_for_state')) {
    function seo_get_city_courses_for_state(string $stateSlug, string $citySlug, string $cityName, ?string $excludeCourseSlug = null, int $limit = 8): array
    {
        if ($stateSlug === '' || $citySlug === '') {
            return [];
        }
        $limit = max(1, min(10, $limit));
        $sql = "SELECT csp.title, sc.course_slug, sc.course_name
                FROM course_state_pages csp
                INNER JOIN seo_courses sc ON sc.id = csp.course_id
                INNER JOIN seo_states ss ON ss.id = csp.state_id
                WHERE ss.state_slug = ?
                  AND csp.is_active = 1 AND csp.is_published = 1 AND csp.is_indexable = 1
                  AND sc.is_active = 1 AND sc.is_published = 1 AND sc.is_indexable = 1
                  AND ss.is_active = 1 AND ss.is_excluded = 0";
        $types = 's';
        $params = [$stateSlug];
        if ($excludeCourseSlug !== null && $excludeCourseSlug !== '') {
            $sql .= " AND sc.course_slug <> ?";
            $types .= 's';
            $params[] = $excludeCourseSlug;
        }
        $sql .= " ORDER BY csp.priority_score DESC LIMIT {$limit}";
        $rows = seo_select_all($sql, $types, ...$params);

        $links = [];
        foreach ($rows as $row) {
            $courseSlug = trim((string) ($row['course_slug'] ?? ''));
            if ($courseSlug === '') {
                continue;
            }
            $links[] = [
                'title' => seo_link_course_admission_in_city((string) ($row['course_name'] ?? ''), $courseSlug, $cityName),
                'url' => seo_build_city_course_url($stateSlug, $courseSlug, $citySlug),
            ];
        }
        return $links;
    }
}

if (!function_exists('seo_get_related_cities_for_course_state')) {
    function seo_get_related_cities_for_course_state(string $stateSlug, string $courseSlug, string $currentCitySlug, int $limit = 8): array
    {
        if ($stateSlug === '' || $courseSlug === '') {
            return [];
        }
        $cities = seo_fetch_public_cities_by_state_slug($stateSlug);
        $links = [];
        foreach ($cities as $city) {
            $citySlug = trim((string) ($city['city_slug'] ?? ''));
            $cityName = trim((string) ($city['city_name'] ?? ''));
            if ($citySlug === '' || $cityName === '' || $citySlug === $currentCitySlug) {
                continue;
            }
            $links[] = [
                'title' => seo_link_course_admission_in_city('', $courseSlug, $cityName),
                'url' => seo_build_city_course_url($stateSlug, $courseSlug, $citySlug),
            ];
            if (count($links) >= max(1, min(80, $limit))) {
                break;
            }
        }
        return $links;
    }
}

if (!function_exists('seo_get_related_other_cities_in_state')) {
    function seo_get_related_other_cities_in_state(string $stateSlug, string $currentCitySlug, int $limit = 8): array
    {
        if ($stateSlug === '') {
            return [];
        }
        $cities = seo_fetch_public_cities_by_state_slug($stateSlug);
        $links = [];
        foreach ($cities as $city) {
            $citySlug = trim((string) ($city['city_slug'] ?? ''));
            $cityName = trim((string) ($city['city_name'] ?? ''));
            if ($citySlug === '' || $cityName === '' || $citySlug === $currentCitySlug) {
                continue;
            }
            $links[] = [
                'title' => $cityName,
                'url' => seo_build_city_state_url($stateSlug, $citySlug),
            ];
            if (count($links) >= max(1, min(10, $limit))) {
                break;
            }
        }
        return $links;
    }
}

if (!function_exists('seo_get_related_links')) {
    function seo_get_related_links(array $seoData)
    {
        $links = [
            'static_program_hub' => [],
            'course_by_state' => [],
            'state_courses' => [],
            'same_state_other_courses' => [],
            'same_course_other_states' => [],
            'course_state_same_state_cities' => [],
            'parents' => [],
            'city_parent_state' => [],
            'city_popular_courses' => [],
            'city_other_cities_in_state' => [],
            'city_other_courses' => [],
            'city_same_course_other_cities' => [],
        ];
        $serviceSlug = trim((string) ($seoData['context']['service_slug'] ?? ''));
        $locationSlug = trim((string) ($seoData['context']['location_slug'] ?? ''));
        $citySlug = trim((string) ($seoData['context']['city_slug'] ?? ''));
        $cityName = trim((string) ($seoData['context']['city_name'] ?? ''));
        $isCityContext = seo_is_city_context_page($seoData);
        if ($cityName === '') {
            $cityName = ucwords(str_replace('-', ' ', $citySlug));
        }

        $stateName = trim((string) ($seoData['raw']['state_name'] ?? $seoData['context']['state_name'] ?? ''));
        if ($stateName === '' && $locationSlug !== '') {
            $stateName = ucwords(str_replace('-', ' ', $locationSlug));
        }

        if (!seo_table_exists('course_state_pages') || !seo_table_exists('seo_courses') || !seo_table_exists('seo_states')) {
            return $links;
        }

        if (!function_exists('seo_resolve_static_course_hub_href')) {
            require_once __DIR__ . '/seo_static_course_links.php';
        }

        $maybeAddStaticHub = static function (string $slug) use (&$links): void {
            if (($links['static_program_hub'] ?? []) !== []) {
                return;
            }
            $slug = trim($slug, '/');
            if ($slug === '') {
                return;
            }
            if ($slug === 'mbbs-abroad') {
                $links['static_program_hub'][] = [
                    'title' => 'MBBS Abroad Guidance Overview',
                    'url' => seo_build_canonical_url('/mbbs-abroad/'),
                ];
                return;
            }
            $path = seo_resolve_static_course_hub_href($slug);
            if ($path === null) {
                return;
            }
            $disp = seo_course_display_name('', $slug);
            $links['static_program_hub'][] = [
                'title' => $disp . ' — full program overview & details',
                'url' => seo_build_canonical_url($path),
            ];
        };

        if (($seoData['type'] ?? '') === 'service' && $serviceSlug !== '') {
            $maybeAddStaticHub($serviceSlug);
            $rows = seo_select_all(
                "SELECT csp.title, ss.state_slug, ss.state_name
                 FROM course_state_pages csp
                 INNER JOIN seo_courses sc ON sc.id = csp.course_id
                 INNER JOIN seo_states ss ON ss.id = csp.state_id
                WHERE sc.course_slug = ?
                  AND csp.is_active = 1 AND csp.is_published = 1 AND csp.is_indexable = 1
                  AND sc.is_active = 1 AND sc.is_published = 1 AND sc.is_indexable = 1
                  AND ss.is_active = 1 AND ss.is_excluded = 0
                 ORDER BY csp.priority_score DESC
                 LIMIT 120",
                's',
                $serviceSlug
            );
            foreach ($rows as $row) {
                $st = trim((string) ($row['state_name'] ?? ''));
                $stSlug = trim((string) ($row['state_slug'] ?? ''));
                $fallback = seo_link_course_admission_in_state('', $serviceSlug, $st);
                $links['course_by_state'][] = [
                    'title' => seo_pretty_internal_link_title(
                        isset($row['title']) ? (string) $row['title'] : null,
                        $fallback,
                        '',
                        $serviceSlug,
                        $st,
                        $stSlug
                    ),
                    'url' => seo_course_state_url($row['state_slug'], $serviceSlug),
                ];
            }
        } elseif (($seoData['type'] ?? '') === 'location' && $locationSlug !== '') {
            $rows = seo_select_all(
                "SELECT csp.title, sc.course_slug, sc.course_name
                 FROM course_state_pages csp
                 INNER JOIN seo_courses sc ON sc.id = csp.course_id
                 INNER JOIN seo_states ss ON ss.id = csp.state_id
                WHERE ss.state_slug = ?
                  AND csp.is_active = 1 AND csp.is_published = 1 AND csp.is_indexable = 1
                  AND sc.is_active = 1 AND sc.is_published = 1 AND sc.is_indexable = 1
                  AND ss.is_active = 1 AND ss.is_excluded = 0
                 ORDER BY csp.priority_score DESC
                 LIMIT 8",
                's',
                $locationSlug
            );
            foreach ($rows as $row) {
                $cslug = (string) ($row['course_slug'] ?? '');
                $cname = (string) ($row['course_name'] ?? '');
                $fallback = seo_link_course_in_state($cname, $cslug, $stateName);
                $links['state_courses'][] = [
                    'title' => seo_pretty_internal_link_title(
                        isset($row['title']) ? (string) $row['title'] : null,
                        $fallback,
                        $cname,
                        $cslug,
                        $stateName,
                        $locationSlug
                    ),
                    'url' => seo_course_state_url($locationSlug, $row['course_slug']),
                ];
            }
        } elseif (($seoData['type'] ?? '') === 'service_location' && $serviceSlug !== '' && $locationSlug !== '') {
            if ($serviceSlug === 'mbbs-abroad') {
                $links['parents'][] = [
                    'title' => 'MBBS Abroad Guidance Overview',
                    'url' => seo_build_canonical_url('/mbbs-abroad/'),
                ];
            } else {
                $links['parents'][] = [
                    'title' => seo_course_display_name('', $serviceSlug) . ' — course overview',
                    'url' => seo_course_url($serviceSlug),
                ];
            }
            $links['parents'][] = [
                'title' => 'Explore ' . $stateName,
                'url' => seo_state_url($locationSlug),
            ];

            if ($serviceSlug !== 'mbbs-abroad') {
                $sameState = seo_select_all(
                    "SELECT csp.title, sc.course_slug, sc.course_name
                     FROM course_state_pages csp
                     INNER JOIN seo_courses sc ON sc.id = csp.course_id
                     INNER JOIN seo_states ss ON ss.id = csp.state_id
                     WHERE ss.state_slug = ?
                       AND sc.course_slug <> ?
                       AND csp.is_active = 1 AND csp.is_published = 1 AND csp.is_indexable = 1
                       AND sc.is_active = 1 AND sc.is_published = 1 AND sc.is_indexable = 1
                       AND ss.is_active = 1 AND ss.is_excluded = 0
                     ORDER BY csp.priority_score DESC
                     LIMIT 6",
                    'ss',
                    $locationSlug,
                    $serviceSlug
                );
                foreach ($sameState as $row) {
                    $cslug = (string) ($row['course_slug'] ?? '');
                    $cname = (string) ($row['course_name'] ?? '');
                    $fallback = seo_link_course_in_state($cname, $cslug, $stateName);
                    $links['same_state_other_courses'][] = [
                        'title' => seo_pretty_internal_link_title(
                            isset($row['title']) ? (string) $row['title'] : null,
                            $fallback,
                            $cname,
                            $cslug,
                            $stateName,
                            $locationSlug
                        ),
                        'url' => seo_course_state_url($locationSlug, $row['course_slug']),
                    ];
                }

                $sameCourse = seo_select_all(
                    "SELECT csp.title, ss.state_slug, ss.state_name
                     FROM course_state_pages csp
                     INNER JOIN seo_courses sc ON sc.id = csp.course_id
                     INNER JOIN seo_states ss ON ss.id = csp.state_id
                     WHERE sc.course_slug = ?
                       AND ss.state_slug <> ?
                       AND csp.is_active = 1 AND csp.is_published = 1 AND csp.is_indexable = 1
                       AND sc.is_active = 1 AND sc.is_published = 1 AND sc.is_indexable = 1
                       AND ss.is_active = 1 AND ss.is_excluded = 0
                     ORDER BY csp.priority_score DESC
                     LIMIT 6",
                    'ss',
                    $serviceSlug,
                    $locationSlug
                );
                foreach ($sameCourse as $row) {
                    $st = trim((string) ($row['state_name'] ?? ''));
                    $stSlug = trim((string) ($row['state_slug'] ?? ''));
                    $fallback = seo_link_course_in_state('', $serviceSlug, $st);
                    $links['same_course_other_states'][] = [
                        'title' => seo_pretty_internal_link_title(
                            isset($row['title']) ? (string) $row['title'] : null,
                            $fallback,
                            '',
                            $serviceSlug,
                            $st,
                            $stSlug
                        ),
                        'url' => seo_course_state_url($row['state_slug'], $serviceSlug),
                    ];
                }
            }

            // Course-state page without ?city=: show in-state city links from course_city_pages (not seo_cities alone).
            if (!$isCityContext) {
                require_once __DIR__ . '/seo_static_course_links.php';
                $cityLinkLimit = $serviceSlug === 'mbbs-abroad' ? 80 : 16;
                $links['course_state_same_state_cities'] = seo_fetch_course_city_links_for_course_state($locationSlug, $serviceSlug, $cityLinkLimit);
            }
        }

        if ($isCityContext && $locationSlug !== '' && $citySlug !== '') {
            // Keep separate parent-state block only on state-city pages.
            if ($serviceSlug === '') {
                $links['city_parent_state'][] = [
                    'title' => 'Explore ' . $stateName,
                    'url' => seo_state_url($locationSlug),
                ];
            }

            if ($serviceSlug !== '') {
                // Course-state-city pages.
                if ($serviceSlug === 'mbbs-abroad') {
                    $links['parents'][] = [
                        'title' => 'MBBS Abroad Guidance Overview',
                        'url' => seo_build_canonical_url('/mbbs-abroad/'),
                    ];
                    if ($locationSlug !== '') {
                        $links['parents'][] = [
                            'title' => 'MBBS Abroad Admission in ' . $stateName,
                            'url' => seo_course_state_url($locationSlug, $serviceSlug),
                        ];
                    }
                } else {
                    $maybeAddStaticHub($serviceSlug);
                    $links['parents'][] = [
                        'title' => seo_course_display_name('', $serviceSlug) . ' — course overview',
                        'url' => seo_course_url($serviceSlug),
                    ];
                }
                $links['parents'][] = [
                    'title' => 'Explore ' . $stateName,
                    'url' => seo_state_url($locationSlug),
                ];
                if ($serviceSlug !== 'mbbs-abroad') {
                    $links['city_other_courses'] = seo_get_city_courses_for_state($locationSlug, $citySlug, $cityName, $serviceSlug, 8);
                }
                $cityRelatedLimit = $serviceSlug === 'mbbs-abroad' ? 80 : 8;
                $links['city_same_course_other_cities'] = seo_get_related_cities_for_course_state($locationSlug, $serviceSlug, $citySlug, $cityRelatedLimit);
            } else {
                // State-city pages.
                $links['city_popular_courses'] = seo_get_city_courses_for_state($locationSlug, $citySlug, $cityName, null, 8);
                $links['city_other_cities_in_state'] = seo_get_related_other_cities_in_state($locationSlug, $citySlug, 8);
            }
        }

        return $links;
    }
}

if (!function_exists('seo_render_internal_links')) {
    function seo_render_internal_links(array $seoData)
    {
        $links = seo_get_related_links($seoData);
        $hasAny = false;
        foreach ($links as $group) {
            if (!empty($group)) {
                $hasAny = true;
                break;
            }
        }
        if (!$hasAny) {
            return '';
        }

        $stateNameForCityHeading = trim((string) ($seoData['raw']['state_name'] ?? ''));
        if ($stateNameForCityHeading === '') {
            $stateNameForCityHeading = ucwords(str_replace('-', ' ', (string) ($seoData['context']['location_slug'] ?? '')));
        }
        if ($stateNameForCityHeading === '') {
            $stateNameForCityHeading = 'This State';
        }

        $isMbbsAbroad = trim((string) ($seoData['context']['service_slug'] ?? '')) === 'mbbs-abroad';
        if ($isMbbsAbroad) {
            $html = '<section class="irme-related-links irme-related-links-mbbs py-4"><style>
.irme-related-links-mbbs .irme-link-section{margin-bottom:26px;}
.irme-related-links-mbbs .irme-link-heading{font-size:1.35rem;font-weight:700;margin:0 0 14px;color:#111827;}
.irme-related-links-mbbs .irme-link-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:12px;}
.irme-related-links-mbbs .irme-link-card{display:flex;align-items:center;gap:12px;min-height:62px;padding:13px 14px;border:1px solid #dbe7f3;border-radius:8px;background:#fff;text-decoration:none;color:#0f172a;box-shadow:0 6px 18px rgba(15,23,42,.05);transition:transform .16s ease,border-color .16s ease,box-shadow .16s ease,background .16s ease;}
.irme-related-links-mbbs .irme-link-card:hover{transform:translateY(-2px);border-color:#0b63b6;background:#f8fbff;box-shadow:0 12px 28px rgba(15,23,42,.10);color:#0b63b6;text-decoration:none;}
.irme-related-links-mbbs .irme-link-icon{flex:0 0 34px;width:34px;height:34px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;background:#eaf4ff;color:#0b63b6;font-size:15px;}
.irme-related-links-mbbs .irme-link-text{font-weight:600;line-height:1.3;}
.irme-related-links-mbbs .irme-link-note{display:block;margin-top:2px;font-size:.76rem;color:#64748b;font-weight:500;}
@media (max-width:575.98px){.irme-related-links-mbbs .irme-link-grid{grid-template-columns:1fr}.irme-related-links-mbbs .irme-link-card{min-height:58px}}
</style><div class="container-fluid px-3 px-lg-5">';
        } else {
            $html = '<section class="py-4"><div class="container">';
        }

        $sections = [
            'static_program_hub' => $isMbbsAbroad ? 'MBBS Abroad Guidance Links' : 'IRME program overview (static hub)',
            'city_parent_state' => 'Explore Parent State Page',
            'parents' => 'Explore Parent Pages',
            'course_state_same_state_cities' => $isMbbsAbroad ? 'MBBS Abroad in ' . $stateNameForCityHeading . ' Cities' : 'This Course in ' . $stateNameForCityHeading . ' Cities',
            'city_other_courses' => 'Other Courses In This City',
            'city_same_course_other_cities' => $isMbbsAbroad ? 'MBBS Abroad In Other ' . $stateNameForCityHeading . ' Cities' : 'This Course In Other Cities Of This State',
            'city_popular_courses' => 'Explore Popular Courses In This City',
            'city_other_cities_in_state' => 'Other Cities In This State',
            'same_state_other_courses' => 'Other Courses In This State',
            'same_course_other_states' => 'This Course In Other States',
            'state_courses' => 'Popular Courses In This State',
            'course_by_state' => 'Browse This Course By State',
        ];

        foreach ($sections as $key => $heading) {
            if (empty($links[$key])) {
                continue;
            }
            if ($isMbbsAbroad) {
                $isCityGroup = in_array($key, ['course_state_same_state_cities', 'city_same_course_other_cities', 'city_other_cities_in_state'], true);
                $iconClass = $isCityGroup ? 'fas fa-location-dot' : 'fas fa-compass';
                $note = $isCityGroup ? 'City guidance page' : 'Related guidance page';
                $html .= '<div class="irme-link-section">';
                $html .= '<h3 class="irme-link-heading">' . seo_safe_output($heading) . '</h3>';
                $html .= '<div class="irme-link-grid">';
                foreach ($links[$key] as $link) {
                    $html .= '<a class="irme-link-card" href="' . seo_safe_output($link['url']) . '">';
                    $html .= '<span class="irme-link-icon" aria-hidden="true"><i class="' . $iconClass . '"></i></span>';
                    $html .= '<span><span class="irme-link-text">' . seo_safe_output($link['title']) . '</span><span class="irme-link-note">' . seo_safe_output($note) . '</span></span>';
                    $html .= '</a>';
                }
                $html .= '</div></div>';
            } else {
                $html .= '<h3 class="h5 mt-3 mb-2">' . seo_safe_output($heading) . '</h3><div class="row g-2 mb-2">';
                foreach ($links[$key] as $link) {
                    $html .= '<div class="col-md-6"><a class="text-decoration-none" href="' . seo_safe_output($link['url']) . '">';
                    $html .= seo_safe_output($link['title']) . '</a></div>';
                }
                $html .= '</div>';
            }
        }
        $html .= '</div></section>';
        return $html;
    }
}

if (!function_exists('seo_build_breadcrumbs')) {
    function seo_build_breadcrumbs(array $seoData)
    {
        $homeUrl = seo_build_canonical_url('/');
        $list = [
            ['name' => 'Home', 'url' => $homeUrl],
        ];

        $type = (string) ($seoData['type'] ?? '');
        $locSlug = trim((string) ($seoData['context']['location_slug'] ?? ''));
        $stateName = trim((string) ($seoData['raw']['state_name'] ?? ''));
        if ($stateName === '') {
            $stateName = trim((string) ($seoData['context']['state_name'] ?? ''));
        }
        if ($stateName === '' && $locSlug !== '') {
            $stateName = ucwords(str_replace('-', ' ', $locSlug));
        }
        $svc = trim((string) ($seoData['context']['service_slug'] ?? ''));

        if ($type === 'service') {
            $list[] = ['name' => 'Courses', 'url' => seo_build_canonical_url('/courses')];
        } elseif ($type === 'location') {
            $list[] = ['name' => 'Locations', 'url' => seo_build_canonical_url('/locations')];
            if (!empty($seoData['context']['city_slug']) && $locSlug !== '') {
                $list[] = [
                    'name' => $stateName,
                    'url' => seo_state_url($locSlug),
                ];
            }
        } elseif ($type === 'service_location') {
            if ($locSlug !== '') {
                $list[] = [
                    'name' => $stateName,
                    'url' => seo_state_url($locSlug),
                ];
            }
        } elseif ($type === 'city') {
            $citySlug = trim((string) ($seoData['context']['city_slug'] ?? ''));
            $cityName = trim((string) ($seoData['context']['city_name'] ?? ''));
            if ($cityName === '') {
                $cityName = ucwords(str_replace('-', ' ', $citySlug));
            }
            if ($locSlug !== '') {
                $list[] = [
                    'name' => $stateName,
                    'url' => seo_state_url($locSlug),
                ];
            }
            if ($svc !== '' && $locSlug !== '') {
                $courseDisp = seo_course_display_name((string) ($seoData['raw']['course_name'] ?? ''), $svc);
                $courseDisp = seo_strip_trailing_admission_phrase($courseDisp);
                $list[] = [
                    'name' => trim($courseDisp) . ' — ' . $stateName,
                    'url' => seo_course_state_url($locSlug, $svc),
                ];
            }
            $list[] = [
                'name' => $seoData['h1'] ?? $seoData['title'] ?? 'Page',
                'url' => $seoData['canonical'] ?? seo_build_canonical_url(),
            ];

            return $list;
        }

        $list[] = [
            'name' => $seoData['h1'] ?? $seoData['title'] ?? 'Page',
            'url' => $seoData['canonical'] ?? seo_build_canonical_url(),
        ];

        return $list;
    }
}
