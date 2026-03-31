<?php
/**
 * Shop configuration - extends main site config.
 */
if (!defined('SHOP_LOADED')) {
    require_once dirname(__DIR__) . '/include/config.php';
}
define('SHOP_LOADED', true);

// Shop paths (relative to site root) - use $isLocal from include/config.php (strict: localhost/127.0.0.1 only)
if (!isset($BASE_URL)) $BASE_URL = $isLocal ? '/irme.in' : '';
$SHOP_BASE = $isLocal ? '/irme.in/shop' : '/shop';
$SITE_ROOT = dirname(__DIR__);
