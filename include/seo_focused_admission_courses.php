<?php
/**
 * Focused admission SEO courses (national + state + city rendering helpers).
 * Pairs with tools/seo_seed_focused_admission_courses.php and seo_courses / course_state_pages rows.
 */

declare(strict_types=1);

if (!function_exists('seo_focused_admission_slugs')) {
    /**
     * @return list<string>
     */
    function seo_focused_admission_slugs(): array
    {
        return [
            'community-health',
            'maternal-child-health-nursing',
            'child-health-care',
            'dpharma',
            'bpharma',
        ];
    }
}

if (!function_exists('seo_is_focused_admission_course')) {
    function seo_is_focused_admission_course(string $courseSlug): bool
    {
        $courseSlug = trim($courseSlug);
        if ($courseSlug === '') {
            return false;
        }

        return in_array($courseSlug, seo_focused_admission_slugs(), true);
    }
}

if (!function_exists('seo_focused_course_kind')) {
    function seo_focused_course_kind(string $slug): string
    {
        $slug = trim($slug);
        if ($slug === 'dpharma' || $slug === 'bpharma') {
            return 'pharmacy';
        }

        return 'irme_cert';
    }
}

if (!function_exists('seo_focused_canonical_public_course_title')) {
    /**
     * Clean public labels for national /courses/{slug} pages (fixes duplicate "Certificate in" from DB templates).
     */
    function seo_focused_canonical_public_course_title(string $slug): string
    {
        $slug = trim($slug);
        $map = [
            'community-health' => 'Certificate in Community Health (6 months)',
            'maternal-child-health-nursing' => 'Certificate in Maternal and Child Health Nursing (6 months)',
            'child-health-care' => 'Certificate in Child / Pediatric Health Care (6 months)',
            'dpharma' => 'D.Pharm (Diploma in Pharmacy)',
            'bpharma' => 'B.Pharm (Bachelor of Pharmacy)',
        ];

        return $map[$slug] ?? '';
    }
}

if (!function_exists('seo_focused_irme_cert_syllabus_pdf_basename')) {
    function seo_focused_irme_cert_syllabus_pdf_basename(string $slug): ?string
    {
        $map = [
            'community-health' => 'irme_community_health_certificate_6_month_syllabus.pdf',
            'maternal-child-health-nursing' => 'irme_maternal_child_health_nursing_6_month_syllabus.pdf',
            'child-health-care' => 'irme_child_pediatric_health_care_6_month_syllabus.pdf',
        ];

        return $map[trim($slug)] ?? null;
    }
}

if (!function_exists('seo_focused_docs_public_href')) {
    function seo_focused_docs_public_href(string $basename): string
    {
        $base = function_exists('seo_base_path') ? rtrim(seo_base_path(), '/') : '';

        return $base . '/docs/' . ltrim($basename, '/');
    }
}

if (!function_exists('seo_focused_irme_cert_syllabus_section_html')) {
    function seo_focused_irme_cert_syllabus_section_html(string $slug): string
    {
        $pdf = seo_focused_irme_cert_syllabus_pdf_basename($slug);
        if ($pdf === null) {
            return '';
        }
        $href = seo_focused_docs_public_href($pdf);
        $hrefEsc = htmlspecialchars($href, ENT_QUOTES, 'UTF-8');

        return '<section class="irme-cert-syllabus mb-4 pb-2" id="course-syllabus" aria-labelledby="irme-syllabus-heading">'
            . '<h2 id="irme-syllabus-heading">Course syllabus (PDF)</h2>'
            . '<p class="irme-cert-syllabus__lead">Official <strong>6-month certificate syllabus</strong>—modules, structure, and assessment overview. Opens in a new tab; you can save a copy for offline reading.</p>'
            . '<p class="irme-cert-syllabus__actions mb-0">'
            . '<a class="btn btn-primary irme-cert-syllabus__btn" href="' . $hrefEsc . '" target="_blank" rel="noopener noreferrer">View syllabus (PDF)</a> '
            . '<a class="btn btn-outline-secondary irme-cert-syllabus__btn irme-cert-syllabus__btn--secondary" href="' . $hrefEsc . '" download>Download PDF</a>'
            . '</p>'
            . '</section>';
    }
}

