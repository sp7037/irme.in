<?php
$pageTitle = "About Us | Institute of Rural Medical Education";
$pageDescription = "Learn more about the Institute of Rural Medical Education (IRME), a program by the Tarbiyat Sociotech Foundation focused on providing primary health care education in rural India.";
$pageImage = "/images/about/about-irme-v3.webp";
$pageImageAlt = "Woman doctor checking blood pressure of an older rural patient while IRME healthcare trainees observe";
include(__DIR__ . '/include/head.php');
include __DIR__ . '/include/header.php'; 
?>

<!-- GOV Page Header (compact banner like govt portals) -->
<section class="gov-page-hero" aria-label="About IRME">
  <div class="container">
    <div class="gov-page-hero-inner">
      <div>
        <h1 class="gov-page-title mb-1">About Us</h1>
        <p class="gov-page-subtitle mb-0">Empowering Rural India through accessible Primary Healthcare education.</p>
      </div>

      <!-- Breadcrumb -->
      <nav aria-label="breadcrumb" class="gov-breadcrumb">
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item"><a href="<?= $BASE_URL ?>/index.php">Home</a></li>
          <li class="breadcrumb-item active" aria-current="page">About Us</li>
        </ol>
      </nav>
    </div>
  </div>
</section>

<!-- About Content -->
<section id="about-us" class="gov-section">
  <div class="container">

    <!-- Intro -->
    <div class="row align-items-center g-4 mb-5">
      <div class="col-lg-6">
        <div class="gov-card">
          <h2 class="gov-h2">About the Institute of Rural Medical Education (IRME)</h2>
          <p class="gov-text">
            The <strong>Institute of Rural Medical Education (IRME)</strong> is a flagship initiative under the
            <strong>Tarbiyat Sociotech Foundation</strong>, established to address India’s rural health care needs.
            Registered under Act, 2013 (18 of 2013), IRME aims to bridge the gap in primary healthcare availability
            in rural India by empowering individuals with essential healthcare skills and knowledge.
          </p>
          <p class="gov-text mb-0">
            Our commitment is to deliver accessible, high-quality primary healthcare education that caters specifically
            to rural communities.
          </p>
        </div>
      </div>

      <div class="col-lg-6">
        <?php
        $aboutHeroFile = __DIR__ . '/images/about/about-irme-v3.webp';
        $aboutHeroVer = is_file($aboutHeroFile) ? (string) filemtime($aboutHeroFile) : '1';
        $aboutHeroW = 1500;
        $aboutHeroH = 1000;
        if (is_file($aboutHeroFile)) {
            $aboutHeroSize = @getimagesize($aboutHeroFile);
            if (is_array($aboutHeroSize)) {
                $aboutHeroW = (int) $aboutHeroSize[0];
                $aboutHeroH = (int) $aboutHeroSize[1];
            }
        }
        ?>
        <div class="gov-media-card">
          <img src="<?= htmlspecialchars($BASE_URL . '/images/about/about-irme-v3.webp?v=' . $aboutHeroVer, ENT_QUOTES, 'UTF-8') ?>"
               alt="Woman doctor checking blood pressure of an older rural patient while IRME healthcare trainees observe"
               title="IRME primary health care training and patient care in rural India"
               class="img-fluid gov-media-img"
               width="<?= (int) $aboutHeroW ?>"
               height="<?= (int) $aboutHeroH ?>"
               loading="lazy"
               decoding="async">
        </div>
      </div>
    </div>

    <!-- Mission / Vision -->
    <div class="row g-4 mb-5">
      <div class="col-lg-6">
        <div class="gov-card gov-card-accent">
          <h3 class="gov-h3">Our Mission</h3>
          <p class="gov-text mb-0">
            IRME’s mission is simple but impactful:
            <em>“To ensure every Indian rural citizen has access to primary health services.”</em>
            By educating and training local individuals in essential medical skills, we can improve healthcare standards
            and access in even the most remote areas of the country.
          </p>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="gov-card gov-card-accent">
          <h3 class="gov-h3">Our Vision</h3>
          <p class="gov-text mb-0">
            Our vision is to create a healthier rural India by nurturing and empowering a generation of primary healthcare
            professionals who are passionate about making a difference. Through both in-person and online training, we ensure
            our students are equipped with practical knowledge to address basic medical issues and improve public health.
          </p>
        </div>
      </div>
    </div>

  </div>
</section>

<?php include __DIR__ . '/include/about-director-section.php'; ?>

<section id="about-us-continued" class="gov-section pt-0">
  <div class="container">

    <!-- Affiliations / Approvals -->
    <div class="mb-5">
      <div class="text-center mb-4">
        <h3 class="gov-h3 mb-2">Affiliations and Approvals</h3>
        <p class="gov-text-muted mb-0">
          Our programs are recognized and aligned with reputable institutions to ensure quality education and credibility.
        </p>
      </div>

      <div class="row g-3 text-center">
        <div class="col-6 col-md-3">
          <div class="gov-mini-card">
            <div class="gov-mini-icon">WHO</div>
            <div class="gov-mini-title">World Health Organization</div>
          </div>
        </div>

        <div class="col-6 col-md-3">
          <div class="gov-mini-card">
            <div class="gov-mini-icon">UGC</div>
            <div class="gov-mini-title">University Grants Commission</div>
          </div>
        </div>

        <div class="col-6 col-md-3">
          <div class="gov-mini-card">
            <div class="gov-mini-icon">IRMA</div>
            <div class="gov-mini-title">Indian Rural Medical Association</div>
          </div>
        </div>

        <div class="col-6 col-md-3">
          <div class="gov-mini-card">
            <div class="gov-mini-icon">NSDC</div>
            <div class="gov-mini-title">National Skill Development Corporation</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Programs -->
    <div class="mb-5">
      <div class="text-center mb-4">
        <h3 class="gov-h3 mb-2">Programs Offered</h3>
        <p class="gov-text-muted mb-0">
          Our programs cater to individuals seeking careers in healthcare, especially within rural areas.
        </p>
      </div>

      <div class="row g-4">
        <div class="col-md-4">
          <div class="gov-card h-100">
            <h4 class="gov-h4">CMS ED Course</h4>
            <p class="gov-text mb-0">Primary healthcare & rural practice training with emergency readiness.</p>
          </div>
        </div>

        <div class="col-md-4">
          <div class="gov-card h-100">
            <h4 class="gov-h4">BNYS Course</h4>
            <p class="gov-text mb-0">Bachelor in Naturopathy &amp; Yogic Sciences with preventive focus.</p>
          </div>
        </div>

        <div class="col-md-4">
          <div class="gov-card h-100">
            <h4 class="gov-h4">Paramedical Courses</h4>
            <p class="gov-text mb-0">Skill-based paramedical training for clinics, centres and field work.</p>
          </div>
        </div>
      </div>
    </div>

    <!-- Why Choose -->
    <div class="gov-card">
      <h3 class="gov-h3">Why Choose IRME?</h3>
      <ul class="gov-list mb-0">
        <li><strong>Flexible Learning:</strong> In-person and online options for convenience.</li>
        <li><strong>Community Focused:</strong> Programs tailored to rural healthcare realities.</li>
        <li><strong>Recognized Certification:</strong> Industry relevance and credibility.</li>
        <li><strong>Expert Guidance:</strong> Experienced professionals and practical training.</li>
      </ul>
    </div>

  </div>
</section>

<?php include(__DIR__ . '/include/footer.php'); ?>
<?php include __DIR__ . '/include/foot.php';
