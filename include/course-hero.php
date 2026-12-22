<?php
/**
 * Course Hero Section Template (Gov Black/White Theme)
 * Usage: $courseName, $courseAbbr, $courseIcon, $courseDuration, $courseDescription
 * Pass these variables BEFORE including this file
 */

// Default fallback values
$courseName        = $courseName ?? 'Medical Course';
$courseAbbr        = $courseAbbr ?? 'CODE';
$courseIcon        = $courseIcon ?? '🏥';
$courseDuration    = $courseDuration ?? '1 Year';
$courseDescription = $courseDescription ?? 'Explore our comprehensive healthcare education program.';
// High-conversion layout: lead → trust → urgency → WhatsApp/Apply row only (see bems/cms_ed/dnys/bams)
$courseHeroConversionEnhanced = $courseHeroConversionEnhanced ?? false;
$courseTrustGuidanceName        = $courseTrustGuidanceName ?? $courseAbbr;
$courseHeroUrgencyLine          = $courseHeroUrgencyLine ?? 'Limited seats for 2026 admission – Get guidance before deadlines close.';
$courseHeroImage                = trim((string) ($courseHeroImage ?? ''));
$courseHeroImageAlt             = trim((string) ($courseHeroImageAlt ?? $courseName));
$courseHeroImageTitle           = trim((string) ($courseHeroImageTitle ?? $courseName));
$courseHeroHasImage             = $courseHeroImage !== '';
$courseHeroImageW               = 900;
$courseHeroImageH               = 624;
$courseHeroImageSrc             = '';

// Base URL (same logic you use elsewhere)
if (!isset($BASE_URL)) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $BASE_URL = (stripos($host,'localhost') !== false || stripos($host,'127.0.0.1') !== false) ? '/irme.in' : '';
}

if ($courseHeroHasImage) {
    $courseHeroImageFs = dirname(__DIR__) . (strpos($courseHeroImage, '/') === 0 ? $courseHeroImage : '/' . $courseHeroImage);
    $courseHeroImageVer = is_file($courseHeroImageFs) ? (string) filemtime($courseHeroImageFs) : '1';
    if (is_file($courseHeroImageFs)) {
        $courseHeroImageSize = @getimagesize($courseHeroImageFs);
        if (is_array($courseHeroImageSize)) {
            $courseHeroImageW = (int) $courseHeroImageSize[0];
            $courseHeroImageH = (int) $courseHeroImageSize[1];
        }
    }
    $courseHeroImageSrc = $BASE_URL . $courseHeroImage . '?v=' . $courseHeroImageVer;
}
?>

<section class="course-hero course-hero-gov py-5">
    <div class="container">
        <div class="row align-items-center">

            <!-- Left Column -->
            <div class="<?php echo $courseHeroHasImage ? 'col-lg-7' : 'col-lg-8'; ?>">
                <div class="course-hero-content">

                    <div class="course-hero-chip mb-3">
                        <span class="chip-icon"><?php echo htmlspecialchars($courseIcon); ?></span>
                        <span class="chip-text">Course Overview</span>
                    </div>

                    <h1 class="course-hero-title mb-3">
                        <?php echo htmlspecialchars($courseName); ?>
                    </h1>

                    <?php if ($courseHeroHasImage) : ?>
                    <figure class="course-hero-photo course-hero-photo--mobile d-lg-none">
                        <img
                            src="<?php echo htmlspecialchars($courseHeroImageSrc, ENT_QUOTES, 'UTF-8'); ?>"
                            alt="<?php echo htmlspecialchars($courseHeroImageAlt, ENT_QUOTES, 'UTF-8'); ?>"
                            title="<?php echo htmlspecialchars($courseHeroImageTitle, ENT_QUOTES, 'UTF-8'); ?>"
                            width="<?php echo (int) $courseHeroImageW; ?>"
                            height="<?php echo (int) $courseHeroImageH; ?>"
                            loading="eager"
                            decoding="async"
                            fetchpriority="high"
                        >
                    </figure>
                    <?php endif; ?>

                    <?php
                    $showAtfConversionBlock = $showAtfConversionBlock ?? true;
                    if ($courseHeroConversionEnhanced) : ?>
                    <p class="course-hero-lead mb-4">
                        <?php echo htmlspecialchars($courseDescription); ?>
                    </p>

                    <div class="irme-hero-trust border rounded-3 p-3 p-md-4 mb-3 bg-light">
                        <h2 class="h6 fw-bold mb-2">Get Admission Guidance for <?php echo htmlspecialchars($courseTrustGuidanceName); ?></h2>
                        <ul class="small mb-0 ps-3 irme-hero-trust-list">
                            <li>Eligibility &amp; Admission Support</li>
                            <li>Fees &amp; Course Guidance</li>
                            <li>Documentation Assistance</li>
                            <li>Career Counselling</li>
                        </ul>
                    </div>

                    <p class="small fw-semibold text-danger mb-3 mb-md-4"><?php echo htmlspecialchars($courseHeroUrgencyLine); ?></p>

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

                    <?php else : ?>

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
                            ['show_apply_enquiry' => ($showAtfApplyEnquiry ?? true)]
                        );
                    }
                    ?>

                    <p class="course-hero-lead mb-4">
                        <?php echo htmlspecialchars($courseDescription); ?>
                    </p>

                    <?php endif; ?>

                    <!-- Quick Info -->
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6 col-md-4">
                            <div class="info-badge">
                                <i class="fas fa-code"></i>
                                <strong>Code:</strong> <?php echo htmlspecialchars($courseAbbr); ?>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-4">
                            <div class="info-badge">
                                <i class="fas fa-clock"></i>
                                <strong>Duration:</strong> <?php echo htmlspecialchars($courseDuration); ?>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-4">
                            <div class="info-badge">
                                <i class="fas fa-certificate"></i>
                                <strong>Certificate:</strong> Recognized
                            </div>
                        </div>
                    </div>

                    <!-- CTA Buttons -->
                    <div class="d-flex gap-3 flex-wrap">
                        <a href="#course-details" class="btn btn-dark btn-lg px-4">
                            <i class="fas fa-arrow-down"></i> Course Details
                        </a>

                        <a href="<?= $BASE_URL ?>/enquiry.php" class="btn btn-outline-dark btn-lg px-4">
                            <i class="fas fa-edit"></i> Enquiry
                        </a>
                    </div>

                </div>
            </div>

            <!-- Right Column -->
            <?php if ($courseHeroHasImage) : ?>
            <div class="col-lg-5 d-none d-lg-block">
                <figure class="course-hero-photo course-hero-photo--desktop">
                    <img
                        src="<?php echo htmlspecialchars($courseHeroImageSrc, ENT_QUOTES, 'UTF-8'); ?>"
                        alt="<?php echo htmlspecialchars($courseHeroImageAlt, ENT_QUOTES, 'UTF-8'); ?>"
                        title="<?php echo htmlspecialchars($courseHeroImageTitle, ENT_QUOTES, 'UTF-8'); ?>"
                        width="<?php echo (int) $courseHeroImageW; ?>"
                        height="<?php echo (int) $courseHeroImageH; ?>"
                        loading="eager"
                        decoding="async"
                        fetchpriority="high"
                    >
                </figure>
            </div>
            <?php else : ?>
            <div class="col-lg-4 d-none d-lg-block text-center">
                <div class="course-hero-visual">
                    <div class="watermark-icon"><?php echo htmlspecialchars($courseIcon); ?></div>
                    <div class="watermark-seal">IRME</div>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</section>

