<?php
/**
 * Shared templates for course_state_pages (Phase 4 seed + thin-content enrichment).
 * Outputs clean HTML for content_html; escaped for safe DB storage.
 */

if (!function_exists('seo_admission_year')) {
    function seo_admission_year(): string
    {
        return '2026';
    }
}

if (!function_exists('seo_trunc_meta')) {
    function seo_trunc_meta(string $text, int $max = 160): string
    {
        $text = trim($text);
        if ($text === '') {
            return '';
        }
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        return rtrim(mb_substr($text, 0, max(0, $max - 1))) . '…';
    }
}

if (!function_exists('seo_trunc_title')) {
    function seo_trunc_title(string $text, int $max = 72): string
    {
        $text = trim($text);
        if ($text === '') {
            return '';
        }
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        return rtrim(mb_substr($text, 0, max(0, $max - 1))) . '…';
    }
}

if (!function_exists('seo_course_main_page_title')) {
    function seo_course_main_page_title(string $courseDisplayName): string
    {
        $y = seo_admission_year();
        $base = $courseDisplayName . ' Admission ' . $y . ' | Fees, Eligibility, Career Scope | IRME';
        return seo_trunc_title($base, 72);
    }
}

if (!function_exists('seo_course_main_page_h1')) {
    function seo_course_main_page_h1(string $courseDisplayName): string
    {
        return $courseDisplayName . ' Admission ' . seo_admission_year();
    }
}

if (!function_exists('seo_course_main_page_meta')) {
    function seo_course_main_page_meta(string $courseDisplayName): string
    {
        $y = seo_admission_year();
        $base = 'Explore ' . $courseDisplayName . ' admission ' . $y . ', fees, eligibility, syllabus overview, and career scope. Get trusted admission guidance with IRME.';
        return seo_trunc_meta($base, 160);
    }
}

if (!function_exists('seo_city_course_page_title')) {
    function seo_city_course_page_title(string $courseDisplayName, string $cityName): string
    {
        $y = seo_admission_year();
        $base = $courseDisplayName . ' Admission ' . $y . ' in ' . trim($cityName) . ' | Fees, Eligibility | IRME';
        return seo_trunc_title($base, 72);
    }
}

if (!function_exists('seo_city_course_page_h1')) {
    function seo_city_course_page_h1(string $courseDisplayName, string $cityName): string
    {
        return $courseDisplayName . ' Admission ' . seo_admission_year() . ' in ' . trim($cityName);
    }
}

if (!function_exists('seo_city_course_page_meta')) {
    function seo_city_course_page_meta(string $courseDisplayName, string $cityName): string
    {
        $y = seo_admission_year();
        $base = 'Explore ' . $courseDisplayName . ' admission ' . $y . ' in ' . trim($cityName)
            . '. Get details about eligibility, fees, admission process, and career opportunities with IRME.';
        return seo_trunc_meta($base, 160);
    }
}

if (!function_exists('seo_city_course_meta_for_course_state')) {
    /**
     * Meta for /{state}/{course}-admission?city= — includes city + state for local relevance.
     */
    function seo_city_course_meta_for_course_state(string $courseDisplayName, string $cityName, string $stateName): string
    {
        $y = seo_admission_year();
        $base = 'Explore ' . $courseDisplayName . ' admission ' . $y . ' in ' . trim($cityName) . ', ' . trim($stateName)
            . '. Check eligibility, fees, admission guidance and career scope with IRME.';
        return seo_trunc_meta($base, 160);
    }
}

if (!function_exists('seo_city_course_page_intro')) {
    function seo_city_course_page_intro(string $courseDisplayName, string $cityName, string $stateName): string
    {
        $y = seo_admission_year();
        return 'Planning ' . $courseDisplayName . ' admission ' . $y . ' in ' . trim($cityName) . ', ' . trim($stateName)
            . '? This page summarizes eligibility, fees, timelines, and career pathways—with IRME guidance for students in this city.';
    }
}

if (!function_exists('seo_csp_page_title')) {
    function seo_csp_page_title(string $courseName, string $stateName): string
    {
        $y = seo_admission_year();
        $base = trim($courseName) . ' Admission ' . $y . ' in ' . trim($stateName) . ' | Fees, Eligibility, Scope | IRME';
        if (mb_strlen($base) > 72) {
            $base = trim($courseName) . ' Admission ' . $y . ' in ' . trim($stateName) . ' | Fees, Eligibility | IRME';
        }
        return seo_trunc_title($base, 72);
    }
}

