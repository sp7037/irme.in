<?php
// footer.php - Optimized Mobile-Responsive Footer Component
if (!isset($BASE_URL)) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $BASE_URL = (stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false) ? '/irme.in' : '';
}
?>
<footer id="footer-part" class="site-footer">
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
                                <i class="fa fa-angle-right" aria-hidden="true"></i> Ministry of Corporate Affairs
                            </a></li>
                            <li><a href="https://www.who.int/" target="_blank" rel="noopener">
                                <i class="fa fa-angle-right" aria-hidden="true"></i> World Health Organization (W.H.O.)
                            </a></li>
                            <li><a href="https://www.ayush.gov.in/" target="_blank" rel="noopener">
                                <i class="fa fa-angle-right" aria-hidden="true"></i> Ministry of AYUSH
                            </a></li>
                            <li><a href="https://www.nhp.gov.in/" target="_blank" rel="noopener">
                                <i class="fa fa-angle-right" aria-hidden="true"></i> National Health Portal of India
                            </a></li>
                            <li><a href="https://www.irma.org.in/" target="_blank" rel="noopener">
                                <i class="fa fa-angle-right" aria-hidden="true"></i> Institute of Rural Management (IRMA)
                            </a></li>
                            <li><a href="https://main.mohfw.gov.in/" target="_blank" rel="noopener">
                                <i class="fa fa-angle-right" aria-hidden="true"></i> Ministry of Health and Family Welfare
                            </a></li>
                            <li><a href="https://www.nmc.org.in/" target="_blank" rel="noopener">
                                <i class="fa fa-angle-right" aria-hidden="true"></i> National Medical Commission (Former MCI)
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
                            <li><a href="<?= $BASE_URL ?>/index.php"><i class="fa fa-angle-right" aria-hidden="true"></i> Home</a></li>
                            <li><a href="<?= $BASE_URL ?>/about.php"><i class="fa fa-angle-right" aria-hidden="true"></i> About Us</a></li>
                            <li><a href="<?= $BASE_URL ?>/courses.php"><i class="fa fa-angle-right" aria-hidden="true"></i> Courses</a></li>
                            <li><a href="<?= $BASE_URL ?>/news-and-gallery.php"><i class="fa fa-angle-right" aria-hidden="true"></i> News & Gallery</a></li>
                            <li><a href="<?= $BASE_URL ?>/reviews.php"><i class="fa fa-angle-right" aria-hidden="true"></i> Reviews</a></li>
                            <li><a href="<?= $BASE_URL ?>/enquiry.php"><i class="fa fa-angle-right" aria-hidden="true"></i> Apply Now</a></li>
                            <li><a href="<?= $BASE_URL ?>/shop"><i class="fa fa-angle-right" aria-hidden="true"></i> Buy CMS ED Book</a></li>
                            <li><a href="<?= $BASE_URL ?>/membership.php"><i class="fa fa-angle-right" aria-hidden="true"></i> Council membership</a></li>
                            <li><a href="<?= $BASE_URL ?>/contact.php"><i class="fa fa-angle-right" aria-hidden="true"></i> Contact</a></li>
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
                            <li><a href="<?= $BASE_URL ?>/cms_ed.php"><i class="fa fa-angle-right" aria-hidden="true"></i> CMS ED</a></li>
                            <li><a href="<?= $BASE_URL ?>/dnys.php"><i class="fa fa-angle-right" aria-hidden="true"></i> DNYS</a></li>
                            <li><a href="<?= $BASE_URL ?>/first-aid.php"><i class="fa fa-angle-right" aria-hidden="true"></i> First Aid</a></li>
                            <li><a href="<?= $BASE_URL ?>/cupping_therapy.php"><i class="fa fa-angle-right" aria-hidden="true"></i> Cupping Therapy</a></li>
                            <li><a href="<?= $BASE_URL ?>/bnys.php"><i class="fa fa-angle-right" aria-hidden="true"></i> BNYS</a></li>
                            <li><a href="<?= $BASE_URL ?>/bpt.php"><i class="fa fa-angle-right" aria-hidden="true"></i> BPT</a></li>
                            <li><a href="<?= $BASE_URL ?>/bems.php"><i class="fa fa-angle-right" aria-hidden="true"></i> BEMS</a></li>
                            <li><a href="<?= $BASE_URL ?>/bams.php"><i class="fa fa-angle-right" aria-hidden="true"></i> BAMS</a></li>
                            <li><a href="<?= $BASE_URL ?>/telemedicine.php"><i class="fa fa-angle-right" aria-hidden="true"></i> Telemedicine</a></li>
                            <li><a href="<?= $BASE_URL ?>/shop"><i class="fa fa-angle-right" aria-hidden="true"></i> Buy CMS ED Book</a></li>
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
                            <li><a href="<?= $BASE_URL ?>/knowledgebase.php"><i class="fa fa-angle-right" aria-hidden="true"></i> Knowledge Base</a></li>
                            <li><a href="<?= $BASE_URL ?>/verify_student.php"><i class="fa fa-angle-right" aria-hidden="true"></i> Verify Certificate</a></li>
                            <li><a href="<?= $BASE_URL ?>/Privacy_Policy.html"><i class="fa fa-angle-right" aria-hidden="true"></i> Privacy Policy</a></li>
                            <li><a href="<?= $BASE_URL ?>/terms_conditions.html"><i class="fa fa-angle-right" aria-hidden="true"></i> Terms & Conditions</a></li>
                            <li><a href="<?= $BASE_URL ?>/refund_policy.html"><i class="fa fa-angle-right" aria-hidden="true"></i> Refund & Cancellation</a></li>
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
                        <a href="#" class="social-link facebook" aria-label="Facebook" rel="noopener">
                            <i class="fab fa-facebook-f" aria-hidden="true"></i>
                        </a>
                        <a href="#" class="social-link instagram" aria-label="Instagram" rel="noopener">
                            <i class="fab fa-instagram" aria-hidden="true"></i>
                        </a>
                        <a href="#" class="social-link youtube" aria-label="YouTube" rel="noopener">
                            <i class="fab fa-youtube" aria-hidden="true"></i>
                        </a>
                        <a href="#" class="social-link twitter" aria-label="Twitter" rel="noopener">
                            <i class="fab fa-twitter" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>

