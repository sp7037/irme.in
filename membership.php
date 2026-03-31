<?php
/**
 * Public landing: ALL INDIA PARAMEDICAL COUNCIL (I.R.M.E) annual membership (information + CTAs to apply).
 */
require_once __DIR__ . '/membership/includes/membership_constants.php';
require_once __DIR__ . '/include/seo_helpers.php';

$pageTitle = 'ALL INDIA PARAMEDICAL COUNCIL (I.R.M.E) Membership | IRME Institute';
$pageDescription = 'Annual professional membership for CMS ED learners and practitioners: digital certificate, one-year validity, and member updates. Verified CMS ED book buyers: ₹999/year; standard fee ₹1590. Apply online.';
$pageKeywords = 'IRME membership, All India Paramedical Council I.R.M.E, CMS ED membership, paramedical council membership India, IRME digital membership certificate';

$canonicalUrl = seo_build_canonical_url('/membership.php');

$feeRegular = (int) MEMBERSHIP_FEE_REGULAR_INR;
$feeBook = (int) MEMBERSHIP_FEE_BOOK_BUYER_INR;

$faqEntities = [
    [
        '@type' => 'Question',
        'name' => 'What is the annual membership fee?',
        'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => 'The standard annual membership fee is ₹' . $feeRegular . '. Verified buyers of the CMS ED book from IRME Shop may qualify for a discounted annual fee of ₹' . $feeBook . ' for one year, subject to verification during application.',
        ],
    ],
    [
        '@type' => 'Question',
        'name' => 'Is there a special fee for CMS ED book buyers?',
        'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => 'Yes. If you purchase the CMS ED book from the official IRME shop and your order is verified on application, you may pay ₹' . $feeBook . ' for one year of membership instead of the regular ₹' . $feeRegular . '.',
        ],
    ],
    [
        '@type' => 'Question',
        'name' => 'What is the validity of membership?',
        'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => 'Membership is issued for one year from the valid-from date shown on your record and digital certificate. You may renew annually while the programme remains available.',
        ],
    ],
    [
        '@type' => 'Question',
        'name' => 'Will I receive a digital certificate?',
        'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => 'After successful payment and activation, members receive a digital membership certificate for the current term, together with a unique membership number, as described in your confirmation email.',
        ],
    ],
    [
        '@type' => 'Question',
        'name' => 'Can membership be renewed?',
        'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => 'Yes. Renewal is optional and can be completed online before or after expiry, according to the renewal rules shown on the application and renewal pages.',
        ],
    ],
    [
        '@type' => 'Question',
        'name' => 'How do I apply?',
        'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => 'Complete the secure online application form, accept the terms, and pay the applicable fee. Start from the Apply for membership link on this page.',
        ],
    ],
    [
        '@type' => 'Question',
        'name' => 'What type of updates may members receive?',
        'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => 'Members may receive informational bulletins and professional updates from IRME and council-related communications—such as practice-awareness topics, seasonal health information, medicine reference updates where appropriate, and notices about educational or telemedicine-oriented initiatives. These materials are for information only and should be used responsibly within applicable law.',
        ],
    ],
    [
        '@type' => 'Question',
        'name' => 'Where can I buy the CMS ED book?',
        'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => 'The CMS ED book is available on the official IRME shop. Purchasing there is the route used to verify eligibility for the discounted membership fee.',
        ],
    ],
];

$breadcrumbLd = [
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        [
            '@type' => 'ListItem',
            'position' => 1,
            'name' => 'Home',
            'item' => seo_build_canonical_url('/'),
        ],
        [
            '@type' => 'ListItem',
            'position' => 2,
            'name' => 'Council membership',
            'item' => $canonicalUrl,
        ],
    ],
];

$faqLd = [
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => $faqEntities,
];

