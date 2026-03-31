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
            $title = $stateName . ' Medical & Paramedical Admission Guidance | IRME';
        }
        if ($h1 === '' || $h1 === $stateName || ($slugTitle !== '' && $h1 === $slugTitle)) {
            $h1 = $stateName . ' – Courses & Admission Guidance';
        }
        if ($metaDescription === '') {
            $metaDescription = 'Explore medical, paramedical and healthcare course admission guidance in ' . $stateName
                . ' with IRME. Get eligibility, process and application support.';
            $metaDescription = mb_substr($metaDescription, 0, 160);
        }
        if ($metaKeywords === '') {
            $metaKeywords = 'IRME Institute, ' . $stateName . ', admission, paramedical courses, healthcare courses';
        }

        return [$title, $h1, $metaDescription, $metaKeywords];
    }
}

if (!function_exists('seo_render_meta_tags')) {
    function seo_render_meta_tags(array $seoData)
    {
        $out = [];
        if (!empty($seoData['robots'])) {
            $out[] = '<meta name="robots" content="' . seo_safe_output($seoData['robots']) . '">';
        }
        return implode("\n", $out);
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
            $label = seo_course_display_name((string) ($row['course_name'] ?? ''), $courseSlug);
            $links[] = [
                'title' => $label . ' in ' . $cityName,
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
        $courseLabel = seo_course_display_name('', $courseSlug);
        foreach ($cities as $city) {
            $citySlug = trim((string) ($city['city_slug'] ?? ''));
            $cityName = trim((string) ($city['city_name'] ?? ''));
            if ($citySlug === '' || $cityName === '' || $citySlug === $currentCitySlug) {
                continue;
            }
            $links[] = [
                'title' => $courseLabel . ' in ' . $cityName,
                'url' => seo_build_city_course_url($stateSlug, $courseSlug, $citySlug),
            ];
            if (count($links) >= max(1, min(10, $limit))) {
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
                 LIMIT 8",
                's',
                $serviceSlug
            );
            foreach ($rows as $row) {
                $links['course_by_state'][] = [
                    'title' => (string) ($row['title'] ?: ($serviceSlug . ' Admission in ' . $row['state_name'])),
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
                $links['state_courses'][] = [
                    'title' => (string) ($row['title'] ?: (seo_course_display_name((string) ($row['course_name'] ?? ''), (string) ($row['course_slug'] ?? '')) . ' in ' . ucwords(str_replace('-', ' ', $locationSlug)))),
                    'url' => seo_course_state_url($locationSlug, $row['course_slug']),
                ];
            }
        } elseif (($seoData['type'] ?? '') === 'service_location' && $serviceSlug !== '' && $locationSlug !== '') {
            $maybeAddStaticHub($serviceSlug);
            $links['parents'][] = [
                'title' => 'View ' . ucwords(str_replace('-', ' ', $serviceSlug)) . ' Course Page',
                'url' => seo_course_url($serviceSlug),
            ];
            $links['parents'][] = [
                'title' => 'Explore ' . ucwords(str_replace('-', ' ', $locationSlug)),
                'url' => seo_state_url($locationSlug),
            ];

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
                $links['same_state_other_courses'][] = [
                    'title' => (string) ($row['title'] ?: (seo_course_display_name((string) ($row['course_name'] ?? ''), (string) ($row['course_slug'] ?? '')) . ' in ' . ucwords(str_replace('-', ' ', $locationSlug)))),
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
                $links['same_course_other_states'][] = [
                    'title' => (string) ($row['title'] ?: (seo_course_display_name('', $serviceSlug) . ' in ' . $row['state_name'])),
                    'url' => seo_course_state_url($row['state_slug'], $serviceSlug),
                ];
            }
        }

        if ($isCityContext && $locationSlug !== '' && $citySlug !== '') {
            // Keep separate parent-state block only on state-city pages.
            if ($serviceSlug === '') {
                $links['city_parent_state'][] = [
                    'title' => 'Explore ' . ucwords(str_replace('-', ' ', $locationSlug)),
                    'url' => seo_state_url($locationSlug),
                ];
            }

            if ($serviceSlug !== '') {
                // Course-state-city pages.
                $maybeAddStaticHub($serviceSlug);
                $links['parents'][] = [
                    'title' => 'View ' . seo_course_display_name('', $serviceSlug) . ' Course Page',
                    'url' => seo_course_url($serviceSlug),
                ];
                $links['parents'][] = [
                    'title' => 'Explore ' . ucwords(str_replace('-', ' ', $locationSlug)),
                    'url' => seo_state_url($locationSlug),
                ];
                $links['city_other_courses'] = seo_get_city_courses_for_state($locationSlug, $citySlug, $cityName, $serviceSlug, 8);
                $links['city_same_course_other_cities'] = seo_get_related_cities_for_course_state($locationSlug, $serviceSlug, $citySlug, 8);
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

        $html = '<section class="py-4"><div class="container">';

        $sections = [
            'static_program_hub' => 'IRME program overview (static hub)',
            'city_parent_state' => 'Explore Parent State Page',
            'parents' => 'Explore Parent Pages',
            'city_other_courses' => 'Other Courses In This City',
            'city_same_course_other_cities' => 'This Course In Other Cities Of This State',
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
            $html .= '<h3 class="h5 mt-3 mb-2">' . seo_safe_output($heading) . '</h3><div class="row g-2 mb-2">';
            foreach ($links[$key] as $link) {
                $html .= '<div class="col-md-6"><a class="text-decoration-none" href="' . seo_safe_output($link['url']) . '">';
                $html .= seo_safe_output($link['title']) . '</a></div>';
            }
            $html .= '</div>';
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

        if (($seoData['type'] ?? '') === 'service') {
            $list[] = ['name' => 'Courses', 'url' => seo_build_canonical_url('/courses')];
        } elseif (($seoData['type'] ?? '') === 'location') {
            $list[] = ['name' => 'Locations', 'url' => seo_build_canonical_url('/locations')];
            if (!empty($seoData['context']['city_slug']) && !empty($seoData['context']['location_slug'])) {
                $list[] = [
                    'name' => ucwords(str_replace('-', ' ', (string) $seoData['context']['location_slug'])),
                    'url' => seo_state_url((string) $seoData['context']['location_slug']),
                ];
            }
        } elseif (($seoData['type'] ?? '') === 'service_location') {
            if (!empty($seoData['context']['location_slug'])) {
                $list[] = [
                    'name' => ucwords(str_replace('-', ' ', $seoData['context']['location_slug'])),
                    'url' => seo_build_canonical_url('/' . $seoData['context']['location_slug']),
                ];
            }
        }

        $list[] = [
            'name' => $seoData['h1'] ?? $seoData['title'] ?? 'Page',
            'url' => $seoData['canonical'] ?? seo_build_canonical_url(),
        ];

        return $list;
    }
}
