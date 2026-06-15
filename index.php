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

/** Homepage only: hint LCP hero poster in &lt;head&gt; for early fetch */
$preloadHeroLcpImage = true;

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
