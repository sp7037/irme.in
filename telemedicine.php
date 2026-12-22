<?php
/**
 * IRME Telemedicine hub (irme.in) — overview, admission paths, and links to the dedicated platform.
 * Full course/center detail and live consultations: https://telemedicine.irme.in/
 */
$tmPortal = 'https://telemedicine.irme.in';
$tmUrls = [
    'home'    => $tmPortal . '/',
    'patient' => $tmPortal . '/register/patient',
    'tmc'     => $tmPortal . '/tmc',
    'doctor'  => $tmPortal . '/join/doctor',
    'join'    => $tmPortal . '/join-irme',
    'login'   => $tmPortal . '/login',
];

$pageTitle = 'Telemedicine Course Admission 2026 – Fees, Eligibility, Duration & Career Scope | IRME';
$pageDescription = 'Telemedicine admission 2026 at IRME: Certificate in Telemedicine Assistant, Telemedicine Center (TMC) setup, fees, eligibility, and career scope. Explore the live platform at telemedicine.irme.in or enquire on IRME.';
$pageKeywords = 'Telemedicine admission 2026, telemedicine fees, telemedicine eligibility, telehealth training, IRME Institute, TMC setup, telemedicine career, telemedicine.irme.in';
$pageImage = '/images/logo-horizontal-dark.png';
$pageImageAlt = 'IRME Telemedicine logo for certificate training and Telemedicine Center setup';

$courseName = 'Telemedicine Course Admission 2026';
$courseAbbr = 'Telemedicine';
$courseIcon = 'TMC';
$courseDuration = '6 Months (Certificate)';
$courseDescription = 'Explore 2026 telemedicine admission at IRME with clarity on fees, eligibility, and duration—whether you want remote-care skills or a centre setup. Use our dedicated telemedicine platform for course detail, TMC proposals, and live consultations.';
$courseTrustGuidanceName = 'Telemedicine';
$courseHeroUrgencyLine = 'Telemedicine admission & TMC intake for 2026 — get guidance before deadlines close.';
$atfPlaceLabel = 'India';

if (!isset($BASE_URL)) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $BASE_URL = (stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false) ? '/irme.in' : '';
}
$bu = rtrim((string) $BASE_URL, '/');
require_once __DIR__ . '/include/telemedicine_brand.php';
$tmBrand = irme_telemedicine_brand_paths($bu);
$extraHeadTags = '<link rel="preload" as="image" href="' . htmlspecialchars($tmBrand['hero'], ENT_QUOTES, 'UTF-8') . '" type="image/webp" fetchpriority="high">';

include __DIR__ . '/include/head.php';
include __DIR__ . '/include/header.php';
?>

<nav aria-label="breadcrumb" class="bg-light py-2 border-bottom">
    <div class="container">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= htmlspecialchars($BASE_URL ?? '', ENT_QUOTES, 'UTF-8') ?>/index.php">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Telemedicine</li>
        </ol>
    </div>
</nav>

<?php include __DIR__ . '/include/telemedicine-hero.php'; ?>

