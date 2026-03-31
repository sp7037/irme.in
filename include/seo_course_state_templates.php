<?php
/**
 * Shared templates for course_state_pages (Phase 4 seed + thin-content enrichment).
 * Outputs clean HTML for content_html; escaped for safe DB storage.
 */

if (!function_exists('seo_csp_page_title')) {
    function seo_csp_page_title(string $courseName, string $stateName): string
    {
        return $courseName . ' Admission in ' . $stateName . ' | Eligibility, Fees Guidance & Process | IRME';
    }
}

if (!function_exists('seo_csp_page_h1')) {
    function seo_csp_page_h1(string $courseName, string $stateName): string
    {
        return $courseName . ' Admission in ' . $stateName;
    }
}

if (!function_exists('seo_csp_page_meta')) {
    function seo_csp_page_meta(string $courseName, string $stateName): string
    {
        $base = 'Apply for ' . $courseName . ' in ' . $stateName . ': eligibility, fees overview, and admission steps with IRME guidance.';
        if (mb_strlen($base) > 160) {
            $base = mb_substr($base, 0, 157) . '…';
        }
        if (mb_strlen($base) < 140) {
            $base .= ' Documentation and counseling support available.';
            $base = mb_substr($base, 0, 160);
        }
        return trim($base);
    }
}

if (!function_exists('seo_csp_faq_json')) {
    function seo_csp_faq_json(string $courseName, string $stateName): string
    {
        $faq = [
            [
                'question' => "What is the eligibility for {$courseName} admission in {$stateName}?",
                'answer' => "Eligibility depends on the current academic year, institution rules, and your prior qualifications. IRME helps you verify typical requirements and prepare documents before you apply.",
            ],
            [
                'question' => "How can IRME help with {$courseName} admission in {$stateName}?",
                'answer' => "IRME provides structured admission guidance: timeline planning, eligibility review, document checklist support, and clarity on common steps so you can move forward with confidence.",
            ],
            [
                'question' => "Which documents are usually required for {$courseName} applications?",
                'answer' => "Most processes ask for educational certificates, identity proof, photographs, and domicile or category documents where applicable. We help you organize copies and avoid common submission errors.",
            ],
            [
                'question' => "Can IRME advise on fees and college options in {$stateName}?",
                'answer' => "Yes. IRME can outline typical fee ranges and selection factors, while reminding you that final fees and seat rules are decided by institutions and official notices.",
            ],
            [
                'question' => "What should I do next if I want to apply this season?",
                'answer' => "Share your basic details through the enquiry form. Our team will guide you on the next practical step for {$courseName} admission planning in {$stateName}.",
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

        return '<section>'
            . '<h2>Introduction</h2>'
            . '<p>If you are exploring <strong>' . $c . '</strong> in <strong>' . $s . '</strong>, this page explains what students usually consider before applying: eligibility signals, documentation, realistic timelines, and how IRME can support a calm, organized admission journey. Healthcare and allied-health training pathways can differ by institution and session rules, so treat official notices as the final authority while using this guide for orientation.</p>'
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