if (!function_exists('seo_focused_irme_cert_peer_hubs')) {
    /**
     * @return list<array{slug:string,label:string}>
     */
    function seo_focused_irme_cert_peer_hubs(): array
    {
        return [
            ['slug' => 'community-health', 'label' => 'Community Health Certificate (6 months)'],
            ['slug' => 'maternal-child-health-nursing', 'label' => 'Maternal & Child Health Nursing (6 months)'],
            ['slug' => 'child-health-care', 'label' => 'Child / Pediatric Health Care (6 months)'],
        ];
    }
}

if (!function_exists('seo_focused_irme_cert_skills_links')) {
    /**
     * @return list<array{label:string,href:string}>
     */
    function seo_focused_irme_cert_skills_links(): array
    {
        $base = function_exists('seo_base_path') ? rtrim(seo_base_path(), '/') : '';

        return [
            ['label' => 'CMS ED (Primary Health Care)', 'href' => $base . '/cms_ed.php'],
            ['label' => 'Cupping Therapy', 'href' => $base . '/cupping_therapy.php'],
            ['label' => 'First Aid', 'href' => $base . '/first-aid.php'],
            ['label' => 'Emergency Medical Technician (EMT)', 'href' => $base . '/emt.php'],
            ['label' => 'Telemedicine', 'href' => $base . '/telemedicine.php'],
        ];
    }
}

if (!function_exists('seo_focused_irme_cert_related_programmes_html')) {
    function seo_focused_irme_cert_related_programmes_html(string $currentSlug): string
    {
        if (seo_focused_irme_cert_syllabus_pdf_basename($currentSlug) === null) {
            return '';
        }
        $base = function_exists('seo_base_path') ? rtrim(seo_base_path(), '/') : '';

        $out = '<section class="irme-cert-related mb-4" id="related-programmes" aria-labelledby="irme-related-heading">'
            . '<h2 id="irme-related-heading">Related programmes for you</h2>'
            . '<p class="irme-cert-related__lead">Other <strong>IRME certificate pathways</strong> and <strong>skill-based courses</strong> you may want to explore next.</p>';

        $out .= '<h3 class="h6 irme-cert-related__sub">Other 6-month certificate pathways</h3><ul class="irme-cert-related__list irme-cert-related__list--peers">';
        foreach (seo_focused_irme_cert_peer_hubs() as $p) {
            if ($p['slug'] === $currentSlug) {
                continue;
            }
            $href = $base . '/courses/' . rawurlencode($p['slug']);
            $out .= '<li><a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '">'
                . htmlspecialchars($p['label'], ENT_QUOTES, 'UTF-8') . '</a></li>';
        }
        $out .= '</ul>';

        $out .= '<h3 class="h6 irme-cert-related__sub">Skill &amp; short courses</h3><ul class="irme-cert-related__list irme-cert-related__list--skills">';
        foreach (seo_focused_irme_cert_skills_links() as $s) {
            $out .= '<li><a href="' . htmlspecialchars($s['href'], ENT_QUOTES, 'UTF-8') . '">'
                . htmlspecialchars($s['label'], ENT_QUOTES, 'UTF-8') . '</a></li>';
        }
        $out .= '</ul>';

        $out .= '<p class="irme-cert-related__footer small text-muted mb-0">See the <a href="' . htmlspecialchars($base . '/courses.php', ENT_QUOTES, 'UTF-8') . '">full course list</a> for every programme.</p>'
            . '</section>';

        return $out;
    }
}