<!-- Dedicated platform hub (SEO + conversion to telemedicine.irme.in) -->
<section class="tm-portal-hub py-4" aria-labelledby="tm-portal-heading">
    <div class="container">
        <div class="tm-portal-banner border rounded-3 p-4 p-md-5">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <img src="<?= htmlspecialchars($tmBrand['logo_horizontal'], ENT_QUOTES, 'UTF-8') ?>"
                         alt="IRME Telemedicine logo"
                         title="IRME Telemedicine Program"
                         class="tm-portal-logo img-fluid mb-3"
                         width="320" height="137"
                         loading="lazy"
                         decoding="async">
                    <p class="tm-portal-eyebrow mb-2">Official digital platform</p>
                    <h2 id="tm-portal-heading" class="h4 mb-3">Course detail, TMC setup &amp; live consultations</h2>
                    <p class="mb-3 mb-lg-0 text-muted">
                        Programme depth, Telemedicine Center (TMC) proposals, doctor onboarding, and the assisted consultation
                        workflow are hosted on our dedicated portal. This page summarises admission at IRME; use the platform for
                        full specifications and to start a consultation.
                    </p>
                </div>
                <div class="col-lg-4">
                    <div class="d-grid gap-2">
                        <a class="btn btn-primary btn-lg" href="<?= htmlspecialchars($tmUrls['home'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                            <i class="fas fa-external-link-alt me-2" aria-hidden="true"></i>Visit telemedicine.irme.in
                        </a>
                        <a class="btn btn-outline-primary" href="<?= htmlspecialchars($tmUrls['patient'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                            Start a consultation
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mt-1 tm-portal-quicklinks" role="navigation" aria-label="Telemedicine platform quick links">
            <div class="col-6 col-md-4 col-lg-2">
                <a class="tm-quicklink-card" href="<?= htmlspecialchars($tmUrls['join'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                    <i class="fas fa-graduation-cap" aria-hidden="true"></i>
                    <span>Course &amp; training paths</span>
                </a>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <a class="tm-quicklink-card" href="<?= htmlspecialchars($tmUrls['tmc'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                    <i class="fas fa-clinic-medical" aria-hidden="true"></i>
                    <span>TMC center setup</span>
                </a>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <a class="tm-quicklink-card" href="<?= htmlspecialchars($tmUrls['doctor'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                    <i class="fas fa-user-md" aria-hidden="true"></i>
                    <span>Join as doctor</span>
                </a>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <a class="tm-quicklink-card" href="<?= htmlspecialchars($tmUrls['patient'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                    <i class="fas fa-video" aria-hidden="true"></i>
                    <span>Patient consultation</span>
                </a>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <a class="tm-quicklink-card" href="<?= htmlspecialchars($tmUrls['login'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                    <i class="fas fa-sign-in-alt" aria-hidden="true"></i>
                    <span>Sign in</span>
                </a>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <a class="tm-quicklink-card tm-quicklink-card--local" href="enquiry.php">
                    <i class="fas fa-envelope" aria-hidden="true"></i>
                    <span>IRME course enquiry</span>
                </a>
            </div>
        </div>
    </div>
</section>

