<?php
// approvals-affiliations.php - Clean version with separate CSS/JS
require_once __DIR__ . '/head_assets.php';
require_once __DIR__ . '/irme_icons.php';
if (!isset($BASE_URL)) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $BASE_URL = (stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false)
        ? '/irme.in'
        : '';
}
?>
<!-- Approvals section CSS: below-the-fold — load async (not render-blocking) -->
<?php irme_async_stylesheet($BASE_URL . '/css/approvals.min.css?v=' . IRME_CSS_VER); ?>

<section id="approvals-affiliations" class="pt-5 pb-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-5 fw-bold text-primary">Approvals & Affiliations</h2>
            <p class="lead text-muted">Our programs are recognized and affiliated with leading institutions, ensuring quality education and global relevance.</p>
        </div>

        <!-- Affiliations Grid with Progressive Loading -->
        <div class="row g-4 mb-5" id="affiliations-grid">
            <!-- Row 1: Most Important (Load First) -->
            <div class="col-lg-4 col-md-6 affiliation-item" data-priority="1">
                <div class="university-card text-center p-4 shadow-sm rounded-4 h-100">
                    <div class="logo-container mb-3">
                        <!-- SVG Placeholder with fallback -->
                        <img src="images/logos/who-logo.webp"
     alt="W.H.O. Logo"
     class="affiliation-logo lazy-logo"
     width="200"
     height="176"
     loading="lazy">

                    </div>
                    <a href="https://www.who.int" target="_blank" rel="noopener" class="university-link">
                        <h5 class="text-primary mb-3">World Health Organization</h5>
                    </a>
                    <p class="text-muted">Our courses align with W.H.O. guidelines, ensuring students are trained to meet international healthcare benchmarks.</p>
                    <div class="verification-badge">
                        <span class="badge bg-success bg-opacity-10 text-success">
                            <?= irme_icon_check_circle() ?>
                            WHO Guidelines
                        </span>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 affiliation-item" data-priority="1">
                <div class="university-card text-center p-4 shadow-sm rounded-4 h-100">
                    <div class="logo-container mb-3">
                        <img src="images/logos/irma-logo.webp"
     alt="IRMA Logo"
     class="affiliation-logo lazy-logo"
     width="200"
     height="200"
     loading="lazy">

                    </div>
                    <a href="https://www.irma.org.in" target="_blank" rel="noopener" class="university-link">
                        <h5 class="text-primary mb-3">Institute of Rural Medical Association</h5>
                    </a>
                    <p class="text-muted">IRMA, the first association to introduce rural primary healthcare courses as per the W.H.O. guidelines.</p>
                    <div class="verification-badge">
                        <span class="badge bg-primary bg-opacity-10 text-primary">
                            <?= irme_icon_certificate() ?>
                            Primary Healthcare
                        </span>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6 affiliation-item" data-priority="1">
                <div class="university-card text-center p-4 shadow-sm rounded-4 h-100">
                    <div class="logo-container mb-3">
                        <img src="images/logos/Tarbiyat_Sociotech_Foundation.webp"
     alt="Tarbiyat Sociotech Foundation"
     class="affiliation-logo lazy-logo"
     width="200"
     height="200"
     loading="lazy">

                    </div>
                    <a href="https://www.tarbiyatsociotech.org" target="_blank" rel="noopener" class="university-link">
                        <h5 class="text-primary mb-3">Tarbiyat Sociotech Foundation</h5>
                    </a>
                    <p class="text-muted">The patron body of IRME Institute, registered with central government councils and ministries.</p>
                    <div class="verification-badge">
                        <span class="badge bg-warning bg-opacity-10 text-warning">
                            <?= irme_icon_building() ?>
                            Patron Body
                        </span>
                    </div>
                </div>
            </div>

            <!-- Row 2: Universities (Load on Scroll) -->
            <div class="col-lg-4 col-md-6 affiliation-item" data-priority="2">
                <div class="university-card text-center p-4 shadow-sm rounded-4 h-100">
                    <div class="logo-container mb-3">
                    <img src="images/logos/Asian_International_University.webp"
     alt="Asian International University"
     class="affiliation-logo lazy-logo"
     width="200"
     height="180"
     loading="lazy">

                    </div>
                    <a href="https://aiu.edu.in/" target="_blank" rel="noopener" class="university-link">
                        <h5 class="text-primary mb-3">Asian International University</h5>
                    </a>
                    <p class="text-muted">Offering global standards of education, fostering recognized qualifications for our students.</p>
                    <div class="verification-badge">
                        <span class="badge bg-info bg-opacity-10 text-info">
                            <?= irme_icon_globe() ?>
                            Global Standards
                        </span>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6 affiliation-item" data-priority="2">
                <div class="university-card text-center p-4 shadow-sm rounded-4 h-100">
                    <div class="logo-container mb-3">
                       <img src="images/logos/sikkim_skill_university.webp"
     alt="Sikkim Skill University"
     class="affiliation-logo lazy-logo"
     width="200"
     height="200"
     loading="lazy">

                    </div>
                    <a href="https://ssu.ac.in/" target="_blank" rel="noopener" class="university-link">
                        <h5 class="text-primary mb-3">Sikkim Skill University</h5>
                    </a>
                    <p class="text-muted">Equipping students with skills that cater to the healthcare industry, valued nationally and internationally.</p>
                    <div class="verification-badge">
                        <span class="badge bg-success bg-opacity-10 text-success">
                            <?= irme_icon_screwdriver_wrench() ?>
                            Skills Development
                        </span>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6 affiliation-item" data-priority="2">
                <div class="university-card text-center p-4 shadow-sm rounded-4 h-100">
                    <div class="logo-container mb-3">
                      <img src="images/logos/Sunrise_University.webp"
     alt="Sunrise University"
     class="affiliation-logo lazy-logo"
     width="200"
     height="201"
     loading="lazy">

                    </div>
                    <a href="https://www.sunriseuniversity.in" target="_blank" rel="noopener" class="university-link">
                        <h5 class="text-primary mb-3">Sunrise University</h5>
                    </a>
                    <p class="text-muted">Providing recognized qualifications that open doors for better career prospects in healthcare.</p>
                    <div class="verification-badge">
                        <span class="badge bg-warning bg-opacity-10 text-warning">
                            <?= irme_icon_award() ?>
                            Recognized Degrees
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Section -->
        <div class="row g-4 mb-5">
            <div class="col-md-3 col-sm-6">
                <div class="stat-card text-center p-4 rounded-4 bg-white shadow-sm">
                    <div class="stat-icon mb-3">
                        <?= irme_icon_university_stat() ?>
                    </div>
                    <h3 class="text-primary mb-2">6+</h3>
                    <p class="text-muted mb-0">Affiliated Universities</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card text-center p-4 rounded-4 bg-white shadow-sm">
                    <div class="stat-icon mb-3">
                        <?= irme_icon_globe_stat() ?>
                    </div>
                    <h3 class="text-success mb-2">WHO</h3>
                    <p class="text-muted mb-0">Guidelines Compliant</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card text-center p-4 rounded-4 bg-white shadow-sm">
                    <div class="stat-icon mb-3">
                        <?= irme_icon_certificate_stat() ?>
                    </div>
                    <h3 class="text-warning mb-2">100%</h3>
                    <p class="text-muted mb-0">Recognized Certificates</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card text-center p-4 rounded-4 bg-white shadow-sm">
                    <div class="stat-icon mb-3">
                        <?= irme_icon_handshake_stat() ?>
                    </div>
                    <h3 class="text-info mb-2">10+</h3>
                    <p class="text-muted mb-0">Years of Trust</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Approvals Section -->