if (!function_exists('seo_focused_course_profile')) {
    /**
     * @return array<string, mixed>|null
     */
    function seo_focused_course_profile(string $slug): ?array
    {
        $slug = trim($slug);
        $profiles = [
            'community-health' => [
                'kind' => 'irme_cert',
                'duration' => '6 months',
                'careers' => [
                    'Community health worker',
                    'Rural health support worker',
                    'Clinic assistant',
                    'NGO health project worker',
                    'Health awareness coordinator',
                    'Primary healthcare support roles',
                ],
            ],
            'maternal-child-health-nursing' => [
                'kind' => 'irme_cert',
                'duration' => '6 months',
                'careers' => [
                    'Mother and child health support worker',
                    'Clinic / maternity centre assistant',
                    'Health awareness worker',
                    'NGO maternal health program assistant',
                    'Rural healthcare assistant',
                ],
            ],
            'child-health-care' => [
                'kind' => 'irme_cert',
                'duration' => '6 months',
                'careers' => [
                    'Child care health assistant',
                    'Pediatric clinic support assistant',
                    'NGO child health project worker',
                    'School health support assistant',
                    'Community child health awareness worker',
                ],
            ],
            'dpharma' => [
                'kind' => 'pharmacy',
                'duration' => 'normally 2 years',
                'careers' => [
                    'Pharmacist opportunities subject to registration and applicable rules',
                    'Medical store / pharmacy support',
                    'Hospital pharmacy',
                    'Pharma distribution',
                    'Higher education in pharmacy',
                ],
            ],
            'bpharma' => [
                'kind' => 'pharmacy',
                'duration' => 'normally 4 years',
                'careers' => [
                    'Pharmacy graduate opportunities',
                    'Pharma industry',
                    'Hospital pharmacy',
                    'Clinical research',
                    'Drug regulatory / quality control roles',
                    'Higher studies such as M.Pharm',
                ],
            ],
        ];

        return $profiles[$slug] ?? null;
    }
}

