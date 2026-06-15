<?php
require_once __DIR__ . '/seo_helpers.php';
require_once __DIR__ . '/seo_render.php';

if (!function_exists('seo_normalize_uri_path')) {
    function seo_normalize_uri_path($uri)
    {
        $path = parse_url((string) $uri, PHP_URL_PATH);
        $path = trim((string) $path, '/');

        // Local project may run from /irme.in.
        if (stripos($path, 'irme.in/') === 0) {
            $path = substr($path, strlen('irme.in/'));
        } elseif ($path === 'irme.in') {
            $path = '';
        }

        return trim((string) $path, '/');
    }
}

if (!function_exists('seo_get_faqs_for_page')) {
    function seo_get_faqs_for_page(array $seoData)
    {
        if (($seoData['type'] ?? '') === 'service') {
            $slug = trim((string) ($seoData['context']['service_slug'] ?? ''));
            require_once __DIR__ . '/seo_focused_admission_courses.php';
            if ($slug !== '' && seo_is_focused_admission_course($slug)) {
                if (!function_exists('seo_course_display_name')) {
                    require_once __DIR__ . '/seo_render.php';
                }
                $raw = $seoData['raw'] ?? [];
                $disp = seo_course_display_name((string) ($raw['course_name'] ?? ''), $slug);
                $canon = seo_focused_canonical_public_course_title($slug);
                if ($canon !== '') {
                    $disp = $canon;
                }

                return seo_focused_faq_entries($slug, $disp, '');
            }

            return [];
        }
        if (($seoData['type'] ?? '') === 'service_location') {
            return seo_get_course_state_faqs(
                (string) ($seoData['context']['service_slug'] ?? ''),
                (string) ($seoData['context']['location_slug'] ?? '')
            );
        }
        if (($seoData['type'] ?? '') === 'location') {
            return seo_parse_faq_json((string) ($seoData['raw']['faq_json'] ?? ''));
        }
        if (($seoData['type'] ?? '') === 'city') {
            $faqFromRow = seo_parse_faq_json((string) ($seoData['raw']['faq_json'] ?? ''));
            if (!empty($faqFromRow)) {
                return $faqFromRow;
            }
            $serviceSlug = (string) ($seoData['context']['service_slug'] ?? '');
            $locationSlug = (string) ($seoData['context']['location_slug'] ?? '');
            if ($serviceSlug !== '' && $locationSlug !== '') {
                return seo_get_course_state_faqs($serviceSlug, $locationSlug);
            }
            return [];
        }
        return [];
    }
}

if (!function_exists('seo_resolve_request')) {
    function seo_resolve_request($requestUri)
    {
        $path = seo_normalize_uri_path($requestUri);
        seo_debug_log('normalized_path', $path);
        if ($path === '') {
            return null;
        }

        $segments = array_values(array_filter(explode('/', $path), static function ($v) {
            return $v !== '';
        }));
        seo_debug_log('segments', $segments);

        $cityParam = trim((string) ($_GET['city'] ?? ''));

        // 1) Generic direct path match in SEO pages table.
        $generic = seo_get_page_by_slug($path);
        if ($generic) {
            seo_debug_log('resolved_type', 'generic');
            $data = seo_resolve_row_to_view($generic, 'generic', ['path' => '/' . $path]);
            $data['faqs'] = seo_get_faqs_for_page($data);
            return $data;
        }

        // 2) /courses/{service-slug} or /services/{service-slug}
        if (count($segments) === 2 && in_array($segments[0], ['courses', 'services'], true)) {
            $service = seo_get_service_by_slug($segments[1]);
            if ($service) {
                seo_debug_log('resolved_type', 'service');
                $data = seo_resolve_row_to_view($service, 'service', [
                    'path' => '/' . $path,
                    'service_slug' => $segments[1],
                ]);
                $data['faqs'] = seo_get_faqs_for_page($data);
                return $data;
            }
        }

        // 3) /{location}
        if (count($segments) === 1) {
            $location = seo_get_location_by_slug($segments[0]);
            if ($location) {
                seo_debug_log('resolved_type', 'location');
                $data = seo_resolve_row_to_view($location, 'location', [
                    'path' => '/' . $path,
                    'location_slug' => $segments[0],
                ]);
                if ($cityParam !== '') {
                    $stateId = (int) ($location['id'] ?? 0);
                    $cityRow = $stateId > 0 ? seo_validate_city_for_state($cityParam, $stateId) : null;
                    if ($cityRow) {
                        $data = seo_build_city_resolved_seo($data, $cityRow);
                        seo_debug_log('resolved_type', 'city');
                    }
                }
                $data['faqs'] = seo_get_faqs_for_page($data);
                return $data;
            }
        }

        // 4) /{location}/{service-or-combo}
        if (count($segments) === 2) {
            $serviceSlug = $segments[1];
            if (preg_match('/^(.+)-(admission|course|college)$/', $serviceSlug, $m)) {
                $serviceSlug = $m[1];
            }
            seo_debug_log('parsed_service_slug', $serviceSlug);
            seo_debug_log('parsed_location_slug', $segments[0]);

            $serviceLocation = seo_get_service_location_page($serviceSlug, $segments[0]);
            if ($serviceLocation) {
                seo_debug_log('resolved_type', 'service_location');
                $data = seo_resolve_row_to_view($serviceLocation, 'service_location', [
                    'path' => '/' . $path,
                    'location_slug' => $segments[0],
                    'service_slug' => $serviceSlug,
                ]);
                if ($cityParam !== '') {
                    $stateId = (int) ($serviceLocation['state_id'] ?? 0);
                    $cityRow = $stateId > 0 ? seo_validate_city_for_state($cityParam, $stateId) : null;
                    if ($cityRow) {
                        $data = seo_build_city_resolved_seo($data, $cityRow);
                        seo_debug_log('resolved_type', 'city');
                    }
                }
                $data['faqs'] = seo_get_faqs_for_page($data);
                return $data;
            }
        }

        // 5) Fallback generic lookup by last slug segment.
        $fallback = seo_get_page_by_slug(end($segments));
        if ($fallback) {
            seo_debug_log('resolved_type', 'generic_fallback');
            $data = seo_resolve_row_to_view($fallback, 'generic', ['path' => '/' . $path]);
            $data['faqs'] = seo_get_faqs_for_page($data);
            return $data;
        }

        seo_debug_log('resolved_type', 'not_found');
        return null;
    }
}
