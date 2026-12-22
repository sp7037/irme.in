<?php
$pageTitle = "BPT Course | IRME Institute";
$pageDescription = "Explore the Bachelor of Physiotherapy (BPT) course at IRME Institute, designed to train students in physiotherapy practices for healthcare and wellness. Discover the curriculum, career opportunities, and benefits of this program.";
$pageKeywords = "BPT Course, Bachelor of Physiotherapy, physiotherapy training, healthcare education, IRME Institute, rehabilitation, wellness, physiotherapy career, BPT eligibility, BPT syllabus";
$pageImage = '/images/home/course-bpt.webp';
$pageImageAlt = 'Woman physiotherapist assisting an older male patient with arm movement during BPT training';
include(__DIR__ . '/include/head.php');
include(__DIR__ . '/include/header.php');
?>

     <nav aria-label="breadcrumb" class="bg-light py-2 border-bottom">
        <div class="container">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">BPT</li>
            </ol>
        </div>
    </nav>

     <!-- Course Hero -->
     <?php
     $courseName = 'Bachelor of Physiotherapy';
     $courseAbbr = 'BPT';
     $courseIcon = '🏥';
     $courseDuration = '4.5 Years';
     $courseDescription = 'Comprehensive undergraduate course in physiotherapy with hands-on training in healthcare, rehabilitation, and wellness sectors.';
     $courseHeroImage = '/images/home/course-bpt.webp';
     $courseHeroImageAlt = 'Woman physiotherapist assisting an older male patient with arm movement during BPT training';
     $courseHeroImageTitle = 'BPT physiotherapy course at IRME Institute';
     include('include/course-hero.php');
     ?>
    <!-- BPT Course Section -->
    <section class="course-details py-5">
        <div class="container">
            <div class="text-center mx-auto pb-5" style="max-width: 800px;">
                <h2><i class="fas fa-wheelchair icon-dark-red"></i> Bachelor of Physiotherapy (BPT) Course</h2>
                <p class="text-muted">The Bachelor of Physiotherapy (BPT) program at IRME Institute is a comprehensive undergraduate course designed to provide students with in-depth knowledge and practical skills in physiotherapy. The course prepares students to excel in healthcare, rehabilitation, and wellness sectors, focusing on patient-centered care and advanced physiotherapy techniques.</p>
            </div>

            <?php
            $bptHeroFile = __DIR__ . '/images/home/course-bpt.webp';
            $bptHeroVer = is_file($bptHeroFile) ? (string) filemtime($bptHeroFile) : '1';
            $bptHeroW = 900;
            $bptHeroH = 624;
            if (is_file($bptHeroFile)) {
                $bptHeroSize = @getimagesize($bptHeroFile);
                if (is_array($bptHeroSize)) {
                    $bptHeroW = (int) $bptHeroSize[0];
                    $bptHeroH = (int) $bptHeroSize[1];
                }
            }
            $bptHeroBase = isset($BASE_URL) ? $BASE_URL : '';
            ?>
            <figure class="course-feature-photo">
                <img
                    src="<?= htmlspecialchars($bptHeroBase . '/images/home/course-bpt.webp?v=' . $bptHeroVer, ENT_QUOTES, 'UTF-8') ?>"
                    alt="Woman physiotherapist assisting an older male patient with arm movement during BPT training"
                    title="BPT physiotherapy practical training at IRME Institute"
                    width="<?= (int) $bptHeroW ?>"
                    height="<?= (int) $bptHeroH ?>"
                    loading="lazy"
                    decoding="async"
                >
                <figcaption>Physiotherapy practical training for BPT students</figcaption>
            </figure>

            <!-- Eligibility, Duration, and Fee Structure -->
            <div class="row g-5 section-spacing">
                <div class="col-lg-4">
                    <h4><i class="fas fa-graduation-cap icon-english-blue"></i> Eligibility</h4>
                    <p>Applicants must have completed 12th Grade with Science (Biology, Physics, and Chemistry). This course is ideal for students interested in a career in physiotherapy and rehabilitation.</p>
                </div>
                <div class="col-lg-4">
                    <h4><i class="fas fa-hourglass-half icon-dark-red"></i> Duration</h4>
                    <p>The BPT program spans 4.5 years, including 4 years of academic study and 6 months of compulsory internship, providing hands-on experience in clinical settings.</p>
                </div>
                <div class="col-lg-4">
                    <h4><i class="fas fa-money-bill-wave icon-english-blue"></i> Fee Structure</h4>
                    <p>Competitive fees with flexible installment options. Scholarships are available for deserving and meritorious students.</p>
                </div>
            </div>

            <!-- Course Syllabus and Core Subjects -->
            <div class="section-spacing">
                <h4><i class="fas fa-book-open icon-dark-red"></i> Course Syllabus</h4>
                <p>The BPT curriculum covers a wide range of subjects, including theoretical knowledge and practical applications:</p>
                <div class="row">
                    <div class="col-md-4">
                        <h5><i class="fas fa-brain icon-english-blue"></i> Basic Sciences</h5>
                        <ul class="text-muted">
                            <li>Human Anatomy</li>
                            <li>Human Physiology</li>
                            <li>Biochemistry</li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <h5><i class="fas fa-stethoscope icon-dark-red"></i> Core Physiotherapy Subjects</h5>
                        <ul class="text-muted">
                            <li>Electrotherapy</li>
                            <li>Exercise Therapy</li>
                            <li>Physiotherapy in Orthopedics and Sports</li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <h5><i class="fas fa-hospital-alt icon-english-blue"></i> Clinical and Practical Training</h5>
                        <ul class="text-muted">
                            <li>Neurological Physiotherapy</li>
                            <li>Cardiopulmonary Physiotherapy</li>
                            <li>Community-Based Rehabilitation</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Key Benefits of the BPT Program -->
            <div class="section-spacing">
                <h4><i class="fas fa-thumbs-up icon-english-blue"></i> Key Benefits of the BPT Course</h4>
                <ul class="text-muted">
                    <li><i class="fas fa-heartbeat icon-dark-red"></i> Gain expertise in diagnosing and treating movement disorders</li>
                    <li><i class="fas fa-user-md icon-english-blue"></i> Hands-on experience in clinical and hospital settings</li>
                    <li><i class="fas fa-briefcase-medical icon-dark-red"></i> High demand for physiotherapists in healthcare and sports sectors</li>
                    <li><i class="fas fa-brain icon-english-blue"></i> Opportunities for specialization in various fields of physiotherapy</li>
                </ul>
            </div>

            <!-- Career Opportunities -->
            <div class="section-spacing">
                <h4><i class="fas fa-briefcase icon-dark-red"></i> Career Opportunities</h4>
                <p>Graduates of the BPT program have diverse career opportunities in the healthcare and wellness industry:</p>
                <ul class="text-muted">
                    <li><i class="fas fa-clinic-medical icon-english-blue"></i> Physiotherapist in hospitals and clinics</li>
                    <li><i class="fas fa-futbol icon-dark-red"></i> Sports Physiotherapist for athletic teams</li>
                    <li><i class="fas fa-hand-holding-heart icon-english-blue"></i> Rehabilitation Specialist</li>
                    <li><i class="fas fa-spa icon-dark-red"></i> Wellness Consultant</li>
                    <li><i class="fas fa-user-graduate icon-english-blue"></i> Academic and Research Roles in physiotherapy</li>
                </ul>
            </div>
            <!-- Additional Information -->
            <div class="section-spacing">
                <h4><i class="fas fa-info-circle icon-dark-red"></i> Additional Information</h4>
                <p>The BPT course at IRME Institute not only emphasizes academic learning but also focuses on developing professional skills and ethical practices. Students will engage in community service projects and gain exposure to the latest advancements in physiotherapy.</p>
                <p>Upon completion, students will receive a Bachelor of Physiotherapy degree, enabling them to practice as licensed physiotherapists and contribute to the healthcare industry.</p>
            </div>

            <!-- Call to Action -->
            <div class="text-center mt-5">
                <a href="enquiry.php" class="btn btn-english-blue rounded-pill px-5 py-3"><i class="fas fa-arrow-right"></i> Enroll Now</a>
            </div>
        </div>
    </section>

    <!-- Include Footer -->
    <?php
    require_once __DIR__ . '/include/seo_static_course_links.php';
    echo render_course_related_seo_links('bpt', ['show_cities' => true]);
    ?>
    <?php include('include/footer.php'); ?>

    <!-- Include JavaScript Files -->
    <script src="<?= $BASE_URL ?>/js/jquery-3.6.0.min.js"></script>
    <script src="<?= $BASE_URL ?>/js/bootstrap.bundle.min.js"></script>