<style>
/* =========================
   GOV BLACK/WHITE HERO
   ========================= */

.course-hero-gov{
    position: relative;
    overflow: hidden;
    background: #ffffff;
    color: #111;
    border-bottom: 1px solid rgba(0,0,0,0.08);
}

/* subtle govt-style top line */
.course-hero-gov::before{
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    height: 0;
    width: 100%;
    background: transparent;
    opacity: 0;
}

/* light paper texture / watermark circle */
.course-hero-gov::after{
    content: '';
    position: absolute;
    right: -120px;
    top: -120px;
    width: 420px;
    height: 420px;
    border-radius: 50%;
    border: 2px solid rgba(0,0,0,0.06);
    background: radial-gradient(circle, rgba(0,0,0,0.03) 0%, transparent 65%);
    pointer-events: none;
}

.course-hero-content{
    position: relative;
    z-index: 2;
}

/* Small chip */
.course-hero-chip{
    display: inline-flex;
    align-items: center;
    gap: 10px;
    border: 1px solid rgba(0,0,0,0.12);
    background: #fff;
    border-radius: 999px;
    padding: 8px 14px;
    animation: slideUp 0.7s ease-out;
}

.course-hero-chip .chip-icon{
    font-size: 1.3rem;
    line-height: 1;
}

.course-hero-chip .chip-text{
    font-weight: 700;
    font-size: 0.9rem;
    letter-spacing: 0.3px;
    text-transform: uppercase;
    color: #111;
}

/* Title + Lead */
.course-hero-title{
    font-weight: 800;
    letter-spacing: 0.2px;
    font-size: clamp(2rem, 4vw, 3.2rem);
    margin: 0;
    animation: slideUp 0.8s ease-out 0.1s both;
}

.course-hero-lead{
    font-size: 1.15rem;
    color: rgba(0,0,0,0.75);
    max-width: 52rem;
    animation: slideUp 0.8s ease-out 0.2s both;
}

/* Info badges: govt card style */
.info-badge{
    background: #fff;
    border: 1px solid rgba(0,0,0,0.10);
    padding: 12px 14px;
    border-radius: 10px;
    font-size: 0.92rem;
    box-shadow: 0 6px 18px rgba(0,0,0,0.05);
    animation: slideUp 0.8s ease-out 0.3s both;
}

.info-badge i{
    margin-right: 8px;
    color: #111; /* no yellow; strict govt look */
    opacity: 0.8;
}

/* Buttons */
.course-hero-gov .btn{
    font-weight: 700;
    border-width: 2px;
    animation: slideUp 0.8s ease-out 0.4s both;
    transition: transform .2s ease, box-shadow .2s ease;
}

