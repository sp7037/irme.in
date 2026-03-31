<?php
// Test if images exist and can be served
$imagePath = __DIR__ . '/images/course/CMS_ED.svg';
$webPath = '/images/course/CMS_ED.svg';

echo "=== IMAGE SERVING TEST ===\n\n";

// Check if file exists
if (file_exists($imagePath)) {
    echo "✓ File exists: $imagePath\n";
    echo "  File size: " . filesize($imagePath) . " bytes\n";
    echo "  File readable: " . (is_readable($imagePath) ? "Yes" : "No") . "\n";
    echo "  File type: " . mime_content_type($imagePath) . "\n";
} else {
    echo "✗ File NOT found: $imagePath\n";
}

echo "\nWeb Path: $webPath\n";
echo "Base URL: http://localhost/irme.in\n";
echo "Full Image URL: http://localhost/irme.in" . $webPath . "\n";

// Test all course images
echo "\n=== COURSE IMAGES ===\n";
$courseImages = ['CMS_ED', 'DNYS', 'BPT', 'BNYS', 'BEMS', 'BAMS'];
foreach ($courseImages as $img) {
    $path = __DIR__ . '/images/course/' . $img . '.svg';
    $exists = file_exists($path) ? '✓' : '✗';
    echo "$exists /images/course/$img.svg\n";
}

// Test all logo images
echo "\n=== LOGO IMAGES ===\n";
$logos = ['who-logo', 'irma-logo', 'Tarbiyat_Sociotech_Foundation', 'Asian_International_University', 'sikkim_skill_university', 'Sunrise_University'];
foreach ($logos as $logo) {
    $path = __DIR__ . '/images/logos/' . $logo . '.svg';
    $exists = file_exists($path) ? '✓' : '✗';
    echo "$exists /images/logos/$logo.svg\n";
}

?>
