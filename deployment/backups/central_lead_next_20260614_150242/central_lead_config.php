<?php
/**
 * Central Lead Capture — configuration / feature flag (Phase 3).
 *
 * This is a small, dedicated, NON-SEO application config file. It is included
 * only by the central lead capture helper and the guarded form hooks, so it
 * never touches SEO rendering, routing, canonical/meta/schema or sitemaps.
 *
 * Keep CENTRAL_LEAD_CAPTURE_ENABLED = false until local testing begins.
 * While false, every guarded hook is a complete no-op and existing form,
 * email, redirect and SEO behaviour is byte-for-byte unchanged.
 */

declare(strict_types=1);

if (!function_exists('central_lead_is_local_runtime')) {
    function central_lead_is_local_runtime(): bool
    {
        if (PHP_SAPI === 'cli') {
            return true;
        }

        $host = strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? '')));
        $hostNoPort = preg_replace('/:\d+$/', '', $host);

        return in_array($hostNoPort, ['localhost', '127.0.0.1', '::1', 'irme.local'], true);
    }
}

if (!defined('CENTRAL_LEAD_CAPTURE_ENABLED')) {
    $envFlag = getenv('CENTRAL_LEAD_CAPTURE_ENABLED');
    if ($envFlag !== false && $envFlag !== '') {
        define('CENTRAL_LEAD_CAPTURE_ENABLED', $envFlag === '1' || strtolower((string) $envFlag) === 'true');
    } else {
        // Local XAMPP/CLI testing is enabled. Production stays disabled unless
        // CENTRAL_LEAD_CAPTURE_ENABLED=1 is deliberately set in the environment.
        define('CENTRAL_LEAD_CAPTURE_ENABLED', central_lead_is_local_runtime());
    }
}

if (!defined('CENTRAL_LEAD_REFERENCE_PREFIX')) {
    define('CENTRAL_LEAD_REFERENCE_PREFIX', 'IRME');
}

if (!defined('CENTRAL_LEAD_DUPLICATE_HOURS')) {
    // Window used to flag (NOT discard) a possible cross-source duplicate.
    define('CENTRAL_LEAD_DUPLICATE_HOURS', 24);
}

if (!function_exists('central_lead_capture_enabled')) {
    function central_lead_capture_enabled(): bool
    {
        return defined('CENTRAL_LEAD_CAPTURE_ENABLED') && CENTRAL_LEAD_CAPTURE_ENABLED === true;
    }
}
