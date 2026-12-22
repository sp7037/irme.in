<?php
$pageTitle = "EMT Course | IRME Institute";
$pageDescription = "Become a certified Emergency Medical Technician (EMT) at IRME Institute. Our comprehensive one-year program trains you to provide critical care in emergency situations, including patient assessment, trauma care, and life-saving techniques.";
$pageKeywords = "EMT Course, Emergency Medical Technician, emergency care, IRME Institute, trauma care, life-saving techniques, EMT training, patient assessment, healthcare certification";
$pageImage = '/images/home/course-emt.webp';
$pageImageAlt = 'Woman emergency medical technician with a stethoscope holding a medical bag beside an ambulance';
include(__DIR__ . '/include/head.php');
include(__DIR__ . '/include/header.php');
?>
     <nav aria-label="breadcrumb" class="bg-light py-2 border-bottom">
        <div class="container">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">EMT</li>
            </ol>
        </div>
    </nav>

     <?php
     $courseName = 'Emergency Medical Technician';
     $courseAbbr = 'EMT';
     $courseIcon = '💉';
     $courseDuration = '6 Months';
     $courseDescription = 'Quick certification program for emergency medical response professionals with specialized training in emergency care and ambulance services.';
     $courseHeroImage = '/images/home/course-emt.webp';
     $courseHeroImageAlt = 'Woman emergency medical technician with a stethoscope holding a medical bag beside an ambulance';
     $courseHeroImageTitle = 'EMT emergency medical technician course at IRME Institute';
     include('include/course-hero.php');
     ?>
    <!-- EMT Course Section -->
    <section class="course-details py-5">
        <div class="container">
            <div class="text-center mx-auto pb-5" style="max-width: 800px;">
                <h2><i class="fas fa-ambulance icon-dark-red"></i> Emergency Medical Technician (EMT) Course</h2>
                <p class="text-muted">The EMT program at IRME Institute is a one-year comprehensive course designed to prepare students for life-saving roles in emergency medical services. Our curriculum focuses on trauma care, patient assessment, and immediate medical intervention in critical situations.</p>
            </div>

            <?php
            $emtHeroFile = __DIR__ . '/images/home/course-emt.webp';
            $emtHeroVer = is_file($emtHeroFile) ? (string) filemtime($emtHeroFile) : '1';
            $emtHeroW = 900;
            $emtHeroH = 624;
            if (is_file($emtHeroFile)) {
                $emtHeroSize = @getimagesize($emtHeroFile);
                if (is_array($emtHeroSize)) {
                    $emtHeroW = (int) $emtHeroSize[0];
                    $emtHeroH = (int) $emtHeroSize[1];
                }
            }
            $emtHeroBase = isset($BASE_URL) ? $BASE_URL : '';
            ?>
            <figure class="course-feature-photo">
                <img
                    src="<?= htmlspecialchars($emtHeroBase . '/images/home/course-emt.webp?v=' . $emtHeroVer, ENT_QUOTES, 'UTF-8') ?>"
                    alt="Woman emergency medical technician with a stethoscope holding a medical bag beside an ambulance"
                    title="EMT ambulance training at IRME Institute"
                    width="<?= (int) $emtHeroW ?>"
                    height="<?= (int) $emtHeroH ?>"
                    loading="lazy"
                    decoding="async"
                >
                <figcaption>Ambulance response training for EMT students</figcaption>
            </figure>

            <!-- Eligibility, Duration, and Fee Structure -->
            <div class="row g-5 section-spacing">
                <div class="col-lg-4">
                    <h4><i class="fas fa-graduation-cap icon-english-blue"></i> Eligibility</h4>
                    <p>Applicants must have completed 12th Grade with Science (Biology, Physics, and Chemistry). The course is ideal for individuals looking to work in emergency medical services.</p>
                </div>
                <div class="col-lg-4">
                    <h4><i class="fas fa-hourglass-half icon-dark-red"></i> Duration</h4>
                    <p>This is a one-year intensive course that includes both classroom instruction and hands-on training in emergency medical procedures.</p>
                </div>
                <div class="col-lg-4">
                    <h4><i class="fas fa-money-bill-wave icon-english-blue"></i> Fee Structure</h4>
                    <p>Competitive fees with flexible installment options. Scholarships are available for deserving candidates from economically weaker backgrounds.</p>
                </div>
            </div>

            <!-- Course Syllabus and Key Areas of Study -->
            <div class="section-spacing">
                <h4><i class="fas fa-book-open icon-dark-red"></i> Course Syllabus</h4>
                <p>The EMT curriculum is designed to equip students with critical skills in emergency medical care:</p>
                <div class="row">
                    <div class="col-md-4">
                        <h5><i class="fas fa-user-md icon-english-blue"></i> Patient Assessment</h5>
                        <ul class="text-muted">
                            <li>Primary and Secondary Assessment</li>
                            <li>Vital Signs Monitoring</li>
                            <li>Medical History Documentation</li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <h5><i class="fas fa-heartbeat icon-dark-red"></i> Trauma Care</h5>
                        <ul class="text-muted">
                            <li>Managing Fractures and Wounds</li>
                            <li>Spinal Immobilization Techniques</li>
                            <li>Burn Treatment and Shock Management</li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <h5><i class="fas fa-heart icon-english-blue"></i> Life-Saving Techniques</h5>
                        <ul class="text-muted">
                            <li>CPR and AED Usage</li>
                            <li>Airway Management</li>
                            <li>Controlling Severe Bleeding</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Importance and Benefits of EMT Training -->
            <div class="section-spacing">
                <h4><i class="fas fa-thumbs-up icon-english-blue"></i> Importance and Benefits</h4>
                <ul class="text-muted">
                    <li><i class="fas fa-shield-alt icon-dark-red"></i> Equips you with life-saving skills applicable in real-world emergencies</li>
                    <li><i class="fas fa-briefcase-medical icon-english-blue"></i> Provides a foundation for a career in emergency medical services</li>
                    <li><i class="fas fa-people-carry icon-dark-red"></i> Increases employability in hospitals, ambulance services, and disaster response teams</li>
                    <li><i class="fas fa-first-aid icon-english-blue"></i> Fulfills a critical need in healthcare, especially in underserved areas</li>
                </ul>
            </div>

            <!-- Diseases and Conditions Addressed by EMTs -->
            <div class="section-spacing">
                <h4><i class="fas fa-disease icon-dark-red"></i> Conditions Addressed by EMTs</h4>
                <p>EMTs are trained to manage and provide care for various critical conditions, including:</p>
                <ul class="text-muted">
                    <li><i class="fas fa-heart-broken icon-english-blue"></i> Cardiac Arrest and Heart Attacks</li>
                    <li><i class="fas fa-lungs-virus icon-dark-red"></i> Respiratory Distress and Asthma Attacks</li>
                    <li><i class="fas fa-brain icon-english-blue"></i> Traumatic Brain Injuries and Seizures</li>
                    <li><i class="fas fa-fire-alt icon-dark-red"></i> Burns and Severe Lacerations</li>
                    <li><i class="fas fa-car-crash icon-english-blue"></i> Road Traffic Accidents and Fractures</li>
                </ul>
            </div>

            <!-- Career Opportunities -->
            <div class="section-spacing">
                <h4><i class="fas fa-briefcase icon-english-blue"></i> Career Opportunities</h4>
                <p>After completing the EMT course, graduates can explore various career paths, such as:</p>
                <ul class="text-muted">
                    <li><i class="fas fa-ambulance icon-dark-red"></i> Emergency Medical Technician in ambulance services</li>
                    <li><i class="fas fa-hospital-user icon-english-blue"></i> ER Technician in hospitals and trauma centers</li>
                    <li><i class="fas fa-user-md icon-dark-red"></i> Disaster Response Team Member</li>
                    <li><i class="fas fa-chalkboard-teacher icon-english-blue"></i> Instructor for First Aid and Basic Life Support (BLS)</li>
                    <li><i class="fas fa-shield-virus icon-dark-red"></i> Health and Safety Officer in corporate sectors</li>
                </ul>
            </div>

            <!-- Call to Action -->
            <div class="text-center mt-5">
                <a href="enroll.php" class="btn btn-english-blue rounded-pill px-5 py-3"><i class="fas fa-arrow-right"></i> Enroll Now</a>
            </div>
        </div>
    </section>
<div class="text-center mt-5">
                <a href="enquiry.php" class="btn btn-english-blue rounded-pill px-5 py-3"><i class="fas fa-arrow-right"></i> Enquire Now</a>
            </div>
    <!-- Include Footer -->
    <?php
    require_once __DIR__ . '/include/seo_static_course_links.php';
    echo render_course_related_seo_links('emt', ['show_cities' => true]);
    ?>
    <?php include('include/footer.php'); ?>

    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
