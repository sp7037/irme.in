<?php
require_once __DIR__ . '/irme_icons.php';
require_once __DIR__ . '/irme_focused_admission_course_links.php';
require_once __DIR__ . '/irme_contact.php';
if (!isset($BASE_URL)) {
  $host = $_SERVER['HTTP_HOST'] ?? '';
  $isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
  $BASE_URL = $isLocal ? '/irme.in' : '';
}

$irmeCurrentPage = basename(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: 'index.php');
$irmeCurrentPath = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
if (!function_exists('irme_nav_active_class')) {
  function irme_nav_active_class(array $pages, string $currentPage): string
  {
    return in_array($currentPage, $pages, true) ? ' active' : '';
  }
}

// ✅ Put your files in /images/
$logoIRME     = $BASE_URL . '/images/Irme_New_Logo.png';
$logoHeader   = $BASE_URL . '/images/IRME-Website-Header.webp';
$logoTarbiyat = $BASE_URL . '/images/tarbiyat-logo.webp';
?>

<header class="gov-header">

  <!-- Top info strip (government sites style) -->
  <div class="gov-topbar">
    <div class="container d-flex align-items-center justify-content-between py-1">
      <div class="d-flex align-items-center gap-3 small">
        <a class="gov-toplink gov-toplink-contact" href="mailto:info@irme.in"><?= irme_icon_envelope() ?> info@irme.in</a>
        <a class="gov-toplink gov-toplink-contact d-none d-md-inline" href="<?= htmlspecialchars(irme_whatsapp_counselling_url(), ENT_QUOTES, 'UTF-8') ?>"><?= irme_icon_phone() ?> <?= htmlspecialchars(irme_whatsapp_display(), ENT_QUOTES, 'UTF-8') ?></a>
      </div>

      <div class="d-flex align-items-center gap-2 small">
        <a class="gov-toplink" href="<?= $BASE_URL ?>/telemedicine.php">Telemedicine</a>
        <a class="gov-toplink" href="<?= $BASE_URL ?>/verify_student.php">Verify Certificate</a>
        <a class="gov-toplink" href="<?= $BASE_URL ?>/contact.php">Contact</a>
      </div>
    </div>
  </div>

  <!-- Logos row -->
  <div class="gov-brandbar">
    <div class="container py-2">
      <div class="row align-items-center g-2">

        <div class="col-6 col-md-3 col-lg-5">
          <a href="<?= $BASE_URL ?>/index.php" class="gov-brand-logo-link d-inline-flex align-items-center gap-2 text-decoration-none" aria-label="IRME Institute home">
            <img src="<?= htmlspecialchars($logoHeader, ENT_QUOTES, 'UTF-8') ?>" alt="Institute of Rural Medical Education" title="IRME Institute official header logo" class="gov-logo gov-logo-lockup" width="1600" height="480" loading="eager" decoding="async">
            <img src="<?= htmlspecialchars($logoIRME, ENT_QUOTES, 'UTF-8') ?>" alt="IRME Institute" title="IRME Institute emblem" class="gov-logo gov-logo-mark" width="1254" height="1254" loading="eager" decoding="async">
          </a>
        </div>

        <div class="col-12 col-md-6 col-lg-4 text-center order-3 order-md-2">
          <div class="gov-title">
            <div class="gov-title-main"><span>INSTITUTE OF RURAL</span> <span>MEDICAL EDUCATION</span></div>
            <div class="gov-title-trust">Admissions support for students across Indian states</div>
            <div class="gov-title-sub">Primary Health Care | Skill-Based Training | Telemedicine</div>
          </div>
        </div>

<div class="col-6 col-md-3 text-end order-2 order-md-3">
  <div class="d-inline-flex align-items-center justify-content-end gap-3">

    <img src="<?= $logoTarbiyat ?>"
         alt="Tarbiyat Sociotech Foundation"
         title="Tarbiyat Sociotech Foundation, patron body of IRME Institute"
         class="gov-logo"
         width="131"
         height="141"
         loading="eager"
         decoding="async">

  </div>