<section id="approvals-section" class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-5 fw-bold text-primary">Professional Approvals</h2>
            <p class="lead text-muted">Our programs are backed by prestigious recognitions, ensuring credibility and career opportunities.</p>
        </div>

        <!-- Approvals Grid -->
        <div class="row g-4">
            <!-- Paramedical Council Registration -->
            <div class="col-lg-4 mb-4">
                <div class="approval-card p-4 shadow-sm rounded-4 h-100 bg-white">
                    <div class="d-flex align-items-center mb-3">
                        <div class="icon-wrapper bg-primary bg-opacity-10 rounded-circle p-3 me-3">
                            <?= irme_icon_clipboard_check() ?>
                        </div>
                        <h5 class="mb-0 text-primary">Paramedical Council Registration</h5>
                    </div>
                    <p class="text-muted mb-3">Our programs enable students to register with the Paramedical Council, allowing them to pursue professional roles across India.</p>
                    <div class="approval-features">
                        <div class="feature-item">All India Recognition</div>
                        <div class="feature-item">Professional Registration</div>
                        <div class="feature-item">Career Opportunities</div>
                    </div>
                </div>
            </div>

            <!-- State-Level Department Registration -->
            <div class="col-lg-4 mb-4">
                <div class="approval-card p-4 shadow-sm rounded-4 h-100 bg-white">
                    <div class="d-flex align-items-center mb-3">
                        <div class="icon-wrapper bg-success bg-opacity-10 rounded-circle p-3 me-3">
                            <?= irme_icon_building_approval() ?>
                        </div>
                        <h5 class="mb-0 text-success">State-Level Registration</h5>
                    </div>
                    <p class="text-muted mb-3">Upon course completion, students can register with respective state departments, enhancing job opportunities in healthcare facilities.</p>
                    <div class="approval-features">
                        <div class="feature-item">State Department Recognition</div>
                        <div class="feature-item">Enhanced Job Prospects</div>
                        <div class="feature-item">Healthcare Facility Access</div>
                    </div>
                </div>
            </div>
            <!-- Global Recognition -->
            <div class="col-lg-4 mb-4">
                <div class="approval-card p-4 shadow-sm rounded-4 h-100 bg-white">
                    <div class="d-flex align-items-center mb-3">
                        <div class="icon-wrapper bg-info bg-opacity-10 rounded-circle p-3 me-3">
                            <?= irme_icon_globe_approval() ?>
                        </div>
                        <h5 class="mb-0 text-info">Global Recognition</h5>
                    </div>
                    <p class="text-muted mb-3">Aligned with WHO guidelines, our certifications prepare graduates for roles in healthcare sectors worldwide.</p>
                    <div class="approval-features">
                        <div class="feature-item">WHO Guidelines Aligned</div>
                        <div class="feature-item">International Standards</div>
                        <div class="feature-item">Worldwide Opportunities</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recognition Banner -->
        <div class="text-center mt-5">
            <div class="recognition-banner p-4 rounded-4 bg-gradient">
                <div class="d-flex align-items-center justify-content-center flex-wrap">
                    <?= irme_icon_award_banner() ?>
                    <div class="text-content">
                        <h6 class="mb-1 text-dark fw-bold">Nationwide Recognition</h6>
                        <p class="mb-0 text-muted">Our certifications are recognized across India, allowing graduates to apply for registration, seek jobs, and pursue self-employment in healthcare facilities nationwide.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Approvals-specific JS: deferred + idle-scheduled (see js/approvals.min.js) -->
<script src="<?= htmlspecialchars($BASE_URL . '/js/approvals.min.js?v=' . IRME_CSS_VER, ENT_QUOTES, 'UTF-8') ?>" defer></script>