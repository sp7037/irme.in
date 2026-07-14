<?php
if (!isset($BASE_URL)) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $BASE_URL = (stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false)
        ? '/irme.in'
        : '';
}
$heroPoster = $BASE_URL . '/images/hero/telemedicine-poster.webp';
$heroWebm = is_file(dirname(__DIR__) . '/videos/hero/telemedicine.webm') ? $BASE_URL . '/videos/hero/telemedicine.webm' : '';
$heroMp4 = $BASE_URL . '/videos/hero/telemedicine.mp4';
?>

<section id="hero" class="gov-hero" role="banner" aria-label="IRME Institute hero banner">
  <!-- LCP: full-bleed poster image (discoverable immediately; video loads later) -->
  <div class="gov-hero-bg" aria-hidden="true">
    <img
      class="gov-hero-lcp"
      src="<?= htmlspecialchars($heroPoster, ENT_QUOTES, 'UTF-8') ?>"
      alt=""
      width="1200"
      height="801"
      fetchpriority="high"
      decoding="sync"
      sizes="100vw"
    >
    <video
      class="gov-hero-video"
      muted
      playsinline
      loop
      preload="none"
      poster="<?= htmlspecialchars($heroPoster, ENT_QUOTES, 'UTF-8') ?>"
      data-fallback-poster="<?= htmlspecialchars($heroPoster, ENT_QUOTES, 'UTF-8') ?>"
      data-src-webm="<?= htmlspecialchars($heroWebm, ENT_QUOTES, 'UTF-8') ?>"
      data-src-mp4="<?= htmlspecialchars($heroMp4, ENT_QUOTES, 'UTF-8') ?>"
      aria-hidden="true"
    ></video>
  </div>

  <!-- Overlay -->
  <div class="gov-hero-overlay">
    <div class="container">
      <div class="gov-hero-card">
        <div class="gov-hero-logo">
  <img
    src="<?= $BASE_URL ?>/images/logos/Inspire-methods-logo.webp"
    alt="INSPIRE Methods Logo"
    width="200"
    height="200"
    loading="eager"
  >
</div>

        <div class="gov-hero-kicker">IRME INSTITUTE | Admissions 2026</div>

        <h1 class="gov-hero-title">
          Primary Health Care &amp; Telemedicine
        </h1>

        <p class="gov-hero-subtitle">
          Practice-oriented training for rural healthcare, telemedicine readiness, and community impact.
        </p>

        <div class="gov-hero-trust" aria-label="IRME Institute strengths">
          <span>State-wise enquiry support</span>
          <span>Certificate verification</span>
          <span>Online and center guidance</span>
        </div>

        <div class="gov-hero-programs">
          <span class="tag">CMS ED</span>
          <span class="tag">BNYS</span>
          <span class="tag">BPT</span>
          <span class="tag">EMT</span>
        </div>

        <div class="gov-hero-actions">
          <a href="#courses-section" class="gov-btn gov-btn-primary">Explore Courses</a>
          <a href="<?= $BASE_URL; ?>/enquiry.php" class="gov-btn gov-btn-outline">Enquiry</a>
          <?php require_once __DIR__ . '/irme_contact.php'; ?>
          <a href="<?= htmlspecialchars(irme_main_whatsapp_url(), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="gov-btn gov-btn-link" onclick="typeof trackWhatsAppClick === 'function' && trackWhatsAppClick('hero_whatsapp')">
            WhatsApp Counsellor
          </a>
        </div>
      </div>
    </div>
  </div>
</section>
