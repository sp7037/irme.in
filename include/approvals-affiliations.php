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
<?php if (is_file(__DIR__ . '/../css/approvals.min.css')): ?>
    <?php irme_async_stylesheet($BASE_URL . '/css/approvals.min.css?v=' . IRME_CSS_VER); ?>
<?php endif; ?>

<section id="approvals-affiliations" class="pt-5 pb-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-5 fw-bold text-primary">Approvals &amp; Academic References</h2>
            <p class="lead text-muted">IRME presents academic, institutional and registration-related information so applicants can verify the correct pathway before admission.</p>
        </div>

        <!-- Affiliations Grid with Progressive Loading -->
        <div class="row g-4 mb-5" id="affiliations-grid">
            <!-- Row 1: Most Important (Load First) -->
            <div class="col-lg-4 col-md-6 affiliation-item" data-priority="1">
                <div class="university-card text-center p-4 shadow-sm rounded-4 h-100">
                    <div class="logo-container mb-3">
                        <!-- SVG Placeholder with fallback -->
                        <img src="images/logo.webp"
     alt="IRME Institute logo"
     class="affiliation-logo lazy-logo"
     width="200"
     height="54"
     loading="lazy">

                    </div>
                    <h5 class="text-primary mb-3">Primary Health Care Learning Focus</h5>
                    <p class="text-muted">Course pages explain eligibility, duration, fees and community-health learning outcomes for applicants to review before admission.</p>
                    <div class="verification-badge">
                        <span class="badge bg-success bg-opacity-10 text-success">
                            <?= irme_icon_check_circle() ?>
                            Course Guidance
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
                    <p class="text-muted">IRMA information is provided for applicants who want to review rural primary healthcare education references and related background.</p>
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
                    <p class="text-muted">Equipping students with practical healthcare skills for roles where the course, employer and local rules allow.</p>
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
                    <p class="text-muted mb-0">Academic References</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card text-center p-4 rounded-4 bg-white shadow-sm">
                    <div class="stat-icon mb-3">
                        <?= irme_icon_globe_stat() ?>
                    </div>
                    <h3 class="text-success mb-2">Info</h3>
                    <p class="text-muted mb-0">Admission Guidance</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card text-center p-4 rounded-4 bg-white shadow-sm">
                    <div class="stat-icon mb-3">
                        <?= irme_icon_certificate_stat() ?>
                    </div>
                    <h3 class="text-warning mb-2">Verify</h3>
                    <p class="text-muted mb-0">Document Checks</p>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="stat-card text-center p-4 rounded-4 bg-white shadow-sm">
                    <div class="stat-icon mb-3">
                        <?= irme_icon_handshake_stat() ?>
                    </div>
                    <h3 class="text-info mb-2">Care</h3>
                    <p class="text-muted mb-0">Student Support</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Approvals Section -->
<section id="approvals-section" class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-5 fw-bold text-primary">Registration Guidance</h2>
            <p class="lead text-muted">Registration, employment and practice permissions depend on the course, applicable rules, employer requirements and the applicant's location.</p>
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
                    <p class="text-muted mb-3">Applicants should verify whether their selected program supports the registration pathway required for their state, employer or professional goal.</p>
                    <div class="approval-features">
                        <div class="feature-item">Eligibility Review</div>
                        <div class="feature-item">Document Guidance</div>
                        <div class="feature-item">Applicant Verification</div>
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
                    <p class="text-muted mb-3">State-level requirements vary. Students should confirm current rules with the relevant authority before relying on any registration or job pathway.</p>
                    <div class="approval-features">
                        <div class="feature-item">State Rule Review</div>
                        <div class="feature-item">Current Requirement Checks</div>
                        <div class="feature-item">Local Guidance</div>
                    </div>
                </div>
            </div>
            <!-- Career Pathway Guidance -->
            <div class="col-lg-4 mb-4">
                <div class="approval-card p-4 shadow-sm rounded-4 h-100 bg-white">
                    <div class="d-flex align-items-center mb-3">
                        <div class="icon-wrapper bg-info bg-opacity-10 rounded-circle p-3 me-3">
                            <?= irme_icon_globe_approval() ?>
                        </div>
                        <h5 class="mb-0 text-info">Career Pathway Guidance</h5>
                    </div>
                    <p class="text-muted mb-3">IRME counselling helps applicants compare course scope, documents and next steps before admission decisions are finalized.</p>
                    <div class="approval-features">
                        <div class="feature-item">Scope Awareness</div>
                        <div class="feature-item">Course Comparison</div>
                        <div class="feature-item">Counselling Support</div>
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
                        <h6 class="mb-1 text-dark fw-bold">Applicant Verification Recommended</h6>
                        <p class="mb-0 text-muted">Students should verify recognition, registration and employment eligibility for their selected course, state and intended role before admission.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Approvals-specific JS: deferred + idle-scheduled (see js/approvals.min.js) -->
<script src="<?= htmlspecialchars($BASE_URL . '/js/approvals.min.js?v=' . IRME_CSS_VER, ENT_QUOTES, 'UTF-8') ?>" defer></script>
