<?php
$pageTitle = "Diploma in First Aid | IRME Institute";
$pageDescription = "Discover IRME Institute's Diploma in First Aid, equipping students with essential life-saving skills for emergency situations. Learn about career opportunities, eligibility, course duration, and syllabus.";
$pageKeywords = "First Aid Course, life-saving skills, CPR training, emergency response, healthcare education, IRME Institute, first aid certification, emergency responder, health and safety training";
$courseName = 'First Aid Specialist';
$courseAbbr = 'First Aid';
$courseIcon = '🩹';
$courseDuration = '1 Year';
$courseDescription = 'Become certified in emergency first aid and life-saving techniques with comprehensive training in emergency medical response.';
$courseHeroImage = '/images/home/course-first-aid.webp';
$courseHeroImageAlt = 'Woman first-aid trainer wrapping a bandage on a man\'s forearm beside a first-aid kit';
$courseHeroImageTitle = 'First aid course at IRME Institute';
$pageImage = '/images/home/course-first-aid.webp';
$pageImageAlt = 'Woman first-aid trainer wrapping a bandage on a man\'s forearm beside a first-aid kit';
include(__DIR__ . '/include/head.php');
include(__DIR__ . '/include/header.php');
?>
     <?php include('include/course-hero.php'); ?>

     <nav aria-label="breadcrumb" class="bg-light py-2">
        <div class="container">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= $BASE_URL ?>/index.php">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">First Aid</li>
            </ol>
        </div>
    </nav>
    <!-- First Aid Course Section -->
    <section class="course-details py-5">
        <div class="container">
            <div class="text-center mx-auto pb-5" style="max-width: 800px;">
                <h2><i class="fas fa-ambulance icon-dark-red"></i> Diploma in First Aid</h2>
                <p class="text-muted">The Diploma in First Aid at IRME Institute prepares students with essential life-saving skills, focusing on critical techniques like CPR and emergency response. This course is ideal for individuals passionate about saving lives and improving health outcomes during emergencies.</p>
            </div>

            <?php
            $firstAidHeroFile = __DIR__ . '/images/home/course-first-aid.webp';
            $firstAidHeroVer = is_file($firstAidHeroFile) ? (string) filemtime($firstAidHeroFile) : '1';
            $firstAidHeroW = 900;
            $firstAidHeroH = 624;
            if (is_file($firstAidHeroFile)) {
                $firstAidHeroSize = @getimagesize($firstAidHeroFile);
                if (is_array($firstAidHeroSize)) {
                    $firstAidHeroW = (int) $firstAidHeroSize[0];
                    $firstAidHeroH = (int) $firstAidHeroSize[1];
                }
            }
            $firstAidHeroBase = isset($BASE_URL) ? $BASE_URL : '';
            ?>
            <figure class="course-feature-photo">
                <img
                    src="<?= htmlspecialchars($firstAidHeroBase . '/images/home/course-first-aid.webp?v=' . $firstAidHeroVer, ENT_QUOTES, 'UTF-8') ?>"
                    alt="Woman first-aid trainer wrapping a bandage on a man's forearm beside a first-aid kit"
                    title="First aid practical training at IRME Institute"
                    width="<?= (int) $firstAidHeroW ?>"
                    height="<?= (int) $firstAidHeroH ?>"
                    loading="lazy"
                    decoding="async"
                >
                <figcaption>Bandaging practice for first-aid training</figcaption>
            </figure>

            <!-- Eligibility, Duration, and Fee Structure -->
            <div class="row g-5 section-spacing">
                <div class="col-lg-4">
                    <h4><i class="fas fa-graduation-cap icon-english-blue"></i> Eligibility</h4>
                    <p>Applicants must have completed 10th Grade. The course is suitable for those looking to gain foundational knowledge in first aid and emergency care.</p>
                </div>
                <div class="col-lg-4">
                    <h4><i class="fas fa-hourglass-half icon-dark-red"></i> Duration</h4>
                    <p>The course lasts for 6 months, with a combination of theoretical lessons and hands-on practical sessions.</p>
                </div>
                <div class="col-lg-4">
                    <h4><i class="fas fa-money-bill-wave icon-english-blue"></i> Fee Structure</h4>
                    <p>Affordable fees with options for installment payments. Scholarships are available for deserving candidates from underprivileged backgrounds.</p>
                </div>
            </div>

            <!-- Course Syllabus and Topics Covered -->
            <div class="section-spacing">
                <h4><i class="fas fa-book-open icon-dark-red"></i> Course Syllabus</h3>
                <p>The Diploma in First Aid covers a wide range of essential topics, ensuring students are well-prepared for emergency situations:</p>
                <ul class="text-muted">
                    <li><i class="fas fa-heartbeat icon-english-blue"></i> Cardiopulmonary Resuscitation (CPR) and AED Use</li>
                    <li><i class="fas fa-band-aid icon-dark-red"></i> Wound Care and Bleeding Control</li>
                    <li><i class="fas fa-brain icon-english-blue"></i> Head and Spine Injury Management</li>
                    <li><i class="fas fa-lungs icon-dark-red"></i> Choking and Airway Obstruction Techniques</li>
                    <li><i class="fas fa-allergies icon-english-blue"></i> Allergic Reactions and Anaphylaxis Treatment</li>
                    <li><i class="fas fa-burn icon-dark-red"></i> Burn Treatment and Shock Management</li>
                    <li><i class="fas fa-stethoscope icon-english-blue"></i> Basic Health Assessment and Monitoring</li>
                    <li><i class="fas fa-disease icon-dark-red"></i> Disease Awareness: Heart Attack, Stroke, Seizures, and More</li>
                </ul>
            </div>

            <!-- Career Opportunities -->
            <div class="section-spacing">
                <h4><i class="fas fa-briefcase icon-english-blue"></i> Career Opportunities</h3>
                <p>Completing the Diploma in First Aid opens doors to various career paths in emergency and healthcare services:</p>
                <ul class="text-muted">
                    <li><i class="fas fa-user-nurse icon-dark-red"></i> First Aid Officer in Workplaces and Schools</li>
                    <li><i class="fas fa-user-md icon-english-blue"></i> Emergency Responder in Disaster Management Teams</li>
                    <li><i class="fas fa-chalkboard-teacher icon-dark-red"></i> Health and Safety Instructor</li>
                    <li><i class="fas fa-hospital icon-english-blue"></i> Health Care Assistant in Hospitals and Clinics</li>
                </ul>
            </div>

            <!-- Key Benefits of the First Aid Course -->
            <div class="section-spacing">
                <h4><i class="fas fa-thumbs-up icon-dark-red"></i> Key Benefits</h3>
                <ul class="text-muted">
                    <li><i class="fas fa-medkit icon-english-blue"></i> Learn life-saving skills applicable in daily life and emergencies</li>
                    <li><i class="fas fa-hands-helping icon-dark-red"></i> Practical training with real-life scenarios</li>
                    <li><i class="fas fa-heart icon-english-blue"></i> Contribute to community safety and well-being</li>
                    <li><i class="fas fa-shield-alt icon-dark-red"></i> Build confidence in managing critical health situations</li>
                </ul>
            </div>

            <!-- Diseases and Conditions Covered -->
            <div class="section-spacing">
                <h4><i class="fas fa-disease icon-dark-red"></i> Diseases and Conditions Addressed</h3>
                <p>The course provides comprehensive training on recognizing and responding to various medical conditions, such as:</p>
                <ul class="text-muted">
                    <li><i class="fas fa-heart icon-english-blue"></i> Heart Attack and Cardiac Arrest</li>
                    <li><i class="fas fa-brain icon-dark-red"></i> Stroke and Seizures</li>
                    <li><i class="fas fa-lungs-virus icon-english-blue"></i> Respiratory Distress and Asthma</li>
                    <li><i class="fas fa-hand-holding-water icon-dark-red"></i> Drowning and Water-Related Emergencies</li>
                    <li><i class="fas fa-bolt icon-english-blue"></i> Electrical Shock Injuries</li>
                </ul>
            </div>

            <!-- Call to Action -->
            <div class="text-center mt-5">
                <a href="enquiry.php" class="btn btn-english-blue rounded-pill px-5 py-3"><i class="fas fa-arrow-right"></i> Enquire Now</a>
            </div>
        </div>
    </section>

    <!-- Include Footer -->
    <?php
    require_once __DIR__ . '/include/seo_static_course_links.php';
    echo render_course_related_seo_links('first-aid', ['show_cities' => true]);
    ?>
    <?php include('include/footer.php'); ?>

    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
