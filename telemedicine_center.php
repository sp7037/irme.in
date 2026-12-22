<?php
/**
 * Telemedicine Center (TMC) setup — proposal, offer, and contact CTAs.
 * Live TMC onboarding: https://telemedicine.irme.in/tmc
 */
$tmPortal = 'https://telemedicine.irme.in';
$tmUrls = [
    'home'    => $tmPortal . '/',
    'tmc'     => $tmPortal . '/tmc',
    'patient' => $tmPortal . '/register/patient',
    'join'    => $tmPortal . '/join-irme',
];

$pageTitle = 'Open Your Telemedicine Center (TMC) | Proposal, Offer & Registration | IRME';
$pageDescription = 'Start a registered IRME Telemedicine Center (TMC): 5-year approval, turnkey setup, doctor panel, branding support, and special consultancy offer. WhatsApp for proposal or apply via telemedicine.irme.in.';
$pageKeywords = 'telemedicine center setup, TMC registration, open telemedicine clinic, telemedicine center proposal, IRME TMC offer, digital healthcare India';

if (!isset($BASE_URL)) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $BASE_URL = (stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false) ? '/irme.in' : '';
}
$bu = rtrim((string) $BASE_URL, '/');

require_once __DIR__ . '/include/telemedicine_brand.php';
$tmBrand = irme_telemedicine_brand_paths($bu);
$extraHeadTags = '<link rel="preload" as="image" href="' . htmlspecialchars($tmBrand['hero'], ENT_QUOTES, 'UTF-8') . '" type="image/webp" fetchpriority="high">';

$waTmcRegister = irme_tmc_center_whatsapp_url('register');
$waTmcProposal = irme_tmc_center_whatsapp_url('proposal');
$waTmcOffer = irme_tmc_center_whatsapp_url('offer');

include __DIR__ . '/include/head.php';
include __DIR__ . '/include/header.php';
?>

<nav aria-label="breadcrumb" class="bg-light py-2 border-bottom">
    <div class="container">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= htmlspecialchars($bu, ENT_QUOTES, 'UTF-8') ?>/index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="<?= htmlspecialchars($bu, ENT_QUOTES, 'UTF-8') ?>/telemedicine.php">Telemedicine</a></li>
            <li class="breadcrumb-item active" aria-current="page">Open Telemedicine Center</li>
        </ol>
    </div>
</nav>

<!-- Hero -->
<section class="tm-tmc-hero tm-brand-hero course-hero-gov py-4 py-lg-5" aria-labelledby="tmc-hero-heading">
    <div class="container">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-6 order-2 order-lg-1">
                <img src="<?= htmlspecialchars($tmBrand['logo_horizontal'], ENT_QUOTES, 'UTF-8') ?>"
                     alt="IRME Telemedicine logo" title="IRME Telemedicine Center Setup Program" class="tm-tmc-hero-logo img-fluid mb-3" width="300" height="128" fetchpriority="high" decoding="async">
                <p class="tm-brand-hero-eyebrow mb-2">TMC setup programme</p>
                <h1 id="tmc-hero-heading" class="course-hero-title h2 mb-3">Telemedicine Center Setup Program</h1>
                <p class="course-hero-lead mb-4">
                    IRME Institute’s Telemedicine Center Setup Program is designed to empower healthcare entrepreneurs.
                    By establishing a Telemedicine Center, you’ll contribute to making healthcare more accessible and
                    affordable across communities.
                </p>
                <div class="tm-tmc-cta-stack d-grid gap-2 d-sm-flex flex-sm-wrap mb-3">
                    <a class="btn btn-success btn-lg" href="<?= htmlspecialchars($waTmcRegister, ENT_QUOTES, 'UTF-8') ?>"
                       target="_blank" rel="noopener noreferrer"
                       onclick="typeof trackWhatsAppClick === 'function' && trackWhatsAppClick('tmc_center_hero_wa')">
                        <i class="fab fa-whatsapp me-2" aria-hidden="true"></i>WhatsApp — become a registered TMC
                    </a>
                    <a class="btn btn-outline-primary btn-lg" href="<?= htmlspecialchars($tmUrls['tmc'], ENT_QUOTES, 'UTF-8') ?>"
                       target="_blank" rel="noopener noreferrer">
                        <i class="fas fa-external-link-alt me-2" aria-hidden="true"></i>View TMC proposal online
                    </a>
                </div>
                <p class="small text-muted mb-0">
                    Prefer a call back? <a href="<?= htmlspecialchars($bu, ENT_QUOTES, 'UTF-8') ?>/enquiry.php">Submit course enquiry</a>
                    or apply via <a href="<?= htmlspecialchars($bu, ENT_QUOTES, 'UTF-8') ?>/apply_now.php?context=telemedicine_center">TMC application form</a>.
                </p>
            </div>
            <div class="col-lg-6 order-1 order-lg-2">
                <figure class="tm-hero-figure mb-0">
                    <?php
                    tm_render_hero_picture($tmBrand, [
                        'class' => 'tm-hero-banner img-fluid w-100',
                        'alt' => 'IRME Telemedicine Center — assisted consultation with coordinator, patient, and online doctor',
                        'loading' => 'eager',
                        'fetchpriority' => 'high',
                    ]);
                    ?>
                </figure>
            </div>
        </div>
    </div>
