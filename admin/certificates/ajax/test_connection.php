<?php
// Simple diagnostic file to test AJAX connectivity
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set JSON header
header('Content-Type: application/json');

// Log basic info
error_log("test_connection.php called at " . date('Y-m-d H:i:s'));

// Check if session works
session_start();

// Check if config file exists
$config_path = "../../include/config.php";
$config_exists = file_exists($config_path);

// Try to include config
if ($config_exists) {
    include_once($config_path);
}

// Check database connection if config was loaded
$db_connected = false;
if (isset($conn)) {
    $db_connected = mysqli_ping($conn);
}

// Check if admin is logged in
$admin_logged_in = isset($_SESSION['aid']) && !empty($_SESSION['aid']);

// Response data
$response = [
    'success' => true,
    'timestamp' => date('Y-m-d H:i:s'),
    'diagnostics' => [
        'php_version' => phpversion(),
        'config_file_exists' => $config_exists,
        'config_path' => $config_path,
        'database_connected' => $db_connected,
        'admin_logged_in' => $admin_logged_in,
        'session_id' => session_id(),
        'request_method' => $_SERVER['REQUEST_METHOD'],
        'post_data' => $_POST,
        'get_data' => $_GET,
        'current_directory' => __DIR__,
        'script_filename' => __FILE__
    ]
];

// If admin is logged in and DB is connected, test a simple query
if ($admin_logged_in && $db_connected) {
    try {
        $test_query = "SELECT COUNT(*) as count FROM certificate LIMIT 1";
        $result = mysqli_query($conn, $test_query);
        if ($result) {
            $response['diagnostics']['test_query_success'] = true;
            $response['diagnostics']['certificate_count'] = mysqli_fetch_assoc($result)['count'];
        } else {
            $response['diagnostics']['test_query_success'] = false;
            $response['diagnostics']['test_query_error'] = mysqli_error($conn);
        }
    } catch (Exception $e) {
        $response['diagnostics']['test_query_success'] = false;
        $response['diagnostics']['test_query_error'] = $e->getMessage();
    }
}

// Log the response
error_log("test_connection.php response: " . json_encode($response));

// Output JSON response
echo json_encode($response, JSON_PRETTY_PRINT);
?>