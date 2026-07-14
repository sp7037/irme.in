<?php
/**
 * Featured-snippet summary + FAQ accordion + FAQPage JSON-LD for static course pages.
 * Call irme_render_course_faq('bems'|'cms_ed'|'dnys'|'bams') once per page.
 */

if (!function_exists('irme_render_course_faq')) {
    function irme_render_course_faq(string $courseId): void
    {
        $courses = [
            'bems' => [
                'heading' => 'BEMS (Bachelor of Electropathy) — Frequently Asked Questions',
                'snippet' => 'BEMS admission 2026 typically requires 12th pass with Science (PCB). Course duration is three years at IRME as described on this page. Fees vary by intake and support options—contact IRME for current fee guidance. Students can apply with documentation and counselling support from IRME.',
                'faqs' => [
                    [
                        'q' => 'What is the eligibility for BEMS (Bachelor of Electropathy) admission 2026?',
                        'a' => 'BEMS admission eligibility for 2026 generally requires completion of 12th Grade with Science (Biology, Physics, and Chemistry). In 2026, students must meet this academic minimum before admission. IRME helps you confirm eligibility, required documents, and intake timelines so you can plan fees and enrollment without confusion.',
                    ],
                    [
                        'q' => 'What are the fees for the BEMS course in India?',
                        'a' => 'BEMS course fees in India vary by institution, intake, and payment plan. IRME offers affordable fee structures with installment options where applicable, plus scholarship information for eligible students. For current fee details and seat-linked offers, use enquiry or WhatsApp so we can share guidance for your profile.',
                    ],
                    [
                        'q' => 'What is the duration of the BEMS (Bachelor of Electropathy) course?',
                        'a' => 'The BEMS programme duration described on this page is three years, combining theory and practical training in electropathy. Duration may align with your semester plan and clinical exposure. Ask IRME for the latest session calendar, exam pattern, and how duration maps to certification steps.',
                    ],
                    [
                        'q' => 'What career scope is available after BEMS (Bachelor of Electropathy)?',
                        'a' => 'After BEMS, career scope includes electropathy practice, wellness consultation, and allied roles in holistic healthcare settings. Demand for natural-medicine skills is growing across India in clinics and community work. IRME can discuss realistic career pathways, referrals, and self-employment options after you complete admission.',
                    ],
                    [
                        'q' => 'Is BEMS valid or recognised in India?',
                        'a' => 'Electropathy operates under a mixed regulatory landscape; many practitioners train and work under judicial precedents cited on this site. Recognition depends on institution, credential, and state context—not a single national MBBS-style pathway. IRME explains what your certificate means practically and how to stay compliant while you build practice.',
                    ],
                    [
                        'q' => 'How can I apply for BEMS admission 2026?',
                        'a' => 'Apply for BEMS admission 2026 by submitting IRME’s enquiry form, requesting a callback, or messaging on WhatsApp with “BEMS admission 2026.” We verify eligibility, fees, and documents, then guide you through the next steps before deadlines. Early contact helps secure documentation and seat-related guidance.',
                    ],
                ],
            ],
            'cms_ed' => [
                'heading' => 'CMS ED (Primary Health Care) — Frequently Asked Questions',
                'snippet' => 'CMS ED admission 2026 typically requires 10th pass with science subjects. Duration is about one year and six months (three semesters) as stated on this page. Fees are kept affordable with installment options. Students can apply online with IRME for eligibility checks and admission guidance.',
                'faqs' => [
                    [
                        'q' => 'What is the eligibility for CMS ED (Primary Health Care) admission 2026?',
                        'a' => 'CMS ED admission eligibility for 2026 usually requires 10th pass with science subjects, suited for rural healthcare and community roles. In 2026, students must meet this baseline before admission. IRME confirms eligibility, documentation, and fit for WHO-aligned primary care training before you finalize fees.',
                    ],
                    [
                        'q' => 'What are the fees for the CMS ED course in India?',
                        'a' => 'CMS ED fees in India depend on intake, instalment plan, and any discounts for experienced workers. IRME publishes affordable options with transparent guidance on what is included. For exact fee quotes and payment schedules, enquire now—fees should be confirmed in writing for your admission cycle.',
                    ],
                    [
                        'q' => 'What is the duration of the CMS ED course?',
                        'a' => 'CMS ED duration is about one year and six months across three semesters, with blended online assignments and practical training as described on this page. Duration may include a fast-track path for eligible candidates. Ask IRME for the latest timetable, exams, and how duration maps to your certificate.',
                    ],
                    [
                        'q' => 'What career scope is available after CMS ED (Primary Health Care)?',
                        'a' => 'After CMS ED, career scope spans rural primary care support, community health work, and allied paramedical roles aligned with essential-medicine practice. Demand remains strong where doctors are scarce. IRME explains realistic placement ideas, licensing context, and how admission choices affect your career path.',
                    ],
                    [
                        'q' => 'Is CMS ED valid or recognised in India?',
                        'a' => 'CMS ED credentials are used widely in rural healthcare training pathways; validity depends on council registration, institution, and how you practise within scope. IRME clarifies what your diploma enables in practice and how membership or licensing steps apply—so you avoid guesswork before admission.',
                    ],
                    [
                        'q' => 'How can I apply for CMS ED admission 2026?',
                        'a' => 'Apply for CMS ED admission 2026 via IRME enquiry, WhatsApp with “CMS ED admission 2026,” or the apply flow linked from this site. We check eligibility, fees, and documents, then guide deadlines and next steps. Early application helps secure counselling and seat-related information.',
                    ],
                ],
            ],
            'dnys' => [
                'heading' => 'DNYS (Naturopathy & Yogic Sciences) — Frequently Asked Questions',
                'snippet' => 'DNYS admission 2026 generally requires 10th pass for entry-level intake. Course duration is one year with theory and practical training. Fees are affordable with installment options in India. Students can apply through IRME for eligibility review and full admission support.',
                'faqs' => [
                    [
                        'q' => 'What is the eligibility for DNYS (Naturopathy & Yogic Sciences) admission 2026?',
                        'a' => 'DNYS admission eligibility for 2026 typically requires a minimum of 10th pass, ideal for learners pursuing natural healing and yoga careers. In 2026, students must meet this academic floor before admission. IRME verifies eligibility, documentation, and programme fit alongside fees planning.',
                    ],
                    [
                        'q' => 'What are the fees for the DNYS course in India?',
                        'a' => 'DNYS course fees in India vary by centre, scholarships, and installment plans for economically weaker sections. IRME outlines affordable options and what is covered in the fee. For a current fee breakdown and payment timing, enquire—fees should always be confirmed for your specific intake year.',
                    ],
                    [
                        'q' => 'What is the duration of the DNYS course?',
                        'a' => 'DNYS duration is one year with theory and practical components in naturopathy and yogic sciences as described on this page. Duration includes hands-on exposure to therapies and lifestyle guidance. Ask IRME for session dates, assessments, and how duration links to certification milestones.',
                    ],
                    [
                        'q' => 'What career scope is available after DNYS (Naturopathy & Yogic Sciences)?',
                        'a' => 'After DNYS, career scope includes naturopathy practice, yoga therapy, wellness coaching, and clinic or retreat roles across India. AYUSH-led demand supports employability when skills are strong. IRME discusses admission choices that align with your city, state, and self-employment goals after training.',
                    ],
                    [
                        'q' => 'Is DNYS valid or recognised in India?',
                        'a' => 'DNYS recognition depends on the awarding body, state rules, and whether you register with relevant wellness or professional networks. Many graduates work in AYUSH-aligned wellness markets. IRME explains how your credential fits common hiring expectations and what to verify before paying fees.',
                    ],
                    [
                        'q' => 'How can I apply for DNYS admission 2026?',
                        'a' => 'Apply for DNYS admission 2026 through IRME’s enquiry form or WhatsApp message stating “DNYS admission 2026.” We review eligibility, fees, and documents, then share deadlines and next steps. Early contact secures counselling slots and reduces last-minute documentation stress.',
                    ],
                ],
            ],
            'bams' => [
                'heading' => 'BAMS (Bachelor of Alternative Medicine) — Frequently Asked Questions',
                'snippet' => 'BAMS admission 2026 typically requires 12th Science (PCB). Course duration is three years as described on this page. Fees in India vary by institution and plan—IRME provides guidance. Students can apply with IRME for eligibility checks, documentation help, and admission support.',
                'faqs' => [
                    [
                        'q' => 'What is the eligibility for BAMS (Bachelor of Alternative Medicine) admission 2026?',
                        'a' => 'BAMS admission eligibility for 2026 generally requires 12th Grade with Science (Biology, Physics, and Chemistry). In 2026, students must satisfy this academic requirement before admission. IRME helps validate eligibility, subject combinations, and paperwork so fees and enrollment align with your timeline.',
                    ],
                    [
                        'q' => 'What are the fees for the BAMS course in India?',
                        'a' => 'BAMS course fees in India vary widely by college, state, instalment policy, and scholarship eligibility. IRME shares transparent guidance on fee components and what to budget beyond tuition. For a personalised fee outline, enquire—always confirm fees in writing for your admission cycle.',
                    ],
                    [
                        'q' => 'What is the duration of the BAMS (Bachelor of Alternative Medicine) course?',
                        'a' => 'The BAMS programme duration on this page is three years, including theory and hands-on training across traditional pathies. Duration may include internships or community exposure depending on schedule. Ask IRME for the latest academic calendar and how duration maps to certification.',
                    ],
                    [
                        'q' => 'What career scope is available after BAMS (Bachelor of Alternative Medicine)?',
                        'a' => 'After BAMS, career scope spans alternative medicine practice, wellness centres, consultancy, and education roles where multi-pathy knowledge is valued. India’s integrative health demand supports graduates who communicate clearly. IRME links admission choices to realistic job and self-employment pathways after course completion.',
                    ],
                    [
                        'q' => 'Is BAMS valid or recognised in India?',
                        'a' => 'BAMS here refers to Bachelor of Alternative Medicine as offered by IRME’s pathway—not the Ayurveda MBBS-style BAMS under NMC. Validity depends on institution, credential, and practice scope in your state. IRME clarifies recognition context and legal references on this site before you commit fees.',
                    ],
                    [
                        'q' => 'How can I apply for BAMS admission 2026?',
                        'a' => 'Apply for BAMS admission 2026 via enquiry, WhatsApp with “BAMS admission 2026,” or the apply link from IRME. We confirm eligibility, fees, and documents, then guide deadlines and counselling. Early application improves seat planning and documentation readiness before intake closes.',
                    ],
                ],
            ],
        ];

        if (!isset($courses[$courseId])) {
            return;
        }

        $cfg = $courses[$courseId];
        $faqId = 'irmeCourseFaq' . preg_replace('/[^a-z0-9]/i', '', $courseId);

        $mainEntity = [];
        foreach ($cfg['faqs'] as $item) {
            $mainEntity[] = [
                '@type' => 'Question',
                'name' => $item['q'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $item['a'],
                ],
            ];
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $mainEntity,
        ];

        ?>
<section class="section-spacing py-4 py-md-5 border-top" id="course-faq" aria-labelledby="<?= htmlspecialchars($faqId, ENT_QUOTES, 'UTF-8'); ?>-heading">
    <div class="container" style="max-width: 920px;">
        <h2 id="<?= htmlspecialchars($faqId, ENT_QUOTES, 'UTF-8'); ?>-heading" class="h4 mb-3"><?= htmlspecialchars($cfg['heading'], ENT_QUOTES, 'UTF-8'); ?></h2>

        <div class="alert alert-light border mb-4" role="note">
            <p class="mb-0 small"><?= htmlspecialchars($cfg['snippet'], ENT_QUOTES, 'UTF-8'); ?></p>
        </div>

        <div class="accordion" id="<?= htmlspecialchars($faqId, ENT_QUOTES, 'UTF-8'); ?>">
            <?php foreach ($cfg['faqs'] as $idx => $item) : ?>
                <?php
                $collapseId = $faqId . 'C' . $idx;
                $isFirst = ($idx === 0);
                ?>
            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button<?= $isFirst ? '' : ' collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#<?= htmlspecialchars($collapseId, ENT_QUOTES, 'UTF-8'); ?>" aria-expanded="<?= $isFirst ? 'true' : 'false' ?>" aria-controls="<?= htmlspecialchars($collapseId, ENT_QUOTES, 'UTF-8'); ?>">
                        <?= htmlspecialchars($item['q'], ENT_QUOTES, 'UTF-8'); ?>
                    </button>
                </h3>
                <div id="<?= htmlspecialchars($collapseId, ENT_QUOTES, 'UTF-8'); ?>" class="accordion-collapse collapse<?= $isFirst ? ' show' : '' ?>" data-bs-parent="#<?= htmlspecialchars($faqId, ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="accordion-body small text-muted">
                        <?= htmlspecialchars($item['a'], ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
        <?php
    }
}
