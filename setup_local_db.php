<?php
/**
 * Local Database Setup Script
 * Run this once in your browser to create the irmein_web database and basic tables
 * http://localhost/irme.in/setup_local_db.php
 */

// Connect to MySQL without selecting a database
$conn = mysqli_connect("localhost", "root", "") or die("Connection failed: " . mysqli_connect_error());

// Create database if it doesn't exist
$sql = "CREATE DATABASE IF NOT EXISTS irmein_web";
if (mysqli_query($conn, $sql)) {
    echo "<p style='color: green;'><strong>✓ Database 'irmein_web' created or already exists.</strong></p>";
} else {
    echo "<p style='color: red;'><strong>✗ Error creating database:</strong> " . mysqli_error($conn) . "</p>";
    exit;
}

// Select the database
mysqli_select_db($conn, "irmein_web") or die("Error selecting database: " . mysqli_error($conn));

// Create tables (basic structure - add more as needed)

// 1. Users table (for students/registration)
$sql_users = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    phone VARCHAR(20),
    password VARCHAR(255),
    course VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $sql_users)) {
    echo "<p style='color: green;'><strong>✓ Table 'users' created or already exists.</strong></p>";
} else {
    echo "<p style='color: red;'><strong>✗ Error creating users table:</strong> " . mysqli_error($conn) . "</p>";
}

// 2. Enquiries table (for contact form submissions)
$sql_enquiries = "CREATE TABLE IF NOT EXISTS enquiries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    subject VARCHAR(255),
    message LONGTEXT,
    course VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $sql_enquiries)) {
    echo "<p style='color: green;'><strong>✓ Table 'enquiries' created or already exists.</strong></p>";
} else {
    echo "<p style='color: red;'><strong>✗ Error creating enquiries table:</strong> " . mysqli_error($conn) . "</p>";
}

// 3. Admin users table
$sql_admin = "CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $sql_admin)) {
    echo "<p style='color: green;'><strong>✓ Table 'admin' created or already exists.</strong></p>";
} else {
    echo "<p style='color: red;'><strong>✗ Error creating admin table:</strong> " . mysqli_error($conn) . "</p>";
}

// 4. Courses table
$sql_courses = "CREATE TABLE IF NOT EXISTS courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_name VARCHAR(255) NOT NULL,
    course_code VARCHAR(50) UNIQUE,
    description LONGTEXT,
    duration VARCHAR(50),
    fee DECIMAL(10, 2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $sql_courses)) {
    echo "<p style='color: green;'><strong>✓ Table 'courses' created or already exists.</strong></p>";
} else {
    echo "<p style='color: red;'><strong>✗ Error creating courses table:</strong> " . mysqli_error($conn) . "</p>";
}

// 5. Payments table
$sql_payments = "CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    amount DECIMAL(10, 2),
    payment_id VARCHAR(100),
    status VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
)";

if (mysqli_query($conn, $sql_payments)) {
    echo "<p style='color: green;'><strong>✓ Table 'payments' created or already exists.</strong></p>";
} else {
    echo "<p style='color: red;'><strong>✗ Error creating payments table:</strong> " . mysqli_error($conn) . "</p>";
}

mysqli_close($conn);

echo "<hr>";
echo "<h2 style='color: #004aad;'>Database Setup Complete!</h2>";
echo "<p><strong>Next Steps:</strong></p>";
echo "<ul>";
echo "<li>Now you can access <a href='http://localhost/irme.in/contact.php'>http://localhost/irme.in/contact.php</a> without DB errors.</li>";
echo "<li>For production, ensure the database credentials in <code>include/config.php</code> match your live server setup.</li>";
echo "<li>You can delete this setup file once done: <code>setup_local_db.php</code></li>";
echo "</ul>";
?>
