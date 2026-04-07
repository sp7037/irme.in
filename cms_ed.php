 <?php
$pageTitle = "CMS ED Course | IRME Institute";
$pageDescription = "Explore IRME Institute's CMS ED Course, designed to equip healthcare professionals with essential medical skills for rural healthcare, following WHO guidelines.";
$pageKeywords = "CMS ED Course, rural healthcare, WHO guidelines, medical training, healthcare education, IRME Institute, healthcare course eligibility";
include(__DIR__ . '/include/head.php');
include(__DIR__ . '/include/header.php');
?>
    <!-- Course Hero -->
     <?php
     $courseName = 'Primary Health Care Course (CMS ED)';
     $courseAbbr = 'CMS ED';
     $courseIcon = '🏥';
     $courseDuration = '3 Semesters';
     $courseDescription = 'Equip healthcare professionals with essential medical skills for rural healthcare, following WHO guidelines and best practices in primary care.';
     include('include/course-hero.php');
     ?>

     <!-- Breadcrumb Navigation -->
    <nav aria-label="breadcrumb" class="bg-light py-2">
        <div class="container">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= $BASE_URL ?>/index.php">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">CMS ED Course</li>
            </ol>
        </div>
    </nav>
    <!-- Course Overview Section -->
    <section class="course-overview py-5">
        <div class="container">
            <div class="text-center mx-auto pb-5" style="max-width: 800px;">
                <h2><i class="fas fa-book-open icon-dark-red"></i> CMS ED Course Overview</h2>
                <p class="text-muted">IRME Institute's CMS ED Course is meticulously designed to equip healthcare professionals with essential medical skills for serving rural communities. This course adheres to W.H.O. guidelines, ensuring students are prepared for real-world challenges in primary healthcare.</p>
            </div>

            <!-- Eligibility, Duration, and Fee Structure -->
            <div class="row g-5 section-spacing">
                <div class="col-lg-4">
                    <h4><i class="fas fa-graduation-cap icon-english-blue"></i> Eligibility</h4>
                    <p>Applicants must have completed 10th grade with science subjects. Ideal for individuals passionate about rural healthcare and community service.</p>
                </div>
                <div class="col-lg-4">
                    <h4><i class="fas fa-hourglass-half icon-dark-red"></i> Duration</h4>
                    <p>The course spans 1 year and 6 months (3 semesters), with a fast-track option for experienced candidates. It combines theoretical and practical training.</p>
                </div>
                <div class="col-lg-4">
                    <h4><i class="fas fa-money-bill-wave icon-english-blue"></i> Fee Structure</h4>
                    <p>Affordable fees with installment plans available. Discounts are offered to experienced healthcare workers and volunteers.</p>
                </div>
            </div>

            <!-- Course Procedure and Benefits -->
            <div class="section-spacing">
                <h4><i class="fas fa-chalkboard-teacher icon-dark-red"></i> Course Procedure & Benefits</h3>
                <p>The CMS ED course features a balanced curriculum, with 70% online assignments and 30% practical training. Students complete assignments, undergo practical sessions, and take a final exam to earn their diploma.</p>
                <ul class="text-muted">
                    <li><i class="fas fa-check icon-english-blue"></i> Practice W.H.O.-approved medicines in rural areas.</li>
                    <li><i class="fas fa-check icon-dark-red"></i> Develop critical medical and paramedical skills.</li>
                    <li><i class="fas fa-check icon-english-blue"></i> Address basic healthcare needs in underserved communities.</li>
                </ul>
            </div>

            <!-- W.H.O. Guidelines and Historical Context -->
<div class="section-spacing">
    <h4><i class="fas fa-globe icon-english-blue"></i> W.H.O. Guidelines & Historical Background</h3>
    <p>The CMS ED curriculum follows the World Health Organization's (W.H.O.) recommendations for primary healthcare practices. Established in 1948, W.H.O. has consistently emphasized the importance of primary healthcare in achieving "Health for All." At the primary healthcare level, community health workers and paramedical personnel play a crucial role in health promotion, disease prevention, and the treatment of common illnesses.</p>
    <p>Countries in W.H.O.’s South-East Asia Region have prepared lists of essential drugs based on quality, efficacy, safety, availability, and low cost, derived from the W.H.O. model list of essential drugs. Health workers are trained to use simple drugs to treat common illnesses, gain community trust, and recognize when to refer patients to doctors. This knowledge enables them to manage common ailments effectively while understanding the stages of illness that require medical intervention.</p>
    <p>This initiative equips healthcare workers with the necessary skills to use essential drugs, manage common illnesses, and address emergencies, such as injuries, burns, and poisoning. The W.H.O. guidelines serve as a foundation, providing clear and practical instructions to empower paramedical and community health workers in their critical roles.</p>
    </a>
