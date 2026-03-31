<?php
if (!isset($BASE_URL)) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $BASE_URL = (stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false)
        ? '/irme.in'
        : '';
}
?>

<section id="hero" class="gov-hero" role="banner" aria-label="IRME Institute hero banner">
  <!-- Background video -->
  <div class="gov-hero-bg" aria-hidden="true">
    <video
      class="gov-hero-video"
      muted
      playsinline
      autoplay
      loop
      preload="metadata"
      poster="<?= $BASE_URL ?>/images/hero/telemedicine-poster.jpg"
      data-fallback-poster="<?= $BASE_URL ?>/images/hero/telemedicine-poster.jpg"
    >
      <source src="<?= $BASE_URL ?>/videos/hero/telemedicine.webm" type="video/webm">
      <source src="<?= $BASE_URL ?>/videos/hero/telemedicine.mp4" type="video/mp4">
    </video>
  </div>

  <!-- Overlay -->
  <div class="gov-hero-overlay">
    <div class="container">
      <div class="gov-hero-card">
        <div class="gov-hero-logo">
  <img
    src="<?= $BASE_URL ?>/images/logos/Inspire-methods-logo.png"
    alt="INSPIRE Methods Logo"
    width="200"
    height="80"
    loading="eager"
  >
</div>

        <div class="gov-hero-kicker">IRME INSTITUTE</div>

        <h1 class="gov-hero-title">
          Primary Health Care &amp; Telemedicine
        </h1>

        <p class="gov-hero-subtitle">
          Practice-oriented training for rural healthcare, telemedicine readiness, and community impact.
        </p>

        <div class="gov-hero-programs">
          <span class="tag">CMS ED</span>
          <span class="tag">BNYS</span>
          <span class="tag">BPT</span>
          <span class="tag">EMT</span>
        </div>

        <div class="gov-hero-actions">
          <a href="#courses-section" class="gov-btn gov-btn-primary">Explore Courses</a>
          <a href="<?= $BASE_URL; ?>/admissions.php" class="gov-btn gov-btn-outline">Apply Now</a>
          <a href="https://wa.me/917982762202" target="_blank" rel="noopener" class="gov-btn gov-btn-link">
            WhatsApp Counsellor
          </a>
        </div>
      </div>
    </div>
  </div>
</section>
