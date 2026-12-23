<?php
require_once __DIR__ . '/irme_icons.php';
require_once __DIR__ . '/irme_focused_admission_course_links.php';

$irmeFocusedCourses = irme_focused_admission_courses_nav_data();
$irmeHomeCourseCards = [
    [
        'title' => 'Primary Health Care Course (CMS ED)',
        'href' => $BASE_URL . '/cms_ed.php',
        'meta' => '3 semesters',
        'category' => 'Primary care',
        'icon' => 'irme_icon_laptop_medical_about',
    ],
    [
        'title' => 'Diploma in Telemedicine',
        'href' => $BASE_URL . '/telemedicine.php',
        'meta' => 'Training program',
        'category' => 'Digital health',
        'icon' => 'irme_tm_video',
    ],
    [
        'title' => 'Diploma in Naturopathy and Yogic Sciences (DNYS)',
        'href' => $BASE_URL . '/dnys.php',
        'meta' => '1 year',
        'category' => 'Naturopathy & yoga',
        'icon' => 'irme_icon_globe',
    ],
    [
        'title' => 'First Aid Specialist',
        'href' => $BASE_URL . '/first-aid.php',
        'meta' => '1 year',
        'category' => 'Emergency response',
        'icon' => 'irme_icon_check_circle',
    ],
    [
        'title' => 'Diploma in Cupping Therapy',
        'href' => $BASE_URL . '/cupping_therapy.php',
        'meta' => '1 year',
        'category' => 'Therapy skill',
        'icon' => 'irme_icon_screwdriver_wrench',
    ],
    [
        'title' => 'Bachelor of Naturopathy and Yogic Sciences (BNYS)',
        'href' => $BASE_URL . '/bnys.php',
        'meta' => 'Bachelor program',
        'category' => 'Naturopathy & yoga',
        'icon' => 'irme_icon_award',
    ],
    [
        'title' => 'Bachelor of Physiotherapy (BPT)',
        'href' => $BASE_URL . '/bpt.php',
        'meta' => 'Bachelor program',
        'category' => 'Physiotherapy',
        'icon' => 'irme_icon_handshake_stat',
    ],
    [
        'title' => 'Bachelor of Electropathy (BEMS)',
        'href' => $BASE_URL . '/bems.php',
        'meta' => 'Bachelor program',
        'category' => 'Electropathy',
        'icon' => 'irme_icon_certificate',
    ],
    [
        'title' => 'Bachelor of Alternative Medicine System (BAMS)',
        'href' => $BASE_URL . '/bams.php',
        'meta' => 'Bachelor program',
        'category' => 'Alternative medicine',
        'icon' => 'irme_icon_graduation_cap_about',
    ],
    [
        'title' => 'Emergency Medical Technician',
        'href' => $BASE_URL . '/emt.php',
        'meta' => 'Skill program',
        'category' => 'Emergency care',
        'icon' => 'irme_tm_user_doctor',
    ],
    [
        'title' => 'Operation Theatre / X-Ray / Lab / Dental / Ophthalmic',
        'href' => $BASE_URL . '/approvals.php',
        'meta' => 'Explore all',
        'category' => 'Paramedical routes',
        'icon' => 'irme_icon_clipboard_check',
    ],
];
?>
<section id="about-part" class="pt-65 pb-65">
    <div class="container">
        <div class="row align-items-top">
            <div class="col-lg-6">
                <div class="section-title mt-50">
                    <h5>About Us</h5>
                    <h2>Institute of Rural Medical Education</h2>
                </div>

                <div class="about-cont">
                    <?php
                      $aboutConsultFile = dirname(__DIR__) . '/images/home/about-consult.webp';
                      $aboutConsultVer = is_file($aboutConsultFile) ? (string) filemtime($aboutConsultFile) : '1';
                    ?>
                    <figure class="irme-about-photo">
                        <img
                          src="<?= htmlspecialchars($BASE_URL . '/images/home/about-consult.webp?v=' . $aboutConsultVer, ENT_QUOTES, 'UTF-8') ?>"
                          alt="Clinician in blue scrubs checking a patient's pulse during an IRME primary health care consultation"
                          title="IRME primary health care consultation for rural healthcare education in India"
                          width="1024"
                          height="682"
                          loading="lazy"
                          decoding="async"
                        >
                    </figure>
                    <p>The Institute of Rural Medical Education (IRME) is a program of the Tarbiyat Sociotech Foundation, established under the Act, 2013 (18 of 2013) and rule 18 of Incorporation Rules, 2014. IRME focuses on providing primary health care education in India, especially in rural areas.</p>

                    <p>Our mission is to ensure primary health services are available to every Indian rural citizen. We bridge the gap between urban medical facilities and rural healthcare needs through comprehensive education and training programs.</p>

                    <div class="mission-highlights">
                        <div class="highlight-item">
                            <?= irme_icon_graduation_cap_about() ?>
                            <div>
                                <h4>Quality Education</h4>
                                <p>Practical community-health education with flexible online and in-center learning options</p>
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
                        <h3 class="admission-hubs-home__title">Community &amp; Allied Health Admission Hubs - 2026</h3>
                        <p class="admission-hubs-home__note">Focused admission overview pages with state- and city-wise links where available.</p>
                        <ul class="admission-hubs-home__list">
                            <?php foreach ($irmeFocusedCourses as $fc) :
                                $fh = irme_focused_course_hub_href($fc['slug']);
                                $tip = $fc['label'] . ' - ' . $fc['blurb'];
                                ?>
                            <li>
                                <a href="<?= htmlspecialchars($fh, ENT_QUOTES, 'UTF-8') ?>"
                                   class="admission-hubs-home__link"
                                   title="<?= htmlspecialchars($tip, ENT_QUOTES, 'UTF-8') ?>">
                                    <span class="admission-hubs-home__icon" aria-hidden="true"><?= irme_icon_clipboard_check() ?></span>
                                    <span>
                                        <span class="admission-hubs-home__label"><?= htmlspecialchars($fc['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="admission-hubs-home__blurb"><?= htmlspecialchars($fc['blurb'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </span>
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
                    <div class="irme-course-quick-grid" role="list">
                        <?php foreach ($irmeHomeCourseCards as $course) :
                            $icon = is_callable($course['icon']) ? call_user_func($course['icon']) : irme_icon_certificate();
                            ?>
                        <a href="<?= htmlspecialchars($course['href'], ENT_QUOTES, 'UTF-8') ?>"
                           class="irme-course-quick-card"
                           role="listitem"
                           aria-label="<?= htmlspecialchars('View ' . $course['title'], ENT_QUOTES, 'UTF-8') ?>">
                            <span class="irme-course-quick-icon" aria-hidden="true"><?= $icon ?></span>
                            <span class="irme-course-quick-body">
                                <span class="irme-course-quick-title"><?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="irme-course-quick-meta"><?= htmlspecialchars($course['meta'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="irme-course-quick-category"><?= htmlspecialchars($course['category'], ENT_QUOTES, 'UTF-8') ?></span>
                            </span>
                            <span class="irme-course-quick-cta" aria-hidden="true">View</span>
                        </a>
                        <?php endforeach; ?>
                    </div>

                    <p class="note">Career, employment and practice permissions depend on applicable law, qualification, scope of training, employer requirements and state regulations. Applicants should independently verify eligibility before admission or professional practice.</p>
                </div>
            </div>
        </div>
    </div>
</section>