if (!function_exists('seo_focused_h')) {
    function seo_focused_h(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('seo_focused_csp_public_title')) {
    function seo_focused_csp_public_title(string $courseDisplayName, string $stateName): string
    {
        if (!function_exists('seo_trunc_title')) {
            require_once __DIR__ . '/seo_course_state_templates.php';
        }
        $y = function_exists('seo_admission_year') ? seo_admission_year() : '2026';
        $base = trim($courseDisplayName) . ' Admission in ' . trim($stateName) . ' ' . $y
            . ' – Eligibility, Fees, Scope, Apply Online';

        return seo_trunc_title($base, 72);
    }
}

if (!function_exists('seo_focused_csp_public_meta')) {
    function seo_focused_csp_public_meta(string $courseDisplayName, string $stateName): string
    {
        if (!function_exists('seo_trunc_meta')) {
            require_once __DIR__ . '/seo_course_state_templates.php';
        }
        $base = 'Apply for ' . trim($courseDisplayName) . ' in ' . trim($stateName)
            . '. Check eligibility, duration, fees, online admission process, scope and career guidance. '
            . 'Contact IRME for admission support.';

        return seo_trunc_meta($base, 160);
    }
}

if (!function_exists('seo_focused_csp_public_h1')) {
    function seo_focused_csp_public_h1(string $courseDisplayName, string $stateName): string
    {
        $y = function_exists('seo_admission_year') ? seo_admission_year() : '2026';

        return trim($courseDisplayName) . ' Admission in ' . trim($stateName) . ' – ' . $y;
    }
}

if (!function_exists('seo_focused_city_public_title')) {
    function seo_focused_city_public_title(string $courseDisplayName, string $cityName, string $stateName): string
    {
        if (!function_exists('seo_trunc_title')) {
            require_once __DIR__ . '/seo_course_state_templates.php';
        }
        $y = function_exists('seo_admission_year') ? seo_admission_year() : '2026';
        $base = trim($courseDisplayName) . ' Admission in ' . trim($cityName) . ', ' . trim($stateName) . ' ' . $y
            . ' – Fees, Eligibility, Apply Online';

        return seo_trunc_title($base, 72);
    }
}

if (!function_exists('seo_focused_city_public_meta')) {
    function seo_focused_city_public_meta(string $courseDisplayName, string $cityName, string $stateName): string
    {
        if (!function_exists('seo_trunc_meta')) {
            require_once __DIR__ . '/seo_course_state_templates.php';
        }
        $base = 'Apply for ' . trim($courseDisplayName) . ' in ' . trim($cityName) . ', ' . trim($stateName)
            . '. Check eligibility, duration, fees, online admission process, scope and career guidance. '
            . 'Contact IRME for admission support.';

        return seo_trunc_meta($base, 160);
    }
}

if (!function_exists('seo_focused_city_public_h1')) {
    function seo_focused_city_public_h1(string $courseDisplayName, string $cityName, string $stateName): string
    {
        $y = function_exists('seo_admission_year') ? seo_admission_year() : '2026';

        return trim($courseDisplayName) . ' Admission in ' . trim($cityName) . ', ' . trim($stateName) . ' – ' . $y;
    }
}

if (!function_exists('seo_focused_city_public_intro')) {
    function seo_focused_city_public_intro(string $courseDisplayName, string $cityName, string $stateName): string
    {
        $y = function_exists('seo_admission_year') ? seo_admission_year() : '2026';

        return 'If you are exploring ' . trim($courseDisplayName) . ' admission ' . $y . ' around '
            . trim($cityName) . ', ' . trim($stateName) . ', this page summarizes eligibility, duration, fees guidance, '
            . 'online steps, and career pathways—with IRME admission support.';
    }
}

if (!function_exists('seo_focused_city_content_lead')) {
    /**
     * Ensures city name appears in HTML when reusing state-level copy (indexing + relevance).
     */
    function seo_focused_city_content_lead(string $courseSlug, string $courseDisplayName, string $cityName, string $stateName): string
    {
        if (!seo_is_focused_admission_course($courseSlug)) {
            return '';
        }
        $y = function_exists('seo_admission_year') ? seo_admission_year() : '2026';
        $dispEsc = htmlspecialchars(trim($courseDisplayName), ENT_QUOTES, 'UTF-8');
        $p = 'Students in ' . htmlspecialchars(trim($cityName), ENT_QUOTES, 'UTF-8') . ', '
            . htmlspecialchars(trim($stateName), ENT_QUOTES, 'UTF-8')
            . ' often start by confirming eligibility, documents, and timelines for <strong>' . $dispEsc . '</strong> admission '
            . htmlspecialchars($y, ENT_QUOTES, 'UTF-8')
            . ', then follow IRME’s online guidance steps.';

        return '<p>' . $p . '</p>';
    }
}

if (!function_exists('seo_focused_state_page_intro')) {
    function seo_focused_state_page_intro(string $courseSlug, string $stateName, string $courseDisplayName): string
    {
        $y = function_exists('seo_admission_year') ? seo_admission_year() : '2026';

        return 'This page explains ' . trim($courseDisplayName) . ' admission ' . $y . ' in ' . trim($stateName)
            . ': overview, duration, eligibility, online process, fees guidance, scope, and safe recognition wording—'
            . 'with IRME Institute support.';
    }
}

if (!function_exists('seo_focused_irme_cert_disclaimer_html')) {
    function seo_focused_irme_cert_disclaimer_html(): string
    {
        return '<p>These certificate programs are offered by IRME Institute and supported under the academic framework of '
            . 'All India Paramedical Council (IRME). The courses are designed for healthcare awareness, community health support, '
            . 'skill development, and primary healthcare assistance. They should not be presented as a replacement for '
            . 'statutory medical, nursing, or pharmacy degrees.</p>';
    }
}

if (!function_exists('seo_focused_pharmacy_disclaimer_html')) {
    function seo_focused_pharmacy_disclaimer_html(): string
    {
        return '<p>D.Pharm and B.Pharm admission guidance is provided for courses offered by recognized universities / '
            . 'institutions as per applicable UGC, PCI, and regulatory norms. Final approval, eligibility, registration, '
            . 'and professional rights depend on the concerned university, PCI, State Pharmacy Council, and applicable '
            . 'government rules.</p>'
            . '<p>Pharmacy graduates may dispense medicines and work in pharmacy practice subject to applicable Pharmacy '
            . 'Council registration and government rules.</p>';
    }
}

if (!function_exists('seo_focused_scope_list_html')) {
    function seo_focused_scope_list_html(array $items): string
    {
        $out = '<ul>';
        foreach ($items as $item) {
            $out .= '<li>' . seo_focused_h((string) $item) . '</li>';
        }

        return $out . '</ul>';
    }
}

if (!function_exists('seo_focused_core_sections_html')) {
    function seo_focused_core_sections_html(string $slug, string $courseDisplayName, ?string $stateName): string
    {
        $slug = trim($slug);
        $prof = seo_focused_course_profile($slug);
        if ($prof === null) {
            return '';
        }
        $kind = (string) ($prof['kind'] ?? 'irme_cert');
        $c = seo_focused_h(trim($courseDisplayName));
        $st = $stateName !== null && trim($stateName) !== ''
            ? ' in <strong>' . seo_focused_h(trim($stateName)) . '</strong>'
            : '';

        $dur = seo_focused_h((string) ($prof['duration'] ?? ''));
        $careers = $prof['careers'] ?? [];
        if (!is_array($careers)) {
            $careers = [];
        }

        $overview = '<section><h2>Course overview</h2>';
        if ($kind === 'irme_cert') {
            $overview .= '<p>If you want admission-focused clarity for <strong>' . $c . '</strong>' . $st . ', this program is structured as an '
                . 'IRME Institute certificate pathway with online application, document verification, learning support, and online examination. '
                . 'It suits candidates interested in community-facing healthcare support roles and structured skill development.</p>';
        } else {
            $overview .= '<p><strong>' . $c . '</strong> is a pharmacy program delivered through UGC / PCI approved universities or institutions. '
                . 'IRME provides admission guidance' . ($stateName ? ' for candidates' . $st : '') . ': eligibility checks, documentation support, '
                . 'counselling on options, and help to follow each university’s official process.</p>';
        }
        $overview .= '</section>';

        $duration = '<section><h2>Duration</h2><p>The course duration is <strong>' . $dur . '</strong>. ';
        if ($kind === 'irme_cert') {
            $duration .= 'Session planning follows IRME Institute norms for the certificate intake.</p></section>';
        } else {
            $duration .= 'Your institution’s official brochure defines the academic calendar, examinations, and practical training requirements.</p></section>';
        }

        $elig = '<section><h2>Eligibility</h2>';
        if ($kind === 'irme_cert') {
            $elig .= '<p>Candidates who have completed 10th or 12th (or equivalent), healthcare workers, clinic assistants, rural health workers, '
                . 'and NGO workers may apply, subject to IRME admission norms. Final eligibility is confirmed during document verification.</p>';
        } else {
            $elig .= '<p>Typically 10+2 with science subjects as per the concerned institution / university and PCI norms. '
                . 'Exact subject combinations, minimum marks, and age rules depend on the official admission brochure.</p>';
        }
        $elig .= '</section>';

        $mode = '<section><h2>Mode of admission</h2>';
        if ($kind === 'irme_cert') {
            $mode .= '<ul>'
                . '<li>Online application</li>'
                . '<li>Document verification</li>'
                . '<li>Online admission confirmation</li>'
                . '<li>Online learning support</li>'
                . '<li>Online examination</li>'
                . '<li>Certificate issuance by IRME Institute / All India Paramedical Council (IRME)</li>'
                . '</ul>';
        } else {
            $mode .= '<ul>'
                . '<li>Admission guidance through UGC / PCI approved universities or institutions</li>'
                . '<li>Eligibility verification</li>'
                . '<li>Documentation support</li>'
                . '<li>Admission counselling</li>'
                . '<li>University / institution process as applicable</li>'
                . '</ul>';
        }
        $mode .= '</section>';

        $fees = '<section><h2>Fees</h2><p><strong>Fees: Available on request.</strong> Please contact IRME admission support for current fee details.</p></section>';

        $scope = '<section><h2>Scope / career opportunities</h2>' . seo_focused_scope_list_html($careers);
        if ($kind === 'pharmacy') {
            $scope .= '<p>Career rights and registration depend on PCI, State Pharmacy Council rules, and employer requirements—verify on official sources.</p>';
        }
        $scope .= '</section>';

        $approval = '<section><h2>Approval / recognition</h2>';
        if ($kind === 'irme_cert') {
            $approval .= seo_focused_irme_cert_disclaimer_html();
        } else {
            $approval .= seo_focused_pharmacy_disclaimer_html();
        }
        $approval .= '</section>';

        $extras = '';
        if ($kind === 'irme_cert') {
            $extras .= seo_focused_irme_cert_syllabus_section_html($slug);
            $extras .= seo_focused_irme_cert_related_programmes_html($slug);
        }

        return $overview . $duration . $elig . $mode . $fees . $scope . $approval . $extras;
    }
}

if (!function_exists('seo_focused_national_page_html')) {
    function seo_focused_national_page_html(string $slug): string
    {
        if (!seo_is_focused_admission_course($slug)) {
            return '';
        }
        if (!function_exists('seo_course_display_name')) {
            require_once __DIR__ . '/seo_render.php';
        }
        $row = function_exists('seo_get_service_by_slug') ? seo_get_service_by_slug($slug) : null;
        $name = $row ? trim((string) ($row['course_name'] ?? '')) : '';
        $disp = seo_course_display_name($name, $slug);

        return seo_focused_core_sections_html($slug, $disp, null);
    }
}

if (!function_exists('seo_focused_state_page_html')) {
    function seo_focused_state_page_html(string $slug, string $stateName): string
    {
        if (!seo_is_focused_admission_course($slug)) {
            return '';
        }
        if (!function_exists('seo_course_display_name')) {
            require_once __DIR__ . '/seo_render.php';
        }
        $row = function_exists('seo_get_service_by_slug') ? seo_get_service_by_slug($slug) : null;
        $name = $row ? trim((string) ($row['course_name'] ?? '')) : '';
        $disp = seo_course_display_name($name, $slug);

        return seo_focused_core_sections_html($slug, $disp, $stateName);
    }
}

if (!function_exists('seo_focused_faq_entries')) {
    /**
     * @return list<array{question:string, answer:string}>
     */
    function seo_focused_faq_entries(string $slug, string $courseDisplayName, string $stateName): array
    {
        $slug = trim($slug);
        $c = trim($courseDisplayName);
        $prof = seo_focused_course_profile($slug);
        $dur = $prof ? (string) ($prof['duration'] ?? '') : '';
        $kind = seo_focused_course_kind($slug);
        $place = trim($stateName) !== '' ? trim($stateName) : 'India';

        $faqs = [
            [
                'question' => 'What is the duration of ' . $c . '?',
                'answer' => 'The typical duration communicated for this pathway is ' . $dur . '. Confirm the exact session plan on your admission letter and official instructions.',
            ],
            [
                'question' => 'What is the eligibility for ' . $c . '?',
                'answer' => $kind === 'pharmacy'
                    ? 'Most pharmacy admissions require 10+2 with science subjects as per the concerned university / institution and PCI norms. IRME helps you verify common requirements before you apply.'
                    : 'Many applicants include 10th / 12th pass candidates, healthcare-interested learners, working health workers, clinic assistants, rural health workers, and NGO workers—subject to IRME admission norms and document verification.',
            ],
            [
                'question' => 'Is ' . $c . ' available online?',
                'answer' => $kind === 'pharmacy'
                    ? 'IRME provides online admission guidance and counselling. The university / institution defines class delivery, examinations, and internships as per its approved mode.'
                    : 'IRME supports online application, document verification, admission confirmation, learning support, and online examination for this certificate pathway, as per IRME Institute process.',
            ],
            [
                'question' => 'What is the fee for ' . $c . '?',
                'answer' => 'Fees: Available on request. Please contact IRME admission support for current fee details for candidates in ' . $place . '.',
            ],
            [
                'question' => 'What is the scope after ' . $c . '?',
                'answer' => $kind === 'pharmacy'
                    ? 'Scope depends on your registration, institution credential, and applicable rules. Many graduates explore pharmacy practice support, hospital pharmacy, industry roles, higher education, and related pathways—without guaranteed outcomes.'
                    : 'Graduates often explore community-facing support roles aligned with the certificate, subject to local employer norms and your practical experience. This certificate is not a substitute for statutory medical, nursing, or pharmacy degrees.',
            ],
        ];

        if ($kind === 'pharmacy') {
            $label = $slug === 'dpharma' ? 'D.Pharm' : 'B.Pharm';
            $faqs[] = [
                'question' => 'Is ' . $label . ' approved?',
                'answer' => 'Admission guidance is provided for recognized universities / institutions as per applicable UGC, PCI and regulatory norms. Students should verify final approval and registration eligibility before admission.',
            ];
        }

        return $faqs;
    }
}
