<?php

/**
 * Legacy WordPress `/buy/` media URLs or removed CMS_ED_Book.webp — ignore and use /shop/ assets.
 */
function shop_is_dead_legacy_shop_product_image(?string $imageUrl): bool
{
    $u = trim((string) $imageUrl);
    if ($u === '') {
        return false;
    }
    // DB sometimes stores `buy/wp-content/...` without a leading slash — still dead on irme.in
    if (preg_match('#(^|[/:])buy/wp-content/uploads#i', $u)) {
        return true;
    }
    if (preg_match('~CMS_ED_Book\.webp(?:\?|\#|$)~i', $u)) {
        return true;
    }

    return false;
}

/**
 * Normalize shop product image URLs (DB may store relative paths or full URLs).
 */
function shop_normalize_product_image_url(?string $imageUrl, string $fallbackRelativeToShopBase, string $shopBase): string
{
    $img = trim((string) $imageUrl);
    if (shop_is_dead_legacy_shop_product_image($img)) {
        $img = '';
    }
    if ($img === '') {
        $img = $fallbackRelativeToShopBase;
    }
    if (strpos($img, 'http://') === 0 || strpos($img, 'https://') === 0) {
        return $img;
    }
    if ($img !== '' && ($img[0] === '/' || $img[0] === '\\')) {
        return str_replace('\\', '/', $img);
    }

    return rtrim($shopBase, '/') . '/' . ltrim(str_replace('\\', '/', $img), '/');
}

/**
 * Absolute URL for OG / JSON-LD (scheme + host + path).
 */
function shop_absolute_public_url(string $pathOrUrl): string
{
    $trim = trim(str_replace('\\', '/', $pathOrUrl));
    if ($trim !== '' && (strpos($trim, 'http://') === 0 || strpos($trim, 'https://') === 0)) {
        return $trim;
    }
    if (!function_exists('seo_detect_scheme') || !function_exists('seo_detect_host')) {
        require_once dirname(__DIR__, 2) . '/include/seo_helpers.php';
    }
    $path = $trim;
    if ($path === '' || $path[0] !== '/') {
        $path = '/' . ltrim($path, '/');
    }

    return seo_detect_scheme() . '://' . seo_detect_host() . $path;
}
