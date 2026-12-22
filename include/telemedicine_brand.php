<?php
/**
 * Telemedicine brand asset paths and responsive hero <picture> helper.
 */

declare(strict_types=1);

if (!function_exists('irme_telemedicine_brand_paths')) {
    /**
     * @return array{logo:string,logo_horizontal:string,hero:string,hero_fallback:string}
     */
    function irme_telemedicine_brand_paths(string $baseUrl): array
    {
        $bu = rtrim($baseUrl, '/');
        $dir = dirname(__DIR__) . '/images/telemedicine';
        $heroWebp = $bu . '/images/telemedicine/Hero_Image_TMC.webp';
        $heroPng = $bu . '/images/telemedicine/Hero_Image_TMC.png';
        $heroFallback = is_file($dir . '/Hero_Image_TMC.webp')
            ? $heroWebp
            : (is_file($dir . '/Hero_Image_TMC.png') ? $heroPng : $heroWebp);

        return [
            'logo'            => $bu . '/images/logo-stacked.png',
            'logo_horizontal' => $bu . '/images/logo-horizontal-dark.png',
            'logo_light'      => $bu . '/images/telemedicine-logo.svg',
            'hero'            => $heroWebp,
            'hero_fallback'   => is_file($dir . '/Hero_Image_TMC.png') ? $heroPng : $heroFallback,
        ];
    }
}

if (!function_exists('tm_render_hero_picture')) {
    /**
     * @param array{hero?:string,hero_fallback?:string} $brand
     * @param array{class?:string,alt?:string,width?:int,height?:int,loading?:string,fetchpriority?:string,decoding?:string} $opts
     */
    function tm_render_hero_picture(array $brand, array $opts = []): void
    {
        $webp = trim((string) ($brand['hero'] ?? ''));
        $fallback = trim((string) ($brand['hero_fallback'] ?? $webp));
        if ($fallback === '') {
            return;
        }
        $class = trim((string) ($opts['class'] ?? 'tm-hero-banner img-fluid w-100'));
        $alt = (string) ($opts['alt'] ?? 'IRME Telemedicine Center — assisted consultation');
        $title = (string) ($opts['title'] ?? 'IRME Telemedicine Center assisted consultation');
        $width = (int) ($opts['width'] ?? 1200);
        $height = (int) ($opts['height'] ?? 675);
        $loading = (string) ($opts['loading'] ?? 'lazy');
        $decoding = (string) ($opts['decoding'] ?? 'async');
        $fetchpriority = trim((string) ($opts['fetchpriority'] ?? ''));
        ?>
<picture>
        <?php if ($webp !== '' && $webp !== $fallback) : ?>
  <source srcset="<?= htmlspecialchars($webp, ENT_QUOTES, 'UTF-8') ?>" type="image/webp">
        <?php endif; ?>
  <img src="<?= htmlspecialchars($fallback, ENT_QUOTES, 'UTF-8') ?>"
       alt="<?= htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') ?>"
       title="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>"
       class="<?= htmlspecialchars($class, ENT_QUOTES, 'UTF-8') ?>"
       width="<?= $width ?>"
       height="<?= $height ?>"
       loading="<?= htmlspecialchars($loading, ENT_QUOTES, 'UTF-8') ?>"
       decoding="<?= htmlspecialchars($decoding, ENT_QUOTES, 'UTF-8') ?>"
       <?php if ($fetchpriority !== '') : ?>fetchpriority="<?= htmlspecialchars($fetchpriority, ENT_QUOTES, 'UTF-8') ?>"<?php endif; ?>>
</picture>
        <?php
    }
}

if (!function_exists('irme_tmc_center_whatsapp_message')) {
    function irme_tmc_center_whatsapp_message(string $context = 'register'): string
    {
        $messages = [
            'register' => 'Hi IRME, I want to know how to become a registered Telemedicine Center (TMC). Please share the proposal, eligibility, setup cost, and registration process for my area.',
            'proposal' => 'Hi IRME, please send me the Telemedicine Center (TMC) business proposal, offer details, and documents required for registration.',
            'offer'    => 'Hi IRME, I am interested in the TMC setup offer (including consultancy support). Please guide me on the next steps to open a Telemedicine Center.',
        ];
        $key = array_key_exists($context, $messages) ? $context : 'register';

        return $messages[$key];
    }
}

if (!function_exists('irme_tmc_center_whatsapp_url')) {
    function irme_tmc_center_whatsapp_url(string $context = 'register', string $phoneE164 = ''): string
    {
        if ($phoneE164 === '') {
            require_once __DIR__ . '/irme_contact.php';
            $phoneE164 = IRME_WHATSAPP_E164;
        }
        $message = irme_tmc_center_whatsapp_message($context);

        if (function_exists('irme_whatsapp_counselling_url')) {
            return irme_whatsapp_counselling_url($message, [
                'course' => 'Telemedicine Center',
                'source' => 'whatsapp',
                'cta' => 'telemedicine_center_' . preg_replace('/[^a-z0-9_\-]/i', '', $context),
                'form_context' => 'telemedicine_center_whatsapp',
                'page_url' => (string) ($_SERVER['REQUEST_URI'] ?? ''),
                'utm_source' => (string) ($_GET['utm_source'] ?? ''),
                'utm_medium' => (string) ($_GET['utm_medium'] ?? ''),
                'utm_campaign' => (string) ($_GET['utm_campaign'] ?? ''),
                'utm_content' => (string) ($_GET['utm_content'] ?? ''),
                'utm_term' => (string) ($_GET['utm_term'] ?? ''),
            ]);
        }

        return 'https://wa.me/' . preg_replace('/\D+/', '', $phoneE164) . '?text=' . rawurlencode($message);
    }
}
