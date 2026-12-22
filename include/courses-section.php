<?php
if (!isset($BASE_URL)) {
  $host = $_SERVER['HTTP_HOST'] ?? '';
  $isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
  $BASE_URL = $isLocal ? '/irme.in' : '';
}

$courseCards = [
  [
    'title' => 'Primary Health Care (CMS ED)',
    'desc' => 'Essential practical skills for primary healthcare service in rural and semi-urban communities.',
    'img' => '/images/home/course-cms-ed.webp',
    'alt' => 'Woman primary-care clinician in a white coat counselling a male patient for CMS ED training',
    'href' => '/cms_ed.php',
    'duration' => '3 Semesters',
    'eligibility' => '10th',
    'label' => 'Popular',
    'seo' => 'CMS ED Course admission 2026 - fees, eligibility and duration',
  ],
  [
    'title' => 'Diploma in Naturopathy (DNYS)',
    'desc' => 'Training in naturopathy, yogic science, wellness practice, and holistic care basics.',
    'img' => '/images/home/course-dnys.webp',
    'alt' => 'Woman yoga and naturopathy practitioner in a white coat with namaste greeting for DNYS training',
    'href' => '/dnys.php',
    'duration' => '1 Year',
    'eligibility' => '10th',
    'label' => '',
    'seo' => 'DNYS Course admission 2026 - fees and eligibility',
  ],
  [
    'title' => 'Bachelor of Physiotherapy (BPT)',
    'desc' => 'Professional physiotherapy pathway with anatomy, rehabilitation, and clinical exposure.',
    'img' => '/images/home/course-bpt.webp',
    'alt' => 'Woman physiotherapist assisting an older male patient with arm movement during BPT training',
    'href' => '/bpt.php',
    'duration' => '4.5 Years',
    'eligibility' => '12th PCB',
    'label' => '',
    'seo' => '',
  ],
  [
    'title' => 'Bachelor of Naturopathy (BNYS)',
    'desc' => 'Naturopathy and yogic sciences for preventive health, lifestyle care, and wellness practice.',
    'img' => '/images/home/course-bnys.webp',
    'alt' => 'Woman naturopathy practitioner in a white coat counselling a patient for BNYS training',
    'href' => '/bnys.php',
    'duration' => '4.5 Years',
    'eligibility' => '12th PCB',
    'label' => '',
    'seo' => '',
  ],
  [
    'title' => 'Bachelor in Electropathy (BEMS)',
    'desc' => 'Alternative medicine studies focused on plant-based systems and community care.',
    'img' => '/images/home/course-bems.webp',
    'alt' => 'Hands preparing plant-based herbs for BEMS electropathy study',
    'href' => '/bems.php',
    'duration' => '4.5 Years',
    'eligibility' => '12th PCB',
    'label' => '',
    'seo' => 'BEMS admission 2026 - fees, eligibility and career scope',
  ],
  [
    'title' => 'Bachelor in Alternative Medicine (BAMS)',
    'desc' => 'Preventive and holistic healthcare approaches for alternative medicine learners.',
    'img' => '/images/home/course-bams.webp',
    'alt' => 'Traditional herbal practitioner preparing remedies for BAMS study',
    'href' => '/bams.php',
    'duration' => '4.5 Years',
    'eligibility' => '12th PCB',
    'label' => '',
    'seo' => 'BAMS admission 2026 - fees, eligibility and programme overview',
  ],
  [
    'title' => 'Diploma in Cupping Therapy',
    'desc' => 'Traditional cupping and hijama therapy training with practical wellness orientation.',
    'img' => '/images/home/course-cupping.webp',
    'alt' => 'Woman cupping therapist in a white vest demonstrating therapy cups to a male trainee',
    'href' => '/cupping_therapy.php',
    'duration' => '1 Year',
    'eligibility' => '10th',
    'label' => '',
    'seo' => '',
  ],
  [
    'title' => 'Diploma in First Aid',
    'desc' => 'Emergency first response, basic life-saving care, and workplace-ready first-aid skills.',
    'img' => '/images/home/course-first-aid.webp',
    'alt' => 'Woman first-aid trainer wrapping a bandage on a man\'s forearm beside a first-aid kit',
    'href' => '/first-aid.php',
    'duration' => '6 Months',
    'eligibility' => '10th',
    'label' => '',
    'seo' => '',
  ],
  [
    'title' => 'Emergency Medical Technician (EMT)',
    'desc' => 'Pre-hospital emergency care training for ambulance, clinic, and response settings.',
    'img' => '/images/home/course-emt.webp',
    'alt' => 'Woman emergency medical technician with a stethoscope holding a medical bag beside an ambulance',
    'href' => '/emt.php',
    'duration' => '1 Year',
    'eligibility' => '12th PCB',
    'label' => '',
    'seo' => '',
  ],
];
?>

