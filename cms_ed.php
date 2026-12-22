 <?php
require_once __DIR__ . '/shop/config.php';
require_once __DIR__ . '/shop/includes/product_image.php';

$cmsEdCoverFallback = $SHOP_BASE . '/assets/images/books/CMSED_Book_title_front.jpeg';
$cmsEdCoverSrc = $cmsEdCoverFallback;
if (!empty($conn)) {
    $slugEsc = mysqli_real_escape_string($conn, 'cms-ed-book');
    $coverRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT image_url FROM shop_products WHERE slug='$slugEsc' AND is_active=1 LIMIT 1"));
    if ($coverRow && trim((string) ($coverRow['image_url'] ?? '')) !== '') {
        $cmsEdCoverSrc = shop_normalize_product_image_url($coverRow['image_url'], $cmsEdCoverFallback, $SHOP_BASE);
    }
}
$cmsEdCoverWebpFs = __DIR__ . '/shop/assets/images/books/cms-ed-book-cover.webp';
$cmsEdCoverWebpUrl = $SHOP_BASE . '/assets/images/books/cms-ed-book-cover.webp';
$cmsEdHasCoverWebp = is_file($cmsEdCoverWebpFs);
// Absolute URLs so browsers always request https://irme.in/shop/assets/... (avoids stale relative/cache confusion).
$cmsEdCoverSrcAbs = shop_absolute_public_url($cmsEdCoverSrc);
$cmsEdCoverFallbackAbs = shop_absolute_public_url($cmsEdCoverFallback);
$cmsEdCoverWebpUrlAbs = $cmsEdHasCoverWebp ? shop_absolute_public_url($cmsEdCoverWebpUrl) : '';

