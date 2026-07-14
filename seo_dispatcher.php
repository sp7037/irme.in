<?php
require_once __DIR__ . '/include/seo_router.php';

if (isset($_GET['seo_seed']) && $_GET['seo_seed'] === '1') {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
    if ($isLocal) {
        $seedResult = seo_seed_minimum_test_data();
        seo_debug_log('seed_result', $seedResult);
    } else {
        seo_debug_log('seed_result', 'Skipped: only allowed on local');
    }
}

$seoData = seo_resolve_request($_SERVER['REQUEST_URI'] ?? '/');
if (!$seoData) {
    seo_404('This SEO page is not published or does not exist.');
}

$seoData = seo_finalize_seo_view($seoData);

if (($seoData['type'] ?? '') === 'city') {
    $seoDbgCitySlug = trim((string) ($_GET['city'] ?? ($seoData['context']['city_slug'] ?? '')));
    error_log('SEO DEBUG: city=' . $seoDbgCitySlug . ' robots=' . (string) ($seoData['robots'] ?? ''));
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/include/seo_conversion_blocks.php';
$seoConvLabels = seo_conv_get_labels($seoData);
$seoShowConversion = seo_conv_should_render($seoData);
$seoServiceSlug = trim((string) ($seoConvLabels['service_slug'] ?? ''));
$seo_show_whatsapp_float = $seoShowConversion;
if ($seoShowConversion && empty($_SESSION['lead_csrf_token'])) {
    $_SESSION['lead_csrf_token'] = bin2hex(random_bytes(32));
}

$citySeoContext = null;
if (($seoData['type'] ?? '') === 'city') {
    $citySeoContext = [
        'city_name' => (string) ($seoData['context']['city_name'] ?? ''),
        'city_slug' => (string) ($seoData['context']['city_slug'] ?? ''),
        'state_name' => (string) ($seoData['context']['state_name'] ?? ($seoData['raw']['state_name'] ?? '')),
        'state_slug' => (string) ($seoData['context']['state_slug'] ?? ($seoData['context']['location_slug'] ?? '')),
    ];
}

seo_debug_log('detected_page_type', (string) ($seoData['detected_page_type'] ?? seo_route_page_type((string) ($seoData['type'] ?? ''))));
seo_debug_log('source_table', (string) ($seoData['context']['source_table'] ?? 'unknown'));
seo_debug_log('source_id', (string) ($seoData['context']['source_id'] ?? ''));
seo_debug_log('canonical_before_normalization', (string) ($seoData['canonical_before_normalization'] ?? ''));
seo_debug_log('canonical_after_normalization', (string) ($seoData['canonical'] ?? ''));
seo_debug_log('city_specific_seo', (string) (!empty($seoData['city_specific_seo']) || !empty($seoData['context']['city_specific_seo']) ? 'yes' : 'no'));
seo_debug_log('city_fallback_risk', (string) (!empty($seoData['city_fallback_risk']) || !empty($seoData['context']['city_fallback_risk']) ? 'yes' : 'no'));
seo_debug_log('robots_decision_reason', (string) ($seoData['robots_decision_reason'] ?? $seoData['context']['robots_decision_reason'] ?? 'default'));

$pageTitle = $seoData['title'];
$pageDescription = $seoData['meta_description'];
$pageKeywords = $seoData['meta_keywords'];
$canonicalUrl = $seoData['canonical'];
$pageImage = $seoData['image'];
if (trim((string) $pageImage) === '' && in_array(($seoData['type'] ?? ''), ['service_location', 'city'], true)) {
    $slug = trim((string) ($seoData['context']['service_slug'] ?? ''));
    if ($slug !== '') {
        $courseRow = seo_get_service_by_slug($slug);
        if ($courseRow) {
            $fromCourse = trim((string) ($courseRow['default_og_image'] ?? $courseRow['og_image'] ?? ''));
            if ($fromCourse !== '') {
                $pageImage = $fromCourse;
                $seoData['image'] = $fromCourse;
            }
        }
    }
}
$metaRobots = $seoData['robots'];

$breadcrumbs = seo_build_breadcrumbs($seoData);
$extraHeadTags = [];
$extraHeadTags[] = seo_render_schema($seoData);
$extraHeadTags[] = seo_render_breadcrumb_schema($breadcrumbs);
$extraHeadTags[] = seo_render_faq_schema($seoData['faqs'] ?? []);

if ($seoShowConversion) {
    ob_start();
    render_seo_conversion_styles();
    $extraHeadTags[] = ob_get_clean();
}
$extraHeadTags = implode("\n", array_filter($extraHeadTags));

$topCities = [];
if (($seoData['type'] ?? '') === 'location') {
    $stateId = (int) ($seoData['raw']['id'] ?? 0);
    if ($stateId > 0) {
        $topCities = seo_fetch_top_cities_by_state_id($stateId, 5);
    }
}

include __DIR__ . '/include/head.php';
include __DIR__ . '/include/header.php';
?>

<main class="py-4 seo-landing-main<?= !empty($seo_show_whatsapp_float) ? ' seo-sticky-mobile' : '' ?>">
    <div class="container">
        <?php if (!empty($_SESSION['lead_capture_flash'])) : ?>
            <?php
            $flash = $_SESSION['lead_capture_flash'];
            unset($_SESSION['lead_capture_flash']);
            $flashKind = (string) ($flash['type'] ?? '');
            $flashType = $flashKind === 'error' ? 'danger' : 'success';
            $isDuplicate = $flashKind === 'duplicate';
            $flashRich = !empty($flash['rich']) && (($flashType === 'success') || $isDuplicate);
            $flashWa = (string) ($flash['wa_url'] ?? '');
            $flashMsg = (string) ($flash['msg'] ?? '');
            ?>
            <?php if ($flashRich && $flashWa !== '') : ?>
                <div class="alert alert-success mb-3 border border-success shadow-sm" role="status">
                    <?php if ($isDuplicate && $flashMsg !== '') : ?>
                        <p class="mb-3"><?= seo_safe_output($flashMsg) ?></p>
                    <?php else : ?>
                        <p class="mb-2 fw-semibold">Thank you. Your request has been received.</p>
                        <p class="mb-2">Our team will contact you shortly.</p>
                        <p class="mb-3">For faster response, you may also WhatsApp us now.</p>
                    <?php endif; ?>
                    <a class="btn btn-success" href="<?= seo_safe_output($flashWa) ?>"
                       onclick="<?= seo_safe_output("trackWhatsAppClick('seo_page')") ?>"
                       target="_blank" rel="noopener noreferrer">Chat on WhatsApp</a>
                </div>
            <?php else : ?>
                <div class="alert alert-<?= $flashType ?> mb-3" role="alert">
                    <?= seo_safe_output($flashMsg !== '' ? $flashMsg : 'Thank you — we will call you shortly.') ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <?php foreach ($breadcrumbs as $i => $crumb): ?>
                    <?php $isLast = $i === count($breadcrumbs) - 1; ?>
                    <li class="breadcrumb-item<?= $isLast ? ' active' : '' ?>"<?= $isLast ? ' aria-current="page"' : '' ?>>
                        <?php if ($isLast): ?>
                            <?= seo_safe_output($crumb['name']) ?>
                        <?php else: ?>
                            <a href="<?= seo_safe_output($crumb['url']) ?>"><?= seo_safe_output($crumb['name']) ?></a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </nav>

        <?php
        $isCityCourse = (($seoData['type'] ?? '') === 'city' && ($seoConvLabels['service_slug'] ?? '') !== '');
        ?>

        <section class="mb-4">
            <h1 class="mb-3"><?= seo_safe_output($seoData['h1']) ?></h1>
            <?php if ($seoShowConversion && trim((string) ($seoConvLabels['course'] ?? '')) !== '') : ?>
                <?php
                $atfOpts = [];
                if ($isCityCourse) {
                    $atfOpts['state_for_message'] = (string) ($seoConvLabels['state'] ?? '');
                    $cn = $seoConvLabels['city'] ?? null;
                    $atfOpts['city_for_message'] = ($cn !== null && trim((string) $cn) !== '') ? trim((string) $cn) : '';
                }
                render_seo_atf_conversion_block(
                    (string) $seoConvLabels['course'],
                    seo_atf_resolve_place($seoData),
                    null,
                    $atfOpts
                );
                ?>
            <?php endif; ?>
            <?php if ($seoShowConversion && $isCityCourse) : ?>
                <?php render_urgency_block($seoConvLabels['course'], $seoConvLabels['state']); ?>
            <?php endif; ?>
            <?php if ($seoShowConversion && !$isCityCourse) : ?>
                <?php render_trust_block($seoServiceSlug); ?>
                <?php render_social_proof(); ?>
            <?php endif; ?>
            <?php if (!empty($seoData['intro'])): ?>
                <p class="lead"><?= nl2br(seo_safe_output($seoData['intro'])) ?></p>
            <?php endif; ?>
            <?php if (!empty($citySeoContext)): ?>
                <p class="text-muted mb-0">
                    Showing city-specific admission guidance for <?= seo_safe_output($citySeoContext['city_name']) ?>, <?= seo_safe_output($citySeoContext['state_name']) ?>.
                </p>
            <?php endif; ?>
        </section>

        <?php if (($seoData['type'] ?? '') === 'location') : ?>
            <?php require_once __DIR__ . '/include/irme_state_static_course_links.php'; irme_render_state_static_course_links(); ?>
        <?php endif; ?>

        <?php if (!empty($seoData['content'])): ?>
            <section class="mb-4">
                <div class="content-body">
                    <?php if (($seoData['content_format'] ?? 'text') === 'html'): ?>
                        <?php
                        // Trusted admin-authored HTML from SEO content_html fields.
                        echo $seoData['content'];
                        ?>
                    <?php else: ?>
                        <?= nl2br(seo_safe_output($seoData['content'])) ?>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($seoShowConversion && $isCityCourse) : ?>
            <?php render_trust_block($seoServiceSlug); ?>
            <?php render_social_proof(); ?>
        <?php endif; ?>

        <?php if (!empty($topCities)): ?>
            <?php
            $stateNameForCities = trim((string) ($seoData['raw']['state_name'] ?? $seoData['h1'] ?? ''));
            if ($stateNameForCities === '') {
                $stateNameForCities = 'This State';
            }
            ?>
            <section class="mb-4">
                <h2 class="h4">Top Cities in <?= seo_safe_output($stateNameForCities) ?></h2>
                <ul class="list-unstyled d-flex flex-wrap gap-2 mb-0">
                    <?php foreach ($topCities as $city): ?>
                        <?php
                        $cityName = trim((string) ($city['city_name'] ?? ''));
                        if ($cityName === '') {
                            continue;
                        }
                        $stateSlugForCity = trim((string) ($seoData['context']['location_slug'] ?? ''));
                        $citySlug = trim((string) ($city['city_slug'] ?? ''));
                        if ($citySlug === '') {
                            $citySlug = seo_slugify($cityName);
                        }
                        $cityDeferredUrl = '';
                        if ($stateSlugForCity !== '' && $citySlug !== '') {
                            // Reuse supported state route and pass city as query until dedicated city routes are enabled.
                            $cityDeferredUrl = seo_state_url($stateSlugForCity) . '?city=' . rawurlencode($citySlug);
                        }
                        ?>
                        <li>
                            <?php if ($cityDeferredUrl !== ''): ?>
                                <a class="btn btn-outline-primary btn-sm rounded-pill px-3" href="<?= seo_safe_output($cityDeferredUrl) ?>">
                                    <?= seo_safe_output($cityName) ?>
                                </a>
                            <?php else: ?>
                                <span class="badge text-bg-light border rounded-pill px-3 py-2">
                                    <?= seo_safe_output($cityName) ?>
                                </span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>

        <?php
        $highlightsRaw = (string) ($seoData['raw']['highlights'] ?? $seoData['raw']['benefits'] ?? '');
        $highlights = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $highlightsRaw))));
        ?>
        <?php if (!empty($highlights)): ?>
            <section class="mb-4">
                <h2 class="h4">Key Highlights</h2>
                <ul>
                    <?php foreach ($highlights as $h): ?>
                        <li><?= seo_safe_output($h) ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>

        <?php if ($seoShowConversion && trim((string) ($seoConvLabels['course'] ?? '')) !== '') : ?>
            <?php render_offer_block($seoData); ?>
            <?php render_seo_funnel_links($seoData); ?>
        <?php endif; ?>

        <?php if (trim((string) ($seoConvLabels['service_slug'] ?? '')) === 'cms-ed'): ?>
            <?php require_once __DIR__ . '/include/cms_ed_book_seo_cta.php'; ?>
        <?php endif; ?>

        <?php if (!empty($seoData['faqs'])): ?>
            <section class="mb-4">
                <h2 class="h4">Frequently Asked Questions</h2>
                <div class="accordion" id="seoFaqAccordion">
                    <?php foreach ($seoData['faqs'] as $idx => $faq): ?>
                        <div class="accordion-item">
                            <h3 class="accordion-header" id="faqHead<?= (int) $idx ?>">
                                <button class="accordion-button<?= $idx !== 0 ? ' collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#faqBody<?= (int) $idx ?>" aria-expanded="<?= $idx === 0 ? 'true' : 'false' ?>" aria-controls="faqBody<?= (int) $idx ?>">
                                    <?= seo_safe_output($faq['question']) ?>
                                </button>
                            </h3>
                            <div id="faqBody<?= (int) $idx ?>" class="accordion-collapse collapse<?= $idx === 0 ? ' show' : '' ?>" aria-labelledby="faqHead<?= (int) $idx ?>" data-bs-parent="#seoFaqAccordion">
                                <div class="accordion-body"><?= nl2br(seo_safe_output($faq['answer'])) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($seoShowConversion && trim((string) ($seoConvLabels['course'] ?? '')) !== '') : ?>
            <?php
            $leadMeta = [];
            if (
                ($seoData['type'] ?? '') === 'service_location'
                && trim((string) ($seoConvLabels['service_slug'] ?? '')) === 'mbbs-abroad'
            ) {
                $leadMeta = [
                    'source' => 'IRME.in MBBS Abroad State SEO Page',
                    'form_context' => 'mbbs_abroad_state_page',
                    'cta' => 'mbbs_abroad_state_callback_form',
                ];
            }
            render_irme_cta(
                $seoConvLabels['course'],
                $seoConvLabels['state'],
                $isCityCourse ? $seoConvLabels['city'] : null,
                true,
                'irme-seo-callback',
                $leadMeta
            );
            ?>
            <section class="mb-4">
                <a class="btn btn-outline-primary" href="<?= seo_safe_output($seoData['cta_url']) ?>">
                    <?= seo_safe_output($seoData['cta_text']) ?>
                </a>
            </section>
        <?php else : ?>
            <section class="mb-4">
                <a class="btn btn-primary" href="<?= seo_safe_output($seoData['cta_url']) ?>">
                    <?= seo_safe_output($seoData['cta_text']) ?>
                </a>
            </section>
        <?php endif; ?>
    </div>

    <?= seo_render_internal_links($seoData) ?>
</main>

<?php if (!empty($seo_show_whatsapp_float)) : ?>
    <?php
    $stickyWaOverride = null;
    $stickyLabelOverride = null;
    if (trim((string) ($seoConvLabels['service_slug'] ?? '')) === 'cms-ed') {
        require_once __DIR__ . '/include/irme_whatsapp_book.php';
        $stickyWaOverride = irme_whatsapp_cms_ed_book_membership_url();
        $stickyLabelOverride = 'CMS ED Handbook — WhatsApp';
    }
    render_seo_sticky_mobile_cta($stickyWaOverride, $stickyLabelOverride);
    ?>
<?php endif; ?>

<?= seo_debug_dump() ?>

<?php
include __DIR__ . '/include/footer.php';
include __DIR__ . '/include/foot.php';
?>