if (!function_exists('seo_csp_page_h1')) {
    function seo_csp_page_h1(string $courseName, string $stateName): string
    {
        return trim($courseName) . ' Admission ' . seo_admission_year() . ' in ' . trim($stateName);
    }
}

if (!function_exists('seo_csp_page_meta')) {
    /**
     * Course × state page meta (e.g. BNYS Admission 2026 in Karnataka — applies to all courses via DB name).
     */
    function seo_csp_page_meta(string $courseName, string $stateName): string
    {
        $y = seo_admission_year();
        $base = 'Explore ' . trim($courseName) . ' admission ' . $y . ' in ' . trim($stateName)
            . '. Check eligibility, fees, admission guidance and career scope with IRME.';
        return seo_trunc_meta($base, 160);
    }
}

if (!function_exists('seo_csp_faq_json')) {
    function seo_csp_faq_json(string $courseName, string $stateName): string
    {
        $y = seo_admission_year();
        $c = trim($courseName);
        $s = trim($stateName);
        $faq = [
            [
                'question' => "What is the {$c} course?",
                'answer' => "{$c} is a healthcare and allied-health program track students often explore for career-oriented training. Exact syllabus, duration, and recognition depend on the institution and intake—always confirm details on official notices.",
            ],
            [
                'question' => "What is the eligibility for {$c} admission in {$s}?",
                'answer' => "Eligibility for the {$y} intake depends on institution rules, your academic background, and any category or domicile requirements. IRME helps you verify typical criteria and prepare documents before you apply.",
            ],
            [
                'question' => "What is the duration and structure of {$c}?",
                'answer' => "Duration and practical training structure vary by college and regulatory guidelines for the program. Compare official brochures and ask about clinical or field requirements during counseling.",
            ],
            [
                'question' => "What is the career scope after {$c}?",
                'answer' => "Career options depend on the credential, practical training, and local demand. Many graduates pursue roles aligned with the program’s skill set or continue with higher studies where eligible.",
            ],
            [
                'question' => "How can students get admission guidance through IRME for {$s}?",
                'answer' => "IRME provides structured guidance for {$c} in {$s}: timelines, document preparation, and clarity on common steps. Final admission decisions always rest with institutions and official processes.",
            ],
        ];

        return (string) json_encode($faq, JSON_UNESCAPED_SLASHES);
    }
}