<section id="courses-section" class="irme-courses-section py-5" aria-labelledby="irme-courses-heading">
  <div class="container">

    <div class="irme-section-head text-center mb-5">
      <p class="irme-section-kicker">Healthcare and skill programmes</p>
      <h2 id="irme-courses-heading" class="irme-section-title">Explore Our Courses</h2>
      <p class="irme-section-lede">
        Choose practical programmes for rural healthcare, emergency response, naturopathy, telemedicine, and alternative medicine pathways.
      </p>
    </div>

    <div class="row g-4">
      <?php foreach ($courseCards as $course) :
        $courseHref = $BASE_URL . $course['href'];
        $courseFile = dirname(__DIR__) . $course['img'];
        $courseVer = is_file($courseFile) ? (string) filemtime($courseFile) : '1';
        $courseW = 900;
        $courseH = 600;
        if (is_file($courseFile)) {
          $courseSize = @getimagesize($courseFile);
          if (is_array($courseSize)) {
            $courseW = (int) $courseSize[0];
            $courseH = (int) $courseSize[1];
          }
        }
        ?>
      <div class="col-lg-4 col-md-6">
        <article class="course-card irme-course-card h-100">
          <a class="irme-course-media" href="<?= htmlspecialchars($courseHref, ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?>">
            <img
              src="<?= htmlspecialchars($BASE_URL . $course['img'] . '?v=' . $courseVer, ENT_QUOTES, 'UTF-8') ?>"
              alt="<?= htmlspecialchars($course['alt'], ENT_QUOTES, 'UTF-8') ?>"
              title="<?= htmlspecialchars($course['title'] . ' at IRME Institute', ENT_QUOTES, 'UTF-8') ?>"
              width="<?= $courseW ?>"
              height="<?= $courseH ?>"
              loading="lazy"
              decoding="async"
            >
          </a>
          <div class="irme-course-body">
            <div class="irme-course-meta">
              <span><?= htmlspecialchars($course['duration'], ENT_QUOTES, 'UTF-8') ?></span>
              <span><?= htmlspecialchars($course['eligibility'], ENT_QUOTES, 'UTF-8') ?></span>
              <?php if ($course['label'] !== '') : ?>
              <span class="is-highlight"><?= htmlspecialchars($course['label'], ENT_QUOTES, 'UTF-8') ?></span>
              <?php endif; ?>
            </div>
            <h3 class="irme-course-title">
              <a href="<?= htmlspecialchars($courseHref, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8') ?></a>
            </h3>
            <p class="irme-course-desc"><?= htmlspecialchars($course['desc'], ENT_QUOTES, 'UTF-8') ?></p>
            <div class="irme-course-actions">
              <a href="<?= htmlspecialchars($courseHref, ENT_QUOTES, 'UTF-8') ?>" class="irme-course-btn">Know More</a>
              <a href="<?= htmlspecialchars($BASE_URL . '/enquiry.php', ENT_QUOTES, 'UTF-8') ?>" class="irme-course-enquire">Enquire</a>
            </div>
            <?php if ($course['seo'] !== '') : ?>
            <p class="irme-course-seo">
              <a href="<?= htmlspecialchars($courseHref, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($course['seo'], ENT_QUOTES, 'UTF-8') ?></a>
            </p>
            <?php endif; ?>
          </div>
        </article>
      </div>
      <?php endforeach; ?>
    </div>

  </div>
</section>
