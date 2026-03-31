<?php
declare(strict_types=1);

/**
 * Shared SEO audit engine (Phase 6 logic) for CLI tools and admin dashboard.
 * Single source of truth for scoring, issues, thin/duplicate flags.
 */

/** Issue label when HTML body is NULL, whitespace-only, or has no visible text after stripping tags. */
if (!defined('SEO_AUDIT_ISSUE_MISSING_BODY')) {
    define('SEO_AUDIT_ISSUE_MISSING_BODY', 'missing main body content');
}

/**
 * Minimum word count (strip_tags + whitespace collapse) for “thin” — pages below this and not missing count as thin.
 * Course templates (seo_courses) do not have a body column; they are excluded from body missing/thin metrics.
 */
if (!defined('SEO_AUDIT_THIN_MIN_WORDS_STATE')) {
    define('SEO_AUDIT_THIN_MIN_WORDS_STATE', 250);
}
if (!defined('SEO_AUDIT_THIN_MIN_WORDS_COURSE_STATE')) {
    define('SEO_AUDIT_THIN_MIN_WORDS_COURSE_STATE', 300);
}
if (!defined('SEO_AUDIT_THIN_MIN_WORDS_COURSE_CITY')) {
    define('SEO_AUDIT_THIN_MIN_WORDS_COURSE_CITY', 300);
}

if (!function_exists('seo_audit_table_exists')) {
    function seo_audit_table_exists(mysqli $conn, string $table): bool
    {
        $t = mysqli_real_escape_string($conn, $table);
        $res = mysqli_query($conn, "SHOW TABLES LIKE '{$t}'");

        return (bool) ($res && mysqli_num_rows($res) > 0);
    }
}

if (!function_exists('seo_audit_table_columns')) {
    /** @return array<string, true> */
    function seo_audit_table_columns(mysqli $conn, string $table): array
    {
        $out = [];
        if (!seo_audit_table_exists($conn, $table)) {
            return $out;
        }
        $t = mysqli_real_escape_string($conn, $table);
        $res = mysqli_query($conn, "SHOW COLUMNS FROM `{$t}`");
        while ($res && ($row = mysqli_fetch_assoc($res))) {
            $out[(string) $row['Field']] = true;
        }

        return $out;
    }
}

if (!function_exists('seo_audit_content_html_is_missing')) {
    /**
     * True when DB field is NULL/blank OR HTML has no visible text (e.g. only empty tags / &nbsp;).
     * Equivalent intent: TRIM(col) = '' OR TRIM(REGEXP_REPLACE(strip_tags(col), ...)) = '' (evaluated in PHP).
     */
    function seo_audit_content_html_is_missing(?string $html): bool
    {
        if ($html === null) {
            return true;
        }
        if (trim($html) === '') {
            return true;
        }
        $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($html)));

        return $plain === '';
    }
}

if (!function_exists('seo_audit_word_count')) {
    function seo_audit_word_count(string $html): int
    {
        $txt = trim(preg_replace('/\s+/', ' ', strip_tags($html)));
        if ($txt === '') {
            return 0;
        }
        return count(preg_split('/\s+/', $txt));
    }
}

if (!function_exists('seo_audit_slug_ok')) {
    function seo_audit_slug_ok(string $slug): bool
    {
        return (bool) preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug);
    }
}

if (!function_exists('seo_audit_len')) {
    function seo_audit_len(string $s): int
    {
        return mb_strlen(trim($s));
    }
}

if (!function_exists('seo_audit_norm_text')) {
    function seo_audit_norm_text(string $s): string
    {
        $s = strtolower(trim(strip_tags($s)));
        $s = preg_replace('/\s+/', ' ', $s);
        return (string) $s;
    }
}

if (!function_exists('seo_audit_json_faq_count')) {
    function seo_audit_json_faq_count(string $json): int
    {
        if (trim($json) === '') {
            return 0;
        }
        $arr = json_decode($json, true);
        if (!is_array($arr)) {
            return -1;
        }
        $valid = 0;
        foreach ($arr as $item) {
            if (!is_array($item)) {
                continue;
            }
            $q = trim((string) ($item['question'] ?? $item['q'] ?? ''));
            $a = trim((string) ($item['answer'] ?? $item['a'] ?? ''));
            if ($q !== '' && $a !== '') {
                $valid++;
            }
        }
        return $valid;
    }
}

if (!function_exists('seo_audit_status_from_score')) {
    function seo_audit_status_from_score(int $score): string
    {
        if ($score >= 80) {
            return 'Strong';
        }
        if ($score >= 60) {
            return 'Medium';
        }
        return 'Weak';
    }
}

if (!function_exists('seo_audit_recommendation')) {
    function seo_audit_recommendation(int $score, bool $thin, bool $dup, array $issues): string
    {
        if ($score < 60 || $thin || $dup || in_array('missing title', $issues, true) || in_array('missing meta description', $issues, true)) {
            return 'NOINDEX';
        }
        if ($score >= 75) {
            return 'INDEX';
        }
        return 'IMPROVE';
    }
}

if (!function_exists('seo_audit_fetch_all')) {
    function seo_audit_fetch_all(mysqli $conn, string $sql): array
    {
        $rows = [];
        $res = mysqli_query($conn, $sql);
        while ($res && ($row = mysqli_fetch_assoc($res))) {
            $rows[] = $row;
        }
        return $rows;
    }
}

if (!function_exists('seo_audit_fetch_sources')) {
    /**
     * @return array{courses: array, states: array, pages: array}
     */
    function seo_audit_fetch_sources(mysqli $conn): array
    {
        $courses = seo_audit_fetch_all(
            $conn,
            "SELECT id, course_slug, course_name, default_title_tpl, default_meta_description_tpl, default_h1_tpl,
                    is_active, is_published, is_indexable, created_at, updated_at
             FROM seo_courses ORDER BY id ASC"
        );
        $states = seo_audit_fetch_all(
            $conn,
            "SELECT id, state_slug, state_name, is_active, is_excluded, canonical_url,
                    meta_title, meta_description, h1, content_html, faq_json, robots_directive,
                    priority_score, quality_score, notes, created_at, updated_at
             FROM seo_states ORDER BY id ASC"
        );
        $pages = seo_audit_fetch_all(
            $conn,
            "SELECT
                csp.id,
                csp.course_id,
                csp.state_id,
                csp.title,
                csp.meta_description,
                csp.h1,
                csp.content_html,
                csp.faq_json,
                csp.is_active,
                csp.is_published,
                csp.is_indexable,
                csp.canonical_url,
                csp.priority_score,
                csp.updated_at,
                sc.course_slug,
                sc.course_name,
                ss.state_slug,
                ss.state_name
             FROM course_state_pages csp
             LEFT JOIN seo_courses sc ON sc.id = csp.course_id
             LEFT JOIN seo_states ss ON ss.id = csp.state_id
             ORDER BY csp.id ASC"
        );

        return ['courses' => $courses, 'states' => $states, 'pages' => $pages];
    }
}

