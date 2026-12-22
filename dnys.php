<?php
$pageTitle = "DNYS (Naturopathy & Yogic Sciences) Admission 2026 – Fees, Eligibility, Duration & Career Scope | IRME";
$pageDescription = "DNYS admission 2026 at IRME: transparent fees, eligibility criteria, and holistic career scope in naturopathy and yoga. Review the essentials and apply now for personalised guidance.";
$pageKeywords = "DNYS admission 2026, DNYS fees, DNYS eligibility, naturopathy course, yogic sciences, IRME Institute, holistic health career";
$courseName = 'Diploma in Naturopathy & Yogic Sciences (DNYS) Admission 2026';
$courseAbbr = 'DNYS';
$courseIcon = '🌿';
$courseDuration = '1 Year';
$courseDescription = 'Eyeing DNYS in 2026? IRME clarifies fees, eligibility, and admission timing alongside duration and career scope in natural healing. Apply now—our counsellors help you plan without the guesswork.';
$courseHeroConversionEnhanced = true;
$courseTrustGuidanceName = 'DNYS';
$courseHeroImage = '/images/home/course-dnys.webp';
$courseHeroImageAlt = 'Woman yoga and naturopathy practitioner in a white coat with namaste greeting for DNYS training';
$courseHeroImageTitle = 'DNYS naturopathy and yogic sciences course at IRME Institute';
$pageImage = '/images/home/course-dnys.webp';
$pageImageAlt = 'Woman yoga and naturopathy practitioner in a white coat with namaste greeting for DNYS training';
include(__DIR__ . '/include/head.php');
include(__DIR__ . '/include/header.php');
?>
     <nav aria-label="breadcrumb" class="bg-light py-2 border-bottom">
        <div class="container">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">DNYS</li>
            </ol>
        </div>
    </nav>

     <!-- Course Hero -->
     <?php include('include/course-hero.php'); ?>
    <!-- DNYS Course Section -->
