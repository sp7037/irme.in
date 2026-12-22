<?php
if (!isset($BASE_URL)) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
    $BASE_URL = $isLocal ? '/irme.in' : '';
}
$bu = rtrim((string) $BASE_URL, '/');
?>
<section id="cta-section" class="cta-gov-section" aria-labelledby="cta-home-heading">
  <div class="container">
    <div class="cta-admission-panel">
      <div class="cta-content">
        <div class="cta-kicker">Admission support for 2026</div>
        <h2 id="cta-home-heading" class="cta-title">
          Choose the right healthcare programme with IRME guidance.
        </h2>
        <p class="cta-text">
          Compare eligibility, fees, duration, study mode, and career direction before you apply. Our team helps students shortlist practical healthcare courses with clear next steps.
        </p>
        <div class="cta-benefit-grid" aria-label="IRME admission support benefits">
          <div>
            <strong>Course clarity</strong>
            <span>CMS ED, Telemedicine, BPT, EMT and more</span>
          </div>
          <div>
            <strong>Admission guidance</strong>
            <span>Eligibility, documents, intake and counselling</span>
          </div>
          <div>
            <strong>Student support</strong>
            <span>Contact, verification and programme help</span>
          </div>
        </div>
      </div>

      <div class="cta-action-panel" aria-label="Admission actions">
        <?php
          $ctaCounsellorFile = dirname(__DIR__) . '/images/home/trust-counsellor.webp';
          $ctaCounsellorVer = is_file($ctaCounsellorFile) ? (string) filemtime($ctaCounsellorFile) : '1';
        ?>
        <img
          class="cta-counsellor-photo"
          src="<?= htmlspecialchars($bu . '/images/home/trust-counsellor.webp?v=' . $ctaCounsellorVer, ENT_QUOTES, 'UTF-8') ?>"
          alt="Indian woman admissions counsellor in a white coat ready to guide IRME applicants on course enquiry"
          title="IRME admission counselling for 2026 healthcare programmes"
          width="720"
          height="1080"
          loading="lazy"
          decoding="async"
        >
        <div class="cta-action-title">Start with a quick enquiry</div>
        <p>Share your preferred course and our counsellor will guide you locally.</p>
        <div class="cta-actions">
          <a href="<?= htmlspecialchars($bu . '/enquiry.php', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-success btn-lg px-4">
            Course Enquiry
          </a>
          <a href="<?= htmlspecialchars($bu . '/contact.php', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-dark btn-lg px-4">
            Get in Touch
          </a>
        </div>
        <div class="cta-support-links">
          <a href="<?= htmlspecialchars($bu . '/courses.php', ENT_QUOTES, 'UTF-8') ?>">Browse courses</a>
          <span aria-hidden="true">/</span>
          <a href="<?= htmlspecialchars($bu . '/about.php#director-ceo', ENT_QUOTES, 'UTF-8') ?>">Director &amp; CEO</a>
        </div>
      </div>
    </div>
  </div>
</section>
