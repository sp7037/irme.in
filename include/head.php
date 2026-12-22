<?php
// include/head.php
require_once __DIR__ . '/seo_helpers.php';
require_once __DIR__ . '/head_assets.php';

if (!isset($BASE_URL)) {
  $BASE_URL = seo_base_path();
}

$pageTitle = $pageTitle ?? 'IRME Institute - Primary Health Care Education';
$pageDescription = $pageDescription ?? 'IRME Institute offers practical courses in primary health care and telemedicine.';
$pageKeywords = $pageKeywords ?? 'IRME Institute, CMS ED, BNYS, Telemedicine';
$metaRobots = $metaRobots ?? '';
$extraHeadTags = $extraHeadTags ?? '';

$host = seo_detect_host();
$scheme = seo_detect_scheme();
// Default canonical when page did not set one (SEO dispatcher always sets $canonicalUrl).
$canonicalUrl = $canonicalUrl ?? seo_build_canonical_url(strtok($_SERVER['REQUEST_URI'] ?? '/', '?'));
// Absolute site origin for JSON-LD (seo_dispatcher sets this; plain index.php and other entrypoints may not).
if (!isset($baseFullUrl) || $baseFullUrl === '') {
  $baseFullUrl = rtrim(seo_site_base_url(), '/');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <meta name="description" content="<?= htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') ?>">
  <meta name="keywords" content="<?= htmlspecialchars($pageKeywords, ENT_QUOTES, 'UTF-8') ?>">
  <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
  <link rel="icon" href="<?= htmlspecialchars($BASE_URL . '/images/favicon-irme.png', ENT_QUOTES, 'UTF-8') ?>" type="image/png">
  <link rel="apple-touch-icon" href="<?= htmlspecialchars($BASE_URL . '/images/Irme_New_Logo.png', ENT_QUOTES, 'UTF-8') ?>">
  <?php if (!empty($preloadHeroLcpImage)): ?>
  <?php
    $heroPreloadFile = dirname(__DIR__) . '/images/hero/IRME-Clinic-Hero.webp';
    $heroPreloadVer = is_file($heroPreloadFile) ? (string) filemtime($heroPreloadFile) : '1';
  ?>
  <link rel="preload" as="image" href="<?= htmlspecialchars($BASE_URL . '/images/hero/IRME-Clinic-Hero.webp?v=' . $heroPreloadVer, ENT_QUOTES, 'UTF-8') ?>" fetchpriority="high">
  <?php endif; ?>
  <?php if (!empty($metaRobots)): ?>
  <meta name="robots" content="<?= htmlspecialchars($metaRobots, ENT_QUOTES, 'UTF-8') ?>">
  <?php endif; ?>

  <?php
  $ogImage = seo_effective_og_image_url($pageImage ?? '');
  $ogImageAlt = trim((string) ($pageImageAlt ?? ''));
  if ($ogImageAlt === '') {
    $ogImageAlt = (stripos($ogImage, 'Irme_New_Logo') !== false)
      ? 'IRME Institute official logo for primary health care and telemedicine education'
      : $pageTitle;
  }
  ?>
  <!-- Open Graph -->
  <meta property="og:title" content="<?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:description" content="<?= htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="IRME Institute">
  <meta property="og:image" content="<?= htmlspecialchars($ogImage, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:image:alt" content="<?= htmlspecialchars($ogImageAlt, ENT_QUOTES, 'UTF-8') ?>">

  <!-- Twitter Card -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>">
  <meta name="twitter:description" content="<?= htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') ?>">
  <meta name="twitter:image" content="<?= htmlspecialchars($ogImage, ENT_QUOTES, 'UTF-8') ?>">
  <meta name="twitter:image:alt" content="<?= htmlspecialchars($ogImageAlt, ENT_QUOTES, 'UTF-8') ?>">

  <?php irme_print_critical_above_fold_css(); ?>

  <?php $irmeLoadGoogleFonts = $irmeLoadGoogleFonts ?? true; ?>
  <?php if ($irmeLoadGoogleFonts): ?>
  <!-- Google Fonts (non-blocking; display=swap — system fonts in critical CSS until applied) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <?php
  $gf = 'https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&family=Roboto:wght@300;400;500;700&display=swap';
  irme_async_stylesheet($gf);
  ?>
  <?php endif; ?>

  <?php
  $v = IRME_CSS_VER;
  $bu = $BASE_URL;
  $irmeLoadBootstrap = $irmeLoadBootstrap ?? true;
  ?>
  <?php if ($irmeLoadBootstrap): ?>
  <!-- Bootstrap 5 (full — most pages) -->
  <link rel="preconnect" href="https://cdn.jsdelivr.net">
  <?php irme_async_stylesheet('https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css'); ?>
  <?php else: ?>
  <!-- Homepage: minimal grid/components (no full bootstrap.min.css) -->
  <?php irme_async_stylesheet($bu . '/css/home-bootstrap-lite.css?v=' . $v); ?>
  <?php endif; ?>

  <?php
  $irmeLoadFontAwesome = $irmeLoadFontAwesome ?? true;
  if ($irmeLoadFontAwesome):
  ?>
  <!-- Font Awesome (optional — homepage uses inline SVGs; other pages may still load this) -->
  <link rel="preconnect" href="https://cdnjs.cloudflare.com">
  <?php irme_async_stylesheet('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css'); ?>
  <?php endif; ?>

  <!-- Site CSS (full theme; async) -->
  <?php
  irme_async_stylesheet($bu . '/css/default.css?v=' . $v);
  irme_async_stylesheet($bu . '/css/navigation.css?v=' . $v);
  irme_async_stylesheet($bu . '/css/style.css?v=' . $v);
  irme_async_stylesheet($bu . '/css/responsive.css?v=' . $v);
  irme_async_stylesheet($bu . '/css/gov-theme.css?v=' . $v . '-nav3');
  ?>
  <?php if (!$irmeLoadGoogleFonts): ?>
  <?php irme_async_stylesheet($bu . '/css/home-typography.css?v=' . $v); ?>
  <?php endif; ?>

  <?php
  // JSON-LD: Organization + EducationalOrganization (all pages)
  $orgUrl = rtrim($baseFullUrl, '/') . '/';
  $orgLogo = $baseFullUrl . '/images/Irme_New_Logo.png';
  $contactUrl = $baseFullUrl . '/contact.php';
  $schemaSameAs = $schemaSameAs ?? [];
  $orgSchema = [
    '@context' => 'https://schema.org',
    '@type' => ['Organization', 'EducationalOrganization'],
    '@id' => $orgUrl . '#irme-org',
    'name' => 'IRME Institute',
    'url' => $orgUrl,
    'logo' => $orgLogo,
    'contactPoint' => [
      '@type' => 'ContactPoint',
      'url' => $contactUrl,
      'contactType' => 'customer service'
    ]
  ];
  if (!empty($schemaSameAs)) {
    $orgSchema['sameAs'] = $schemaSameAs;
  }
  ?>
  <script type="application/ld+json"><?= json_encode($orgSchema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

  <?php if (!empty($courseName)): ?>
  <?php
  $courseSchema = [
    '@context' => 'https://schema.org',
    '@type' => 'Course',
    'name' => $courseName,
    'description' => $courseDescription ?? $pageDescription,
    'provider' => ['@id' => $orgUrl . '#irme-org'],
    'url' => $canonicalUrl
  ];
  ?>
  <script type="application/ld+json"><?= json_encode($courseSchema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
  <?php endif; ?>

  <?php if (!empty($extraHeadTags)): ?>
  <?= $extraHeadTags . "\n" ?>
  <?php endif; ?>
</head>
<body class="gov-body<?= $irmeLoadGoogleFonts ? '' : ' irme-fonts-system' ?>">