</div>


      </div>
    </div>
  </div>

  <!-- Centered menu -->
  <nav class="navbar navbar-expand-lg gov-navbar gov-navbar--mega sticky-top">
    <div class="container-fluid px-3 px-xl-4">

      <div class="gov-nav-mobilebar">
        <button class="navbar-toggler text-white border-0" type="button" data-bs-toggle="collapse" data-bs-target="#govNav"
                aria-controls="govNav" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon gov-toggler"></span>
        </button>
        <a class="gov-nav-mobile-cta" href="<?= $BASE_URL ?>/enquiry.php">Enquiry</a>
      </div>

      <div class="collapse navbar-collapse justify-content-lg-center" id="govNav">
        <ul class="navbar-nav align-items-lg-center flex-wrap">

          <li class="nav-item"><a class="nav-link<?= irme_nav_active_class(['index.php', ''], $irmeCurrentPage) ?>" href="<?= $BASE_URL ?>/index.php">Home</a></li>
          <li class="nav-item"><a class="nav-link<?= irme_nav_active_class(['about.php'], $irmeCurrentPage) ?>" href="<?= $BASE_URL ?>/about.php">About</a></li>

          <li class="nav-item dropdown dropdown-mega-lg">
            <a class="nav-link dropdown-toggle<?= irme_nav_active_class(['courses.php', 'cms_ed.php', 'dnys.php', 'bpt.php', 'bnys.php', 'bams.php', 'bems.php', 'cupping_therapy.php', 'first-aid.php', 'emt.php', 'telemedicine.php'], $irmeCurrentPage) ?>" href="#" role="button" data-bs-toggle="dropdown" data-bs-popper="static" data-bs-auto-close="outside" aria-expanded="false" id="nav-courses-mega">Courses</a>
            <div class="dropdown-menu dropdown-menu-mega border-0" aria-labelledby="nav-courses-mega">
              <div class="container-fluid px-3 px-lg-4 py-3 py-lg-3">
                <div class="row gov-mega-grid g-3 g-lg-4 align-items-start">
                  <div class="col-12 col-md-4 min-w-0">
                    <div class="gov-mega-heading">Programmes</div>
                    <div class="row g-0 gov-mega-subgrid">
                      <div class="col-12 col-sm-6"><a class="gov-mega-link" href="<?= $BASE_URL ?>/cms_ed.php">CMS ED</a></div>
                      <div class="col-12 col-sm-6"><a class="gov-mega-link" href="<?= htmlspecialchars(irme_focused_course_hub_href('dpharma'), ENT_QUOTES, 'UTF-8') ?>">D.Pharm</a></div>
                      <div class="col-12 col-sm-6"><a class="gov-mega-link" href="<?= htmlspecialchars(irme_focused_course_hub_href('bpharma'), ENT_QUOTES, 'UTF-8') ?>">B.Pharm</a></div>
                      <div class="col-12 col-sm-6"><a class="gov-mega-link" href="<?= $BASE_URL ?>/dnys.php">DNYS</a></div>
                      <div class="col-12 col-sm-6"><a class="gov-mega-link" href="<?= $BASE_URL ?>/bpt.php">BPT</a></div>
                      <div class="col-12 col-sm-6"><a class="gov-mega-link" href="<?= $BASE_URL ?>/bnys.php">BNYS</a></div>
                      <div class="col-12 col-sm-6"><a class="gov-mega-link" href="<?= $BASE_URL ?>/bams.php">BAMS</a></div>
                      <div class="col-12 col-sm-6"><a class="gov-mega-link" href="<?= $BASE_URL ?>/bems.php">BEMS</a></div>
                    </div>
                  </div>
                  <div class="col-12 col-md-4 min-w-0">
                    <div class="gov-mega-heading">Skills &amp; short courses</div>
                    <div class="row g-0 gov-mega-subgrid">
                      <div class="col-12 col-sm-6"><a class="gov-mega-link" href="<?= $BASE_URL ?>/cupping_therapy.php">Cupping Therapy</a></div>
                      <div class="col-12 col-sm-6"><a class="gov-mega-link" href="<?= $BASE_URL ?>/first-aid.php">First Aid</a></div>
                      <div class="col-12 col-sm-6"><a class="gov-mega-link" href="<?= $BASE_URL ?>/emt.php">EMT</a></div>
                      <div class="col-12 col-sm-6"><a class="gov-mega-link" href="<?= $BASE_URL ?>/telemedicine.php">Telemedicine</a></div>
                    </div>
                  </div>
                  <div class="col-12 col-md-4 min-w-0">
                    <div class="gov-mega-heading">Admission hubs (2026)</div>
                    <div class="row g-0 gov-mega-subgrid">
                      <?php foreach (irme_focused_admission_courses_nav_data() as $fc) :
                          $navHref = irme_focused_course_hub_href($fc['slug']);
                          ?>
                      <div class="col-12 col-sm-6">
                        <a class="gov-mega-link" href="<?= htmlspecialchars($navHref, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($fc['label'], ENT_QUOTES, 'UTF-8') ?></a>
                      </div>
                      <?php endforeach; ?>
                    </div>
                  </div>
                </div>
                <div class="gov-mega-footer row mt-3 pt-3 mx-0 border-top align-items-center">
                  <div class="col-md-8 small gov-mega-footer-text">Full programme list and details on the courses page.</div>
                  <div class="col-md-4 text-md-end mt-2 mt-md-0">
                    <a class="btn btn-sm gov-mega-cta" href="<?= $BASE_URL ?>/courses.php">All courses</a>
                  </div>
                </div>
              </div>
            </div>
          </li>

          <li class="nav-item"><a class="nav-link<?= irme_nav_active_class(['approvals.php', 'recognition.php'], $irmeCurrentPage) ?>" href="<?= $BASE_URL ?>/approvals.php">Approvals</a></li>

          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Students</a>
            <ul class="dropdown-menu gov-student-dropdown">
              <li><a class="dropdown-item" href="<?= $BASE_URL ?>/students/index.php">Login</a></li>
              <li><a class="dropdown-item" href="<?= $BASE_URL ?>/students.php">Register</a></li>
              <li><a class="dropdown-item" href="<?= $BASE_URL ?>/verify_student.php">Verify Certificate</a></li>
            </ul>
          </li>

          <li class="nav-item"><a class="nav-link<?= irme_nav_active_class(['contact.php'], $irmeCurrentPage) ?>" href="<?= $BASE_URL ?>/contact.php">Contact</a></li>
          <li class="nav-item"><a class="nav-link<?= irme_nav_active_class(['membership.php'], $irmeCurrentPage) ?>" href="<?= $BASE_URL ?>/membership.php">Membership</a></li>

          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" id="nav-more-toggle">More</a>
            <ul class="dropdown-menu" aria-labelledby="nav-more-toggle">
              <li><a class="dropdown-item" href="<?= $BASE_URL ?>/reviews.php">Reviews</a></li>
              <li><a class="dropdown-item" href="<?= $BASE_URL ?>/enquiry.php">Course Enquiry</a></li>
              <li><a class="dropdown-item" href="https://mbbs.irme.in" target="_blank" rel="noopener">MBBS Portal</a></li>
              <li><a class="dropdown-item" href="<?= $BASE_URL ?>/shop">Buy CMS ED Book</a></li>
            </ul>
          </li>

          <li class="nav-item"><a class="nav-link<?= strpos($irmeCurrentPath, 'mbbs-abroad') !== false ? ' active' : '' ?>" href="<?= $BASE_URL ?>/mbbs-abroad/">MBBS Abroad</a></li>
          <li class="nav-item gov-nav-action-item"><a class="nav-link gov-nav-apply" href="<?= $BASE_URL ?>/enquiry.php">Enquiry</a></li>
          <li class="nav-item gov-nav-action-item"><a class="nav-link gov-nav-whatsapp" href="<?= htmlspecialchars(irme_whatsapp_counselling_url(), ENT_QUOTES, 'UTF-8') ?>" onclick="typeof trackWhatsAppClick === 'function' && trackWhatsAppClick('nav_whatsapp')"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i><span>WhatsApp</span></a></li>

        </ul>
      </div>
    </div>
  </nav>

</header>
