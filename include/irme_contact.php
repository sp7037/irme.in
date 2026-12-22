<?php
/**
 * Site-wide contact numbers (header, hero, enquiry CTAs).
 */
declare(strict_types=1);

if (!defined('IRME_WHATSAPP_E164')) {
    /** Main admissions WhatsApp: +91 79827 62202 */
    define('IRME_WHATSAPP_E164', '917982762202');
}

if (!function_exists('irme_whatsapp_display')) {
    function irme_whatsapp_display(): string
    {
        $phone = (string) IRME_WHATSAPP_E164;
        return '+' . substr($phone, 0, 2) . ' ' . substr($phone, 2, 5) . ' ' . substr($phone, 7);
    }
}

if (!function_exists('irme_main_whatsapp_url')) {
    function irme_main_whatsapp_url(string $prefill = 'Hi IRME, I need admission and course guidance.'): string
    {
        $phone = preg_replace('/\D+/', '', (string) IRME_WHATSAPP_E164);
        $url = 'https://wa.me/' . $phone;
        $prefill = trim($prefill);
        if ($prefill !== '') {
            $url .= '?text=' . rawurlencode($prefill);
        }

        return $url;
    }
}

if (!function_exists('irme_public_base_path')) {
    function irme_public_base_path(): string
    {
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
        if (strpos($host, 'localhost') !== false || strpos($host, '127.0.0.1') !== false || strpos($host, 'irme.local') !== false) {
            return '/irme.in';
        }
        if (preg_match('#^(/[^/]+)/#', $script, $m) && $m[1] !== '/admin') {
            return $m[1];
        }

        return '';
    }
}

if (!function_exists('irme_whatsapp_counselling_url')) {
    /**
     * Public WhatsApp CTA route. Anonymous visitors first land on the
     * counselling form; only a submitted form redirects to wa.me.
     *
     * @param array<string,string> $context
     */
    function irme_whatsapp_counselling_url(string $prefill = 'Hi IRME, I need admission and course guidance.', array $context = []): string
    {
        $path = rtrim(irme_public_base_path(), '/') . '/whatsapp-counselling.php';
        $query = [];
        $prefill = trim($prefill);
        if ($prefill !== '') {
            $query['prefill'] = $prefill;
        }
        $allowed = [
            'course',
            'state',
            'city',
            'district',
            'study_mode',
            'source',
            'cta',
            'form_context',
            'page_url',
            'utm_source',
            'utm_medium',
            'utm_campaign',
            'utm_content',
            'utm_term',
        ];
        foreach ($allowed as $key) {
            $value = trim((string) ($context[$key] ?? ''));
            if ($value !== '') {
                $query[$key] = $value;
            }
        }
        if ($query !== []) {
            $path .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }

        return $path;
    }
}