if (!function_exists('seo_csp_page_content_html')) {
    /**
     * Rich structured HTML (~500–700 words) for course_state_pages.content_html.
     */
    function seo_csp_page_content_html(string $courseName, string $stateName, string $courseSlug): string
    {
        $c = htmlspecialchars($courseName, ENT_QUOTES, 'UTF-8');
        $s = htmlspecialchars($stateName, ENT_QUOTES, 'UTF-8');
        $slugNote = htmlspecialchars(str_replace('-', ' ', $courseSlug), ENT_QUOTES, 'UTF-8');

        $y = htmlspecialchars(seo_admission_year(), ENT_QUOTES, 'UTF-8');

        return '<section>'
            . '<h2>Introduction</h2>'
            . '<p>If you are exploring <strong>' . $c . '</strong> admission <strong>' . $y . '</strong> in <strong>' . $s . '</strong>, this page explains what students usually consider before applying: eligibility signals, documentation, realistic timelines, and how IRME can support a calm, organized admission journey. Healthcare and allied-health training pathways can differ by institution and session rules, so treat official notices as the final authority while using this guide for orientation.</p>'
            . '<p>Many candidates in ' . $s . ' prefer structured guidance because application steps can involve multiple forms, certificates, and counseling-related milestones. IRME focuses on clarity, preparation, and practical next steps—without promising outcomes that only an institution can confirm.</p>'
            . '</section>'

            . '<section>'
            . '<h2>Course overview in ' . $s . '</h2>'
            . '<p><strong>' . $c . '</strong> is searched by students who want skill-based training linked to healthcare delivery, clinical support, or community health roles (depending on the exact program track). The right fit depends on your academic background, career goals, and the training model you can commit to for the full duration of the course.</p>'
            . '<p>When you plan admission in ' . $s . ', it helps to separate three layers: (1) what the course generally prepares you for, (2) what a specific college requires for that intake, and (3) what documents and timelines you must meet. IRME helps you organize these layers so you do not miss basic preparation steps during busy admission seasons.</p>'
            . '<p>Because program naming can vary, always cross-check that the institution’s brochure matches the pathway you want. If you are comparing similar options, note differences in duration, practical training emphasis, and eligibility wording rather than choosing only by brochure headlines.</p>'
            . '</section>'

            . '<section>'
            . '<h2>Eligibility and suitability</h2>'
            . '<p>Eligibility for <strong>' . $c . '</strong> is not universal; it changes with institution policies and regulatory updates for the relevant intake. Common checks include prior schooling level, subject background (where applicable), age guidelines, and any category documentation if you apply under reserved criteria.</p>'
            . '<p>Suitability is equally important: students who succeed usually plan for consistent study time, basic English comprehension for materials, and willingness to complete practical requirements wherever the program demands it. If you are unsure whether your profile matches, IRME can help you map a realistic checklist before you invest time in the wrong application track.</p>'
            . '<p>If your goal is employment-focused training, also consider local demand and the type of roles employers recognize for the credential you are pursuing. This does not replace institutional advice, but it helps you ask better questions during counseling.</p>'
            . '</section>'

            . '<section>'
            . '<h2>Admission guidance and application planning</h2>'
            . '<p>Admission cycles in ' . $s . ' can include online forms, merit lists, counseling rounds, or document verification steps depending on the college and program type. Missing a single document upload window can delay the entire process, so a simple timeline works better than last-minute rushing.</p>'
            . '<p>IRME supports planning in a practical way: identifying what to prepare first, what to verify on official portals, and how to keep copies organized (PDF sizing, attestation questions, and common photograph specifications). We also help you understand typical sequences so you do not skip prerequisite steps.</p>'
            . '<p>We do not replace official admission portals or institutional decisions. Instead, we reduce confusion by translating complex steps into a checklist you can follow, while pointing you back to authoritative sources for final confirmations.</p>'
            . '</section>'

            . '<section>'
            . '<h2>Documents commonly required</h2>'
            . '<ul>'
            . '<li>Academic certificates and mark sheets (10th/12th or equivalent, depending on course rules)</li>'
            . '<li>Government ID proof and recent passport-size photographs</li>'
            . '<li>Domicile or state-related documents if the college or scheme requires them</li>'
            . '<li>Category certificate if applicable (format and validity must match official norms)</li>'
            . '<li>Any institution-specific annexures or undertaking forms</li>'
            . '</ul>'
            . '<p>Keep both originals and clear scanned copies ready. If attestation is required, complete it early because courier and verification delays are common during peak admission weeks.</p>'
            . '</section>'

            . '<section>'
            . '<h2>Career scope and progression</h2>'
            . '<p>Career outcomes depend on the exact credential, practical training quality, and local hiring patterns. Many students use <strong>' . $c . '</strong> as a foundation for roles in healthcare support ecosystems, while others continue with higher studies if their eligibility allows.</p>'
            . '<p>IRME encourages realistic expectations: focus on recognized training, skill-building, and compliance with workplace norms in your region. If you want a stable plan, combine course selection with long-term certification goals rather than chasing shortcuts.</p>'
            . '</section>'

            . '<section>'
            . '<h2>Why choose IRME guidance</h2>'
            . '<p>IRME Institute focuses on transparent guidance for students who want a structured approach to admission preparation—especially when they are comparing options across ' . $s . '. Our support emphasizes documentation readiness, process clarity, and ethical counseling-style assistance.</p>'
            . '<p>We also help families avoid common mistakes: applying without reading eligibility fine print, uploading incorrect document categories, or missing deadlines because forms were filled in a hurry. A steady process usually produces better outcomes than repeated rework.</p>'
            . '</section>'

            . '<section>'
            . '<h2>Enquiry and next steps</h2>'
            . '<p>If you want help planning <strong>' . $c . '</strong> admission steps in <strong>' . $s . '</strong>, start with an enquiry. Share accurate academic details so guidance can be relevant to your profile. Mention any deadlines you are already aware of so the team can prioritize what matters first.</p>'
            . '<p>Program keyword reference: <em>' . $slugNote . '</em> (for search clarity; always confirm final names on the institution website).</p>'
            . '</section>';
    }
}

if (!function_exists('seo_csp_content_word_count')) {
    function seo_csp_content_word_count(string $html): int
    {
        $txt = trim(preg_replace('/\s+/', ' ', strip_tags($html)));
        if ($txt === '') {
            return 0;
        }
        return count(preg_split('/\s+/', $txt));
    }
}
