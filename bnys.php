<?php
$pageTitle = "BNYS Course | IRME Institute";
$pageDescription = "Explore IRME Institute's BNYS (Bachelor in Naturopathy and Yogic Sciences) course. Learn about naturopathy, yoga practices, syllabus, and the promising career opportunities in holistic healthcare.";
$pageKeywords = "BNYS Course, Naturopathy, Yogic Sciences, Holistic Healing, IRME Institute, Wellness Training, Yoga Therapy, Health and Wellness Careers, Alternative Medicine Education";
$pageImage = '/images/home/course-bnys.webp';
$pageImageAlt = 'Woman naturopathy practitioner in a white coat counselling a patient for BNYS training';
include(__DIR__ . '/include/head.php');
include(__DIR__ . '/include/header.php');
?>
     <nav aria-label="breadcrumb" class="bg-light py-2 border-bottom">
        <div class="container">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">BNYS</li>
            </ol>
        </div>
    </nav>

     <!-- Course Hero -->
     <?php
     $courseName = 'Bachelor of Naturopathy and Yogic Sciences';
     $courseAbbr = 'BNYS';
     $courseIcon = '🧘';
     $courseDuration = '4 Years';
     $courseDescription = 'Comprehensive degree program in natural medicine and wellness sciences with specialized training in naturopathy and yoga therapy.';
     $courseHeroImage = '/images/home/course-bnys.webp';
     $courseHeroImageAlt = 'Woman naturopathy practitioner in a white coat counselling a patient for BNYS training';
     $courseHeroImageTitle = 'BNYS naturopathy and yogic sciences course at IRME Institute';
     include('include/course-hero.php');
     ?>
    <!-- BNYS Course Section -->
    <section class="course-details py-5">
        <div class="container">
            <div class="text-center mx-auto pb-5" style="max-width: 800px;">
                <h2><i class="fas fa-leaf icon-dark-red"></i> BNYS Course</h2>
                <p class="text-muted">The <strong>BNYS (Bachelor in Naturopathy and Yogic Sciences)</strong> program at IRME Institute offers an integrated approach to natural healing, combining ancient yogic practices with naturopathic medicine. This course equips students with the skills needed for a successful career in holistic health and wellness.</p>
            </div>

            <?php
            $bnysHeroFile = __DIR__ . '/images/home/course-bnys.webp';
            $bnysHeroVer = is_file($bnysHeroFile) ? (string) filemtime($bnysHeroFile) : '1';
            $bnysHeroW = 900;
            $bnysHeroH = 624;
            if (is_file($bnysHeroFile)) {
                $bnysHeroSize = @getimagesize($bnysHeroFile);
                if (is_array($bnysHeroSize)) {
                    $bnysHeroW = (int) $bnysHeroSize[0];
                    $bnysHeroH = (int) $bnysHeroSize[1];
                }
            }
            $bnysHeroBase = isset($BASE_URL) ? $BASE_URL : '';
            ?>
            <figure class="course-feature-photo">
                <img
                    src="<?= htmlspecialchars($bnysHeroBase . '/images/home/course-bnys.webp?v=' . $bnysHeroVer, ENT_QUOTES, 'UTF-8') ?>"
                    alt="Woman naturopathy practitioner in a white coat counselling a patient for BNYS training"
                    title="BNYS naturopathy counselling at IRME Institute"
                    width="<?= (int) $bnysHeroW ?>"
                    height="<?= (int) $bnysHeroH ?>"
                    loading="lazy"
                    decoding="async"
                >
                <figcaption>Naturopathy counselling for BNYS training</figcaption>
            </figure>

            <!-- Introduction and Video -->
            <div class="row align-items-center section-spacing">
                <div class="col-lg-6">
                    <video autoplay loop muted playsinline class="w-100 rounded" style="height: 300px; object-fit: cover;">
                        <source src="videos/BNYS_Growth.mp4" type="video/mp4">
                        Your browser does not support the video tag.
                    </video>
                </div>
                <div class="col-lg-6">
                    <h4><i class="fas fa-yoga icon-english-blue"></i> About BNYS</h4>
                    <p class="lead">Our BNYS course integrates yoga and naturopathy to promote physical, mental, and spiritual well-being. The curriculum emphasizes a preventive healthcare approach, preparing graduates for a range of career opportunities in the expanding wellness sector.</p>
                    <a href="https://asianinternationaluniversity.edu.in" target="_blank" class="btn btn-english-blue mt-3"><i class="fas fa-external-link-alt"></i> Approval by Asian International University</a>
                </div>
            </div>

            <!-- Eligibility, Duration, and Benefits -->
            <div class="row g-5 section-spacing">
                <div class="col-lg-4">
                    <h4><i class="fas fa-graduation-cap icon-english-blue"></i> Eligibility</h4>
                    <p>Applicants must have completed 12th Grade with Science (PCB). This course is ideal for students passionate about holistic and preventive healthcare.</p>
                </div>
                <div class="col-lg-4">
                    <h4><i class="fas fa-hourglass-half icon-dark-red"></i> Duration</h4>
                    <p>The course duration is 5.5 years, including an internship. It covers in-depth theoretical and practical training in naturopathy and yoga.</p>
                </div>
                <div class="col-lg-4">
                    <h4><i class="fas fa-medal icon-english-blue"></i> Benefits</h4>
                    <ul class="text-muted">
                        <li><i class="fas fa-check icon-dark-red"></i> Eligible to use "Dr." prefix</li>
                        <li><i class="fas fa-check icon-dark-red"></i> Recognition as a Registered Medical Practitioner</li>
                        <li><i class="fas fa-check icon-dark-red"></i> High demand in the wellness and healthcare sectors</li>
                        <li><i class="fas fa-check icon-dark-red"></i> Opportunities to establish your own wellness center</li>
                    </ul>
                </div>
            </div>

            <!-- Course Syllabus -->
            <div class="section-spacing">
                <h4><i class="fas fa-book-open icon-dark-red"></i> BNYS Syllabus Overview</h4>
                <p>The curriculum combines foundational medical sciences with specialized naturopathy and yoga training:</p>
                <div class="row">
                    <div class="col-md-4">
                        <h5><i class="fas fa-brain icon-english-blue"></i> Basic Medical Sciences</h5>
                        <ul class="text-muted">
                            <li>Anatomy & Physiology</li>
                            <li>Biochemistry & Pathology</li>
                            <li>Microbiology & Pharmacology</li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <h5><i class="fas fa-spa icon-dark-red"></i> Naturopathy Studies</h5>
                        <ul class="text-muted">
                            <li>Therapeutic Yoga & Meditation</li>
                            <li>Diet & Nutrition Therapy</li>
                            <li>Hydrotherapy & Chromotherapy</li>
                        </ul>
                    </div>
                    <div class="col-md-4">
                        <h5><i class="fas fa-heart icon-english-blue"></i> Practical Application</h5>
                        <ul class="text-muted">
                            <li>Clinical Training & Internship</li>
                            <li>Community Health Practices</li>
                            <li>Yoga Therapy for Specific Conditions</li>
                        </ul>
                    </div>
                </div>
            </div>

           <!-- Yoga Videos and Demonstrations -->
