<?php
$pageTitle = 'All Courses | IRME Institute';
$pageDescription = 'Browse every programme at IRME: university degrees (BNYS, BPT, D.Pharm, B.Pharm, DNYS) and IRME-run certificates (CMS ED, telemedicine, first aid, EMT, and more) with duration, eligibility, and direct links.';
$pageKeywords = 'IRME courses list, CMS ED, BNYS, BPT, D.Pharm, B.Pharm, telemedicine course, first aid training, rural medical education';

require_once __DIR__ . '/include/irme_courses_catalog.php';
$coursesRows = irme_courses_catalog();

include __DIR__ . '/include/head.php';
include __DIR__ . '/include/header.php';
?>

<section class="gov-page-hero" aria-label="Courses catalogue">
  <div class="container">
    <div class="gov-page-hero-inner">
      <div>
        <h1 class="gov-page-title mb-1">All courses</h1>
        <p class="gov-page-subtitle mb-0">University-affiliated degrees and IRME-run certificates — duration, eligibility, and links in one place.</p>
      </div>
      <nav aria-label="breadcrumb" class="gov-breadcrumb">
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item"><a href="<?= htmlspecialchars($BASE_URL . '/index.php', ENT_QUOTES, 'UTF-8') ?>">Home</a></li>
          <li class="breadcrumb-item active" aria-current="page">Courses</li>
        </ol>
      </nav>
    </div>
  </div>
</section>

<section class="gov-section irme-courses-page pb-5">
  <div class="container">
    <div class="gov-card irme-courses-intro mb-4">
      <p class="gov-text mb-0">
        <strong>University</strong> rows are governed by the affiliating university / PCI norms (admission, exam, and degree). <strong>IRME</strong> rows are run under IRME’s training and certification structure — open the page for fees, syllabus, and how to apply.
      </p>
    </div>

    <!-- Tablet / desktop -->
    <div class="table-responsive d-none d-md-block irme-courses-table-wrap shadow-sm">
      <table class="table table-hover irme-courses-table mb-0">
        <thead>
          <tr>
            <th scope="col" class="irme-courses-th-num">#</th>
            <th scope="col">Course</th>
            <th scope="col">Run by</th>
            <th scope="col">Duration</th>
            <th scope="col">Eligibility</th>
            <th scope="col" class="text-end">Details</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $serial = 1;
          foreach ($coursesRows as $row) :
              $runSlug = $row['run'] === 'University' ? 'university' : 'irme';
              ?>
          <tr>
            <td class="irme-courses-td-num text-muted"><?= (int) $serial++ ?></td>
            <td>
              <div class="irme-courses-name"><?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?></div>
              <?php if (!empty($row['new'])) : ?>
                <span class="badge irme-courses-new mt-1">New</span>
              <?php endif; ?>
              <p class="irme-courses-blurb small text-muted mb-0 mt-1"><?= htmlspecialchars($row['blurb'], ENT_QUOTES, 'UTF-8') ?></p>
            </td>
            <td>
              <span class="irme-courses-run irme-courses-run--<?= htmlspecialchars($runSlug, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($row['run'], ENT_QUOTES, 'UTF-8') ?></span>
            </td>
            <td><?= htmlspecialchars($row['duration'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($row['eligibility'], ENT_QUOTES, 'UTF-8') ?></td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm irme-courses-btn" href="<?= htmlspecialchars($row['href'], ENT_QUOTES, 'UTF-8') ?>">Know more</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Mobile cards -->
    <div class="d-md-none irme-courses-cards">
      <?php
      $serial = 1;
      foreach ($coursesRows as $row) :
          $runSlug = $row['run'] === 'University' ? 'university' : 'irme';
          ?>
      <article class="irme-courses-card">
        <div class="irme-courses-card-top">
          <span class="irme-courses-card-num"><?= (int) $serial++ ?></span>
          <span class="irme-courses-run irme-courses-run--<?= htmlspecialchars($runSlug, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($row['run'], ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <h2 class="irme-courses-card-title"><?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?></h2>
        <?php if (!empty($row['new'])) : ?>
          <span class="badge irme-courses-new mb-2">New</span>
        <?php endif; ?>
        <p class="irme-courses-card-meta"><strong>Duration</strong> · <?= htmlspecialchars($row['duration'], ENT_QUOTES, 'UTF-8') ?></p>
        <p class="irme-courses-card-meta"><strong>Eligibility</strong> · <?= htmlspecialchars($row['eligibility'], ENT_QUOTES, 'UTF-8') ?></p>
        <p class="irme-courses-blurb small text-muted mb-3"><?= htmlspecialchars($row['blurb'], ENT_QUOTES, 'UTF-8') ?></p>
        <a class="btn irme-courses-btn w-100" href="<?= htmlspecialchars($row['href'], ENT_QUOTES, 'UTF-8') ?>">Know more</a>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php include __DIR__ . '/include/footer.php'; ?>
<?php include __DIR__ . '/include/foot.php'; ?>
