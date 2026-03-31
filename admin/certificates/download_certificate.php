<?php
session_start();
include_once("../include/config.php");

// Check if Admin is logged in
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header("location:../index.php");
    exit();
}

if (!isset($_GET['id']) || !isset($_GET['type'])) {
    die("Invalid certificate request");
}

$cert_id = mysqli_real_escape_string($conn, $_GET['id']);
$cert_type = mysqli_real_escape_string($conn, $_GET['type']);

// Fetch certificate data with student and course information
$query = "
    SELECT c.*, 
           s.name as student_name,
           s.username as enrollment_no, 
           s.email, 
           s.father_name,
           s.address,
           co.coursename, 
           co.course_code
    FROM certificate c 
    JOIN students s ON c.student_id = s.id 
    JOIN course co ON c.course_id = co.id 
    WHERE c.id = '$cert_id' 
    AND c.certificate_type = '$cert_type'
";

$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    die("Certificate not found");
}

$cert = mysqli_fetch_assoc($result);

// Generate filename
$filename = ucfirst($cert_type) . "_Certificate_" . $cert['student_name'] . "_" . date('Y-m-d') . ".pdf";
$filename = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $filename);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= ucfirst($cert_type) ?> Certificate - <?= htmlspecialchars($cert['student_name']) ?></title>
    <style>
        @page {
            size: A4 landscape;
            margin: 0.5in;
        }
        
        body {
            font-family: 'Times New Roman', serif;
            margin: 0;
            padding: 20px;
            background: white;
            color: #333;
        }
        
        .certificate-container {
            max-width: 100%;
            margin: 0 auto;
            background: white;
            border: 15px solid #1e3d59;
            padding: 40px;
            position: relative;
            min-height: 600px;
        }
        
        .certificate-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .institute-logo {
            width: 80px;
            height: 80px;
            margin: 0 auto 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            font-weight: bold;
        }
        
        .institute-name {
            font-size: 28px;
            font-weight: bold;
            color: #1e3d59;
            margin-bottom: 5px;
        }
        
        .institute-subtitle {
            font-size: 14px;
            color: #666;
            margin-bottom: 20px;
        }
        
        .certificate-title {
            font-size: 36px;
            font-weight: bold;
            color: #8B4513;
            margin-bottom: 20px;
            text-decoration: underline;
        }
        
        .certificate-body {
            font-size: 16px;
            line-height: 1.8;
            text-align: justify;
            margin-bottom: 30px;
        }
        
        .student-name {
            font-size: 24px;
            font-weight: bold;
            color: #1e3d59;
            text-decoration: underline;
            display: inline-block;
            margin: 0 10px;
        }
        
        .course-name {