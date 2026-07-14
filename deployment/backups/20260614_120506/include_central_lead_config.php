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

if (!defined('CENTRAL_LEAD_CAPTURE_ENABLED')) {
    // DEFAULT: OFF. Flip to true on LOCAL only, after migration 12 is applied
    // and after you have a database backup. Never enable on production here.
    define('CENTRAL_LEAD_CAPTURE_ENABLED', false);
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
