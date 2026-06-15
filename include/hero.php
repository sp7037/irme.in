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

  <div class="gov-hero-overlay">
    <div class="container gov-hero-inner">
      <div class="gov-hero-copy">
        <div class="gov-hero-kicker">IRME Institute | Admissions 2026</div>
        <h1 class="gov-hero-title"><span>Primary Health Care</span><span>&amp; Telemedicine</span></h1>
        <p class="gov-hero-subtitle">
          Build practical healthcare skills with guided admissions, certificate verification, and telemedicine-ready learning support for Indian students.
        </p>
        <div class="gov-hero-actions">
          <a href="<?= $BASE_URL; ?>/enquiry.php" class="gov-btn gov-btn-primary">Start Enquiry</a>
          <?php require_once __DIR__ . '/irme_contact.php'; ?>
          <a href="<?= htmlspecialchars(irme_whatsapp_counselling_url(), ENT_QUOTES, 'UTF-8') ?>" class="gov-btn gov-btn-outline" onclick="typeof trackWhatsAppClick === 'function' && trackWhatsAppClick('hero_whatsapp')">WhatsApp Counselling</a>
        </div>
        <div class="gov-hero-programs" aria-label="Popular IRME programmes">
          <span class="tag">CMS ED</span>
          <span class="tag">Telemedicine</span>
          <span class="tag">BPT</span>
          <span class="tag">EMT</span>
        </div>
      </div>
      <div class="gov-hero-trust-panel" aria-label="IRME admissions support">
        <div>
          <strong>2026</strong>
          <span>Admission guidance</span>
        </div>
        <div>
          <strong>Pan-India</strong>
          <span>State-wise support</span>
        </div>
        <div>
          <strong>Online</strong>
          <span>Telemedicine readiness</span>
        </div>
      </div>
    </div>
  </div>
</section>
