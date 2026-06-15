<?php
/**
 * Conversion strip for CMS ED admission SEO pages (state / city).
 */
require_once __DIR__ . '/seo_conversion_blocks.php';
require_once __DIR__ . '/irme_whatsapp_book.php';

$cmsEdBookUrl = seo_conv_base_href('/cms-ed-book');
$cmsEdShopUrl = seo_conv_base_href('/shop/');
$waBookUrl = irme_whatsapp_cms_ed_book_membership_url();
?>
<section class="cms-ed-book-seo-cta mb-4 border rounded-3 p-4 bg-light border-primary border-opacity-25" aria-labelledby="cms-ed-book-rec-heading">
    <h2 id="cms-ed-book-rec-heading" class="h5 text-primary mb-3">📘 Recommended Book for CMS ED Students</h2>
    <p class="mb-3">To successfully complete CMS ED and work in rural healthcare, proper study material is essential.</p>
    <p class="mb-3">IRME Institute provides a CMS ED Handbook based on primary health care concepts and course-oriented study needs.</p>
    <ul class="mb-3">
        <li>✔ Practical learning</li>
        <li>✔ Field-ready guidance</li>
        <li>✔ Easy language</li>
    </ul>
    <p class="mb-3 fw-semibold">🎁 Book buyers also get discounted IRME Membership.</p>
    <p class="small text-muted mb-3">
        Looking for the <a href="<?= seo_safe_output($cmsEdBookUrl) ?>">Best CMS ED Book</a> or official
        <a href="<?= seo_safe_output($cmsEdBookUrl) ?>">CMS ED Study Material</a>? See the full handbook page for syllabus alignment and membership offer details.
    </p>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-primary" href="<?= seo_safe_output($cmsEdBookUrl) ?>">Buy CMS ED Book</a>
        <a class="btn btn-outline-primary" href="<?= seo_safe_output($cmsEdBookUrl) ?>#offer">Get Book + Membership</a>
        <a class="btn btn-success" href="<?= seo_safe_output($waBookUrl) ?>" target="_blank" rel="noopener noreferrer" onclick="<?= seo_safe_output("trackWhatsAppClick('cms_ed_book_cta')") ?>">Buy on WhatsApp</a>
        <a class="btn btn-outline-secondary" href="<?= seo_safe_output($cmsEdShopUrl) ?>">Shop checkout</a>
    </div>
</section>
