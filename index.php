<?php
// index.php

$host = $_SERVER['HTTP_HOST'] ?? '';
$isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
if ($isLocal) {
  header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
  header('Pragma: no-cache');
  header('Expires: 0');
}

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

$pageTitle       = "IRME Institute - Primary Health Care & Telemedicine Education";
$pageDescription = "IRME Institute offers practical courses like CMS ED, BNYS, and Telemedicine for rural and semi-urban healthcare professionals.";
$pageKeywords    = "IRME Institute, primary health care, CMS ED, BNYS, telemedicine course, paramedical institute, rural healthcare, health education India";
$pageImage       = "/images/hero/IRME-Clinic-Hero.webp";
$pageImageAlt    = "Indian woman doctor consulting a patient at IRME Institute for primary health care and telemedicine admissions";

/** Homepage only: hint LCP hero poster in &lt;head&gt; for early fetch */
$preloadHeroLcpImage = true;

$homeImageSchema = [
  '@context' => 'https://schema.org',
  '@type' => 'ImageGallery',
  'name' => 'IRME Institute homepage images',
  'url' => 'https://irme.in/',
  'image' => [
    [
      '@type' => 'ImageObject',
      'contentUrl' => 'https://irme.in/images/hero/IRME-Clinic-Hero.webp',
      'name' => 'IRME Institute clinic consultation',
      'description' => 'Indian woman doctor consulting a patient at IRME Institute for primary health care and telemedicine admissions.',
      'caption' => 'IRME Institute primary health care and telemedicine clinic consultation',
    ],
    [
      '@type' => 'ImageObject',
      'contentUrl' => 'https://irme.in/images/home/trust-counsellor.webp',
      'name' => 'IRME admissions counsellor',
      'description' => 'Indian woman admissions counsellor in a white coat at IRME Institute.',
      'caption' => 'IRME admissions counsellor for course, eligibility and document guidance',
    ],
    [
      '@type' => 'ImageObject',
      'contentUrl' => 'https://irme.in/images/home/trust-trainer.webp',
      'name' => 'IRME clinical trainer',
      'description' => 'Indian woman clinical trainer wearing a white coat and stethoscope at IRME Institute.',
      'caption' => 'IRME clinical trainer for practical primary-care and skill teaching',
    ],
    [
      '@type' => 'ImageObject',
      'contentUrl' => 'https://irme.in/images/home/trust-faculty.webp',
      'name' => 'IRME programme faculty',
      'description' => 'Indian woman programme faculty doctor holding a clipboard at IRME Institute.',
      'caption' => 'IRME programme faculty for classroom and clinic-oriented learning',
    ],
    [
      '@type' => 'ImageObject',
      'contentUrl' => 'https://irme.in/images/home/trust-graduate.webp',
      'name' => 'IRME graduate pathway',
      'description' => 'Woman and man healthcare graduates in white coats holding certificates after IRME training and verification support.',
      'caption' => 'IRME graduate pathway support after training and verification',
    ],
    [
      '@type' => 'ImageObject',
      'contentUrl' => 'https://irme.in/images/home/trust-counsellor.webp',
      'name' => 'IRME admission counselling',
      'description' => 'Indian woman admissions counsellor in a white coat ready to guide IRME applicants on course enquiry.',
      'caption' => 'IRME admission counselling for 2026 healthcare programmes',
    ],
    [
      '@type' => 'ImageObject',
      'contentUrl' => 'https://irme.in/images/home/course-cms-ed.webp',
      'name' => 'CMS ED primary health care course',
      'description' => 'Woman primary-care clinician in a white coat counselling a male patient for CMS ED training.',
      'caption' => 'Primary Health Care (CMS ED) at IRME Institute',
    ],
    [
      '@type' => 'ImageObject',
      'contentUrl' => 'https://irme.in/images/home/course-bnys.webp',
      'name' => 'BNYS naturopathy and yogic sciences course',
      'description' => 'Woman naturopathy practitioner in a white coat counselling a patient for BNYS training.',
      'caption' => 'Bachelor of Naturopathy (BNYS) at IRME Institute',
    ],
    [
      '@type' => 'ImageObject',
      'contentUrl' => 'https://irme.in/images/home/course-dnys.webp',
      'name' => 'DNYS naturopathy and yogic sciences course',
      'description' => 'Woman yoga and naturopathy practitioner in a white coat with namaste greeting for DNYS training.',
      'caption' => 'Diploma in Naturopathy (DNYS) at IRME Institute',
    ],
    [
      '@type' => 'ImageObject',
      'contentUrl' => 'https://irme.in/images/home/course-bpt.webp',
      'name' => 'BPT physiotherapy course',
      'description' => 'Woman physiotherapist assisting an older male patient with arm movement during BPT training.',
      'caption' => 'Bachelor of Physiotherapy (BPT) at IRME Institute',
    ],
    [
      '@type' => 'ImageObject',
      'contentUrl' => 'https://irme.in/images/home/course-cupping.webp',
      'name' => 'Cupping therapy course',
      'description' => 'Woman cupping therapist in a white vest demonstrating therapy cups to a male trainee.',
      'caption' => 'Diploma in Cupping Therapy at IRME Institute',
    ],
    [
      '@type' => 'ImageObject',
      'contentUrl' => 'https://irme.in/images/home/course-first-aid.webp',
      'name' => 'First aid course',
      'description' => 'Woman first-aid trainer wrapping a bandage on a man\'s forearm beside a first-aid kit.',
      'caption' => 'Diploma in First Aid at IRME Institute',
    ],
    [
      '@type' => 'ImageObject',
      'contentUrl' => 'https://irme.in/images/home/course-emt.webp',
      'name' => 'EMT emergency medical technician course',
      'description' => 'Woman emergency medical technician with a stethoscope holding a medical bag beside an ambulance.',
      'caption' => 'Emergency Medical Technician (EMT) at IRME Institute',
    ],
    [
      '@type' => 'ImageObject',
      'contentUrl' => 'https://irme.in/images/home/about-consult.webp',
      'name' => 'IRME healthcare training',
      'description' => 'Women healthcare trainees practising with a simulation mannequin at IRME Institute.',
      'caption' => 'IRME primary health care training for rural healthcare education in India',
    ],
  ],
];
$extraHeadTags = '<script type="application/ld+json">' . json_encode($homeImageSchema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '</script>';

/** Inline SVG icons in header/footer/sections — skip full Font Awesome CSS on homepage */
$irmeLoadFontAwesome = false;

/** Homepage: skip full Bootstrap CSS — use css/home-bootstrap-lite.css instead */
$irmeLoadBootstrap = false;

/** Homepage: skip Google Fonts — system stack via css/home-typography.css (see include/head.php) */
$irmeLoadGoogleFonts = false;

include __DIR__ . '/include/head.php';     // <html><head> + opens <body>
include __DIR__ . '/include/header.php';   // top strip + logos row + centered menu

?>
<main id="main-content">

  <?php include __DIR__ . '/include/hero.php'; ?>

  <?php include __DIR__ . '/include/home-trust-strip.php'; ?>

  <section class="section-pad section-pad-cta">
    <?php include __DIR__ . '/include/cta-section.php'; ?>
  </section>

  <section class="section-pad bg-soft">
    <?php include __DIR__ . '/include/about-section.php'; ?>
  </section>

  <section class="section-pad">
    <?php include __DIR__ . '/include/courses-section.php'; ?>
  </section>
  <?php include __DIR__ . '/include/home-popular-courses-2026.php'; ?>
  <?php include __DIR__ . '/include/mbbs-abroad-home-section.php'; ?>

  <section class="section-pad">
    <?php include __DIR__ . '/include/approvals-affiliations.php'; ?>
  </section>

  <section class="section-pad bg-soft">
    <?php include __DIR__ . '/include/telemedicine-section.php'; ?>
  </section>

  <section class="section-pad">
    <?php include __DIR__ . '/include/youtube-videos.php'; ?>
  </section>

</main>

<?php include __DIR__ . '/include/footer.php'; ?>
<?php include __DIR__ . '/include/foot.php'; // JS end-of-body ?>
