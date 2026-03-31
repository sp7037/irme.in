<?php
/**
 * Membership module bootstrap — loads site DB config and defines path constants.
 * Does not touch shop checkout; include this from any membership/*.php or admin page.
 */
if (!defined('MEMBERSHIP_MODULE_BOOTSTRAP')) {
    define('MEMBERSHIP_MODULE_BOOTSTRAP', true);
}

// Reuse main site connection ($conn, $isLocal, timezone, Razorpay keys when needed in Phase 2).
require_once dirname(__DIR__) . '/include/config.php';

// Public URL prefix for links (matches shop pattern in shop/config.php).
if (!isset($BASE_URL)) {
    $BASE_URL = $isLocal ? '/irme.in' : '';
}
if (!defined('MEMBERSHIP_BASE_URL')) {
    define('MEMBERSHIP_BASE_URL', $BASE_URL . '/membership');
}

// Filesystem root of this module (for includes / future PDF storage under membership/uploads).
if (!defined('MEMBERSHIP_ROOT')) {
    define('MEMBERSHIP_ROOT', __DIR__);
}
