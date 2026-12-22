<?php
$pageTitle = "Certificate in Telemedicine Assistant | IRME Institute";
$pageDescription = "Enroll in the Certificate in Telemedicine Assistant program. 6-month course, 10th pass eligible. Start your career in remote healthcare today.";
$pageKeywords = "telemedicine assistant course, telemedicine certification, remote healthcare training, 6-month healthcare course, IRME Institute";
$courseName = 'Certificate in Telemedicine Assistant';
$courseDescription = 'Comprehensive training in telemedicine to become a certified telemedicine assistant. Equip yourself with essential skills for remote healthcare and become a vital part of the healthcare revolution.';
include(__DIR__ . '/include/head.php');
include(__DIR__ . '/include/header.php');
?>
    <!-- Breadcrumb Navigation for Telemedicine Course Page -->
    <nav aria-label="breadcrumb" class="bg-light py-2">
        <div class="container">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="telemedicine.php">Telemedicine</a></li>
                <li class="breadcrumb-item active" aria-current="page">Telemedicine Course</li>
            </ol>
        </div>
    </nav>
    <!-- Main Content -->
    <section class="certificate-program-info py-5">
        <div class="container">
            <div class="row section-spacing">
                <!-- Introduction Section -->
                <div class="col-12 text-center mb-5">
                    <div class="mb-3">
                        <img src="<?= htmlspecialchars($BASE_URL . '/images/logo-stacked.png', ENT_QUOTES, 'UTF-8') ?>" alt="IRME Telemedicine stacked logo" title="Certificate in Telemedicine Assistant" class="img-fluid" width="1400" height="1360" loading="lazy" decoding="async" style="max-width: 148px; height: auto;">
                    </div>
                    <h1 class="display-4">Certificate in Telemedicine Assistant</h1>
                    <p class="lead">IRME Institute offers a comprehensive Certificate in Telemedicine Assistant program to train healthcare professionals and aspiring individuals in the field of telemedicine. Equip yourself with essential skills and become a vital part of the healthcare revolution.</p>
                </div>

                <!-- Course Details Section -->
                <div class="col-12 mb-5">
                    <h2 class="h3"><i class="bi bi-book text-primary"></i> Course Details</h2>
                    <ul class="list-group">
                        <li class="list-group-item"><strong>Duration:</strong> 6 Months</li>
                        <li class="list-group-item"><strong>Eligibility:</strong> 10th Pass (No age restrictions)</li>
                        <li class="list-group-item"><strong>Mode of Study:</strong> Online and Offline options available</li>
                        <li class="list-group-item"><strong>Certification:</strong> IRME Institute Certified</li>
                    </ul>
                </div>

                <!-- Course Content Section -->
                <div class="col-12 mb-5">
                    <h2 class="h3"><i class="bi bi-journal-text text-success"></i> Course Content</h2>
                    <p>The Certificate in Telemedicine Assistant program covers essential topics to provide comprehensive training:</p>
                    <ul class="list-group">
                        <li class="list-group-item"><strong>Introduction to Telemedicine:</strong> History, benefits, and future scope</li>
                        <li class="list-group-item"><strong>Telemedicine Technologies:</strong> Understanding software and hardware used</li>
                        <li class="list-group-item"><strong>Clinical Applications:</strong> How telemedicine is applied in real-world scenarios</li>
                        <li class="list-group-item"><strong>Data Security:</strong> Ensuring the privacy and security of patient data</li>
                        <li class="list-group-item"><strong>Communication Skills:</strong> Training for effective virtual consultations</li>
                        <li class="list-group-item"><strong>Practical Training:</strong> Hands-on experience with telemedicine tools</li>
                    </ul>
                </div>

                <!-- Benefits of the Program -->
                <div class="col-12 mb-5">
                    <h2 class="h3"><i class="bi bi-trophy text-warning"></i> Benefits of the Program</h2>
                    <ul class="list-group">
                        <li class="list-group-item">Gain expertise in the rapidly growing telemedicine sector</li>
                        <li class="list-group-item">Flexible learning options to suit your schedule</li>
                        <li class="list-group-item">Hands-on training with real telemedicine platforms</li>
                        <li class="list-group-item">Opportunities for job placements and internships</li>
                    </ul>
                </div>

                <!-- Career Opportunities -->
                <div class="col-12 mb-5">
                    <h2 class="h3"><i class="bi bi-briefcase text-info"></i> Career Opportunities</h2>
                    <p>Upon successful completion of the program, you can pursue roles such as:</p>
                    <ul class="list-inline">
                        <li class="list-inline-item"><i class="bi bi-check-circle text-primary"></i> Telemedicine Assistant</li>
                        <li class="list-inline-item"><i class="bi bi-check-circle text-primary"></i> Healthcare Coordinator</li>
                        <li class="list-inline-item"><i class="bi bi-check-circle text-primary"></i> Virtual Health Support</li>
                        <li class="list-inline-item"><i class="bi bi-check-circle text-primary"></i> Remote Patient Monitoring Specialist</li>
                    </ul>
                </div>

                <!-- How to Enroll Section -->
                <div class="col-12 mb-5">
                    <h2 class="h3"><i class="bi bi-pencil-square text-danger"></i> How to Enroll</h2>
                    <p>Follow these simple steps to join our program:</p>
                    <ol class="list-group list-group-numbered">
                        <li class="list-group-item">Fill out the enrollment form on our website.</li>
                        <li class="list-group-item">Submit the necessary documents, including proof of education and identification.</li>
                        <li class="list-group-item">Pay the course fee and receive confirmation of your enrollment.</li>
                        <li class="list-group-item">Start your journey with our comprehensive training modules.</li>
                    </ol>
                </div>

                <!-- Call to Action -->
                <div class="col-12 text-center mb-5">
                    <a href="apply_now_tcertificate.php" class="btn btn-primary btn-lg"><i class="bi bi-arrow-right-circle"></i>Inquire or Apply Now</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Include Footer -->
    <?php include('include/footer.php'); ?>
</body>
</html>
