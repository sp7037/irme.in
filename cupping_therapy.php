<?php
$pageTitle = "Cupping Therapy Course | IRME Institute";
$pageDescription = "Learn about the art and science of Cupping Therapy at IRME Institute. Our course equips students with practical skills to perform therapeutic cupping for various health conditions. Discover eligibility, syllabus, and career opportunities.";
$pageKeywords = "Cupping Therapy Course, alternative medicine, holistic healing, IRME Institute, therapeutic cupping, healthcare training, cupping therapy certification, wellness course, health and wellness training";
$courseName = 'Diploma in Cupping Therapy';
$courseAbbr = 'Cupping Therapy';
$courseIcon = '❤️';
$courseDuration = '1 Year';
$courseDescription = 'Master the therapeutic benefits of traditional cupping treatment methods with comprehensive training in cupping techniques and healing.';
$courseHeroImage = '/images/home/course-cupping.webp';
$courseHeroImageAlt = 'Woman cupping therapist in a white vest demonstrating therapy cups to a male trainee';
$courseHeroImageTitle = 'Cupping therapy course at IRME Institute';
$pageImage = '/images/home/course-cupping.webp';
$pageImageAlt = 'Woman cupping therapist in a white vest demonstrating therapy cups to a male trainee';
include(__DIR__ . '/include/head.php');
include(__DIR__ . '/include/header.php');
?>
     <?php include('include/course-hero.php'); ?>

     <nav aria-label="breadcrumb" class="bg-light py-2">
        <div class="container">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Cupping Therapy</li>
            </ol>
        </div>
    </nav>
    <!-- Cupping Therapy Course Section -->
    <section class="course-details py-5">
        <div class="container">
            <div class="text-center mx-auto pb-5" style="max-width: 800px;">
                <h2><i class="fas fa-spa icon-dark-red"></i> Cupping Therapy Course</h2>
                <p class="text-muted">IRME Institute’s Cupping Therapy Course offers comprehensive training in the traditional and effective healing practice of cupping. This course covers both the theoretical and practical aspects, enabling students to master this ancient therapeutic technique.</p>
            </div>

            <?php
            $cuppingHeroFile = __DIR__ . '/images/home/course-cupping.webp';
            $cuppingHeroVer = is_file($cuppingHeroFile) ? (string) filemtime($cuppingHeroFile) : '1';
            $cuppingHeroW = 900;
            $cuppingHeroH = 624;
            if (is_file($cuppingHeroFile)) {
                $cuppingHeroSize = @getimagesize($cuppingHeroFile);
                if (is_array($cuppingHeroSize)) {
                    $cuppingHeroW = (int) $cuppingHeroSize[0];
                    $cuppingHeroH = (int) $cuppingHeroSize[1];
                }
            }
            $cuppingHeroBase = isset($BASE_URL) ? $BASE_URL : '';
            ?>
            <figure class="course-feature-photo">
                <img
                    src="<?= htmlspecialchars($cuppingHeroBase . '/images/home/course-cupping.webp?v=' . $cuppingHeroVer, ENT_QUOTES, 'UTF-8') ?>"
                    alt="Woman cupping therapist in a white vest demonstrating therapy cups to a male trainee"
                    title="Cupping therapy practical training at IRME Institute"
                    width="<?= (int) $cuppingHeroW ?>"
                    height="<?= (int) $cuppingHeroH ?>"
                    loading="lazy"
                    decoding="async"
                >
                <figcaption>Cupping therapy demonstration for IRME training</figcaption>
            </figure>

            <!-- Eligibility, Duration, and Fee Structure -->
            <div class="row g-5 section-spacing">
                <div class="col-lg-4">
                    <h4><i class="fas fa-graduation-cap icon-english-blue"></i> Eligibility</h4>
                    <p>Applicants must have completed 10th Grade. This course is perfect for individuals interested in alternative medicine and natural healing practices.</p>
                </div>
                <div class="col-lg-4">
                    <h4><i class="fas fa-hourglass-half icon-dark-red"></i> Duration</h4>
                    <p>The course duration is 3 months, with intensive hands-on training sessions and theoretical modules.</p>
                </div>
                <div class="col-lg-4">
                    <h4><i class="fas fa-money-bill-wave icon-english-blue"></i> Fee Structure</h4>
                    <p>Reasonable fees with flexible payment options. Discounts are available for healthcare workers and students from economically weaker sections.</p>
                </div>
            </div>

            <!-- Course Syllabus and Techniques Covered -->
            <div class="section-spacing">
                <h4><i class="fas fa-book-open icon-dark-red"></i> Course Syllabus</h3>
                <p>The syllabus is designed to provide students with a deep understanding of cupping therapy, including:</p>
                <ul class="text-muted">
                    <li><i class="fas fa-hand-holding-water icon-english-blue"></i> History and Philosophy of Cupping Therapy</li>
                    <li><i class="fas fa-brain icon-dark-red"></i> Anatomy and Physiology Relevant to Cupping</li>
                    <li><i class="fas fa-mug-hot icon-english-blue"></i> Different Cupping Techniques (Dry, Wet, Fire, and Massage Cupping)</li>
                    <li><i class="fas fa-disease icon-dark-red"></i> Indications and Contraindications of Cupping Therapy</li>
                    <li><i class="fas fa-syringe icon-english-blue"></i> Hygiene, Safety, and Infection Control</li>
                    <li><i class="fas fa-user-md icon-dark-red"></i> Patient Assessment and Treatment Planning</li>
                    <li><i class="fas fa-heart icon-english-blue"></i> Managing Pain, Inflammation, and Musculoskeletal Conditions</li>
                </ul>
            </div>

            <!-- Benefits of Cupping Therapy -->
            <div class="section-spacing">
                <h4><i class="fas fa-thumbs-up icon-english-blue"></i> Benefits of Learning Cupping Therapy</h3>
                <ul class="text-muted">
                    <li><i class="fas fa-heartbeat icon-dark-red"></i> Relieves muscle pain and promotes relaxation</li>
                    <li><i class="fas fa-lungs icon-english-blue"></i> Enhances blood circulation and detoxification</li>
                    <li><i class="fas fa-smile icon-dark-red"></i> Supports the immune system and overall well-being</li>
                    <li><i class="fas fa-hand-sparkles icon-english-blue"></i> Reduces stress and anxiety, contributing to mental health</li>
                </ul>
            </div>

            <!-- Career Opportunities -->
            <div class="section-spacing">
                <h4><i class="fas fa-briefcase icon-dark-red"></i> Career Opportunities</h3>
                <p>Graduates of the Cupping Therapy Course can pursue a variety of roles in the wellness and healthcare industry:</p>
                <ul class="text-muted">
                    <li><i class="fas fa-clinic-medical icon-english-blue"></i> Cupping Therapy Specialist in wellness centers and spas</li>
                    <li><i class="fas fa-user-md icon-dark-red"></i> Complementary Medicine Practitioner</li>
                    <li><i class="fas fa-chalkboard-teacher icon-english-blue"></i> Alternative Medicine Educator</li>
                    <li><i class="fas fa-leaf icon-dark-red"></i> Holistic Health Consultant</li>
                </ul>
            </div>

            <!-- Key Health Conditions Treated -->
            <div class="section-spacing">
                <h4><i class="fas fa-disease icon-english-blue"></i> Health Conditions Treated with Cupping</h3>
                <p>The course covers treatment protocols for various conditions, including:</p>
                <ul class="text-muted">
                    <li><i class="fas fa-bolt icon-dark-red"></i> Muscle Pain and Stiffness</li>
                    <li><i class="fas fa-dizzy icon-english-blue"></i> Migraines and Chronic Headaches</li>
                    <li><i class="fas fa-virus icon-dark-red"></i> Respiratory Conditions like Asthma and Bronchitis</li>
                    <li><i class="fas fa-hand-holding-heart icon-english-blue"></i> Stress, Anxiety, and Fatigue</li>
                    <li><i class="fas fa-swimmer icon-dark-red"></i> Sports Injuries and Rehabilitation</li>
                </ul>
            </div>

            <!-- Additional Course Details -->
            <div class="section-spacing">
                <h4><i class="fas fa-info-circle icon-dark-red"></i> Additional Information</h3>
                <p>Students will gain practical experience through supervised cupping sessions. The course also emphasizes patient communication, ethical practices, and maintaining high standards of hygiene.</p>
                <p>Upon completion, students will receive a certification that enables them to practice cupping therapy professionally.</p>
            </div>

            <!-- Call to Action -->
            <div class="text-center mt-5">
                <a href="enroll.php" class="btn btn-english-blue rounded-pill px-5 py-3"><i class="fas fa-arrow-right"></i> Enroll Now</a>
            </div>
        </div>
    </section>

    <!-- Include Footer -->
    <?php
    require_once __DIR__ . '/include/seo_static_course_links.php';
    echo render_course_related_seo_links('cupping-therapy', ['show_cities' => true]);
    ?>
    <?php include('include/footer.php'); ?>

    <!-- Include JavaScript Files -->
    <script src="<?= $BASE_URL ?>/js/jquery-3.6.0.min.js"></script>
    <script src="<?= $BASE_URL ?>/js/bootstrap.bundle.min.js"></script>
</body>
</html>