<main class="telemedicine-program py-5">
    <div class="container">
        <div class="row justify-content-center mb-5">
            <div class="col-lg-10 text-center">
                <img src="<?= htmlspecialchars($tmBrand['logo_horizontal'], ENT_QUOTES, 'UTF-8') ?>"
                     alt="IRME Telemedicine logo" title="IRME Telemedicine Program" class="img-fluid mb-3 tm-section-logo" width="280" height="120" loading="lazy" decoding="async">
                <p class="lead text-muted mb-0">
                    Two admission pathways at IRME—<strong>Certificate in Telemedicine Assistant</strong> and
                    <strong>Open Your Own Telemedicine Center</strong>—with structured guidance from enquiry to onboarding.
                </p>
            </div>
        </div>

        <!-- Certificate in Telemedicine Assistant (all original content preserved) -->
        <article class="mb-5" id="telemedicine-certificate">
            <div class="card tm-program-card border-0 shadow-sm h-100">
                <div class="card-body p-4 p-md-5">
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                        <span class="tm-program-badge"><i class="fas fa-certificate me-1" aria-hidden="true"></i>Certificate programme</span>
                        <img src="<?= htmlspecialchars($tmBrand['logo_horizontal'], ENT_QUOTES, 'UTF-8') ?>"
                             alt="IRME Telemedicine logo" title="Certificate in Telemedicine Assistant" class="tm-card-inline-logo tm-card-inline-logo--on-light" width="180" height="77" loading="lazy" decoding="async">
                    </div>
                    <h2 class="h3 mb-3"><i class="fas fa-laptop-medical text-primary me-2" aria-hidden="true"></i>Certificate in Telemedicine Assistant</h2>
                    <p class="mb-4">Our Certificate in Telemedicine Assistant empowers healthcare professionals and aspiring entrepreneurs with the skills to deliver healthcare through advanced digital platforms. Learn the essentials of telemedicine practice, including technical, ethical, and clinical aspects.</p>

                    <h3 class="h5 mb-3 text-secondary">Course Highlights:</h3>
                    <ul class="list-group list-group-flush mb-4 tm-detail-list">
                        <li class="list-group-item"><strong>Duration:</strong> 6 Months</li>
                        <li class="list-group-item"><strong>Eligibility:</strong> 10th Pass (Age No Bar)</li>
                        <li class="list-group-item"><strong>Course Content:</strong>
                            <ul class="mt-2 mb-0">
                                <li>Introduction to Telemedicine: History, benefits, and evolution</li>
                                <li>Telemedicine Technologies: Platforms, devices, and software</li>
                                <li>Clinical Applications: Uses in primary care, mental health, etc.</li>
                                <li>Legal &amp; Ethical Considerations: Regulations and data privacy</li>
                                <li>Data Security and Privacy: Techniques to secure patient information</li>
                                <li>Implementation &amp; Management: Strategies for efficient service delivery</li>
                                <li>Communication Skills: Training for virtual patient interactions</li>
                                <li>Future Trends: AI, mobile health, and emerging technologies</li>
                            </ul>
                        </li>
                    </ul>

                    <div class="tm-action-row d-flex flex-wrap gap-2">
                        <a href="telemedicine_course.php" class="btn btn-outline-primary">
                            <i class="fas fa-book-open me-1" aria-hidden="true"></i>Know more (IRME)
                        </a>
                        <a href="<?= htmlspecialchars($tmUrls['join'], ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary" target="_blank" rel="noopener noreferrer">
                            <i class="fas fa-external-link-alt me-1" aria-hidden="true"></i>Course detail on telemedicine.irme.in
                        </a>
                        <a href="apply_now_tcertificate.php" class="btn btn-outline-secondary">
                            <i class="fas fa-edit me-1" aria-hidden="true"></i>Inquire or apply (certificate)
                        </a>
                        <a href="enquiry.php" class="btn btn-dark">
                            <i class="fas fa-envelope me-1" aria-hidden="true"></i>General enquiry
                        </a>
                    </div>
                </div>
            </div>
        </article>

        <!-- Open Your Own Telemedicine Center (all original content preserved) -->
        <article class="mb-5" id="telemedicine-center">
            <div class="card tm-program-card border-0 shadow-sm h-100 overflow-hidden">
                <div class="tm-card-hero-strip" aria-hidden="true">
                    <?php
                    tm_render_hero_picture($tmBrand, [
                        'class' => 'tm-card-hero-strip-img',
                        'alt' => '',
                        'width' => 1200,
                        'height' => 675,
                        'loading' => 'lazy',
                    ]);
                    ?>
                </div>
                <div class="card-body p-4 p-md-5">
                    <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                        <span class="tm-program-badge tm-program-badge--center"><i class="fas fa-hospital me-1" aria-hidden="true"></i>TMC programme</span>
                        <img src="<?= htmlspecialchars($tmBrand['logo_horizontal'], ENT_QUOTES, 'UTF-8') ?>"
                             alt="IRME Telemedicine logo" title="Open Your Own Telemedicine Center" class="tm-card-inline-logo" width="200" height="86" loading="lazy" decoding="async">
                    </div>
                    <h2 class="h3 mb-3"><i class="fas fa-hospital-alt text-success me-2" aria-hidden="true"></i>Open Your Own Telemedicine Center</h2>
                    <p class="mb-4">Set up a Telemedicine Center with our turnkey solution, guided by expert support. Suitable for non-medical professionals, our program helps you establish a center that aligns with government healthcare initiatives.</p>

                    <h3 class="h5 mb-3 text-secondary">Program Benefits:</h3>
                    <ul class="list-group list-group-flush mb-4 tm-detail-list">
                        <li class="list-group-item"><strong>5-Year Approval:</strong> Guaranteed operational license</li>
                        <li class="list-group-item"><strong>Complete Guidance:</strong> From setup to management</li>
                        <li class="list-group-item"><strong>Affordable Setup:</strong> Minimal cost, with technology and branding assistance</li>
                        <li class="list-group-item"><strong>Renowned Doctors:</strong> Consultations by acclaimed specialists</li>
                        <li class="list-group-item"><strong>Free Consultations:</strong> 10 free sessions per month</li>
                        <li class="list-group-item"><strong>No Medical License Needed:</strong> Operate without a medical degree</li>
                        <li class="list-group-item"><strong>Institute Registration:</strong> NOC and registration provided</li>
                        <li class="list-group-item"><strong>Branding &amp; Advertisement:</strong> Support for marketing strategies</li>
                        <li class="list-group-item"><strong>Flexible Infrastructure:</strong> Use your existing setup</li>
                        <li class="list-group-item"><strong>Government Support:</strong> Aligns with healthcare initiatives</li>
                        <li class="list-group-item"><strong>Special Offer:</strong> 50% off consultancy fees for early applicants</li>
                    </ul>

                    <blockquote class="tm-quote border-start border-4 border-danger ps-3 py-2 mb-4">
                        <p class="mb-0 fw-semibold text-danger">“झोला छाप डॉक्टर कहलाने और बनने से बचें, अपना क्लिनिक गर्व के साथ चलाएं।”</p>
                    </blockquote>

                    <div class="tm-action-row d-flex flex-wrap gap-2">
                        <a href="telemedicine_center.php" class="btn btn-outline-success">
                            <i class="fas fa-info-circle me-1" aria-hidden="true"></i>Know more (IRME)
                        </a>
                        <a href="<?= htmlspecialchars($tmUrls['tmc'], ENT_QUOTES, 'UTF-8') ?>" class="btn btn-success" target="_blank" rel="noopener noreferrer">
                            <i class="fas fa-external-link-alt me-1" aria-hidden="true"></i>TMC proposal &amp; setup on telemedicine.irme.in
                        </a>
                        <a href="apply_now.php?context=telemedicine_center" class="btn btn-outline-primary">
                            <i class="fas fa-pencil-square me-1" aria-hidden="true"></i>Apply for Telemedicine Center
                        </a>
                        <a href="enquiry.php" class="btn btn-dark">
                            <i class="fas fa-envelope me-1" aria-hidden="true"></i>General enquiry
                        </a>
                    </div>
                </div>
            </div>
        </article>

        <!-- How the platform supports SEO goals: assisted telemedicine narrative -->
        <section class="tm-platform-overview section-spacing border rounded-3 p-4 p-md-5 bg-light" aria-labelledby="tm-platform-overview-heading">
            <h2 id="tm-platform-overview-heading" class="h4 mb-4" style="color:#003050;">Why IRME hosts telemedicine on a dedicated platform</h2>
            <div class="row g-4">
                <div class="col-md-6 col-lg-3">
                    <div class="tm-feature h-100">
                        <i class="fas fa-map-marker-alt fa-2x mb-2" style="color:#003050;" aria-hidden="true"></i>
                        <h3 class="h6">Rural &amp; semi-urban access</h3>
                        <p class="small text-muted mb-0">Telemedicine Centers (TMCs) offer assisted consultations for patients who need local support with registration, video visits, and follow-up—not smartphone-only care.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="tm-feature h-100">
                        <i class="fas fa-user-check fa-2x mb-2" style="color:#003050;" aria-hidden="true"></i>
                        <h3 class="h6">Verified doctor network</h3>
                        <p class="small text-muted mb-0">The live platform connects communities with verified clinicians for teleconsultation, prescriptions, and care plans where medically appropriate.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="tm-feature h-100">
                        <i class="fas fa-chalkboard-teacher fa-2x mb-2" style="color:#003050;" aria-hidden="true"></i>
                        <h3 class="h6">Training &amp; TMC operations</h3>
                        <p class="small text-muted mb-0">Certificate pathways and TMC onboarding are explained on <a href="<?= htmlspecialchars($tmUrls['join'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">telemedicine.irme.in</a>—ethics, privacy, and assisted workflows included.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="tm-feature h-100">
                        <i class="fas fa-heartbeat fa-2x mb-2" style="color:#003050;" aria-hidden="true"></i>
                        <h3 class="h6">Digital health alignment</h3>
                        <p class="small text-muted mb-0">IRME Telemedicine supports India’s broader digital health direction—expanding reach without replacing emergency or hospital care when required.</p>
                    </div>
                </div>
            </div>
            <p class="small text-muted mt-4 mb-0">
                <strong>Note:</strong> IRME Telemedicine is an independent initiative. This irme.in page provides admission overview and counselling;
                operational consultation, TMC registration, and programme depth are on
                <a href="<?= htmlspecialchars($tmUrls['home'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">telemedicine.irme.in</a>.
            </p>
        </section>

        <div class="text-center section-spacing">
            <p class="small fw-semibold text-danger mb-2">Telemedicine admission &amp; TMC intake — speak with our team for 2026 guidance.</p>
            <a href="enquiry.php" class="btn btn-lg px-5 py-3" style="background:#003050;border-color:#003050;color:#fff;">
                <i class="fas fa-envelope me-2" aria-hidden="true"></i>Course enquiry at IRME
            </a>
            <a href="<?= htmlspecialchars($tmUrls['home'], ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-primary btn-lg px-4 py-3 ms-0 ms-md-2 mt-2 mt-md-0" target="_blank" rel="noopener noreferrer">
                <i class="fas fa-external-link-alt me-2" aria-hidden="true"></i>Open telemedicine.irme.in
            </a>
        </div>
    </div>
