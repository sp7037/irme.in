<?php
if (!isset($BASE_URL)) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $BASE_URL = (stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false) ? '/irme.in' : '';
}

$irmeTrustPeople = [
    [
        'img' => '/images/home/trust-counsellor.webp',
        'alt' => 'Indian woman admissions counsellor in a white coat at IRME Institute',
        'title' => 'IRME admissions counsellor for course, eligibility and document guidance',
        'role' => 'Admissions counsellor',
        'note' => 'Course, eligibility and document guidance',
    ],
    [
        'img' => '/images/home/trust-trainer.webp',
        'alt' => 'Indian woman clinical trainer wearing a white coat and stethoscope at IRME Institute',
        'title' => 'IRME clinical trainer for practical primary-care and skill teaching',
        'role' => 'Clinical trainer',
        'note' => 'Practical primary-care and skill teaching',
    ],
    [
        'img' => '/images/home/trust-faculty.webp',
        'alt' => 'Indian woman programme faculty doctor in a white coat holding a clipboard at IRME Institute',
        'title' => 'IRME programme faculty for classroom and clinic-oriented learning',
        'role' => 'Programme faculty',
        'note' => 'Classroom and clinic-oriented learning',
    ],
    [
        'img' => '/images/home/trust-graduate.webp',
        'alt' => 'Woman and man healthcare graduates in white coats holding certificates after IRME training',
        'title' => 'IRME graduate pathway support after training and verification',
        'role' => 'Graduate pathway',
        'note' => 'Support after training and verification',
    ],
];
?>
<section class="irme-trust-strip" aria-labelledby="irme-trust-heading">
  <div class="container">
    <div class="irme-trust-strip__head">
      <p class="irme-section-kicker">People behind the guidance</p>
      <h2 id="irme-trust-heading" class="irme-section-title">Healthcare professionals supporting every admission</h2>
      <p class="irme-section-lede">Students and parents stay longer when they can see the kind of counselling, training and graduate support IRME provides.</p>
    </div>
    <div class="irme-trust-strip__grid">
      <?php foreach ($irmeTrustPeople as $person) : ?>
      <article class="irme-trust-card">
        <?php
          $trustFile = dirname(__DIR__) . $person['img'];
          $trustVer = is_file($trustFile) ? (string) filemtime($trustFile) : '1';
        ?>
        <img
          src="<?= htmlspecialchars($BASE_URL . $person['img'] . '?v=' . $trustVer, ENT_QUOTES, 'UTF-8') ?>"
          alt="<?= htmlspecialchars($person['alt'], ENT_QUOTES, 'UTF-8') ?>"
          title="<?= htmlspecialchars($person['title'], ENT_QUOTES, 'UTF-8') ?>"
          width="720"
          height="1080"
          loading="lazy"
          decoding="async"
        >
        <div class="irme-trust-card__body">
          <h3><?= htmlspecialchars($person['role'], ENT_QUOTES, 'UTF-8') ?></h3>
          <p><?= htmlspecialchars($person['note'], ENT_QUOTES, 'UTF-8') ?></p>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