if (!function_exists('seo_audit_fetch_course_city_pages')) {
    /**
     * Optional per-course city pages (table may not exist on all installs).
     *
     * @return list<array<string, mixed>>
     */
    function seo_audit_fetch_course_city_pages(mysqli $conn): array
    {
        if (!seo_audit_table_exists($conn, 'course_city_pages')) {
            return [];
        }
        $cols = seo_audit_table_columns($conn, 'course_city_pages');
        foreach (['id', 'course_id', 'state_id'] as $req) {
            if (empty($cols[$req])) {
                return [];
            }
        }
        $contentCol = null;
        foreach (['content_html', 'content', 'long_description'] as $c) {
            if (!empty($cols[$c])) {
                $contentCol = $c;
                break;
            }
        }
        if ($contentCol === null) {
            return [];
        }
        $faqExpr = !empty($cols['faq_json']) ? "ccp.faq_json" : "''";
        $titleExpr = "''";
        foreach (['title', 'meta_title', 'seo_title'] as $c) {
            if (!empty($cols[$c])) {
                $titleExpr = "ccp.{$c}";
                break;
            }
        }
        $metaExpr = "''";
        foreach (['meta_description', 'seo_description', 'description'] as $c) {
            if (!empty($cols[$c])) {
                $metaExpr = "ccp.{$c}";
                break;
            }
        }
        $h1Expr = "''";
        foreach (['h1', 'h1_title'] as $c) {
            if (!empty($cols[$c])) {
                $h1Expr = "ccp.{$c}";
                break;
            }
        }
        $activeExpr = !empty($cols['is_active']) ? 'ccp.is_active' : "'1'";
        $pubExpr = !empty($cols['is_published']) ? 'ccp.is_published' : "'1'";
        $ixExpr = !empty($cols['is_indexable']) ? 'ccp.is_indexable' : "'1'";
        $canonExpr = !empty($cols['canonical_url']) ? 'ccp.canonical_url' : "''";
        $prioExpr = !empty($cols['priority_score']) ? 'ccp.priority_score' : '0';
        $updExpr = !empty($cols['updated_at']) ? 'ccp.updated_at' : "''";

        $cityJoin = '';
        $citySelect = ", '' AS city_slug, '' AS city_name";
        if (!empty($cols['city_id']) && seo_audit_table_exists($conn, 'seo_cities')) {
            $cityJoin = ' LEFT JOIN seo_cities ccity ON ccity.id = ccp.city_id';
            $citySelect = ', IFNULL(ccity.city_slug, \'\') AS city_slug, IFNULL(ccity.city_name, \'\') AS city_name';
        } elseif (!empty($cols['seo_city_id']) && seo_audit_table_exists($conn, 'seo_cities')) {
            $cityJoin = ' LEFT JOIN seo_cities ccity ON ccity.id = ccp.seo_city_id';
            $citySelect = ', IFNULL(ccity.city_slug, \'\') AS city_slug, IFNULL(ccity.city_name, \'\') AS city_name';
        } elseif (!empty($cols['city_slug'])) {
            $citySelect = ', IFNULL(ccp.city_slug, \'\') AS city_slug';
            $citySelect .= !empty($cols['city_name']) ? ', IFNULL(ccp.city_name, \'\') AS city_name' : ", '' AS city_name";
        }

        $sql = "SELECT ccp.id, ccp.course_id, ccp.state_id,
                {$titleExpr} AS title,
                {$metaExpr} AS meta_description,
                {$h1Expr} AS h1,
                ccp.{$contentCol} AS content_html,
                {$faqExpr} AS faq_json,
                {$activeExpr} AS is_active,
                {$pubExpr} AS is_published,
                {$ixExpr} AS is_indexable,
                {$canonExpr} AS canonical_url,
                {$prioExpr} AS priority_score,
                {$updExpr} AS updated_at,
                sc.course_slug, sc.course_name, ss.state_slug, ss.state_name
                {$citySelect}
            FROM course_city_pages ccp
            LEFT JOIN seo_courses sc ON sc.id = ccp.course_id
            LEFT JOIN seo_states ss ON ss.id = ccp.state_id
            {$cityJoin}
            ORDER BY ccp.id ASC";

        return seo_audit_fetch_all($conn, $sql);
    }
}

if (!function_exists('seo_audit_build_duplicate_maps')) {
    /**
     * @param array{courses: array, states: array, pages: array} $sources
     * @return array{titleMap: array, metaMap: array, contentMap: array, dupTitleSet: array, dupMetaSet: array, dupContentSet: array, dupGroups: array}
     */
    function seo_audit_build_duplicate_maps(array $sources): array
    {
        $courses = $sources['courses'];
        $states = $sources['states'];
        $pages = $sources['pages'];
        $cityPages = $sources['city_pages'] ?? [];

        $titleMap = [];
        $metaMap = [];
        $contentMap = [];

        foreach ($courses as $r) {
            $title = seo_audit_norm_text((string) ($r['default_title_tpl'] ?? ''));
            $meta = seo_audit_norm_text((string) ($r['default_meta_description_tpl'] ?? ''));
            if ($title !== '') {
                $titleMap['course:' . $title][] = 'course:' . $r['id'];
            }
            if ($meta !== '') {
                $metaMap['course:' . $meta][] = 'course:' . $r['id'];
            }
        }
        foreach ($pages as $r) {
            $title = seo_audit_norm_text((string) ($r['title'] ?? ''));
            $meta = seo_audit_norm_text((string) ($r['meta_description'] ?? ''));
            $content = seo_audit_norm_text((string) ($r['content_html'] ?? ''));
            if ($title !== '') {
                $titleMap['csp:' . $title][] = 'csp:' . $r['id'];
            }
            if ($meta !== '') {
                $metaMap['csp:' . $meta][] = 'csp:' . $r['id'];
            }
            if ($content !== '') {
                $contentMap[$content][] = 'csp:' . $r['id'];
            }
        }
        foreach ($cityPages as $r) {
            $title = seo_audit_norm_text((string) ($r['title'] ?? ''));
            $meta = seo_audit_norm_text((string) ($r['meta_description'] ?? ''));
            $content = seo_audit_norm_text((string) ($r['content_html'] ?? ''));
            if ($title !== '') {
                $titleMap['ccp:' . $title][] = 'ccp:' . $r['id'];
            }
            if ($meta !== '') {
                $metaMap['ccp:' . $meta][] = 'ccp:' . $r['id'];
            }
            if ($content !== '') {
                $contentMap[$content][] = 'ccp:' . $r['id'];
            }
        }
        foreach ($states as $r) {
            $title = seo_audit_norm_text((string) ($r['state_name'] ?? ''));
            if ($title !== '') {
                $titleMap['state:' . $title][] = 'state:' . $r['id'];
            }
        }

        $dupTitleSet = [];
        $dupMetaSet = [];
        $dupContentSet = [];
        $dupGroups = ['title' => 0, 'meta' => 0, 'content' => 0];

        foreach ($titleMap as $ids) {
            if (count($ids) > 1) {
                $dupGroups['title']++;
                foreach ($ids as $id) {
                    $dupTitleSet[$id] = true;
                }
            }
        }
        foreach ($metaMap as $ids) {
            if (count($ids) > 1) {
                $dupGroups['meta']++;
                foreach ($ids as $id) {
                    $dupMetaSet[$id] = true;
                }
            }
        }
        foreach ($contentMap as $k => $ids) {
            if (count($ids) > 1 && seo_audit_word_count($k) > 40) {
                $dupGroups['content']++;
                foreach ($ids as $id) {
                    $dupContentSet[$id] = true;
                }
            }
        }

        return [
            'titleMap' => $titleMap,
            'metaMap' => $metaMap,
            'contentMap' => $contentMap,
            'dupTitleSet' => $dupTitleSet,
            'dupMetaSet' => $dupMetaSet,
            'dupContentSet' => $dupContentSet,
            'dupGroups' => $dupGroups,
        ];
    }
}

