<?php
if (!isset($BASE_URL)) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $BASE_URL = (stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false) ? '/irme.in' : '';
}

$irmeLearningModes = [
    [
        'label' => 'Online',
        'title' => 'Online learning',
        'note' => 'Study from home with guided online classes and admission support.',
    ],
    [
        'label' => 'Distance',
        'title' => 'Distance learning',
        'note' => 'Prepare from your own city with distance-mode course guidance.',
    ],
    [
        'label' => 'Regular',
        'title' => 'Regular classroom',
        'note' => 'Join regular classroom learning where that mode is available for your course.',
    ],
];
?>
<section class="irme-modes-strip" aria-labelledby="irme-modes-heading">
  <div class="container">
    <div class="irme-modes-strip__head">
      <p class="irme-section-kicker">Exclusive IRME services</p>
      <h2 id="irme-modes-heading" class="irme-section-title">Flexible admission and learning</h2>
      <p class="irme-section-lede">Online, distance, and regular modes are available. Enquire for the admission route that fits your location, work, and schedule.</p>
    </div>
    <div class="irme-modes-strip__grid">
      <?php foreach ($irmeLearningModes as $mode) : ?>
      <article class="irme-mode-card">
        <p class="irme-mode-card__label"><?= htmlspecialchars($mode['label'], ENT_QUOTES, 'UTF-8') ?></p>
        <h3><?= htmlspecialchars($mode['title'], ENT_QUOTES, 'UTF-8') ?></h3>
        <p><?= htmlspecialchars($mode['note'], ENT_QUOTES, 'UTF-8') ?></p>
      </article>
      <?php endforeach; ?>
    </div>
    <div class="irme-modes-strip__cta">
      <a href="<?= htmlspecialchars($BASE_URL . '/enquiry.php', ENT_QUOTES, 'UTF-8') ?>" class="gov-btn gov-btn-primary">Start Enquiry</a>
    </div>
  </div>
</section>
