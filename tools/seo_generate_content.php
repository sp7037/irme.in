<?php
declare(strict_types=1);

/**
 * IRME Automated FAQ + Content Block Generator
 *
 * Default mode: dry-run (no DB writes; transaction rollback)
 * Update mode: update=1
 * Force mode: update=1&force=1
 *
 * Optional:
 * - type=course|state|course_state|city|all
 * - csv=1
 */

require_once __DIR__ . '/../include/config.php';
require_once __DIR__ . '/../include/seo_helpers.php';

$isCli = PHP_SAPI === 'cli';
seo_tools_require_access();
if (!isset($conn) || !$conn) {
    http_response_code(500);
    echo 'DB connection failed.';
    exit;
}

function c_cli_options(array $argv): array
{
    $opts = [];
    foreach ($argv as $arg) {
        if (strpos($arg, '--') !== 0) {
            continue;
        }
        $arg = substr($arg, 2);
        if (strpos($arg, '=') !== false) {
            [$k, $v] = explode('=', $arg, 2);
            $opts[$k] = $v;
        } else {
            $opts[$arg] = '1';
        }
    }
    return $opts;
}

function c_arg(array $opts, string $key, $default = null)
{
    return $opts[$key] ?? $default;
}

function c_table_exists(mysqli $conn, string $table): bool
{
    $safe = mysqli_real_escape_string($conn, $table);
    $res = mysqli_query($conn, "SHOW TABLES LIKE '{$safe}'");
    return (bool) ($res && mysqli_num_rows($res) > 0);
}

function c_columns(mysqli $conn, string $table): array
{
    $out = [];
    $res = mysqli_query($conn, "SHOW COLUMNS FROM {$table}");
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $out[(string) $row['Field']] = true;
    }
    return $out;
}

function c_pick_col(array $cols, array $candidates): ?string
{
    foreach ($candidates as $c) {
        if (!empty($cols[$c])) {
            return $c;
        }
    }
    return null;
}

function c_clean(string $text): string
{
    $text = trim($text);
    $text = preg_replace('/\b([A-Za-z]+)\s+\1\b/i', '$1', $text);
    $text = preg_replace('/\s+/', ' ', (string) $text);
    return trim((string) $text);
}

function c_word_count_html(string $html): int
{
    $txt = trim(preg_replace('/\s+/', ' ', strip_tags($html)));
    if ($txt === '') {
        return 0;
    }
    return count(preg_split('/\s+/', $txt));
}

function c_json_faq_count(string $json): int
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

function c_is_placeholder_content(string $html): bool
{
    $plain = strtolower(trim(strip_tags($html)));
    if ($plain === '') {
        return true;
    }
    $bad = ['lorem ipsum', 'coming soon', 'test content', 'sample content', 'content here'];
    foreach ($bad as $needle) {
        if (strpos($plain, $needle) !== false) {
            return true;
        }
    }
    return false;
}

function c_should_replace_content(string $mode, string $html, int $minWords): bool
{
    if ($mode === 'force') {
        return true;
    }
    if (trim($html) === '') {
        return true;
    }
    if (c_is_placeholder_content($html)) {
        return true;
    }
    return c_word_count_html($html) < $minWords;
}

function c_should_replace_faq(string $mode, string $faqJson, int $minFaq): bool
{
    if ($mode === 'force') {
        return true;
    }
    $count = c_json_faq_count($faqJson);
    return $count < $minFaq;
}

function c_render_sections(array $sections): string
{
    $parts = [];
    foreach ($sections as $heading => $paragraphs) {
        $parts[] = '<h2>' . htmlspecialchars($heading, ENT_QUOTES, 'UTF-8') . '</h2>';
        foreach ($paragraphs as $p) {
            $parts[] = '<p>' . htmlspecialchars(c_clean($p), ENT_QUOTES, 'UTF-8') . '</p>';
        }
    }
    return implode("\n", $parts);
}

