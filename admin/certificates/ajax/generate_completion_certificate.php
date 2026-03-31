<?php
header('Content-Type: application/json');
include_once("../../include/config.php");

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    // Validate request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    // Validate required parameters
    $required_fields = ['student_id', 'course_id', 'session', 'duration', 'issue_date', 'action'];
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || empty($_POST[$field])) {
            throw new Exception("Missing required field: $field");
        }
    }

    // Sanitize inputs
    $student_id = mysqli_real_escape_string($conn, $_POST['student_id']);
    $course_id = mysqli_real_escape_string($conn, $_POST['course_id']);
    $session = mysqli_real_escape_string($conn, $_POST['session']);
    $duration = mysqli_real_escape_string($conn, $_POST['duration']);
    $issue_date = mysqli_real_escape_string($conn, $_POST['issue_date']);
    $validity_date = !empty($_POST['validity_date']) ? mysqli_real_escape_string($conn, $_POST['validity_date']) : null;

    // Validate student and course exist
    $studentCheck = mysqli_query($conn, "SELECT id, name FROM students WHERE id='$student_id' AND status=1");
    if (mysqli_num_rows($studentCheck) == 0) {
        throw new Exception('Invalid student selected');
    }
    
    $courseCheck = mysqli_query($conn, "SELECT id, coursename FROM course WHERE id='$course_id' AND status=1");
    if (mysqli_num_rows($courseCheck) == 0) {
        throw new Exception('Invalid course selected');
    }

    // Check if completion certificate already exists
    $existingCert = mysqli_query($conn, "
        SELECT id, certificate_serial_no 
        FROM certificate 
        WHERE student_id='$student_id' 
        AND course_id='$course_id' 
        AND certificate_type='completion'
    ");
    
    if (mysqli_num_rows($existingCert) > 0) {
        $existing = mysqli_fetch_assoc($existingCert);
        echo json_encode([
            'success' => false,
            'error_type' => 'already_exists',
            'message' => 'Completion certificate already exists for this student and course.',
            'certificate_id' => $existing['id'],
            'certificate_serial_no' => $existing['certificate_serial_no'] ?? null
        ]);
        exit;
    }

    // Validate date format
    if (!DateTime::createFromFormat('Y-m-d', $issue_date)) {
        throw new Exception('Invalid issue date format');
    }
    
    if ($validity_date && !DateTime::createFromFormat('Y-m-d', $validity_date)) {
        throw new Exception('Invalid validity date format');
    }

    // Generate unique certificate serial number
    do {
        $certificate_serial_no = "CERT" . str_pad(mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);
        $serialCheck = mysqli_query($conn, "SELECT id FROM certificate WHERE certificate_serial_no='$certificate_serial_no'");
    } while (mysqli_num_rows($serialCheck) > 0);

    // Begin transaction
    mysqli_begin_transaction($conn);

    try {
        // Insert completion certificate
        $insertQuery = "
            INSERT INTO certificate (
                student_id, 
                course_id, 
                session, 
                duration, 
                issue_date, 
                certificate_type, 
                certificate_serial_no, 
                validity_date,
                created_at,
                updated_at
            ) VALUES (
                '$student_id', 
                '$course_id', 
                '$session', 
                '$duration', 
                '$issue_date', 
                'completion', 
                '$certificate_serial_no', 
                " . ($validity_date ? "'$validity_date'" : "NULL") . ",
                NOW(),
                NOW()
            )
        ";

        if (!mysqli_query($conn, $insertQuery)) {
            throw new Exception('Database error: ' . mysqli_error($conn));
        }

        $certificate_id = mysqli_insert_id($conn);

        // Log the certificate generation
        $student_data = mysqli_fetch_assoc($studentCheck);
        $course_data = mysqli_fetch_assoc($courseCheck);
        
        // Create logs table if not exists
        mysqli_query($conn, "
            CREATE TABLE IF NOT EXISTS certificate_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                certificate_id INT,
                action VARCHAR(50),
                performed_by VARCHAR(100),
                details TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        $log_query = "
            INSERT INTO certificate_logs (
                certificate_id,
                action,
                performed_by,
                details,
                created_at
            ) VALUES (
                '$certificate_id',
                'generated',
                '" . ($_SESSION['aid'] ?? 'system') . "',
                'Completion certificate generated for " . $student_data['name'] . " in " . $course_data['coursename'] . "',
                NOW()
            )
        ";
        
        mysqli_query($conn, $log_query);

        // Commit transaction
        mysqli_commit($conn);

        echo json_encode([
            'success' => true,
            'message' => 'Completion certificate generated successfully!',
            'certificate_id' => $certificate_id,
            'serial_no' => $certificate_serial_no
        ]);

    } catch (Exception $e) {
        mysqli_rollback($conn);
        throw $e;
    }

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>