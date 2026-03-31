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
    // Get parameters
    $search = isset($_POST['search']) ? mysqli_real_escape_string($conn, $_POST['search']) : '';
    $filter_type = isset($_POST['filter_type']) ? mysqli_real_escape_string($conn, $_POST['filter_type']) : '';
    $filter_course = isset($_POST['filter_course']) ? mysqli_real_escape_string($conn, $_POST['filter_course']) : '';
    $page = isset($_POST['page']) ? (int)$_POST['page'] : 1;
    $limit = isset($_POST['limit']) ? (int)$_POST['limit'] : 20;
    $offset = ($page - 1) * $limit;

    // Build where clause
    $whereClause = "WHERE c.id IS NOT NULL";
    if ($search) {
        $whereClause .= " AND (s.name LIKE '%$search%' OR s.username LIKE '%$search%' OR c.certificate_serial_no LIKE '%$search%' OR c.council_reg_no LIKE '%$search%')";
    }
    if ($filter_type) {
        $whereClause .= " AND c.certificate_type = '$filter_type'";
    }
    if ($filter_course) {
        $whereClause .= " AND c.course_id = '$filter_course'";
    }

    // Add condition to exclude deleted certificates
    $whereClause .= " AND (c.status IS NULL OR c.status != 'deleted')";

    // Count total records
    $countQuery = "
        SELECT COUNT(*) as total 
        FROM certificate c 
        JOIN students s ON c.student_id = s.id 
        JOIN course co ON c.course_id = co.id 
        $whereClause
    ";
    $countResult = mysqli_query($conn, $countQuery);
    
    if (!$countResult) {
        throw new Exception("Error counting certificates: " . mysqli_error($conn));
    }
    
    $totalRecords = mysqli_fetch_assoc($countResult)['total'];
    $totalPages = ceil($totalRecords / $limit);

    // Fetch certificates
    $certificatesQuery = "
        SELECT c.*, 
               s.name as student_name, 
               s.username as enrollment_no, 
               s.email,
               co.coursename
        FROM certificate c 
        JOIN students s ON c.student_id = s.id 
        JOIN course co ON c.course_id = co.id 
        $whereClause
        ORDER BY c.created_at DESC 
        LIMIT $limit OFFSET $offset
    ";
    
    $certificates = mysqli_query($conn, $certificatesQuery);
    
    if (!$certificates) {
        throw new Exception("Error fetching certificates: " . mysqli_error($conn));
    }

    $certificateList = [];
    while ($cert = mysqli_fetch_assoc($certificates)) {
        $certificateList[] = $cert;
    }

    $response = [
        'success' => true,
        'data' => [
            'certificates' => $certificateList,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => $totalPages,
                'total' => $totalRecords,
                'limit' => $limit
            ]
        ]
    ];

    echo json_encode($response);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>