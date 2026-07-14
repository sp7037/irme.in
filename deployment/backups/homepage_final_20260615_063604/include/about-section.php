<?php
require_once __DIR__ . '/irme_icons.php';
require_once __DIR__ . '/irme_focused_admission_course_links.php';
$irmeFocusedCourses = irme_focused_admission_courses_nav_data();
?>
<section id="about-part" class="pt-65 pb-65">
    <div class="container">
        <div class="row align-items-top">
            <div class="col-lg-6">
                <div class="section-title mt-50">
                    <h5>About Us</h5>
                    <h2>Institute of Rural Medical Education</h2>
                </div>
                
                <!-- Hero Image for About Section -->
                <div class="about-cont">
                    <p>The Institute of Rural Medical Education (IRME) is a program of the Tarbiyat Sociotech Foundation, established under the Act, 2013 (18 of 2013) and rule 18 of Incorporation Rules, 2014. IRME focuses on providing primary health care education in India, especially in rural areas.</p>
                    
                    <p>Our mission is to ensure primary health services are available to every Indian rural citizen. We bridge the gap between urban medical facilities and rural healthcare needs through comprehensive education and training programs.</p>
                    
                    <div class="mission-highlights">
                        <div class="highlight-item">
                            <?= irme_icon_graduation_cap_about() ?>
                            <div>
                                <h4>Quality Education</h4>
                                <p>Affiliated with W.H.O., I.R.M.A., U.G.C., and N.S.D.C. Delhi</p>
                            </div>
                        </div>
                        <div class="highlight-item">
                            <?= irme_icon_laptop_medical_about() ?>
                            <div>
                                <h4>Flexible Learning</h4>
                                <p>Online and in-center courses for maximum accessibility</p>
                            </div>
                        </div>
                    </div>

                    <div class="admission-hubs-home mt-4 pt-3 border-top">
                        <h3 class="h6 fw-semibold mb-1">Certificate &amp; pharmacy admission hubs (2026)</h3>
                        <p class="small text-muted mb-2 mb-md-3">National overview pages; each opens state- and city-wise admission links.</p>
                        <ul class="list-unstyled row g-2 small mb-0">
                            <?php foreach ($irmeFocusedCourses as $fc) :
                                $fh = irme_focused_course_hub_href($fc['slug']);
                                $tip = $fc['label'] . ' - ' . $fc['blurb'];
                                ?>
                            <li class="col-12 col-sm-6">
                                <a href="<?= htmlspecialchars($fh, ENT_QUOTES, 'UTF-8') ?>"
                                   class="d-block text-decoration-none py-1 border-bottom border-light"
                                   title="<?= htmlspecialchars($tip, ENT_QUOTES, 'UTF-8') ?>">
                                    <span class="course-code" aria-hidden="true">AD</span>
                                    <?= htmlspecialchars($fc['label'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="about-event mt-50">
                    <div class="event-title">
                        <h3>Most Popular Medical Courses</h3>
                    </div>
                    <ul class="course-list">
  <li>
    <a href="<?= $BASE_URL ?>/cms_ed.php" class="course-link">
      <span class="course-code icon-red">PH</span> Primary Health Care Course (CMS ED) - 3 Semesters
    </a>
  </li>

  <li>
    <a href="<?= $BASE_URL ?>/telemedicine.php" class="course-link">
      <span class="course-code icon-red">TM</span> Diploma in Telemedicine
    </a>
  </li>

  <li>
    <a href="<?= $BASE_URL ?>/dnys.php" class="course-link">
      <span class="course-code icon-blue">NY</span> Diploma in Naturopathy and Yogic Sciences (DNYS) - 1 Year
    </a>
  </li>

  <li>
    <a href="<?= $BASE_URL ?>/first-aid.php" class="course-link">
      <span class="course-code icon-red">FA</span> First Aid Specialist - 1 Year
    </a>
  </li>

  <li>
    <a href="<?= $BASE_URL ?>/cupping_therapy.php" class="course-link">
      <span class="course-code icon-blue">CT</span> Diploma in Cupping Therapy - 1 Year
    </a>
  </li>

  <li>
    <a href="<?= $BASE_URL ?>/bnys.php" class="course-link">
      <span class="course-code icon-red">BN</span> Bachelor of Naturopathy and Yogic Sciences (BNYS)
    </a>
  </li>

  <li>
    <a href="<?= $BASE_URL ?>/bpt.php" class="course-link">
      <span class="course-code icon-blue">BP</span> Bachelor of Physiotherapy (BPT)
    </a>
  </li>

  <li>
    <a href="<?= $BASE_URL ?>/bems.php" class="course-link">
      <span class="course-code icon-red">BE</span> Bachelor of Electropathy (BEMS)
    </a>
  </li>

  <li>
    <a href="<?= $BASE_URL ?>/bams.php" class="course-link">
      <span class="course-code icon-blue">BA</span> Bachelor of Alternative Medicine System (BAMS)
    </a>
  </li>

  <li>
    <a href="<?= $BASE_URL ?>/emt.php" class="course-link">
      <span class="course-code icon-red">EM</span> Emergency Medical Technician
    </a>
  </li>

  <li>
    <a href="<?= $BASE_URL ?>/approvals.php" class="course-link">
      <span class="course-icon icon-blue">👁️</span> Operation Theatre / X-Ray / Lab / Dentist / Ophthalmic / EMT (View All)
    </a>
  </li>
</ul>

                    <p class="note">These courses enable trainee candidates to practice independently or find employment, as per the order of the Honorable Supreme Court of India.</p>
                </div>
            </div>
        </div>
    </div>
</section>
