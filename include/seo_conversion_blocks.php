<?php
/**
 * Reusable conversion UI for dynamic SEO pages (seo_dispatcher.php).
 * Does not alter title, meta, or canonical — content + layout only.
 */

require_once __DIR__ . '/seo_helpers.php';
require_once __DIR__ . '/lead_study_mode.php';

if (!defined('IRME_WHATSAPP_ADMISSION_URL')) {
    define('IRME_WHATSAPP_ADMISSION_URL', irme_admission_whatsapp_url('', '', ''));
}

/** Default location label for main course SEO pages (no state/city in URL). */
if (!defined('IRME_ATF_DEFAULT_PLACE_LABEL')) {
    define('IRME_ATF_DEFAULT_PLACE_LABEL', 'India');
}

if (!function_exists('seo_conv_base_href')) {
    function seo_conv_base_href(string $path): string
    {
        $base = function_exists('seo_base_path') ? seo_base_path() : '';
        $path = '/' . ltrim($path, '/');

        return rtrim($base, '/') . $path;
    }
}

if (!function_exists('seo_conv_get_labels')) {
    /**
     * @return array{course:string,state:string,city:?string,service_slug:string,state_slug:string}
     */
    function seo_conv_get_labels(array $seoData): array
    {
        $loc = trim((string) ($seoData['context']['location_slug'] ?? ''));
        $svc = trim((string) ($seoData['context']['service_slug'] ?? ''));
        $type = (string) ($seoData['type'] ?? '');
        $stateName = trim((string) ($seoData['raw']['state_name'] ?? $seoData['context']['state_name'] ?? ''));
        if ($stateName === '' && $loc !== '') {
            $stateName = ucwords(str_replace('-', ' ', $loc));
        }
        if ($stateName === '' && $type === 'service') {
            $stateName = IRME_ATF_DEFAULT_PLACE_LABEL;
        }
        $cityName = null;
        if ($type === 'city') {
            $cn = trim((string) ($seoData['context']['city_name'] ?? ''));
            $cityName = $cn !== '' ? $cn : null;
        }
        $courseDisp = '';
        if ($svc !== '') {
            if (!function_exists('seo_course_display_name')) {
                require_once __DIR__ . '/seo_render.php';
            }
            $courseDisp = seo_course_display_name((string) ($seoData['raw']['course_name'] ?? ''), $svc);
            if ($courseDisp === '') {
                $courseDisp = ucwords(str_replace('-', ' ', $svc));
            }
        }

        return [
            'course' => $courseDisp,
            'state' => $stateName,
            'city' => $cityName,
            'service_slug' => $svc,
            'state_slug' => $loc,
        ];
    }
}

if (!function_exists('seo_conv_should_render')) {
    function seo_conv_should_render(array $seoData): bool
    {
        $t = (string) ($seoData['type'] ?? '');
        if ($t === 'service') {
            return trim((string) ($seoData['context']['service_slug'] ?? '')) !== '';
        }
        if ($t === 'service_location') {
            return trim((string) ($seoData['context']['service_slug'] ?? '')) !== '';
        }
        if ($t === 'city') {
            return trim((string) ($seoData['context']['service_slug'] ?? '')) !== '';
        }

        return false;
    }
}

if (!function_exists('seo_atf_resolve_place')) {
    /**
     * Place name for the ATF heading: "… in [City/State]".
     */
    function seo_atf_resolve_place(array $seoData): string
    {
        $labels = seo_conv_get_labels($seoData);
        $t = (string) ($seoData['type'] ?? '');
        if ($t === 'city' && $labels['city'] !== null && trim((string) $labels['city']) !== '') {
            return trim((string) $labels['city']);
        }
        if (trim((string) ($labels['state'] ?? '')) !== '') {
            return trim((string) $labels['state']);
        }

        return IRME_ATF_DEFAULT_PLACE_LABEL;
    }
}

