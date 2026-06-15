<?php
/**
 * CMS ED Handbook — primary SEO landing page (catalog checkout remains at /shop/).
 */
require_once __DIR__ . '/shop/config.php';
require_once __DIR__ . '/include/seo_helpers.php';
require_once __DIR__ . '/include/irme_whatsapp_book.php';
require_once __DIR__ . '/shop/includes/product_image.php';

$slug = 'cms-ed-book';
$fallbackProduct = [
    'price' => 499,
    'discount_percent' => 0,
    'slug' => $slug,
];

$product = null;
if (!empty($conn)) {
    $slugSafe = mysqli_real_escape_string($conn, $slug);
    $product = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_products WHERE slug='$slugSafe' AND is_active=1 LIMIT 1"));
}
if (!$product) {
    $product = $fallbackProduct;
}

$price = floatval($product['price']);
$discount = floatval($product['discount_percent'] ?? 0);
$finalPrice = $price - ($price * $discount / 100);

$pageTitle = 'CMS ED Handbook (Primary Health Care) by W.H.O. | IRME Institute Book + Membership Offer';
$pageDescription = 'Buy CMS ED Handbook based on Primary Health Care principles by W.H.O., published by IRME Institute. Get study material + All India Paramedical Council (IRME) Membership at discounted offer. Limited copies available.';
$pageKeywords = 'CMS ED book, CMS ED handbook, primary health care book, W.H.O. handbook, IRME Institute, rural healthcare, CMS ED study material';
$canonicalUrl = seo_build_canonical_url('/cms-ed-book');

$fallbackCoverUrl = $SHOP_BASE . '/assets/images/books/CMSED_Book_title_front.jpeg';
$coverHeroSrc = shop_normalize_product_image_url($product['image_url'] ?? '', $fallbackCoverUrl, $SHOP_BASE);
$heroWebpFs = __DIR__ . '/shop/assets/images/books/cms-ed-book-cover.webp';
$heroWebpUrl = $SHOP_BASE . '/assets/images/books/cms-ed-book-cover.webp';
$hasHeroCoverWebp = is_file($heroWebpFs);
$pageImage = shop_absolute_public_url($coverHeroSrc);

$checkoutHref = rtrim($SHOP_BASE, '/') . '/checkout.php?product=' . rawurlencode($slug);
$shopHref = rtrim($SHOP_BASE, '/') . '/';
$waUrl = irme_whatsapp_cms_ed_book_membership_url();
$membershipHref = $BASE_URL . '/membership.php';
$membershipApplyHref = $BASE_URL . '/membership/apply.php';

$checkoutAbs = rtrim(seo_site_base_url(), '/') . '/shop/checkout.php?product=' . rawurlencode($slug);

$bookFaqs = [
    [
        'question' => 'What is the CMS ED book?',
        'answer' => 'The CMS ED Handbook is official-style study material from IRME Institute for the CMS ED (Primary Health Care) programme. It focuses on practical rural care, essential medicines awareness, and community health—not a substitute for statutory licensing where applicable.',
    ],
    [
        'question' => 'Is this based on W.H.O.?',
        'answer' => 'Yes. The handbook is aligned with Primary Health Care concepts inspired by World Health Organization (W.H.O.) guidance on essential medicines, prevention, and rational use—presented in simple Hindi and English for field use.',
    ],
    [
        'question' => 'Can I practice after CMS ED?',
        'answer' => 'CMS ED prepares you for primary-care support roles in rural and community settings. What you may do in practice depends on local regulations, employer policies, and your registrations. IRME provides education and council membership pathways; it does not replace government licensing.',
    ],
    [
        'question' => 'How do I get IRME membership?',
        'answer' => 'Verified CMS ED book buyers can access discounted annual membership with ALL INDIA PARAMEDICAL COUNCIL (IRME)—including digital certificate and professional updates. Start from the membership information page or WhatsApp us with your requirement.',
    ],
];

$offerLd = [
    '@type' => 'Offer',
    'url' => $checkoutAbs,
    'priceCurrency' => 'INR',
    'price' => (string) round($finalPrice, 2),
    'availability' => 'https://schema.org/LimitedAvailability',
    'seller' => [
        '@type' => 'Organization',
        'name' => 'IRME Institute',
    ],
];

$productLd = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => 'CMS ED Handbook',
    'description' => $pageDescription,
    'brand' => [
        '@type' => 'Brand',
        'name' => 'IRME Institute',
    ],
    'category' => 'Educational Book',
    'image' => [$pageImage],
    'offers' => $offerLd,
];

