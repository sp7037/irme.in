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
$bu = rtrim((string) $BASE_URL, '/');
?>
<!-- Approvals section CSS: below-the-fold — load async (not render-blocking) -->
<?php if (is_file(__DIR__ . '/../css/approvals.min.css')): ?>
    <?php irme_async_stylesheet($BASE_URL . '/css/approvals.min.css?v=' . IRME_CSS_VER); ?>
<?php endif; ?>

<section id="approvals-affiliations" class="irme-approvals-section">
    <div class="container">
        <div class="irme-approvals-head">
            <p class="irme-section-kicker">Academic references</p>
            <h2 class="irme-section-title">Approvals &amp; Academic References</h2>
            <p class="irme-section-lede">IRME presents academic, institutional and registration-related information so applicants can verify the correct pathway before admission.</p>
        </div>

        <div class="row g-4 mb-4" id="affiliations-grid">
            <div class="col-lg-4 col-md-6 affiliation-item" data-priority="1">
                <div class="university-card irme-approval-card text-center h-100">
                    <div class="logo-container mb-3">
                        <img src="<?= htmlspecialchars($bu . '/images/Irme_New_Logo.png', ENT_QUOTES, 'UTF-8') ?>"
     alt="IRME Institute logo for primary health care learning"
     title="Institute of Rural Medical Education"
     class="affiliation-logo lazy-logo"
     width="1254"
     height="1254"
     loading="lazy"
     decoding="async">
                    </div>
                    <h5>Primary Health Care Learning Focus</h5>
                    <p>Course pages explain eligibility, duration, fees and community-health learning outcomes for applicants to review before admission.</p>
                    <div class="verification-badge">
                        <span class="irme-approval-badge irme-approval-badge--navy">
                            <?= irme_icon_check_circle() ?>
                            Course Guidance
                        </span>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 affiliation-item" data-priority="1">
                <div class="university-card irme-approval-card text-center h-100">
                    <div class="logo-container mb-3">
                        <img src="<?= htmlspecialchars($bu . '/images/logos/irma-logo.webp', ENT_QUOTES, 'UTF-8') ?>"
     alt="Institute of Rural Medical Association logo"
     title="Institute of Rural Medical Association"
     class="affiliation-logo lazy-logo"
     width="200"
     height="200"
     loading="lazy"
     decoding="async">
                    </div>
                    <a href="https://www.irma.org.in" target="_blank" rel="noopener" class="university-link">
                        <h5>Institute of Rural Medical Association</h5>
                    </a>
                    <p>IRMA information is provided for applicants who want to review rural primary healthcare education references and related background.</p>
                    <div class="verification-badge">
                        <span class="irme-approval-badge irme-approval-badge--teal">
                            <?= irme_icon_certificate() ?>
                            Primary Healthcare
                        </span>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6 affiliation-item" data-priority="1">
                <div class="university-card irme-approval-card text-center h-100">
                    <div class="logo-container mb-3">
                        <img src="<?= htmlspecialchars($bu . '/images/logos/Tarbiyat_Sociotech_Foundation.webp', ENT_QUOTES, 'UTF-8') ?>"
     alt="Tarbiyat Sociotech Foundation logo, patron body of IRME Institute"
     title="Tarbiyat Sociotech Foundation"
     class="affiliation-logo lazy-logo"
     width="200"
     height="200"
     loading="lazy"
     decoding="async">
                    </div>
                    <a href="https://www.tarbiyatsociotech.org" target="_blank" rel="noopener" class="university-link">
                        <h5>Tarbiyat Sociotech Foundation</h5>
                    </a>
                    <p>The patron body of IRME Institute, registered with central government councils and ministries.</p>
                    <div class="verification-badge">
                        <span class="irme-approval-badge irme-approval-badge--orange">
                            <?= irme_icon_building() ?>
                            Patron Body
                        </span>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6 affiliation-item" data-priority="2">
                <div class="university-card irme-approval-card text-center h-100">
                    <div class="logo-container mb-3">
                    <img src="<?= htmlspecialchars($bu . '/images/logos/Asian_International_University.webp', ENT_QUOTES, 'UTF-8') ?>"
     alt="Asian International University logo"
     title="Asian International University"
     class="affiliation-logo lazy-logo"
     width="200"
     height="180"
     loading="lazy"
     decoding="async">
                    </div>
                    <a href="https://aiu.edu.in/" target="_blank" rel="noopener" class="university-link">
                        <h5>Asian International University</h5>
                    </a>
                    <p>Offering global standards of education, fostering recognized qualifications for our students.</p>
                    <div class="verification-badge">
                        <span class="irme-approval-badge irme-approval-badge--navy">
                            <?= irme_icon_globe() ?>
                            Global Standards
                        </span>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6 affiliation-item" data-priority="2">
                <div class="university-card irme-approval-card text-center h-100">
                    <div class="logo-container mb-3">
                       <img src="<?= htmlspecialchars($bu . '/images/logos/sikkim_skill_university.webp', ENT_QUOTES, 'UTF-8') ?>"
     alt="Sikkim Skill University logo"
     title="Sikkim Skill University"
     class="affiliation-logo lazy-logo"
     width="200"
     height="200"
     loading="lazy"
     decoding="async">
                    </div>
                    <a href="https://ssu.ac.in/" target="_blank" rel="noopener" class="university-link">
                        <h5>Sikkim Skill University</h5>
                    </a>
                    <p>Equipping students with practical healthcare skills for roles where the course, employer and local rules allow.</p>
                    <div class="verification-badge">
                        <span class="irme-approval-badge irme-approval-badge--teal">
                            <?= irme_icon_screwdriver_wrench() ?>
                            Skills Development
                        </span>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6 affiliation-item" data-priority="2">
                <div class="university-card irme-approval-card text-center h-100">
                    <div class="logo-container mb-3">
                      <img src="<?= htmlspecialchars($bu . '/images/logos/Sunrise_University.webp', ENT_QUOTES, 'UTF-8') ?>"
     alt="Sunrise University logo"
     title="Sunrise University"
     class="affiliation-logo lazy-logo"
     width="200"
     height="201"
     loading="lazy"
     decoding="async">
                    </div>
                    <a href="https://www.sunriseuniversity.in" target="_blank" rel="noopener" class="university-link">
                        <h5>Sunrise University</h5>
                    </a>
                    <p>Providing recognized qualifications that open doors for better career prospects in healthcare.</p>
                    <div class="verification-badge">
                        <span class="irme-approval-badge irme-approval-badge--orange">
                            <?= irme_icon_award() ?>
                            Recognized Degrees
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 irme-approval-stats">
            <div class="col-6 col-md-3">
                <div class="stat-card irme-stat-card text-center">
                    <div class="stat-icon mb-3">
                        <?= irme_icon_university_stat() ?>
                    </div>
                    <h3>6+</h3>
                    <p>Academic References</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card irme-stat-card text-center">
                    <div class="stat-icon mb-3">
                        <?= irme_icon_globe_stat() ?>
                    </div>
                    <h3>Info</h3>
                    <p>Admission Guidance</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card irme-stat-card text-center">
                    <div class="stat-icon mb-3">
                        <?= irme_icon_certificate_stat() ?>
                    </div>
                    <h3>Verify</h3>
                    <p>Document Checks</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card irme-stat-card text-center">
                    <div class="stat-icon mb-3">
                        <?= irme_icon_handshake_stat() ?>
                    </div>
                    <h3>Care</h3>
                    <p>Student Support</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="approvals-section" class="irme-registration-section">
    <div class="container">
        <div class="irme-approvals-head">
            <p class="irme-section-kicker">Before you apply</p>
            <h2 class="irme-section-title">Registration Guidance</h2>
            <p class="irme-section-lede">Registration, employment and practice permissions depend on the course, applicable rules, employer requirements and the applicant's location.</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="approval-card irme-guidance-card h-100">
                    <div class="irme-guidance-card__top">
                        <div class="icon-wrapper irme-guidance-icon irme-guidance-icon--navy">
                            <?= irme_icon_clipboard_check() ?>
                        </div>
                        <h5>Paramedical Council Registration</h5>
                    </div>
                    <p>Applicants should verify whether their selected program supports the registration pathway required for their state, employer or professional goal.</p>
                    <div class="approval-features">
                        <div class="feature-item">Eligibility Review</div>
                        <div class="feature-item">Document Guidance</div>
                        <div class="feature-item">Applicant Verification</div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="approval-card irme-guidance-card h-100">
                    <div class="irme-guidance-card__top">
                        <div class="icon-wrapper irme-guidance-icon irme-guidance-icon--teal">
                            <?= irme_icon_building_approval() ?>
                        </div>
                        <h5>State-Level Registration</h5>
                    </div>
                    <p>State-level requirements vary. Students should confirm current rules with the relevant authority before relying on any registration or job pathway.</p>
                    <div class="approval-features">
                        <div class="feature-item">State Rule Review</div>
                        <div class="feature-item">Current Requirement Checks</div>
                        <div class="feature-item">Local Guidance</div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="approval-card irme-guidance-card h-100">
                    <div class="irme-guidance-card__top">
                        <div class="icon-wrapper irme-guidance-icon irme-guidance-icon--orange">
                            <?= irme_icon_globe_approval() ?>
                        </div>
                        <h5>Career Pathway Guidance</h5>
                    </div>
                    <p>IRME counselling helps applicants compare course scope, documents and next steps before admission decisions are finalized.</p>
                    <div class="approval-features">
                        <div class="feature-item">Scope Awareness</div>
                        <div class="feature-item">Course Comparison</div>
                        <div class="feature-item">Counselling Support</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="irme-verify-banner">
            <figure class="irme-verify-banner__media">
                <?php
                  $verifyFacultyFile = dirname(__DIR__) . '/images/home/trust-faculty.webp';
                  $verifyFacultyVer = is_file($verifyFacultyFile) ? (string) filemtime($verifyFacultyFile) : '1';
                ?>
                <img
                  src="<?= htmlspecialchars($bu . '/images/home/trust-faculty.webp?v=' . $verifyFacultyVer, ENT_QUOTES, 'UTF-8') ?>"
                  alt="Indian woman faculty doctor in a white coat holding a clipboard before IRME applicant verification"
                  title="IRME applicant verification recommended before admission"
                  width="720"
                  height="1080"
                  loading="lazy"
                  decoding="async"
                >
            </figure>
            <div class="irme-verify-banner__body">
                <p class="irme-section-kicker">Applicant check</p>
                <h6>Applicant Verification Recommended</h6>
                <p>Students should verify recognition, registration and employment eligibility for their selected course, state and intended role before admission.</p>
                <a class="irme-verify-banner__btn" href="<?= htmlspecialchars($bu . '/verify_student.php', ENT_QUOTES, 'UTF-8') ?>">Verify Certificate</a>
            </div>
        </div>
    </div>
</section>

<!-- Approvals-specific JS: deferred + idle-scheduled (see js/approvals.min.js) -->
<script src="<?= htmlspecialchars($BASE_URL . '/js/approvals.min.js?v=' . IRME_CSS_VER, ENT_QUOTES, 'UTF-8') ?>" defer></script>
