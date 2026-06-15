<?php
/**
 * Seed / upgrade 5 focused admission SEO courses + course_state_pages + course_city_pages (idempotent).
 *
 * CLI:
 *   php tools/seo_seed_focused_admission_courses.php --dry-run
 *   php tools/seo_seed_focused_admission_courses.php --run
 *
 * Web (local/admin): same flags as query string dry_run=1 / run=1
 */

declare(strict_types=1);

$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
require_once __DIR__ . '/../include/config.php';
require_once __DIR__ . '/../include/seo_helpers.php';
require_once __DIR__ . '/../include/seo_render.php';
require_once __DIR__ . '/../include/seo_course_state_templates.php';
require_once __DIR__ . '/../include/seo_focused_admission_courses.php';

header('Content-Type: text/plain; charset=utf-8');
seo_tools_require_access();

if (!$conn) {
    http_response_code(500);
    echo "DB connection failed.\n";
    exit(1);
}

$argv = $_SERVER['argv'] ?? [];
$cliDry = in_array('--dry-run', $argv, true);
$cliRun = in_array('--run', $argv, true);
$isRun = (isset($_GET['run']) && $_GET['run'] === '1') || $cliRun;
$isRun = $cliDry ? false : $isRun;
$dry = !$isRun;

function fcol(mysqli $conn, string $table): array
{
    $out = [];
    $safe = mysqli_real_escape_string($conn, $table);
    $r = mysqli_query($conn, "SHOW COLUMNS FROM `{$safe}`");
    while ($r && ($row = mysqli_fetch_assoc($r))) {
        $out[(string) $row['Field']] = $row;
    }

    return $out;
}

function fesc(mysqli $conn, string $s): string
{
    return mysqli_real_escape_string($conn, $s);
}

$coursesSpec = [
    'community-health' => ['code' => 'COMMCH', 'name' => 'Certificate in Community Health (6 Months)', 'prio' => 84],
    'maternal-child-health-nursing' => ['code' => 'MATCHN', 'name' => 'Certificate in Maternal and Child Health Nursing (6 Months)', 'prio' => 84],
    'child-health-care' => ['code' => 'CHILDCH', 'name' => 'Certificate in Child Health Care / Pediatric Health Care (6 Months)', 'prio' => 84],
    'dpharma' => ['code' => 'DPHARMA', 'name' => 'D.Pharm (Diploma in Pharmacy)', 'prio' => 86],
    'bpharma' => ['code' => 'BPHARMA', 'name' => 'B.Pharm (Bachelor of Pharmacy)', 'prio' => 86],
];

$summary = [
    'dry_run' => $dry,
    'seo_courses_upserted' => 0,
    'course_state_inserted' => 0,
    'course_state_updated' => 0,
    'course_city_inserted' => 0,
    'reference_course_slug' => null,
    'skipped_city_copy' => '',
];

$courseCols = fcol($conn, 'seo_courses');
$cspCols = fcol($conn, 'course_state_pages');
$ccpCols = fcol($conn, 'course_city_pages');

if (!isset($courseCols['course_slug'], $cspCols['course_id'], $cspCols['state_id'])) {
    echo "Required tables/columns missing (seo_courses / course_state_pages).\n";
    exit(1);
}

echo "Mode: " . ($dry ? "DRY RUN (no writes)\n" : "RUN (writes enabled)\n\n");

// --- Reference course for city cloning ---
$refSlug = null;
$refId = null;
foreach (['cms-ed', 'bnys'] as $cand) {
    $q = mysqli_query($conn, "SELECT id, course_slug FROM seo_courses WHERE course_slug='" . fesc($conn, $cand) . "' LIMIT 1");
    if ($q && ($rw = mysqli_fetch_assoc($q))) {
        $refSlug = (string) $rw['course_slug'];
        $refId = (int) $rw['id'];
        break;
    }
}
if ($refSlug === null || !$refId) {
    $summary['skipped_city_copy'] = 'No reference course (cms-ed or bnys) in seo_courses.';
} else {
    $summary['reference_course_slug'] = $refSlug;
}

echo "Reference city template course: " . ($refSlug ?? '(none)') . "\n\n";

