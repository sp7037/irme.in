<?php
session_start();
include_once("../include/config.php");

// Check admin access
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

if (!isset($_GET['course_id']) || empty($_GET['course_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Course ID required']);
    exit();
}

$course_id = (int)$_GET['course_id'];

// Fetch students for the selected course
$query = "SELECT id, name, username FROM students WHERE courseid = ? AND status = 1 ORDER BY name";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $course_id);
$stmt->execute();
$result = $stmt->get_result();

$students = [];
while ($row = $result->fetch_assoc()) {
    $students[] = $row;
}

header('Content-Type: application/json');
echo json_encode($students);
?>