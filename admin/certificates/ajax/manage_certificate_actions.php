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
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $cert_id = isset($_POST['cert_id']) ? (int)$_POST['cert_id'] : 0;

    if (!$cert_id) {
        throw new Exception('Certificate ID is required');
    }

    switch ($action) {
        case 'delete_certificate':
            // Soft delete - update status instead of actual deletion
            $deleteQuery = "UPDATE certificate SET status = 'deleted', updated_at = NOW() WHERE id = ?";
            $stmt = mysqli_prepare($conn, $deleteQuery);
            
            if (!$stmt) {
                throw new Exception('Error preparing delete statement: ' . mysqli_error($conn));
            }
            
            mysqli_stmt_bind_param($stmt, "i", $cert_id);
            
            if (mysqli_stmt_execute($stmt)) {
                echo json_encode(['success' => true, 'message' => 'Certificate deleted successfully']);
            } else {
                throw new Exception('Error deleting certificate: ' . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);
            break;

        case 'regenerate_certificate':
            // Update the certificate with new issue date
            $updateQuery = "UPDATE certificate SET issue_date = NOW(), updated_at = NOW() WHERE id = ?";
            $stmt = mysqli_prepare($conn, $updateQuery);
            
            if (!$stmt) {
                throw new Exception('Error preparing update statement: ' . mysqli_error($conn));
            }
            
            mysqli_stmt_bind_param($stmt, "i", $cert_id);
            
            if (mysqli_stmt_execute($stmt)) {
                echo json_encode(['success' => true, 'message' => 'Certificate regenerated successfully']);
            } else {
                throw new Exception('Error regenerating certificate: ' . mysqli_stmt_error($stmt));
            }
            mysqli_stmt_close($stmt);
            break;

        default:
            throw new Exception('Invalid action specified');
    }

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>