if (!function_exists('seo_audit_build_passes')) {
    function seo_audit_build_passes(array $issues): array
    {
        $issueSet = array_flip($issues);
        $candidates = [
            'Title is present and usable',
            'Meta description is present',
            'H1 is present',
            'Slug structure is valid',
            'Main content meets minimum depth',
            'FAQ block is present',
            'No duplicate title risk detected',
            'No duplicate meta risk detected',
            'Course is active and published',
            'State is active and not excluded',
        ];
        $passes = [];
        foreach ($candidates as $c) {
            // passes are filled per page type in auditors — this is a fallback
            $passes[] = $c;
        }
        unset($issueSet);
        return $passes;
    }
}

if (!function_exists('seo_audit_score_course')) {
    function seo_audit_score_course(array $r, array $dupTitleSet, array $dupMetaSet, ?int $courseId = null): array
    {
        $idKey = 'course:' . $r['id'];
        $slug = trim((string) ($r['course_slug'] ?? ''));
        $title = trim((string) ($r['default_title_tpl'] ?? ''));
        $meta = trim((string) ($r['default_meta_description_tpl'] ?? ''));
        $h1 = trim((string) ($r['default_h1_tpl'] ?? ''));
        $issues = [];
        $breakdown = ['slug' => 0, 'title' => 0, 'meta' => 0, 'h1' => 0, 'content' => 0, 'faq' => 0];
        $score = 0;

        if ($slug === '') {
            $issues[] = 'missing slug';
        } elseif (!seo_audit_slug_ok($slug)) {
            $issues[] = 'slug not SEO-friendly';
            $score += 5;
            $breakdown['slug'] = 5;
        } else {
            $score += 10;
            $breakdown['slug'] = 10;
        }

        $tLen = seo_audit_len($title);
        if ($title === '') {
            $issues[] = 'missing title';
        } else {
            if ($tLen < 30) {
                $issues[] = 'title too short';
                $score += 6;
                $breakdown['title'] = 6;
            } elseif ($tLen > 70) {
                $issues[] = 'title too long';
                $score += 8;
                $breakdown['title'] = 8;
            } else {
                $score += 12;
                $breakdown['title'] = 12;
            }
            if ($slug !== '' && stripos(seo_audit_norm_text($title), str_replace('-', ' ', $slug)) !== false) {
                $score += 3;
                $breakdown['title'] += 3;
            } else {
                $issues[] = 'title missing main keyword';
            }
        }

        $mLen = seo_audit_len($meta);
        if ($meta === '') {
            $issues[] = 'missing meta description';
        } else {
            if ($mLen < 80) {
                $issues[] = 'meta too short';
                $score += 5;
                $breakdown['meta'] = 5;
            } elseif ($mLen > 170) {
                $issues[] = 'meta too long';
                $score += 7;
                $breakdown['meta'] = 7;
            } elseif ($mLen >= 120 && $mLen <= 160) {
                $score += 15;
                $breakdown['meta'] = 15;
            } else {
                $score += 11;
                $breakdown['meta'] = 11;
            }
        }

        if ($h1 === '') {
            $issues[] = 'missing h1';
        } else {
            $score += 10;
            $breakdown['h1'] = 10;
        }

        // seo_courses has no long-form body column — do not flag as missing/thin body; neutral template score only.
        $score += 10;
        $breakdown['content'] = 10;
        $score += 8;
        $breakdown['faq'] = 8;

        $thin = false;
        $contentMissing = false;
        $dup = isset($dupTitleSet[$idKey]) || isset($dupMetaSet[$idKey]);
        if (isset($dupTitleSet[$idKey])) {
            $issues[] = 'duplicate title';
        }
        if (isset($dupMetaSet[$idKey])) {
            $issues[] = 'duplicate meta description';
        }

        $status = seo_audit_status_from_score($score);
        $rec = seo_audit_recommendation($score, $thin, $dup, $issues);

        require_once __DIR__ . '/seo_helpers.php';
        $url = $slug !== '' ? seo_course_url($slug) : '';

        $passes = [];
        if ($slug !== '' && seo_audit_slug_ok($slug)) {
            $passes[] = 'Course slug is SEO-friendly';
        }
        if ($title !== '') {
            $passes[] = 'Default SEO title template is set';
        }
        if ($meta !== '') {
            $passes[] = 'Default meta description template is set';
        }
        if ($h1 !== '') {
            $passes[] = 'Default H1 template is set';
        }
        if ((string) ($r['is_active'] ?? '0') === '1') {
            $passes[] = 'Course is active';
        }
        if ((string) ($r['is_published'] ?? '0') === '1') {
            $passes[] = 'Course is published';
        }
        if ((string) ($r['is_indexable'] ?? '0') === '1') {
            $passes[] = 'Course marked indexable in DB';
        }
        $canon = trim((string) ($r['canonical_url'] ?? ''));

        return [
            'page_type' => 'course',
            'ref_id' => (int) $r['id'],
            'page_key' => $idKey,
            'course_id' => (int) $r['id'],
            'state_id' => null,
            'course_name' => (string) ($r['course_name'] ?? ''),
            'course_slug' => $slug,
            'state_name' => '',
            'state_slug' => '',
            'page_title' => $title,
            'meta_description' => $meta,
            'h1' => $h1,
            'slug_display' => $slug,
            'url' => $url,
            'canonical_url' => $canon,
            'is_active' => (string) ($r['is_active'] ?? '0'),
            'is_published' => (string) ($r['is_published'] ?? '0'),
            'is_indexable' => (string) ($r['is_indexable'] ?? '0'),
            'is_excluded' => null,
            'score' => $score,
            'grade' => $status,
            'recommendation' => $rec,
            'thin' => $thin,
            'content_missing' => $contentMissing,
            'issues' => $issues,
            'passes' => $passes,
            'breakdown' => $breakdown,
            'word_count' => 0,
            'faq_count' => 0,
            'updated_at' => (string) ($r['updated_at'] ?? ''),
            'dup_title_risk' => isset($dupTitleSet[$idKey]),
            'dup_meta_risk' => isset($dupMetaSet[$idKey]),
        ];
    }
}

