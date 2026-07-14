<?php
/**
 * QA checks for the first MBBS Abroad SEO publication batch.
 *
 * Usage:
 *   php tools/qa_mbbs_abroad_up_pages.php
 *   QA_BASE_URL=http://127.0.0.1/irme.in php tools/qa_mbbs_abroad_up_pages.php
 */

$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/tools/qa_mbbs_abroad_up_pages.php';

require_once __DIR__ . '/../include/config.php';
require_once __DIR__ . '/../include/seo_helpers.php';

$baseUrl = rtrim((string) (getenv('QA_BASE_URL') ?: 'http://127.0.0.1/irme.in'), '/');
$errors = [];
$rows = [];

function qa_add_result(array &$rows, string $name, bool $passed, string $detail): void
{
    $rows[] = [$passed ? 'PASS' : 'FAIL', $name, $detail];
}

function qa_error(array &$errors, string $message): void
{
    $errors[] = $message;
}

function qa_fetch(string $url): array
{
    $headers = [
        'http' => [
            'method' => 'GET',
            'timeout' => 20,
            'ignore_errors' => true,
            'header' => "User-Agent: IRME-MBBS-Abroad-QA/1.0\r\n",
        ],
    ];
    $context = stream_context_create($headers);
    $body = @file_get_contents($url, false, $context);
    $status = 0;
    foreach (($http_response_header ?? []) as $header) {
        if (preg_match('/^HTTP\/\S+\s+(\d+)/', $header, $m)) {
            $status = (int) $m[1];
            break;
        }
    }
    return ['status' => $status, 'body' => is_string($body) ? $body : ''];
}

function qa_contains(string $haystack, string $needle): bool
{
    return stripos($haystack, $needle) !== false;
}

function qa_meta_content(string $html, string $name): string
{
    $quotedName = preg_quote($name, '/');
    if (preg_match('/<meta\s+[^>]*name=["\']' . $quotedName . '["\'][^>]*content=["\']([^"\']*)["\'][^>]*>/i', $html, $m)) {
        return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    }
    if (preg_match('/<meta\s+[^>]*content=["\']([^"\']*)["\'][^>]*name=["\']' . $quotedName . '["\'][^>]*>/i', $html, $m)) {
        return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    }
    return '';
}

function qa_title(string $html): string
{
    if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
        return trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8'));
    }
    return '';
}

function qa_h1(string $html): string
{
    if (preg_match('/<h1[^>]*>(.*?)<\/h1>/is', $html, $m)) {
        return trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8'));
    }
    return '';
}

function qa_canonical(string $html): string
{
    if (preg_match('/<link\s+[^>]*rel=["\']canonical["\'][^>]*href=["\']([^"\']+)["\'][^>]*>/i', $html, $m)) {
        return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    }
    if (preg_match('/<link\s+[^>]*href=["\']([^"\']+)["\'][^>]*rel=["\']canonical["\'][^>]*>/i', $html, $m)) {
        return html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
    }
    return '';
}