.course-hero-gov .btn:hover{
    transform: translateY(-2px);
    box-shadow: 0 10px 26px rgba(0,0,0,0.10);
}

/* Right visual (watermark) */
.course-hero-visual{
    position: relative;
    height: 260px;
    display: grid;
    place-items: center;
}

.watermark-icon{
    font-size: 7rem;
    opacity: 0.08;      /* watermark feel */
    filter: grayscale(1);
    animation: float 3.2s ease-in-out infinite;
}

.watermark-seal{
    position: absolute;
    bottom: 30px;
    padding: 8px 16px;
    border: 1px dashed rgba(0,0,0,0.25);
    border-radius: 999px;
    font-weight: 800;
    letter-spacing: 2px;
    font-size: 0.9rem;
    color: rgba(0,0,0,0.55);
    text-transform: uppercase;
}

/* Animations */
@keyframes slideUp{
    from{ opacity: 0; transform: translateY(26px); }
    to{ opacity: 1; transform: translateY(0); }
}

@keyframes float{
    0%,100%{ transform: translateY(0); }
    50%{ transform: translateY(-14px); }
}

/* Responsive */
@media (max-width: 991.98px){
    .course-hero-lead{ font-size: 1.05rem; }
}

@media (max-width: 575.98px){
    .course-hero-gov{ padding: 40px 0 !important; }
    .course-hero-title{
        max-width: calc(100vw - 64px);
        font-size: 1.34rem;
        line-height: 1.14;
        overflow-wrap: anywhere;
        word-break: break-word;
        white-space: normal;
    }
    .course-hero-lead{
        max-width: calc(100vw - 64px);
        font-size: 0.98rem;
        line-height: 1.62;
        overflow-wrap: anywhere;
        word-break: break-word;
        white-space: normal;
    }
    .course-hero-content,
    .course-hero-gov .irme-hero-trust{
        width: calc(100vw - 64px);
        max-width: calc(100vw - 64px);
    }
    .course-hero-chip{
        max-width: calc(100vw - 64px);
    }
    .course-hero-gov .btn{ width: 100%; }
}

/* Modern course hero refresh: cleaner, more premium, and easier to scan. */
.course-hero-gov {
    background:
        linear-gradient(135deg, rgba(246, 248, 252, 0.98) 0%, rgba(255, 255, 255, 0.98) 48%, rgba(246, 241, 232, 0.94) 100%);
    border-bottom: 1px solid rgba(11, 31, 58, 0.12);
}
.course-hero-gov::before {
    background: transparent;
}
.course-hero-gov::after {
    right: -70px;
    top: -110px;
    border-color: rgba(184, 134, 11, 0.14);
    background: radial-gradient(circle, rgba(184, 134, 11, 0.1) 0%, transparent 64%);
}
.course-hero-chip {
    border-color: rgba(107, 15, 26, 0.14);
    background: rgba(255, 255, 255, 0.9);
    box-shadow: 0 8px 24px rgba(11, 31, 58, 0.06);
}
.course-hero-chip .chip-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 2.15rem;
    height: 2.15rem;
    border-radius: 8px;
    background: #0b1f3a;
    color: #fff;
    font-size: 0.82rem;
    font-weight: 900;
    letter-spacing: 0.04em;
}
.course-hero-title {
    color: #0b1f3a;
    max-width: 760px;
}
.course-hero-lead {
    color: #3d4a5c;
    line-height: 1.65;
}
.irme-hero-trust {
    border: 1px solid rgba(11, 31, 58, 0.1) !important;
    background: #fff !important;
    box-shadow: 0 10px 30px rgba(11, 31, 58, 0.08);
}
.info-badge {
    border-color: rgba(11, 31, 58, 0.1);
    border-radius: 8px;
    box-shadow: 0 8px 22px rgba(11, 31, 58, 0.06);
}
.watermark-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 11rem;
    height: 11rem;
    border-radius: 50%;
    border: 1px solid rgba(11, 31, 58, 0.1);
    color: #0b1f3a;
    font-size: 2.3rem;
    font-weight: 900;
    opacity: 0.12;
    filter: none;
}
.watermark-seal {
    border-color: rgba(184, 134, 11, 0.45);
    color: rgba(11, 31, 58, 0.65);
}

.course-hero-photo {
    margin: 0 0 1.15rem;
    overflow: hidden;
    border-radius: 14px;
    border: 1px solid rgba(0, 48, 80, 0.1);
    box-shadow: 0 18px 42px rgba(0, 48, 80, 0.12);
    background: #fff;
}
.course-hero-photo img {
    display: block;
    width: 100%;
    height: auto;
    aspect-ratio: 900 / 624;
    object-fit: cover;
    object-position: center 28%;
}
.course-hero-photo--desktop {
    margin: 0;
}
.course-hero-photo--desktop img {
    min-height: 320px;
    max-height: 430px;
}
@media (max-width: 991.98px) {
    .course-hero-photo--mobile img {
        max-height: 420px;
    }
}
@media (max-width: 575.98px) {
    .course-hero-photo--mobile img {
        max-height: 240px;
    }
}
</style>
