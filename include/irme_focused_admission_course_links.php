<?php
/**
 * Homepage / nav links to national SEO course hubs (/courses/{slug}).
 * Keep slugs in sync with include/seo_focused_admission_courses.php.
 *
 * @return list<array{slug:string,label:string,blurb:string}>
 */
function irme_focused_admission_courses_nav_data(): array
{
    return [
        [
            'slug' => 'community-health',
            'label' => 'Community Health Certificate',
            'blurb' => '6 months · online admission & exam',
        ],
        [
            'slug' => 'maternal-child-health-nursing',
            'label' => 'Maternal & Child Health Nursing',
            'blurb' => '6 months certificate · online support',
        ],
        [
            'slug' => 'child-health-care',
            'label' => 'Child / Pediatric Health Care',
            'blurb' => '6 months certificate pathway',
        ],
    ];
}

function irme_focused_course_hub_href(string $slug): string
{
    global $BASE_URL;
    if (!isset($BASE_URL)) {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
        $BASE_URL = $isLocal ? '/irme.in' : '';
    }
    $slug = trim($slug, '/');

    return rtrim((string) $BASE_URL, '/') . '/courses/' . $slug;
}
