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

include __DIR__ . '/include/head.php';     // <html><head> + opens <body>
include __DIR__ . '/include/header.php';   // top strip + logos row + centered menu

?>
<main id="main-content">

  <?php include __DIR__ . '/include/hero.php'; ?>

  <section class="section-pad">
    <?php include __DIR__ . '/include/cta-section.php'; ?>
  </section>

  <section class="section-pad bg-soft">
    <?php include __DIR__ . '/include/about-section.php'; ?>
  </section>

  <section class="section-pad">
    <?php include __DIR__ . '/include/courses-section.php'; ?>
  </section>
  <section class="section-pad bg-soft">
  <?php include __DIR__ . '/include/mbbs_abroad.php'; ?>
</section>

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
