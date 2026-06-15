<?php
/**
 * Cross-links between static hub pages: bems, cms_ed, dnys, bams.
 */
if (!function_exists('irme_render_related_static_courses')) {
    function irme_render_related_static_courses(string $currentSlug): void
    {
        if (!isset($BASE_URL)) {
            $host = $_SERVER['HTTP_HOST'] ?? '';
            $isLocal = stripos($host, 'localhost') !== false || stripos($host, '127.0.0.1') !== false;
            $BASE_URL = $isLocal ? '/irme.in' : '';
        }

        $all = [
            'bems' => [
                'href' => $BASE_URL . '/bems.php',
                'label' => 'BEMS (Electropathy)',
                'anchor' => 'BEMS admission 2026 — fees & eligibility',
            ],
            'cms_ed' => [
                'href' => $BASE_URL . '/cms_ed.php',
                'label' => 'CMS ED',
                'anchor' => 'CMS ED Course admission 2026: fees & eligibility',
            ],
            'dnys' => [
                'href' => $BASE_URL . '/dnys.php',
                'label' => 'DNYS',
                'anchor' => 'DNYS Course admission 2026 — fees, eligibility & duration',
            ],
            'bams' => [
                'href' => $BASE_URL . '/bams.php',
                'label' => 'BAMS (Alternative Medicine)',
                'anchor' => 'BAMS admission 2026 — fees, eligibility & career scope',
            ],
        ];

        $currentSlug = strtolower(trim($currentSlug));
        unset($all[$currentSlug]);
        if ($all === []) {
            return;
        }

        ?>
<section class="section-spacing py-4 border-top" aria-labelledby="related-static-courses-heading">
    <div class="container" style="max-width: 920px;">
        <h2 id="related-static-courses-heading" class="h5 mb-3">Related Courses You May Consider</h2>
        <p class="text-muted small mb-3">Compare admission 2026 options, fees, and eligibility across IRME programme hubs.</p>
        <ul class="list-unstyled mb-0 row g-2">
            <?php foreach ($all as $item) : ?>
            <li class="col-md-6">
                <a href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars($item['anchor'], ENT_QUOTES, 'UTF-8'); ?></a>
                <span class="text-muted small"> (<?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?>)</span>
            </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
        <?php
    }
}