$pageTitle = "CMS ED (Primary Health Care) Admission 2026 – Fees, Eligibility, Duration & Career Scope | IRME";
$pageDescription = "CMS ED admission 2026: fees, eligibility, duration, and WHO-aligned primary healthcare training at IRME. Compare options and apply now—get guidance from our admissions team.";
$pageKeywords = "CMS ED admission 2026, CMS ED fees, CMS ED eligibility, primary health care course, IRME Institute, rural healthcare, WHO guidelines";
$pageImage = '/images/home/course-cms-ed.webp';
$pageImageAlt = 'Woman primary-care clinician in a white coat counselling a male patient for CMS ED training';
include(__DIR__ . '/include/head.php');
include(__DIR__ . '/include/header.php');
?>
     <!-- Breadcrumb Navigation -->
    <nav aria-label="breadcrumb" class="irme-breadcrumb-bar">
        <div class="container">
            <ol class="breadcrumb irme-breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">CMS ED Course</li>
            </ol>
        </div>
    </nav>

    <!-- Course Hero -->
     <?php
     require_once __DIR__ . '/include/irme_whatsapp_book.php';
     $courseName = 'CMS ED (Primary Health Care) Admission 2026';
     $courseAbbr = 'CMS ED';
     $courseIcon = 'CMS';
     $courseDuration = '3 Semesters';
     $courseDescription = 'Target CMS ED for 2026? See fees, eligibility, and admission steps for IRME’s primary healthcare programme—built for real rural practice. Apply now or get guidance to choose the right intake.';
     $courseHeroConversionEnhanced = true;
     $courseTrustGuidanceName = 'CMS ED';
     $courseHeroImage = '/images/home/course-cms-ed.webp';
     $courseHeroImageAlt = 'Woman primary-care clinician in a white coat counselling a male patient for CMS ED training';
     $courseHeroImageTitle = 'CMS ED primary health care course at IRME Institute';
     include('include/course-hero.php');
     ?>
    <!-- Course Overview Section -->
    <section id="course-details" class="course-overview cms-ed-modern py-5">
        <div class="container">
            <div class="text-center mx-auto pb-5" style="max-width: 800px;">
                <h2><i class="fas fa-book-open icon-dark-red"></i> CMS ED Course Overview — 2026</h2>
                <p class="text-muted">Use this overview to align your 2026 CMS ED admission plan—fees, eligibility, and duration—then move forward with confidence. Need help shortlisting options? Apply now and our team will walk you through the next steps.</p>
            </div>

            <?php
            $cmsEdHeroFile = __DIR__ . '/images/home/course-cms-ed.webp';
            $cmsEdHeroVer = is_file($cmsEdHeroFile) ? (string) filemtime($cmsEdHeroFile) : '1';
            $cmsEdHeroW = 900;
            $cmsEdHeroH = 624;
            if (is_file($cmsEdHeroFile)) {
                $cmsEdHeroSize = @getimagesize($cmsEdHeroFile);
                if (is_array($cmsEdHeroSize)) {
                    $cmsEdHeroW = (int) $cmsEdHeroSize[0];
                    $cmsEdHeroH = (int) $cmsEdHeroSize[1];
                }
            }
            $cmsEdHeroBase = isset($BASE_URL) ? $BASE_URL : '';
            ?>
            <figure class="cms-ed-feature-photo">
                <img
                    src="<?= htmlspecialchars($cmsEdHeroBase . '/images/home/course-cms-ed.webp?v=' . $cmsEdHeroVer, ENT_QUOTES, 'UTF-8') ?>"
                    alt="Woman primary-care clinician in a white coat counselling a male patient for CMS ED training"
                    title="CMS ED primary health care counselling at IRME Institute"
                    width="<?= (int) $cmsEdHeroW ?>"
                    height="<?= (int) $cmsEdHeroH ?>"
                    loading="lazy"
                    decoding="async"
                >
                <figcaption>Primary health care counselling for CMS ED training</figcaption>
            </figure>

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

            <div class="section-spacing">
                <h4><i class="fas fa-star icon-dark-red"></i> Why Choose This Course?</h4>
                <ul class="text-muted">
                    <li><i class="fas fa-check icon-english-blue"></i> <strong>Career scope:</strong> CMS ED prepares you for frontline primary care roles where community trust matters most.</li>
                    <li><i class="fas fa-check icon-dark-red"></i> <strong>Demand in India:</strong> Rural and semi-urban areas need trained workers who can manage common illnesses and refer correctly.</li>
                    <li><i class="fas fa-check icon-english-blue"></i> <strong>Practical opportunities:</strong> Hands-on training complements assignments so skills stay relevant in the field.</li>
                    <li><i class="fas fa-check icon-dark-red"></i> <strong>Certification value:</strong> Diploma + pathway support helps you stand out for rural postings and allied health roles.</li>
                </ul>
                <p class="small text-muted mb-1">Talk to our admission expert today for guidance.</p>
                <p class="small text-muted mb-1">Get complete admission support from IRME—from eligibility to documentation.</p>
                <p class="small text-muted mb-0">Contact now to check eligibility for the 2026 intake.</p>
            </div>

            <div class="section-spacing">
                <h4><i class="fas fa-briefcase icon-english-blue"></i> Career Opportunities After CMS ED</h4>
                <ul class="text-muted">
                    <li><i class="fas fa-user-nurse icon-dark-red"></i> Primary care practitioner in rural and community settings</li>
                    <li><i class="fas fa-hands-helping icon-english-blue"></i> Health educator and outreach consultant</li>
                    <li><i class="fas fa-hospital icon-dark-red"></i> Allied support roles with clinics, NGOs, and camps</li>
                    <li><i class="fas fa-briefcase icon-english-blue"></i> Self-employment: start your own consultation or training practice</li>
                </ul>
            </div>

            <!-- Course Procedure and Benefits -->
            <div class="section-spacing">
                <h4><i class="fas fa-chalkboard-teacher icon-dark-red"></i> Course Procedure &amp; Benefits</h4>
                <p>The CMS ED course features a balanced curriculum, with 70% online assignments and 30% practical training. Students complete assignments, undergo practical sessions, and take a final exam to earn their diploma.</p>
                <ul class="text-muted">
                    <li><i class="fas fa-check icon-english-blue"></i> Practice W.H.O.-approved medicines in rural areas.</li>
                    <li><i class="fas fa-check icon-dark-red"></i> Develop critical medical and paramedical skills.</li>
                    <li><i class="fas fa-check icon-english-blue"></i> Address basic healthcare needs in underserved communities.</li>
                </ul>
            </div>

            <!-- W.H.O. Guidelines and Historical Context -->
<div class="section-spacing">
    <h4><i class="fas fa-globe icon-english-blue"></i> W.H.O. Guidelines &amp; Historical Background</h4>
    <p>The CMS ED curriculum follows the World Health Organization's (W.H.O.) recommendations for primary healthcare practices. Established in 1948, W.H.O. has consistently emphasized the importance of primary healthcare in achieving "Health for All." At the primary healthcare level, community health workers and paramedical personnel play a crucial role in health promotion, disease prevention, and the treatment of common illnesses.</p>
    <p>Countries in W.H.O.’s South-East Asia Region have prepared lists of essential drugs based on quality, efficacy, safety, availability, and low cost, derived from the W.H.O. model list of essential drugs. Health workers are trained to use simple drugs to treat common illnesses, gain community trust, and recognize when to refer patients to doctors. This knowledge enables them to manage common ailments effectively while understanding the stages of illness that require medical intervention.</p>
    <p>This initiative equips healthcare workers with the necessary skills to use essential drugs, manage common illnesses, and address emergencies, such as injuries, burns, and poisoning. The W.H.O. guidelines serve as a foundation, providing clear and practical instructions to empower paramedical and community health workers in their critical roles.</p>
