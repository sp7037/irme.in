<?php
/**
 * Contextual links to static course hubs from SEO state (location) pages.
 * Call from seo_dispatcher when $seoData['type'] === 'location'.
 */
if (!function_exists('irme_render_state_static_course_links')) {
    function irme_render_state_static_course_links(): void
    {
        $base = '';
        if (function_exists('seo_base_path')) {
            $base = rtrim((string) seo_base_path(), '/');
        }
        $p = static function (string $file) use ($base): string {
            return htmlspecialchars($base . '/' . $file, ENT_QUOTES, 'UTF-8');
        };
        ?>
<section class="mb-4 p-3 p-md-4 bg-light border rounded-3" aria-label="IRME programme hubs">
    <p class="small text-muted mb-0">
        Students looking for healthcare courses can also explore
        <a href="<?= $p('bems.php'); ?>">BEMS admission 2026</a>
        (fees &amp; eligibility),
        <a href="<?= $p('cms_ed.php'); ?>">CMS ED Course</a>
        (admission 2026, fees &amp; eligibility),
        <a href="<?= $p('dnys.php'); ?>">DNYS</a>,
        and
        <a href="<?= $p('bams.php'); ?>">BAMS admission 2026</a>
        — each page summarises duration, fees guidance, and how to apply with IRME support.
    </p>
</section>
        <?php
    }
}