if (!function_exists('seo_audit_score_state')) {
    function seo_audit_score_state(array $r, array $dupTitleSet): array
    {
        $idKey = 'state:' . $r['id'];
        $slug = trim((string) ($r['state_slug'] ?? ''));
        $stateName = trim((string) ($r['state_name'] ?? ''));
        $title = trim((string) ($r['meta_title'] ?? ''));
        if ($title === '') {
            $title = $stateName;
        }
        $meta = trim((string) ($r['meta_description'] ?? ''));
        $h1 = trim((string) ($r['h1'] ?? ''));
        $content = trim((string) ($r['content_html'] ?? ''));
        $faqJson = trim((string) ($r['faq_json'] ?? ''));
        $issues = [];
        $breakdown = ['slug' => 0, 'title' => 0, 'meta' => 0, 'h1' => 0, 'content' => 0, 'faq' => 0];
        $score = 0;

        if ($slug === '') {
            $issues[] = 'missing slug';
        } elseif (!seo_audit_slug_ok($slug)) {
            $issues[] = 'slug not SEO-friendly';
            $score += 5;
            $breakdown['slug'] = 5;
        } else {
            $score += 10;
            $breakdown['slug'] = 10;
        }

        if ($title === '') {
            $issues[] = 'missing title';
        } else {
            $tLen = seo_audit_len($title);
            if ($tLen < 30) {
                $issues[] = 'title too short';
                $score += 8;
                $breakdown['title'] = 8;
            } elseif ($tLen > 75) {
                $issues[] = 'title too long';
                $score += 10;
                $breakdown['title'] = 10;
            } else {
                $score += 15;
                $breakdown['title'] = 15;
            }
        }

        $mLen = seo_audit_len($meta);
        if ($meta === '') {
            $issues[] = 'missing meta description';
        } elseif ($mLen < 80) {
            $issues[] = 'meta too short';
            $score += 6;
            $breakdown['meta'] = 6;
        } elseif ($mLen > 170) {
            $issues[] = 'meta too long';
            $score += 8;
            $breakdown['meta'] = 8;
        } elseif ($mLen >= 120 && $mLen <= 160) {
            $score += 15;
            $breakdown['meta'] = 15;
        } else {
            $score += 11;
            $breakdown['meta'] = 11;
        }

        if ($h1 === '') {
            $issues[] = 'missing h1';
        } else {
            $score += 10;
            $breakdown['h1'] = 10;
            if ($title !== '' && stripos(seo_audit_norm_text($h1), seo_audit_norm_text($title)) === false) {
                $issues[] = 'h1 not aligned with title';
            }
        }

        $words = seo_audit_word_count($content);
        $contentMissing = seo_audit_content_html_is_missing($content);
        $thinMin = (int) SEO_AUDIT_THIN_MIN_WORDS_STATE;
        if ($contentMissing) {
            $issues[] = SEO_AUDIT_ISSUE_MISSING_BODY;
        } elseif ($words < $thinMin) {
            $issues[] = 'thin content (<' . $thinMin . ' words)';
            $score += 10;
            $breakdown['content'] = 10;
        } elseif ($words < 400) {
            $issues[] = 'content medium (' . $thinMin . '-399 words)';
            $score += 20;
            $breakdown['content'] = 20;
        } else {
            $score += 30;
            $breakdown['content'] = 30;
        }

        $faqCount = seo_audit_json_faq_count($faqJson);
        if ($faqCount === -1) {
            $issues[] = 'invalid faq_json';
        } elseif ($faqCount === 0) {
            $issues[] = 'missing FAQs';
        } elseif ($faqCount < 3) {
            $issues[] = 'insufficient FAQs (<3)';
            $score += 8;
            $breakdown['faq'] = 8;
        } elseif ($faqCount < 4) {
            $issues[] = 'FAQs acceptable (3)';
            $score += 16;
            $breakdown['faq'] = 16;
        } else {
            $score += 20;
            $breakdown['faq'] = 20;
        }

        if ((string) ($r['is_active'] ?? '0') !== '1') {
            $issues[] = 'inactive state';
        }
        if ((string) ($r['is_excluded'] ?? '0') === '1') {
            $issues[] = 'state excluded';
        }

        $thin = !$contentMissing && $words < $thinMin;
        $dup = isset($dupTitleSet[$idKey]);
        if ($dup) {
            $issues[] = 'duplicate title';
        }

        $status = seo_audit_status_from_score($score);
        $rec = seo_audit_recommendation($score, $thin, $dup, $issues);

        require_once __DIR__ . '/seo_helpers.php';
        $url = $slug !== '' ? seo_state_url($slug) : '';

        $passes = [];
        if ($slug !== '' && seo_audit_slug_ok($slug)) {
            $passes[] = 'State slug is SEO-friendly';
        }
        if ($title !== '') {
            $passes[] = 'State SEO title is set';
        }
        if ($meta !== '') {
            $passes[] = 'State meta description is set';
        }
        if ($h1 !== '') {
            $passes[] = 'State H1 is set';
        }
        if ($words >= 400) {
            $passes[] = 'State content depth is strong';
        } elseif (!$contentMissing && $words >= $thinMin) {
            $passes[] = 'State content meets minimum depth';
        }
        if ($faqCount >= 4) {
            $passes[] = 'State FAQ coverage is strong';
        } elseif ($faqCount >= 3) {
            $passes[] = 'State FAQ coverage is acceptable';
        }
        if ((string) ($r['is_active'] ?? '0') === '1') {
            $passes[] = 'State is active';
        }
        if ((string) ($r['is_excluded'] ?? '0') !== '1') {
            $passes[] = 'State is not excluded from hubs';
        }
        $canon = trim((string) ($r['canonical_url'] ?? ''));
        if ($canon !== '') {
            $passes[] = 'Canonical URL stored';
        }
        if ($title === $stateName || $meta === '' || $h1 === '') {
            $passes[] = 'Fallback SEO may still apply for missing fields';
        }

        return [
            'page_type' => 'state',
            'ref_id' => (int) $r['id'],
            'page_key' => $idKey,
            'course_id' => null,
            'state_id' => (int) $r['id'],
            'course_name' => '',
            'course_slug' => '',
            'state_name' => $stateName,
            'state_slug' => $slug,
            'page_title' => $title,
            'meta_description' => $meta,
            'h1' => $h1,
            'slug_display' => $slug,
            'url' => $url,
            'canonical_url' => $canon,
            'is_active' => (string) ($r['is_active'] ?? '0'),
            'is_published' => '1',
            'is_indexable' => '1',
            'is_excluded' => (string) ($r['is_excluded'] ?? '0'),
            'score' => $score,
            'grade' => $status,
            'recommendation' => $rec,
            'thin' => $thin,
            'content_missing' => $contentMissing,
            'issues' => $issues,
            'passes' => $passes,
            'breakdown' => $breakdown,
            'word_count' => $words,
            'faq_count' => max(0, $faqCount),
            'updated_at' => (string) ($r['updated_at'] ?? ''),
            'dup_title_risk' => isset($dupTitleSet[$idKey]),
            'dup_meta_risk' => false,
            'uses_fallback_seo' => ($title === $stateName || $meta === '' || $h1 === ''),
        ];
    }
}

