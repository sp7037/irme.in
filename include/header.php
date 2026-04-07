<?php
require_once __DIR__ . '/irme_icons.php';
if (!isset($BASE_URL)) {
  $host = $_SERVER['HTTP_HOST'] ?? '';
  $isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
  $BASE_URL = $isLocal ? '/irme.in' : '';
}

// ✅ Put your files in /images/
$logoIRME     = $BASE_URL . '/images/logo.webp';
$logoTarbiyat = $BASE_URL . '/images/tarbiyat-logo.webp';
$logoWHO      = $BASE_URL . '/images/who-logo.webp';
?>

<header class="gov-header">

  <!-- Top info strip (government sites style) -->
  <div class="gov-topbar">
    <div class="container d-flex align-items-center justify-content-between py-1">
      <div class="d-flex align-items-center gap-3 small">
        <span><?= irme_icon_envelope() ?> info@irme.in</span>
        <span class="d-none d-md-inline"><?= irme_icon_phone() ?> +91 70374 44888</span>
      </div>

      <div class="d-flex align-items-center gap-2 small">
        <a class="gov-toplink" href="<?= $BASE_URL ?>/telemedicine.php">Telemedicine</a>
        <a class="gov-toplink" href="<?= $BASE_URL ?>/contact.php">Contact</a>
      </div>
    </div>
  </div>

  <!-- Logos row -->
  <div class="gov-brandbar">
    <div class="container py-2">
      <div class="row align-items-center g-2">

        <div class="col-6 col-md-3">
          <a href="<?= $BASE_URL ?>/index.php" class="d-inline-flex align-items-center gap-2 text-decoration-none">
            <img src="<?= $logoIRME ?>" alt="IRME" class="gov-logo" width="200" height="54" loading="eager">
          </a>
        </div>

        <div class="col-12 col-md-6 text-center order-3 order-md-2">
          <div class="gov-title">
            <div class="gov-title-main">INSTITUTE OF RURAL MEDICAL EDUCATION</div>
            <div class="gov-title-sub">Primary Health Care • Skill-Based Training • Telemedicine</div>
          </div>
        </div>

<div class="col-6 col-md-3 text-end order-2 order-md-3">
  <div class="d-inline-flex align-items-center justify-content-end gap-3">

    <img src="<?= $logoTarbiyat ?>"
         alt="Tarbiyat Sociotech Foundation"
         class="gov-logo"
         width="131"
         height="141"
         loading="eager">

    <img src="<?= $logoWHO ?>"
         alt="World Health Organization"
         class="gov-logo gov-logo-who"
         width="200"
         height="176"
         loading="eager">

  </div>
</div>


      </div>
    </div>
  </div>

  <!-- Centered menu -->
  <nav class="navbar navbar-expand-lg gov-navbar sticky-top">
    <div class="container">

      <button class="navbar-toggler text-white border-0" type="button" data-bs-toggle="collapse" data-bs-target="#govNav"
              aria-controls="govNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon gov-toggler"></span>
      </button>

      <div class="collapse navbar-collapse justify-content-center" id="govNav">
        <ul class="navbar-nav align-items-lg-center">

          <li class="nav-item"><a class="nav-link" href="<?= $BASE_URL ?>/index.php">Home</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= $BASE_URL ?>/about.php">About</a></li>

          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Courses</a>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item" href="<?= $BASE_URL ?>/cms_ed.php">CMS ED</a></li>
              <li><a class="dropdown-item" href="<?= $BASE_URL ?>/dnys.php">DNYS</a></li>
              <li><a class="dropdown-item" href="<?= $BASE_URL ?>/bpt.php">BPT</a></li>
              <li><a class="dropdown-item" href="<?= $BASE_URL ?>/bnys.php">BNYS</a></li>
              <li><a class="dropdown-item" href="<?= $BASE_URL ?>/bams.php">BAMS</a></li>
              <li><a class="dropdown-item" href="<?= $BASE_URL ?>/bems.php">BEMS</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="<?= $BASE_URL ?>/cupping_therapy.php">Cupping Therapy</a></li>
              <li><a class="dropdown-item" href="<?= $BASE_URL ?>/first-aid.php">First Aid</a></li>
              <li><a class="dropdown-item" href="<?= $BASE_URL ?>/emt.php">EMT</a></li>
              <li><a class="dropdown-item" href="<?= $BASE_URL ?>/telemedicine.php">Telemedicine</a></li>
            </ul>
          </li>

          <li class="nav-item"><a class="nav-link" href="<?= $BASE_URL ?>/approvals.php">Approvals</a></li>

          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Students</a>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item" href="<?= $BASE_URL ?>/students/index.php">Login</a></li>
              <li><a class="dropdown-item" href="<?= $BASE_URL ?>/students.php">Register</a></li>
              <li><a class="dropdown-item" href="<?= $BASE_URL ?>/verify_student.php">Verify Certificate</a></li>
            </ul>
          </li>

          <li class="nav-item"><a class="nav-link" href="<?= $BASE_URL ?>/contact.php">Contact</a></li>
          <li class="nav-item"><a class="nav-link" href="<?= $BASE_URL ?>/membership.php">Membership</a></li>

          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" id="nav-more-toggle">More</a>
            <ul class="dropdown-menu" aria-labelledby="nav-more-toggle">
              <li><a class="dropdown-item" href="<?= $BASE_URL ?>/reviews.php">Reviews</a></li>
              <li><a class="dropdown-item" href="<?= $BASE_URL ?>/enquiry.php">Apply Now</a></li>
              <li><a class="dropdown-item" href="<?= $BASE_URL ?>/shop">Buy CMS ED Book</a></li>
            </ul>
          </li>

          <li class="nav-item"><a class="nav-link" href="https://mbbs.irme.in" target="_blank" rel="noopener">MBBS Abroad</a></li>

        </ul>
      </div>
    </div>
  </nav>

</header>
