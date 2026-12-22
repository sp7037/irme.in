<?php
// footer.php - Optimized Mobile-Responsive Footer Component
require_once __DIR__ . '/irme_icons.php';
require_once __DIR__ . '/irme_contact.php';
if (!isset($BASE_URL)) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $BASE_URL = (stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false) ? '/irme.in' : '';
}
?>
<footer id="footer-part" class="site-footer">
    <div class="footer-brandbar">
        <div class="container footer-brandbar-inner">
            <div class="footer-brand-copy">
                <img src="<?= htmlspecialchars($BASE_URL . '/images/Irme_New_Logo.png', ENT_QUOTES, 'UTF-8') ?>" alt="IRME Institute" title="Institute of Rural Medical Education" width="1254" height="1254" loading="lazy" decoding="async">
                <div>
                    <strong>Institute of Rural Medical Education</strong>
                    <span>Primary Health Care | Skill-Based Training | Telemedicine</span>
                </div>
            </div>
            <div class="footer-brand-actions">
                <a class="footer-brand-btn footer-brand-btn-gold" href="<?= htmlspecialchars($BASE_URL . '/enquiry.php', ENT_QUOTES, 'UTF-8') ?>">Course Enquiry</a>
                <a class="footer-brand-btn footer-brand-btn-wa" href="<?= htmlspecialchars(irme_whatsapp_counselling_url(), ENT_QUOTES, 'UTF-8') ?>" onclick="typeof trackWhatsAppClick === 'function' && trackWhatsAppClick('footer_whatsapp')">WhatsApp Counselling</a>
            </div>
        </div>
    </div>
    <div class="footer-top pt-40 pb-70">
        <div class="container">
            <div class="row">
                <!-- Important Links -->
                <div class="col-lg-4 col-md-6 col-12">
                    <div class="footer-important-links mt-40">
                        <div class="footer-title pb-25">
                            <h6>Important Links</h6>
                        </div>
                        <ul>
                            <li><a href="https://www.mca.gov.in/" target="_blank" rel="noopener">
                                <?= irme_chevron_right() ?> Ministry of Corporate Affairs
                            </a></li>
                            <li><a href="https://telemedicine.irme.in/" target="_blank" rel="noopener">
                                <?= irme_chevron_right() ?> IRME Telemedicine Portal
                            </a></li>
                            <li><a href="https://mbbs.irme.in/" target="_blank" rel="noopener">
                                <?= irme_chevron_right() ?> IRME MBBS Abroad Portal
                            </a></li>
                            <li><a href="https://www.ayush.gov.in/" target="_blank" rel="noopener">
                                <?= irme_chevron_right() ?> Ministry of AYUSH
                            </a></li>
                            <li><a href="https://www.nhp.gov.in/" target="_blank" rel="noopener">
                                <?= irme_chevron_right() ?> National Health Portal of India
                            </a></li>
                            <li><a href="https://www.irma.org.in/" target="_blank" rel="noopener">
                                <?= irme_chevron_right() ?> Institute of Rural Management (IRMA)
                            </a></li>
                            <li><a href="https://main.mohfw.gov.in/" target="_blank" rel="noopener">
                                <?= irme_chevron_right() ?> Ministry of Health and Family Welfare
                            </a></li>
                            <li><a href="https://www.nmc.org.in/" target="_blank" rel="noopener">
                                <?= irme_chevron_right() ?> National Medical Commission (Former MCI)
                            </a></li>
                        </ul>
                    </div>
                </div>
                
                <!-- Sitemap -->
                <div class="col-lg-3 col-md-6 col-sm-6 col-12">
                    <div class="footer-link mt-40">
                        <div class="footer-title pb-25">
                            <h6>Sitemap</h6>
                        </div>
                        <ul>
                            <li><a href="<?= $BASE_URL ?>/index.php"><?= irme_chevron_right() ?> Home</a></li>
                            <li><a href="<?= $BASE_URL ?>/about.php"><?= irme_chevron_right() ?> About Us</a></li>
                            <li><a href="<?= $BASE_URL ?>/courses.php"><?= irme_chevron_right() ?> Courses</a></li>
                            <li><a href="<?= $BASE_URL ?>/mbbs-abroad/"><?= irme_chevron_right() ?> MBBS Abroad Guidance</a></li>
                            <li><a href="<?= $BASE_URL ?>/news-and-gallery.php"><?= irme_chevron_right() ?> News & Gallery</a></li>
                            <li><a href="<?= $BASE_URL ?>/reviews.php"><?= irme_chevron_right() ?> Reviews</a></li>
                            <li><a href="<?= $BASE_URL ?>/enquiry.php"><?= irme_chevron_right() ?> Course Enquiry</a></li>
                            <li><a href="<?= $BASE_URL ?>/cms-ed-book"><?= irme_chevron_right() ?> Best CMS ED Book</a></li>
                            <li><a href="<?= $BASE_URL ?>/cms-ed-book"><?= irme_chevron_right() ?> CMS ED Study Material</a></li>
                            <li><a href="<?= $BASE_URL ?>/shop"><?= irme_chevron_right() ?> Shop / Checkout</a></li>
                            <li><a href="<?= $BASE_URL ?>/membership.php"><?= irme_chevron_right() ?> Council membership</a></li>
                            <li><a href="<?= $BASE_URL ?>/contact.php"><?= irme_chevron_right() ?> Contact</a></li>
                        </ul>
                    </div>
                </div>
                
                <!-- Courses -->
                <div class="col-lg-2 col-md-6 col-sm-6 col-12">
                    <div class="footer-link mt-40">
                        <div class="footer-title pb-25">
                            <h6>Our Courses</h6>
                        </div>
                        <ul class="course-links">
                            <li><a href="<?= $BASE_URL ?>/cms_ed.php"><?= irme_chevron_right() ?> CMS ED</a></li>
                            <li><a href="<?= $BASE_URL ?>/dnys.php"><?= irme_chevron_right() ?> DNYS</a></li>
                            <li><a href="<?= $BASE_URL ?>/first-aid.php"><?= irme_chevron_right() ?> First Aid</a></li>
                            <li><a href="<?= $BASE_URL ?>/cupping_therapy.php"><?= irme_chevron_right() ?> Cupping Therapy</a></li>
                            <li><a href="<?= $BASE_URL ?>/bnys.php"><?= irme_chevron_right() ?> BNYS</a></li>
                            <li><a href="<?= $BASE_URL ?>/bpt.php"><?= irme_chevron_right() ?> BPT</a></li>
                            <li><a href="<?= $BASE_URL ?>/bems.php"><?= irme_chevron_right() ?> BEMS</a></li>
                            <li><a href="<?= $BASE_URL ?>/bams.php"><?= irme_chevron_right() ?> BAMS</a></li>
                            <li><a href="<?= $BASE_URL ?>/telemedicine.php"><?= irme_chevron_right() ?> Telemedicine</a></li>
                            <li><a href="<?= $BASE_URL ?>/mbbs-abroad/"><?= irme_chevron_right() ?> MBBS Abroad</a></li>
                            <li><a href="<?= $BASE_URL ?>/cms-ed-book"><?= irme_chevron_right() ?> CMS ED Study Material</a></li>
                            <li><a href="<?= $BASE_URL ?>/shop"><?= irme_chevron_right() ?> Shop</a></li>
                        </ul>
                    </div>
                </div>
                
                <!-- Support -->
                <div class="col-lg-3 col-md-6 col-12">
                    <div class="footer-link support mt-40">
                        <div class="footer-title pb-25">
                            <h6>Support</h6>
                        </div>
                        <ul>
                            <li><a href="<?= $BASE_URL ?>/knowledgebase.php"><?= irme_chevron_right() ?> Knowledge Base</a></li>
                            <li><a href="<?= $BASE_URL ?>/verify_student.php"><?= irme_chevron_right() ?> Verify Certificate</a></li>
                            <li><a href="<?= $BASE_URL ?>/Privacy_Policy.html"><?= irme_chevron_right() ?> Privacy Policy</a></li>
                            <li><a href="<?= $BASE_URL ?>/terms_conditions.html"><?= irme_chevron_right() ?> Terms & Conditions</a></li>
                            <li><a href="<?= $BASE_URL ?>/refund_policy.html"><?= irme_chevron_right() ?> Refund & Cancellation</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Footer Bottom -->
    <div class="footer-copyright pt-10 pb-25">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8 col-12 text-center text-md-start">
                    <div class="copyright pt-15">
                        <p>© <a target="_blank" href="https://www.irme.in" rel="noopener">IRME Institute</a> | All rights reserved.</p>
                    </div>
                </div>
                <div class="col-md-4 col-12 text-center text-md-end">
                    <div class="social-links pt-15">
                        <a href="<?= htmlspecialchars($BASE_URL ?? '', ENT_QUOTES, 'UTF-8') ?>/contact.php" class="social-link facebook" aria-label="Contact IRME">
                            <?= irme_icon_facebook() ?>
                        </a>
                        <a href="<?= htmlspecialchars($BASE_URL ?? '', ENT_QUOTES, 'UTF-8') ?>/contact.php" class="social-link instagram" aria-label="Contact IRME">
                            <?= irme_icon_instagram() ?>
                        </a>
                        <a href="<?= htmlspecialchars($BASE_URL ?? '', ENT_QUOTES, 'UTF-8') ?>/contact.php" class="social-link youtube" aria-label="Contact IRME">
                            <?= irme_icon_youtube() ?>
                        </a>
                        <a href="<?= htmlspecialchars($BASE_URL ?? '', ENT_QUOTES, 'UTF-8') ?>/contact.php" class="social-link twitter" aria-label="Contact IRME">
                            <?= irme_icon_twitter() ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>

<?php
require_once __DIR__ . '/mbbs_abroad_popup.php';

if (!empty($seo_show_whatsapp_float)) {
    require_once __DIR__ . '/seo_conversion_blocks.php';
    render_seo_whatsapp_float();
}
?>
