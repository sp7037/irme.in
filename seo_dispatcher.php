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
$metaRobots = $seoData['robots'];

$breadcrumbs = seo_build_breadcrumbs($seoData);
$extraHeadTags = [];
$extraHeadTags[] = seo_render_meta_tags($seoData);
$extraHeadTags[] = seo_render_schema($seoData);
$extraHeadTags[] = seo_render_breadcrumb_schema($breadcrumbs);
$extraHeadTags[] = seo_render_faq_schema($seoData['faqs'] ?? []);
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

<main class="py-4">
    <div class="container">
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

        <section class="mb-4">
            <h1 class="mb-3"><?= seo_safe_output($seoData['h1']) ?></h1>
            <?php if (!empty($seoData['intro'])): ?>
                <p class="lead"><?= nl2br(seo_safe_output($seoData['intro'])) ?></p>
            <?php endif; ?>
            <?php if (!empty($citySeoContext)): ?>
                <p class="text-muted mb-0">
                    Showing city-specific admission guidance for <?= seo_safe_output($citySeoContext['city_name']) ?>, <?= seo_safe_output($citySeoContext['state_name']) ?>.
                </p>
            <?php endif; ?>
        </section>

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

        <section class="mb-4">
            <a class="btn btn-primary" href="<?= seo_safe_output($seoData['cta_url']) ?>">
                <?= seo_safe_output($seoData['cta_text']) ?>
            </a>
        </section>
    </div>

    <?= seo_render_internal_links($seoData) ?>
</main>

<?= seo_debug_dump() ?>

<?php
include __DIR__ . '/include/footer.php';
include __DIR__ . '/include/foot.php';
?>