// --- Upsert seo_courses ---
foreach ($coursesSpec as $slug => $spec) {
    $name = (string) $spec['name'];
    $code = (string) $spec['code'];
    $prio = (int) $spec['prio'];
    $titleTpl = $name . ' Admission 2026 | Fees, Eligibility, Career Scope | IRME';
    $metaTpl = 'Apply for ' . $name . '. Check eligibility, duration, fees, online admission process, scope and career guidance. Contact IRME for admission support.';
    $h1Tpl = $name . ' Admission 2026';
    $src = '/courses/' . $slug;

    $exists = mysqli_query($conn, "SELECT id FROM seo_courses WHERE course_slug='" . fesc($conn, $slug) . "' LIMIT 1");
    $row = $exists ? mysqli_fetch_assoc($exists) : null;

    if ($dry) {
        echo "[dry-run] seo_courses " . ($row ? 'UPDATE' : 'INSERT') . " slug={$slug}\n";
        $summary['seo_courses_upserted']++;
        continue;
    }

    if (!$row) {
        $fields = ['course_slug', 'course_code', 'course_name', 'is_active', 'is_published', 'is_indexable', 'priority_score', 'source_page_path', 'default_title_tpl', 'default_meta_description_tpl', 'default_h1_tpl'];
        $vals = ["'" . fesc($conn, $slug) . "'", "'" . fesc($conn, $code) . "'", "'" . fesc($conn, $name) . "'", '1', '1', '1', (string) $prio, "'" . fesc($conn, $src) . "'", "'" . fesc($conn, $titleTpl) . "'", "'" . fesc($conn, $metaTpl) . "'", "'" . fesc($conn, $h1Tpl) . "'"];
        if (isset($courseCols['quality_score'])) {
            $fields[] = 'quality_score';
            $vals[] = '65';
        }
        $sqlIns = 'INSERT INTO seo_courses (`' . implode('`,`', $fields) . '`) VALUES (' . implode(',', $vals) . ')';
        if (!mysqli_query($conn, $sqlIns)) {
            fwrite(STDERR, "seo_courses INSERT failed ({$slug}): " . mysqli_error($conn) . "\n");
        }
        $summary['seo_courses_upserted']++;
    } else {
        $id = (int) $row['id'];
        $upd = [
            "course_name='" . fesc($conn, $name) . "'",
            "course_code='" . fesc($conn, $code) . "'",
            'is_active=1',
            'is_published=1',
            'is_indexable=1',
            'priority_score=' . (string) $prio,
            "source_page_path='" . fesc($conn, $src) . "'",
            "default_title_tpl='" . fesc($conn, $titleTpl) . "'",
            "default_meta_description_tpl='" . fesc($conn, $metaTpl) . "'",
            "default_h1_tpl='" . fesc($conn, $h1Tpl) . "'",
        ];
        if (isset($courseCols['canonical_url'])) {
            $upd[] = "canonical_url='" . fesc($conn, 'https://irme.in' . $src) . "'";
        }
        if (!mysqli_query($conn, 'UPDATE seo_courses SET ' . implode(',', $upd) . ' WHERE id=' . $id)) {
            fwrite(STDERR, "seo_courses UPDATE failed ({$slug}): " . mysqli_error($conn) . "\n");
        }
        $summary['seo_courses_upserted']++;
    }
}

// Reload course ids
$courseIds = [];
foreach (array_keys($coursesSpec) as $slug) {
    $q = mysqli_query($conn, "SELECT id, course_name, course_slug FROM seo_courses WHERE course_slug='" . fesc($conn, $slug) . "' LIMIT 1");
    if ($q && ($rw = mysqli_fetch_assoc($q))) {
        $courseIds[$slug] = $rw;
    }
}

$states = [];
$qs = mysqli_query($conn, 'SELECT id, state_name, state_slug FROM seo_states WHERE is_active=1 AND is_excluded=0 ORDER BY priority_score DESC, state_name ASC');
while ($qs && ($r = mysqli_fetch_assoc($qs))) {
    $states[] = $r;
}