</section>

<!-- Offer highlights (from main telemedicine programme) -->
<section class="tm-tmc-offer py-4 bg-light border-bottom" aria-labelledby="tmc-offer-heading">
    <div class="container">
        <h2 id="tmc-offer-heading" class="h4 mb-3" style="color:#0b3d91;">TMC proposal &amp; special offer</h2>
        <p class="text-muted mb-4">Turnkey Telemedicine Center (TMC) setup with IRME guidance—aligned with assisted telemedicine for rural and semi-urban India.</p>
        <div class="row g-3">
            <?php
            $tmcOffers = [
                ['5-Year Approval', 'Guaranteed operational license'],
                ['Complete Guidance', 'From setup to management'],
                ['Affordable Setup', 'Minimal cost; technology & branding assistance'],
                ['Renowned Doctors', 'Consultations by acclaimed specialists'],
                ['Free Consultations', '10 free sessions per month'],
                ['No Medical License Needed', 'Operate without a medical degree'],
                ['Institute Registration', 'NOC and registration provided'],
                ['Branding & Advertisement', 'Marketing strategy support'],
                ['Flexible Infrastructure', 'Use your existing setup'],
                ['Government Support', 'Aligns with healthcare initiatives'],
                ['Special Offer', '50% off consultancy fees for early applicants'],
            ];
            foreach ($tmcOffers as $offer) :
                ?>
            <div class="col-md-6 col-lg-4">
                <div class="tm-offer-tile h-100 border rounded-3 p-3 bg-white">
                    <strong class="d-block mb-1" style="color:#0b3d91;"><?= htmlspecialchars($offer[0], ENT_QUOTES, 'UTF-8') ?></strong>
                    <span class="small text-muted"><?= htmlspecialchars($offer[1], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <blockquote class="tm-quote border-start border-4 border-danger ps-3 py-2 mt-4 mb-4">
            <p class="mb-0 fw-semibold text-danger">“झोला छाप डॉक्टर कहलाने और बनने से बचें, अपना क्लिनिक गर्व के साथ चलाएं।”</p>
        </blockquote>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-success" href="<?= htmlspecialchars($waTmcProposal, ENT_QUOTES, 'UTF-8') ?>"
               target="_blank" rel="noopener noreferrer"
               onclick="typeof trackWhatsAppClick === 'function' && trackWhatsAppClick('tmc_center_offer_wa')">
                <i class="fab fa-whatsapp me-1" aria-hidden="true"></i>WhatsApp — send me the TMC proposal
            </a>
            <a class="btn btn-primary" href="<?= htmlspecialchars($tmUrls['tmc'], ENT_QUOTES, 'UTF-8') ?>"
               target="_blank" rel="noopener noreferrer">
                Explore full TMC details on telemedicine.irme.in
            </a>
        </div>
    </div>
</section>

<main class="telemedicine-center-info py-5">
    <div class="container">
        <div class="row g-4">
            <!-- How to Apply + Branding -->
            <div class="col-lg-6">
                <div class="card tm-content-card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h2 class="h4 mb-3"><i class="fas fa-pen text-primary me-2" aria-hidden="true"></i>How to Apply</h2>
                        <p>Our streamlined application process ensures that you can quickly begin your journey:</p>
                        <ol class="list-group list-group-numbered mb-0">
                            <li class="list-group-item">Fill out the application form on our website.</li>
                            <li class="list-group-item">Submit the necessary documents, including identity proof, address proof, and qualification certificates.</li>
                            <li class="list-group-item">Our team will review your application and contact you for verification and onboarding.</li>
                            <li class="list-group-item">Upon successful verification, you’ll receive training and support to launch your center.</li>
                        </ol>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card tm-content-card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h2 class="h4 mb-3"><i class="fas fa-bullhorn text-success me-2" aria-hidden="true"></i>Branding &amp; Display</h2>
                        <p>Access resources to brand and promote your Telemedicine Center effectively. Full kits and onboarding assets are available on the dedicated platform:</p>
                        <ul class="list-unstyled mb-3 tm-branding-list">
                            <li><i class="fas fa-image text-success me-2" aria-hidden="true"></i>Center logo &amp; clinic banners</li>
                            <li><i class="fas fa-certificate text-success me-2" aria-hidden="true"></i>Membership certificate templates</li>
                            <li><i class="fas fa-file-medical text-success me-2" aria-hidden="true"></i>NOC &amp; compliance documents</li>
                            <li><i class="fas fa-mobile-alt text-success me-2" aria-hidden="true"></i>App screenshots &amp; display guides</li>
                        </ul>
                        <a class="btn btn-outline-success" href="<?= htmlspecialchars($tmUrls['tmc'], ENT_QUOTES, 'UTF-8') ?>"
                           target="_blank" rel="noopener noreferrer">
                            <i class="fas fa-download me-1" aria-hidden="true"></i>Get branding resources (telemedicine.irme.in)
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card tm-content-card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="h4 mb-3"><i class="fas fa-map-marker-alt text-danger me-2" aria-hidden="true"></i>Location for Telemedicine Center</h2>
                        <p class="mb-0">Choosing the right location for your center is crucial. Ensure it's safe, accessible, and visible to the community. Both urban and rural areas can benefit from telemedicine services.</p>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card tm-content-card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h2 class="h4 mb-3"><i class="fas fa-id-badge text-info me-2" aria-hidden="true"></i>Qualifications for Center Owners</h2>
                        <ul class="list-group list-group-flush tm-detail-list mb-0">
                            <li class="list-group-item"><strong>Educational Requirement:</strong> At least 10th Pass (No age restrictions).</li>
                            <li class="list-group-item"><strong>Basic Business Skills:</strong> Beneficial but not mandatory. Comprehensive training provided.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card tm-content-card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h2 class="h4 mb-3"><i class="fas fa-building text-warning me-2" aria-hidden="true"></i>Infrastructure Requirements</h2>
                        <p>Setting up a Telemedicine Center requires minimal investment:</p>
                        <ul class="list-group list-group-flush tm-detail-list mb-0">
                            <li class="list-group-item"><strong>Space:</strong> 200-300 sq. ft., divided into consultation and waiting areas.</li>
                            <li class="list-group-item"><strong>Internet:</strong> Reliable high-speed connection for seamless consultations.</li>
                            <li class="list-group-item"><strong>Devices:</strong> Computers/tablets with webcams, microphones, and audio systems.</li>
                            <li class="list-group-item"><strong>Furniture:</strong> Desks, chairs, and consultation tables.</li>
                            <li class="list-group-item"><strong>Power Backup:</strong> UPS or generator for uninterrupted power.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card tm-content-card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h2 class="h4 mb-3"><i class="fas fa-file-signature text-success me-2" aria-hidden="true"></i>Approval and Licensing</h2>
                        <p>Your Telemedicine Center will be fully licensed and compliant:</p>
                        <ul class="list-group list-group-flush tm-detail-list mb-0">
                            <li class="list-group-item"><strong>5-Year License:</strong> Guaranteed operational license.</li>
                            <li class="list-group-item"><strong>Registration:</strong> NOC and registration provided by IRME.</li>
                            <li class="list-group-item"><strong>Compliance:</strong> Adherence to patient care and data security standards.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card tm-content-card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h2 class="h4 mb-3"><i class="fas fa-user-md text-secondary me-2" aria-hidden="true"></i>Doctors on Panel</h2>
                        <p>Our centers are supported by experienced doctors, including specialists:</p>
                        <ul class="list-inline mb-0">
                            <li class="list-inline-item badge bg-light text-dark border me-1 mb-1">General Medicine</li>
                            <li class="list-inline-item badge bg-light text-dark border me-1 mb-1">Pediatrics</li>
                            <li class="list-inline-item badge bg-light text-dark border me-1 mb-1">Mental Health</li>
                            <li class="list-inline-item badge bg-light text-dark border me-1 mb-1">Chronic Disease Management</li>
                            <li class="list-inline-item badge bg-light text-dark border me-1 mb-1">Specialist Consultations</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card tm-content-card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h2 class="h4 mb-3"><i class="fas fa-network-wired text-dark me-2" aria-hidden="true"></i>Association with Professionals</h2>
                        <p>Join an extensive network of telemedicine professionals with:</p>
                        <ul class="list-group list-group-flush tm-detail-list mb-0">
                            <li class="list-group-item">Continuous learning and development opportunities.</li>
                            <li class="list-group-item">Access to the latest digital healthcare innovations.</li>
                            <li class="list-group-item">Networking events and professional support.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card tm-content-card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h2 class="h4 mb-3"><i class="fas fa-balance-scale text-muted me-2" aria-hidden="true"></i>Legal and Business Benefits</h2>
                        <ul class="list-group list-group-flush tm-detail-list mb-0">
                            <li class="list-group-item">Legal protection and regulatory compliance.</li>
                            <li class="list-group-item">Data privacy and security adherence.</li>
                            <li class="list-group-item">Full support for a regulated and secure practice.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card tm-content-card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="h4 mb-3"><i class="fas fa-chart-line text-danger me-2" aria-hidden="true"></i>The Future of Telemedicine</h2>
                        <p>Telemedicine is revolutionizing healthcare. Investing now positions you at the forefront of this growing industry.</p>
                        <p class="mb-0">Join us in transforming healthcare and making a real difference in people’s lives.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom conversion band -->
        <section class="tm-tmc-cta-band text-center mt-5 p-4 p-md-5 rounded-3" aria-labelledby="tmc-cta-heading">
            <h2 id="tmc-cta-heading" class="h4 text-white mb-2">Ready to open your registered Telemedicine Center?</h2>
            <p class="text-white mb-4 opacity-90">Chat with our team on WhatsApp for the TMC proposal, offer, and step-by-step registration—or start on the live platform.</p>
            <div class="d-grid gap-2 d-md-flex flex-md-wrap justify-content-center">
                <a class="btn btn-success btn-lg px-4" href="<?= htmlspecialchars($waTmcRegister, ENT_QUOTES, 'UTF-8') ?>"
                   target="_blank" rel="noopener noreferrer"
                   onclick="typeof trackWhatsAppClick === 'function' && trackWhatsAppClick('tmc_center_footer_wa')">
                    <i class="fab fa-whatsapp me-2" aria-hidden="true"></i>WhatsApp — TMC registration guide
                </a>
                <a class="btn btn-light btn-lg px-4" href="<?= htmlspecialchars($waTmcOffer, ENT_QUOTES, 'UTF-8') ?>"
                   target="_blank" rel="noopener noreferrer"
                   onclick="typeof trackWhatsAppClick === 'function' && trackWhatsAppClick('tmc_center_footer_offer')">
                    <i class="fab fa-whatsapp me-2 text-success" aria-hidden="true"></i>Ask about the special offer
                </a>
                <a class="btn btn-outline-light btn-lg px-4" href="<?= htmlspecialchars($tmUrls['tmc'], ENT_QUOTES, 'UTF-8') ?>"
                   target="_blank" rel="noopener noreferrer">
                    <i class="fas fa-external-link-alt me-2" aria-hidden="true"></i>telemedicine.irme.in/tmc
                </a>
                <a class="btn btn-outline-light btn-lg px-4" href="<?= htmlspecialchars($bu, ENT_QUOTES, 'UTF-8') ?>/apply_now.php?context=telemedicine_center">
                    <i class="fas fa-pencil-alt me-2" aria-hidden="true"></i>Apply on IRME
                </a>
                <a class="btn btn-outline-light btn-lg px-4" href="<?= htmlspecialchars($bu, ENT_QUOTES, 'UTF-8') ?>/enquiry.php">
                    <i class="fas fa-envelope me-2" aria-hidden="true"></i>Course enquiry
                </a>
            </div>
        </section>
    </div>
</main>

<!-- Sticky mobile WhatsApp -->
<div class="tm-tmc-sticky-wa d-md-none" role="region" aria-label="Quick WhatsApp contact">
    <a href="<?= htmlspecialchars($waTmcRegister, ENT_QUOTES, 'UTF-8') ?>"
       target="_blank" rel="noopener noreferrer"
       onclick="typeof trackWhatsAppClick === 'function' && trackWhatsAppClick('tmc_center_sticky')">
        <i class="fab fa-whatsapp me-2" aria-hidden="true"></i>Become a registered TMC — WhatsApp
    </a>
</div>

<style>
.tm-tmc-hero { background: linear-gradient(180deg, #f8fafc 0%, #fff 100%); border-bottom: 1px solid rgba(11, 61, 145, 0.08); }
.tm-tmc-hero-logo { max-width: min(300px, 100%); height: auto; }
.tm-tmc-cta-stack .btn { min-height: 48px; }
.tm-offer-tile { transition: box-shadow 0.2s; }
.tm-offer-tile:hover { box-shadow: 0 6px 16px rgba(11, 61, 145, 0.1); }
.tm-content-card { border-radius: 12px; }
.tm-detail-list .list-group-item { border-color: rgba(0,0,0,0.06); padding-left: 0; padding-right: 0; }
.tm-quote { background: #fff8f8; border-radius: 0 8px 8px 0; }
.tm-tmc-cta-band {
    background: linear-gradient(135deg, #0b3d91 0%, #1a5490 100%);
    box-shadow: 0 8px 24px rgba(11, 61, 145, 0.2);
}
.tm-tmc-sticky-wa {
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    z-index: 1030;
    padding: 10px 12px;
    background: #25D366;
    box-shadow: 0 -4px 12px rgba(0,0,0,0.15);
}
.tm-tmc-sticky-wa a {
    display: block;
    text-align: center;
    color: #fff;
    font-weight: 700;
    text-decoration: none;
    font-size: 0.95rem;
}
.tm-hero-figure picture, .tm-hero-figure .tm-hero-banner { display: block; width: 100%; }
.tm-hero-banner { width: 100%; height: auto; object-fit: contain; }
.tm-hero-figure {
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 12px 40px rgba(11, 61, 145, 0.15);
    border: 1px solid rgba(11, 61, 145, 0.1);
}
@media (max-width: 767.98px) {
    main.telemedicine-center-info { padding-bottom: 4.5rem; }
    .tm-tmc-cta-stack .btn { width: 100%; }
}
</style>

<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'WebPage',
    'name' => $pageTitle,
    'description' => $pageDescription,
    'url' => 'https://irme.in/telemedicine_center.php',
    'about' => [
        '@type' => 'Service',
        'name' => 'IRME Telemedicine Center Setup',
        'provider' => ['@type' => 'Organization', 'name' => 'IRME Institute', 'url' => 'https://irme.in/'],
        'url' => $tmUrls['tmc'],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>

<?php include __DIR__ . '/include/footer.php'; ?>
<?php include __DIR__ . '/include/foot.php'; ?>