function c_encode_faq(array $faq): string
{
    return (string) json_encode($faq, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

function c_course_content_and_faq(string $courseName): array
{
    $courseName = c_clean($courseName);
    $sections = [
        "About {$courseName} Course" => [
            "{$courseName} is a career-focused healthcare program for students who want practical training and real clinical exposure.",
            "Students generally choose this course to build job-ready skills and enter hospitals, clinics, diagnostics, rehabilitation, and allied healthcare services.",
        ],
        "Eligibility for {$courseName}" => [
            "Eligibility depends on institute rules, but most admissions are based on 10+2 criteria and basic subject requirements.",
            "Students should verify age limits, minimum marks, and document requirements before applying for the 2026 cycle.",
        ],
        "Duration and Training" => [
            "Program duration varies by institute and level, but practical skill development and supervised training are key components.",
            "Hands-on learning helps students move from theory to clinical confidence, which is important for long-term career growth.",
        ],
        "Fees and Admission Guidance" => [
            "Fee structures vary across institutions and can include tuition, practical, and examination-related costs.",
            "IRME guidance helps students compare options, shortlist suitable institutes, and understand the admission process step by step.",
        ],
        "Career Scope after {$courseName}" => [
            "After completing {$courseName}, students can explore roles in patient care, diagnostics, technical assistance, healthcare operations, and support services.",
            "With experience, students can move into specialized roles, supervisory responsibilities, and long-term healthcare career tracks.",
        ],
        "Why Students Choose IRME Guidance" => [
            "IRME focuses on practical admission support with clear information about eligibility, fees, course selection, and next steps.",
            "Students and families use structured guidance to avoid confusion and make informed admission decisions.",
        ],
    ];
    $faq = [
        ['question' => "What is {$courseName} course?", 'answer' => "{$courseName} is a healthcare-oriented course that prepares students with practical and job-focused training."],
        ['question' => "What is the duration of {$courseName}?", 'answer' => "Duration depends on institute and program level, so students should verify the exact timeline before admission."],
        ['question' => "Who can apply for {$courseName}?", 'answer' => "Students meeting eligibility criteria such as 10+2 and institute-specific requirements can apply."],
        ['question' => "What is the career scope after {$courseName}?", 'answer' => "Career options include clinical support, technical healthcare roles, diagnostics, and allied medical services."],
        ['question' => "Is admission open for {$courseName} in 2026?", 'answer' => "Admissions are generally available by session; students should confirm current intake timelines and eligibility."],
        ['question' => "How can IRME help with {$courseName} admission?", 'answer' => "IRME helps with course shortlisting, eligibility guidance, process clarity, and admission planning support."],
    ];
    return [c_render_sections($sections), c_encode_faq($faq)];
}

function c_state_content_and_faq(string $stateName): array
{
    $stateName = c_clean($stateName);
    $sections = [
        "Paramedical Education in {$stateName}" => [
            "{$stateName} has growing demand for trained healthcare and allied professionals across public and private healthcare systems.",
            "Students are actively exploring paramedical, nursing, and technical healthcare programs with practical career outcomes.",
        ],
        "Popular Healthcare Courses in {$stateName}" => [
            "Common options include nursing pathways, laboratory technology, operation theatre training, imaging support, and allied programs.",
            "Course selection should align with eligibility, career goals, and practical training availability.",
        ],
        "Admission Guidance in {$stateName}" => [
            "Students should compare admission criteria, seat availability, institute standards, and documentation timelines in advance.",
            "Structured planning improves application quality and reduces delays during the admission process.",
        ],
        "Eligibility, Fees and Career Opportunities" => [
            "Eligibility and fees differ by course and institution. Students should evaluate both affordability and long-term career value.",
            "Healthcare careers in {$stateName} continue to expand as clinical and community-level service demand increases.",
        ],
        "Why Explore Courses Through IRME" => [
            "IRME provides practical guidance on admission planning, course matching, and informed decision-making.",
            "This helps students and parents choose the right track with clarity and confidence.",
        ],
    ];
    $faq = [
        ['question' => "Which paramedical courses are popular in {$stateName}?", 'answer' => "Popular choices typically include nursing, lab technology, OT-related programs, imaging, and other allied healthcare courses."],
        ['question' => "What is the eligibility for paramedical admission in {$stateName}?", 'answer' => "Eligibility varies by course but usually includes 10+2 requirements and institute-specific criteria."],
        ['question' => "How can students apply for healthcare courses in {$stateName}?", 'answer' => "Students can apply through institute processes after checking eligibility, required documents, and admission timelines."],
        ['question' => "What career opportunities are available after paramedical courses in {$stateName}?", 'answer' => "Graduates can explore roles in hospitals, diagnostics, rehabilitation, and broader healthcare support services."],
        ['question' => "Are admissions in {$stateName} open for 2026 sessions?", 'answer' => "Admission windows vary by institute; students should track intake notifications and prepare early."],
        ['question' => "How does IRME guidance help students in {$stateName}?", 'answer' => "IRME guidance supports course selection, eligibility checks, and process planning for smoother admissions."],
    ];
    return [c_render_sections($sections), c_encode_faq($faq)];
}

function c_course_state_content_and_faq(string $courseName, string $stateName): array
{
    $courseName = c_clean($courseName);
    $stateName = c_clean($stateName);
    $sections = [
        "{$courseName} Admission in {$stateName}" => [
            "{$courseName} admission demand in {$stateName} continues to rise due to expanding healthcare services and practical career pathways.",
            "Students should evaluate course quality, training exposure, and post-course opportunities while planning admission.",
        ],
        "Eligibility for {$courseName} in {$stateName}" => [
            "Eligibility typically includes relevant educational qualifications and institute-specific criteria for intake.",
            "Before applying, students should confirm marks, required documents, and any additional conditions.",
        ],
        "Duration, Fees and Admission Support" => [
            "Program duration and fee structure depend on the institution and course framework in {$stateName}.",
            "IRME support helps students understand process stages, fee planning, and realistic admission timelines.",
        ],
        "Career Scope in {$stateName}" => [
            "After {$courseName}, students can pursue healthcare roles in hospitals, clinics, diagnostics, and allied sectors.",
            "Local demand in {$stateName} supports practical job opportunities and long-term skill progression.",
        ],
        "Colleges and Training Opportunities" => [
            "Students should compare institutions based on practical learning environment, faculty quality, and internship exposure.",
            "Choosing an institute with strong training support improves professional readiness.",
        ],
        "Why Students Prefer IRME Guidance in {$stateName}" => [
            "IRME guidance helps reduce confusion by offering structured insights on eligibility, process, and documentation.",
            "Students can make better decisions with clear admission planning aligned to career goals.",
        ],
    ];
    $faq = [
        ['question' => "What is the eligibility for {$courseName} in {$stateName}?", 'answer' => "Eligibility depends on institute and course level, usually based on prior academic qualification and required marks."],
        ['question' => "What is the duration of {$courseName} in {$stateName}?", 'answer' => "Duration differs by institution and program format; students should verify official course timelines."],
        ['question' => "What are the career opportunities after {$courseName} in {$stateName}?", 'answer' => "Career options include clinical support, technical roles, diagnostics, and allied healthcare services."],
        ['question' => "Is admission open for {$courseName} in {$stateName} in 2026?", 'answer' => "Admission windows vary by institute, so students should monitor intake schedules and apply on time."],
        ['question' => "How can students get admission guidance for {$courseName} in {$stateName}?", 'answer' => "Students can use IRME guidance to compare options, verify eligibility, and plan each admission step."],
        ['question' => "What should students compare before selecting {$courseName} institutes in {$stateName}?", 'answer' => "Students should compare training quality, fees, practical exposure, and career outcomes."],
    ];
    return [c_render_sections($sections), c_encode_faq($faq)];
}

function c_city_content_and_faq(string $cityName, string $stateName): array
{
    $cityName = c_clean($cityName);
    $stateName = c_clean($stateName);
    $sections = [
        "Healthcare and Paramedical Education in {$cityName}, {$stateName}" => [
            "{$cityName} is becoming an important center for students seeking healthcare and allied medical education opportunities.",
            "Students and families often look for practical, career-oriented courses with clear admission guidance and training value.",
        ],
        "Admission Guidance in {$cityName}" => [
            "Admission planning should include eligibility checks, course matching, and institute-level comparison before applying.",
            "Students benefit from early documentation planning and realistic shortlisting of suitable programs.",
        ],
        "Popular Healthcare Courses in {$cityName}" => [
            "Popular options include paramedical, nursing, and allied health tracks depending on availability and eligibility.",
            "Course choice should align with student interest, skills, and long-term career direction.",
        ],
        "Career Opportunities for Students in {$cityName}" => [
            "Healthcare training can open paths in clinics, hospitals, diagnostics, and patient-support settings in and around {$cityName}.",
            "With the right training and experience, students can build stable and progressive healthcare careers.",
        ],
    ];
    $faq = [
        ['question' => "Which healthcare courses are popular in {$cityName}?", 'answer' => "Students commonly explore paramedical, nursing, and allied healthcare programs based on eligibility and career goals."],
        ['question' => "How can students apply for paramedical admission in {$cityName}?", 'answer' => "Students should verify eligibility, collect required documents, and follow institute application timelines."],
        ['question' => "What are the career opportunities after healthcare courses in {$cityName}?", 'answer' => "Career opportunities include roles in hospitals, diagnostics, clinical support, and allied healthcare services."],
        ['question' => "Is admission guidance available for students in {$cityName}?", 'answer' => "Yes, students can use structured guidance to compare courses, process steps, and institute choices."],
        ['question' => "Can students from {$cityName} apply for 2026 healthcare admissions?", 'answer' => "Admissions are generally offered by session; students should track current intake schedules and apply early."],
    ];
    return [c_render_sections($sections), c_encode_faq($faq)];
}

$opts = $isCli ? c_cli_options($_SERVER['argv'] ?? []) : $_GET;
$type = strtolower(trim((string) c_arg($opts, 'type', 'all')));
$update = ((string) c_arg($opts, 'update', '0') === '1');
$force = ((string) c_arg($opts, 'force', '0') === '1');
$csv = ((string) c_arg($opts, 'csv', '0') === '1');
$mode = $update ? ($force ? 'force' : 'missing_only') : 'dry_run';

$validTypes = ['all', 'course', 'state', 'course_state', 'city'];
if (!in_array($type, $validTypes, true)) {
    $type = 'all';
}

$changes = [];
$summary = [
    'mode' => $mode,
    'type' => $type,
    'proposed' => 0,
    'updated' => 0,
    'tables' => [
        'seo_courses' => 0,
        'seo_states' => 0,
        'course_state_pages' => 0,
        'seo_cities' => 0,
    ],
];

mysqli_begin_transaction($conn);
try {
    // COURSES
    if (($type === 'all' || $type === 'course') && c_table_exists($conn, 'seo_courses')) {
        $cols = c_columns($conn, 'seo_courses');
        $contentCol = c_pick_col($cols, ['content_html', 'content', 'long_description']);
        $faqCol = c_pick_col($cols, ['faq_json']);
        $introCol = c_pick_col($cols, ['short_intro', 'intro', 'summary']);
        $bottomCol = c_pick_col($cols, ['bottom_content']);

        if ($contentCol !== null || $faqCol !== null || $introCol !== null || $bottomCol !== null) {
            $sql = "SELECT id, course_name, course_slug";
            $sql .= $contentCol ? ", {$contentCol} AS old_content" : ", '' AS old_content";
            $sql .= $faqCol ? ", {$faqCol} AS old_faq" : ", '' AS old_faq";
            $sql .= $introCol ? ", {$introCol} AS old_intro" : ", '' AS old_intro";
            $sql .= $bottomCol ? ", {$bottomCol} AS old_bottom" : ", '' AS old_bottom";
            $sql .= " FROM seo_courses ORDER BY id ASC";
            $res = mysqli_query($conn, $sql);
            while ($res && ($r = mysqli_fetch_assoc($res))) {
                $courseName = (string) ($r['course_name'] ?: ucwords(str_replace('-', ' ', (string) ($r['course_slug'] ?? ''))));
                [$newContent, $newFaq] = c_course_content_and_faq($courseName);
                $newIntro = c_clean("Explore {$courseName} admission guidance, eligibility, duration, fees and career scope for 2026.");
                $newBottom = c_clean("IRME helps students with practical course guidance, admission planning, and informed healthcare career decisions.");

                $set = [];
                if ($contentCol && c_should_replace_content($mode, (string) $r['old_content'], 420)) {
                    $set[$contentCol] = $newContent;
                }
                if ($faqCol && c_should_replace_faq($mode, (string) $r['old_faq'], 5)) {
                    $set[$faqCol] = $newFaq;
                }
                if ($introCol && c_should_replace_content($mode, (string) $r['old_intro'], 20)) {
                    $set[$introCol] = $newIntro;
                }
                if ($bottomCol && c_should_replace_content($mode, (string) $r['old_bottom'], 20)) {
                    $set[$bottomCol] = $newBottom;
                }
                if (empty($set)) {
                    continue;
                }

                $summary['proposed']++;
                $summary['tables']['seo_courses']++;
                $changes[] = [
                    'page_type' => 'course',
                    'table' => 'seo_courses',
                    'id' => (int) $r['id'],
                    'key' => (string) ($r['course_slug'] ?? ''),
                    'old_words' => c_word_count_html((string) $r['old_content']),
                    'new_words' => c_word_count_html($newContent),
                    'old_faq_count' => c_json_faq_count((string) $r['old_faq']),
                    'new_faq_count' => c_json_faq_count($newFaq),
                    'updated_fields' => implode(',', array_keys($set)),
                ];

                if ($update) {
                    $parts = [];
                    $types = '';
                    $vals = [];
                    foreach ($set as $col => $val) {
                        $parts[] = "{$col} = ?";
                        $types .= 's';
                        $vals[] = $val;
                    }
                    $types .= 'i';
                    $vals[] = (int) $r['id'];
                    $upd = "UPDATE seo_courses SET " . implode(', ', $parts) . " WHERE id = ?";
                    $stmt = mysqli_prepare($conn, $upd);
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, $types, ...$vals);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                        $summary['updated']++;
                    }
                }
            }
        }
    }

    // STATES
    if (($type === 'all' || $type === 'state') && c_table_exists($conn, 'seo_states')) {
        $cols = c_columns($conn, 'seo_states');
        $contentCol = c_pick_col($cols, ['content_html', 'content', 'long_description']);
        $faqCol = c_pick_col($cols, ['faq_json']);
        $introCol = c_pick_col($cols, ['short_intro', 'intro', 'summary']);
        $bottomCol = c_pick_col($cols, ['bottom_content']);

        $sql = "SELECT id, state_name, state_slug";
        $sql .= $contentCol ? ", {$contentCol} AS old_content" : ", '' AS old_content";
        $sql .= $faqCol ? ", {$faqCol} AS old_faq" : ", '' AS old_faq";
        $sql .= $introCol ? ", {$introCol} AS old_intro" : ", '' AS old_intro";
        $sql .= $bottomCol ? ", {$bottomCol} AS old_bottom" : ", '' AS old_bottom";
        $sql .= " FROM seo_states ORDER BY id ASC";
        $res = mysqli_query($conn, $sql);
        while ($res && ($r = mysqli_fetch_assoc($res))) {
            $stateName = (string) ($r['state_name'] ?: ucwords(str_replace('-', ' ', (string) ($r['state_slug'] ?? ''))));
            [$newContent, $newFaq] = c_state_content_and_faq($stateName);
            $newIntro = c_clean("Explore healthcare and paramedical admission guidance in {$stateName} for the 2026 academic cycle.");
            $newBottom = c_clean("IRME supports students with practical admission planning, eligibility clarity, and course selection guidance.");

            $set = [];
            if ($contentCol && c_should_replace_content($mode, (string) $r['old_content'], 450)) {
                $set[$contentCol] = $newContent;
            }
            if ($faqCol && c_should_replace_faq($mode, (string) $r['old_faq'], 5)) {
                $set[$faqCol] = $newFaq;
            }
            if ($introCol && c_should_replace_content($mode, (string) $r['old_intro'], 20)) {
                $set[$introCol] = $newIntro;
            }
            if ($bottomCol && c_should_replace_content($mode, (string) $r['old_bottom'], 20)) {
                $set[$bottomCol] = $newBottom;
            }
            if (empty($set)) {
                continue;
            }

            $summary['proposed']++;
            $summary['tables']['seo_states']++;
            $changes[] = [
                'page_type' => 'state',
                'table' => 'seo_states',
                'id' => (int) $r['id'],
                'key' => (string) ($r['state_slug'] ?? ''),
                'old_words' => c_word_count_html((string) $r['old_content']),
                'new_words' => c_word_count_html($newContent),
                'old_faq_count' => c_json_faq_count((string) $r['old_faq']),
                'new_faq_count' => c_json_faq_count($newFaq),
                'updated_fields' => implode(',', array_keys($set)),
            ];

            if ($update) {
                $parts = [];
                $types = '';
                $vals = [];
                foreach ($set as $col => $val) {
                    $parts[] = "{$col} = ?";
                    $types .= 's';
                    $vals[] = $val;
                }
                $types .= 'i';
                $vals[] = (int) $r['id'];
                $upd = "UPDATE seo_states SET " . implode(', ', $parts) . " WHERE id = ?";
                $stmt = mysqli_prepare($conn, $upd);
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, $types, ...$vals);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    $summary['updated']++;
                }
            }
        }
    }

    // COURSE-STATE
    if (($type === 'all' || $type === 'course_state') && c_table_exists($conn, 'course_state_pages')) {
        $cols = c_columns($conn, 'course_state_pages');
        $contentCol = c_pick_col($cols, ['content_html', 'content', 'long_description']);
        $faqCol = c_pick_col($cols, ['faq_json']);
        $introCol = c_pick_col($cols, ['short_intro', 'intro', 'summary']);
        $bottomCol = c_pick_col($cols, ['bottom_content']);

        $sql = "SELECT csp.id, csp.course_id, csp.state_id, sc.course_name, sc.course_slug, ss.state_name, ss.state_slug";
        $sql .= $contentCol ? ", csp.{$contentCol} AS old_content" : ", '' AS old_content";
        $sql .= $faqCol ? ", csp.{$faqCol} AS old_faq" : ", '' AS old_faq";
        $sql .= $introCol ? ", csp.{$introCol} AS old_intro" : ", '' AS old_intro";
        $sql .= $bottomCol ? ", csp.{$bottomCol} AS old_bottom" : ", '' AS old_bottom";
        $sql .= " FROM course_state_pages csp
                 LEFT JOIN seo_courses sc ON sc.id = csp.course_id
                 LEFT JOIN seo_states ss ON ss.id = csp.state_id
                 ORDER BY csp.id ASC";
        $res = mysqli_query($conn, $sql);
        while ($res && ($r = mysqli_fetch_assoc($res))) {
            $courseName = (string) ($r['course_name'] ?: ucwords(str_replace('-', ' ', (string) ($r['course_slug'] ?? ''))));
            $stateName = (string) ($r['state_name'] ?: ucwords(str_replace('-', ' ', (string) ($r['state_slug'] ?? ''))));
            [$newContent, $newFaq] = c_course_state_content_and_faq($courseName, $stateName);
            $newIntro = c_clean("Explore {$courseName} admission guidance in {$stateName}, including eligibility, fees and process support.");
            $newBottom = c_clean("IRME helps students in {$stateName} with practical planning for {$courseName} admissions and career direction.");

            $set = [];
            if ($contentCol && c_should_replace_content($mode, (string) $r['old_content'], 500)) {
                $set[$contentCol] = $newContent;
            }
            if ($faqCol && c_should_replace_faq($mode, (string) $r['old_faq'], 5)) {
                $set[$faqCol] = $newFaq;
            }
            if ($introCol && c_should_replace_content($mode, (string) $r['old_intro'], 20)) {
                $set[$introCol] = $newIntro;
            }
            if ($bottomCol && c_should_replace_content($mode, (string) $r['old_bottom'], 20)) {
                $set[$bottomCol] = $newBottom;
            }
            if (empty($set)) {
                continue;
            }

            $summary['proposed']++;
            $summary['tables']['course_state_pages']++;
            $changes[] = [
                'page_type' => 'course_state',
                'table' => 'course_state_pages',
                'id' => (int) $r['id'],
                'key' => (string) ($r['state_slug'] ?? '') . '/' . (string) ($r['course_slug'] ?? ''),
                'old_words' => c_word_count_html((string) $r['old_content']),
                'new_words' => c_word_count_html($newContent),
                'old_faq_count' => c_json_faq_count((string) $r['old_faq']),
                'new_faq_count' => c_json_faq_count($newFaq),
                'updated_fields' => implode(',', array_keys($set)),
            ];

            if ($update) {
                $parts = [];
                $types = '';
                $vals = [];
                foreach ($set as $col => $val) {
                    $parts[] = "{$col} = ?";
                    $types .= 's';
                    $vals[] = $val;
                }
                $types .= 'i';
                $vals[] = (int) $r['id'];
                $upd = "UPDATE course_state_pages SET " . implode(', ', $parts) . " WHERE id = ?";
                $stmt = mysqli_prepare($conn, $upd);
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, $types, ...$vals);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    $summary['updated']++;
                }
            }
        }
    }

    // CITY (only if structurally safe)
    if (($type === 'all' || $type === 'city') && c_table_exists($conn, 'seo_cities') && c_table_exists($conn, 'seo_states')) {
        $cols = c_columns($conn, 'seo_cities');
        $contentCol = c_pick_col($cols, ['content_html', 'content', 'long_description']);
        $faqCol = c_pick_col($cols, ['faq_json']);
        $introCol = c_pick_col($cols, ['short_intro', 'intro', 'summary']);
        $bottomCol = c_pick_col($cols, ['bottom_content']);

        if ($contentCol !== null || $faqCol !== null || $introCol !== null || $bottomCol !== null) {
            $sql = "SELECT c.id, c.city_name, c.city_slug, s.state_name, s.state_slug";
            $sql .= $contentCol ? ", c.{$contentCol} AS old_content" : ", '' AS old_content";
            $sql .= $faqCol ? ", c.{$faqCol} AS old_faq" : ", '' AS old_faq";
            $sql .= $introCol ? ", c.{$introCol} AS old_intro" : ", '' AS old_intro";
            $sql .= $bottomCol ? ", c.{$bottomCol} AS old_bottom" : ", '' AS old_bottom";
            $sql .= " FROM seo_cities c
                     INNER JOIN seo_states s ON s.id = c.state_id
                     ORDER BY c.id ASC";
            $res = mysqli_query($conn, $sql);
            while ($res && ($r = mysqli_fetch_assoc($res))) {
                [$newContent, $newFaq] = c_city_content_and_faq((string) ($r['city_name'] ?? ''), (string) ($r['state_name'] ?? ''));
                $newIntro = c_clean("Explore healthcare and paramedical admission guidance in " . (string) ($r['city_name'] ?? '') . ", " . (string) ($r['state_name'] ?? '') . ".");
                $newBottom = c_clean("IRME helps students compare options, verify eligibility, and plan admissions with clarity.");

                $set = [];
                if ($contentCol && c_should_replace_content($mode, (string) $r['old_content'], 350)) {
                    $set[$contentCol] = $newContent;
                }
                if ($faqCol && c_should_replace_faq($mode, (string) $r['old_faq'], 4)) {
                    $set[$faqCol] = $newFaq;
                }
                if ($introCol && c_should_replace_content($mode, (string) $r['old_intro'], 20)) {
                    $set[$introCol] = $newIntro;
                }
                if ($bottomCol && c_should_replace_content($mode, (string) $r['old_bottom'], 20)) {
                    $set[$bottomCol] = $newBottom;
                }
                if (empty($set)) {
                    continue;
                }

                $summary['proposed']++;
                $summary['tables']['seo_cities']++;
                $changes[] = [
                    'page_type' => 'city',
                    'table' => 'seo_cities',
                    'id' => (int) $r['id'],
                    'key' => (string) ($r['state_slug'] ?? '') . '?city=' . (string) ($r['city_slug'] ?? ''),
                    'old_words' => c_word_count_html((string) $r['old_content']),
                    'new_words' => c_word_count_html($newContent),
                    'old_faq_count' => c_json_faq_count((string) $r['old_faq']),
                    'new_faq_count' => c_json_faq_count($newFaq),
                    'updated_fields' => implode(',', array_keys($set)),
                ];

                if ($update) {
                    $parts = [];
                    $types = '';
                    $vals = [];
                    foreach ($set as $col => $val) {
                        $parts[] = "{$col} = ?";
                        $types .= 's';
                        $vals[] = $val;
                    }
                    $types .= 'i';
                    $vals[] = (int) $r['id'];
                    $upd = "UPDATE seo_cities SET " . implode(', ', $parts) . " WHERE id = ?";
                    $stmt = mysqli_prepare($conn, $upd);
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, $types, ...$vals);
                        mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                        $summary['updated']++;
                    }
                }
            }
        }
    }

    if ($update) {
        mysqli_commit($conn);
    } else {
        mysqli_rollback($conn);
    }
} catch (Throwable $e) {
    mysqli_rollback($conn);
    http_response_code(500);
    echo 'Generator failed: ' . $e->getMessage();
    exit;
}

