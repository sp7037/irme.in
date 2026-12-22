<?php
/**
 * Homepage: Popular programmes + admission hubs (semantic, minimal DOM, no extra images).
 */
if (!isset($BASE_URL)) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
    $BASE_URL = $isLocal ? '/irme.in' : '';
}
require_once __DIR__ . '/irme_focused_admission_course_links.php';
$irmeFocusedCoursesHome = irme_focused_admission_courses_nav_data();

$bu = htmlspecialchars($BASE_URL, ENT_QUOTES, 'UTF-8');
$coursesIndex = $bu . '/courses.php';
$popularHomeCards = [
    [
        'kicker' => 'Diploma - primary care',
        'title' => 'CMS ED admission 2026',
        'href' => $bu . '/cms_ed.php',
        'meta' => 'Primary health care and community medical service training - 1.5 years, 10+2 PCB.',
    ],
    [
        'kicker' => 'Bachelor programmes',
        'title' => 'BAMS admission 2026',
        'href' => $bu . '/bams.php',
        'meta' => 'Alternative medicine systems - eligibility and fee guidance on the programme page.',
    ],
    [
        'kicker' => 'Naturopathy & yoga',
        'title' => 'DNYS course admission 2026',
        'href' => $bu . '/dnys.php',
        'meta' => 'Diploma in naturopathy & yogic sciences - duration and intake details.',
    ],
    [
        'kicker' => 'Electropathy',
        'title' => 'BEMS admission 2026',
        'href' => $bu . '/bems.php',
        'meta' => 'Bachelor in electropathy medicine - holistic training overview.',
    ],
];
?>
<section class="irme-popular-2026 section-pad" aria-labelledby="popular-courses-2026-heading">
  <div class="container irme-popular-2026__inner">
    <header class="irme-popular-2026__head">
      <h2 id="popular-courses-2026-heading" class="irme-popular-2026__title">Popular courses for 2026 admission</h2>
      <p class="irme-popular-2026__lede">
        Degree and diploma pages below cover <strong>fees</strong>, <strong>eligibility</strong>, and <strong>duration</strong> for rural and primary-care training at IRME.
        <a href="<?= $coursesIndex ?>" class="irme-popular-2026__all">View full course list</a>
      </p>
    </header>

    <div class="irme-popular-2026__grid" role="list">
      <?php foreach ($popularHomeCards as $card) : ?>
      <a class="irme-popular-2026__card" role="listitem" href="<?= htmlspecialchars($card['href'], ENT_QUOTES, 'UTF-8') ?>">
        <span class="irme-popular-2026__card-kicker"><?= htmlspecialchars($card['kicker'], ENT_QUOTES, 'UTF-8') ?></span>
        <span class="irme-popular-2026__link"><?= htmlspecialchars($card['title'], ENT_QUOTES, 'UTF-8') ?></span>
        <span class="irme-popular-2026__meta"><?= htmlspecialchars($card['meta'], ENT_QUOTES, 'UTF-8') ?></span>
      </a>
      <?php endforeach; ?>
    </div>

    <nav class="irme-popular-2026__hubs" aria-labelledby="admission-hubs-2026-heading">
      <h3 id="admission-hubs-2026-heading" class="irme-popular-2026__hubs-title">Community &amp; Allied Health Admission Hubs - 2026</h3>
      <p class="irme-popular-2026__hubs-note">Focused admission overview pages with state- and city-wise links where available.</p>
      <ul class="irme-popular-2026__hubs-list">
        <?php foreach ($irmeFocusedCoursesHome as $fc) :
            $href = htmlspecialchars(irme_focused_course_hub_href($fc['slug']), ENT_QUOTES, 'UTF-8');
            $label = htmlspecialchars($fc['label'], ENT_QUOTES, 'UTF-8');
            $blurb = htmlspecialchars($fc['blurb'], ENT_QUOTES, 'UTF-8');
            ?>
        <li>
          <a href="<?= $href ?>" class="irme-popular-2026__hub-link">
            <span class="irme-popular-2026__hub-label"><?= $label ?></span>
            <span class="irme-popular-2026__hub-blurb"><?= $blurb ?></span>
          </a>
        </li>
        <?php endforeach; ?>
      </ul>
    </nav>
  </div>
</section>