// --- course_state_pages ---
foreach ($courseIds as $slug => $crow) {
    $cid = (int) $crow['id'];
    $cname = (string) $crow['course_name'];
    $disp = seo_course_display_name($cname, $slug);
    foreach ($states as $st) {
        $sid = (int) $st['id'];
        $stateName = (string) $st['state_name'];
        $stateSlug = (string) $st['state_slug'];
        $path = '/' . $stateSlug . '/' . $slug . '-admission';
        $canon = 'https://irme.in' . $path;
        $title = seo_focused_csp_public_title($disp, $stateName);
        $meta = seo_focused_csp_public_meta($disp, $stateName);
        $h1 = seo_focused_csp_public_h1($disp, $stateName);
        $html = seo_focused_state_page_html($slug, $stateName);
        $faq = json_encode(seo_focused_faq_entries($slug, $disp, $stateName), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $ex = mysqli_query($conn, 'SELECT id FROM course_state_pages WHERE course_id=' . $cid . ' AND state_id=' . $sid . ' LIMIT 1');
        $exRow = $ex ? mysqli_fetch_assoc($ex) : null;

        if ($dry) {
            echo "[dry-run] CSP " . ($exRow ? 'update' : 'insert') . " {$stateSlug}/{$slug}\n";
            $exRow ? $summary['course_state_updated']++ : $summary['course_state_inserted']++;
            continue;
        }

        if (!$exRow) {
            $fields = ['course_id', 'state_id', 'is_active', 'is_published', 'is_indexable', 'priority_score', 'source_page_path', 'canonical_url', 'title', 'meta_description', 'h1', 'content_html', 'faq_json'];
            $fv = [
                (string) $cid,
                (string) $sid,
                '1',
                '1',
                '1',
                '72',
                "'" . fesc($conn, $path) . "'",
                "'" . fesc($conn, $canon) . "'",
                "'" . fesc($conn, $title) . "'",
                "'" . fesc($conn, $meta) . "'",
                "'" . fesc($conn, $h1) . "'",
                "'" . fesc($conn, $html) . "'",
                "'" . fesc($conn, $faq) . "'",
            ];
            if (isset($cspCols['quality_score'])) {
                $fields[] = 'quality_score';
                $fv[] = '60';
            }
            if (isset($cspCols['published_at'])) {
                $fields[] = 'published_at';
                $fv[] = 'NOW()';
            }
            $sql = 'INSERT INTO course_state_pages (`' . implode('`,`', $fields) . '`) VALUES (' . implode(',', $fv) . ')';
            if (!mysqli_query($conn, $sql)) {
                fwrite(STDERR, "course_state_pages INSERT failed ({$slug}/{$stateSlug}): " . mysqli_error($conn) . "\n");
            }
            $summary['course_state_inserted']++;
        } else {
            $eid = (int) $exRow['id'];
            if (!mysqli_query(
                $conn,
                "UPDATE course_state_pages SET is_active=1,is_published=1,is_indexable=1,source_page_path='" . fesc($conn, $path)
                . "',canonical_url='" . fesc($conn, $canon) . "',title='" . fesc($conn, $title) . "',meta_description='" . fesc($conn, $meta)
                . "',h1='" . fesc($conn, $h1) . "',content_html='" . fesc($conn, $html) . "',faq_json='" . fesc($conn, $faq)
                . "' WHERE id=" . $eid
            )) {
                fwrite(STDERR, "course_state_pages UPDATE failed ({$slug}/{$stateSlug}): " . mysqli_error($conn) . "\n");
            }
            $summary['course_state_updated']++;
        }
    }
}

// --- course_city_pages (clone from reference) ---
if ($refSlug !== null && $refId && !empty($ccpCols['course_id']) && !empty($ccpCols['state_id'])) {
    $cityIdCol = null;
    if (!empty($ccpCols['city_id'])) {
        $cityIdCol = 'city_id';
    } elseif (!empty($ccpCols['seo_city_id'])) {
        $cityIdCol = 'seo_city_id';
    }

    if ($cityIdCol === null && empty($ccpCols['city_slug'])) {
        $summary['skipped_city_copy'] = 'course_city_pages has no city_id / seo_city_id / city_slug.';
    } else {
        if ($cityIdCol !== null) {
            $sqlRef = "SELECT ccp.*, ss.state_slug, ss.state_name, ci.city_slug, ci.city_name
                FROM course_city_pages ccp
                INNER JOIN seo_states ss ON ss.id = ccp.state_id
                LEFT JOIN seo_cities ci ON ci.id = ccp." . $cityIdCol . '
                WHERE ccp.course_id = ' . (int) $refId . '
                  AND ccp.is_active = 1 AND ccp.is_published = 1';
        } else {
            $cn = !empty($ccpCols['city_name']) ? 'ccp.city_name' : "''";
            $sqlRef = "SELECT ccp.*, ss.state_slug, ss.state_name, ccp.city_slug, {$cn} AS city_name
                FROM course_city_pages ccp
                INNER JOIN seo_states ss ON ss.id = ccp.state_id
                WHERE ccp.course_id = " . (int) $refId . '
                  AND ccp.is_active = 1 AND ccp.is_published = 1';
        }
        $qr = mysqli_query($conn, $sqlRef);
        $refRows = [];
        while ($qr && ($r = mysqli_fetch_assoc($qr))) {
            $refRows[] = $r;
        }

        foreach ($courseIds as $slug => $crow) {
            $cid = (int) $crow['id'];
            $cname = (string) $crow['course_name'];
            $disp = seo_course_display_name($cname, $slug);
            foreach ($refRows as $rr) {
                $stateSlug = (string) ($rr['state_slug'] ?? '');
                $stateName = (string) ($rr['state_name'] ?? '');
                $citySlug = (string) ($rr['city_slug'] ?? '');
                $cityName = (string) ($rr['city_name'] ?? '');
                if ($cityName === '' && $citySlug !== '') {
                    $cityName = ucwords(str_replace('-', ' ', $citySlug));
                }
                if ($stateSlug === '' || $citySlug === '') {
                    continue;
                }
                if ($cityIdCol !== null && empty($rr[$cityIdCol])) {
                    continue;
                }

                if ($cityIdCol !== null) {
                    $dupSql = 'SELECT id FROM course_city_pages WHERE course_id=' . $cid . ' AND state_id=' . (int) $rr['state_id'] . ' AND ' . $cityIdCol . '=' . (int) $rr[$cityIdCol] . ' LIMIT 1';
                } else {
                    $dupSql = 'SELECT id FROM course_city_pages WHERE course_id=' . $cid . ' AND state_id=' . (int) $rr['state_id'] . " AND city_slug='" . fesc($conn, $citySlug) . "' LIMIT 1";
                }
                $dq = mysqli_query($conn, $dupSql);
                if ($dq && mysqli_fetch_assoc($dq)) {
                    continue;
                }

                $path = '/' . $stateSlug . '/' . $slug . '-admission?city=' . rawurlencode($citySlug);
                $canon = 'https://irme.in' . $path;
                $title = seo_focused_city_public_title($disp, $cityName, $stateName);
                $meta = seo_focused_city_public_meta($disp, $cityName, $stateName);
                $h1 = seo_focused_city_public_h1($disp, $cityName, $stateName);
                $html = seo_focused_city_content_lead($slug, $disp, $cityName, $stateName) . seo_focused_state_page_html($slug, $stateName);

                if ($dry) {
                    echo "[dry-run] CCP insert {$slug} {$stateSlug} ?city={$citySlug}\n";
                    $summary['course_city_inserted']++;
                    continue;
                }

                $fields = [];
                $vals = [];
                $fields[] = 'course_id';
                $vals[] = (string) $cid;
                $fields[] = 'state_id';
                $vals[] = (string) (int) $rr['state_id'];
                if ($cityIdCol !== null) {
                    $fields[] = $cityIdCol;
                    $vals[] = (string) (int) $rr[$cityIdCol];
                } elseif (!empty($ccpCols['city_slug'])) {
                    $fields[] = 'city_slug';
                    $vals[] = "'" . fesc($conn, $citySlug) . "'";
                    if (!empty($ccpCols['city_name'])) {
                        $fields[] = 'city_name';
                        $vals[] = "'" . fesc($conn, $cityName) . "'";
                    }
                }
                foreach (['title', 'meta_description', 'h1', 'content_html', 'faq_json', 'canonical_url', 'source_page_path', 'is_active', 'is_published', 'is_indexable', 'priority_score', 'quality_score', 'published_at'] as $col) {
                    if (!isset($ccpCols[$col])) {
                        continue;
                    }
                    $fields[] = $col;
                    if ($col === 'title') {
                        $vals[] = "'" . fesc($conn, $title) . "'";
                    } elseif ($col === 'meta_description') {
                        $vals[] = "'" . fesc($conn, $meta) . "'";
                    } elseif ($col === 'h1') {
                        $vals[] = "'" . fesc($conn, $h1) . "'";
                    } elseif ($col === 'content_html') {
                        $vals[] = "'" . fesc($conn, $html) . "'";
                    } elseif ($col === 'faq_json') {
                        $faqC = json_encode(seo_focused_faq_entries($slug, $disp, $stateName), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        $vals[] = "'" . fesc($conn, $faqC) . "'";
                    } elseif ($col === 'canonical_url') {
                        $vals[] = "'" . fesc($conn, $canon) . "'";
                    } elseif ($col === 'source_page_path') {
                        $vals[] = "'" . fesc($conn, $path) . "'";
                    } elseif ($col === 'is_active' || $col === 'is_published' || $col === 'is_indexable') {
                        $vals[] = '1';
                    } elseif ($col === 'priority_score') {
                        $vals[] = isset($rr['priority_score']) ? (string) (int) $rr['priority_score'] : '68';
                    } elseif ($col === 'quality_score') {
                        $vals[] = '58';
                    } elseif ($col === 'published_at') {
                        $vals[] = 'NOW()';
                    }
                }

                $sqlI = 'INSERT INTO course_city_pages (`' . implode('`,`', $fields) . '`) VALUES (' . implode(',', $vals) . ')';
                if (!mysqli_query($conn, $sqlI)) {
                    fwrite(STDERR, "course_city_pages INSERT failed ({$slug}/{$stateSlug}/{$citySlug}): " . mysqli_error($conn) . "\n");
                }
                $summary['course_city_inserted']++;
            }
        }
    }
}

echo "\n--- Summary ---\n";
echo json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
