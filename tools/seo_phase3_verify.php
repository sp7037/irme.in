<?php
// Local verification utility for Phase 3 SEO mapping.
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/';

require_once __DIR__ . '/../include/seo_router.php';

header('Content-Type: text/plain; charset=utf-8');

$seed = seo_seed_minimum_test_data();
echo "seed: " . json_encode($seed, JSON_UNESCAPED_SLASHES) . PHP_EOL;

$tests = [
    '/courses/gnm',
    '/uttar-pradesh',
    '/uttar-pradesh/gnm-admission',
    '/random-page-test',
];

foreach ($tests as $path) {
    $data = seo_resolve_request($path);
    if ($data) {
        echo $path . " => OK [" . ($data['type'] ?? 'unknown') . "] title=" . ($data['title'] ?? '') . PHP_EOL;
    } else {
        echo $path . " => 404" . PHP_EOL;
    }
}
