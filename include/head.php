<?php
// include/head.php
require_once __DIR__ . '/seo_helpers.php';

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
  <?php if (!empty($metaRobots)): ?>
  <meta name="robots" content="<?= htmlspecialchars($metaRobots, ENT_QUOTES, 'UTF-8') ?>">
  <?php endif; ?>

  <?php
  $baseFullUrl = seo_site_base_url();
  $ogImage = isset($pageImage) ? (strpos($pageImage, 'http') === 0 ? $pageImage : $baseFullUrl . (strpos($pageImage, '/') === 0 ? '' : '/') . $pageImage) : ($baseFullUrl . '/images/IRME_New_Logo.png');
  ?>
  <!-- Open Graph -->
  <meta property="og:title" content="<?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:description" content="<?= htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="IRME Institute">
  <meta property="og:image" content="<?= htmlspecialchars($ogImage, ENT_QUOTES, 'UTF-8') ?>">

  <!-- Twitter Card -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>">
  <meta name="twitter:description" content="<?= htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') ?>">
  <meta name="twitter:image" content="<?= htmlspecialchars($ogImage, ENT_QUOTES, 'UTF-8') ?>">

  <!-- Bootstrap -->
  <link rel="preconnect" href="https://cdn.jsdelivr.net">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

  <!-- Font Awesome -->
  <link rel="preconnect" href="https://cdnjs.cloudflare.com">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <!-- Site CSS -->
  <link rel="stylesheet" href="<?= $BASE_URL ?>/css/default.css?v=10">
  <link rel="stylesheet" href="<?= $BASE_URL ?>/css/navigation.css?v=10">
  <link rel="stylesheet" href="<?= $BASE_URL ?>/css/style.css?v=10">
  <link rel="stylesheet" href="<?= $BASE_URL ?>/css/responsive.css?v=10">

  <!-- Government theme overrides (non-critical, load async) -->
  <link rel="stylesheet" href="<?= $BASE_URL ?>/css/gov-theme.css?v=10" media="print" onload="this.media='all'">
  <noscript><link rel="stylesheet" href="<?= $BASE_URL ?>/css/gov-theme.css?v=10"></noscript>

  <?php
  // JSON-LD: Organization + EducationalOrganization (all pages)
  $orgUrl = rtrim($baseFullUrl, '/') . '/';
  $orgLogo = $baseFullUrl . '/images/IRME_New_Logo.png';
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
<body class="gov-body">