<div class="section-spacing">
    <h4><i class="fas fa-video icon-english-blue"></i> Yoga Videos and Demonstrations</h4>
    <div class="row">
        <div class="col-lg-6 mb-4">
            <video autoplay loop muted playsinline class="w-100 rounded">
                <source src="videos/yoga/yoga_01.mp4" type="video/mp4">
                Your browser does not support the video tag.
            </video>
            <p class="text-center mt-2">Introduction to BNYS and Yoga Practices</p>
            <p class="text-muted">This video introduces the foundational concepts of BNYS, focusing on the integration of yoga and naturopathy for holistic healing. Key practices such as controlled breathing, meditation, and simple asanas are demonstrated to promote overall wellness and mental peace.</p>
        </div>
        <div class="col-lg-6 mb-4">
            <video autoplay loop muted playsinline class="w-100 rounded">
                <source src="videos/yoga/yoga_03.mp4" type="video/mp4">
                Your browser does not support the video tag.
            </video>
            <p class="text-center mt-2">Demonstration of Various Yoga Asanas</p>
            <p class="text-muted">Watch a detailed demonstration of yoga asanas like Surya Namaskar, Trikonasana, and Bhujangasana, emphasizing proper posture, alignment, and breath control. These asanas are designed to improve flexibility, strength, and internal balance.</p>
        </div>
    </div>
    <p>These videos showcase practical yoga techniques that are crucial for promoting physical health and emotional well-being. The practice of yoga asanas enhances blood circulation, reduces stress, and improves overall vitality.</p>
</div>

