<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include_once("../../include/config.php");

// Set JSON header
header('Content-Type: application/json');

// Check if Admin is logged in
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

try {
    $coursesQuery = "SELECT id, coursename FROM course WHERE status = 1 ORDER BY coursename";
    $result = mysqli_query($conn, $coursesQuery);
    
    if (!$result) {
        throw new Exception('Error fetching courses: ' . mysqli_error($conn));
    }
    
    $courses = [];
    while ($course = mysqli_fetch_assoc($result)) {
        $courses[] = $course;
    }
    
    echo json_encode([
        'success' => true,
        'data' => $courses
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>