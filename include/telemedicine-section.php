<?php
if (!isset($BASE_URL)) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $BASE_URL = (stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false) ? '/irme.in' : '';
}
$tmLocal = rtrim((string) $BASE_URL, '/') . '/telemedicine.php';
$tmPortal = 'https://telemedicine.irme.in/';
$tmLogoHorizontal = rtrim((string) $BASE_URL, '/') . '/images/logo-horizontal-dark.png';
$tmLogoStacked = rtrim((string) $BASE_URL, '/') . '/images/logo-stacked.png';
$tmLogoLight = rtrim((string) $BASE_URL, '/') . '/images/telemedicine-logo.svg';
?>
<div class="irme-telemedicine-root">
    <div class="container">
        <section id="telemedicine-section" class="irme-tm-home" aria-labelledby="irme-tm-home-heading">
            <div class="irme-tm-home__head">
                <img
                  class="irme-tm-home__logo irme-tm-home__logo--wide"
                  src="<?= htmlspecialchars($tmLogoHorizontal, ENT_QUOTES, 'UTF-8') ?>"
                  alt="IRME Telemedicine logo"
                  title="IRME Telemedicine Program"
                  width="1600"
                  height="685"
                  loading="lazy"
                  decoding="async"
                >
                <img
                  class="irme-tm-home__logo irme-tm-home__logo--stack"
                  src="<?= htmlspecialchars($tmLogoStacked, ENT_QUOTES, 'UTF-8') ?>"
                  alt="IRME Telemedicine stacked logo"
                  title="IRME Telemedicine Program"
                  width="1400"
                  height="1360"
                  loading="lazy"
                  decoding="async"
                >
                <h2 id="irme-tm-home-heading" class="telemedicine-title">Telemedicine Program</h2>
                <p class="telemedicine-subtitle">
                    Our <strong>Telemedicine Program</strong> introduces learners and centers to digital health workflows, remote-care coordination, and responsible use of telemedicine tools in community settings.
                </p>
            </div>

            <div class="features-horizontal">
                <div class="feature-card">
                    <h3 class="feature-title">Program Highlights</h3>
                    <ul class="feature-list">
                        <li>Remote-care concepts</li>
                        <li>Community follow-up basics</li>
                        <li>Referral coordination</li>
                        <li>Digital record awareness</li>
                    </ul>
                </div>
                <div class="feature-card">
                    <h3 class="feature-title">Provider Benefits</h3>
                    <ul class="feature-list">
                        <li>Center orientation</li>
                        <li>Workflow guidance</li>
                        <li>Structured training</li>
                        <li>Rural access focus</li>
                    </ul>
                </div>
                <div class="feature-card">
                    <h3 class="feature-title">Technology</h3>
                    <ul class="feature-list">
                        <li>Digital learning tools</li>
                        <li>Mobile-friendly access</li>
                        <li>Portal orientation</li>
                        <li>Data privacy awareness</li>
                    </ul>
                </div>
                <div class="feature-card">
                    <h3 class="feature-title">Training &amp; Support</h3>
                    <ul class="feature-list">
                        <li>Course Materials</li>
                        <li>Practice Sessions</li>
                        <li>Learner Support</li>
                        <li>Certification</li>
                    </ul>
                </div>
            </div>

            <div class="irme-tm-home__actions">
                <a class="irme-tm-btn irme-tm-btn--primary" href="<?= htmlspecialchars($tmLocal, ENT_QUOTES, 'UTF-8') ?>">Telemedicine training page</a>
                <a class="irme-tm-btn irme-tm-btn--portal" href="<?= htmlspecialchars($tmPortal, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Open telemedicine portal</a>
                <a class="irme-tm-btn irme-tm-btn--ghost" href="<?= htmlspecialchars(rtrim((string) $BASE_URL, '/') . '/courses.php', ENT_QUOTES, 'UTF-8') ?>">All Courses</a>
            </div>
        </section>

        <section class="telemedicine-portal-cta" aria-labelledby="telemedicine-portal-heading">
            <figure class="telemedicine-portal-cta__media">
                <img src="<?= htmlspecialchars($tmLogoLight, ENT_QUOTES, 'UTF-8') ?>"
                     width="701"
                     height="300"
                     loading="lazy"
                     decoding="async"
                     alt="IRME Telemedicine logo"
                     title="IRME Telemedicine Portal">
            </figure>
            <div class="telemedicine-portal-cta__body">
                <span class="telemedicine-portal-cta__eyebrow">Dedicated portal</span>
                <h2 id="telemedicine-portal-heading" class="telemedicine-portal-cta__title">Access the IRME Telemedicine Portal</h2>
                <p class="telemedicine-portal-cta__copy">Telemedicine learners, centers and authorized users can visit the dedicated IRME telemedicine portal for portal-specific workflows. Use the IRME training page for course details, and the portal for live telemedicine access.</p>
                <div class="telemedicine-portal-cta__actions">
                    <a class="telemedicine-portal-cta__btn" href="<?= htmlspecialchars($tmPortal, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Open portal</a>
                    <a class="telemedicine-portal-cta__btn telemedicine-portal-cta__btn--secondary" href="<?= htmlspecialchars($tmLocal, ENT_QUOTES, 'UTF-8') ?>">Explore telemedicine training</a>
                </div>
            </div>
        </section>
    </div>
</div>
