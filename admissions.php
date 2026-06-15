<?php 
$pageTitle = "Admissions Open 2024 | Institute of Rural Medical Education";
$pageDescription = "Admissions are now open for 2024 at IRME. Join our top healthcare, paramedical, and telemedicine courses. Enroll now for a career in primary health care.";
$pageKeywords = "admissions open 2024, IRME admissions, primary health care courses, paramedical courses, telemedicine courses, healthcare education, rural health courses, CMS ED admissions, BNYS course 2024, first aid training, paramedical colleges in India";
include('include/header.php');
?>
<body>
      <!-- Breadcrumb Navigation -->
    <nav aria-label="breadcrumb" class="bg-light py-2">
        <div class="container">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Admissions</li>
            </ol>
        </div>
    </nav>
    <!-- Admissions Banner Section -->
    <section class="admissions-banner text-center text-white" style="background: url('images/admissions-banner.jpg') no-repeat center center; background-size: cover; padding: 80px 0;">
        <div class="container">
            <h1 class="display-4">Admissions Open 2024</h1>
            <p class="lead">Join our leading healthcare, paramedical, and telemedicine courses and step into a brighter future.</p>
            <p>
                IRME Institute, establsihed year 2018 under the central governent registered organization Tarbiyat Sociotech Foundation, Delhi. 
            </p>
             <p>
                Promoting health education in rural India. Through community health awareness and medical services courses like,CMS ED , Cupping Therapy, EMT, BAMS, BEMS,
               , Yoga and Naturopathy and Telemedicine.
            </p>
            <a href="enquiry.php" class="btn btn-primary btn-lg">Course Enquiry</a>
        </div>
    </section>

    <!-- Admissions Details Section -->

<section class="admissions-details py-5">
    <div class="container">
        <h2 class="text-center mb-4">Why Choose IRME?</h2>
        <p class="text-center mb-5">
            At the Institute of Rural Medical Education (IRME), we are committed to transforming healthcare education. 
            Our programs focus on developing future leaders in healthcare, telemedicine, paramedical sciences, and yoga and naturopathy. 
            Discover why thousands of students trust us for their medical education journey.
        </p>
        <div class="row">
            <!-- Feature 1 -->
            <div class="col-md-4 text-center" style="position: relative; overflow: hidden; border-radius: 15px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);">
                <!-- Video Background -->
                <video autoplay muted loop playsinline style="width: 100%; height: 100%; object-fit: cover; border-radius: 15px;">
                    <source src="videos/Telemedicine02.mp4" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
                <!-- Text Content -->
                <div style="position: absolute; bottom: 10px; left: 50%; transform: translateX(-50%); z-index: 2; color: white; text-align: center; background: rgba(0, 0, 0, 0.1); padding: 10px; border-radius: 10px;">
                    <h4 style="font-weight: bold; font-size: 18px;">Expert Faculty</h4>
                </div>
            </div>

            <!-- Feature 2 -->
            <div class="col-md-4 text-center" style="position: relative; overflow: hidden; border-radius: 15px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1); margin-top: 20px;">
                <!-- Video Background -->
                <video autoplay muted loop playsinline style="width: 100%; height: 100%; object-fit: cover; border-radius: 15px;">
                    <source src="videos/yoga/yoga_04.mp4" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
                <!-- Text Content -->
                <div style="position: absolute; bottom: 10px; left: 50%; transform: translateX(-50%); z-index: 2; color: white; text-align: center; background: rgba(0, 0, 0, 0.1); padding: 10px; border-radius: 10px;">
                    <h4 style="font-weight: bold; font-size: 18px;">Online Training</h4>
                </div>
            </div>

            <!-- Feature 3 -->
            <div class="col-md-4 text-center" style="position: relative; overflow: hidden; border-radius: 15px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1); margin-top: 20px;">
                <!-- Video Background -->
                <video autoplay muted loop playsinline style="width: 100%; height: 100%; object-fit: cover; border-radius: 15px;">
                    <source src="videos/yoga/yoga_02.mp4" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
                <!-- Text Content -->
                <div style="position: absolute; bottom: 10px; left: 50%; transform: translateX(-50%); z-index: 2; color: white; text-align: center; background: rgba(0, 0, 0, 0.1); padding: 10px; border-radius: 10px;">
                    <h4 style="font-weight: bold; font-size: 18px;">Promoting health-wellness</h4>
                </div>
            </div>
        </div>

        <!-- Additional Section for SEO -->
        <div class="row mt-5">
            <div class="col-md-12">
                <p>
                    IRME specializes in a range of healthcare programs, including <strong>Telemedicine</strong>, <strong>CMS ED</strong>, 
                    <strong>Yoga and Naturopathy</strong>, and other professional certifications. With a focus on rural healthcare, we provide 
                    hands-on training, interactive workshops, and flexible learning options, empowering students to make a difference in 
                    underserved communities. Join us and be part of a mission to transform the healthcare landscape in India.
                </p>
            </div>
        </div>
    </div>