$faqEntity = [];
foreach ($bookFaqs as $faq) {
    $faqEntity[] = [
        '@type' => 'Question',
        'name' => $faq['question'],
        'acceptedAnswer' => [
            '@type' => 'Answer',
            'text' => $faq['answer'],
        ],
    ];
}
$faqLd = [
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => $faqEntity,
];

$extraHeadTags = '<script type="application/ld+json">'
    . json_encode($productLd, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
    . "</script>\n<script type=\"application/ld+json\">"
    . json_encode($faqLd, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
    . '</script>';

include __DIR__ . '/include/head.php';
include __DIR__ . '/include/header.php';
?>

<link rel="stylesheet" href="<?= htmlspecialchars($SHOP_BASE, ENT_QUOTES, 'UTF-8') ?>/assets/shop.css">
<style>
/* Hero uses same framing as shop main photo */
.shop-main-photo-wrap .shop-main-photo { box-shadow: 0 8px 24px rgba(15,23,42,.12); }

.irme-book-wa-float {
  position: fixed;
  bottom: 1rem;
  right: 1rem;
  z-index: 1040;
  background: #25D366;
  color: #fff !important;
  padding: 0.65rem 1.15rem;
  border-radius: 999px;
  font-weight: 600;
  text-decoration: none;
  box-shadow: 0 4px 14px rgba(0,0,0,.2);
}
.irme-book-wa-float:focus { outline: 2px solid #128C7E; outline-offset: 2px; }
</style>

<nav aria-label="breadcrumb" class="bg-light py-2">
    <div class="container">
        <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item"><a href="<?= htmlspecialchars($BASE_URL, ENT_QUOTES, 'UTF-8') ?>/index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="<?= htmlspecialchars($BASE_URL, ENT_QUOTES, 'UTF-8') ?>/cms_ed.php">CMS ED</a></li>
            <li class="breadcrumb-item active" aria-current="page">CMS ED Handbook</li>
        </ol>
    </div>
</nav>

<section class="py-5 bg-light border-bottom">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-5 text-center">
                <div class="shop-main-photo-wrap rounded shadow-sm border border-light">
                    <?php if ($hasHeroCoverWebp) : ?>
                    <picture>
                        <source type="image/webp" srcset="<?= htmlspecialchars($heroWebpUrl, ENT_QUOTES, 'UTF-8') ?>">
                        <img src="<?= htmlspecialchars($coverHeroSrc, ENT_QUOTES, 'UTF-8') ?>"
                             alt="CMS ED Handbook — Primary Health Care guide (W.H.O.-based)"
                             class="shop-main-photo rounded"
                             width="400"
                             height="500"
                             fetchpriority="high"
                             decoding="async"
                             onerror="this.onerror=null;this.src='<?= htmlspecialchars($fallbackCoverUrl, ENT_QUOTES, 'UTF-8') ?>';">
                    </picture>
                    <?php else : ?>
                    <img src="<?= htmlspecialchars($coverHeroSrc, ENT_QUOTES, 'UTF-8') ?>"
                         alt="CMS ED Handbook — Primary Health Care guide (W.H.O.-based)"
                         class="shop-main-photo rounded"
                         width="400"
                         height="500"
                         fetchpriority="high"
                         decoding="async"
                         onerror="this.onerror=null;this.src='<?= htmlspecialchars($fallbackCoverUrl, ENT_QUOTES, 'UTF-8') ?>';">
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-7">
                <h1 class="display-6 fw-bold mb-3">CMS ED Handbook – Primary Health Care Guide (W.H.O. Based)</h1>
                <p class="lead text-muted mb-4">Official CMS ED Study Material aligned with Primary Health Care concepts inspired by W.H.O.</p>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <a href="<?= htmlspecialchars($checkoutHref, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary btn-lg"><i class="fas fa-shopping-cart me-2"></i>Buy Now</a>
                    <a href="<?= htmlspecialchars($waUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-success btn-lg" target="_blank" rel="noopener noreferrer" onclick="typeof trackWhatsAppClick === 'function' && trackWhatsAppClick('cms_ed_book_hero')"><i class="fab fa-whatsapp me-2"></i>Buy on WhatsApp</a>
                    <a href="<?= htmlspecialchars($shopHref, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-lg">Shop catalog</a>
                </div>
                <p class="small text-muted mb-0">For structured checkout and thumbnails, visit the <a href="<?= htmlspecialchars($shopHref, ENT_QUOTES, 'UTF-8') ?>">shop</a>. This page explains what you learn and the membership bundle.</p>
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-10 mx-auto">
                <h2 class="h4 mb-3">About the book</h2>
                <ul class="text-muted">
                    <li>Developed on a Primary Health Care framework</li>
                    <li>Inspired by W.H.O. healthcare approach</li>
                    <li>Designed for rural health practitioners</li>
                    <li>Language: simple Hindi + English</li>
                </ul>

                <h2 class="h4 mt-5 mb-3">What you will learn</h2>
                <ul class="text-muted">
                    <li>Rural patient case handling</li>
                    <li>Basic diagnosis approach</li>
                    <li>Preventive healthcare</li>
                    <li>Community health practices</li>
                </ul>

                <h2 class="h4 mt-5 mb-3">Why this book matters</h2>
                <ul class="text-muted">
                    <li>CMS ED students need practical guidance beyond theory</li>
                    <li>Helps in real field practice and camps</li>
                    <li>Supports telemedicine and TMC-related workflows where training applies</li>
                </ul>

                <div id="offer" class="card border-primary border-2 shadow-sm mt-5 mb-4">
                    <div class="card-body p-4">
                        <h2 class="h5 text-primary mb-3">🎁 Special Offer for CMS ED Book Buyers</h2>
                        <ul class="mb-4">
                            <li>Get <strong>All India Paramedical Council (IRME)</strong> Membership</li>
                            <li>Discounted registration fee for verified book buyers</li>
                            <li>Access to certification pathway &amp; professional network</li>
                        </ul>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="<?= htmlspecialchars($checkoutHref, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-primary">Get Book + Membership</a>
                            <a href="<?= htmlspecialchars($membershipHref, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-primary">Membership details</a>
                            <a href="<?= htmlspecialchars($membershipApplyHref, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary">Apply for membership</a>
                        </div>
                    </div>
                </div>

                <h2 class="h4 mb-3">Pricing</h2>
                <p class="mb-1"><strong>Printed handbook:</strong> ₹<?= number_format($finalPrice, 0) ?><?php if ($discount > 0): ?> <span class="text-muted small">(after discount)</span><?php endif; ?></p>
                <p class="mb-1"><strong>PDF:</strong> availability on request — message us on WhatsApp if you need a digital option.</p>
                <p class="text-danger small fw-semibold mb-4">Limited printed copies available.</p>

                <h2 class="h4 mb-3">Trust</h2>
                <ul class="text-muted mb-5">
                    <li>Used by IRME learners preparing for CMS ED</li>
                    <li>Designed by experts in paramedical and primary-care education</li>
                </ul>

                <h2 class="h4 mb-3">Frequently asked questions</h2>
                <div class="accordion" id="cmsEdBookFaq">
                    <?php foreach ($bookFaqs as $idx => $faq): ?>
                    <div class="accordion-item">
                        <h3 class="accordion-header" id="bookFaqHead<?= (int) $idx ?>">
                            <button class="accordion-button<?= $idx !== 0 ? ' collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#bookFaqBody<?= (int) $idx ?>">
                                <?= htmlspecialchars($faq['question'], ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        </h3>
                        <div id="bookFaqBody<?= (int) $idx ?>" class="accordion-collapse collapse<?= $idx === 0 ? ' show' : '' ?>" data-bs-parent="#cmsEdBookFaq">
                            <div class="accordion-body text-muted"><?= nl2br(htmlspecialchars($faq['answer'], ENT_QUOTES, 'UTF-8')) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <p class="small text-muted mt-5 mb-0">
                    Related: <a href="<?= htmlspecialchars($BASE_URL . '/cms_ed.php', ENT_QUOTES, 'UTF-8') ?>">CMS ED admission overview</a>
                    · <a href="<?= htmlspecialchars($shopHref, ENT_QUOTES, 'UTF-8') ?>">Best CMS ED Book — shop checkout</a>
                    · <a href="<?= htmlspecialchars($BASE_URL . '/courses.php', ENT_QUOTES, 'UTF-8') ?>">All courses</a>
                </p>
            </div>
        </div>
    </div>
</section>

<a class="irme-book-wa-float" href="<?= htmlspecialchars($waUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" onclick="typeof trackWhatsAppClick === 'function' && trackWhatsAppClick('cms_ed_book_float')" title="WhatsApp — CMS ED Handbook">WhatsApp</a>

<?php include __DIR__ . '/include/footer.php'; ?>
<?php include __DIR__ . '/include/foot.php'; ?>
