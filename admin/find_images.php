<?php
// Create this file in your admin folder and run it to find your images
// This will help us locate exactly where your images are stored

function scanForImages($dir, $depth = 0, $maxDepth = 3) {
    $images = [];
    if ($depth > $maxDepth) return $images;
    
    if (is_dir($dir)) {
        $files = scandir($dir);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            
            $fullPath = $dir . '/' . $file;
            if (is_dir($fullPath)) {
                $images = array_merge($images, scanForImages($fullPath, $depth + 1, $maxDepth));
            } elseif (is_file($fullPath)) {
                $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                if (in_array($extension, ['png', 'jpg', 'jpeg', 'gif'])) {
                    // Convert absolute path to relative path from document root
                    $relativePath = str_replace($_SERVER['DOCUMENT_ROOT'], '', $fullPath);
                    $relativePath = ltrim($relativePath, '/');
                    $images[] = $relativePath;
                }
            }
        }
    }
    return $images;
}

// Scan from document root
$allImages = scanForImages($_SERVER['DOCUMENT_ROOT']);

// Filter for specific images we need
$neededImages = [
    'qr_code_scanner.png',
    'tarbiyat.png', 
    'who.png',
    'prepared.png',
    'registrar.png',
    'ragistrar.png', // Alternative spelling
    'Irme_Stamp.png'
];

echo "<h2>Image Location Scanner</h2>";
echo "<h3>Looking for these images:</h3>";

foreach ($neededImages as $imageName) {
    echo "<h4>$imageName</h4>";
    $found = false;
    
    foreach ($allImages as $imagePath) {
        if (strpos(basename($imagePath), $imageName) !== false) {
            echo "✅ Found: <strong>$imagePath</strong><br>";
            $found = true;
        }
    }
    
    if (!$found) {
        echo "❌ Not found<br>";
    }
    echo "<br>";
}

echo "<hr>";
echo "<h3>All Images Found (first 50):</h3>";
foreach (array_slice($allImages, 0, 50) as $imagePath) {
    echo $imagePath . "<br>";
}

if (count($allImages) > 50) {
    echo "<br><em>... and " . (count($allImages) - 50) . " more images</em>";
}
?>