<?php
declare(strict_types=1);

/**
 * Lightweight sitemap health checker.
 * Usage (CLI): php tools/sitemap_self_test.php [baseUrl]
 * Usage (Web): /tools/sitemap_self_test.php?base=https://irme.in
 */

$baseUrl = 'https://irme.in';
if (PHP_SAPI === 'cli' && !empty($argv[1])) {
    $baseUrl = (string) $argv[1];
} elseif (!empty($_GET['base'])) {
    $baseUrl = (string) $_GET['base'];
}

$baseUrl = rtrim($baseUrl, '/');
$paths = [
    '/sitemap.xml',
    '/sitemap-pages.xml',
    '/sitemap-courses.xml',
    '/sitemap-states.xml',
    '/sitemap-course-states.xml',
    '/sitemap-course-cities.xml',
];

function sitemap_test_fetch(string $url): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_USERAGENT => 'IRME-Sitemap-SelfTest/1.0',
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);

    if (!is_string($raw)) {
        return [
            'status' => $status,
            'content_type' => '',
            'xml_valid' => false,
            'url_count' => 0,
            'starts_with_xml_decl' => false,
            'error' => $err !== '' ? $err : 'No response body',
        ];
    }

    $headerBlob = substr($raw, 0, $headerSize);
    $body = substr($raw, $headerSize);
    $contentType = '';
    if (preg_match('/^Content-Type:\s*([^\r\n]+)/im', $headerBlob, $m)) {
        $contentType = trim((string) $m[1]);
    }

    $startsWithDecl = strncmp($body, '<?xml version="1.0" encoding="UTF-8"?>', 38) === 0;
    libxml_use_internal_errors(true);
    $xml = simplexml_load_string($body);
    $xmlErrors = libxml_get_errors();
    libxml_clear_errors();
    $xmlValid = $xml !== false;

    $urlCount = 0;
    if ($xmlValid && $xml instanceof SimpleXMLElement) {
        $root = $xml->getName();
        if ($root === 'urlset') {
            $urlCount = count($xml->url);
        } elseif ($root === 'sitemapindex') {
            $urlCount = count($xml->sitemap);
        }
    }

    return [
        'status' => $status,
        'content_type' => $contentType,
        'xml_valid' => $xmlValid,
        'url_count' => $urlCount,
        'starts_with_xml_decl' => $startsWithDecl,
        'error' => (!$xmlValid && !empty($xmlErrors)) ? trim((string) $xmlErrors[0]->message) : ($err ?: ''),
    ];
}

$results = [];
foreach ($paths as $path) {
    $url = $baseUrl . $path;
    $results[$path] = sitemap_test_fetch($url);
}

if (PHP_SAPI !== 'cli') {
    header('Content-Type: application/json; charset=UTF-8');
}
echo json_encode([
    'base' => $baseUrl,
    'checked_at_utc' => gmdate('c'),
    'results' => $results,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
echo PHP_EOL;