</main>

<style>
.tm-brand-hero {
    background: linear-gradient(180deg, #f8fafc 0%, #fff 100%);
    border-bottom: 1px solid rgba(0, 48, 80, 0.08);
}
.tm-brand-logo { max-width: min(320px, 100%); height: auto; }
.tm-brand-hero-eyebrow {
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: #003050;
}
.tm-hero-figure {
    margin: 0;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 12px 40px rgba(0, 48, 80, 0.15);
    border: 1px solid rgba(0, 48, 80, 0.1);
}
.tm-hero-figure picture,
.tm-hero-figure .tm-hero-banner {
    display: block;
    width: 100%;
    line-height: 0;
}
.tm-hero-banner {
    width: 100%;
    height: auto;
    max-width: 100%;
    object-fit: contain;
    object-position: center;
}
.tm-portal-logo { max-width: min(320px, 100%); height: auto; }
.tm-section-logo { max-width: min(280px, 100%); height: auto; }
.tm-card-hero-strip {
    background: #eef3fb;
    line-height: 0;
}
.tm-card-hero-strip picture,
.tm-card-hero-strip .tm-card-hero-strip-img {
    display: block;
    width: 100%;
    margin: 0;
}
.tm-card-hero-strip-img {
    width: 100%;
    height: auto;
    max-width: 100%;
    object-fit: contain;
    object-position: center;
}
.tm-card-inline-logo {
    max-height: 36px;
    width: auto;
}
.tm-card-inline-logo--on-light { max-height: 32px; opacity: 0.95; }
.tm-program-card .tm-card-hero-strip + .card-body .tm-card-inline-logo {
    filter: drop-shadow(0 1px 2px rgba(255, 255, 255, 0.9));
}
@media (max-width: 991.98px) {
    .tm-hero-figure { margin-bottom: 0.5rem; }
}
.tm-portal-banner {
    background: linear-gradient(135deg, #f8fafc 0%, #eef3fb 100%);
    border-color: rgba(0, 48, 80, 0.12) !important;
}
.tm-portal-eyebrow {
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: #003050;
}
.tm-quicklink-card {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    gap: 0.5rem;
    min-height: 7.5rem;
    padding: 0.85rem;
    border: 1px solid rgba(11, 61, 145, 0.15);
    border-radius: 10px;
    background: #fff;
    color: #003050;
    text-decoration: none;
    font-size: 0.82rem;
    font-weight: 600;
    transition: box-shadow 0.2s, border-color 0.2s, transform 0.15s;
}
.tm-quicklink-card:hover {
    border-color: #003050;
    box-shadow: 0 6px 18px rgba(11, 61, 145, 0.12);
    color: #003050;
    transform: translateY(-2px);
}
.tm-quicklink-card i { font-size: 1.35rem; color: #003050; }
.tm-quicklink-card--local { background: #f8f9fa; }
.tm-program-card { border-radius: 12px; }
.tm-program-badge {
    display: inline-block;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 0.35rem 0.65rem;
    border-radius: 6px;
    background: rgba(11, 61, 145, 0.08);
    color: #003050;
}
.tm-program-badge--center {
    background: rgba(25, 135, 84, 0.1);
    color: #198754;
}
.tm-detail-list .list-group-item {
    border-color: rgba(0, 0, 0, 0.06);
    padding-left: 0;
    padding-right: 0;
}
.tm-quote { background: #fff8f8; border-radius: 0 8px 8px 0; }
.tm-action-row .btn { min-height: 44px; }
@media (max-width: 576px) {
    .tm-action-row .btn { width: 100%; }
}
</style>

<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'WebPage',
            'name' => $pageTitle,
            'description' => $pageDescription,
            'url' => 'https://irme.in/telemedicine.php',
            'isPartOf' => ['@type' => 'WebSite', 'name' => 'IRME Institute', 'url' => 'https://irme.in/'],
            'about' => ['@type' => 'Course', 'name' => 'Certificate in Telemedicine Assistant'],
        ],
        [
            '@type' => 'Organization',
            'name' => 'IRME Telemedicine',
            'url' => $tmUrls['home'],
            'logo' => 'https://irme.in/images/logo-stacked.png',
            'image' => 'https://irme.in/images/telemedicine/Hero_Image_TMC.webp',
            'parentOrganization' => ['@type' => 'EducationalOrganization', 'name' => 'IRME Institute', 'url' => 'https://irme.in/'],
        ],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>

<?php include __DIR__ . '/include/footer.php'; ?>
<?php include __DIR__ . '/include/foot.php'; ?>
