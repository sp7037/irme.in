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
      <article class="irme-popular-2026__card" role="listitem">
        <h3 class="irme-popular-2026__card-kicker">Diploma · primary care</h3>
        <a class="irme-popular-2026__link" href="<?= $bu ?>/cms_ed.php">CMS ED admission 2026</a>
        <p class="irme-popular-2026__meta">WHO-aligned essential drugs &amp; community medical service — 1.5 years, 10+2 PCB.</p>
      </article>
      <article class="irme-popular-2026__card" role="listitem">
        <h3 class="irme-popular-2026__card-kicker">Bachelor programmes</h3>
        <a class="irme-popular-2026__link" href="<?= $bu ?>/bams.php">BAMS admission 2026</a>
        <p class="irme-popular-2026__meta">Alternative medicine systems — eligibility and fee guidance on the programme page.</p>
      </article>
      <article class="irme-popular-2026__card" role="listitem">
        <h3 class="irme-popular-2026__card-kicker">Naturopathy &amp; yoga</h3>
        <a class="irme-popular-2026__link" href="<?= $bu ?>/dnys.php">DNYS course admission 2026</a>
        <p class="irme-popular-2026__meta">Diploma in naturopathy &amp; yogic sciences — duration and intake details.</p>
      </article>
      <article class="irme-popular-2026__card" role="listitem">
        <h3 class="irme-popular-2026__card-kicker">Electropathy</h3>
        <a class="irme-popular-2026__link" href="<?= $bu ?>/bems.php">BEMS admission 2026</a>
        <p class="irme-popular-2026__meta">Bachelor in electropathy medicine — holistic training overview.</p>
      </article>
    </div>

    <nav class="irme-popular-2026__hubs" aria-labelledby="admission-hubs-2026-heading">
      <h3 id="admission-hubs-2026-heading" class="irme-popular-2026__hubs-title">Certificate &amp; pharmacy admission hubs</h3>
      <p class="irme-popular-2026__hubs-note">National overview pages with state- and city-wise admission links.</p>
      <ul class="irme-popular-2026__hubs-list">
        <?php foreach ($irmeFocusedCoursesHome as $fc) :
            $href = htmlspecialchars(irme_focused_course_hub_href($fc['slug']), ENT_QUOTES, 'UTF-8');
            $label = htmlspecialchars($fc['label'], ENT_QUOTES, 'UTF-8');
            $blurb = htmlspecialchars($fc['blurb'], ENT_QUOTES, 'UTF-8');
            ?>
        <li>
          <a href="<?= $href ?>" class="irme-popular-2026__hub-link"><?= $label ?></a>
          <span class="irme-popular-2026__hub-blurb"><?= $blurb ?></span>
        </li>
        <?php endforeach; ?>
      </ul>
    </nav>
  </div>
</section>