if (!function_exists('render_seo_atf_conversion_block')) {
    /**
     * Above-the-fold conversion strip: heading, bullets, button CTAs (no form).
     *
     * @param string|null $callback_href Anchor (#id) or URL for "Call Back". Default scrolls to lead form.
     */
    function render_seo_atf_conversion_block(string $course_name, string $place_label, ?string $callback_href = null, array $options = []): void
    {
        $course_name = trim($course_name);
        $place_label = trim($place_label);
        if ($place_label === '') {
            $place_label = IRME_ATF_DEFAULT_PLACE_LABEL;
        }
        $state_for_msg = trim((string) ($options['state_for_message'] ?? ''));
        $city_for_msg = trim((string) ($options['city_for_message'] ?? ''));
        if ($state_for_msg === '') {
            $state_for_msg = $place_label;
        }
        $wa_url = irme_admission_whatsapp_url($course_name, $state_for_msg, $city_for_msg);
        $enquiry = seo_conv_base_href((string) ($options['enquiry_href'] ?? '/enquiry.php'));
        $cb = $callback_href !== null && $callback_href !== '' ? $callback_href : '#irme-seo-callback';
        $show_enquiry = array_key_exists('show_apply_enquiry', $options) ? (bool) $options['show_apply_enquiry'] : true;

        if (!empty($options['buttons_only'])) {
            ?>
<section class="irme-atf-conv irme-atf-conv--buttons-only border rounded-3 p-3 p-md-4 mb-4" aria-label="Admission actions">
  <div class="irme-atf-conv-actions d-flex flex-wrap gap-2">
    <a class="btn btn-success irme-atf-btn" href="<?= seo_safe_output($wa_url) ?>" onclick="<?= seo_safe_output("trackWhatsAppClick('seo_atf')") ?>" target="_blank" rel="noopener noreferrer">WhatsApp</a>
    <a class="btn btn-primary irme-atf-btn" href="<?= seo_safe_output($cb) ?>">Call Back</a>
    <?php if ($show_enquiry) : ?>
    <a class="btn btn-outline-secondary irme-atf-btn" href="<?= seo_safe_output($enquiry) ?>">Enquiry</a>
    <?php endif; ?>
  </div>
</section>
            <?php
            return;
        }
        ?>
<section class="irme-atf-conv border rounded-3 p-3 p-md-4 mb-4" aria-labelledby="irme-atf-conv-heading">
  <h2 id="irme-atf-conv-heading" class="h5 mb-3">Get Admission Guidance for <?= seo_safe_output($course_name); ?> in <?= seo_safe_output($place_label); ?></h2>
  <ul class="irme-atf-conv-list mb-3 mb-md-4">
    <li>Eligibility &amp; Admission Process</li>
    <li>Fees &amp; Course Details</li>
    <li>Career Scope Guidance</li>
    <li>Documentation Support</li>
  </ul>
  <div class="irme-atf-conv-actions d-flex flex-wrap gap-2">
    <a class="btn btn-success irme-atf-btn" href="<?= seo_safe_output($wa_url) ?>" onclick="<?= seo_safe_output("trackWhatsAppClick('seo_atf')") ?>" target="_blank" rel="noopener noreferrer">WhatsApp</a>
    <a class="btn btn-primary irme-atf-btn" href="<?= seo_safe_output($cb) ?>">Call Back</a>
    <?php if ($show_enquiry) : ?>
    <a class="btn btn-outline-secondary irme-atf-btn" href="<?= seo_safe_output($enquiry) ?>">Enquiry</a>
    <?php endif; ?>
  </div>
</section>
        <?php
    }
}

if (!function_exists('render_irme_cta')) {
    /**
     * @param bool $show_lead_form If false, render compact CTA (no callback form) — use for bottom-of-page repeat.
     * @param string|null $wrapper_id Optional DOM id for the outer box (e.g. anchor target for ATF "Call Back").
     */
    function render_irme_cta(string $course_name, string $state_name, ?string $city_name = null, bool $show_lead_form = true, ?string $wrapper_id = null, array $lead_meta = []): void
    {
        $course_name = trim($course_name);
        $state_name = trim($state_name);
        $city_trim = $city_name !== null ? trim($city_name) : '';
        $wa_url = irme_admission_whatsapp_url($course_name, $state_name, $city_trim);
        $membership = seo_conv_base_href('/membership/apply.php');
        $enquiry = seo_conv_base_href('/enquiry.php');
        $leadAction = seo_conv_base_href('/lead-capture.php');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['lead_csrf_token'])) {
            $_SESSION['lead_csrf_token'] = bin2hex(random_bytes(32));
        }
        $leadCsrf = (string) $_SESSION['lead_csrf_token'];
        $page_url = (string) ($lead_meta['page_url'] ?? ($_SERVER['REQUEST_URI'] ?? ''));
        $leadSource = trim((string) ($lead_meta['source'] ?? 'seo_page'));
        $leadFormContext = trim((string) ($lead_meta['form_context'] ?? 'seo_inline_callback'));
        $leadCta = trim((string) ($lead_meta['cta'] ?? 'seo_callback_form'));
        if ($leadSource === '') {
            $leadSource = 'seo_page';
        }
        if ($leadFormContext === '') {
            $leadFormContext = 'seo_inline_callback';
        }
        if ($leadCta === '') {
            $leadCta = 'seo_callback_form';
        }
        $isMbbsAbroadCta = (strcasecmp($course_name, 'MBBS Abroad') === 0)
            || stripos($leadFormContext, 'mbbs_abroad') !== false;
        $box_id = trim((string) ($wrapper_id ?? ''));
        ?>
