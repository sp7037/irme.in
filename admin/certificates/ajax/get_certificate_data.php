<?php
include_once("../../include/config.php");

if (isset($_GET['id'])) {
    $cert_id = mysqli_real_escape_string($conn, $_GET['id']);
    
    $query = "SELECT * FROM certificate WHERE id = '$cert_id'";
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $certificate = mysqli_fetch_assoc($result);
        echo json_encode(['success' => true, 'certificate' => $certificate]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Certificate not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}
?>