<!-- Optimized Footer Styles - Critical Only -->
<style>
/* Footer Base Styles - Optimized */
#footer-part {
    background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
    color: #ffffff;
    margin-top: 4rem;
    contain: layout style;
}

.footer-top {
    padding: 3rem 0 4rem 0;
}

.footer-title h6 {
    color: #ffffff;
    font-size: 1.2rem;
    font-weight: 700;
    margin-bottom: 1.5rem;
    position: relative;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.footer-title h6::after {
    content: '';
    position: absolute;
    bottom: -8px;
    left: 0;
    width: 50px;
    height: 3px;
    background: #ffd700;
    border-radius: 2px;
}

/* Footer Links - Optimized */
.footer-link ul,
.footer-important-links ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.footer-link ul li,
.footer-important-links ul li {
    margin-bottom: 12px;
    transition: transform 0.2s ease;
}

.footer-link ul li a,
.footer-important-links ul li a {
    color: rgba(255, 255, 255, 0.8);
    text-decoration: none;
    display: flex;
    align-items: center;
    padding: 8px 0;
    transition: color 0.2s ease;
    font-size: 0.95rem;
    line-height: 1.5;
    will-change: color;
}

.footer-link ul li a:hover,
.footer-important-links ul li a:hover {
    color: #ffd700;
    text-decoration: none;
}

.footer-link ul li a i,
.footer-important-links ul li a i {
    margin-right: 10px;
    color: #ffd700;
    font-size: 12px;
    width: 15px;
    text-align: center;
}

/* Footer Copyright */
.footer-copyright {
    background: rgba(0, 0, 0, 0.2);
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    padding: 1.5rem 0;
}

.copyright p {
    margin: 0;
    color: rgba(255, 255, 255, 0.8);
    font-size: 0.9rem;
}

.copyright a {
    color: #ffd700;
    text-decoration: none;
    font-weight: 600;
}

/* Social Links - Optimized */
.social-links {
    display: flex;
    gap: 15px;
    justify-content: center;
    align-items: center;
}

.social-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    background: rgba(255, 255, 255, 0.1);
    color: #ffffff;
    text-decoration: none;
    border-radius: 50%;
    transition: transform 0.2s ease;
    will-change: transform;
}

.social-link:hover {
    transform: scale(1.1);
    text-decoration: none;
}

.social-link.facebook:hover { background: #1877f2; color: #ffffff; }
.social-link.instagram:hover { background: #e4405f; color: #ffffff; }
.social-link.youtube:hover { background: #ff0000; color: #ffffff; }
.social-link.twitter:hover { background: #1da1f2; color: #ffffff; }

/* Mobile Responsive - Critical Only */
@media (max-width: 768px) {
    .footer-top { padding: 2rem 0 3rem 0; }
    .footer-title h6 { font-size: 1.1rem; text-align: center; }
    .footer-title h6::after { left: 50%; transform: translateX(-50%); }
    .footer-link ul, .footer-important-links ul { text-align: center; }
    .footer-link ul li a, .footer-important-links ul li a { justify-content: center; font-size: 0.9rem; }
    .social-links { justify-content: center; }
}

/* Performance optimizations */
@media (prefers-reduced-motion: reduce) {
    .footer-link ul li a,
    .footer-important-links ul li a,
    .social-link {
        transition: none;
    }
}
</style>