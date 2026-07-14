<?php
/**
 * SEO helper functions for dynamic DB-driven pages (Phase 3 deterministic mapping).
 *
 * Exact schema mapping (from provided export):
 * - seo_courses:
 *   - slug: course_slug
 *   - title: course_name / default_title_tpl
 *   - h1: default_h1_tpl
 *   - meta description: default_meta_description_tpl
 *   - canonical: canonical_url
 *   - og image: default_og_image
 *   - publish flags: is_active, is_published, is_indexable
 * - seo_states:
 *   - slug: state_slug
 *   - title: state_name
 *   - canonical: canonical_url
 *   - active flags: is_active, is_excluded
 * - course_state_pages:
 *   - relation: course_id + state_id (unique)
 *   - title/meta/h1/content: title, meta_description, h1, content_html
 *   - canonical: canonical_url
 *   - og image: og_image
 *   - FAQs: faq_json (JSON array with question/answer pairs)
 *   - publish flags: is_active, is_published, is_indexable
 */

if (!function_exists('seo_db')) {
    function seo_db()
    {
        global $conn;
        if (!isset($conn)) {
            require_once __DIR__ . '/config.php';
        }
        return $conn ?? null;
    }
}

if (!function_exists('seo_debug_enabled')) {
    function seo_debug_enabled()
    {
        return isset($_GET['seo_debug']) && $_GET['seo_debug'] === '1';
    }
}

if (!function_exists('seo_tools_access_allowed')) {
    /**
     * Allow SEO tools when:
     * 1) CLI
     * 2) local host request
     * 3) live request + ALLOW_LIVE_SEO_TOOLS + valid admin session + matching token
     */
    function seo_tools_access_allowed(): bool
    {
        if (PHP_SAPI === 'cli') {
            return true;
        }

        $host = seo_detect_host();
        if (seo_is_local_host($host)) {
            return true;
        }

        if (!defined('ALLOW_LIVE_SEO_TOOLS') || ALLOW_LIVE_SEO_TOOLS !== true) {
            return false;
        }

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        // Admin session convention used in admin bootstrap.
        $adminLoggedIn = !empty($_SESSION['aid']);
        if (!$adminLoggedIn) {
            return false;
        }

        $secret = defined('SEO_TOOLS_SECRET') ? (string) SEO_TOOLS_SECRET : '';
        if ($secret === '') {
            return false;
        }

        $provided = '';
        if (isset($_REQUEST['seo_token'])) {
            $provided = (string) $_REQUEST['seo_token'];
        } elseif (isset($_REQUEST['token'])) {
            $provided = (string) $_REQUEST['token'];
        }
        if ($provided === '') {
            return false;
        }

        return hash_equals($secret, $provided);
    }
}

if (!function_exists('seo_tools_require_access')) {
    function seo_tools_require_access(): void
    {
        if (seo_tools_access_allowed()) {
            return;
        }
        http_response_code(403);
        echo '403 Forbidden';
        exit;
    }
}

if (!function_exists('seo_debug_log')) {
    function seo_debug_log($key, $value)
    {
        if (!seo_debug_enabled()) {
            return;
        }
        if (!isset($GLOBALS['seo_debug']) || !is_array($GLOBALS['seo_debug'])) {
            $GLOBALS['seo_debug'] = [];
        }
        $GLOBALS['seo_debug'][$key] = $value;
    }
}

if (!function_exists('seo_debug_dump')) {
    function seo_debug_dump()
    {
        if (!seo_debug_enabled()) {
            return '';
        }
        $rows = $GLOBALS['seo_debug'] ?? [];
        if (empty($rows)) {
            return '';
        }

        $html = '<section class="py-3"><div class="container">';
        $html .= '<div class="alert alert-secondary"><strong>SEO Debug (local only)</strong><ul class="mb-0 mt-2">';
        foreach ($rows as $k => $v) {
            if (is_array($v)) {
                $v = json_encode($v, JSON_UNESCAPED_SLASHES);
            }
            $html .= '<li><strong>' . seo_safe_output((string) $k) . ':</strong> ' . seo_safe_output((string) $v) . '</li>';
        }
        $html .= '</ul></div></div></section>';
        return $html;
    }
}

if (!function_exists('seo_safe_output')) {
    function seo_safe_output($value)
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('seo_slugify')) {
    function seo_slugify($text)
    {
        $text = strtolower(trim((string) $text));
        $text = preg_replace('/[^a-z0-9]+/i', '-', $text);
        return trim((string) $text, '-');
    }
}

if (!function_exists('seo_table_exists')) {
    function seo_table_exists($tableName)
    {
        $db = seo_db();
        if (!$db) {
            return false;
        }

        $safe = mysqli_real_escape_string($db, $tableName);
        $sql = "SHOW TABLES LIKE '$safe'";
        $res = mysqli_query($db, $sql);
        return $res && mysqli_num_rows($res) > 0;
    }
}