$extraHeadTags = '<script type="application/ld+json">'
    . json_encode($breadcrumbLd, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
    . "</script>\n  <script type=\"application/ld+json\">"
    . json_encode($faqLd, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
    . '</script>';

include __DIR__ . '/include/head.php';
include __DIR__ . '/include/header.php';
?>

<section class="gov-page-hero" aria-label="Council membership">
  <div class="container">
    <div class="gov-page-hero-inner py-4">
      <div class="row align-items-center g-4">
        <div class="col-lg-8">
          <p class="text-uppercase small fw-bold text-secondary mb-2">Professional membership</p>
          <h1 class="gov-page-title mb-2">ALL INDIA PARAMEDICAL COUNCIL (I.R.M.E) Membership</h1>
          <p class="gov-page-subtitle mb-3">Annual membership for CMS ED–related candidates and practitioners — digital certificate, one-year validity, yearly renewal.</p>
          <div class="d-flex flex-wrap gap-2 mb-3">
            <span class="badge rounded-pill text-bg-dark">Digital certificate</span>
            <span class="badge rounded-pill text-bg-secondary">Unique membership number</span>
            <span class="badge rounded-pill text-bg-primary">Member updates &amp; guidance</span>
          </div>
          <a class="btn btn-primary btn-lg me-2 mb-2" href="<?= htmlspecialchars($BASE_URL . '/membership/apply.php', ENT_QUOTES, 'UTF-8') ?>">Apply for membership</a>
          <a class="btn btn-outline-primary btn-lg mb-2" href="<?= htmlspecialchars($BASE_URL . '/shop/', ENT_QUOTES, 'UTF-8') ?>">Buy CMS ED book</a>
        </div>
        <div class="col-lg-4">
          <div class="card border-primary shadow-sm">
            <div class="card-body">
              <h2 class="h5 card-title text-primary">CMS ED book + membership</h2>
              <p class="card-text mb-1"><strong>₹<?= $feeBook ?></strong> annual membership when you buy the CMS ED book from IRME Shop and qualify on verification.</p>
              <p class="small text-muted mb-3">Regular annual fee: <strong>₹<?= $feeRegular ?></strong> for other eligible applicants.</p>
              <a class="btn btn-primary w-100 mb-2" href="<?= htmlspecialchars($BASE_URL . '/shop/', ENT_QUOTES, 'UTF-8') ?>">Shop — CMS ED book</a>
              <a class="btn btn-outline-secondary w-100" href="<?= htmlspecialchars($BASE_URL . '/membership/apply.php', ENT_QUOTES, 'UTF-8') ?>">Go to application</a>
            </div>
          </div>
        </div>
      </div>
      <nav aria-label="breadcrumb" class="gov-breadcrumb mt-3">
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item"><a href="<?= $BASE_URL ?>/index.php">Home</a></li>
          <li class="breadcrumb-item active" aria-current="page">Council membership</li>
        </ol>
      </nav>
    </div>
  </div>
</section>

<main id="main-content">
<section class="gov-section py-5 bg-light">
  <div class="container">
    <div class="alert alert-info border-0 shadow-sm mb-0" role="note">
      <p class="mb-0"><strong>Important:</strong> Membership is a <strong>professional / council membership</strong> record with IRME and related activities. It provides educational and professional support, identity on record, and informational updates. It does <strong>not</strong> replace statutory registration, licensure, or specialist supervision where those apply. Please use all support materials responsibly and in line with applicable law.</p>
    </div>
  </div>
</section>

<section class="gov-section py-5" id="what-is-membership">
  <div class="container">
    <h2 class="h3 mb-3">What is this membership?</h2>
    <p class="text-muted">This programme offers <strong>annual membership</strong> with the <strong>ALL INDIA PARAMEDICAL COUNCIL (I.R.M.E)</strong>, aligned with IRME Institute’s CMS ED and primary healthcare education ecosystem. It is designed for candidates and practitioners who want a clear <strong>record of membership</strong>, a <strong>digital certificate</strong> for the paid term, and ongoing <strong>informational guidance</strong> to stay updated in their professional context.</p>
  </div>
</section>

<section class="gov-section py-5 bg-light" id="about-council">
  <div class="container">
    <h2 class="h3 mb-3">About ALL INDIA PARAMEDICAL COUNCIL (I.R.M.E)</h2>
    <p class="text-muted">IRME Institute (Institute of Rural Medical Education) delivers skill-based primary healthcare training, including the CMS ED course, under the Tarbiyat Sociotech Foundation. The council membership described on this page is the <strong>professional membership</strong> route connected to that ecosystem — supporting <strong>educational bulletins</strong>, <strong>member communication</strong>, and <strong>professional updates</strong>, not a substitute for government licensing schemes.</p>
    <p class="text-muted mb-0">Learn more about the course: <a href="<?= $BASE_URL ?>/cms_ed.php">CMS ED course page</a>.</p>
  </div>
</section>

<section class="gov-section py-5" id="who-can-apply">
  <div class="container">
    <h2 class="h3 mb-3">Who can apply</h2>
    <p class="text-muted">The online form is intended for <strong>CMS ED–related candidates and practitioners</strong> and others who meet the eligibility and declaration requirements shown on the application. You will confirm your details and accept the membership terms before payment. IRME may verify discounted-fee eligibility (for example, a <strong>verified CMS ED book purchase</strong>) before or after payment, as described in the application flow.</p>
  </div>
</section>

<section class="gov-section py-5 bg-light" id="fees">
  <div class="container">
    <h2 class="h3 mb-3">Membership fees</h2>
    <ul class="text-muted">
      <li><strong>Regular annual membership:</strong> ₹<?= $feeRegular ?> per year.</li>
      <li><strong>Special rate for verified CMS ED book buyers:</strong> ₹<?= $feeBook ?> per year — see below.</li>
    </ul>
    <p class="text-muted mb-0">Fees are subject to the amounts displayed at checkout on the application page at the time you pay.</p>
  </div>
</section>

<section class="gov-section py-5" id="book-offer">
  <div class="container">
    <h2 class="h3 mb-3">Special offer for CMS ED book buyers</h2>
    <p class="text-muted">If you <strong>buy the CMS ED book</strong> from the <a href="<?= $BASE_URL ?>/shop/">official IRME shop</a>, you may qualify for <strong>annual membership at ₹<?= $feeBook ?></strong> for one year after verification. Other eligible applicants may join at the <strong>regular ₹<?= $feeRegular ?></strong> annual fee.</p>
    <p class="text-muted">We recommend purchasing the book first (if you want the discounted path), then completing the <a href="<?= $BASE_URL ?>/membership/apply.php">membership application</a> so your shop order can be checked where required.</p>
    <a class="btn btn-primary" href="<?= $BASE_URL ?>/shop/">Buy CMS ED book</a>
    <a class="btn btn-outline-primary ms-2" href="<?= $BASE_URL ?>/membership/apply.php">Apply for membership</a>
  </div>
</section>

<section class="gov-section py-5 bg-light" id="benefits">
  <div class="container">
    <h2 class="h3 mb-3">Membership benefits</h2>
    <p class="text-muted">Benefits are practical and informational — they support your professional journey without making statutory or legal guarantees.</p>
    <ul class="text-muted">
      <li><strong>Digital membership certificate</strong> for the active term (where issued).</li>
      <li><strong>Unique membership number</strong> for your record and verification.</li>
      <li><strong>One-year membership validity</strong> from the valid-from date on your certificate/record.</li>
      <li><strong>Yearly renewal</strong> option while the programme is offered.</li>
      <li><strong>Informational updates</strong> for members — bulletins, council notices, and useful communication.</li>
      <li><strong>Practice-awareness and educational orientation</strong> — general guidance on day-to-day awareness, medicine/salt reference updates where appropriate, and seasonal health topics (informational only).</li>
      <li>News about <strong>upcoming educational or telemedicine-related initiatives</strong> where IRME shares such updates with members.</li>
      <li><strong>Continued educational / professional support orientation</strong> through IRME’s member channels, within the scope described at signup.</li>
    </ul>
  </div>
</section>

<section class="gov-section py-5" id="certificate">
  <div class="container">
    <h2 class="h3 mb-3">Digital certificate and validity</h2>
    <p class="text-muted">After successful activation, your <strong>digital membership certificate</strong> reflects the <strong>one-year validity</strong> window for that payment cycle. The certificate and membership number are identity and record documents for your membership term; they should be presented and used responsibly. Renewal extends your term when completed successfully.</p>
  </div>
</section>

<section class="gov-section py-5 bg-light" id="renewal">
  <div class="container">
    <h2 class="h3 mb-3">Renewal process</h2>
    <p class="text-muted">Members can <strong>renew yearly</strong> through the online renewal flow linked from member communications and the application system. Early renewal windows and renewal fees are shown on the renewal page at the time of payment. Keeping your email and membership number up to date helps you receive reminders and updates.</p>
  </div>
</section>

<section class="gov-section py-5" id="updates">
  <div class="container">
    <h2 class="h3 mb-3">Professional updates and member guidance</h2>
    <p class="text-muted">Members may receive <strong>informational guidance</strong> to help stay updated — for example, professional bulletins, medicine and essential-drug reference updates suitable for primary-care learning contexts, seasonal disease awareness, and general professional guidance. Content is <strong>educational</strong>; it is not legal advice and does not define scope of practice. Always follow applicable laws, local rules, and appropriate clinical supervision.</p>
  </div>
</section>

<section class="gov-section py-5 bg-light" id="how-to-apply">
  <div class="container">
    <h2 class="h3 mb-3">How to apply</h2>
    <ol class="text-muted">
      <li>Read this page and the terms on the application form.</li>
      <li>Optional: purchase the <a href="<?= $BASE_URL ?>/shop/">CMS ED book</a> first if you want to pursue the <strong>₹<?= $feeBook ?></strong> verified book-buyer fee.</li>
      <li>Open the <a href="<?= $BASE_URL ?>/membership/apply.php">secure application</a>, complete your details, and pay the fee shown.</li>
      <li>After payment, follow the confirmation email for your certificate and member resources.</li>
    </ol>
    <a class="btn btn-primary btn-lg" href="<?= $BASE_URL ?>/membership/apply.php">Apply for membership — online form</a>
  </div>
</section>

<section class="gov-section py-5" id="faq">
  <div class="container">
    <h2 class="h3 mb-4">Frequently asked questions</h2>
    <div class="accordion" id="membershipFaq">
      <div class="accordion-item">
        <h3 class="accordion-header" id="fq1"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#fa1" aria-expanded="true" aria-controls="fa1">What is the annual membership fee?</button></h3>
        <div id="fa1" class="accordion-collapse collapse show" aria-labelledby="fq1" data-bs-parent="#membershipFaq"><div class="accordion-body text-muted">The standard fee is <strong>₹<?= $feeRegular ?></strong> per year. Verified CMS ED book buyers from IRME Shop may qualify for <strong>₹<?= $feeBook ?></strong> per year, subject to verification.</div></div>
      </div>
      <div class="accordion-item">
        <h3 class="accordion-header" id="fq2"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#fa2" aria-expanded="false" aria-controls="fa2">Is there any special fee for CMS ED book buyers?</button></h3>
        <div id="fa2" class="accordion-collapse collapse" aria-labelledby="fq2" data-bs-parent="#membershipFaq"><div class="accordion-body text-muted">Yes. Purchase the book from the <a href="<?= $BASE_URL ?>/shop/">IRME shop</a>; if your order verifies on application, the discounted annual fee applies for that term.</div></div>
      </div>
      <div class="accordion-item">
        <h3 class="accordion-header" id="fq3"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#fa3" aria-expanded="false" aria-controls="fa3">What is the validity of membership?</button></h3>
        <div id="fa3" class="accordion-collapse collapse" aria-labelledby="fq3" data-bs-parent="#membershipFaq"><div class="accordion-body text-muted">Membership runs for <strong>one year</strong> from the valid-from date on your record and digital certificate.</div></div>
      </div>
      <div class="accordion-item">
        <h3 class="accordion-header" id="fq4"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#fa4" aria-expanded="false" aria-controls="fa4">Will I receive a digital certificate?</button></h3>
        <div id="fa4" class="accordion-collapse collapse" aria-labelledby="fq4" data-bs-parent="#membershipFaq"><div class="accordion-body text-muted">Yes — after activation, a <strong>digital membership certificate</strong> is issued for the paid term, as described in your confirmation email.</div></div>
      </div>
      <div class="accordion-item">
        <h3 class="accordion-header" id="fq5"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#fa5" aria-expanded="false" aria-controls="fa5">Can membership be renewed?</button></h3>
        <div id="fa5" class="accordion-collapse collapse" aria-labelledby="fq5" data-bs-parent="#membershipFaq"><div class="accordion-body text-muted">Yes. <strong>Yearly renewal</strong> is available online according to the renewal rules on the site.</div></div>
      </div>
      <div class="accordion-item">
        <h3 class="accordion-header" id="fq6"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#fa6" aria-expanded="false" aria-controls="fa6">How do I apply?</button></h3>
        <div id="fa6" class="accordion-collapse collapse" aria-labelledby="fq6" data-bs-parent="#membershipFaq"><div class="accordion-body text-muted">Use the <a href="<?= $BASE_URL ?>/membership/apply.php">online application</a>, accept the terms, and complete secure payment.</div></div>
      </div>
      <div class="accordion-item">
        <h3 class="accordion-header" id="fq7"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#fa7" aria-expanded="false" aria-controls="fa7">What type of updates may members receive?</button></h3>
        <div id="fa7" class="accordion-collapse collapse" aria-labelledby="fq7" data-bs-parent="#membershipFaq"><div class="accordion-body text-muted">Informational bulletins, professional updates, seasonal awareness topics, medicine reference updates where appropriate, council notices, and news about educational or telemedicine-oriented initiatives — all <strong>informational</strong>, to be used responsibly within applicable law.</div></div>
      </div>
      <div class="accordion-item">
        <h3 class="accordion-header" id="fq8"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#fa8" aria-expanded="false" aria-controls="fa8">Where can I buy the CMS ED book?</button></h3>
        <div id="fa8" class="accordion-collapse collapse" aria-labelledby="fq8" data-bs-parent="#membershipFaq"><div class="accordion-body text-muted">On the official IRME shop: <a href="<?= $BASE_URL ?>/shop/">Buy CMS ED book</a>.</div></div>
      </div>
    </div>
  </div>
</section>

<section class="gov-section py-5 text-center bg-primary text-white">
  <div class="container">
    <h2 class="h3 mb-3">Ready to join?</h2>
    <p class="mb-4 opacity-90">Apply online for ALL INDIA PARAMEDICAL COUNCIL (I.R.M.E) annual membership, or visit the shop for the CMS ED book and the verified buyer fee.</p>
    <a class="btn btn-light btn-lg me-2 mb-2" href="<?= $BASE_URL ?>/membership/apply.php">Apply for membership</a>
    <a class="btn btn-outline-light btn-lg mb-2" href="<?= $BASE_URL ?>/shop/">Buy CMS ED book</a>
  </div>
</section>
</main>

<?php include __DIR__ . '/include/footer.php'; ?>
<?php include __DIR__ . '/include/foot.php'; ?>
