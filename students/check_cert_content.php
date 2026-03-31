<?php
// Set proper content type
header('Content-Type: text/html; charset=UTF-8');

echo "<h1>Certificate File Content Checker</h1>";

$filename = 'my_certificates.php';

if (file_exists($filename)) {
    echo "<h2>File: $filename</h2>";
    echo "<p style='color: green;'>✓ File exists</p>";
    
    // Get file info
    $filesize = filesize($filename);
    $fileperms = substr(sprintf('%o', fileperms($filename)), -4);
    $filemodified = date("Y-m-d H:i:s", filemtime($filename));
    
    echo "<h3>File Information:</h3>";
    echo "<ul>";
    echo "<li>Size: $filesize bytes</li>";
    echo "<li>Permissions: $fileperms</li>";
    echo "<li>Last modified: $filemodified</li>";
    echo "<li>Full path: " . realpath($filename) . "</li>";
    echo "</ul>";
    
    // Read file content
    $content = file_get_contents($filename);
    
    // Check for common issues
    echo "<h3>Content Checks:</h3>";
    echo "<ul>";
    
    // Check for PHP tags
    if (strpos($content, '<?php') !== false) {
        echo "<li style='color: green;'>✓ Contains PHP opening tag</li>";
    } else {
        echo "<li style='color: red;'>✗ Missing PHP opening tag</li>";
    }
    
    // Check for BOM
    $bom = substr($content, 0, 3);
    if ($bom === "\xEF\xBB\xBF") {
        echo "<li style='color: red;'>✗ UTF-8 BOM detected (this will cause 404 errors!)</li>";
        echo "<li>→ The file needs to be saved as UTF-8 WITHOUT BOM</li>";
    } else {
        echo "<li style='color: green;'>✓ No BOM detected</li>";
    }
    
    // Check for whitespace before PHP tag
    if ($content[0] !== '<') {
        echo "<li style='color: red;'>✗ Whitespace or characters before PHP tag detected</li>";
    } else {
        echo "<li style='color: green;'>✓ No whitespace before PHP tag</li>";
    }
    
    // Check encoding
    $encoding = mb_detect_encoding($content, ['UTF-8', 'ISO-8859-1', 'Windows-1252'], true);
    echo "<li>File encoding: $encoding</li>";
    
    echo "</ul>";
    
    // Show first and last parts of file
    echo "<h3>File Content Preview:</h3>";
    
    echo "<h4>First 500 characters:</h4>";
    echo "<pre style='background: #f0f0f0; padding: 10px; border: 1px solid #ccc;'>";
    echo htmlspecialchars(substr($content, 0, 500));
    echo "</pre>";
    
    echo "<h4>Last 500 characters:</h4>";
    echo "<pre style='background: #f0f0f0; padding: 10px; border: 1px solid #ccc;'>";
    echo htmlspecialchars(substr($content, -500));
    echo "</pre>";
    
    // Show hex dump of first 50 bytes to detect hidden characters
    echo "<h3>Hex dump of first 50 bytes (to detect hidden characters):</h3>";
    echo "<pre style='background: #f0f0f0; padding: 10px; border: 1px solid #ccc; font-family: monospace;'>";
    $hex = bin2hex(substr($content, 0, 50));
    $hex_formatted = chunk_split($hex, 2, ' ');
    echo $hex_formatted . "\n";
    
    // Show ASCII representation
    echo "\nASCII: ";
    for ($i = 0; $i < min(50, strlen($content)); $i++) {
        $char = $content[$i];
        echo ctype_print($char) ? $char : '.';
    }
    echo "</pre>";
    
    // Try to parse the file
    echo "<h3>PHP Syntax Check:</h3>";
    $syntax_check = shell_exec('php -l ' . escapeshellarg($filename) . ' 2>&1');
    if ($syntax_check) {
        echo "<pre style='background: #f0f0f0; padding: 10px; border: 1px solid #ccc;'>";
        echo htmlspecialchars($syntax_check);
        echo "</pre>";
    }
    
} else {
    echo "<p style='color: red;'>✗ File $filename does not exist!</p>";
}

// Compare with working file
echo "<h2>Comparison with my_marksheets.php</h2>";
if (file_exists('my_marksheets.php')) {
    echo "<p style='color: green;'>✓ my_marksheets.php exists</p>";
    
    $working_content = file_get_contents('my_marksheets.php');
    $working_bom = substr($working_content, 0, 3);
    
    echo "<ul>";
    echo "<li>my_marksheets.php size: " . filesize('my_marksheets.php') . " bytes</li>";
    echo "<li>my_marksheets.php BOM: " . ($working_bom === "\xEF\xBB\xBF" ? "Present" : "Not present") . "</li>";
    echo "<li>my_marksheets.php encoding: " . mb_detect_encoding($working_content, ['UTF-8', 'ISO-8859-1', 'Windows-1252'], true) . "</li>";
    echo "</ul>";
    
    echo "<h4>First 50 bytes of my_marksheets.php (hex):</h4>";
    echo "<pre style='background: #f0f0f0; padding: 10px; border: 1px solid #ccc; font-family: monospace;'>";
    $hex2 = bin2hex(substr($working_content, 0, 50));
    echo chunk_split($hex2, 2, ' ');
    echo "</pre>";
}

// Suggest solutions
echo "<h2>Common Solutions:</h2>";
echo "<ol>";
echo "<li><strong>If BOM is detected:</strong> Open the file in a text editor like Notepad++, go to Encoding menu, and select 'UTF-8 without BOM', then save.</li>";
echo "<li><strong>If syntax error:</strong> Fix the PHP syntax error shown above.</li>";
echo "<li><strong>If encoding issue:</strong> Convert the file to UTF-8 encoding.</li>";
echo "<li><strong>If file doesn't exist:</strong> Make sure you uploaded it to the correct directory.</li>";
echo "</ol>";
?>