if (!function_exists('seo_audit_score_course_state')) {
    function seo_audit_score_course_state(array $r, array $dupTitleSet, array $dupMetaSet, array $dupContentSet, array $courseScoresById): array
    {
        $idKey = 'csp:' . $r['id'];
        $courseSlug = trim((string) ($r['course_slug'] ?? ''));
        $stateSlug = trim((string) ($r['state_slug'] ?? ''));
        $title = trim((string) ($r['title'] ?? ''));
        $meta = trim((string) ($r['meta_description'] ?? ''));
        $h1 = trim((string) ($r['h1'] ?? ''));
        $content = trim((string) ($r['content_html'] ?? ''));
        $faqJson = trim((string) ($r['faq_json'] ?? ''));
        $issues = [];
        $breakdown = ['slug' => 0, 'title' => 0, 'meta' => 0, 'h1' => 0, 'content' => 0, 'faq' => 0];
        $score = 0;

        if ($courseSlug === '' || $stateSlug === '') {
            $issues[] = 'missing slug(s)';
        } elseif (!seo_audit_slug_ok($courseSlug) || !seo_audit_slug_ok($stateSlug)) {
            $issues[] = 'slug not SEO-friendly';
            $score += 5;
            $breakdown['slug'] = 5;
        } else {
            $score += 10;
            $breakdown['slug'] = 10;
        }

        $tLen = seo_audit_len($title);
        if ($title === '') {
            $issues[] = 'missing title';
        } else {
            if ($tLen < 30) {
                $issues[] = 'title too short';
                $score += 6;
                $breakdown['title'] = 6;
            } elseif ($tLen > 70) {
                $issues[] = 'title too long';
                $score += 8;
                $breakdown['title'] = 8;
            } else {
                $score += 12;
                $breakdown['title'] = 12;
            }
            $kw = trim(str_replace('-', ' ', $courseSlug) . ' ' . str_replace('-', ' ', $stateSlug));
            if ($kw !== '' && stripos(seo_audit_norm_text($title), $kw) !== false) {
                $score += 3;
                $breakdown['title'] += 3;
            } else {
                $issues[] = 'title missing combined keyword intent';
            }
        }

        $mLen = seo_audit_len($meta);
        if ($meta === '') {
            $issues[] = 'missing meta description';
        } else {
            if ($mLen < 80) {
                $issues[] = 'meta too short';
                $score += 5;
                $breakdown['meta'] = 5;
            } elseif ($mLen > 170) {
                $issues[] = 'meta too long';
                $score += 7;
                $breakdown['meta'] = 7;
            } elseif ($mLen >= 120 && $mLen <= 160) {
                $score += 15;
                $breakdown['meta'] = 15;
            } else {
                $score += 11;
                $breakdown['meta'] = 11;
            }
        }

        if ($h1 === '') {
            $issues[] = 'missing h1';
        } else {
            $score += 10;
            $breakdown['h1'] = 10;
            if ($title !== '' && stripos(seo_audit_norm_text($h1), seo_audit_norm_text($title)) === false) {
                $issues[] = 'h1 not aligned with title';
            }
        }

        $words = seo_audit_word_count($content);
        $contentMissing = seo_audit_content_html_is_missing($content);
        $thinMin = (int) SEO_AUDIT_THIN_MIN_WORDS_COURSE_STATE;
        if ($contentMissing) {
            $issues[] = SEO_AUDIT_ISSUE_MISSING_BODY;
        } elseif ($words < $thinMin) {
            $issues[] = 'thin content (<' . $thinMin . ' words)';
            $score += 10;
            $breakdown['content'] = 10;
        } elseif ($words < 500) {
            $issues[] = 'content medium (' . $thinMin . '-499 words)';
            $score += 22;
            $breakdown['content'] = 22;
        } else {
            $score += 30;
            $breakdown['content'] = 30;
        }

        $faqCount = seo_audit_json_faq_count($faqJson);
        if ($faqCount === -1) {
            $issues[] = 'invalid faq_json';
        } elseif ($faqCount === 0) {
            $issues[] = 'missing FAQs';
        } elseif ($faqCount < 3) {
            $issues[] = 'insufficient FAQs (<3)';
            $score += 8;
            $breakdown['faq'] = 8;
        } elseif ($faqCount < 4) {
            $issues[] = 'FAQs acceptable (3)';
            $score += 16;
            $breakdown['faq'] = 16;
        } else {
            $score += 20;
            $breakdown['faq'] = 20;
        }

        $dup = false;
        if (isset($dupTitleSet[$idKey])) {
            $issues[] = 'duplicate title';
            $dup = true;
        }
        if (isset($dupMetaSet[$idKey])) {
            $issues[] = 'duplicate meta description';
            $dup = true;
        }
        if (isset($dupContentSet[$idKey])) {
            $issues[] = 'duplicate content block';
            $dup = true;
        }

        $thin = !$contentMissing && $words < $thinMin;

        $cid = (int) ($r['course_id'] ?? 0);
        if ($cid > 0 && isset($courseScoresById[$cid]) && $courseScoresById[$cid] < 60) {
            $issues[] = 'parent course SEO score below threshold (' . $courseScoresById[$cid] . ')';
        }

        $status = seo_audit_status_from_score($score);
        $rec = seo_audit_recommendation($score, $thin, $dup, $issues);

        require_once __DIR__ . '/seo_helpers.php';
        $url = ($courseSlug !== '' && $stateSlug !== '') ? seo_course_state_url($stateSlug, $courseSlug) : '';

        $passes = [];
        if ($courseSlug !== '' && $stateSlug !== '' && seo_audit_slug_ok($courseSlug) && seo_audit_slug_ok($stateSlug)) {
            $passes[] = 'Course and state slugs are valid';
        }
        if ($title !== '') {
            $passes[] = 'Page title is set';
        }
        if ($meta !== '') {
            $passes[] = 'Meta description is set';
        }
        if ($h1 !== '') {
            $passes[] = 'H1 is set';
        }
        if ($words >= 500) {
            $passes[] = 'Body content depth is strong (500+ words)';
        } elseif (!$contentMissing && $words >= $thinMin) {
            $passes[] = 'Body content meets minimum depth (' . $thinMin . '+ words)';
        }
        if ($faqCount >= 4) {
            $passes[] = 'FAQ coverage is strong';
        } elseif ($faqCount >= 3) {
            $passes[] = 'FAQ coverage is acceptable';
        }
        if ((string) ($r['is_active'] ?? '0') === '1') {
            $passes[] = 'Row is active';
        }
        if ((string) ($r['is_published'] ?? '0') === '1') {
            $passes[] = 'Row is published';
        }
        if ((string) ($r['is_indexable'] ?? '0') === '1') {
            $passes[] = 'Row is marked indexable';
        }
        $canon = trim((string) ($r['canonical_url'] ?? ''));
        if ($canon !== '') {
            $passes[] = 'Canonical URL stored';
        }

        return [
            'page_type' => 'course_state',
            'ref_id' => (int) $r['id'],
            'page_key' => $idKey,
            'course_id' => (int) ($r['course_id'] ?? 0),
            'state_id' => (int) ($r['state_id'] ?? 0),
            'course_name' => (string) ($r['course_name'] ?? ''),
            'course_slug' => $courseSlug,
            'state_name' => (string) ($r['state_name'] ?? ''),
            'state_slug' => $stateSlug,
            'page_title' => $title,
            'meta_description' => $meta,
            'h1' => $h1,
            'slug_display' => $stateSlug . '/' . $courseSlug . '-admission',
            'url' => $url,
            'canonical_url' => $canon,
            'is_active' => (string) ($r['is_active'] ?? '0'),
            'is_published' => (string) ($r['is_published'] ?? '0'),
            'is_indexable' => (string) ($r['is_indexable'] ?? '0'),
            'is_excluded' => null,
            'score' => $score,
            'grade' => $status,
            'recommendation' => $rec,
            'thin' => $thin,
            'content_missing' => $contentMissing,
            'issues' => $issues,
            'passes' => $passes,
            'breakdown' => $breakdown,
            'word_count' => $words,
            'faq_count' => max(0, $faqCount),
            'updated_at' => (string) ($r['updated_at'] ?? ''),
            'dup_title_risk' => isset($dupTitleSet[$idKey]),
            'dup_meta_risk' => isset($dupMetaSet[$idKey]),
            'content_html_len' => strlen($content),
        ];
    }
}