if ($csv) {
    $filename = 'seo_generate_content_' . date('Ymd_His') . '.csv';
    if ($isCli) {
        $dir = __DIR__ . '/reports';
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        $path = $dir . '/' . $filename;
        $fp = fopen($path, 'wb');
        fputcsv($fp, ['page_type', 'table', 'id', 'key', 'old_words', 'new_words', 'old_faq_count', 'new_faq_count', 'updated_fields']);
        foreach ($changes as $row) {
            fputcsv($fp, [
                $row['page_type'], $row['table'], $row['id'], $row['key'],
                $row['old_words'], $row['new_words'],
                $row['old_faq_count'], $row['new_faq_count'],
                $row['updated_fields'],
            ]);
        }
        fclose($fp);
        echo "CSV saved: {$path}\n";
    } else {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'wb');
        fputcsv($out, ['page_type', 'table', 'id', 'key', 'old_words', 'new_words', 'old_faq_count', 'new_faq_count', 'updated_fields']);
        foreach ($changes as $row) {
            fputcsv($out, [
                $row['page_type'], $row['table'], $row['id'], $row['key'],
                $row['old_words'], $row['new_words'],
                $row['old_faq_count'], $row['new_faq_count'],
                $row['updated_fields'],
            ]);
        }
        fclose($out);
        exit;
    }
}

