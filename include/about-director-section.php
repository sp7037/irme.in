<?php
if (!isset($BASE_URL)) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
    $BASE_URL = $isLocal ? '/irme.in' : '';
}
$bu = rtrim((string) $BASE_URL, '/');

$irmeAboutImage = static function (string $rel) use ($bu): array {
    $fs = dirname(__DIR__) . $rel;
    $ver = is_file($fs) ? (string) filemtime($fs) : '1';
    $w = 900;
    $h = 600;
    if (is_file($fs)) {
        $size = @getimagesize($fs);
        if (is_array($size)) {
            $w = (int) $size[0];
            $h = (int) $size[1];
        }
    }
    $smallRel = preg_replace('/\.webp$/', '-small.webp', $rel);
    $smallFs = dirname(__DIR__) . $smallRel;
    return [
        'src' => $bu . $rel . '?v=' . $ver,
        'small' => is_file($smallFs) ? ($bu . $smallRel . '?v=' . $ver) : '',
        'w' => $w,
        'h' => $h,
    ];
};

$imgSolo = $irmeAboutImage('/images/about/director-sudhir-pawar.webp');

$directorLinks = [
    'LinkedIn' => 'https://linkedin.com/in/dr-sudhir-pawar',
    'YouTube' => 'https://youtube.com/@Dr.SS.2025',
    'Profile' => 'https://legal.srworlds.in/dr-sudhir-pawar',
];
?>
<section id="director-ceo" class="gov-section cta-director-section" aria-labelledby="about-director-heading">
  <div class="container">
    <div class="text-center mb-4 mb-md-5">
      <p class="cta-director-eyebrow mb-1">Leadership</p>
      <h2 id="about-director-heading" class="gov-h2 mb-0">Director &amp; CEO</h2>
    </div>

    <div class="row align-items-center cta-director-row g-4 mb-4 mb-lg-5">
      <div class="col-lg-4">
        <figure class="cta-director-portrait">
          <div class="cta-director-portrait-frame">
            <img
              src="<?= htmlspecialchars($imgSolo['src'], ENT_QUOTES, 'UTF-8') ?>"
              <?php if ($imgSolo['small'] !== '') : ?>
              srcset="<?= htmlspecialchars($imgSolo['small'] . ' 400w, ' . $imgSolo['src'] . ' 640w', ENT_QUOTES, 'UTF-8') ?>"
              sizes="(max-width: 991px) 280px, 360px"
              <?php endif; ?>
              alt="Dr Sudhir Pawar, Director and CEO of IRME Institute"
              title="Dr Sudhir Pawar, Director and CEO of IRME Institute"
              class="cta-director-portrait-img"
              width="<?= (int) $imgSolo['w'] ?>"
              height="<?= (int) $imgSolo['h'] ?>"
              loading="lazy"
              decoding="async"
            >
          </div>
          <figcaption class="cta-director-caption">Dr. Sudhir Pawar, Director &amp; CEO, IRME Institute</figcaption>
        </figure>
      </div>

      <div class="col-lg-8">
        <div class="gov-card cta-director-content h-100">
          <h3 class="gov-h3 mb-1">Dr. Sudhir Pawar</h3>
          <p class="cta-director-role mb-3">Director &amp; CEO, IRME Institute</p>
          <p class="cta-director-text">
            Dr. Sudhir Pawar is a distinguished leader in educational compliance and paramedical healthcare development.
            As the founding Director and CEO of IRME Institute and SR World Solutions, he has dedicated his career to expanding
            quality rural healthcare education across India. Under his guidance, IRME has helped thousands of students gain
            recognized qualifications and open community health centres in underserved areas.
          </p>

          <ul class="cta-director-social list-unstyled mb-4" aria-label="Director profiles">
            <?php foreach ($directorLinks as $label => $url) : ?>
            <li>
              <a href="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>"
                 class="cta-director-profile-link"
                 target="_blank"
                 rel="noopener noreferrer">
                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>:
                <?= htmlspecialchars(preg_replace('#^https?://#', '', $url), ENT_QUOTES, 'UTF-8') ?>
              </a>
            </li>
            <?php endforeach; ?>
          </ul>

          <div class="cta-director-actions">
            <a href="<?= htmlspecialchars($bu . '/enquiry.php', ENT_QUOTES, 'UTF-8') ?>" class="btn cta-director-btn cta-director-btn--primary">Course Enquiry</a>
            <a href="<?= htmlspecialchars($bu . '/contact.php', ENT_QUOTES, 'UTF-8') ?>" class="btn cta-director-btn cta-director-btn--outline">Get in touch</a>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script type="application/ld+json"><?= json_encode([
      '@context' => 'https://schema.org',
      '@type' => 'Person',
      'name' => 'Dr Sudhir Pawar',
      'jobTitle' => 'Director & CEO',
      'image' => 'https://irme.in/images/about/director-sudhir-pawar.webp',
      'worksFor' => [
          '@type' => 'EducationalOrganization',
          'name' => 'Institute of Rural Medical Education',
          'url' => 'https://irme.in/',
      ],
      'description' => 'Founding Director and CEO of IRME Institute and SR World Solutions, focused on rural healthcare education and educational compliance.',
      'knowsAbout' => [
          'Educational compliance',
          'Paramedical healthcare',
          'INSPIRE Method',
          'Rural healthcare education',
      ],
      'sameAs' => array_values($directorLinks),
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
</section>