function qa_page_checks(array &$rows, array &$errors, string $label, string $url, string $expectedTitlePart, string $expectedCanonical, array $requiredText): void
{
    $response = qa_fetch($url);
    $html = $response['body'];
    $statusOk = $response['status'] === 200;
    qa_add_result($rows, $label . ' HTTP 200', $statusOk, 'HTTP ' . $response['status'] . ' ' . $url);
    if (!$statusOk) {
        qa_error($errors, $label . ' did not return HTTP 200.');
        return;
    }

    $title = qa_title($html);
    $meta = qa_meta_content($html, 'description');
    $h1 = qa_h1($html);
    $canonical = qa_canonical($html);
    $robots = qa_meta_content($html, 'robots');

    $titleOk = qa_contains($title, $expectedTitlePart);
    qa_add_result($rows, $label . ' title', $titleOk, $title);
    if (!$titleOk) {
        qa_error($errors, $label . ' title is missing expected MBBS Abroad wording.');
    }

    $metaOk = qa_contains($meta, 'MBBS Abroad') && (qa_contains($meta, 'guidance') || qa_contains($meta, 'admission'));
    qa_add_result($rows, $label . ' meta description', $metaOk, $meta);
    if (!$metaOk) {
        qa_error($errors, $label . ' meta description is not MBBS-specific.');
    }

    $h1Ok = qa_contains($h1, $expectedTitlePart);
    qa_add_result($rows, $label . ' H1', $h1Ok, $h1);
    if (!$h1Ok) {
        qa_error($errors, $label . ' H1 is missing expected MBBS Abroad wording.');
    }

    $canonicalOk = rtrim($canonical, '/') === rtrim($expectedCanonical, '/');
    qa_add_result($rows, $label . ' canonical', $canonicalOk, $canonical);
    if (!$canonicalOk) {
        qa_error($errors, $label . ' canonical mismatch.');
    }

    $robotsOk = $robots === '' || stripos($robots, 'noindex') === false;
    qa_add_result($rows, $label . ' robots indexable', $robotsOk, $robots === '' ? '(no robots meta)' : $robots);
    if (!$robotsOk) {
        qa_error($errors, $label . ' is still noindex.');
    }

    $requiredOk = true;
    foreach ($requiredText as $text) {
        if (!qa_contains($html, $text)) {
            $requiredOk = false;
            qa_error($errors, $label . ' missing required text: ' . $text);
        }
    }
    qa_add_result($rows, $label . ' MBBS content', $requiredOk, implode(', ', $requiredText));

    $faqOk = qa_contains($html, 'FAQPage') || qa_contains($html, 'mainEntity');
    qa_add_result($rows, $label . ' FAQ schema', $faqOk, $faqOk ? 'FAQ schema found' : 'FAQ schema missing');
    if (!$faqOk) {
        qa_error($errors, $label . ' FAQ schema missing.');
    }

    $banned = [
        'Special Opportunity for Community Medical Practitioners',
        'Apply for Membership',
        'CMS ED Handbook',
        'IRME program overview (static hub)',
        'Alternative Medicine',
        'paramedical diploma',
    ];
    $bannedHits = [];
    foreach ($banned as $text) {
        if (qa_contains($html, $text)) {
            $bannedHits[] = $text;
        }
    }
    $bannedOk = $bannedHits === [];
    qa_add_result($rows, $label . ' contamination scan', $bannedOk, $bannedOk ? 'clean' : implode('; ', $bannedHits));
    if (!$bannedOk) {
        qa_error($errors, $label . ' contains non-MBBS contamination: ' . implode('; ', $bannedHits));
    }
}

$db = seo_db();
if (!$db) {
    fwrite(STDERR, "Database connection unavailable.\n");
    exit(2);
}

$course = seo_select_one(
    "SELECT id, course_slug, course_name, is_active, is_published, is_indexable
     FROM seo_courses
     WHERE course_slug = 'mbbs-abroad'
     LIMIT 1"
);
$state = seo_select_one(
    "SELECT ss.id AS state_id, ss.state_slug, ss.state_name, csp.id AS page_id,
            csp.is_active, csp.is_published, csp.is_indexable
     FROM course_state_pages csp
     INNER JOIN seo_courses sc ON sc.id = csp.course_id
     INNER JOIN seo_states ss ON ss.id = csp.state_id
     WHERE sc.course_slug = 'mbbs-abroad'
       AND ss.state_slug = 'uttar-pradesh'
     LIMIT 1"
);
$cityRows = seo_select_all(
    "SELECT ccp.id, city.city_name, city.city_slug, ccp.is_active, ccp.is_published, ccp.is_indexable
     FROM course_city_pages ccp
     INNER JOIN seo_courses sc ON sc.id = ccp.course_id
     INNER JOIN seo_states ss ON ss.id = ccp.state_id
     INNER JOIN seo_cities city ON city.id = ccp.city_id
     WHERE sc.course_slug = 'mbbs-abroad'
       AND ss.state_slug = 'uttar-pradesh'
     ORDER BY city.city_name ASC"
);

$courseOk = $course && (string) $course['is_active'] === '1' && (string) $course['is_published'] === '1' && (string) $course['is_indexable'] === '0';
qa_add_result($rows, 'base course flags', $courseOk, $course ? json_encode($course) : 'missing');
if (!$courseOk) {
    qa_error($errors, 'Base MBBS Abroad course flags are not active=1, published=1, indexable=0.');
}

$stateOk = $state && (string) $state['is_active'] === '1' && (string) $state['is_published'] === '1' && (string) $state['is_indexable'] === '1';
qa_add_result($rows, 'Uttar Pradesh state flags', $stateOk, $state ? json_encode($state) : 'missing');
if (!$stateOk) {
    qa_error($errors, 'Uttar Pradesh MBBS Abroad state page is not active/published/indexable.');
}

