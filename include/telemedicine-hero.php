<?php
/**
 * Branded hero for telemedicine.php (logos + TMC banner from images/telemedicine/).
 */
require_once __DIR__ . '/telemedicine_brand.php';

if (!isset($BASE_URL)) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $BASE_URL = (stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false) ? '/irme.in' : '';
}
$bu = rtrim((string) $BASE_URL, '/');
if (!isset($tmBrand) || !is_array($tmBrand)) {
    $tmBrand = irme_telemedicine_brand_paths($bu);
}

$courseName = $courseName ?? 'Telemedicine Course Admission 2026';
$courseDescription = $courseDescription ?? '';
$courseTrustGuidanceName = $courseTrustGuidanceName ?? 'Telemedicine';
$courseHeroUrgencyLine = $courseHeroUrgencyLine ?? 'Limited seats for 2026 admission – Get guidance before deadlines close.';
$showAtfConversionBlock = $showAtfConversionBlock ?? true;

$tmHeroAlt = 'Assisted telemedicine consultation at an IRME Telemedicine Center — coordinator, patient, and online doctor';
?>
<section class="tm-brand-hero course-hero-gov py-4 py-lg-5" aria-labelledby="tm-brand-hero-heading">
    <div class="container">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-6 order-2 order-lg-1">
                <div class="tm-brand-hero-content">
                    <a href="<?= htmlspecialchars($bu . '/telemedicine.php', ENT_QUOTES, 'UTF-8') ?>" class="tm-brand-logo-link d-inline-block mb-3">
                        <img src="<?= htmlspecialchars($tmBrand['logo_horizontal'], ENT_QUOTES, 'UTF-8') ?>"
                             alt="IRME Telemedicine — Road to the Deserved and Medical Health Services"
                             title="IRME Telemedicine Program"
                             class="tm-brand-logo img-fluid"
                             width="320" height="137"
                             fetchpriority="high"
                             decoding="async">
                    </a>
                    <p class="tm-brand-hero-eyebrow mb-2">Certificate programme &amp; Telemedicine Center (TMC) setup</p>
                    <h1 id="tm-brand-hero-heading" class="course-hero-title h2 mb-3"><?= htmlspecialchars($courseName, ENT_QUOTES, 'UTF-8') ?></h1>
                    <?php if ($courseDescription !== '') : ?>
                    <p class="course-hero-lead mb-4"><?= htmlspecialchars($courseDescription, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>

                    <div class="irme-hero-trust border rounded-3 p-3 p-md-4 mb-3 bg-light">
                        <h2 class="h6 fw-bold mb-2">Get Admission Guidance for <?= htmlspecialchars($courseTrustGuidanceName, ENT_QUOTES, 'UTF-8') ?></h2>
                        <ul class="small mb-0 ps-3 irme-hero-trust-list">
                            <li>Eligibility &amp; Admission Support</li>
                            <li>Fees &amp; Course Guidance</li>
                            <li>Documentation Assistance</li>
                            <li>Career Counselling</li>
                        </ul>
                    </div>

                    <p class="small fw-semibold text-danger mb-3 mb-md-4"><?= htmlspecialchars($courseHeroUrgencyLine, ENT_QUOTES, 'UTF-8') ?></p>

                    <?php
                    if ($showAtfConversionBlock) {
                        require_once __DIR__ . '/seo_conversion_blocks.php';
                        render_seo_conversion_styles();
                        $atfPlaceLabel = isset($atfPlaceLabel) ? trim((string) $atfPlaceLabel) : IRME_ATF_DEFAULT_PLACE_LABEL;
                        if ($atfPlaceLabel === '') {
                            $atfPlaceLabel = IRME_ATF_DEFAULT_PLACE_LABEL;
                        }
                        if (!isset($atfCallbackHref)) {
                            $atfCallbackHref = seo_conv_base_href('/enquiry.php');
                        }
                        render_seo_atf_conversion_block(
                            $courseName,
                            $atfPlaceLabel,
                            $atfCallbackHref,
                            [
                                'show_apply_enquiry' => ($showAtfApplyEnquiry ?? true),
                                'buttons_only' => true,
                            ]
                        );
                    }
                    ?>
                </div>
            </div>
            <div class="col-lg-6 order-1 order-lg-2">
                <figure class="tm-hero-figure mb-0">
                    <?php
                    tm_render_hero_picture($tmBrand, [
                        'class' => 'tm-hero-banner img-fluid w-100',
                        'alt' => $tmHeroAlt,
                        'width' => 1200,
                        'height' => 675,
                        'loading' => 'eager',
                        'fetchpriority' => 'high',
                        'decoding' => 'async',
                    ]);
                    ?>
                </figure>
            </div>
        </div>
    </div>
</section>