</div>


            <!-- What You Get After Completion -->
            <div class="section-spacing">
                <h4"><i class="fas fa-award icon-dark-red"></i> What You Receive Upon Completion</h3>
                <ul class="text-muted">
                    <li><i class="fas fa-certificate icon-english-blue"></i> Diploma Certificate and Marksheet</li>
                    <li><i class="fas fa-id-badge icon-dark-red"></i> Practice License (All India Rural Areas)</li>
                    <li><i class="fas fa-book icon-english-blue"></i> <a href="<?= $BASE_URL ?>/shop" class="custom-link">W.H.O.-approved medicine handbook</a></li>
                    <li><i class="fas fa-user-friends icon-dark-red"></i> Membership in All India Paramedical Council for 5 years</li>
                    <li><i class="fas fa-eye icon-english-blue"></i> <a href="#" id="showCertificatesLink" class="custom-link" onclick="toggleCertificates(event)">Sample Certificates</a></li>
                </ul>
                <p class="text-muted small mt-3">For <strong>ALL INDIA PARAMEDICAL COUNCIL (I.R.M.E) annual membership</strong> (fees, digital certificate, CMS ED book buyer rate), see the <a href="<?= $BASE_URL ?>/membership.php" class="custom-link">public membership information page</a>.</p>

                <!-- Hidden Certificates Section -->
                <div class="row mt-4" id="certificatesSection" style="display: none;">
                    <!-- Diploma Certificate Thumbnail -->
                    <div class="col-md-4">
                        <img src="images/certificates/Certificate.webp"
                             srcset="images/certificates/Certificate-small.webp 400w, images/certificates/Certificate.webp 800w"
                             sizes="(max-width: 600px) 400px, 800px"
                             class="img-fluid rounded shadow-sm thumbnail" alt="Sample Diploma" width="800" height="571" loading="lazy" oncontextmenu="return false;" data-bs-toggle="modal" data-bs-target="#diplomaModal">
                        <p class="text-center mt-2 text-muted">Sample Diploma Certificate</p>
                    </div>

                    <!-- Marksheet Thumbnail -->
                    <div class="col-md-4">
                        <img src="images/certificates/Marksheet.webp"
                             srcset="images/certificates/Marksheet-small.webp 400w, images/certificates/Marksheet.webp 800w"
                             sizes="(max-width: 600px) 400px, 800px"
                             class="img-fluid rounded shadow-sm thumbnail" alt="Sample Marksheet" width="800" height="1120" loading="lazy" oncontextmenu="return false;" data-bs-toggle="modal" data-bs-target="#marksheetModal">
                        <p class="text-center mt-2 text-muted">Sample Marksheet</p>
                    </div>

                    <!-- Council Registration Thumbnail -->
                    <div class="col-md-4">
                        <img src="images/certificates/Council_registration.webp"
                             srcset="images/certificates/Council_registration-small.webp 400w, images/certificates/Council_registration.webp 528w"
                             sizes="(max-width: 600px) 400px, 528px"
                             class="img-fluid rounded shadow-sm thumbnail" alt="Sample Council Registration" width="528" height="759" loading="lazy" oncontextmenu="return false;" data-bs-toggle="modal" data-bs-target="#councilModal">
                        <p class="text-center mt-2 text-muted">Sample Council Registration</p>
                    </div>
                </div>
            </div>

            <!-- Modals for Enlarged Images -->
            <!-- Diploma Modal -->
            <div class="modal fade" id="diplomaModal" tabindex="-1" aria-labelledby="diplomaModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-body">
                            <img src="images/certificates/Certificate.webp" class="img-fluid rounded" alt="Sample Diploma" width="800" height="571" loading="lazy" oncontextmenu="return false;">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Marksheet Modal -->
            <div class="modal fade" id="marksheetModal" tabindex="-1" aria-labelledby="marksheetModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-body">
                            <img src="images/certificates/Marksheet.webp" class="img-fluid rounded" alt="Sample Marksheet" width="800" height="1120" loading="lazy" oncontextmenu="return false;">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Council Registration Modal -->
            <div class="modal fade" id="councilModal" tabindex="-1" aria-labelledby="councilModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-body">
                            <img src="images/certificates/Council_registration.webp" class="img-fluid rounded" alt="Sample Council Registration" width="528" height="759" loading="lazy" oncontextmenu="return false;">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- CMS ED Book SEO Section -->