</div>


            <!-- What You Get After Completion -->
            <div class="section-spacing">
                <h4><i class="fas fa-award icon-dark-red"></i> What You Receive Upon Completion</h4>
                <ul class="text-muted">
                    <li><i class="fas fa-certificate icon-english-blue"></i> Diploma Certificate and Marksheet</li>
                    <li><i class="fas fa-id-badge icon-dark-red"></i> Practice License (All India Rural Areas)</li>
                    <li><i class="fas fa-book icon-english-blue"></i> <a href="<?= $BASE_URL ?>/cms-ed-book" class="custom-link">CMS ED Handbook — study material &amp; membership offer</a></li>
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
                             class="img-fluid rounded shadow-sm thumbnail" alt="Sample CMS ED diploma certificate from IRME Institute" title="Sample CMS ED diploma certificate" width="800" height="571" loading="lazy" decoding="async" oncontextmenu="return false;" data-bs-toggle="modal" data-bs-target="#diplomaModal">
                        <p class="text-center mt-2 text-muted">Sample Diploma Certificate</p>
                    </div>

                    <!-- Marksheet Thumbnail -->
                    <div class="col-md-4">
                        <img src="images/certificates/Marksheet.webp"
                             srcset="images/certificates/Marksheet-small.webp 400w, images/certificates/Marksheet.webp 800w"
                             sizes="(max-width: 600px) 400px, 800px"
                             class="img-fluid rounded shadow-sm thumbnail" alt="Sample CMS ED marksheet from IRME Institute" title="Sample CMS ED marksheet" width="800" height="1120" loading="lazy" decoding="async" oncontextmenu="return false;" data-bs-toggle="modal" data-bs-target="#marksheetModal">
                        <p class="text-center mt-2 text-muted">Sample Marksheet</p>
                    </div>

                    <!-- Council Registration Thumbnail -->
                    <div class="col-md-4">
                        <img src="images/certificates/Council_registration.webp"
                             srcset="images/certificates/Council_registration-small.webp 400w, images/certificates/Council_registration.webp 528w"
                             sizes="(max-width: 600px) 400px, 528px"
                             class="img-fluid rounded shadow-sm thumbnail" alt="Sample CMS ED council registration document" title="Sample CMS ED council registration" width="528" height="759" loading="lazy" decoding="async" oncontextmenu="return false;" data-bs-toggle="modal" data-bs-target="#councilModal">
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
                            <img src="images/certificates/Certificate.webp" class="img-fluid rounded" alt="Sample CMS ED diploma certificate from IRME Institute" title="Sample CMS ED diploma certificate" width="800" height="571" loading="lazy" decoding="async" oncontextmenu="return false;">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Marksheet Modal -->
            <div class="modal fade" id="marksheetModal" tabindex="-1" aria-labelledby="marksheetModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-body">
                            <img src="images/certificates/Marksheet.webp" class="img-fluid rounded" alt="Sample CMS ED marksheet from IRME Institute" title="Sample CMS ED marksheet" width="800" height="1120" loading="lazy" decoding="async" oncontextmenu="return false;">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Council Registration Modal -->
            <div class="modal fade" id="councilModal" tabindex="-1" aria-labelledby="councilModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-body">
                            <img src="images/certificates/Council_registration.webp" class="img-fluid rounded" alt="Sample CMS ED council registration document" title="Sample CMS ED council registration" width="528" height="759" loading="lazy" decoding="async" oncontextmenu="return false;">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php
    require_once __DIR__ . '/include/irme_related_static_courses.php';
    irme_render_related_static_courses('cms_ed');
    require_once __DIR__ . '/include/irme_course_faq_block.php';
    irme_render_course_faq('cms_ed');
    ?>

    <!-- CMS ED Book SEO Section -->
