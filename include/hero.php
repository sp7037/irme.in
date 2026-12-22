<?php
if (!isset($BASE_URL)) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $BASE_URL = (stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false)
        ? '/irme.in'
        : '';
}
$heroPosterFile = dirname(__DIR__) . '/images/hero/IRME-Clinic-Hero.webp';
$heroPosterVer = is_file($heroPosterFile) ? (string) filemtime($heroPosterFile) : '1';
$heroPoster = $BASE_URL . '/images/hero/IRME-Clinic-Hero.webp?v=' . $heroPosterVer;
?>

<section id="hero" class="gov-hero gov-hero-poster-only" role="banner" aria-label="IRME Institute hero banner">
  <!-- LCP: full-bleed poster image. Video is paused until a generated clip is ready. -->
  <div class="gov-hero-bg">
    <img
      class="gov-hero-lcp"
      src="<?= htmlspecialchars($heroPoster, ENT_QUOTES, 'UTF-8') ?>"
      alt="Indian woman doctor in a white coat and stethoscope consulting a patient at IRME Institute"
      title="IRME Institute primary health care and telemedicine clinic consultation"
      width="1664"
      height="936"
      fetchpriority="high"
      decoding="sync"
      sizes="100vw"
    >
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
