<?php
ob_start();
session_start();
include_once("include/config.php");

header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Debugging: Capture all received data
file_put_contents("debug_log.txt", "Received POST: " . print_r($_POST, true) . "\n", FILE_APPEND);

// Ensure that the request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Invalid request method']);
    exit();
}

// Check if student_id and course_id are set
if (!isset($_POST['student_id']) || !isset($_POST['course_id'])) {
    echo json_encode(['error' => 'Missing parameters: student_id or course_id']);
    exit();
}

// Sanitize input
$student_id = mysqli_real_escape_string($conn, $_POST['student_id']);
$course_id = mysqli_real_escape_string($conn, $_POST['course_id']);

if (empty($student_id) || empty($course_id)) {
    echo json_encode(['error' => 'Invalid input parameters']);
    exit();
}

// Debugging: Log processed values
file_put_contents("debug_log.txt", "Processed: Student ID = $student_id, Course ID = $course_id\n", FILE_APPEND);

// Fetch certificate data
$query = "SELECT * FROM certificate WHERE student_id = '$student_id' AND course_id = '$course_id'";
$result = mysqli_query($conn, $query);

if (!$result) {
    echo json_encode(['error' => 'Database error: ' . mysqli_error($conn)]);
    exit();
}

// If certificate exists
if (mysqli_num_rows($result) > 0) {
    $cert = mysqli_fetch_assoc($result);
    echo json_encode([
        'exists' => true,
        'session' => $cert['session'],
        'duration' => $cert['duration'],
        'issue_date' => $cert['issue_date']
    ]);
} else {
    echo json_encode(['exists' => false]);
}
?>