if (!function_exists('seo_audit_score_course_city')) {
    function seo_audit_score_course_city(array $r, array $dupTitleSet, array $dupMetaSet, array $dupContentSet, array $courseScoresById): array
    {
        $idKey = 'ccp:' . $r['id'];
        $courseSlug = trim((string) ($r['course_slug'] ?? ''));
        $stateSlug = trim((string) ($r['state_slug'] ?? ''));
        $citySlug = trim((string) ($r['city_slug'] ?? ''));
        $title = trim((string) ($r['title'] ?? ''));
        $meta = trim((string) ($r['meta_description'] ?? ''));
        $h1 = trim((string) ($r['h1'] ?? ''));
        $content = trim((string) ($r['content_html'] ?? ''));
        $faqJson = trim((string) ($r['faq_json'] ?? ''));
        $issues = [];
        $breakdown = ['slug' => 0, 'title' => 0, 'meta' => 0, 'h1' => 0, 'content' => 0, 'faq' => 0];
        $score = 0;

        if ($courseSlug === '' || $stateSlug === '' || $citySlug === '') {
            $issues[] = 'missing slug(s) for city page';
        } elseif (!seo_audit_slug_ok($courseSlug) || !seo_audit_slug_ok($stateSlug) || !seo_audit_slug_ok($citySlug)) {
            $issues[] = 'slug not SEO-friendly';
            $score += 5;
            $breakdown['slug'] = 5;
        } else {
            $score += 10;
            $breakdown['slug'] = 10;
        }

        $tLen = seo_audit_len($title);
        if ($title === '') {
            $issues[] = 'missing title';
        } else {
            if ($tLen < 30) {
                $issues[] = 'title too short';
                $score += 6;
                $breakdown['title'] = 6;
            } elseif ($tLen > 70) {
                $issues[] = 'title too long';
                $score += 8;
                $breakdown['title'] = 8;
            } else {
                $score += 12;
                $breakdown['title'] = 12;
            }
            $kw = trim(str_replace('-', ' ', $courseSlug) . ' ' . str_replace('-', ' ', $stateSlug) . ' ' . str_replace('-', ' ', $citySlug));
            if ($kw !== '' && stripos(seo_audit_norm_text($title), $kw) !== false) {
                $score += 3;
                $breakdown['title'] += 3;
            } else {
                $issues[] = 'title missing combined keyword intent';
            }
        }

        $mLen = seo_audit_len($meta);
        if ($meta === '') {
            $issues[] = 'missing meta description';
        } else {
            if ($mLen < 80) {
                $issues[] = 'meta too short';
                $score += 5;
                $breakdown['meta'] = 5;
            } elseif ($mLen > 170) {
                $issues[] = 'meta too long';
                $score += 7;
                $breakdown['meta'] = 7;
            } elseif ($mLen >= 120 && $mLen <= 160) {
                $score += 15;
                $breakdown['meta'] = 15;
            } else {
                $score += 11;
                $breakdown['meta'] = 11;
            }
        }

        if ($h1 === '') {
            $issues[] = 'missing h1';
        } else {
            $score += 10;
            $breakdown['h1'] = 10;
            if ($title !== '' && stripos(seo_audit_norm_text($h1), seo_audit_norm_text($title)) === false) {
                $issues[] = 'h1 not aligned with title';
            }
        }

        $words = seo_audit_word_count($content);
        $contentMissing = seo_audit_content_html_is_missing($content);
        $thinMin = (int) SEO_AUDIT_THIN_MIN_WORDS_COURSE_CITY;
        if ($contentMissing) {
            $issues[] = SEO_AUDIT_ISSUE_MISSING_BODY;
        } elseif ($words < $thinMin) {
            $issues[] = 'thin content (<' . $thinMin . ' words)';
            $score += 10;
            $breakdown['content'] = 10;
        } elseif ($words < 500) {
            $issues[] = 'content medium (' . $thinMin . '-499 words)';
            $score += 22;
            $breakdown['content'] = 22;
        } else {
            $score += 30;
            $breakdown['content'] = 30;
        }

        $faqCount = seo_audit_json_faq_count($faqJson);
        if ($faqCount === -1) {
            $issues[] = 'invalid faq_json';
        } elseif ($faqCount === 0) {
            $issues[] = 'missing FAQs';
        } elseif ($faqCount < 3) {
            $issues[] = 'insufficient FAQs (<3)';
            $score += 8;
            $breakdown['faq'] = 8;
        } elseif ($faqCount < 4) {
            $issues[] = 'FAQs acceptable (3)';
            $score += 16;
            $breakdown['faq'] = 16;
        } else {
            $score += 20;
            $breakdown['faq'] = 20;
        }

        $dup = false;
        if (isset($dupTitleSet[$idKey])) {
            $issues[] = 'duplicate title';
            $dup = true;
        }
        if (isset($dupMetaSet[$idKey])) {
            $issues[] = 'duplicate meta description';
            $dup = true;
        }
        if (isset($dupContentSet[$idKey])) {
            $issues[] = 'duplicate content block';
            $dup = true;
        }

        $thin = !$contentMissing && $words < $thinMin;

        $cid = (int) ($r['course_id'] ?? 0);
        if ($cid > 0 && isset($courseScoresById[$cid]) && $courseScoresById[$cid] < 60) {
            $issues[] = 'parent course SEO score below threshold (' . $courseScoresById[$cid] . ')';
        }

        $status = seo_audit_status_from_score($score);
        $rec = seo_audit_recommendation($score, $thin, $dup, $issues);

        require_once __DIR__ . '/seo_helpers.php';
        $url = ($courseSlug !== '' && $stateSlug !== '' && $citySlug !== '')
            ? (seo_course_state_url($stateSlug, $courseSlug) . '?city=' . rawurlencode($citySlug))
            : '';

        $passes = [];
        if ($courseSlug !== '' && $stateSlug !== '' && $citySlug !== ''
            && seo_audit_slug_ok($courseSlug) && seo_audit_slug_ok($stateSlug) && seo_audit_slug_ok($citySlug)) {
            $passes[] = 'Course, state and city slugs are valid';
        }
        if ($title !== '') {
            $passes[] = 'Page title is set';
        }
        if ($meta !== '') {
            $passes[] = 'Meta description is set';
        }
        if ($h1 !== '') {
            $passes[] = 'H1 is set';
        }
        if ($words >= 500) {
            $passes[] = 'Body content depth is strong (500+ words)';
        } elseif (!$contentMissing && $words >= $thinMin) {
            $passes[] = 'Body content meets minimum depth (' . $thinMin . '+ words)';
        }
        if ($faqCount >= 4) {
            $passes[] = 'FAQ coverage is strong';
        } elseif ($faqCount >= 3) {
            $passes[] = 'FAQ coverage is acceptable';
        }
        if ((string) ($r['is_active'] ?? '0') === '1') {
            $passes[] = 'Row is active';
        }
        if ((string) ($r['is_published'] ?? '0') === '1') {
            $passes[] = 'Row is published';
        }
        if ((string) ($r['is_indexable'] ?? '0') === '1') {
            $passes[] = 'Row is marked indexable';
        }
        $canon = trim((string) ($r['canonical_url'] ?? ''));
        if ($canon !== '') {
            $passes[] = 'Canonical URL stored';
        }

        $cityName = trim((string) ($r['city_name'] ?? ''));

        return [
            'page_type' => 'course_city',
            'ref_id' => (int) $r['id'],
            'page_key' => $idKey,
            'course_id' => (int) ($r['course_id'] ?? 0),
            'state_id' => (int) ($r['state_id'] ?? 0),
            'course_name' => (string) ($r['course_name'] ?? ''),
            'course_slug' => $courseSlug,
            'state_name' => (string) ($r['state_name'] ?? ''),
            'state_slug' => $stateSlug,
            'page_title' => $title,
            'meta_description' => $meta,
            'h1' => $h1,
            'slug_display' => $stateSlug . '/' . $courseSlug . '-admission?city=' . $citySlug,
            'url' => $url,
            'canonical_url' => $canon,
            'is_active' => (string) ($r['is_active'] ?? '0'),
            'is_published' => (string) ($r['is_published'] ?? '0'),
            'is_indexable' => (string) ($r['is_indexable'] ?? '0'),
            'is_excluded' => null,
            'score' => $score,
            'grade' => $status,
            'recommendation' => $rec,
            'thin' => $thin,
            'content_missing' => $contentMissing,
            'issues' => $issues,
            'passes' => $passes,
            'breakdown' => $breakdown,
            'word_count' => $words,
            'faq_count' => max(0, $faqCount),
            'updated_at' => (string) ($r['updated_at'] ?? ''),
            'dup_title_risk' => isset($dupTitleSet[$idKey]),
            'dup_meta_risk' => isset($dupMetaSet[$idKey]),
            'content_html_len' => strlen($content),
            'city_name' => $cityName,
            'city_slug' => $citySlug,
        ];
    }
}