if (!function_exists('seo_select_one')) {
    function seo_select_one($sql, $types = '', ...$params)
    {
        $db = seo_db();
        if (!$db) {
            return null;
        }

        $stmt = mysqli_prepare($db, $sql);
        if (!$stmt) {
            seo_debug_log('sql_prepare_error', mysqli_error($db));
            return null;
        }

        if ($types !== '') {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        return $row ?: null;
    }
}

if (!function_exists('seo_select_all')) {
    function seo_select_all($sql, $types = '', ...$params)
    {
        $db = seo_db();
        if (!$db) {
            return [];
        }

        $stmt = mysqli_prepare($db, $sql);
        if (!$stmt) {
            return [];
        }
        if ($types !== '') {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $rows = [];
        while ($res && ($row = mysqli_fetch_assoc($res))) {
            $rows[] = $row;
        }
        mysqli_stmt_close($stmt);
        return $rows;
    }
}

if (!function_exists('seo_is_page_published')) {
    function seo_is_page_published($row)
    {
        if (!$row || !is_array($row)) {
            return false;
        }

        if (array_key_exists('is_excluded', $row) && (string) $row['is_excluded'] === '1') {
            return false;
        }
        if (array_key_exists('is_published', $row) && (string) $row['is_published'] !== '1') {
            return false;
        }
        if (array_key_exists('is_active', $row) && (string) $row['is_active'] !== '1') {
            return false;
        }
        return true;
    }
}

if (!function_exists('seo_get_page_by_slug')) {
    function seo_get_page_by_slug($slug)
    {
        $slug = trim((string) $slug, '/');
        if ($slug === '') {
            return null;
        }
        if (!seo_table_exists('seo_pages')) {
            return null;
        }
        $row = seo_select_one("SELECT * FROM seo_pages WHERE slug = ? LIMIT 1", 's', $slug);
        return ($row && seo_is_page_published($row)) ? $row : null;
    }
}

if (!function_exists('seo_get_service_by_slug')) {
    function seo_get_service_by_slug($slug)
    {
        $slug = trim((string) $slug, '/');
        if ($slug === '') {
            return null;
        }
        if (!seo_table_exists('seo_courses')) {
            return null;
        }
        seo_debug_log('service_slug_query', $slug);
        $row = seo_select_one("SELECT * FROM seo_courses WHERE course_slug = ? LIMIT 1", 's', $slug);
        seo_debug_log('service_row_found', $row ? 'yes' : 'no');
        return ($row && seo_is_page_published($row)) ? $row : null;
    }
}

if (!function_exists('seo_get_location_by_slug')) {
    function seo_get_location_by_slug($slug)
    {
        $slug = trim((string) $slug, '/');
        if ($slug === '') {
            return null;
        }
        if (!seo_table_exists('seo_states')) {
            return null;
        }
        seo_debug_log('location_slug_query', $slug);
        $row = seo_select_one("SELECT * FROM seo_states WHERE state_slug = ? LIMIT 1", 's', $slug);
        seo_debug_log('location_row_found', $row ? 'yes' : 'no');
        if ($row && (string) ($row['is_excluded'] ?? '0') === '1') {
            return null;
        }
        return ($row && seo_is_page_published($row)) ? $row : null;
    }
}

if (!function_exists('seo_get_service_location_page')) {
    function seo_get_service_location_page($serviceSlug, $locationSlug)
    {
        $serviceSlug = trim((string) $serviceSlug, '/');
        $locationSlug = trim((string) $locationSlug, '/');
        if ($serviceSlug === '' || $locationSlug === '') {
            return null;
        }
        if (!seo_table_exists('course_state_pages') || !seo_table_exists('seo_courses') || !seo_table_exists('seo_states')) {
            return null;
        }

        seo_debug_log('service_location_query', $locationSlug . '/' . $serviceSlug);
        $sql = "SELECT csp.*, sc.course_slug, sc.course_name, ss.state_slug, ss.state_name
                FROM course_state_pages csp
                INNER JOIN seo_courses sc ON sc.id = csp.course_id
                INNER JOIN seo_states ss ON ss.id = csp.state_id
                WHERE sc.course_slug = ? AND ss.state_slug = ?
                LIMIT 1";
        $row = seo_select_one($sql, 'ss', $serviceSlug, $locationSlug);
        seo_debug_log('service_location_row_found', $row ? 'yes' : 'no');
        if (!$row || !seo_is_page_published($row)) {
            return null;
        }
        return $row;
    }
}

if (!function_exists('seo_value')) {
    function seo_value(array $row, array $keys, $default = '')
    {
        foreach ($keys as $k) {
            if (isset($row[$k]) && trim((string) $row[$k]) !== '') {
                return $row[$k];
            }
        }
        return $default;
    }
}

if (!function_exists('seo_detect_host')) {
    function seo_detect_host(): string
    {
        $candidates = [
            (string) ($_SERVER['HTTP_X_FORWARDED_HOST'] ?? ''),
            (string) ($_SERVER['HTTP_HOST'] ?? ''),
            (string) ($_SERVER['SERVER_NAME'] ?? ''),
        ];
        foreach ($candidates as $raw) {
            $raw = trim($raw);
            if ($raw === '') {
                continue;
            }
            // If proxy sends a chain, use first host.
            if (strpos($raw, ',') !== false) {
                $raw = trim(explode(',', $raw)[0]);
            }
            // Strip optional port.
            $host = preg_replace('/:\d+$/', '', $raw);
            if ($host !== '') {
                return strtolower($host);
            }
        }
        return 'localhost';
    }
}

if (!function_exists('seo_is_local_host')) {
    function seo_is_local_host(string $host): bool
    {
        $host = strtolower(trim($host));
        return $host === 'localhost'
            || $host === '127.0.0.1'
            || $host === '::1';
    }
}

if (!function_exists('seo_detect_scheme')) {
    function seo_detect_scheme(): string
    {
        $forwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
        if ($forwardedProto !== '') {
            $parts = explode(',', $forwardedProto);
            $proto = trim($parts[0]);
            if ($proto === 'https' || $proto === 'http') {
                return $proto;
            }
        }

        $requestScheme = strtolower((string) ($_SERVER['REQUEST_SCHEME'] ?? ''));
        if ($requestScheme === 'https' || $requestScheme === 'http') {
            return $requestScheme;
        }

        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return 'https';
        }

        $port = (int) ($_SERVER['SERVER_PORT'] ?? 0);
        if ($port === 443) {
            return 'https';
        }
        return 'http';
    }
}

if (!function_exists('seo_base_path')) {
    /**
     * URL prefix when the app is not at the web root (e.g. /irme.in on XAMPP).
     * Derived from SCRIPT_NAME so canonical/OG URLs match the real request path.
     */
    function seo_base_path()
    {
        // Prefer request-path detection so admin pages don't pollute SEO public URLs.
        $uriPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?? '';
        $uriPath = str_replace('\\', '/', $uriPath);
        if (stripos($uriPath, '/irme.in/') === 0 || strtolower($uriPath) === '/irme.in') {
            return '/irme.in';
        }

        // Fallback to script-path for uncommon deployments.
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        if (stripos($script, '/irme.in/') === 0 || strtolower($script) === '/irme.in') {
            return '/irme.in';
        }
        return '';
    }
}

if (!function_exists('seo_site_base_url')) {
    function seo_site_base_url(): string
    {
        $host = seo_detect_host();
        if (seo_is_local_host($host)) {
            $scheme = seo_detect_scheme();
            return $scheme . '://' . $host . seo_base_path();
        }

        $forcedHost = strtolower(trim((string) (defined('IRME_CANONICAL_HOST') ? IRME_CANONICAL_HOST : '')));
        if ($forcedHost !== '') {
            return 'https://' . $forcedHost . seo_base_path();
        }

        // Production public site: always https://irme.in (canonical + og:url + JSON-LD base)
        if ($host === 'irme.in' || $host === 'www.irme.in') {
            return 'https://irme.in' . seo_base_path();
        }

        $scheme = seo_detect_scheme();
        return $scheme . '://' . $host . seo_base_path();
    }
}

if (!function_exists('seo_build_canonical_url')) {
    /**
     * Absolute URL for the current host, including local subfolder (/irme.in) when applicable.
     * Matches public routes used by the SEO dispatcher and sitemap helpers.
     */
    function seo_build_canonical_url($path = '')
    {
        $baseUrl = seo_site_base_url();
        $base = seo_base_path();

        $path = trim((string) $path);
        if ($path === '') {
            $raw = strtok($_SERVER['REQUEST_URI'] ?? '/', '?') ?: '/';
            // Avoid doubling /irme.in when REQUEST_URI already includes it
            if ($base !== '' && strpos($raw, $base) === 0) {
                $path = substr($raw, strlen($base)) ?: '/';
            } else {
                $path = $raw;
            }
        }
        if ($path === '' || $path[0] !== '/') {
            $path = '/' . ltrim($path, '/');
        }

        return $baseUrl . $path;
    }
}

if (!function_exists('seo_absolute_url')) {
    function seo_absolute_url($path)
    {
        $path = '/' . ltrim((string) $path, '/');
        return seo_site_base_url() . $path;
    }
}

if (!function_exists('seo_course_url')) {
    function seo_course_url($courseSlug)
    {
        return seo_absolute_url('/courses/' . trim((string) $courseSlug, '/'));
    }
}

if (!function_exists('seo_state_url')) {
    function seo_state_url($stateSlug)
    {
        return seo_absolute_url('/' . trim((string) $stateSlug, '/'));
    }
}

if (!function_exists('seo_course_state_url')) {
    function seo_course_state_url($stateSlug, $courseSlug)
    {
        return seo_absolute_url('/' . trim((string) $stateSlug, '/') . '/' . trim((string) $courseSlug, '/') . '-admission');
    }
}

if (!function_exists('seo_course_city_public_absolute_url')) {
    /**
     * Public course×city landing URL used in sitemap and routing (canonical host + path).
     */
    function seo_course_city_public_absolute_url(string $stateSlug, string $courseSlug, string $citySlug): string
    {
        $stateSlug = trim($stateSlug, '/');
        $courseSlug = trim($courseSlug, '/');
        $citySlug = trim($citySlug);
        if ($stateSlug === '' || $courseSlug === '' || $citySlug === '') {
            return '';
        }
        $path = '/' . $stateSlug . '/' . $courseSlug . '-admission?city=' . rawurlencode($citySlug);

        return seo_normalize_public_canonical_url('', $path);
    }
}

if (!function_exists('seo_course_city_row_sitemap_loc')) {
    /**
     * Absolute loc for course_city_pages sitemap: prefer stored canonical when set; otherwise standard path.
     */
    function seo_course_city_row_sitemap_loc(array $row): string
    {
        $canon = trim((string) ($row['canonical_url'] ?? ''));
        if ($canon !== '') {
            return seo_normalize_public_canonical_url($canon, '');
        }
        $stateSlug = trim((string) ($row['state_slug'] ?? ''));
        $courseSlug = trim((string) ($row['course_slug'] ?? ''));
        $citySlug = trim((string) ($row['sitemap_city_slug'] ?? $row['city_slug'] ?? ''));

        return seo_course_city_public_absolute_url($stateSlug, $courseSlug, $citySlug);
    }
}

if (!function_exists('seo_is_localhost_url')) {
    function seo_is_localhost_url(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        return $host === 'localhost' || $host === '127.0.0.1' || $host === '::1';
    }
}

if (!function_exists('seo_effective_canonical_url')) {
    /**
     * Use DB canonical when valid; fallback to generated public URL.
     * Never surface localhost canonical on production hosts.
     */
    function seo_effective_canonical_url($storedCanonical, $fallbackPath): string
    {
        return seo_normalize_public_canonical_url((string) $storedCanonical, (string) $fallbackPath);
    }
}

if (!function_exists('seo_public_base_url')) {
    function seo_public_base_url(): string
    {
        return 'https://irme.in';
    }
}

if (!function_exists('seo_default_og_image_url')) {
    /**
     * Absolute URL for default Open Graph / Twitter image (site logo).
     */
    function seo_default_og_image_url(): string
    {
        return rtrim(seo_public_base_url(), '/') . '/images/IRME_New_Logo.webp';
    }
}

if (!function_exists('seo_effective_og_image_url')) {
    /**
     * Normalize image for og:image / twitter:image — never return bare origin-only URLs.
     *
     * @param string|null $pageImage From DB (may be empty, "/", or invalid)
     */
    function seo_effective_og_image_url($pageImage): string
    {
        $pageImage = trim((string) $pageImage);
        if ($pageImage === '' || $pageImage === '/' || $pageImage === '#') {
            return seo_default_og_image_url();
        }
        if (preg_match('#^https?://[^/]+/?$#i', $pageImage)) {
            return seo_default_og_image_url();
        }
        if (preg_match('#^https?://#i', $pageImage)) {
            return $pageImage;
        }
        $base = rtrim(seo_site_base_url(), '/');
        $path = (strpos($pageImage, '/') === 0) ? $pageImage : '/' . $pageImage;

        return $base . $path;
    }
}

if (!function_exists('seo_normalize_public_canonical_url')) {
    /**
     * Force canonical to production domain and preserve path/query.
     * - Stored localhost host is replaced with https://irme.in
     * - Relative/blank values fallback to current route path
     */
    function seo_normalize_public_canonical_url(string $candidateCanonical, string $fallbackPath = ''): string
    {
        $publicBase = rtrim(seo_public_base_url(), '/');
        $candidateCanonical = trim($candidateCanonical);
        $path = '';
        $query = '';
        $fragment = '';

        if ($candidateCanonical !== '') {
            $parts = @parse_url($candidateCanonical);
            if (is_array($parts)) {
                $path = (string) ($parts['path'] ?? '');
                $query = isset($parts['query']) ? (string) $parts['query'] : '';
                $fragment = isset($parts['fragment']) ? (string) $parts['fragment'] : '';
                $host = strtolower((string) ($parts['host'] ?? ''));

                if ($host === '' && strpos($candidateCanonical, '/') === 0) {
                    $path = $candidateCanonical;
                }
            } elseif (strpos($candidateCanonical, '/') === 0) {
                $path = $candidateCanonical;
            }
        }

        if ($path === '') {
            $fallbackPath = trim($fallbackPath);
            if ($fallbackPath === '') {
                $fallbackPath = (string) (strtok($_SERVER['REQUEST_URI'] ?? '/', '?') ?: '/');
            }
            $path = $fallbackPath;
        }

        if ($path === '' || $path[0] !== '/') {
            $path = '/' . ltrim($path, '/');
        }

        // Keep current local subfolder behavior out of public canonical.
        if (stripos($path, '/irme.in/') === 0) {
            $path = substr($path, strlen('/irme.in'));
            if ($path === '') {
                $path = '/';
            }
        } elseif (strtolower($path) === '/irme.in') {
            $path = '/';
        }

        $normalized = $publicBase . $path;
        if ($query !== '') {
            $normalized .= '?' . $query;
        }
        if ($fragment !== '') {
            $normalized .= '#' . $fragment;
        }
        return $normalized;
    }
}

if (!function_exists('seo_route_page_type')) {
    function seo_route_page_type(string $type): string
    {
        if ($type === 'service') {
            return 'course';
        }
        if ($type === 'location') {
            return 'state';
        }
        if ($type === 'service_location') {
            return 'course_state';
        }
        return 'fallback';
    }
}

if (!function_exists('seo_row_allows_index')) {
    function seo_row_allows_index(array $row): bool
    {
        $isActive = !isset($row['is_active']) || (string) $row['is_active'] === '1';
        $isPublished = !isset($row['is_published']) || (string) $row['is_published'] === '1';
        $isIndexable = !isset($row['is_indexable']) || (string) $row['is_indexable'] === '1';
        $isExcluded = isset($row['is_excluded']) && (string) $row['is_excluded'] === '1';
        return $isActive && $isPublished && $isIndexable && !$isExcluded;
    }
}

if (!function_exists('seo_course_geo_row_is_public_index_follow')) {
    /**
     * True when a course_city_pages or course_state_pages row exists and may be indexed
     * (active + published required; explicit is_indexable=0 forbids index).
     */
    function seo_course_geo_row_is_public_index_follow(?array $row): bool
    {
        if ($row === null || $row === []) {
            return false;
        }
        if (!seo_is_page_published($row)) {
            return false;
        }
        return !isset($row['is_indexable']) || (string) $row['is_indexable'] === '1';
    }
}

if (!function_exists('seo_city_context_robots_from_geo_pages')) {
    /**
     * Robots meta for ?city= URLs anchored to course+state routing.
     * Prefer course_city_pages flags; inherit from course_state_pages when no qualifying city row.
     *
     * @return array{robots:string,robots_reason:string}
     */
    function seo_city_context_robots_from_geo_pages(?array $cityPage, ?array $statePage): array
    {
        if (seo_course_geo_row_is_public_index_follow($cityPage)) {
            return ['robots' => 'index,follow', 'robots_reason' => 'course_city_pages'];
        }
        if ($cityPage !== null && is_array($cityPage)) {
            return ['robots' => 'noindex,follow', 'robots_reason' => 'course_city_not_publishable'];
        }
        if (seo_course_geo_row_is_public_index_follow($statePage)) {
            return ['robots' => 'index,follow', 'robots_reason' => 'course_state_pages_inherited'];
        }
        if ($statePage !== null && is_array($statePage)) {
            return ['robots' => 'noindex,follow', 'robots_reason' => 'course_state_not_publishable'];
        }

        return ['robots' => 'noindex,follow', 'robots_reason' => 'no_qualifying_geo_page'];
    }
}

if (!function_exists('seo_city_row_has_specific_seo')) {
    function seo_city_row_has_specific_seo(array $cityRow): bool
    {
        $title = trim((string) seo_value($cityRow, ['title', 'meta_title', 'seo_title'], ''));
        $meta = trim((string) seo_value($cityRow, ['meta_description', 'seo_description', 'description'], ''));
        $h1 = trim((string) seo_value($cityRow, ['h1', 'h1_title'], ''));
        $canonical = trim((string) seo_value($cityRow, ['canonical_url'], ''));
        return $title !== '' || $meta !== '' || $h1 !== '' || $canonical !== '';
    }
}

if (!function_exists('seo_clean_seo_phrase')) {
    function seo_clean_seo_phrase(string $text): string
    {
        $text = trim($text);
        if ($text === '') {
            return '';
        }
        // Normalize accidental double words like "Admission Admission" or "Admission admission".
        $text = preg_replace('/\b(admission)\s+admission\b/i', 'Admission', $text);
        $text = preg_replace('/\b([A-Za-z]+)\s+\1\b/i', '$1', $text);
        $text = preg_replace('/\s+/', ' ', (string) $text);
        return trim((string) $text);
    }
}

if (!function_exists('seo_city_has_minimum_content_signal')) {
    function seo_city_has_minimum_content_signal(string $content, string $cityName, string $stateName): bool
    {
        $plain = strtolower(trim(strip_tags($content)));
        if ($plain === '') {
            return false;
        }
        $wordCount = count(preg_split('/\s+/', preg_replace('/\s+/', ' ', $plain)));
        if ($wordCount < 120) {
            return false;
        }

        $cityToken = strtolower(trim($cityName));
        $stateToken = strtolower(trim($stateName));
        $hasCity = ($cityToken !== '' && strpos($plain, $cityToken) !== false);
        $hasState = ($stateToken !== '' && strpos($plain, $stateToken) !== false);
        return $hasCity || $hasState;
    }
}

if (!function_exists('seo_get_course_city_page_row')) {
    /**
     * Published course_city_pages row for this course × state × city (optional table).
     */
    function seo_get_course_city_page_row(string $courseSlug, string $stateSlug, array $cityRow): ?array
    {
        $courseSlug = trim($courseSlug);
        $stateSlug = trim($stateSlug);
        if ($courseSlug === '' || $stateSlug === '' || !seo_table_exists('course_city_pages')) {
            return null;
        }
        $db = seo_db();
        if (!$db) {
            return null;
        }
        $res = mysqli_query($db, 'SHOW COLUMNS FROM course_city_pages');
        $cols = [];
        while ($res && ($r = mysqli_fetch_assoc($res))) {
            $cols[(string) $r['Field']] = true;
        }
        if (empty($cols['course_id']) || empty($cols['state_id'])) {
            return null;
        }
        $cityId = (int) ($cityRow['id'] ?? 0);
        $citySlugParam = trim((string) ($cityRow['city_slug'] ?? ''));
        $act = !empty($cols['is_active']) ? 'ccp.is_active = 1' : '1';
        $pub = !empty($cols['is_published']) ? 'ccp.is_published = 1' : '1';
        $ix = !empty($cols['is_indexable']) ? 'ccp.is_indexable = 1' : '1';

        $courseIndexGate = " (sc.is_indexable = 1 OR sc.course_slug = 'mbbs-abroad') ";
        $baseWhere = " sc.course_slug = ? AND ss.state_slug = ?
            AND {$act} AND {$pub} AND {$ix}
            AND sc.is_active = 1 AND sc.is_published = 1 AND {$courseIndexGate}
            AND ss.is_active = 1 AND ss.is_excluded = 0 ";

        if (!empty($cols['city_id']) && $cityId > 0) {
            $sql = "SELECT ccp.* FROM course_city_pages ccp
                INNER JOIN seo_courses sc ON sc.id = ccp.course_id
                INNER JOIN seo_states ss ON ss.id = ccp.state_id
                WHERE {$baseWhere} AND ccp.city_id = ?
                LIMIT 1";
            $row = seo_select_one($sql, 'ssi', $courseSlug, $stateSlug, $cityId);
            if ($row) {
                return $row;
            }
        }
        if (!empty($cols['seo_city_id']) && $cityId > 0) {
            $sql = "SELECT ccp.* FROM course_city_pages ccp
                INNER JOIN seo_courses sc ON sc.id = ccp.course_id
                INNER JOIN seo_states ss ON ss.id = ccp.state_id
                WHERE {$baseWhere} AND ccp.seo_city_id = ?
                LIMIT 1";
            $row = seo_select_one($sql, 'ssi', $courseSlug, $stateSlug, $cityId);
            if ($row) {
                return $row;
            }
        }
        if (!empty($cols['city_slug']) && $citySlugParam !== '') {
            $sql = "SELECT ccp.* FROM course_city_pages ccp
                INNER JOIN seo_courses sc ON sc.id = ccp.course_id
                INNER JOIN seo_states ss ON ss.id = ccp.state_id
                WHERE {$baseWhere} AND (ccp.city_slug = ? OR ccp.city_slug = ?)
                LIMIT 1";
            $slug2 = seo_slugify($citySlugParam);
            $row = seo_select_one($sql, 'ssss', $courseSlug, $stateSlug, $citySlugParam, $slug2);
            if ($row) {
                return $row;
            }
        }

        return null;
    }
}

if (!function_exists('seo_build_city_resolved_seo')) {
    /**
     * Build city-level SEO with controlled source fallback:
     * course_city_pages -> seo_cities (specific fields) -> course_state_pages (content) -> templates
     */
    function seo_build_city_resolved_seo(array $baseSeoData, array $cityRow): array
    {
        $stateSlug = trim((string) ($baseSeoData['context']['location_slug'] ?? $cityRow['state_slug'] ?? ''));
        $stateName = trim((string) ($baseSeoData['raw']['state_name'] ?? $cityRow['state_name'] ?? ''));
        $cityName = trim((string) ($cityRow['city_name'] ?? ''));
        $citySlug = trim((string) ($cityRow['city_slug'] ?? seo_slugify($cityName)));
        $courseSlug = trim((string) ($baseSeoData['context']['service_slug'] ?? ''));

        if (!function_exists('seo_course_display_name')) {
            require_once __DIR__ . '/seo_render.php';
        }
        require_once __DIR__ . '/seo_course_state_templates.php';

        $courseRow = $courseSlug !== '' ? seo_get_service_by_slug($courseSlug) : null;
        $courseDisplay = $courseRow
            ? seo_course_display_name((string) ($courseRow['course_name'] ?? ''), $courseSlug)
            : '';

        $ccpRow = ($courseSlug !== '' && $stateSlug !== '')
            ? seo_get_course_city_page_row($courseSlug, $stateSlug, $cityRow)
            : null;

        $cspRow = ($courseSlug !== '' && $stateSlug !== '')
            ? seo_get_service_location_page($courseSlug, $stateSlug)
            : null;

        $sourceLabel = 'state';
        $sourceRow = $baseSeoData['raw'];
        $sourceTable = 'seo_states';
        $sourceId = (int) ($baseSeoData['raw']['id'] ?? 0);

        if ($ccpRow && seo_is_page_published($ccpRow)) {
            $sourceLabel = 'course_city';
            $sourceRow = $ccpRow;
            $sourceTable = 'course_city_pages';
            $sourceId = (int) ($ccpRow['id'] ?? 0);
        } elseif (seo_city_row_has_specific_seo($cityRow)) {
            $sourceLabel = 'city';
            $sourceRow = $cityRow;
            $sourceTable = 'seo_cities';
            $sourceId = (int) ($cityRow['id'] ?? 0);
        } elseif ($cspRow && seo_is_page_published($cspRow)) {
            $sourceLabel = 'course_state';
            $sourceRow = $cspRow;
            $sourceTable = 'course_state_pages';
            $sourceId = (int) ($cspRow['id'] ?? 0);
        }

        $title = trim((string) seo_value($sourceRow, ['title', 'seo_title', 'meta_title', 'default_title_tpl'], ''));
        $metaDescription = trim((string) seo_value($sourceRow, ['meta_description', 'seo_description', 'default_meta_description_tpl', 'description'], ''));
        $h1 = trim((string) seo_value($sourceRow, ['h1', 'default_h1_tpl', 'h1_title'], ''));
        $keywords = trim((string) seo_value($sourceRow, ['meta_keywords', 'keywords'], ''));
        $intro = trim((string) seo_value($sourceRow, ['intro', 'summary', 'short_description'], ''));
        $image = trim((string) seo_value($sourceRow, ['og_image', 'default_og_image', 'featured_image', 'image'], ''));

        require_once __DIR__ . '/seo_focused_admission_courses.php';
        $focusedCity = ($courseSlug !== '' && seo_is_focused_admission_course($courseSlug));

        $content = '';
        if ($ccpRow && seo_is_page_published($ccpRow) && trim((string) ($ccpRow['content_html'] ?? '')) !== '') {
            $content = (string) $ccpRow['content_html'];
        } elseif ($cspRow && $focusedCity && $stateName !== '') {
            $content = seo_focused_state_page_html($courseSlug, $stateName);
        } elseif ($cspRow && trim((string) ($cspRow['content_html'] ?? '')) !== '') {
            $content = (string) $cspRow['content_html'];
        } else {
            $content = (string) seo_value($sourceRow, ['content_html', 'content', 'description'], '');
        }
        $contentFormat = ($content !== '' && strpos($content, '<') !== false) ? 'html' : 'text';
        if ($focusedCity && $courseDisplay !== '' && $cityName !== '' && strpos($content, $cityName) === false) {
            $lead = seo_focused_city_content_lead($courseSlug, $courseDisplay, $cityName, $stateName);
            if ($lead !== '') {
                $content = $lead . $content;
                $contentFormat = 'html';
            }
        }

        $citySpecificSeo = seo_city_row_has_specific_seo($cityRow)
            || ($ccpRow && (trim((string) ($ccpRow['title'] ?? '')) !== '' || trim((string) ($ccpRow['meta_description'] ?? '')) !== ''));
        $usedHardFallback = false;

        if ($courseSlug !== '' && $courseDisplay !== '') {
            if ($sourceLabel === 'course_state') {
                if ($focusedCity) {
                    $title = seo_focused_city_public_title($courseDisplay, $cityName, $stateName);
                    $metaDescription = seo_focused_city_public_meta($courseDisplay, $cityName, $stateName);
                    $h1 = seo_focused_city_public_h1($courseDisplay, $cityName, $stateName);
                    $intro = seo_focused_city_public_intro($courseDisplay, $cityName, $stateName);
                } else {
                    $title = seo_city_course_page_title($courseDisplay, $cityName);
                    $metaDescription = seo_city_course_meta_for_course_state($courseDisplay, $cityName, $stateName);
                    $h1 = seo_city_course_page_h1($courseDisplay, $cityName);
                    $intro = seo_city_course_page_intro($courseDisplay, $cityName, $stateName);
                }
            } elseif ($sourceLabel === 'course_city') {
                if ($focusedCity) {
                    if ($title === '') {
                        $title = seo_focused_city_public_title($courseDisplay, $cityName, $stateName);
                    }
                    if ($metaDescription === '') {
                        $metaDescription = seo_focused_city_public_meta($courseDisplay, $cityName, $stateName);
                    }
                    if ($h1 === '') {
                        $h1 = seo_focused_city_public_h1($courseDisplay, $cityName, $stateName);
                    }
                    if ($intro === '') {
                        $intro = seo_focused_city_public_intro($courseDisplay, $cityName, $stateName);
                    }
                } else {
                    if ($title === '') {
                        $title = seo_city_course_page_title($courseDisplay, $cityName);
                    }
                    if ($metaDescription === '') {
                        $metaDescription = seo_city_course_meta_for_course_state($courseDisplay, $cityName, $stateName);
                    }
                    if ($h1 === '') {
                        $h1 = seo_city_course_page_h1($courseDisplay, $cityName);
                    }
                    if ($intro === '') {
                        $intro = seo_city_course_page_intro($courseDisplay, $cityName, $stateName);
                    }
                }
            } elseif ($sourceLabel === 'city' && $courseSlug !== '') {
                if ($focusedCity) {
                    if ($title === '') {
                        $title = seo_focused_city_public_title($courseDisplay, $cityName, $stateName);
                    }
                    if ($metaDescription === '') {
                        $metaDescription = seo_focused_city_public_meta($courseDisplay, $cityName, $stateName);
                    }
                    if ($h1 === '') {
                        $h1 = seo_focused_city_public_h1($courseDisplay, $cityName, $stateName);
                    }
                    if ($intro === '') {
                        $intro = seo_focused_city_public_intro($courseDisplay, $cityName, $stateName);
                    }
                } else {
                    if ($title === '') {
                        $title = seo_city_course_page_title($courseDisplay, $cityName);
                    }
                    if ($metaDescription === '') {
                        $metaDescription = seo_city_course_meta_for_course_state($courseDisplay, $cityName, $stateName);
                    }
                    if ($h1 === '') {
                        $h1 = seo_city_course_page_h1($courseDisplay, $cityName);
                    }
                    if ($intro === '') {
                        $intro = seo_city_course_page_intro($courseDisplay, $cityName, $stateName);
                    }
                }
            }
        }

        if ($title === '' || $metaDescription === '' || $h1 === '') {
            $title = $cityName . ', ' . $stateName . ' Paramedical Courses Admission 2026 | IRME';
            $metaDescription = 'Explore paramedical, nursing and allied health courses admission in '
                . $cityName . ', ' . $stateName
                . '. Get details on eligibility, fees, colleges and career scope with IRME.';
            $h1 = 'Paramedical, Nursing and Allied Health Courses in ' . $cityName . ', ' . $stateName;
            if ($keywords === '') {
                $keywords = 'IRME Institute, ' . $cityName . ', ' . $stateName . ', paramedical admission, nursing courses, allied health courses';
            }
            if ($intro === '') {
                $intro = 'Get city-focused guidance for admissions in ' . $cityName . ', ' . $stateName . '.';
            }
            if ($sourceLabel !== 'city' && $sourceLabel !== 'course_state' && $sourceLabel !== 'course_city' && $sourceLabel !== 'state') {
                $sourceLabel = 'hardcoded';
                $sourceTable = 'fallback';
                $sourceId = 0;
            }
            $usedHardFallback = true;
        }

        $title = seo_clean_seo_phrase($title);
        $metaDescription = seo_clean_seo_phrase($metaDescription);
        $h1 = seo_clean_seo_phrase($h1);

        $pathWithCity = '/';
        if ($stateSlug !== '') {
            if ($courseSlug !== '') {
                $pathWithCity = '/' . trim($stateSlug, '/') . '/' . trim($courseSlug, '/') . '-admission?city=' . rawurlencode($citySlug);
            } else {
                $pathWithCity = '/' . trim($stateSlug, '/') . '?city=' . rawurlencode($citySlug);
            }
        }
        $canonicalAfter = seo_normalize_public_canonical_url('', $pathWithCity);
        $canonicalBefore = trim((string) seo_value($sourceRow, ['canonical_url'], ''));

        $contentLooksStrong = seo_city_has_minimum_content_signal($content, $cityName, $stateName);
        $cityFallbackRisk = $usedHardFallback || !$contentLooksStrong;
        if (!$citySpecificSeo && $courseSlug === '' && $sourceLabel === 'state') {
            $cityFallbackRisk = true;
        }
        if ($courseSlug !== '' && $cspRow && $contentLooksStrong && !$usedHardFallback) {
            $cityFallbackRisk = false;
        }

        $geoRobots = seo_city_context_robots_from_geo_pages($ccpRow, $cspRow);
        $robots = $geoRobots['robots'];
        $robotsReason = $geoRobots['robots_reason'];

        return [
            'type' => 'city',
            'detected_page_type' => 'city',
            'slug' => ltrim($pathWithCity, '/'),
            'title' => $title,
            'h1' => $h1,
            'intro' => $intro,
            'content' => $content,
            'content_format' => $contentFormat,
            'meta_description' => mb_substr($metaDescription, 0, 160),
            'meta_keywords' => $keywords,
            'robots' => $robots,
            'robots_decision_reason' => $robotsReason,
            'city_specific_seo' => $citySpecificSeo,
            'city_fallback_risk' => $cityFallbackRisk,
            'canonical' => $canonicalAfter,
            'canonical_before_normalization' => $canonicalBefore,
            'image' => $image,
            'cta_text' => $baseSeoData['cta_text'] ?? 'Enquire Now',
            'cta_url' => $baseSeoData['cta_url'] ?? '/enquiry.php',
            'raw' => (($ccpRow && seo_is_page_published($ccpRow)) ? $ccpRow : $sourceRow),
            'context' => array_merge($baseSeoData['context'] ?? [], [
                'city_name' => $cityName,
                'city_slug' => $citySlug,
                'state_name' => $stateName,
                'state_slug' => $stateSlug,
                'source_table' => $sourceTable,
                'source_id' => $sourceId,
                'city_source_label' => $sourceLabel,
                'city_specific_seo' => $citySpecificSeo,
                'city_fallback_risk' => $cityFallbackRisk,
                'robots_decision_reason' => $robotsReason,
            ]),
            'og_title' => $title,
            'og_description' => mb_substr($metaDescription, 0, 160),
            'og_url' => $canonicalAfter,
            'twitter_title' => $title,
            'twitter_description' => mb_substr($metaDescription, 0, 160),
            'twitter_url' => $canonicalAfter,
        ];
    }
}

if (!function_exists('seo_is_indexable')) {
    function seo_is_indexable(array $row)
    {
        if (isset($row['is_indexable']) && (string) $row['is_indexable'] === '0') {
            return false;
        }
        if (isset($row['noindex']) && (string) $row['noindex'] === '1') {
            return false;
        }
        return true;
    }
}

if (!function_exists('seo_fetch_published_courses')) {
    function seo_fetch_published_courses()
    {
        if (!seo_table_exists('seo_courses')) {
            return [];
        }
        return seo_select_all(
            "SELECT * FROM seo_courses
             WHERE course_slug <> ''
               AND is_active = 1
               AND is_published = 1
               AND is_indexable = 1
             ORDER BY priority_score DESC, course_name ASC"
        );
    }
}

if (!function_exists('seo_fetch_public_states')) {
    function seo_fetch_public_states()
    {
        if (!seo_table_exists('seo_states')) {
            return [];
        }
        return seo_select_all(
            "SELECT * FROM seo_states
             WHERE state_slug <> ''
               AND is_active = 1
               AND is_excluded = 0
             ORDER BY priority_score DESC, state_name ASC"
        );
    }
}

if (!function_exists('seo_fetch_published_course_state_pages')) {
    function seo_fetch_published_course_state_pages()
    {
        if (!seo_table_exists('course_state_pages') || !seo_table_exists('seo_courses') || !seo_table_exists('seo_states')) {
            return [];
        }
        return seo_select_all(
            "SELECT csp.*, sc.course_slug, sc.course_name, ss.state_slug, ss.state_name
             FROM course_state_pages csp
             INNER JOIN seo_courses sc ON sc.id = csp.course_id
             INNER JOIN seo_states ss ON ss.id = csp.state_id
             WHERE csp.is_active = 1
               AND csp.is_published = 1
               AND csp.is_indexable = 1
               AND sc.is_active = 1
               AND sc.is_published = 1
               AND (sc.is_indexable = 1 OR sc.course_slug = 'mbbs-abroad')
               AND ss.is_active = 1
               AND ss.is_excluded = 0
             ORDER BY csp.priority_score DESC, csp.updated_at DESC"
        );
    }
}

if (!function_exists('seo_fetch_published_course_city_pages_for_sitemap')) {
    /**
     * Public course-city sitemap rows: INNER JOIN seo_cities on ccp.city_id (no state allowlists).
     * URL shape: https://irme.in/{state_slug}/{course_slug}-admission?city={city_slug}
     * Each row carries sitemap_lastmod_source ≈ max(ccp,city,state timestamps) when those columns exist.
     */
    function seo_fetch_published_course_city_pages_for_sitemap(): array
    {
        if (!seo_table_exists('course_city_pages')
            || !seo_table_exists('seo_courses')
            || !seo_table_exists('seo_states')
            || !seo_table_exists('seo_cities')) {
            return [];
        }
        $db = seo_db();
        if (!$db) {
            return [];
        }

        $loadCols = static function (string $table): array {
            $db = seo_db();
            $cols = [];
            $res = mysqli_query($db, 'SHOW COLUMNS FROM `' . str_replace('`', '``', $table) . '`');
            while ($res && ($r = mysqli_fetch_assoc($res))) {
                $cols[(string) $r['Field']] = true;
            }

            return $cols;
        };

        $ccpCols = $loadCols('course_city_pages');
        if (empty($ccpCols['course_id'])
            || empty($ccpCols['state_id'])
            || empty($ccpCols['city_id'])) {
            return [];
        }

        $cityCols = $loadCols('seo_cities');
        $ssCols = $loadCols('seo_states');

        $coalesceTs = static function (array $entityCols, string $alias): string {
            $parts = [];
            foreach (['updated_at', 'created_at'] as $c) {
                if (!empty($entityCols[$c])) {
                    $parts[] = "{$alias}.{$c}";
                }
            }

            return $parts === []
                ? "'1970-01-03'"
                : 'COALESCE(' . implode(', ', $parts) . ", '1970-01-03')";
        };

        $lastmodExpr = 'GREATEST('
            . $coalesceTs($ccpCols, 'ccp') . ', '
            . $coalesceTs($cityCols, 'city') . ', '
            . $coalesceTs($ssCols, 'ss')
            . ') AS sitemap_lastmod_source';

        $act = !empty($ccpCols['is_active']) ? 'ccp.is_active = 1' : '1';
        $pub = !empty($ccpCols['is_published']) ? 'ccp.is_published = 1' : '1';
        $ix = !empty($ccpCols['is_indexable']) ? 'ccp.is_indexable = 1' : '1';

        $sql = "SELECT ccp.*, sc.course_slug, sc.course_name, ss.state_slug, ss.state_name,
                city.city_slug AS sitemap_city_slug,
                {$lastmodExpr}
            FROM course_city_pages ccp
            INNER JOIN seo_courses sc ON sc.id = ccp.course_id
            INNER JOIN seo_states ss ON ss.id = ccp.state_id
            INNER JOIN seo_cities city ON city.id = ccp.city_id
                AND city.state_id = ccp.state_id
            WHERE {$act}
              AND {$pub}
              AND {$ix}
              AND ss.is_active = 1
              AND city.is_active = 1
              AND sc.is_active = 1
              AND ccp.city_id IS NOT NULL
              AND CAST(ccp.city_id AS UNSIGNED) <> 0
            ORDER BY ss.state_slug ASC, sc.course_slug ASC, city.city_slug ASC";

        return seo_select_all($sql);
    }
}

if (!function_exists('seo_city_has_is_excluded_column')) {
    function seo_city_has_is_excluded_column(): bool
    {
        static $checked = null;
        if ($checked !== null) {
            return $checked;
        }
        $db = seo_db();
        if (!$db || !seo_table_exists('seo_cities')) {
            $checked = false;
            return $checked;
        }
        $res = mysqli_query($db, "SHOW COLUMNS FROM seo_cities LIKE 'is_excluded'");
        $checked = (bool) ($res && mysqli_num_rows($res) > 0);
        return $checked;
    }
}

if (!function_exists('seo_fetch_public_cities')) {
    function seo_fetch_public_cities(): array
    {
        if (!seo_table_exists('seo_cities') || !seo_table_exists('seo_states')) {
            return [];
        }
        $cityWhere = seo_city_has_is_excluded_column() ? 'c.is_active = 1 AND c.is_excluded = 0' : 'c.is_active = 1';
        return seo_select_all(
            "SELECT c.*, s.state_name, s.state_slug
             FROM seo_cities c
             INNER JOIN seo_states s ON s.id = c.state_id
             WHERE {$cityWhere}
               AND s.is_active = 1
               AND s.is_excluded = 0
             ORDER BY s.state_name ASC, c.city_name ASC"
        );
    }
}

if (!function_exists('seo_fetch_public_cities_by_state_slug')) {
    function seo_fetch_public_cities_by_state_slug($stateSlug): array
    {
        $stateSlug = trim((string) $stateSlug);
        if ($stateSlug === '' || !seo_table_exists('seo_cities') || !seo_table_exists('seo_states')) {
            return [];
        }
        $cityWhere = seo_city_has_is_excluded_column() ? 'c.is_active = 1 AND c.is_excluded = 0' : 'c.is_active = 1';
        return seo_select_all(
            "SELECT c.*, s.state_name, s.state_slug
             FROM seo_cities c
             INNER JOIN seo_states s ON s.id = c.state_id
             WHERE {$cityWhere}
               AND s.state_slug = ?
               AND s.is_active = 1
               AND s.is_excluded = 0
             ORDER BY c.is_preferred DESC, c.city_name ASC",
            's',
            $stateSlug
        );
    }
}

if (!function_exists('seo_validate_city_for_state')) {
    /**
     * Validate city slug belongs to state and is active. Returns city row or null.
     */
    function seo_validate_city_for_state(string $citySlug, int $stateId): ?array
    {
        $citySlug = trim($citySlug);
        $stateId = (int) $stateId;
        if ($citySlug === '' || $stateId <= 0 || !seo_table_exists('seo_cities')) {
            return null;
        }
        $cityWhere = seo_city_has_is_excluded_column() ? 'is_active = 1 AND is_excluded = 0' : 'is_active = 1';
        $row = seo_select_one(
            "SELECT * FROM seo_cities
             WHERE state_id = ? AND (city_slug = ? OR city_slug = ?)
               AND {$cityWhere}
             LIMIT 1",
            'iss',
            $stateId,
            $citySlug,
            seo_slugify($citySlug)
        );
        return $row ?: null;
    }
}

if (!function_exists('seo_fetch_top_cities_by_state_id')) {
    function seo_fetch_top_cities_by_state_id($stateId, $limit = 5): array
    {
        $stateId = (int) $stateId;
        $limit = max(1, (int) $limit);
        if ($stateId <= 0 || !seo_table_exists('seo_cities')) {
            return [];
        }

        $cityWhere = seo_city_has_is_excluded_column() ? 'is_active = 1 AND is_excluded = 0' : 'is_active = 1';
        $sql = "SELECT *
                FROM seo_cities
                WHERE state_id = ?
                  AND {$cityWhere}
                ORDER BY is_preferred DESC, priority_score DESC, city_name ASC
                LIMIT {$limit}";

        return seo_select_all($sql, 'i', $stateId);
    }
}

if (!function_exists('seo_resolve_row_to_view')) {
    function seo_resolve_row_to_view(array $row, $type, array $context = [])
    {
        // Slug for display/legacy: prefer route-shaped path, not raw course_slug alone (avoids /gnm vs /courses/gnm).
        $slug = '';
        if (!empty($context['path'])) {
            $slug = trim((string) $context['path'], '/');
        }
        if ($slug === '') {
            $slug = seo_value($row, ['slug', 'page_slug', 'url_slug', 'path', 'permalink'], '');
        }
        if ($slug === '' && $type === 'service') {
            $cs = trim((string) ($row['course_slug'] ?? ''));
            if ($cs !== '') {
                $slug = 'courses/' . $cs;
            }
        }
        if ($slug === '' && $type === 'location') {
            $ss = trim((string) ($row['state_slug'] ?? ''));
            if ($ss !== '') {
                $slug = $ss;
            }
        }
        if ($slug === '' && $type === 'service_location') {
            $loc = trim((string) ($context['location_slug'] ?? ''));
            $svc = trim((string) ($context['service_slug'] ?? ''));
            if ($loc !== '' && $svc !== '') {
                $slug = $loc . '/' . $svc . '-admission';
            }
        }

        $title = seo_value($row, ['title', 'seo_title', 'meta_title', 'default_title_tpl', 'name', 'page_title', 'course_name', 'state_name'], '');
        $h1 = seo_value($row, ['h1', 'default_h1_tpl', 'heading', 'page_h1', 'name', 'title', 'course_name', 'state_name'], $title);
        $intro = seo_value($row, ['intro', 'short_description', 'summary', 'excerpt'], '');
        $content = seo_value($row, ['content_html', 'content', 'long_description', 'description', 'body'], '');
        $metaDescription = seo_value($row, ['meta_description', 'default_meta_description_tpl', 'seo_description', 'description'], '');
        $metaKeywords = seo_value($row, ['meta_keywords', 'keywords', 'seo_keywords'], '');
        $robots = seo_value($row, ['robots_directive', 'robots', 'meta_robots'], '');
        $ctaText = seo_value($row, ['cta_text', 'button_text', 'cta_label'], 'Enquire Now');
        $ctaUrl = seo_value($row, ['cta_url', 'button_url'], '/enquiry.php');
        $image = seo_value($row, ['og_image', 'default_og_image', 'featured_image', 'image'], '');

        if ($type === 'location') {
            [$title, $h1, $metaDescription, $metaKeywords] = seo_location_seo_fallbacks(
                $row,
                $context,
                $title,
                $h1,
                $metaDescription,
                $metaKeywords
            );
        }

        if ($type === 'service') {
            if (!function_exists('seo_course_display_name')) {
                require_once __DIR__ . '/seo_render.php';
            }
            require_once __DIR__ . '/seo_course_state_templates.php';
            require_once __DIR__ . '/seo_focused_admission_courses.php';
            $courseSlugSvc = trim((string) ($row['course_slug'] ?? ''));
            $courseNameSvc = trim((string) ($row['course_name'] ?? ''));
            $dispSvc = seo_course_display_name($courseNameSvc, $courseSlugSvc);
            if (seo_is_focused_admission_course($courseSlugSvc)) {
                $canon = seo_focused_canonical_public_course_title($courseSlugSvc);
                if ($canon !== '') {
                    $dispSvc = $canon;
                    $title = seo_course_main_page_title($dispSvc);
                    $h1 = seo_course_main_page_h1($dispSvc);
                    if (trim((string) $metaDescription) === '') {
                        $metaDescription = seo_course_main_page_meta($dispSvc);
                    }
                }
            } elseif ($dispSvc !== '') {
                if (trim((string) $title) === '') {
                    $title = seo_course_main_page_title($dispSvc);
                }
                if (trim((string) $h1) === '') {
                    $h1 = seo_course_main_page_h1($dispSvc);
                }
                if (trim((string) $metaDescription) === '') {
                    $metaDescription = seo_course_main_page_meta($dispSvc);
                }
            }
        }

        if ($title === '') {
            $title = $h1 !== '' ? $h1 : 'IRME Institute';
        }
        if ($metaDescription === '') {
            $source = trim($intro . ' ' . strip_tags($content));
            $metaDescription = mb_substr($source, 0, 155);
        }

        $robots = seo_row_allows_index($row) ? 'index,follow' : 'noindex,follow';

        // Canonical: prefer stored DB canonical when valid; otherwise build from route.
        $canonicalBefore = (string) ($row['canonical_url'] ?? '');
        $canonical = seo_effective_canonical_url($canonicalBefore, '/' . ltrim($slug, '/'));

        // Trusted admin-authored HTML can come from course_state_pages or seo_states content_html.
        $contentFormat = 'text';
        if ($type === 'service_location' || $type === 'location') {
            if (array_key_exists('content_html', $row) && trim((string) $row['content_html']) !== '') {
                $content = (string) $row['content_html'];
                $contentFormat = 'html';
            }
        }

        require_once __DIR__ . '/seo_focused_admission_courses.php';
        if ($type === 'service') {
            $fslug = trim((string) ($row['course_slug'] ?? ''));
            if ($fslug !== '' && seo_is_focused_admission_course($fslug)) {
                $htmlNat = seo_focused_national_page_html($fslug);
                if ($htmlNat !== '') {
                    $content = $htmlNat;
                    $contentFormat = 'html';
                }
            }
        } elseif ($type === 'service_location') {
            $fslug = trim((string) ($row['course_slug'] ?? ''));
            $sname = trim((string) ($row['state_name'] ?? ''));
            if ($fslug !== '' && $sname !== '' && seo_is_focused_admission_course($fslug)) {
                if (!function_exists('seo_course_display_name')) {
                    require_once __DIR__ . '/seo_render.php';
                }
                $dispF = seo_course_display_name((string) ($row['course_name'] ?? ''), $fslug);
                $title = seo_focused_csp_public_title($dispF, $sname);
                $metaDescription = seo_focused_csp_public_meta($dispF, $sname);
                $h1 = seo_focused_csp_public_h1($dispF, $sname);
                $content = seo_focused_state_page_html($fslug, $sname);
                $contentFormat = 'html';
                if (trim((string) $intro) === '') {
                    $intro = seo_focused_state_page_intro($fslug, $sname, $dispF);
                }
            }
        }

        $sourceTable = 'seo_pages';
        if ($type === 'service') {
            $sourceTable = 'seo_courses';
        } elseif ($type === 'location') {
            $sourceTable = 'seo_states';
        } elseif ($type === 'service_location') {
            $sourceTable = 'course_state_pages';
        }
        $context['source_table'] = $context['source_table'] ?? $sourceTable;
        $context['source_id'] = $context['source_id'] ?? (int) ($row['id'] ?? 0);

        return [
            'type' => $type,
            'detected_page_type' => seo_route_page_type((string) $type),
            'slug' => $slug,
            'title' => $title,
            'h1' => $h1,
            'intro' => $intro,
            'content' => $content,
            'content_format' => $contentFormat,
            'meta_description' => $metaDescription,
            'meta_keywords' => $metaKeywords,
            'robots' => $robots,
            'canonical' => $canonical,
            'canonical_before_normalization' => $canonicalBefore,
            'image' => $image,
            'cta_text' => $ctaText,
            'cta_url' => $ctaUrl,
            'raw' => $row,
            'context' => $context,
            'og_title' => $title,
            'og_description' => $metaDescription,
            'og_url' => $canonical,
            'twitter_title' => $title,
            'twitter_description' => $metaDescription,
            'twitter_url' => $canonical,
        ];
    }
}

if (!function_exists('seo_parse_faq_json')) {
    function seo_parse_faq_json($faqJson)
    {
        $raw = trim((string) $faqJson);
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        $faqs = [];
        foreach ($decoded as $item) {
            $q = '';
            $a = '';
            if (is_array($item)) {
                $q = trim((string) ($item['question'] ?? $item['q'] ?? $item['title'] ?? ''));
                $a = trim((string) ($item['answer'] ?? $item['a'] ?? $item['text'] ?? ''));
            }
            if ($q !== '' && $a !== '') {
                $faqs[] = ['question' => $q, 'answer' => $a];
            }
        }
        return $faqs;
    }
}

if (!function_exists('seo_get_course_state_faqs')) {
    function seo_get_course_state_faqs($courseSlug, $stateSlug)
    {
        $courseSlug = trim((string) $courseSlug);
        $stateSlug = trim((string) $stateSlug);
        static $focusedAdmissionSlugs = [
            'community-health',
            'maternal-child-health-nursing',
            'child-health-care',
            'dpharma',
            'bpharma',
        ];
        if ($courseSlug !== '' && in_array($courseSlug, $focusedAdmissionSlugs, true)) {
            require_once __DIR__ . '/seo_focused_admission_courses.php';
            if (!function_exists('seo_course_display_name')) {
                require_once __DIR__ . '/seo_render.php';
            }
            $courseRow = seo_get_service_by_slug($courseSlug);
            $courseName = $courseRow ? trim((string) ($courseRow['course_name'] ?? '')) : '';
            $disp = seo_course_display_name($courseName, $courseSlug);
            $stateRow = $stateSlug !== '' ? seo_get_location_by_slug($stateSlug) : null;
            $stateName = $stateRow ? trim((string) ($stateRow['state_name'] ?? '')) : '';
            if ($stateName === '' && $stateSlug !== '') {
                $stateName = ucwords(str_replace('-', ' ', $stateSlug));
            }

            return seo_focused_faq_entries($courseSlug, $disp, $stateName);
        }
        if (!seo_table_exists('course_state_pages')) {
            return [];
        }
        $sql = "SELECT csp.faq_json
                FROM course_state_pages csp
                INNER JOIN seo_courses sc ON sc.id = csp.course_id
                INNER JOIN seo_states ss ON ss.id = csp.state_id
                WHERE sc.course_slug = ? AND ss.state_slug = ?
                LIMIT 1";
        $row = seo_select_one($sql, 'ss', $courseSlug, $stateSlug);
        if (!$row || empty($row['faq_json'])) {
            return [];
        }

        return seo_parse_faq_json((string) $row['faq_json']);
    }
}

if (!function_exists('seo_seed_minimum_test_data')) {
    function seo_seed_minimum_test_data()
    {
        require_once __DIR__ . '/seo_course_state_templates.php';
        $db = seo_db();
        if (!$db) {
            return ['ok' => false, 'message' => 'DB connection unavailable'];
        }
        if (!seo_table_exists('seo_courses') || !seo_table_exists('seo_states') || !seo_table_exists('course_state_pages')) {
            return ['ok' => false, 'message' => 'Required SEO tables missing'];
        }

        // Ensure GNM course exists and is publishable.
        mysqli_query($db, "INSERT INTO seo_courses (course_slug, course_code, course_name, is_active, is_published, is_indexable, priority_score, source_page_path, default_title_tpl, default_meta_description_tpl, default_h1_tpl, default_og_image)
                           SELECT 'gnm', 'GNM', 'GNM Nursing Admission', 1, 1, 1, 95, '/courses/gnm', 'GNM Course Admission | IRME', 'Apply for GNM course admission with IRME guidance and support.', 'GNM Course Admission', NULL
                           WHERE NOT EXISTS (SELECT 1 FROM seo_courses WHERE course_slug='gnm' LIMIT 1)");
        mysqli_query($db, "UPDATE seo_courses SET is_active=1, is_published=1, is_indexable=1 WHERE course_slug='gnm'");

        // Ensure Uttar Pradesh state exists and active.
        mysqli_query($db, "INSERT INTO seo_states (state_name, state_slug, is_active, is_preferred, is_excluded, priority_score, quality_score, notes)
                           SELECT 'Uttar Pradesh', 'uttar-pradesh', 1, 1, 0, 90, 0, 'Phase 3 seed'
                           WHERE NOT EXISTS (SELECT 1 FROM seo_states WHERE state_slug='uttar-pradesh' LIMIT 1)");
        mysqli_query($db, "UPDATE seo_states SET is_active=1, is_excluded=0 WHERE state_slug='uttar-pradesh'");

        $course = seo_select_one("SELECT id, course_name, course_slug FROM seo_courses WHERE course_slug='gnm' LIMIT 1");
        $state = seo_select_one("SELECT id, state_name, state_slug FROM seo_states WHERE state_slug='uttar-pradesh' LIMIT 1");
        if (!$course || !$state) {
            return ['ok' => false, 'message' => 'Could not resolve seeded course/state IDs'];
        }

        $cname = trim((string) ($course['course_name'] ?? 'GNM Nursing'));
        $sname = trim((string) ($state['state_name'] ?? 'Uttar Pradesh'));
        $cslug = trim((string) ($course['course_slug'] ?? 'gnm'));
        $title = seo_csp_page_title($cname, $sname);
        $meta = seo_csp_page_meta($cname, $sname);
        $h1 = seo_csp_page_h1($cname, $sname);
        $content = seo_csp_page_content_html($cname, $sname, $cslug);
        $faqJson = seo_csp_faq_json($cname, $sname);

        $exists = seo_select_one(
            "SELECT id FROM course_state_pages WHERE course_id = ? AND state_id = ? LIMIT 1",
            'ii',
            (int) $course['id'],
            (int) $state['id']
        );

        if (!$exists) {
            $sql = "INSERT INTO course_state_pages
                    (course_id, state_id, is_active, is_published, is_indexable, priority_score, quality_score, source_page_path, canonical_url, title, meta_description, h1, content_html, faq_json, published_at)
                    VALUES (?, ?, 1, 1, 1, 100, 80, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $path = '/uttar-pradesh/gnm-admission';
            $canon = seo_build_canonical_url($path);
            $stmt = mysqli_prepare($db, $sql);
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'iisssssss', $course['id'], $state['id'], $path, $canon, $title, $meta, $h1, $content, $faqJson);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        } else {
            $sql = "UPDATE course_state_pages
                    SET is_active=1, is_published=1, is_indexable=1,
                        source_page_path=?, title=?, meta_description=?, h1=?,
                        faq_json=?, content_html=COALESCE(NULLIF(content_html,''), ?)
                    WHERE course_id=? AND state_id=?";
            $path = '/uttar-pradesh/gnm-admission';
            $stmt = mysqli_prepare($db, $sql);
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ssssssii', $path, $title, $meta, $h1, $faqJson, $content, $course['id'], $state['id']);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }

        return ['ok' => true, 'message' => 'Seed ensured for gnm + uttar-pradesh + page'];
    }
}

if (!function_exists('seo_404')) {
    function seo_404($message = 'The page you are looking for is not available.')
    {
        http_response_code(404);
        $pageTitle = 'Page Not Found | IRME Institute';
        $pageDescription = 'Requested page could not be found.';
        $pageKeywords = 'IRME, page not found';
        $canonicalUrl = seo_build_canonical_url(strtok($_SERVER['REQUEST_URI'] ?? '/404', '?'));

        include __DIR__ . '/head.php';
        include __DIR__ . '/header.php';
        ?>
        <main class="py-5">
            <div class="container">
                <h1 class="mb-3">Page Not Found</h1>
                <p class="text-muted mb-4"><?= seo_safe_output($message) ?></p>
                <a class="btn btn-primary me-2" href="<?= seo_safe_output($BASE_URL ?? '') ?>/index.php">Go to Home</a>
                <a class="btn btn-outline-secondary" href="<?= seo_safe_output($BASE_URL ?? '') ?>/courses.php">Browse Courses</a>
            </div>
        </main>
        <?= seo_debug_dump() ?>
        <?php
        include __DIR__ . '/footer.php';
        include __DIR__ . '/foot.php';
        exit;
    }
}
