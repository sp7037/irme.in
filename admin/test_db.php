<?php
include_once("include/config.php");

echo "<!DOCTYPE html><html><head><title>DB Test</title></head><body>";
echo "<h1>Database Connection Test</h1>";

// Test connection
if ($conn->connect_error) {
    die("<p style='color:red'>Connection failed: " . $conn->connect_error . "</p>");
} else {
    echo "<p style='color:green'>Database connection successful!</p>";
}

// Test simple query
$result = $conn->query("SHOW TABLES");
if ($result) {
    echo "<h2>Database Tables:</h2><ul>";
    while ($row = $result->fetch_array()) {
        echo "<li>" . $row[0] . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color:red'>Query failed: " . $conn->error . "</p>";
}

echo "</body></html>";