if ($isCli) {
    echo "IRME SEO Content Generator\n";
    echo "mode={$summary['mode']} type={$summary['type']}\n";
    echo "proposed={$summary['proposed']} updated={$summary['updated']}\n";
    echo "tables: courses={$summary['tables']['seo_courses']} states={$summary['tables']['seo_states']} csp={$summary['tables']['course_state_pages']} cities={$summary['tables']['seo_cities']}\n\n";
    foreach (array_slice($changes, 0, 10) as $row) {
        echo "- {$row['page_type']} #{$row['id']} {$row['key']} fields={$row['updated_fields']}\n";
        echo "  words: {$row['old_words']} => {$row['new_words']} | faq: {$row['old_faq_count']} => {$row['new_faq_count']}\n";
    }
    exit;
}

header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>IRME SEO Content Generator</title>
  <style>
    body{font-family:Arial,sans-serif;margin:16px}
    table{border-collapse:collapse;width:100%;font-size:12px}
    th,td{border:1px solid #ddd;padding:6px;vertical-align:top}
    th{background:#f5f5f5}
    .box{background:#f8f9fb;border:1px solid #e3e7ee;padding:10px;margin-bottom:12px}
    .muted{color:#666}
  </style>
</head>
<body>
  <h1>IRME SEO Content Generator</h1>
  <div class="box">
    <div><strong>Mode:</strong> <?= htmlspecialchars($summary['mode'], ENT_QUOTES, 'UTF-8') ?> | <strong>Type:</strong> <?= htmlspecialchars($summary['type'], ENT_QUOTES, 'UTF-8') ?></div>
    <div><strong>Proposed:</strong> <?= (int) $summary['proposed'] ?> | <strong>Updated:</strong> <?= (int) $summary['updated'] ?></div>
    <div class="muted">courses=<?= (int) $summary['tables']['seo_courses'] ?>, states=<?= (int) $summary['tables']['seo_states'] ?>, course_state_pages=<?= (int) $summary['tables']['course_state_pages'] ?>, cities=<?= (int) $summary['tables']['seo_cities'] ?></div>
    <div class="muted">Use <code>?update=1</code> to write, <code>?update=1&amp;force=1</code> to force, <code>?csv=1</code> to export.</div>
  </div>
  <table>
    <tr>
      <th>Type</th><th>Table</th><th>ID</th><th>Key</th><th>Updated Fields</th><th>Words</th><th>FAQ Count</th>
    </tr>
    <?php foreach ($changes as $row): ?>
      <tr>
        <td><?= htmlspecialchars((string) $row['page_type'], ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= htmlspecialchars((string) $row['table'], ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= (int) $row['id'] ?></td>
        <td><?= htmlspecialchars((string) $row['key'], ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= htmlspecialchars((string) $row['updated_fields'], ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= (int) $row['old_words'] ?> => <?= (int) $row['new_words'] ?></td>
        <td><?= (int) $row['old_faq_count'] ?> => <?= (int) $row['new_faq_count'] ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
</body>
</html>
