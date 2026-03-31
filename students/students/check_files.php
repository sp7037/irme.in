<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set proper content type
header('Content-Type: text/html; charset=UTF-8');

echo "<h1>Directory Diagnostic Tool</h1>";
echo "<p>Current Date/Time: " . date('Y-m-d H:i:s') . "</p>";

// Current directory info
echo "<h2>Current Directory Information</h2>";
echo "<p><strong>Current Directory:</strong> " . __DIR__ . "</p>";
echo "<p><strong>Current File:</strong> " . __FILE__ . "</p>";
echo "<p><strong>Document Root:</strong> " . $_SERVER['DOCUMENT_ROOT'] . "</p>";
echo "<p><strong>Script Name:</strong> " . $_SERVER['SCRIPT_NAME'] . "</p>";
echo "<p><strong>Request URI:</strong> " . $_SERVER['REQUEST_URI'] . "</p>";

// List all files in current directory
echo "<h2>Files in Current Directory</h2>";
echo "<table border='1' cellpadding='5' cellspacing='0'>";
echo "<tr><th>Filename</th><th>Type</th><th>Size</th><th>Permissions</th><th>Last Modified</th><th>Owner</th></tr>";

$files = scandir(__DIR__);
foreach ($files as $file) {
    if ($file != "." && $file != "..") {
        $filepath = __DIR__ . "/" . $file;
        $fileperms = substr(sprintf('%o', fileperms($filepath)), -4);
        $filesize = is_dir($filepath) ? '-' : filesize($filepath) . ' bytes';
        $filetype = is_dir($filepath) ? 'Directory' : 'File';
        $fileowner = function_exists('posix_getpwuid') ? posix_getpwuid(fileowner($filepath))['name'] : fileowner($filepath);
        $filemodified = date("Y-m-d H:i:s", filemtime($filepath));
        
        // Highlight my_certificates.php
        $style = ($file == 'my_certificates.php') ? "style='background-color: yellow;'" : "";
        
        echo "<tr $style>";
        echo "<td>$file</td>";
        echo "<td>$filetype</td>";
        echo "<td>$filesize</td>";
        echo "<td>$fileperms</td>";
        echo "<td>$filemodified</td>";
        echo "<td>$fileowner</td>";
        echo "</tr>";
    }
}
echo "</table>";

// Check specific files
echo "<h2>Specific File Checks</h2>";
$files_to_check = [
    'my_certificates.php',
    'my_marksheets.php',
    'dashboard.php',
    'index.php',
    'include/config.php'
];

foreach ($files_to_check as $file) {
    $filepath = __DIR__ . "/" . $file;
    echo "<h3>Checking: $file</h3>";
    
    if (file_exists($filepath)) {
        echo "<p style='color: green;'>✓ File exists</p>";
        echo "<ul>";
        echo "<li>Full path: " . realpath($filepath) . "</li>";
        echo "<li>Is readable: " . (is_readable($filepath) ? 'Yes' : 'No') . "</li>";
        echo "<li>Is writable: " . (is_writable($filepath) ? 'Yes' : 'No') . "</li>";
        echo "<li>File size: " . filesize($filepath) . " bytes</li>";
        echo "<li>MD5 hash: " . md5_file($filepath) . "</li>";
        
        // Show first few lines of the file
        if (strpos($file, '.php') !== false) {
            echo "<li>First 200 characters:<br><pre style='background: #f0f0f0; padding: 10px;'>";
            echo htmlspecialchars(substr(file_get_contents($filepath), 0, 200)) . "...</pre></li>";
        }
        echo "</ul>";
    } else {
        echo "<p style='color: red;'>✗ File does not exist</p>";
    }
}

// Check if we can create files
echo "<h2>Write Permission Test</h2>";
$test_filename = "test_write_" . time() . ".txt";
$test_content = "This is a test file created at " . date('Y-m-d H:i:s');

if (file_put_contents($test_filename, $test_content) !== false) {
    echo "<p style='color: green;'>✓ Successfully created test file: $test_filename</p>";
    unlink($test_filename); // Clean up
    echo "<p>Test file deleted.</p>";
} else {
    echo "<p style='color: red;'>✗ Cannot create files in this directory</p>";
}

