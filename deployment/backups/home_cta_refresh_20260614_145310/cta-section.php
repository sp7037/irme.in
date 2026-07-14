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
    <div class="row align-items-center g-4 justify-content-center">
      <div class="col-lg-8 col-xl-7">
        <div class="cta-content text-center text-lg-start mx-auto mx-lg-0">
          <h2 id="cta-home-heading" class="cta-title mb-3">
            Shape Your Future with IRME Institute
          </h2>
          <p class="cta-text mb-4">
            Take the first step toward a rewarding career in healthcare.
            Explore our comprehensive, practice-oriented programs and
            join a growing network of successful healthcare professionals.
          </p>
          <div class="cta-actions d-flex flex-wrap gap-3 justify-content-center justify-content-lg-start">
            <a href="<?= htmlspecialchars($bu . '/enquiry.php', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-success btn-lg px-4">
              Course Enquiry
            </a>
            <a href="<?= htmlspecialchars($bu . '/contact.php', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-dark btn-lg px-4">
              Get in Touch
            </a>
          </div>
          <p class="mt-4 mb-0">
            <small class="text-muted">
              Admissions and batches are time-bound each year.
              <a href="<?= htmlspecialchars($bu . '/courses.php', ENT_QUOTES, 'UTF-8') ?>" class="text-primary">Browse all courses</a>
              or read about our
              <a href="<?= htmlspecialchars($bu . '/about.php#director-ceo', ENT_QUOTES, 'UTF-8') ?>">Director &amp; CEO</a>.
            </small>
          </p>
        </div>
      </div>
    </div>
  </div>
</section>