<section class="cms-ed-book-section py-5 bg-light">
  <div class="container">
    <div class="row align-items-center g-5">

      <!-- Book Image -->
      <div class="col-lg-5 text-center">
        <img
          src="https://irme.in/buy/wp-content/uploads/2024/01/CMS_ED_Book.webp"
          alt="CMS ED Book – WHO Approved Medicine Handbook for Rural Medical Practice"
          class="img-fluid rounded shadow"
          width="400"
          height="500"
          loading="lazy"
        >
      </div>

      <!-- SEO Content -->
      <div class="col-lg-7">
        <h2 class="mb-3">
          CMS ED Book – W.H.O.-Approved Medicine Handbook
        </h2>

        <p class="text-muted">
          The <strong>CMS ED Book</strong> is a comprehensive, practice-oriented 
          <strong>W.H.O.-aligned medicine handbook</strong> specially prepared for 
          <strong>CMS ED students, rural medical practitioners, paramedical staff, 
          and community health workers</strong>.
        </p>

        <p>
          Candidates searching for <strong>CMS ED book</strong>, 
          <strong>W.H.O. CMS ED guidelines</strong>, 
          <strong>primary healthcare medicine handbook</strong>, or 
          <strong>essential drugs list for rural practice</strong> 
          will find this book uniquely useful for both 
          <strong>examinations and real-world clinical work</strong>.
        </p>

        <h4 class="mt-4">What This CMS ED Book Covers</h4>
        <ul class="text-muted">
          <li>✔ W.H.O.-recommended essential medicines list</li>
          <li>✔ Dosage, indications & contraindications (simplified)</li>
          <li>✔ Treatment of common illnesses in rural settings</li>
          <li>✔ Emergency care: burns, injuries, poisoning & first aid</li>
          <li>✔ Referral guidelines – when to send patients to doctors</li>
          <li>✔ Exam-oriented + practice-ready explanations</li>
        </ul>

        <h4 class="mt-4">Who Should Buy This Book?</h4>
        <ul class="text-muted">
          <li>✔ CMS ED Course Students</li>
          <li>✔ Rural Medical Practitioners</li>
          <li>✔ Community Health Workers</li>
          <li>✔ Paramedical & Primary Health Care Staff</li>
          <li>✔ NGOs & Health Training Institutes</li>
        </ul>

        <div class="mt-4">
          <a 
            href="<?= $BASE_URL ?>/shop" 
            class="btn btn-english-blue btn-lg rounded-pill px-5 py-3"
          >
            <i class="fas fa-shopping-cart"></i> Buy CMS ED Book Online
          </a>
        </div>

        <p class="small text-muted mt-3">
          🔍 Popular search terms: CMS ED book, WHO CMS ED guidelines, 
          CMS ED medicine handbook, rural healthcare medicine book, 
          essential drugs WHO primary healthcare.
        </p>
      </div>

    </div>
  </div>
</section>

<div class="text-center mt-5">
                <a href="enquiry.php" class="btn btn-english-blue rounded-pill px-5 py-3"><i class="fas fa-arrow-right"></i> Enquire Now</a>
            </div>
    <!-- Include Footer -->
    <?php
    require_once __DIR__ . '/include/seo_static_course_links.php';
    echo render_course_related_seo_links('cms-ed', ['show_cities' => true]);
    ?>
    <?php include('include/footer.php'); ?>

    <!-- Bootstrap JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleCertificates(event) {
            event.preventDefault();
            const certificatesSection = document.getElementById('certificatesSection');
            certificatesSection.style.display = certificatesSection.style.display === 'none' ? 'block' : 'none';
        }
    </script>
 <?php include('include/foot.php'); ?>