<div class="irme-cta-box border border-success border-2 rounded-3 p-4 my-4 bg-light"<?= $box_id !== '' ? ' id="' . seo_safe_output($box_id) . '"' : '' ?>>
  <h3 class="h5 mb-2">Get admission guidance for <?= seo_safe_output($course_name); ?><?php if ($city_trim !== '') : ?> in <?= seo_safe_output($city_trim); ?><?php endif; ?></h3>
  <p class="mb-3"><?= $isMbbsAbroadCta ? 'Speak directly with IRME counsellors for country comparison, university shortlisting, budget, eligibility and admission process guidance.' : 'Speak directly with IRME experts for eligibility, college selection, and the admission process.' ?></p>
  <div class="row g-2">
    <div class="col-12 col-md-auto">
      <a class="btn btn-success w-100" href="<?= seo_safe_output($wa_url) ?>" onclick="<?= seo_safe_output("trackWhatsAppClick('seo_page')") ?>" target="_blank" rel="noopener noreferrer">Chat on WhatsApp</a>
    </div>
    <?php if ($isMbbsAbroadCta) : ?>
    <div class="col-12 col-md-auto">
      <a class="btn btn-primary w-100" href="#irme-seo-callback" onclick="<?= seo_safe_output("trackCTA('mbbs_abroad_callback')") ?>">Request counselling</a>
    </div>
    <?php else : ?>
    <div class="col-12 col-md-auto">
      <a class="btn btn-primary w-100" href="<?= seo_safe_output($membership) ?>" onclick="<?= seo_safe_output("trackCTA('membership_click')") ?>">Apply for membership</a>
    </div>
    <?php endif; ?>
    <?php if (!$show_lead_form) : ?>
    <div class="col-12 col-md-auto">
      <a class="btn btn-outline-secondary w-100" href="<?= seo_safe_output($enquiry) ?>">Course enquiry</a>
    </div>
    <?php endif; ?>
  </div>
  <?php if ($show_lead_form) : ?>
  <h4 class="h6 mt-3 mb-2" style="margin-top:15px;"><span aria-hidden="true">📩</span> Get Direct Call Back</h4>
  <form class="irme-lead-form" method="post" action="<?= seo_safe_output($leadAction) ?>" style="margin-top:10px;" onsubmit="trackLeadForm();">
    <input type="hidden" name="lead_capture" value="1">
    <input type="hidden" name="csrf_token" value="<?= seo_safe_output($leadCsrf) ?>">
    <input type="hidden" name="source" value="<?= seo_safe_output($leadSource) ?>">
    <input type="hidden" name="course_name" value="<?= seo_safe_output($course_name) ?>">
    <input type="hidden" name="state_name" value="<?= seo_safe_output($state_name) ?>">
    <input type="hidden" name="city_name" value="<?= seo_safe_output($city_trim) ?>">
    <input type="hidden" name="page_url" value="<?= seo_safe_output($page_url) ?>">
    <input type="hidden" name="form_context" value="<?= seo_safe_output($leadFormContext) ?>">
    <input type="hidden" name="cta" value="<?= seo_safe_output($leadCta) ?>">
    <?php if ($isMbbsAbroadCta) : ?>
    <input type="hidden" name="study_mode" value="Online Classes">
    <?php endif; ?>
    <input type="hidden" name="utm_source" value="<?= seo_safe_output((string) ($_GET['utm_source'] ?? '')) ?>">
    <input type="hidden" name="utm_medium" value="<?= seo_safe_output((string) ($_GET['utm_medium'] ?? '')) ?>">
    <input type="hidden" name="utm_campaign" value="<?= seo_safe_output((string) ($_GET['utm_campaign'] ?? '')) ?>">
    <input type="hidden" name="utm_content" value="<?= seo_safe_output((string) ($_GET['utm_content'] ?? '')) ?>">
    <input type="hidden" name="utm_term" value="<?= seo_safe_output((string) ($_GET['utm_term'] ?? '')) ?>">
    <input type="hidden" name="generated_at" value="<?= (int) time() ?>">
    <input type="text" name="website" value="" style="display:none;" tabindex="-1" autocomplete="off" aria-hidden="true">
    <label class="visually-hidden" for="irme-lead-name">Your name</label>
    <input id="irme-lead-name" class="form-control mb-2" type="text" name="name" placeholder="Your Name" required maxlength="120" autocomplete="name" style="width:100%;padding:8px;">
    <label class="visually-hidden" for="irme-lead-mobile">Mobile number</label>
    <input id="irme-lead-mobile" class="form-control mb-2" type="tel" name="mobile" placeholder="Mobile Number" required inputmode="numeric" pattern="[0-9]{10}" maxlength="10" autocomplete="tel" style="width:100%;padding:8px;">
    <?php if (!$isMbbsAbroadCta) : ?>
        <?php
        render_lead_study_mode_field([
            'id' => 'irme-lead-study-mode',
            'name' => 'study_mode',
            'class' => 'form-control mb-2',
            'selected' => '',
        ]);
        ?>
    <?php endif; ?>
    <button class="btn btn-primary w-100" type="submit" style="padding:10px;">Get Free Guidance</button>
  </form>
  <?php else : ?>
  <p class="small text-muted mt-3 mb-0">Need a call back? Use the form at the top of this page, or open <a href="<?= seo_safe_output($enquiry) ?>">course enquiry</a>.</p>
  <?php endif; ?>