$activeCityCount = 0;
foreach ($cityRows as $city) {
    if ((string) $city['is_active'] === '1' && (string) $city['is_published'] === '1' && (string) $city['is_indexable'] === '1') {
        $activeCityCount++;
    }
}
$cityCountOk = count($cityRows) === 16 && $activeCityCount === 16;
qa_add_result($rows, 'UP city row count and flags', $cityCountOk, count($cityRows) . ' rows, ' . $activeCityCount . ' active/published/indexable');
if (!$cityCountOk) {
    qa_error($errors, 'Expected exactly 16 published/indexable UP MBBS city rows.');
}

$statePath = '/uttar-pradesh/mbbs-abroad-admission';
qa_page_checks(
    $rows,
    $errors,
    'Uttar Pradesh state page',
    $baseUrl . $statePath,
    'MBBS Abroad Admission Guidance in Uttar Pradesh',
    'https://irme.in' . $statePath,
    ['MBBS Abroad Guidance for Students from Uttar Pradesh', 'Important disclaimer']
);

foreach ($cityRows as $city) {
    $citySlug = (string) $city['city_slug'];
    $cityName = (string) $city['city_name'];
    qa_page_checks(
        $rows,
        $errors,
        $cityName . ' city page',
        $baseUrl . $statePath . '?city=' . rawurlencode($citySlug),
        'MBBS Abroad Admission Guidance in ' . $cityName,
        'https://irme.in' . $statePath . '?city=' . $citySlug,
        ['MBBS Abroad Guidance in ' . $cityName, 'Important disclaimer']
    );
}

$stateSitemap = qa_fetch($baseUrl . '/sitemap_course_states.php');
$citySitemap = qa_fetch($baseUrl . '/sitemap_course_cities.php');
$courseSitemap = qa_fetch($baseUrl . '/sitemap_courses.php');

$stateSitemapOk = $stateSitemap['status'] === 200 && qa_contains($stateSitemap['body'], '/uttar-pradesh/mbbs-abroad-admission');
qa_add_result($rows, 'state sitemap inclusion', $stateSitemapOk, 'HTTP ' . $stateSitemap['status']);
if (!$stateSitemapOk) {
    qa_error($errors, 'Published UP state URL is missing from state sitemap.');
}

$citySitemapOk = $citySitemap['status'] === 200;
foreach ($cityRows as $city) {
    $expected = '/uttar-pradesh/mbbs-abroad-admission?city=' . $city['city_slug'];
    if (!qa_contains($citySitemap['body'], $expected)) {
        $citySitemapOk = false;
        qa_error($errors, 'City sitemap missing ' . $expected);
    }
}
qa_add_result($rows, 'city sitemap inclusion', $citySitemapOk, 'HTTP ' . $citySitemap['status'] . ', checked ' . count($cityRows) . ' URLs');

$courseSitemapOk = $courseSitemap['status'] === 200 && !qa_contains($courseSitemap['body'], '/courses/mbbs-abroad');
qa_add_result($rows, 'base course sitemap exclusion', $courseSitemapOk, 'HTTP ' . $courseSitemap['status']);
if (!$courseSitemapOk) {
    qa_error($errors, 'Base MBBS Abroad course URL unexpectedly appears in course sitemap.');
}

$nonUpPublic = seo_select_one(
    "SELECT COUNT(*) AS cnt
     FROM course_state_pages csp
     INNER JOIN seo_courses sc ON sc.id = csp.course_id
     INNER JOIN seo_states ss ON ss.id = csp.state_id
     WHERE sc.course_slug = 'mbbs-abroad'
       AND ss.state_slug <> 'uttar-pradesh'
       AND (csp.is_active = 1 OR csp.is_published = 1 OR csp.is_indexable = 1)"
);
$nonUpOk = $nonUpPublic && (int) $nonUpPublic['cnt'] === 0;
qa_add_result($rows, 'other MBBS states remain draft', $nonUpOk, $nonUpPublic ? $nonUpPublic['cnt'] . ' public rows' : 'query failed');
if (!$nonUpOk) {
    qa_error($errors, 'One or more non-UP MBBS state rows became public.');
}

$widths = [6, 36, 100];
printf("%-6s  %-36s  %s\n", 'Status', 'Check', 'Detail');
printf("%'-6s  %'-36s  %'-100s\n", '', '', '');
foreach ($rows as $row) {
    printf("%-6s  %-36s  %s\n", $row[0], substr($row[1], 0, $widths[1]), substr((string) $row[2], 0, $widths[2]));
}

if ($errors !== []) {
    fwrite(STDERR, "\nFailures:\n- " . implode("\n- ", $errors) . "\n");
    exit(1);
}

echo "\nAll MBBS Abroad Uttar Pradesh SEO QA checks passed.\n";
exit(0);