if (!function_exists('seo_audit_counts_bucket')) {
    function seo_audit_counts_bucket(array $items): array
    {
        $out = ['total' => count($items), 'strong' => 0, 'medium' => 0, 'weak' => 0, 'thin' => 0];
        foreach ($items as $r) {
            $st = $r['grade'] ?? 'Weak';
            if ($st === 'Strong') {
                $out['strong']++;
            } elseif ($st === 'Medium') {
                $out['medium']++;
            } else {
                $out['weak']++;
            }
            if (!empty($r['thin'])) {
                $out['thin']++;
            }
        }
        return $out;
    }
}

if (!function_exists('seo_audit_run')) {
    /**
     * Full audit: fetch DB, compute scores, optional autofill collection/apply.
     *
     * @return array{
     *   courses: list,
     *   states: list,
     *   course_states: list,
     *   summary: array,
     *   dup_groups: array,
     *   autofill_updates?: list,
     *   generated_at: string
     * }
     */
    function seo_audit_run(mysqli $conn, bool $allowAutofill = false, bool $runAutofill = false, ?int &$autofillApplied = null, bool $includeAuditDebug = false): array
    {
        $sources = seo_audit_fetch_sources($conn);
        $sources['city_pages'] = seo_audit_fetch_course_city_pages($conn);
        $maps = seo_audit_build_duplicate_maps($sources);
        $dupTitleSet = $maps['dupTitleSet'];
        $dupMetaSet = $maps['dupMetaSet'];
        $dupContentSet = $maps['dupContentSet'];

        $coursesOut = [];
        $courseScoresById = [];
        $autofillUpdates = [];

        foreach ($sources['courses'] as $r) {
            $row = seo_audit_score_course($r, $dupTitleSet, $dupMetaSet);
            $coursesOut[] = $row;
            $courseScoresById[(int) $r['id']] = (int) ($row['score'] ?? 0);
        }

        $statesOut = [];
        foreach ($sources['states'] as $r) {
            $statesOut[] = seo_audit_score_state($r, $dupTitleSet);
        }

        $cspOut = [];
        foreach ($sources['pages'] as $r) {
            $cspOut[] = seo_audit_score_course_state($r, $dupTitleSet, $dupMetaSet, $dupContentSet, $courseScoresById);
        }

        $ccpOut = [];
        foreach ($sources['city_pages'] as $r) {
            $ccpOut[] = seo_audit_score_course_city($r, $dupTitleSet, $dupMetaSet, $dupContentSet, $courseScoresById);
        }

        if ($allowAutofill) {
            foreach ($sources['courses'] as $r) {
                $slug = trim((string) ($r['course_slug'] ?? ''));
                $title = trim((string) ($r['default_title_tpl'] ?? ''));
                $meta = trim((string) ($r['default_meta_description_tpl'] ?? ''));
                $h1 = trim((string) ($r['default_h1_tpl'] ?? ''));
                $fill = [];
                if ($title === '') {
                    $fill['default_title_tpl'] = strtoupper(str_replace('-', ' ', $slug)) . ' Course Admission 2026 | IRME';
                }
                if ($meta === '') {
                    $fill['default_meta_description_tpl'] = 'Apply for ' . strtoupper(str_replace('-', ' ', $slug)) . ' admission with IRME guidance. Eligibility, process and documentation support.';
                }
                if ($h1 === '') {
                    $fill['default_h1_tpl'] = strtoupper(str_replace('-', ' ', $slug)) . ' Course Admission Guidance';
                }
                if (!empty($fill)) {
                    $autofillUpdates[] = ['table' => 'seo_courses', 'id' => (int) $r['id'], 'fields' => $fill];
                }
            }
            foreach ($sources['pages'] as $r) {
                $courseSlug = trim((string) ($r['course_slug'] ?? ''));
                $stateSlug = trim((string) ($r['state_slug'] ?? ''));
                $title = trim((string) ($r['title'] ?? ''));
                $meta = trim((string) ($r['meta_description'] ?? ''));
                $h1 = trim((string) ($r['h1'] ?? ''));
                $fill = [];
                if ($title === '' && $courseSlug !== '' && $stateSlug !== '') {
                    $fill['title'] = strtoupper(str_replace('-', ' ', $courseSlug)) . ' Admission in ' . ucwords(str_replace('-', ' ', $stateSlug)) . ' 2026 | IRME';
                }
                if ($meta === '' && $courseSlug !== '' && $stateSlug !== '') {
                    $fill['meta_description'] = 'Apply for ' . strtoupper(str_replace('-', ' ', $courseSlug)) . ' admission in ' . ucwords(str_replace('-', ' ', $stateSlug)) . '. Eligibility, fees, colleges and admission process guidance by IRME.';
                }
                if ($h1 === '' && $courseSlug !== '' && $stateSlug !== '') {
                    $fill['h1'] = strtoupper(str_replace('-', ' ', $courseSlug)) . ' Admission in ' . ucwords(str_replace('-', ' ', $stateSlug));
                }
                if (!empty($fill)) {
                    $autofillUpdates[] = ['table' => 'course_state_pages', 'id' => (int) $r['id'], 'fields' => $fill];
                }
            }
        }

        $applied = 0;
        if ($runAutofill && $allowAutofill) {
            foreach ($autofillUpdates as $u) {
                $table = $u['table'];
                $id = (int) $u['id'];
                $fields = $u['fields'];
                if (empty($fields)) {
                    continue;
                }
                $parts = [];
                $types = '';
                $vals = [];
                foreach ($fields as $k => $v) {
                    $parts[] = "{$k} = ?";
                    $types .= 's';
                    $vals[] = $v;
                }
                $types .= 'i';
                $vals[] = $id;
                $sql = "UPDATE {$table} SET " . implode(', ', $parts) . " WHERE id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, $types, ...$vals);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    $applied++;
                }
            }
        }
        if ($autofillApplied !== null) {
            $autofillApplied = $applied;
        }

        $cc = seo_audit_counts_bucket($coursesOut);
        $cs = seo_audit_counts_bucket($statesOut);
        $cx = seo_audit_counts_bucket($cspOut);
        $cCity = seo_audit_counts_bucket($ccpOut);

        $flat = array_merge($coursesOut, $statesOut, $cspOut, $ccpOut);
        $indexableDb = 0;
        $noindexDb = 0;
        foreach ($flat as $row) {
            $ix = (string) ($row['is_indexable'] ?? '1');
            if ($ix === '1') {
                $indexableDb++;
            } else {
                $noindexDb++;
            }
        }

        $missingMeta = 0;
        $missingH1 = 0;
        $missingContent = 0;
        foreach ($flat as $row) {
            if (in_array('missing meta description', $row['issues'], true)
                || in_array('state meta description field not available', $row['issues'], true)) {
                $missingMeta++;
            }
            if (in_array('missing h1', $row['issues'], true)
                || in_array('state h1 field not available', $row['issues'], true)) {
                $missingH1++;
            }
            if (!empty($row['content_missing'])
                || in_array('missing content_html', $row['issues'] ?? [], true)
                || in_array('state content field not available', $row['issues'] ?? [], true)) {
                $missingContent++;
            }
        }

        $dupTitleRisk = 0;
        $dupMetaRisk = 0;
        foreach ($flat as $row) {
            if (!empty($row['dup_title_risk'])) {
                $dupTitleRisk++;
            }
            if (!empty($row['dup_meta_risk'])) {
                $dupMetaRisk++;
            }
        }

        $summary = [
            'total_pages' => $cc['total'] + $cs['total'] + $cx['total'] + $cCity['total'],
            'strong_pages' => $cc['strong'] + $cs['strong'] + $cx['strong'] + $cCity['strong'],
            'medium_pages' => $cc['medium'] + $cs['medium'] + $cx['medium'] + $cCity['medium'],
            'weak_pages' => $cc['weak'] + $cs['weak'] + $cx['weak'] + $cCity['weak'],
            'thin_pages' => $cc['thin'] + $cs['thin'] + $cx['thin'] + $cCity['thin'],
            'duplicate_groups' => $maps['dupGroups']['title'] + $maps['dupGroups']['meta'] + $maps['dupGroups']['content'],
            'indexable_pages' => $indexableDb,
            'noindex_pages' => $noindexDb,
            'missing_meta' => $missingMeta,
            'missing_h1' => $missingH1,
            'missing_content' => $missingContent,
            'dup_title_risk_pages' => $dupTitleRisk,
            'dup_meta_risk_pages' => $dupMetaRisk,
            'by_type' => [
                'course' => $cc,
                'state' => $cs,
                'course_state' => $cx,
                'course_city' => $cCity,
            ],
        ];

        if ($includeAuditDebug) {
            $per = [];
            foreach (['course' => $coursesOut, 'state' => $statesOut, 'course_state' => $cspOut, 'course_city' => $ccpOut] as $ptype => $list) {
                $per[$ptype] = [
                    'rows' => count($list),
                    'missing_body' => 0,
                    'thin' => 0,
                ];
                foreach ($list as $row) {
                    if (!empty($row['content_missing'])) {
                        $per[$ptype]['missing_body']++;
                    }
                    if (!empty($row['thin'])) {
                        $per[$ptype]['thin']++;
                    }
                }
            }
            $summary['audit_debug'] = [
                'computed_from' => 'live_sql',
                'cache_note' => 'Dashboard uses seo_audit_cache; counts here are from this run only',
                'course_city_table' => seo_audit_table_exists($conn, 'course_city_pages') ? 'course_city_pages (included if id,course_id,state_id + content column exist)' : 'absent',
                'thresholds' => [
                    'missing_body_rule' => 'content_html null/trim empty OR strip_tags+whitespace collapse yields empty string',
                    'thin_min_words_state' => (int) SEO_AUDIT_THIN_MIN_WORDS_STATE,
                    'thin_min_words_course_state' => (int) SEO_AUDIT_THIN_MIN_WORDS_COURSE_STATE,
                    'thin_min_words_course_city' => (int) SEO_AUDIT_THIN_MIN_WORDS_COURSE_CITY,
                    'thin_definition' => 'not missing_body AND word_count < thin_min_words for that page type; seo_courses rows are not scored for body thin/missing',
                ],
                'per_type' => $per,
                'summary_snapshot' => [
                    'thin_pages' => $summary['thin_pages'],
                    'missing_content' => $summary['missing_content'],
                ],
            ];
        }

        $out = [
            'courses' => $coursesOut,
            'states' => $statesOut,
            'course_states' => $cspOut,
            'course_cities' => $ccpOut,
            'flat' => $flat,
            'summary' => $summary,
            'dup_groups' => $maps['dupGroups'],
            'generated_at' => gmdate('Y-m-d H:i:s') . ' UTC',
        ];

        if ($allowAutofill) {
            $out['autofill_updates'] = $autofillUpdates;
        }

        return $out;
    }
}

if (!function_exists('seo_audit_flat_index')) {
    /** @return array<string, array> page_key => row */
    function seo_audit_flat_index(array $audit): array
    {
        $idx = [];
        foreach ($audit['flat'] ?? [] as $row) {
            $idx[$row['page_key']] = $row;
        }
        return $idx;
    }
}

if (!function_exists('seo_audit_top_issue_patterns')) {
    function seo_audit_top_issue_patterns(array $flat, int $limit = 10): array
    {
        $counts = [];
        foreach ($flat as $row) {
            foreach ($row['issues'] ?? [] as $iss) {
                $iss = trim((string) $iss);
                if ($iss === '') {
                    continue;
                }
                $counts[$iss] = ($counts[$iss] ?? 0) + 1;
            }
        }
        arsort($counts);
        return array_slice($counts, 0, $limit, true);
    }
}
