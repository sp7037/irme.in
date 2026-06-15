<?php
/**
 * Shop — catalog entry (checkout flows stay here; SEO depth lives at /cms-ed-book).
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/product_image.php';
require_once dirname(__DIR__) . '/include/irme_whatsapp_book.php';

$slug = $_GET['product'] ?? 'cms-ed-book';

// Fallback product when DB is unavailable or product not in DB (e.g. local dev)
$fallbackProduct = [
    'title' => 'CMS ED Handbook — Primary Health Care (W.H.O.-based)',
    'slug' => 'cms-ed-book',
    'description' => 'Printed handbook for CMS ED learners and rural primary-care practice. Checkout here; full syllabus alignment and FAQ live on the handbook landing page.',
    'image_url' => $SHOP_BASE . '/assets/images/books/CMSED_Book_title_front.jpeg',
    'image_back' => $SHOP_BASE . '/assets/images/books/CMSED_Book_title_back.jpeg',
    'image_2' => $SHOP_BASE . '/assets/images/books/CMSED_Book_Inner_Page_1.jpeg',
    'image_3' => $SHOP_BASE . '/assets/images/books/CMSED_Book_Inner_Page_2.jpeg',
    'author' => 'Dr. Sudhir Pawar',
    'publisher' => 'Dr. Sudhir Pawar & Tarbiyat Sociotech Foundation, Delhi',
    'height_cm' => '24',
    'width_cm' => '18',
    'length_cm' => '2',
    'weight_g' => '450',
    'price' => 499,
    'discount_percent' => 0,
];

$product = null;
if ($conn) {
    $slugSafe = mysqli_real_escape_string($conn, $slug);
    $product = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM shop_products WHERE slug='$slugSafe' AND is_active=1 LIMIT 1"));
}

if (!$product) {
    if ($slug !== 'cms-ed-book') {
        header('Location: ' . ($isLocal ? '/irme.in' : '/') . '/cms_ed.php');
        exit;
    }
    $product = $fallbackProduct;
}

$price = floatval($product['price']);
$discount = floatval($product['discount_percent']);
$finalPrice = $price - ($price * $discount / 100);

$pageTitle = $product['title'] . ' | IRME Shop';
$pageDescription = 'Order the CMS ED Handbook from IRME Shop. Primary Health Care guide inspired by W.H.O. — see /cms-ed-book for study outcomes & membership bundle.';
$pageKeywords = 'CMS ED book, IRME shop, primary health care handbook, checkout';
$waBookUrl = irme_whatsapp_cms_ed_book_membership_url();
$bookLandingHref = htmlspecialchars($BASE_URL . '/cms-ed-book', ENT_QUOTES, 'UTF-8');
$drSudhirPawarProfileUrl = 'https://legal.srworlds.in/dr-sudhir-pawar/';

include dirname(__DIR__) . '/include/head.php';
include dirname(__DIR__) . '/include/header.php';
?>
<section class="shop-section py-4">
    <div class="container shop-container">
        <div class="alert alert-primary border-0 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4" role="region" aria-label="Promotional offer">
            <span class="fw-semibold mb-0">📘 CMS ED Handbook + IRME Membership Offer</span>
            <a href="<?= $bookLandingHref ?>" class="btn btn-sm btn-outline-primary">Handbook details</a>
        </div>

        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= $isLocal ? '/irme.in' : '' ?>/index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= $isLocal ? '/irme.in' : '' ?>/cms_ed.php">CMS ED</a></li>
                <li class="breadcrumb-item active">Shop</li>
            </ol>
        </nav>

        <p class="text-muted mb-4 small lh-lg">
            Buy CMS ED Handbook based on Primary Health Care principles inspired by W.H.O. Designed for rural healthcare training and real practice.
            Full overview, FAQs, and membership terms are on the dedicated page:
            <a href="<?= $bookLandingHref ?>">Best CMS ED Book — handbook landing page</a>.
            Browse <a href="<?= $bookLandingHref ?>">CMS ED Study Material</a> details before checkout if you need eligibility or syllabus alignment notes.
        </p>

        <h2 class="h5 mb-3 text-secondary text-uppercase small fw-bold tracking-wide">CMS ED Study Material</h2>

        <div class="row align-items-center g-5">
            <div class="col-lg-5">
                <div class="shop-card mb-3 position-relative">
                    <span class="position-absolute top-0 start-0 m-2 badge bg-warning text-dark">Recommended</span>
                    <?php
                    $defaultBookImg = $SHOP_BASE . '/assets/images/books/CMSED_Book_title_front.jpeg';
                    $coverSrc = shop_normalize_product_image_url($product['image_url'] ?? '', $defaultBookImg, $SHOP_BASE);
                    $localCoverWebpFs = __DIR__ . '/assets/images/books/cms-ed-book-cover.webp';
                    $localCoverWebpUrl = $SHOP_BASE . '/assets/images/books/cms-ed-book-cover.webp';
                    $hasLocalCoverWebp = is_file($localCoverWebpFs);
                    ?>
                    <div class="shop-main-photo-wrap">
                        <?php if ($hasLocalCoverWebp) : ?>
                        <picture>
                            <source type="image/webp" srcset="<?= htmlspecialchars($localCoverWebpUrl, ENT_QUOTES, 'UTF-8') ?>">
                            <img src="<?= htmlspecialchars($coverSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($product['title'], ENT_QUOTES, 'UTF-8') ?>" class="shop-main-photo" id="shop-main-img" width="400" height="500" loading="eager" decoding="async" fetchpriority="high" onerror="this.onerror=null;this.src='<?= htmlspecialchars($defaultBookImg, ENT_QUOTES, 'UTF-8') ?>';">
                        </picture>
                        <?php else : ?>
                        <img src="<?= htmlspecialchars($coverSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($product['title'], ENT_QUOTES, 'UTF-8') ?>" class="shop-main-photo" id="shop-main-img" width="400" height="500" loading="eager" decoding="async" fetchpriority="high" onerror="this.onerror=null;this.src='<?= htmlspecialchars($defaultBookImg, ENT_QUOTES, 'UTF-8') ?>';">
                        <?php endif; ?>
                    </div>
                </div>
                <?php $extraImgs = array_filter([$product['image_back'] ?? '', $product['image_2'] ?? '', $product['image_3'] ?? '']); ?>
                <?php if (!empty($extraImgs)): ?>
                <div class="d-flex flex-wrap gap-2 shop-thumbs">
                    <img src="<?= htmlspecialchars($coverSrc, ENT_QUOTES, 'UTF-8') ?>" alt="Front cover thumbnail" class="shop-thumb active" data-src="<?= htmlspecialchars($coverSrc, ENT_QUOTES, 'UTF-8') ?>" width="80" height="100" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='<?= htmlspecialchars($defaultBookImg, ENT_QUOTES, 'UTF-8') ?>';">
                    <?php foreach ($extraImgs as $ei): ?>
                    <img src="<?= htmlspecialchars($ei, ENT_QUOTES, 'UTF-8') ?>" alt="" class="shop-thumb" data-src="<?= htmlspecialchars($ei, ENT_QUOTES, 'UTF-8') ?>" width="80" height="100" loading="lazy" decoding="async">
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="col-lg-7">
                <p class="small text-primary fw-semibold mb-1">Featured product</p>
                <h1 class="mb-3"><?= htmlspecialchars($product['title']) ?></h1>
                <?php if ($discount > 0): ?>
                <span class="shop-badge d-inline-block mb-3"><?= number_format($discount, 0) ?>% OFF</span>
                <?php endif; ?>
                <div class="mb-4">
                    <?php if ($discount > 0): ?>
                    <span class="shop-price-original me-2">₹<?= number_format($price, 0) ?></span>
                    <?php endif; ?>
                    <span class="shop-price-final">₹<?= number_format($finalPrice, 0) ?></span>
                    <span class="small text-muted d-block mt-1">Limited printed copies — see handbook page for PDF options.</span>
                </div>
                <p class="text-muted mb-4"><?= nl2br(htmlspecialchars($product['description'] ?? '')) ?></p>
                <?php
                $hasDetails = !empty(trim($product['author'] ?? '')) || !empty(trim($product['publisher'] ?? '')) || (trim($product['height_cm'] ?? '') !== '') || (trim($product['width_cm'] ?? '') !== '') || (trim($product['length_cm'] ?? '') !== '') || (trim($product['weight_g'] ?? '') !== '');
                if ($hasDetails): ?>
                <div class="shop-product-details mb-4 p-3 bg-light rounded">
                    <?php if (!empty($product['author'])): ?><div><strong>Author:</strong> <?= htmlspecialchars($product['author']) ?></div><?php endif; ?>
                    <?php if (!empty($product['publisher'])): ?><div><strong>Publisher:</strong> <?= htmlspecialchars($product['publisher']) ?></div><?php endif; ?>
                    <?php if (($product['height_cm'] ?? '') !== ''): ?><div><strong>Height:</strong> <?= htmlspecialchars($product['height_cm']) ?> cm</div><?php endif; ?>
                    <?php if (($product['width_cm'] ?? '') !== ''): ?><div><strong>Width:</strong> <?= htmlspecialchars($product['width_cm']) ?> cm</div><?php endif; ?>
                    <?php if (($product['length_cm'] ?? '') !== ''): ?><div><strong>Length:</strong> <?= htmlspecialchars($product['length_cm']) ?> cm</div><?php endif; ?>
                    <?php if (($product['weight_g'] ?? '') !== ''): ?><div><strong>Weight:</strong> <?= htmlspecialchars($product['weight_g']) ?> g</div><?php endif; ?>
                </div>
                <?php endif; ?>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <a href="checkout.php?product=<?= urlencode($product['slug']) ?>" class="btn shop-btn-primary btn-lg">
                        <i class="fas fa-shopping-cart me-2"></i> Buy Now
                    </a>
                    <a href="<?= htmlspecialchars($waBookUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-success btn-lg" target="_blank" rel="noopener noreferrer" onclick="typeof trackWhatsAppClick === 'function' && trackWhatsAppClick('shop_book')">
                        <i class="fab fa-whatsapp me-2"></i> Buy on WhatsApp
                    </a>
                    <a href="<?= $bookLandingHref ?>" class="btn btn-outline-secondary btn-lg">Book &amp; FAQ page</a>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-12">
                <div class="border rounded-3 p-4 bg-light border-start border-4 border-primary" style="border-left-width: 4px !important;">
                    <h2 class="h5 text-primary mb-2"><i class="fas fa-id-card me-2" aria-hidden="true"></i>Council membership with your book</h2>
                    <p class="text-muted mb-2">If you are buying the <strong>CMS ED handbook</strong>, you may also join <strong>ALL INDIA PARAMEDICAL COUNCIL (I.R.M.E)</strong> annual membership through IRME. Verified book buyers can access a <strong>special annual fee of ₹999</strong> (standard fee ₹1590) — digital membership certificate, <strong>one-year validity</strong>, with <strong>yearly renewal</strong> available.</p>
                    <p class="small text-muted mb-3">Membership is a professional record with educational updates; it does not replace statutory registration where applicable.</p>
                    <a href="<?= htmlspecialchars($BASE_URL, ENT_QUOTES, 'UTF-8') ?>/membership.php" class="btn btn-primary btn-sm me-2 mb-1">Membership information</a>
                    <a href="<?= htmlspecialchars($BASE_URL, ENT_QUOTES, 'UTF-8') ?>/membership/apply.php" class="btn btn-outline-primary btn-sm mb-1">Apply for membership</a>
                    <a href="<?= htmlspecialchars($waBookUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-success btn-sm mb-1" target="_blank" rel="noopener noreferrer" onclick="typeof trackWhatsAppClick === 'function' && trackWhatsAppClick('shop_membership_wa')">WhatsApp — book + membership</a>
                </div>
            </div>
        </div>

        <div class="row mt-5 pt-5 border-top">
            <div class="col-12">
                <h3 class="mb-4">About the Author</h3>
                <p class="text-muted">All books available on this platform are authored by <a href="<?= htmlspecialchars($drSudhirPawarProfileUrl, ENT_QUOTES, 'UTF-8') ?>" class="text-reset fw-bold" target="_blank" rel="noopener noreferrer"><strong>Dr. Sudhir Pawar</strong></a>, Educationist, Principal, and Educational Innovator, with decades of experience in education, training, healthcare education, and capacity building across institutions and communities.</p>
                <p class="text-muted">These publications are the result of practical field experience, academic insight, and a strong commitment to quality education, skill development, and nation-building. Each book is designed as a ready-to-use handbook, supporting professionals, educators, and practitioners with clear guidance, structured frameworks, and real-world application.</p>
                <p class="text-muted">From healthcare education and rural medical practice to innovative teaching methodologies aligned with NEP 2020, these books aim to strengthen professional competence, ethical practice, and human-centred learning. Together, they reflect a unified vision—empowering individuals, transforming classrooms, and building a capable, self-reliant India.</p>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-12">
                <h4 class="mb-3">Publisher</h4>
                <p class="text-muted">Books are written by W.H.O. and Published by <a href="<?= htmlspecialchars($drSudhirPawarProfileUrl, ENT_QUOTES, 'UTF-8') ?>" class="text-reset" target="_blank" rel="noopener noreferrer">Dr. Sudhir Pawar</a> and Tarbiyat Sociotech Foundation, Delhi.</p>
            </div>
        </div>

        <div class="row mt-4 mb-5 align-items-center">
            <div class="col-md-3 col-6 text-center mb-3">
                <a href="<?= htmlspecialchars($drSudhirPawarProfileUrl, ENT_QUOTES, 'UTF-8') ?>" class="text-decoration-none text-reset d-inline-block" target="_blank" rel="noopener noreferrer" title="Dr. Sudhir Pawar — profile">
                    <img src="<?= $SHOP_BASE ?>/assets/images/dr-sudhir-pawar.jpg" alt="Dr. Sudhir Pawar" class="img-fluid rounded" width="120" height="120" loading="lazy" decoding="async" style="max-height:120px; object-fit:contain;">
                    <div class="small mt-1 text-muted">Dr. Sudhir Pawar</div>
                </a>
            </div>
            <div class="col-md-3 col-6 text-center mb-3">
                <img src="<?= $SHOP_BASE ?>/assets/images/Irme_logo.png" alt="IRME" class="img-fluid" width="80" height="80" loading="lazy" decoding="async" style="max-height:80px; object-fit:contain;">
                <div class="small mt-1 text-muted">IRME</div>
            </div>
            <div class="col-md-3 col-6 text-center mb-3">
                <img src="<?= $SHOP_BASE ?>/assets/images/who-logo.png" alt="WHO" class="img-fluid" width="80" height="80" loading="lazy" decoding="async" style="max-height:80px; object-fit:contain;">
                <div class="small mt-1 text-muted">W.H.O.</div>
            </div>
            <div class="col-md-3 col-6 text-center mb-3">
                <img src="<?= $SHOP_BASE ?>/assets/images/Tarbiyat_Sociotech_Foundation_Logo.png" alt="Tarbiyat Sociotech Foundation" class="img-fluid" width="80" height="80" loading="lazy" decoding="async" style="max-height:80px; object-fit:contain;">
                <div class="small mt-1 text-muted">Tarbiyat Sociotech Foundation</div>
            </div>
        </div>
    </div>
</section>
<script>
document.querySelectorAll('.shop-thumb').forEach(function(t){ t.onclick=function(){ document.querySelector('.shop-thumb.active')?.classList.remove('active'); this.classList.add('active'); document.getElementById('shop-main-img').src=this.dataset.src; }; });
</script>
<?php include dirname(__DIR__) . '/include/footer.php'; ?>
<link rel="stylesheet" href="<?= $SHOP_BASE ?>/assets/shop.css">
<?php include dirname(__DIR__) . '/include/foot.php'; ?>