</div>
        <?php
    }
}

if (!function_exists('render_trust_block')) {
    function render_trust_block(string $course_slug = ''): void
    {
        $course_slug = strtolower(trim($course_slug));
        if ($course_slug === 'mbbs-abroad') {
            ?>
<section class="irme-trust-block mb-4" aria-labelledby="irme-trust-heading">
  <h2 id="irme-trust-heading" class="h4">Why choose IRME for MBBS Abroad admission guidance?</h2>
  <p class="mb-0">Trusted guidance for Indian students and parents planning MBBS Abroad admission through verified counselling, university shortlisting, document support, admission process guidance, visa-stage support coordination, and parent-friendly counselling.</p>
</section>
            <?php
            return;
        }
        ?>
<section class="irme-trust-block mb-4" aria-labelledby="irme-trust-heading">
  <h2 id="irme-trust-heading" class="h4">Why choose IRME for admission guidance?</h2>
  <ul class="mb-0">
    <li>Trusted guidance for paramedical and alternative medicine courses</li>
    <li>Real admission insights and updated eligibility support</li>
    <li>Career guidance and legal awareness support</li>
    <li>Continuous updates through IRME membership</li>
  </ul>
</section>
        <?php
    }
}

if (!function_exists('render_offer_block')) {
    function render_offer_block(array $seoData = []): void
    {
        $courseSlug = strtolower(trim((string) ($seoData['context']['service_slug'] ?? '')));
        if ($courseSlug === 'mbbs-abroad') {
            ?>
<style>
.irme-mbbs-parent-counselling{overflow:hidden;border:1px solid #bfdbfe;border-radius:8px;background:linear-gradient(135deg,#fff 0%,#f8fbff 58%,#eef7ff 100%);box-shadow:0 18px 45px rgba(15,23,42,.08);}
.irme-mbbs-parent-counselling .irme-mbbs-copy{padding:28px;}
.irme-mbbs-parent-counselling .irme-mbbs-photo-wrap{position:relative;min-height:100%;padding:18px 18px 18px 0;}
.irme-mbbs-parent-counselling .irme-mbbs-photo{width:100%;height:100%;min-height:280px;object-fit:cover;border-radius:8px;box-shadow:0 18px 38px rgba(15,23,42,.18);}
.irme-mbbs-parent-counselling .irme-mbbs-photo-badge{position:absolute;left:0;bottom:34px;background:#fff;border:1px solid #dbeafe;border-radius:8px;padding:10px 12px;box-shadow:0 12px 30px rgba(15,23,42,.16);font-weight:700;color:#0f172a;}
.irme-mbbs-parent-counselling .irme-mbbs-checks{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px 12px;padding:0;margin:18px 0;list-style:none;}
.irme-mbbs-parent-counselling .irme-mbbs-checks li{display:flex;gap:8px;align-items:flex-start;font-weight:600;color:#334155;}
.irme-mbbs-parent-counselling .irme-mbbs-checks i{color:#0b63b6;margin-top:3px;}
.irme-mbbs-parent-counselling .btn{border-radius:8px;font-weight:700;}
@media(max-width:991.98px){.irme-mbbs-parent-counselling .irme-mbbs-photo-wrap{padding:0 18px 22px}.irme-mbbs-parent-counselling .irme-mbbs-photo{min-height:220px}.irme-mbbs-parent-counselling .irme-mbbs-photo-badge{left:30px;bottom:36px}}
@media(max-width:575.98px){.irme-mbbs-parent-counselling .irme-mbbs-copy{padding:22px}.irme-mbbs-parent-counselling .irme-mbbs-checks{grid-template-columns:1fr}}
</style>
<div class="irme-offer-block irme-mbbs-parent-counselling my-4">
  <div class="row g-0 align-items-stretch">
    <div class="col-lg-7">
      <div class="irme-mbbs-copy">
        <h3 class="h3 mb-2">Plan MBBS Abroad with parent-friendly counselling</h3>
        <p class="mb-3 text-muted">Compare country options, university fit, budget range, eligibility, documents and admission timelines before making a decision.</p>
        <ul class="irme-mbbs-checks">
          <li><i class="fas fa-check-circle" aria-hidden="true"></i><span>Talk to an MBBS Abroad counsellor</span></li>
          <li><i class="fas fa-check-circle" aria-hidden="true"></i><span>Get university shortlisting help</span></li>
          <li><i class="fas fa-check-circle" aria-hidden="true"></i><span>Compare country, budget and eligibility</span></li>
          <li><i class="fas fa-check-circle" aria-hidden="true"></i><span>Request parent counselling</span></li>
        </ul>
        <div class="row g-2">
          <div class="col-12 col-md-6">
            <a class="btn btn-primary w-100" href="#irme-seo-callback">Request counselling</a>
          </div>
          <div class="col-12 col-md-6">
            <a class="btn btn-outline-primary w-100" href="<?= seo_safe_output(seo_conv_base_href('/mbbs-abroad/')) ?>">MBBS Abroad Guidance Overview</a>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="irme-mbbs-photo-wrap">
        <img class="irme-mbbs-photo" src="<?= seo_safe_output(seo_conv_base_href('/images/mbbs-abroad/parent-student-counselling.png')) ?>" alt="Parents and MBBS aspirant student attending admission counselling" loading="lazy" decoding="async">
        <div class="irme-mbbs-photo-badge"><i class="fas fa-user-graduate me-1" aria-hidden="true"></i> Parent + Student Guidance</div>
      </div>
    </div>
  </div>
</div>
            <?php
            return;
        }
        $shop = seo_conv_base_href('/shop/');
        $membership = seo_conv_base_href('/membership/apply.php');
        ?>
<div class="irme-offer-block border border-warning border-2 border-dashed rounded-3 p-4 my-4" style="background:#fff8e6;">
  <h3 class="h5">Special Opportunity for Community Medical Practitioners</h3>
  <p class="mb-3">Explore important resources and opportunities for guidance, reference, and professional identity through IRME.</p>
  <ul class="mb-3 small">
    <li>Buy IRME CMS ED Handbook for course-oriented study support</li>
    <li>Join All India Paramedical Council</li>
    <li>Become a verified member today and apply online now</li>
  </ul>
  <p class="small text-muted mb-3">Choose the option most relevant to your current need.</p>
  <div class="row g-2">
    <div class="col-12 col-md-6">
      <a class="btn btn-warning text-dark w-100" href="<?= seo_safe_output($shop) ?>" onclick="<?= seo_safe_output("trackCTA('shop_click')") ?>">Buy CMS ED Handbook</a>
    </div>
    <div class="col-12 col-md-6">
      <a class="btn btn-outline-dark w-100" href="<?= seo_safe_output($membership) ?>" onclick="<?= seo_safe_output("trackCTA('membership_click')") ?>">Apply for Membership</a>
    </div>
  </div>
</div>
        <?php
    }
}

if (!function_exists('render_social_proof')) {
    function render_social_proof(): void
    {
        ?>
<section class="irme-social-proof mb-4" aria-labelledby="irme-social-proof-heading">
  <h3 id="irme-social-proof-heading" class="h4">What Students Say</h3>
  <p class="mb-2">&ldquo;IRME guided me properly for admission and helped me choose the right course.&rdquo;</p>
  <p class="mb-0">&ldquo;Very supportive team and clear guidance throughout the admission process.&rdquo;</p>
</section>
        <?php
    }
}

if (!function_exists('render_urgency_block')) {
    function render_urgency_block(string $course_name, string $state_name): void
    {
        $course_name = trim($course_name);
        $state_name = trim($state_name);
        ?>
<p class="irme-urgency text-danger fw-bold mb-3" role="status">
  Limited seats for <?= seo_safe_output($course_name); ?> in <?= seo_safe_output($state_name); ?>. Apply early to secure admission.
</p>
        <?php
    }
}

if (!function_exists('render_seo_funnel_links')) {
    function render_seo_funnel_links(array $seoData): void
    {
        $courseSlug = strtolower(trim((string) ($seoData['context']['service_slug'] ?? '')));
        if ($courseSlug === 'mbbs-abroad') {
            $overview = seo_conv_base_href('/mbbs-abroad/');
            $callback = '#irme-seo-callback';
            $stateSlug = trim((string) ($seoData['context']['location_slug'] ?? 'uttar-pradesh'));
            $stateUrl = $stateSlug !== ''
                ? seo_conv_base_href('/' . $stateSlug . '/mbbs-abroad-admission')
                : seo_conv_base_href('/uttar-pradesh/mbbs-abroad-admission');
            ?>
<style>
.irme-mbbs-guidance-links{border:1px solid #dbe7f3;border-radius:8px;padding:20px;margin-bottom:26px;background:#fff;box-shadow:0 10px 30px rgba(15,23,42,.05);}
.irme-mbbs-guidance-links h2{font-size:1.25rem;font-weight:800;margin:0 0 14px;color:#0f172a;}
.irme-mbbs-guidance-links .irme-guidance-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:12px;}
.irme-mbbs-guidance-links .irme-guidance-card{display:flex;align-items:center;gap:12px;padding:14px;border:1px solid #e2e8f0;border-radius:8px;text-decoration:none;color:#0f172a;background:linear-gradient(180deg,#fff,#f8fbff);transition:transform .16s ease,box-shadow .16s ease,border-color .16s ease;}
.irme-mbbs-guidance-links .irme-guidance-card:hover{transform:translateY(-2px);border-color:#0b63b6;box-shadow:0 12px 26px rgba(15,23,42,.10);color:#0b63b6;text-decoration:none;}
.irme-mbbs-guidance-links .irme-guidance-icon{width:38px;height:38px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;background:#eaf4ff;color:#0b63b6;flex:0 0 38px;}
.irme-mbbs-guidance-links .irme-guidance-title{font-weight:700;line-height:1.25;}
.irme-mbbs-guidance-links .irme-guidance-note{display:block;margin-top:2px;font-size:.76rem;color:#64748b;font-weight:500;}
</style>
<nav class="irme-funnel-links irme-mbbs-guidance-links" aria-label="MBBS Abroad guidance links">
  <h2>MBBS Abroad guidance links</h2>
  <div class="irme-guidance-grid">
    <a class="irme-guidance-card" href="<?= seo_safe_output($overview) ?>"><span class="irme-guidance-icon"><i class="fas fa-globe-asia" aria-hidden="true"></i></span><span><span class="irme-guidance-title">MBBS Abroad Guidance Overview</span><span class="irme-guidance-note">Complete planning hub</span></span></a>
    <a class="irme-guidance-card" href="<?= seo_safe_output($overview) ?>#destinations"><span class="irme-guidance-icon"><i class="fas fa-university" aria-hidden="true"></i></span><span><span class="irme-guidance-title">Compare Countries &amp; Universities</span><span class="irme-guidance-note">Shortlist better options</span></span></a>
    <a class="irme-guidance-card" href="<?= seo_safe_output($callback) ?>"><span class="irme-guidance-icon"><i class="fas fa-headset" aria-hidden="true"></i></span><span><span class="irme-guidance-title">Talk to an MBBS Abroad Counsellor</span><span class="irme-guidance-note">Parent-friendly callback</span></span></a>
    <a class="irme-guidance-card" href="<?= seo_safe_output($stateUrl) ?>"><span class="irme-guidance-icon"><i class="fas fa-location-dot" aria-hidden="true"></i></span><span><span class="irme-guidance-title">MBBS Abroad in Uttar Pradesh</span><span class="irme-guidance-note">State guidance page</span></span></a>
  </div>
</nav>
            <?php
            return;
        }
        $membership = seo_conv_base_href('/membership.php');
        $shop = seo_conv_base_href('/shop/');
        $courses = seo_conv_base_href('/courses.php');

        ?>
<nav class="irme-funnel-links border rounded-3 p-3 mb-4 bg-white" aria-label="IRME programs and resources">
  <h2 class="h6 mb-2">Explore more</h2>
  <ul class="mb-0">
    <li><a href="<?= seo_safe_output($membership) ?>">IRME council membership</a></li>
    <li><a href="<?= seo_safe_output($shop) ?>">Shop — CMS ED book and resources</a></li>
    <li><a href="<?= seo_safe_output($courses) ?>">All courses</a></li>
  </ul>
</nav>
        <?php
    }
}

if (!function_exists('render_seo_conversion_styles')) {
    /**
     * Scoped CSS once per page (mobile-first buttons).
     */
    function render_seo_conversion_styles(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        ?>
<style>
.irme-cta-box .btn { min-height: 44px; }
.irme-atf-conv {
  background: #f8f9fa;
  border-color: rgba(0,0,0,0.08) !important;
}
.irme-atf-conv-list {
  margin: 0;
  padding-left: 1.25rem;
}
.irme-atf-conv-list li { margin-bottom: 0.35rem; }
.irme-atf-btn {
  min-height: 44px;
  min-width: 7.5rem;
  font-weight: 600;
}
@media (max-width: 576px) {
  .irme-cta-box .btn,
  .irme-offer-block .btn,
  .irme-atf-conv-actions .irme-atf-btn { width: 100%; }
}
.irme-wa-float {
  position: fixed;
  bottom: 5.5rem;
  right: 1.25rem;
  z-index: 1040;
  background: #25D366;
  color: #fff !important;
  padding: 0.65rem 1rem;
  border-radius: 999px;
  text-decoration: none;
  font-weight: 600;
  box-shadow: 0 4px 12px rgba(0,0,0,.15);
}
.irme-wa-float:focus { outline: 2px solid #128C7E; outline-offset: 2px; }
.sticky-cta {
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  width: 100%;
  background: #28a745;
  color: #fff;
  text-align: center;
  padding: 12px;
  z-index: 999;
  box-shadow: 0 -2px 10px rgba(0,0,0,.12);
}
.sticky-cta a { display: block; }
@media (max-width: 767.98px) {
  .seo-landing-main.seo-sticky-mobile { padding-bottom: 4.25rem; }
}
</style>
        <?php
    }
}

if (!function_exists('render_seo_whatsapp_float')) {
    function render_seo_whatsapp_float(): void
    {
        $wa = IRME_WHATSAPP_ADMISSION_URL;
        ?>
<a class="irme-wa-float" href="<?= seo_safe_output($wa) ?>" onclick="<?= seo_safe_output("trackWhatsAppClick('seo_page')") ?>" target="_blank" rel="noopener noreferrer" title="Chat on WhatsApp">Chat</a>
        <?php
    }
}

if (!function_exists('render_seo_sticky_mobile_cta')) {
    function render_seo_sticky_mobile_cta(?string $waUrlOverride = null, ?string $labelOverride = null): void
    {
        $wa = $waUrlOverride ?? irme_admission_whatsapp_url('', '', '');
        $label = $labelOverride ?? 'Get Admission Help on WhatsApp';
        ?>
<div class="sticky-cta d-md-none" role="region" aria-label="Quick WhatsApp contact">
  <a href="<?= seo_safe_output($wa) ?>" onclick="<?= seo_safe_output("trackWhatsAppClick('sticky_cta')") ?>" style="color:#fff;text-decoration:none;">
    <span aria-hidden="true">📞</span> <?= seo_safe_output($label) ?>
  </a>
</div>
        <?php
    }
}
