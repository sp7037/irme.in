<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json'); // Ensure JSON output only

include_once("include/config.php");

if (!isset($_POST['reg_no']) || empty($_POST['reg_no'])) {
    echo json_encode(["success" => false, "message" => "Missing Registration Number"]);
    exit;
}

// ✅ Debug: Capture incoming POST data
$reg_no = mysqli_real_escape_string($conn, trim($_POST['reg_no']));
file_put_contents("debug_log.txt", "Received Reg No: " . $reg_no . "\n", FILE_APPEND);

// ✅ Fetch Student & Certificate Data
$query = mysqli_query($conn, "
    SELECT s.name, s.address, c.coursename, 
           cert.certificate_serial_no, cert.validity_date
    FROM students s
    LEFT JOIN course c ON s.courseid = c.id
    LEFT JOIN certificate cert ON s.id = cert.student_id AND cert.certificate_type = 'council'
    WHERE s.username = '$reg_no' OR cert.council_reg_no = '$reg_no'
");


if (!$query) {
    echo json_encode(["success" => false, "message" => "Database Error: " . mysqli_error($conn)]);
    exit;
}

if (mysqli_num_rows($query) > 0) {
    $data = mysqli_fetch_assoc($query);
    echo json_encode([
        "success" => true,
        "name" => $data['name'],
        "address" => $data['address'],
        "course" => $data['coursename'],
        "cert_serial" => $data['certificate_serial_no'],
        "valid_until" => $data['validity_date']
    ]);
} else {
    echo json_encode(["success" => false, "message" => "No student found with this Registration Number."]);
}
?>