<style>
.cms-ed-book-cover-wrap{display:flex;align-items:center;justify-content:center;min-height:280px;padding:12px;background:linear-gradient(180deg,#f8fafc 0%,#e2e8f0 100%);border-radius:.5rem;}
.cms-ed-book-cover-img{width:100%;max-width:420px;height:auto;max-height:560px;object-fit:contain;}
</style>
<section class="cms-ed-book-section py-5 bg-light">
  <div class="container">
    <div class="row align-items-center g-5">

      <!-- Book Image (same sources as /shop — avoids broken WP /buy CDN paths) -->
      <div class="col-lg-5 text-center">
        <div class="cms-ed-book-cover-wrap shadow-sm border border-light">
          <?php if ($cmsEdHasCoverWebp) : ?>
          <picture>
            <source type="image/webp" srcset="<?= htmlspecialchars($cmsEdCoverWebpUrlAbs, ENT_QUOTES, 'UTF-8') ?>">
            <img src="<?= htmlspecialchars($cmsEdCoverSrcAbs, ENT_QUOTES, 'UTF-8') ?>"
                 alt="CMS ED Book – WHO Approved Medicine Handbook for Rural Medical Practice"
                 title="CMS ED handbook for rural primary health care practice"
                 class="cms-ed-book-cover-img img-fluid rounded shadow"
                 width="400"
                 height="500"
                 loading="lazy"
                 decoding="async"
                 onerror="this.onerror=null;this.src='<?= htmlspecialchars($cmsEdCoverFallbackAbs, ENT_QUOTES, 'UTF-8') ?>';">
          </picture>
          <?php else : ?>
          <img src="<?= htmlspecialchars($cmsEdCoverSrcAbs, ENT_QUOTES, 'UTF-8') ?>"
               alt="CMS ED Book – WHO Approved Medicine Handbook for Rural Medical Practice"
               title="CMS ED handbook for rural primary health care practice"
               class="cms-ed-book-cover-img img-fluid rounded shadow"
               width="400"
               height="500"
               loading="lazy"
               decoding="async"
               onerror="this.onerror=null;this.src='<?= htmlspecialchars($cmsEdCoverFallbackAbs, ENT_QUOTES, 'UTF-8') ?>';">
          <?php endif; ?>
        </div>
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
          <li>W.H.O.-recommended essential medicines list</li>
          <li>Dosage, indications &amp; contraindications (simplified)</li>
          <li>Treatment of common illnesses in rural settings</li>
          <li>Emergency care: burns, injuries, poisoning &amp; first aid</li>
          <li>Referral guidelines - when to send patients to doctors</li>
          <li>Exam-oriented + practice-ready explanations</li>
        </ul>

        <h4 class="mt-4">Who Should Buy This Book?</h4>
        <ul class="text-muted">
          <li>CMS ED Course Students</li>
          <li>Rural Medical Practitioners</li>
          <li>Community Health Workers</li>
          <li>Paramedical &amp; Primary Health Care Staff</li>
          <li>NGOs &amp; Health Training Institutes</li>
        </ul>

        <div class="mt-4">
          <a 
            href="<?= $BASE_URL ?>/shop" 
            class="btn btn-english-blue btn-lg rounded-pill px-5 py-3"
          >
            <i class="fas fa-shopping-cart"></i> Buy CMS ED Book Online
          </a>
          <a
            href="<?= $BASE_URL ?>/cms-ed-book"
            class="btn btn-outline-secondary btn-lg rounded-pill px-4 py-3 ms-md-2 mt-2 mt-md-0"
          >
            Best CMS ED Book - details
          </a>
          <a href="<?= htmlspecialchars(irme_whatsapp_cms_ed_book_membership_url(), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-success btn-lg rounded-pill px-4 py-3 ms-md-2 mt-2 mt-md-0" target="_blank" rel="noopener noreferrer" onclick="typeof trackWhatsAppClick === 'function' && trackWhatsAppClick('cms_ed_book_section')"><i class="fab fa-whatsapp"></i> WhatsApp</a>
        </div>

        <p class="small text-muted mt-3 mb-2">
          Deep dive: <a href="<?= $BASE_URL ?>/cms-ed-book">Best CMS ED Book</a> | <a href="<?= $BASE_URL ?>/cms-ed-book">CMS ED Study Material</a> on the handbook landing page (Primary Health Care / W.H.O.-based FAQ).
        </p>

        <p class="small text-muted mt-0">
          Popular search terms: CMS ED book, WHO CMS ED guidelines,
          CMS ED medicine handbook, rural healthcare medicine book, 
          essential drugs WHO primary healthcare.
        </p>
      </div>

    </div>
  </div>
</section>

<div class="text-center mt-5">
                <p class="small fw-semibold text-danger mb-2">Limited seats for 2026 admission – Get guidance before deadlines close.</p>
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