// Check PHP configuration
echo "<h2>PHP Configuration</h2>";
echo "<ul>";
echo "<li>PHP Version: " . phpversion() . "</li>";
echo "<li>Server Software: " . $_SERVER['SERVER_SOFTWARE'] . "</li>";
echo "<li>Operating System: " . PHP_OS . "</li>";
echo "<li>Max Execution Time: " . ini_get('max_execution_time') . " seconds</li>";
echo "<li>Memory Limit: " . ini_get('memory_limit') . "</li>";
echo "<li>Upload Max Filesize: " . ini_get('upload_max_filesize') . "</li>";
echo "<li>Post Max Size: " . ini_get('post_max_size') . "</li>";
echo "</ul>";

// Check .htaccess
echo "<h2>.htaccess Check</h2>";
$htaccess_path = __DIR__ . "/.htaccess";
if (file_exists($htaccess_path)) {
    echo "<p style='color: orange;'>⚠ .htaccess file found</p>";
    echo "<pre style='background: #f0f0f0; padding: 10px;'>";
    echo htmlspecialchars(file_get_contents($htaccess_path));
    echo "</pre>";
} else {
    echo "<p style='color: green;'>✓ No .htaccess file in current directory</p>";
}

// Check parent directory .htaccess
$parent_htaccess = dirname(__DIR__) . "/.htaccess";
if (file_exists($parent_htaccess)) {
    echo "<p style='color: orange;'>⚠ .htaccess file found in parent directory</p>";
    echo "<pre style='background: #f0f0f0; padding: 10px;'>";
    echo htmlspecialchars(file_get_contents($parent_htaccess));
    echo "</pre>";
}

// Try to access my_certificates.php via different methods
echo "<h2>Access Tests for my_certificates.php</h2>";

// Test 1: Direct file inclusion
echo "<h3>Test 1: Include Test</h3>";
if (file_exists('my_certificates.php')) {
    echo "<p style='color: green;'>✓ File exists for inclusion</p>";
    
    // Check if it's valid PHP
    $content = file_get_contents('my_certificates.php');
    if (strpos($content, '<?php') !== false) {
        echo "<p style='color: green;'>✓ File contains PHP opening tag</p>";
    } else {
        echo "<p style='color: red;'>✗ File does not contain PHP opening tag</p>";
    }
    
    // Check for BOM
    $bom = substr($content, 0, 3);
    if ($bom === "\xEF\xBB\xBF") {
        echo "<p style='color: red;'>✗ File contains UTF-8 BOM (this can cause issues)</p>";
    } else {
        echo "<p style='color: green;'>✓ No BOM detected</p>";
    }
} else {
    echo "<p style='color: red;'>✗ Cannot find file for inclusion</p>";
}

// Test 2: URL construction
echo "<h3>Test 2: URL Tests</h3>";
$base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'];
$dir_url = dirname($_SERVER['SCRIPT_NAME']);
$cert_url = $base_url . $dir_url . "/my_certificates.php";

echo "<p>Constructed URL: <a href='$cert_url' target='_blank'>$cert_url</a></p>";

// Additional debugging info
echo "<h2>Additional Debugging</h2>";
echo "<pre>";
echo "SERVER array (relevant parts):\n";
$relevant_keys = ['REQUEST_URI', 'SCRIPT_NAME', 'PHP_SELF', 'DOCUMENT_ROOT', 'SCRIPT_FILENAME'];
foreach ($relevant_keys as $key) {
    if (isset($_SERVER[$key])) {
        echo "$key: " . $_SERVER[$key] . "\n";
    }
}
echo "</pre>";

// Create a test link
echo "<h2>Direct Links Test</h2>";
echo "<p>Click these links to test access:</p>";
echo "<ul>";
echo "<li><a href='my_certificates.php'>Relative link to my_certificates.php</a></li>";
echo "<li><a href='./my_certificates.php'>Relative link with ./ to my_certificates.php</a></li>";
echo "<li><a href='" . $cert_url . "'>Absolute link to my_certificates.php</a></li>";
echo "<li><a href='my_marksheets.php'>Link to my_marksheets.php (working file)</a></li>";
echo "</ul>";

echo "<hr>";
echo "<p><strong>Script completed successfully!</strong></p>";
?>