<!-- Naturopathy Videos and Details -->
<div class="section-spacing">
    <h4><i class="fas fa-leaf icon-dark-red"></i> Naturopathy Videos and Details</h4>
    <div class="row">
        <div class="col-lg-6 mb-4">
            <video autoplay loop muted playsinline class="w-100 rounded">
                <source src="videos/naturopathy/naturopathy_01.mp4" type="video/mp4">
                Your browser does not support the video tag.
            </video>
            <p class="text-center mt-2">Basics of Naturopathic Medicine</p>
            <p class="text-muted">This video explains the core principles of naturopathy, focusing on natural healing methods that use the body's inherent ability to heal itself. It covers techniques like hydrotherapy and herbal medicine, highlighting their role in restoring health and balance.</p>
        </div>
        <div class="col-lg-6 mb-4">
            <video autoplay loop muted playsinline class="w-100 rounded">
                <source src="videos/naturopathy/naturopathy_02.mp4" type="video/mp4">
                Your browser does not support the video tag.
            </video>
            <p class="text-center mt-2">Advanced Naturopathy Practices</p>
            <p class="text-muted">Explore advanced naturopathy practices, including mud therapy and fasting therapy, which are used to detoxify and rejuvenate the body. This video provides a step-by-step guide on how these therapies can be effectively applied for various health conditions.</p>
        </div>
    </div>
    <p>Naturopathy is a holistic approach that emphasizes prevention and treatment through natural means. The following pathies and practices are commonly taught and utilized:</p>
    <ul class="text-muted">
        <li><i class="fas fa-water icon-english-blue"></i> <strong>Hydrotherapy:</strong> Uses water at varying temperatures to promote healing and detoxification.</li>
        <li><i class="fas fa-spa icon-dark-red"></i> <strong>Mud Therapy:</strong> A natural way to cool and heal the body, beneficial for inflammation and skin conditions.</li>
        <li><i class="fas fa-carrot icon-english-blue"></i> <strong>Diet Therapy:</strong> Focuses on natural and unprocessed foods to enhance the body’s natural defenses.</li>
        <li><i class="fas fa-leaf icon-dark-red"></i> <strong>Herbal Medicine:</strong> Uses plant-based treatments to address various ailments and strengthen immunity.</li>
        <li><i class="fas fa-balance-scale icon-english-blue"></i> <strong>Fasting Therapy:</strong> An ancient practice that helps in detoxifying the body and improving digestive health.</li>
    </ul>
    <p>These naturopathy practices are complemented with yoga and meditation to offer a comprehensive wellness solution. At IRME Institute, we ensure our students gain a deep understanding of these therapies to promote a healthy and balanced lifestyle.</p>
</div>


            <!-- Career Opportunities -->
            <div class="section-spacing">
                <h4><i class="fas fa-briefcase icon-dark-red"></i> Career Opportunities</h4>
                <p>BNYS graduates can pursue careers in both private and public sectors, including:</p>
                <ul class="text-muted">
                    <li><i class="fas fa-clinic-medical icon-english-blue"></i> Wellness Centers and Hospitals</li>
                    <li><i class="fas fa-chalkboard-teacher icon-dark-red"></i> Yoga and Wellness Instructor</li>
                    <li><i class="fas fa-user-md icon-english-blue"></i> Naturopathy Consultant</li>
                    <li><i class="fas fa-leaf icon-dark-red"></i> Holistic Health Practitioner</li>
                    <li><i class="fas fa-briefcase-medical icon-english-blue"></i> Research and Development in Natural Therapies</li>
                </ul>
            </div>

            <!-- Government Support and Growth in Popularity -->
            <div class="section-spacing">
                <h4><i class="fas fa-chart-line icon-dark-red"></i> Government Support and BNYS Growth</h4>
                <p>The Indian government, through initiatives like the <a href="https://main.ayush.gov.in" target="_blank" class="custom-link">Ministry of AYUSH</a>, is actively promoting naturopathy and yoga. This support has led to a significant increase in the popularity and demand for BNYS professionals.</p>
                <div class="row">
                    <div class="col-lg-6">
                        <canvas id="bnysGrowthChart"></canvas>
                    </div>
                    <div class="col-lg-6">
                        <p class="text-muted">The BNYS course is gaining traction due to its emphasis on holistic, preventive healthcare. The Ministry of AYUSH continues to fund research, awareness programs, and wellness initiatives, making BNYS a highly sought-after career path.</p>
                    </div>
                </div>
            </div>

            <!-- Chart for Growth in Popularity -->
            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
            <script>
                document.addEventListener("DOMContentLoaded", function () {
                    var ctx = document.getElementById('bnysGrowthChart').getContext('2d');
                    var bnysGrowthChart = new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: ['2018', '2019', '2020', '2021', '2022', '2023'],
                            datasets: [{
                                label: 'Enrollment Growth',
                                data: [150, 300, 450, 600, 800, 1000],
                                borderColor: '#0056b3',
                                backgroundColor: 'rgba(0, 86, 179, 0.2)',
                                fill: true
                            }]
                        },
                        options: {
                            responsive: true,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    title: {
                                        display: true,
                                        text: 'Enrollment Numbers'
                                    }
                                },
                                x: {
                                    title: {
                                        display: true,
                                        text: 'Year'
                                    }
                                }
                            }
                        }
                    });
                });
            </script>

            <!-- Call to Action -->
            <div class="text-center mt-5">
                <a href="enquiry.php" class="btn btn-english-blue rounded-pill px-5 py-3"><i class="fas fa-arrow-right"></i> Enroll Now</a>
            </div>
        </div>
    </section>

    <?php
    require_once __DIR__ . '/include/seo_static_course_links.php';
    echo render_course_related_seo_links('bnys', ['show_cities' => true]);
    ?>
    <!-- Include Footer -->
    <?php include('include/footer.php'); ?>

    <!-- Include JavaScript Files -->
    <script src="<?= $BASE_URL ?>/js/jquery-3.6.0.min.js"></script>
    <script src="<?= $BASE_URL ?>/js/bootstrap.bundle.min.js"></script>
</body>
</html>
