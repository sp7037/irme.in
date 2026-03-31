<?php
session_start();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Page</title>
</head>
<body>
    <h1>Test Page Working!</h1>
    <p>Current directory: <?= __DIR__ ?></p>
    <p>Current file: <?= __FILE__ ?></p>
    <p>Session data:</p>
    <pre><?php print_r($_SESSION); ?></pre>
    
    <p>If you can see this, the file location is correct!</p>
    
    <p><a href="my_certificates.php">Try My Certificates Page</a></p>
    <p><a href="dashboard.php">Back to Dashboard</a></p>
</body>
</html>