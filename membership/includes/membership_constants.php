<?php
/**
 * Business constants, fee tiers, and placeholder legal copy for Phase 2 UI.
 * No medical or regulatory claims here — final disclaimer text should be lawyer-reviewed.
 */
if (!defined('MEMBERSHIP_CONSTANTS_LOADED')) {
    define('MEMBERSHIP_CONSTANTS_LOADED', true);
}

/** Standard annual fee (INR) — default; override with env MEMBERSHIP_FEE_REGULAR_INR on live without code edits. */
const MEMBERSHIP_FEE_REGULAR_INR = 1590.00;

/** Discounted annual fee for verified CMS ED book buyers (INR) — env MEMBERSHIP_FEE_BOOK_BUYER_INR. */
const MEMBERSHIP_FEE_BOOK_BUYER_INR = 999.00;

/** Default course label shown on certificate / records. */
const MEMBERSHIP_DEFAULT_COURSE = 'CMS ED';

/** Default institute line. */
const MEMBERSHIP_DEFAULT_INSTITUTE = 'IRME INSTITUTE';

/** Default council line. */
const MEMBERSHIP_DEFAULT_COUNCIL = 'ALL INDIA PARAMEDICAL COUNCIL (I.R.M.E)';

/**
 * Version key stored when applicant accepts terms on the form (increment when T&Cs change).
 */
const MEMBERSHIP_TERMS_VERSION_ACTIVE = '2026-03-29-v1';

/** @deprecated use MEMBERSHIP_TERMS_VERSION_ACTIVE */
const MEMBERSHIP_TERMS_VERSION_PLACEHOLDER = MEMBERSHIP_TERMS_VERSION_ACTIVE;

/**
 * HMAC secret for “complete payment” links (set env MEMBERSHIP_RESUME_SECRET on production).
 */
function membership_resume_secret(): string
{
    $e = getenv('MEMBERSHIP_RESUME_SECRET');
    return ($e !== false && $e !== '') ? $e : 'irme-membership-resume-change-me-2026';
}

/** Support line shown in membership emails (align with site header where possible). */
const MEMBERSHIP_SUPPORT_EMAIL = 'info@irme.in';

/**
 * Email that receives the one-time code before an admin may permanently delete a membership.
 * Override with env MEMBERSHIP_DELETE_OTP_EMAIL.
 */
function membership_delete_otp_recipient_email(): string
{
    $e = getenv('MEMBERSHIP_DELETE_OTP_EMAIL');
    if ($e !== false && $e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL)) {
        return $e;
    }
    return 's7037444888@gmail.com';
}

/**
 * Placeholder disclaimer (short) for future checkbox label — not shown in Phase 1 UI.
 * Replace with counsel-approved wording before go-live.
 */
const MEMBERSHIP_DISCLAIMER_PLACEHOLDER_SHORT =
    'Membership provides institutional updates and community access as described by IRME. '
    . 'It does not confer clinical licensure, prescribe scope of practice, or replace statutory registration.';

/**
 * Slug for CMS ED book product in shop_products (used when linking book-buyer discount logic).
 */
const MEMBERSHIP_CMS_ED_BOOK_SLUG = 'cms-ed-book';

/**
 * Absolute URL to the main public membership landing page (site root /membership.php).
 */
function membership_public_main_landing_url(): string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    $resume = __DIR__ . '/../../shop/includes/order_resume.php';
    if (is_file($resume)) {
        require_once $resume;
    }
    if (function_exists('shop_get_public_base_url')) {
        $cached = rtrim(shop_get_public_base_url(), '/') . '/membership.php';
        return $cached;
    }
    $cached = 'https://irme.in/membership.php';
    return $cached;
}

/**
 * Absolute URL to the membership application form (/membership/apply.php).
 */
function membership_public_apply_url(): string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    $resume = __DIR__ . '/../../shop/includes/order_resume.php';
    if (is_file($resume)) {
        require_once $resume;
    }
    if (function_exists('shop_get_public_base_url')) {
        $cached = rtrim(shop_get_public_base_url(), '/') . '/membership/apply.php';
        return $cached;
    }
    $cached = 'https://irme.in/membership/apply.php';
    return $cached;
}

/** Default annual renewal fee (INR) — env MEMBERSHIP_RENEWAL_FEE_INR; admin DB overrides in membership_fee_config_helpers.php. */
const MEMBERSHIP_RENEWAL_FEE_INR = 1590.00;

/**
 * Allow renewal payment when membership expires within this many days (early renewal window).
 */
const MEMBERSHIP_EARLY_RENEWAL_DAYS_BEFORE_EXPIRY = 60;

/**
 * Reminder: send when this many days remain until valid_until (exact calendar match).
 * Change values to adjust schedule; keys are stored in membership_notifications_log.template_key.
 */
const MEMBERSHIP_REMINDER_DAYS_BEFORE_EXPIRY = [30, 15, 7];

/** After expiry, send “expired” reminder if within this many days past valid_until. */
const MEMBERSHIP_REMINDER_EXPIRED_WITHIN_DAYS = 14;

/** Minimum days between same template_key sends to same member (duplicate suppression). */
const MEMBERSHIP_REMINDER_COOLDOWN_DAYS = 22;

/**
 * Secret for CLI reminder script (optional). Env MEMBERSHIP_CRON_SECRET — tools script refuses web without it.
 */
function membership_cron_secret(): string
{
    $e = getenv('MEMBERSHIP_CRON_SECRET');
    return ($e !== false && $e !== '') ? $e : '';
}

// CLI reminder links: MEMBERSHIP_PUBLIC_SITE_URL + optional MEMBERSHIP_PUBLIC_PATH_PREFIX (see tools/send-renewal-reminders.php).

/** Unpaid / non-paid memberships older than this (days) are candidates for stale cleanup (admin only). */
const MEMBERSHIP_STALE_PENDING_DAYS = 14;

/**
 * Default resume signing secret must be overridden in production via getenv('MEMBERSHIP_RESUME_SECRET').
 */
const MEMBERSHIP_RESUME_SECRET_PLACEHOLDER_FINGERPRINT = 'irme-membership-resume-change-me-2026';

/**
 * Return human-readable security warnings for logs/admin (non-fatal).
 *
 * @param bool $forProduction true when site is not running in local/dev mode ($isLocal from config is false).
 * @return list<string>
 */
function membership_security_environment_warnings(bool $forProduction): array
{
    $w = [];
    if ($forProduction) {
        $r = getenv('MEMBERSHIP_RESUME_SECRET');
        if ($r === false || $r === '') {
            $w[] = 'MEMBERSHIP_RESUME_SECRET is not set — payment resume links use a default signing key (change immediately).';
        }
        $c = getenv('MEMBERSHIP_CRON_SECRET');
        if ($c === false || $c === '') {
            $w[] = 'MEMBERSHIP_CRON_SECRET is empty — reminder CLI/web tool is blocked from web (OK) but set a secret for cron URLs if used.';
        }
    }
    return $w;
}
