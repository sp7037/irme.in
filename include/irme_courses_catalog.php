<?php
/**
 * Single source for the public /courses.php listing (and reuse elsewhere).
 *
 * @return list<array{
 *   name: string,
 *   run: 'University'|'IRME',
 *   duration: string,
 *   eligibility: string,
 *   blurb: string,
 *   href: string,
 *   new?: bool
 * }>
 */
function irme_courses_catalog(): array
{
    global $BASE_URL;
    if (!isset($BASE_URL)) {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
        $BASE_URL = $isLocal ? '/irme.in' : '';
    }
    $bu = rtrim((string) $BASE_URL, '/');

    require_once __DIR__ . '/irme_focused_admission_course_links.php';

    return [
        [
            'name' => 'Bachelor of Naturopathy & Yogic Sciences (BNYS)',
            'run' => 'University',
            'duration' => '4.5 years',
            'eligibility' => '12th with PCB',
            'blurb' => 'Degree in naturopathy and yoga with clinical training.',
            'href' => $bu . '/bnys.php',
        ],
        [
            'name' => 'Diploma in Yoga / BNYS stream (DBYS)',
            'run' => 'University',
            'duration' => 'As per university',
            'eligibility' => '10th / 12th (intake-specific)',
            'blurb' => 'University-affiliated diploma; intake and campus via partner university.',
            'href' => $bu . '/bnys.php',
        ],
        [
            'name' => 'Bachelor of Physiotherapy (BPT)',
            'run' => 'University',
            'duration' => '4.5 years',
            'eligibility' => '12th with PCB',
            'blurb' => 'Undergraduate physiotherapy with clinical exposure.',
            'href' => $bu . '/bpt.php',
        ],
        [
            'name' => 'Doctor of Physiotherapy (DPT)',
            'run' => 'University',
            'duration' => '3 years (post-BPT) / as per norms',
            'eligibility' => 'BPT completed or 12th Science (per intake)',
            'blurb' => 'Clinical doctorate — governed by affiliating university.',
            'href' => $bu . '/enquiry.php',
        ],
        [
            'name' => 'D.Pharm (Diploma in Pharmacy)',
            'run' => 'University',
            'duration' => '2 years',
            'eligibility' => '12th with PCB / PCM',
            'blurb' => 'PCI-regulated diploma; admission guidance for recognised colleges.',
            'href' => irme_focused_course_hub_href('dpharma'),
        ],
        [
            'name' => 'B.Pharm (Bachelor of Pharmacy)',
            'run' => 'University',
            'duration' => '4 years',
            'eligibility' => '12th with PCB / PCM',
            'blurb' => 'Undergraduate pharmacy degree under university / PCI norms.',
            'href' => irme_focused_course_hub_href('bpharma'),
        ],
        [
            'name' => 'Diploma in Naturopathy & Yoga (DNYS)',
            'run' => 'University',
            'duration' => '2 years',
            'eligibility' => '12th',
            'blurb' => 'Diploma in naturopathy and yogic sciences.',
            'href' => $bu . '/dnys.php',
        ],
        [
            'name' => 'Primary Health Care (CMS ED)',
            'run' => 'IRME',
            'duration' => '1.5 years (3 semesters)',
            'eligibility' => '10+2 with PCB',
            'blurb' => 'Primary care and essential-drug awareness for community health roles.',
            'href' => $bu . '/cms_ed.php',
        ],
        [
            'name' => 'Community Health Certificate (CCH)',
            'run' => 'IRME',
            'duration' => '6 months',
            'eligibility' => 'As per programme intake',
            'blurb' => 'Certificate in community health — national overview & state links.',
            'href' => irme_focused_course_hub_href('community-health'),
        ],
        [
            'name' => 'Maternal & Child Health Nursing (MCCHN)',
            'run' => 'IRME',
            'duration' => '6 months',
            'eligibility' => 'As per programme intake',
            'blurb' => 'Certificate pathway with online support and exam guidance.',
            'href' => irme_focused_course_hub_href('maternal-child-health-nursing'),
        ],
        [
            'name' => 'Child / Pediatric Health Care',
            'run' => 'IRME',
            'duration' => '6 months',
            'eligibility' => 'As per programme intake',
            'blurb' => 'Pediatric health certificate — admission and exam structure.',
            'href' => irme_focused_course_hub_href('child-health-care'),
        ],
        [
            'name' => 'Bachelor of Ayurvedic Medicine (BAMS)',
            'run' => 'IRME',
            'duration' => '4 years',
            'eligibility' => '10+2 with PCB',
            'blurb' => 'Ayurveda systems training and clinical foundations.',
            'href' => $bu . '/bams.php',
        ],
        [
            'name' => 'Bachelor of Electropathy Medicine (BEMS)',
            'run' => 'IRME',
            'duration' => '4 years',
            'eligibility' => '10+2 with PCB',
            'blurb' => 'Electropathy medicine — programme overview and eligibility.',
            'href' => $bu . '/bems.php',
        ],
        [
            'name' => 'Diploma in Cupping Therapy',
            'run' => 'IRME',
            'duration' => '1 year',
            'eligibility' => '10th',
            'blurb' => 'Hijama / cupping therapy skills and safe practice.',
            'href' => $bu . '/cupping_therapy.php',
        ],
        [
            'name' => 'Diploma in First Aid Specialist',
            'run' => 'IRME',
            'duration' => '1 year',
            'eligibility' => '10th',
            'blurb' => 'First response, CPR, and community safety skills.',
            'href' => $bu . '/first-aid.php',
        ],
        [
            'name' => 'Emergency Medical Technician (EMT)',
            'run' => 'IRME',
            'duration' => '6 months – 1 year',
            'eligibility' => '12th with Science (PCB)',
            'blurb' => 'Ambulance and emergency care certification.',
            'href' => $bu . '/emt.php',
        ],
        [
            'name' => 'SMT (Short medical / skill training)',
            'run' => 'IRME',
            'duration' => '6 months',
            'eligibility' => '10th / 12th',
            'blurb' => 'Focused skill programme — batch details on enquiry.',
            'href' => $bu . '/enquiry.php',
        ],
        [
            'name' => 'Certificate in Telemedicine Assistant',
            'run' => 'IRME',
            'duration' => '3 months',
            'eligibility' => 'Healthcare background / as per batch',
            'blurb' => 'Digital health, remote care workflows, and centre setup basics.',
            'href' => $bu . '/telemedicine.php',
            'new' => true,
        ],
    ];
}