<section class="dnys-course-details py-5">
    <div class="container">
        <div class="row">
            <!-- About the DNYS Course -->
            <div class="col-lg-12 mb-4">
                <h2>Diploma in Naturopathy and Yogic Sciences (DNYS) — 2026</h2>
                <p>Starting DNYS admission for 2026? Use this section to square away fees, eligibility, and what admission support looks like at IRME—then take the next step with guidance tailored to your goals.</p>
            </div>

            <?php
            $dnysHeroFile = __DIR__ . '/images/home/course-dnys.webp';
            $dnysHeroVer = is_file($dnysHeroFile) ? (string) filemtime($dnysHeroFile) : '1';
            $dnysHeroW = 900;
            $dnysHeroH = 624;
            if (is_file($dnysHeroFile)) {
                $dnysHeroSize = @getimagesize($dnysHeroFile);
                if (is_array($dnysHeroSize)) {
                    $dnysHeroW = (int) $dnysHeroSize[0];
                    $dnysHeroH = (int) $dnysHeroSize[1];
                }
            }
            $dnysHeroBase = isset($BASE_URL) ? $BASE_URL : '';
            ?>
            <div class="col-12">
            <figure class="course-feature-photo">
                <img
                    src="<?= htmlspecialchars($dnysHeroBase . '/images/home/course-dnys.webp?v=' . $dnysHeroVer, ENT_QUOTES, 'UTF-8') ?>"
                    alt="Woman yoga and naturopathy practitioner in a white coat with namaste greeting for DNYS training"
                    title="DNYS yoga and naturopathy training at IRME Institute"
                    width="<?= (int) $dnysHeroW ?>"
                    height="<?= (int) $dnysHeroH ?>"
                    loading="lazy"
                    decoding="async"
                >
                <figcaption>Yoga and naturopathy practice for DNYS training</figcaption>
            </figure>
            </div>

            <!-- Eligibility, Duration, and Fee Structure -->
            <div class="row g-5">
                <div class="col-lg-4">
                    <h4 class="text-primary"><i class="fas fa-check-circle icon-dark-red"></i> Eligibility</h4>
                    <p><i class="fas fa-graduation-cap icon-english-blue"></i> Minimum qualification: 10th Grade. Suitable for individuals interested in natural healing, yoga, and holistic health practices.</p>
                </div>
                <div class="col-lg-4">
                    <h4 class="text-primary"><i class="fas fa-clock icon-dark-red"></i> Duration</h4>
                    <p><i class="fas fa-calendar-alt icon-english-blue"></i> The course spans 1 year, with both theoretical and practical components, offering students hands-on experience in naturopathy and yogic sciences.</p>
                </div>
                <div class="col-lg-4">
                    <h4 class="text-primary"><i class="fas fa-money-bill-wave icon-dark-red"></i> Fee Structure</h4>
                    <p><i class="fas fa-hand-holding-usd icon-english-blue"></i> Affordable fees with flexible installment options. Scholarships available for students from economically weaker sections.</p>
                </div>
            </div>

            <div class="mt-5">
                <h3 class="text-primary"><i class="fas fa-star icon-dark-red"></i> Why Choose This Course?</h3>
                <ul class="text-muted">
                    <li><i class="fas fa-check icon-english-blue"></i> <strong>Career scope:</strong> DNYS opens yoga therapy, naturopathy counselling, and wellness coaching roles across India.</li>
                    <li><i class="fas fa-check icon-dark-red"></i> <strong>Demand in India:</strong> AYUSH-led wellness growth means employers want graduates who combine asanas, diet, and lifestyle advice.</li>
                    <li><i class="fas fa-check icon-english-blue"></i> <strong>Practical opportunities:</strong> Hands-on naturopathy and yogic techniques prepare you for real clinic and camp settings.</li>
                    <li><i class="fas fa-check icon-dark-red"></i> <strong>Certification value:</strong> A recognised diploma path helps you build trust with clients and partners.</li>
                </ul>
                <p class="small text-muted mb-1">Talk to our admission expert today for guidance.</p>
                <p class="small text-muted mb-1">Get complete admission support from IRME—from eligibility to documentation.</p>
                <p class="small text-muted mb-0">Contact now to check eligibility for the 2026 intake.</p>
            </div>

            <!-- Course Curriculum -->
            <div class="mt-5">
                <h3 class="text-primary"><i class="fas fa-book icon-dark-red"></i> Course Curriculum</h3>
                <p>The DNYS course curriculum is designed to provide in-depth knowledge and practical training in the following areas:</p>
                <ul class="text-muted">
                    <li><i class="fas fa-leaf icon-english-blue"></i> Principles of Naturopathy and Holistic Healing</li>
                    <li><i class="fas fa-child icon-english-blue"></i> Yoga Asanas, Pranayama, and Meditation Techniques</li>
                    <li><i class="fas fa-carrot icon-english-blue"></i> Natural Diet and Nutrition for Wellness</li>
                    <li><i class="fas fa-water icon-english-blue"></i> Hydrotherapy, Acupressure, and Mud Therapy</li>
                    <li><i class="fas fa-seedling icon-english-blue"></i> Herbal Medicine and Natural Remedies</li>
                    <li><i class="fas fa-heartbeat icon-english-blue"></i> Human Anatomy and Physiology</li>
                    <li><i class="fas fa-heart icon-english-blue"></i> Therapeutic Yoga for Specific Ailments</li>
                    <li><i class="fas fa-smile icon-english-blue"></i> Stress Management and Lifestyle Modifications</li>
                </ul>
            </div>

            <!-- Career Opportunities -->
            <div class="mt-5">
                <h3 class="text-primary"><i class="fas fa-briefcase icon-dark-red"></i> Career Opportunities After DNYS</h3>
                <p>Graduates can pursue roles such as:</p>
                <ul class="text-muted">
                    <li><i class="fas fa-clinic-medical icon-english-blue"></i> Naturopathy practitioner in wellness centres and clinics</li>
                    <li><i class="fas fa-yoga icon-english-blue"></i> Yoga therapist and lifestyle consultant</li>
                    <li><i class="fas fa-hospital icon-english-blue"></i> Consultant roles with hospitals, retreats, and corporate wellness programmes</li>
                    <li><i class="fas fa-store icon-english-blue"></i> Self-employment: start your own yoga or naturopathy practice</li>
                </ul>
                <p>With the Indian government's strong push for traditional healthcare practices, graduates have numerous opportunities as the Ministry of AYUSH promotes naturopathy and yoga across the country. Initiatives like the International Yoga Day and the emphasis on Ayurveda and naturopathy have further boosted the demand for professionals in this field.</p>
            </div>

            <!-- Key Benefits of DNYS Course -->
            <div class="mt-5">
                <h3 class="text-primary"><i class="fas fa-thumbs-up icon-dark-red"></i> Key Benefits</h3>
                <ul class="text-muted">
                    <li><i class="fas fa-brain icon-english-blue"></i> Comprehensive training in natural healing and yoga practices</li>
                    <li><i class="fas fa-hands icon-english-blue"></i> Hands-on experience with therapeutic techniques</li>
                    <li><i class="fas fa-chart-line icon-english-blue"></i> Opportunities for self-employment in the booming wellness industry</li>
                    <li><i class="fas fa-award icon-english-blue"></i> Recognition by wellness and healthcare organizations</li>
                    <li><i class="fas fa-exchange-alt icon-english-blue"></i> Flexible learning options to accommodate different learning needs</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<?php
require_once __DIR__ . '/include/irme_related_static_courses.php';
irme_render_related_static_courses('dnys');
require_once __DIR__ . '/include/irme_course_faq_block.php';
irme_render_course_faq('dnys');
?>

<div class="text-center mt-5">
                <p class="small fw-semibold text-danger mb-2">Limited seats for 2026 admission – Get guidance before deadlines close.</p>
                <a href="enquiry.php" class="btn btn-english-blue rounded-pill px-5 py-3"><i class="fas fa-arrow-right"></i> Enquire Now</a>
            </div>
    <!-- Include Footer -->
    <?php
    require_once __DIR__ . '/include/seo_static_course_links.php';
    echo render_course_related_seo_links('dnys', ['show_cities' => true]);
    ?>
    <?php include('include/footer.php'); ?>

    <!-- Include JavaScript Files -->
    <script src="<?= $BASE_URL ?>/js/jquery-3.6.0.min.js"></script>
    <script src="<?= $BASE_URL ?>/js/bootstrap.bundle.min.js"></script>
    <!-- Add any other necessary JavaScript files -->
    <script>
</body>
</html>
