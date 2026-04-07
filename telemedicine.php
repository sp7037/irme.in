<?php
$pageTitle = "Telemedicine Course - Train for Remote Healthcare | IRME Institute";
$pageDescription = "Enroll in IRME Institute's Telemedicine Course to master remote healthcare and establish your Telemedicine Center. Learn telehealth, ethics, and setup.";
// Meta keywords can be omitted or kept for legacy SEO purposes
$pageKeywords = "Telemedicine Course, remote healthcare, telemedicine training, healthcare education, IRME Institute, online healthcare services, rural healthcare, telehealth, telemedicine eligibility, telemedicine curriculum";
include(__DIR__ . '/include/head.php');
include(__DIR__ . '/include/header.php');
?>
    <!-- Breadcrumb Navigation for Telemedicine Page -->
    <nav aria-label="breadcrumb" class="bg-light py-2">
        <div class="container">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Telemedicine</li>
            </ol>
        </div>
    </nav>
    <!-- Main Content -->
    <!-- Redesigned Telemedicine Program Section -->
<section class="telemedicine-program py-5">
    <div class="container">
        <div class="row section-spacing">
            <!-- Introduction Section -->
           <div class="col-12 mb-5 text-center">
    <!-- Logo Placement -->
    <div class="mb-3">
        <img src="<?= $BASE_URL ?>/images/logos/IRME_Telemedicine_Logo.webp" alt="IRME Telemedicine Logo" class="img-fluid" width="200" height="124" loading="lazy" style="max-width: 150px;">
    </div>
    <h1 class="display-4 mb-3">Telemedicine Program</h1>
    <p class="lead mb-4">IRME Institute proudly offers a comprehensive Telemedicine Program, equipping you with both the knowledge and resources to establish your own Telemedicine Center and bridge healthcare gaps in rural and urban areas.</p>
</div>


            <!-- Certificate in Telemedicine Specialist -->
            <div class="col-12 mb-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="mb-3"><i class="bi bi-journal-medical text-primary"></i> Certificate in Telemedicine Assistant</h2>
                        <p class="mb-4">Our Certificate in Telemedicine Assistant empowers healthcare professionals and aspiring entrepreneurs with the skills to deliver healthcare through advanced digital platforms. Learn the essentials of telemedicine practice, including technical, ethical, and clinical aspects.</p>
                        
                        <h4 class="mb-3 text-secondary">Course Highlights:</h4>
                        <ul class="list-group list-group-flush mb-4">
                            <li class="list-group-item"><strong>Duration:</strong> 6 Months</li>
                            <li class="list-group-item"><strong>Eligibility:</strong> 10th Pass (Age No Bar)</li>
                            <li class="list-group-item"><strong>Course Content:</strong>
                                <ul class="mt-2">
                                    <li>Introduction to Telemedicine: History, benefits, and evolution</li>
                                    <li>Telemedicine Technologies: Platforms, devices, and software</li>
                                    <li>Clinical Applications: Uses in primary care, mental health, etc.</li>
                                    <li>Legal & Ethical Considerations: Regulations and data privacy</li>
                                    <li>Data Security and Privacy: Techniques to secure patient information</li>
                                    <li>Implementation & Management: Strategies for efficient service delivery</li>
                                    <li>Communication Skills: Training for virtual patient interactions</li>
                                    <li>Future Trends: AI, mobile health, and emerging technologies</li>
                                </ul>
                            </li>
                        </ul>
                        <a href="telemedicine_course.php" class="btn btn-outline-primary"><i class="bi bi-box-arrow-right"></i>Know more</a>
                        <a href="apply_now_tcertificate.php" class="btn btn-primary btn-lg"><i class="bi bi-arrow-right-circle"></i>Inquire or Apply Now</a>
                    </div>
                </div>
            </div>

            <!-- Opening a Telemedicine Center -->
            <div class="col-12 mb-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="mb-3"><i class="bi bi-hospital-fill text-success"></i> Open Your Own Telemedicine Center</h2>
                        <p class="mb-4">Set up a Telemedicine Center with our turnkey solution, guided by expert support. Suitable for non-medical professionals, our program helps you establish a center that aligns with government healthcare initiatives.</p>
                        
                        <h4 class="mb-3 text-secondary">Program Benefits:</h4>
                        <ul class="list-group list-group-flush mb-4">
                            <li class="list-group-item"><strong>5-Year Approval:</strong> Guaranteed operational license</li>
                            <li class="list-group-item"><strong>Complete Guidance:</strong> From setup to management</li>
                            <li class="list-group-item"><strong>Affordable Setup:</strong> Minimal cost, with technology and branding assistance</li>
                            <li class="list-group-item"><strong>Renowned Doctors:</strong> Consultations by acclaimed specialists</li>
                            <li class="list-group-item"><strong>Free Consultations:</strong> 10 free sessions per month</li>
                            <li class="list-group-item"><strong>No Medical License Needed:</strong> Operate without a medical degree</li>
                            <li class="list-group-item"><strong>Institute Registration:</strong> NOC and registration provided</li>
                            <li class="list-group-item"><strong>Branding & Advertisement:</strong> Support for marketing strategies</li>
                            <li class="list-group-item"><strong>Flexible Infrastructure:</strong> Use your existing setup</li>
                            <li class="list-group-item"><strong>Government Support:</strong> Aligns with healthcare initiatives</li>
                            <li class="list-group-item"><strong>Special Offer:</strong> 50% off consultancy fees for early applicants</li>
                        </ul>
                        <blockquote class="blockquote text-danger mt-3"><strong>
                        “झोला छाप डॉक्टर कहलाने और बनने से बचें, अपना क्लिनिक गर्व के साथ चलाएं।”
                        </strong></blockquote>
                        <div class="mt-4">
                            <a href="telemedicine_center.php" class="btn btn-outline-success me-2"><i class="bi bi-info-circle"></i> Know More</a>
                            <a href="apply_now.php" class="btn btn-success"><i class="bi bi-pencil-square"></i> Apply Now</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>


    <!-- Include Footer -->
    <?php include('include/footer.php'); ?>

    <!-- Include JavaScript Files -->
    <script src="js/jquery-3.6.0.min.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
</body>
</html>
