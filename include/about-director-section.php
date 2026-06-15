<?php
if (!isset($BASE_URL)) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
    $BASE_URL = $isLocal ? '/irme.in' : '';
}
$bu = rtrim((string) $BASE_URL, '/');
$imgAthawle = $bu . '/images/Dr.Sudhir_Pawar_with_Ramdas_Athawle_MoS.png';
$imgPatel = $bu . '/images/Meeting_Presenting_book_to_AnupriyaPatel_MoS.png';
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

    <div class="row align-items-start cta-director-row g-4">
      <div class="col-lg-5">
        <div class="cta-director-gallery">
          <figure class="cta-director-figure">
            <div class="cta-director-imgframe">
              <img
                src="<?= htmlspecialchars($imgAthawle, ENT_QUOTES, 'UTF-8') ?>"
                alt="Dr Sudhir Pawar presenting the INSPIRE Method book to Hon'ble Minister of State Shri Ramdas Athawle, Ministry of Social Justice and Empowerment"
                class="cta-director-img"
                width="900"
                height="600"
                loading="lazy"
                decoding="async"
              >
            </div>
            <figcaption class="cta-director-caption">
              <strong>INSPIRE Method</strong> presented to Hon'ble MoS <strong>Shri Ramdas Athawle</strong> &mdash; Ministry of Social Justice &amp; Empowerment.
            </figcaption>
          </figure>
          <figure class="cta-director-figure">
            <div class="cta-director-imgframe">
              <img
                src="<?= htmlspecialchars($imgPatel, ENT_QUOTES, 'UTF-8') ?>"
                alt="Dr Sudhir Pawar presenting the INSPIRE Method book to Hon'ble Minister of State Smt. Anupriya Patel"
                class="cta-director-img"
                width="900"
                height="600"
                loading="lazy"
                decoding="async"
              >
            </div>
            <figcaption class="cta-director-caption">
              Meeting with Hon'ble MoS <strong>Smt. Anupriya Patel</strong> &mdash; sharing the <strong>INSPIRE Method</strong> framework.
            </figcaption>
          </figure>
        </div>
      </div>

      <div class="col-lg-7">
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