</section>

    <!-- Available Courses Section -->
<section class="available-courses py-5 bg-light">
    <div class="container">
        <h2 class="text-center mb-4">Courses Offered</h2>
        <div class="row">
            <!-- Course 1: Telemedicine -->
            <div class="col-md-4 text-center">
                <a href="telemedicine.php" class="course-link">
                    <i class="fas fa-stethoscope fa-3x text-success"></i> <!-- Icon in green -->
                    <h5 class="mt-3">Telemedicine</h5>
                </a>
            </div>
            <!-- Course 2: CMS ED -->
            <div class="col-md-4 text-center">
                <a href="cms_ed.php" class="course-link">
                    <i class="fas fa-hospital fa-3x text-success"></i>
                    <h5 class="mt-3">CMS ED</h5>
                </a>
            </div>
            <!-- Course 3: DNYS -->
            <div class="col-md-4 text-center">
                <a href="dnys.php" class="course-link">
                    <i class="fas fa-leaf fa-3x text-success"></i>
                    <h5 class="mt-3">DNYS</h5>
                </a>
            </div>
        </div>
        <div class="row mt-4">
            <!-- Course 4: Cupping Therapy -->
            <div class="col-md-4 text-center">
                <a href="cupping_therapy.php" class="course-link">
                    <i class="fas fa-hand-holding-medical fa-3x text-success"></i>
                    <h5 class="mt-3">Cupping Therapy</h5>
                </a>
            </div>
            <!-- Course 5: First Aid -->
            <div class="col-md-4 text-center">
                <a href="first-aid.php" class="course-link">
                    <i class="fas fa-ambulance fa-3x text-success"></i>
                    <h5 class="mt-3">First Aid</h5>
                </a>
            </div>
            <!-- Course 6: BNYS -->
            <div class="col-md-4 text-center">
                <a href="bnys.php" class="course-link">
                    <i class="fas fa-user-md fa-3x text-success"></i>
                    <h5 class="mt-3">BNYS</h5>
                </a>
            </div>
        </div>
        <div class="row mt-4">
            <!-- Course 7: BAMS -->
            <div class="col-md-4 text-center">
                <a href="bams.php" class="course-link">
                    <i class="fas fa-briefcase-medical fa-3x text-success"></i> <!-- Icon for BAMS -->
                    <h5 class="mt-3">BAMS</h5>
                </a>
            </div>
            <!-- Course 8: BEMS -->
            <div class="col-md-4 text-center">
                <a href="bems.php" class="course-link">
                    <i class="fas fa-pills fa-3x text-success"></i> <!-- Icon for BEMS -->
                    <h5 class="mt-3">BEMS</h5>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Custom Styling -->
<style>
    .course-link {
        text-decoration: none;
        color: inherit;
        transition: transform 0.3s ease-in-out;
    }

    .course-link:hover {
        transform: translateY(-10px);
    }

    .course-link i {
        margin-bottom: 10px;
    }
</style>


    <!-- How to Apply Section -->
    <section class="how-to-apply py-5">
        <div class="container">
            <h2 class="text-center mb-4">How to Apply</h2>
            <ol class="list-group list-group-numbered">
                <li class="list-group-item">Visit the <a href="enquiry.php">Course Enquiry</a> page and fill out the inquiry form.</li>
                <li class="list-group-item">Attach required documents like ID proof, academic certificates, and passport-sized photos.</li>
                <li class="list-group-item">Submit the application and pay the required fee.</li>
                <li class="list-group-item">Receive confirmation and further details from our admissions team.</li>
            </ol>
        </div>
    </section>

    <!-- Google Map Section -->
    <section class="google-map py-5">
        <div class="container">
            <h2 class="text-center mb-4">Our Location</h2>
            <div class="map-container" style="overflow: hidden; position: relative; height: 400px;">
               <iframe src="https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d13862.022854313413!2d77.670083!3d29.7051071!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x390ea43c80f76035%3A0x32c7f531b1452869!2sInstitute%20of%20Rural%20Medical%20Education!5e0!3m2!1sen!2sin!4v1732431454232!5m2!1sen!2sin"
               width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
        </div>
    </section>

    <!-- Include Footer -->
    <?php include('include/footer.php'); ?>
</body>
</html>
