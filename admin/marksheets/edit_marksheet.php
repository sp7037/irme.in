<?php
// Enable detailed error reporting at the very top
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session before accessing session variables
session_start();
ob_start();

include_once("../include/config.php");

// Check database connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check admin access
if (!isset($_SESSION['aid']) || empty($_SESSION['aid']) || !isset($_SESSION['type']) || empty($_SESSION['type'])) {
    header("location:../index.php");
    exit();
}

/**
 * Subjects JSON may omit "order" (legacy rows). The edit form maps rows to slots 1..10 by order.
 */
function marksheet_subjects_for_edit_form($subjects) {
    if (!is_array($subjects)) {
        return [];
    }
    $out = [];
    $slot = 1;
    foreach ($subjects as $sub) {
        if (!is_array($sub)) {
            continue;
        }
        $sub['order'] = $slot++;
        $out[] = $sub;
    }
    return $out;
}

// Get marksheet ID
$marksheet_id = (int)($_GET['id'] ?? 0);
if (!$marksheet_id) {
    header("location:generate_marksheet.php");
    exit();
}

// Initialize messages
$successMsg = "";
$errorMsg = "";

// Fetch existing marksheet data
$stmt = $conn->prepare("SELECT m.*, s.name as student_name, s.username as student_username, c.coursename 
                        FROM marksheet m 
                        JOIN students s ON m.student_id = s.id 
                        JOIN course c ON m.course_id = c.id 
                        WHERE m.id = ?");
$stmt->bind_param("i", $marksheet_id);
$stmt->execute();
$existing_marksheet = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$existing_marksheet) {
    $_SESSION['error'] = "Marksheet not found";
    header("location:generate_marksheet.php");
    exit();
}

// Decode existing subjects data
$existing_subjects = json_decode($existing_marksheet['subjects_data'], true);
$existing_subjects = marksheet_subjects_for_edit_form($existing_subjects);

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'update_marksheet') {
        $student_id = (int)$_POST['student_id'];
        $course_id = (int)$_POST['course_id'];
        $semester = trim($_POST['semester']);
        $academic_year = trim($_POST['academic_year']);
        $session = trim($_POST['session']);
        $exam_date = trim($_POST['exam_date']);
        $issue_date = trim($_POST['issue_date']);
        $marksheet_serial_no = trim($_POST['marksheet_serial_no']);

        // Validate required fields
        $errors = [];
        if (empty($student_id)) $errors[] = "Student selection is required";
        if (empty($course_id)) $errors[] = "Course selection is required";
        if (empty($semester)) $errors[] = "Semester is required";
        if (empty($academic_year)) $errors[] = "Academic year is required";
        if (empty($session)) $errors[] = "Session is required";
        if (empty($exam_date)) $errors[] = "Exam date is required";
        if (empty($issue_date)) $errors[] = "Issue date is required";
        if (empty($marksheet_serial_no)) $errors[] = "Marksheet serial number is required";

        // Check for duplicate marksheet serial number (excluding current marksheet)
        $check_stmt = $conn->prepare("SELECT id FROM marksheet WHERE marksheet_serial_no = ? AND id != ?");
        $check_stmt->bind_param("si", $marksheet_serial_no, $marksheet_id);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            $errors[] = "Marksheet serial number already exists";
        }
        $check_stmt->close();

        // Process subjects
        $subjects_data = [];
        $total_max = 0;
        $total_obtained = 0;
        
        for ($i = 1; $i <= 10; $i++) {
            $subject_name = trim($_POST["subject_{$i}_name"] ?? '');
            
            if (!empty($subject_name)) {
                $max_marks = (int)($_POST["subject_{$i}_max_marks"] ?? 0);
                $obtained_marks = (int)($_POST["subject_{$i}_obtained_marks"] ?? 0);
                
                // Validate marks
                if ($max_marks <= 0) $errors[] = "Max marks must be positive for subject $i";
                if ($obtained_marks < 0) $errors[] = "Obtained marks cannot be negative for subject $i";
                if ($obtained_marks > $max_marks) $errors[] = "Obtained marks exceed max marks for subject $i";
                
                $subjects_data[] = [
                    'name' => $subject_name,
                    'max' => $max_marks,
                    'obtained' => $obtained_marks,
                    'result' => ($obtained_marks >= ($max_marks * 0.35)) ? 'PASSED' : 'FAILED',
                    'order' => $i
                ];
                
                $total_max += $max_marks;
                $total_obtained += $obtained_marks;
            }
        }
        
        // Validate at least one subject
        if (count($subjects_data) === 0) $errors[] = "At least one subject is required";

        if (count($errors) === 0) {
            // Calculate overall result
            $percentage = ($total_max > 0) ? round(($total_obtained / $total_max) * 100, 2) : 0;
            $overall_result = ($percentage >= 35) ? 'PASSED' : 'FAILED';
            $grade = '';
            if ($percentage >= 90) $grade = 'A+';
            elseif ($percentage >= 80) $grade = 'A';
            elseif ($percentage >= 70) $grade = 'B+';
            elseif ($percentage >= 60) $grade = 'B';
            elseif ($percentage >= 50) $grade = 'C+';
            elseif ($percentage >= 35) $grade = 'C';
            else $grade = 'F';

            // Start transaction
            $conn->begin_transaction();

            try {
                // Update marksheet
                $stmt = $conn->prepare("UPDATE marksheet SET 
                    student_id = ?, course_id = ?, marksheet_serial_no = ?, semester = ?, 
                    academic_year = ?, session = ?, exam_date = ?, issue_date = ?, total_marks = ?, 
                    obtained_marks = ?, percentage = ?, grade = ?, result = ?, 
                    subjects_data = ?
                    WHERE id = ?");

                $subjects_json = json_encode($subjects_data);
                
                $stmt->bind_param("iissssssiidsssi", 
                    $student_id, $course_id, $marksheet_serial_no, $semester, $academic_year, 
                    $session, $exam_date, $issue_date, $total_max, $total_obtained, $percentage, 
                    $grade, $overall_result, $subjects_json, $marksheet_id);
                
                if (!$stmt->execute()) {
                    throw new Exception("Error updating marksheet: " . $stmt->error);
                }
                
                $stmt->close();

                // Commit transaction
                $conn->commit();
                $successMsg = "Marksheet updated successfully!";
                
                // Refresh the existing data
                $stmt = $conn->prepare("SELECT m.*, s.name as student_name, s.username as student_username, c.coursename 
                                        FROM marksheet m 
                                        JOIN students s ON m.student_id = s.id 
                                        JOIN course c ON m.course_id = c.id 
                                        WHERE m.id = ?");
                $stmt->bind_param("i", $marksheet_id);
                $stmt->execute();
                $existing_marksheet = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                $existing_subjects = json_decode($existing_marksheet['subjects_data'], true);
                $existing_subjects = marksheet_subjects_for_edit_form($existing_subjects);

            } catch (Exception $e) {
                $conn->rollback();
                $errorMsg = $e->getMessage();
            }
        } else {
            $errorMsg = implode("<br>", $errors);
        }
    }
}

// Fetch courses for dropdown
$courses = $conn->query("SELECT * FROM course WHERE status = 1 ORDER BY coursename");

// Fetch students for dropdown
$students = $conn->query("SELECT id, name, username FROM students WHERE status = 1 ORDER BY name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Edit Marksheet - <?= htmlspecialchars($existing_marksheet['student_name']) ?></title>
    <meta name="description" content="Admin Dashboard">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap & FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        /* Sidebar Main Styling */
        .left-panel {
            background: #2C3E50;
            width: 250px;
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            z-index: 1000;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
            overflow-y: auto;
        }

        /* Body Adjustment for Sidebar */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fb;
            padding-left: 250px;
            transition: all 0.3s;
        }

        /* Main Content Area */
        .main-content {
            margin-left: 0;
            width: 100%;
            padding: 20px;
            transition: all 0.3s;
            min-height: 100vh;
        }

        /* Navbar Container */
        .navbar {
            padding: 0;
            background: transparent;
            border: none;
            flex-direction: column;
        }

        /* Brand/Header Area */
        .navbar-header {
            padding: 15px 20px;
            background: #1A252F;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            width: 100%;
            position: relative;
        }

        .navbar-brand h1 {
            color: #FFD700;
            font-size: 20px;
            font-weight: 700;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Menu Items */
        .navbar-nav {
            width: 100%;
            flex-direction: column;
        }

        .navbar-nav > li {
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            width: 100%;
        }

        .navbar-nav > li > a {
            color: #ECF0F1 !important;
            padding: 12px 20px;
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            transition: all 0.3s;
            text-decoration: none;
            border: none;
            background: none;
            width: 100%;
        }

        .navbar-nav > li > a:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #FFD700 !important;
            padding-left: 25px;
        }

        /* Icons */
        .menu-icon {
            color: #FFD700;
            margin-right: 10px;
            width: 20px;
            text-align: center;
            font-size: 16px;
        }

        /* Dropdown Menus */
        .dropdown-menu {
            background: #34495E;
            border: none;
            border-radius: 0;
            padding: 0;
            margin: 0;
            box-shadow: none;
            position: static !important;
            transform: none !important;
            float: none;
            width: auto;
            margin-top: 0;
            display: none;
        }

        .dropdown-menu.show {
            display: block;
        }

        .dropdown-menu > li {
            width: 100%;
        }

        .dropdown-menu > li > a {
            color: #ECF0F1 !important;
            padding: 10px 20px 10px 35px !important;
            font-size: 13px;
            transition: all 0.2s;
            display: block;
            text-decoration: none;
        }

        .dropdown-menu > li > a:hover {
            background: #2980B9 !important;
            color: #FFF !important;
        }

        /* Active State */
        .navbar-nav > li.active > a {
            background: rgba(255, 215, 0, 0.1);
            border-left: 4px solid #FFD700;
            color: #FFD700 !important;
        }

        /* Dropdown Arrow */
        .dropdown-toggle::after {
            float: right;
            margin-left: auto;
            transition: transform 0.3s;
        }

        .dropdown.show .dropdown-toggle::after {
            transform: rotate(180deg);
        }

        /* Toggle Button */
        .navbar-toggler {
            color: #FFD700;
            border: none;
            padding: 10px;
            font-size: 18px;
            position: absolute;
            right: -50px;
            top: 10px;
            display: none;
            cursor: pointer;
            z-index: 1001;
            background: #2C3E50;
            border-radius: 0 5px 5px 0;
        }

        /* Mobile Overlay */
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 999;
            display: none;
        }

        /* Content Styling */
        .card {
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.05);
            margin-bottom: 20px;
            border: none;
        }
        .card-header {
            background: linear-gradient(45deg, #f39c12, #e67e22);
            color: white;
            border-radius: 10px 10px 0 0 !important;
            font-weight: 600;
        }
        .btn-primary {
            background: linear-gradient(45deg, #4e73df, #224abe);
            border: none;
        }
        .btn-success {
            background: linear-gradient(45deg, #1cc88a, #13855c);
            border: none;
        }
        .btn-warning {
            background: linear-gradient(45deg, #f39c12, #e67e22);
            border: none;
        }
        .subject-row {
            background-color: #f8f9fc;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 10px;
            transition: all 0.3s ease;
        }

        .subject-row.hidden {
            display: none;
        }

        /* Add more subjects button styling */
        .add-more-btn {
            background: linear-gradient(45deg, #17a2b8, #138496);
            border: none;
            color: white;
            border-radius: 25px;
            padding: 8px 20px;
            transition: all 0.3s;
        }

        .add-more-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
            color: white;
        }
        .alert-box {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            max-width: 400px;
        }
        .totals-card {
            background-color: #fff3cd;
            border-left: 4px solid #f39c12;
        }
        .error-highlight {
            border: 1px solid #e74a3b !important;
        }
        h2 {
            color: #f39c12;
            margin-bottom: 20px;
            font-weight: 700;
        }
        .form-control:focus {
            border-color: #f39c12;
            box-shadow: 0 0 0 0.2rem rgba(243, 156, 18, 0.25);
        }
        .edit-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        /* Responsive Adjustments */
        @media (max-width: 992px) {
            body {
                padding-left: 0;
            }
            
            .left-panel {
                left: -250px;
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            
            .left-panel.active {
                left: 0;
            }
            
            body.sidebar-active {
                overflow: hidden;
            }
            
            .navbar-toggler {
                display: block;
            }
            
            .sidebar-active .sidebar-overlay {
                display: block;
            }
        }
    </style>
</head>

<body>
    <!-- Sidebar Overlay (for mobile) -->
    <div class="sidebar-overlay"></div>

    <!-- Sidebar -->
    <aside id="left-panel" class="left-panel">
        <nav class="navbar navbar-expand-sm navbar-default">
            <div class="navbar-header">
                <button class="navbar-toggler" type="button" id="mobile-toggle">
                    <i class="fa fa-bars"></i>
                </button>
                <a class="navbar-brand" href="../dashboard.php"><h1>ADMIN PANEL</h1></a>
            </div>

            <div id="main-menu" class="main-menu">
                <ul class="nav navbar-nav">
                    <!-- Courses Section -->
                    <li class="dropdown">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            <i class="menu-icon fa fa-book"></i> Courses
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="../add_course.php"><i class="fa fa-plus"></i> Add Course</a></li>
                            <li><a href="../courselist.php"><i class="fa fa-list"></i> Course List</a></li>
                        </ul>
                    </li>

                    <!-- Results Section -->
                    <li class="dropdown active">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            <i class="menu-icon fa fa-graduation-cap"></i> Results
                        </a>
                        <ul class="dropdown-menu show">
                            <li><a href="generate_marksheet.php"><i class="fa fa-file"></i> Generate Marksheet</a></li>
                            <li><a href="#"><i class="fa fa-edit"></i> Edit Marksheet</a></li>
                        </ul>
                    </li>

                    <!-- Certificate Section -->
                    <li>
                        <a href="../certificates/index.php">
                            <i class="menu-icon fa fa-certificate"></i> Generate Certificate
                        </a>
                    </li>

                    <!-- Center & Students -->
                    <li class="dropdown">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            <i class="menu-icon fa fa-university"></i> Management
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="../center.php"><i class="fa fa-university"></i> Center</a></li>
                            <li><a href="../students.php"><i class="fa fa-user"></i> Students</a></li>
                        </ul>
                    </li>

                    <!-- Active Status -->
                    <li class="dropdown">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            <i class="menu-icon fa fa-check-circle"></i> Active Status
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="../activecenter.php"><i class="fa fa-building"></i> Active Centers</a></li>
                            <li><a href="../activestudents.php"><i class="fa fa-user-check"></i> Active Students</a></li>
                        </ul>
                    </li>

                    <!-- Exams Section -->
                    <li class="dropdown">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                            <i class="menu-icon fa fa-edit"></i> Exams
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="../add_exam.php"><i class="fa fa-plus"></i> Create Exam</a></li>
                            <li><a href="../examlist.php"><i class="fa fa-list"></i> Exam List</a></li>
                            <li><a href="../examtaken.php"><i class="fa fa-check"></i> Exam Taken</a></li>
                            <li><a href="../add_marks.php"><i class="fa fa-edit"></i> Add Marks</a></li>
                        </ul>
                    </li>

                    <!-- Account Section -->
                    <li>
                        <a href="../change_password.php">
                            <i class="menu-icon fa fa-key"></i> Change Password
                        </a>
                    </li>
                    <li>
                        <a href="../logout.php">
                            <i class="menu-icon fa fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </nav>
    </aside>

    <!-- Main Content Wrapper -->
    <div class="main-content">
        <div class="container">
            <!-- Success/Error Messages -->
            <?php if ($successMsg || $errorMsg): ?>
                <div class="alert-box">
                    <?php if ($successMsg): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle"></i> <?= $successMsg ?>
                            <button type="button" class="close" data-dismiss="alert">&times;</button>
                        </div>
                    <?php endif; ?>
                    <?php if ($errorMsg): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-exclamation-triangle"></i> <?= $errorMsg ?>
                            <button type="button" class="close" data-dismiss="alert">&times;</button>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <h2><i class="fas fa-edit"></i> Edit Marksheet</h2>
            
            <!-- Current Marksheet Info -->
            <div class="edit-info">
                <div class="row">
                    <div class="col-md-8">
                        <h5><i class="fas fa-info-circle"></i> Currently Editing</h5>
                        <p class="mb-0">
                            <strong>Student:</strong> <?= htmlspecialchars($existing_marksheet['student_name']) ?> (<?= htmlspecialchars($existing_marksheet['student_username']) ?>) | 
                            <strong>Course:</strong> <?= htmlspecialchars($existing_marksheet['coursename']) ?> | 
                            <strong>Serial:</strong> <?= htmlspecialchars($existing_marksheet['marksheet_serial_no']) ?>
                        </p>
                    </div>
                    <div class="col-md-4 text-right">
                        <a href="view_marksheet.php?id=<?= $marksheet_id ?>" class="btn btn-outline-light btn-sm" target="_blank">
                            <i class="fas fa-eye"></i> Preview Current
                        </a>
                        <a href="generate_marksheet.php" class="btn btn-outline-light btn-sm ml-2">
                            <i class="fas fa-arrow-left"></i> Back to List
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Edit Form -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-edit"></i> Edit Marksheet Details
                </div>
                <div class="card-body">
                    <form method="POST" id="marksheet-form">
                        <input type="hidden" name="action" value="update_marksheet">
                        
                        <!-- Course and Student Selection -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><i class="fas fa-graduation-cap"></i> Select Course *</label>
                                    <select name="course_id" id="course_id" class="form-control" required onchange="loadStudents()">
                                        <option value="">Select Course</option>
                                        <?php while ($course = $courses->fetch_assoc()): ?>
                                            <option value="<?= $course['id']; ?>" <?= ($course['id'] == $existing_marksheet['course_id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($course['coursename']); ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label><i class="fas fa-user-graduate"></i> Select Student *</label>
                                    <select name="student_id" id="student_id" class="form-control" required>
                                        <option value="">Select Student</option>
                                        <?php while ($student = $students->fetch_assoc()): ?>
                                            <option value="<?= $student['id']; ?>" <?= ($student['id'] == $existing_marksheet['student_id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($student['name']); ?> (<?= htmlspecialchars($student['username']); ?>)
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Marksheet Details -->
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label><i class="fas fa-id-card"></i> Marksheet Serial No *</label>
                                    <input type="text" name="marksheet_serial_no" class="form-control" required 
                                           value="<?= htmlspecialchars($existing_marksheet['marksheet_serial_no']) ?>"
                                           placeholder="MS-2024-001">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label><i class="fas fa-book"></i> Semester *</label>
                                    <input type="text" name="semester" class="form-control" required 
                                           value="<?= htmlspecialchars($existing_marksheet['semester']) ?>"
                                           placeholder="1st Semester">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label><i class="fas fa-calendar-alt"></i> Academic Year *</label>
                                    <input type="text" name="academic_year" class="form-control" required 
                                           value="<?= htmlspecialchars($existing_marksheet['academic_year']) ?>"
                                           placeholder="2024-25">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label><i class="fas fa-clock"></i> Session *</label>
                                    <input type="text" name="session" class="form-control" required 
                                           value="<?= htmlspecialchars($existing_marksheet['session']) ?>"
                                           placeholder="2024-2025">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label><i class="fas fa-calendar-day"></i> Exam Date *</label>
                                    <input type="date" name="exam_date" class="form-control" required
                                           value="<?= $existing_marksheet['exam_date'] ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label><i class="fas fa-calendar-check"></i> Issue Date *</label>
                                    <input type="date" name="issue_date" class="form-control" required
                                           value="<?= $existing_marksheet['issue_date'] ?? date('Y-m-d') ?>">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Subjects Section -->
                        <h5><i class="fas fa-book-open"></i> Subject Marks</h5>
                        <div id="subjects-container">
                            <?php for ($i = 1; $i <= 10; $i++): 
                                // Find existing subject data for this position
                                $existing_subject = null;
                                foreach ($existing_subjects as $subject) {
                                    if ((int)($subject['order'] ?? 0) === $i) {
                                        $existing_subject = $subject;
                                        break;
                                    }
                                }
                                $show_row = ($existing_subject !== null) || ($i <= 3); // Always show first 3 rows, plus any with existing data
                            ?>
                                <div class="row subject-row" id="subject-<?= $i; ?>" style="<?= $show_row ? '' : 'display: none;' ?>">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Subject Name</label>
                                            <input type="text" name="subject_<?= $i; ?>_name" class="form-control subject-name" 
                                                   value="<?= $existing_subject ? htmlspecialchars($existing_subject['name']) : '' ?>"
                                                   placeholder="Subject Name">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Max Marks</label>
                                            <input type="number" name="subject_<?= $i; ?>_max_marks" class="form-control max-marks" 
                                                   value="<?= $existing_subject ? $existing_subject['max'] : '100' ?>"
                                                   min="1" max="1000">
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Obtained Marks</label>
                                            <input type="number" name="subject_<?= $i; ?>_obtained_marks" class="form-control obtained-marks"
                                                   value="<?= $existing_subject ? $existing_subject['obtained'] : '' ?>"
                                                   min="0" max="1000">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>&nbsp;</label>
                                            <button type="button" class="btn btn-danger btn-sm form-control" 
                                                    onclick="clearSubject(<?= $i; ?>)">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endfor; ?>
                        </div>
                        
                        <!-- Add More Subjects Button -->
                        <div class="text-center mt-3">
                            <button type="button" class="btn add-more-btn btn-sm" onclick="showMoreSubjects()">
                                <i class="fas fa-plus"></i> Add More Subject
                            </button>
                            <small class="text-muted d-block mt-2">You can add up to 10 subjects</small>
                        </div>
                        
                        <!-- Totals Display -->
                        <div class="mt-4">
                            <div class="card totals-card">
                                <div class="card-body">
                                    <h5 class="card-title"><i class="fas fa-calculator"></i> Marksheet Summary</h5>
                                    <div class="row">
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Total Max</label>
                                                <input type="text" id="total-max-display" class="form-control" readonly>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Total Obtained</label>
                                                <input type="text" id="total-obtained-display" class="form-control" readonly>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Percentage</label>
                                                <input type="text" id="percentage-display" class="form-control" readonly>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Grade</label>
                                                <input type="text" id="grade-display" class="form-control" readonly>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Result</label>
                                                <input type="text" id="overall-result-display" class="form-control" readonly>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label>Original</label>
                                                <small class="text-muted d-block">
                                                    <?= $existing_marksheet['percentage'] ?>% - <?= $existing_marksheet['result'] ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="mt-4">
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-save"></i> Update Marksheet
                            </button>
                            <a href="view_marksheet.php?id=<?= $marksheet_id ?>" class="btn btn-primary ml-2" target="_blank">
                                <i class="fas fa-eye"></i> Preview Changes
                            </a>
                            <a href="generate_marksheet.php" class="btn btn-secondary ml-2">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>
    <script>
        $(document).ready(function() {
            // Mobile toggle button
            $('#mobile-toggle').click(function(e) {
                e.preventDefault();
                e.stopPropagation();
                $('.left-panel').toggleClass('active');
                $('body').toggleClass('sidebar-active');
            });
            
            // Close sidebar when clicking overlay
            $('.sidebar-overlay').click(function() {
                $('.left-panel').removeClass('active');
                $('body').removeClass('sidebar-active');
            });
            
            // Handle dropdown toggles
            $('.dropdown-toggle').click(function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                // Close all other dropdowns
                $('.dropdown').not($(this).parent()).removeClass('show');
                $('.dropdown-menu').not($(this).siblings('.dropdown-menu')).removeClass('show');
                
                // Toggle current dropdown
                $(this).parent('.dropdown').toggleClass('show');
                $(this).siblings('.dropdown-menu').toggleClass('show');
            });
            
            // Close dropdowns when clicking outside
            $(document).click(function(e) {
                if (!$(e.target).closest('.dropdown').length) {
                    $('.dropdown').removeClass('show');
                    $('.dropdown-menu').removeClass('show');
                }
            });
            
            // Close sidebar when clicking any non-dropdown link (mobile only)
            $('.navbar-nav a').not('.dropdown-toggle').click(function() {
                if ($(window).width() <= 992) {
                    $('.left-panel').removeClass('active');
                    $('body').removeClass('sidebar-active');
                }
            });
            
            // Handle window resize
            $(window).on('resize', function() {
                if ($(window).width() > 992) {
                    $('.left-panel').removeClass('active');
                    $('body').removeClass('sidebar-active');
                }
            });
            
            // Prevent dropdown menu clicks from bubbling up
            $('.dropdown-menu').click(function(e) {
                e.stopPropagation();
            });

            // Auto-dismiss alerts after 5 seconds
            setTimeout(function() {
                $('.alert').alert('close');
            }, 5000);

            // Auto-show/hide subject rows based on content
            $(document).on('input', '.subject-name, .max-marks, .obtained-marks', function() {
                updateSubjectVisibility();
                
                // If user starts typing in the last visible row, show the next one
                const allRows = document.querySelectorAll('.subject-row');
                const currentRowIndex = Array.from(allRows).indexOf(this.closest('.subject-row'));
                
                if (this.value.trim() !== '' && currentRowIndex === getLastVisibleRowIndex()) {
                    showMoreSubjects();
                }
            });

            // Calculate totals on page load
            calculateTotals();
            // Initialize subject visibility on page load
            updateSubjectVisibility();

            // Show changes confirmation
            var formChanged = false;
            $('form input, form select').on('change', function() {
                formChanged = true;
            });

            // Warn user about unsaved changes
            $(window).on('beforeunload', function() {
                if (formChanged) {
                    return 'You have unsaved changes. Are you sure you want to leave?';
                }
            });

            // Remove warning when form is submitted
            $('form').on('submit', function() {
                formChanged = false;
            });

            // Auto-calculate totals as user enters marks
            $(document).on('input', '.max-marks, .obtained-marks', function() {
                calculateTotals();
            });

            // Highlight changed fields
            $('input, select').on('change', function() {
                $(this).addClass('border-warning');
            });

            // Add visual feedback for required fields
            $('input[required], select[required]').on('blur', function() {
                if (!$(this).val()) {
                    $(this).addClass('border-danger');
                } else {
                    $(this).removeClass('border-danger');
                }
            });
        });

        function loadStudents() {
            const courseId = document.getElementById('course_id').value;
            const studentSelect = document.getElementById('student_id');
            const currentStudentId = '<?= $existing_marksheet['student_id'] ?>';
            
            if (courseId) {
                fetch('get_students.php?course_id=' + courseId)
                    .then(response => response.json())
                    .then(data => {
                        studentSelect.innerHTML = '<option value="">Select Student</option>';
                        data.forEach(student => {
                            const selected = (student.id == currentStudentId) ? 'selected' : '';
                            studentSelect.innerHTML += `<option value="${student.id}" ${selected}>${student.name} (${student.username})</option>`;
                        });
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        studentSelect.innerHTML = '<option value="">Error loading students</option>';
                    });
            }
        }

        function clearSubject(subjectNum) {
            if (confirm('Are you sure you want to clear this subject? This will remove all data for this subject.')) {
                // Clear the values
                document.querySelector(`input[name="subject_${subjectNum}_name"]`).value = '';
                document.querySelector(`input[name="subject_${subjectNum}_max_marks"]`).value = '100';
                document.querySelector(`input[name="subject_${subjectNum}_obtained_marks"]`).value = '';
                
                // Hide the row
                const subjectRow = document.getElementById(`subject-${subjectNum}`);
                subjectRow.style.display = 'none';
                
                calculateTotals();
                updateSubjectVisibility();
            }
        }

        // Updated function to manage subject row visibility for EDIT page
        function updateSubjectVisibility() {
            const subjectRows = document.querySelectorAll('.subject-row');
            let visibleEmptyRows = 0;
            let totalSubjectsWithContent = 0;
            
            // First pass: count subjects with content and keep them visible
            subjectRows.forEach((row, index) => {
                const nameInput = row.querySelector('.subject-name');
                const maxInput = row.querySelector('.max-marks');
                const obtainedInput = row.querySelector('.obtained-marks');
                
                const hasContent = (nameInput && nameInput.value.trim() !== '') || 
                                 (maxInput && maxInput.value && parseInt(maxInput.value) > 0) || 
                                 (obtainedInput && obtainedInput.value && parseInt(obtainedInput.value) > 0);
                
                if (hasContent) {
                    row.style.display = 'block'; // Always show rows with content
                    totalSubjectsWithContent++;
                }
            });
            
            // Second pass: manage empty rows visibility
            subjectRows.forEach((row, index) => {
                const nameInput = row.querySelector('.subject-name');
                const maxInput = row.querySelector('.max-marks');
                const obtainedInput = row.querySelector('.obtained-marks');
                
                const hasContent = (nameInput && nameInput.value.trim() !== '') || 
                                 (maxInput && maxInput.value && parseInt(maxInput.value) > 0) || 
                                 (obtainedInput && obtainedInput.value && parseInt(obtainedInput.value) > 0);
                
                if (!hasContent && visibleEmptyRows < 3) {
                    row.style.display = 'block';
                    visibleEmptyRows++;
                } else if (!hasContent && visibleEmptyRows >= 3) {
                    row.style.display = 'none';
                }
            });
            
            // Update the "Add More" button visibility
            const hiddenRows = Array.from(subjectRows).filter(row => row.style.display === 'none').length;
            const addMoreBtn = document.querySelector('.add-more-btn');
            if (addMoreBtn) {
                if (hiddenRows > 0) {
                    addMoreBtn.style.display = 'inline-block';
                    addMoreBtn.innerHTML = `<i class="fas fa-plus"></i> Add More Subject (${hiddenRows} remaining)`;
                } else {
                    addMoreBtn.style.display = 'none';
                }
            }
        }

        // Add this function to show more subject rows when needed
        function showMoreSubjects() {
            const subjectRows = document.querySelectorAll('.subject-row');
            let shown = false;
            
            subjectRows.forEach(row => {
                if (row.style.display === 'none' && !shown) {
                    row.style.display = 'block';
                    shown = true;
                    
                    // Focus on the subject name input
                    const nameInput = row.querySelector('.subject-name');
                    if (nameInput) {
                        setTimeout(() => nameInput.focus(), 100);
                    }
                }
            });
            
            updateSubjectVisibility();
        }

        function getLastVisibleRowIndex() {
            const rows = document.querySelectorAll('.subject-row');
            let lastVisibleIndex = -1;
            
            rows.forEach((row, index) => {
                if (row.style.display !== 'none') {
                    lastVisibleIndex = index;
                }
            });
            
            return lastVisibleIndex;
        }

        function calculateTotals() {
            let totalMax = 0;
            let totalObtained = 0;
            
            // Loop through all subject rows
            document.querySelectorAll('.subject-row').forEach(row => {
                const nameInput = row.querySelector('.subject-name');
                const maxInput = row.querySelector('.max-marks');
                const obtainedInput = row.querySelector('.obtained-marks');
                
                // Calculate if subject name is provided (regardless of visibility)
                if (nameInput && nameInput.value.trim() !== '') {
                    const max = parseInt(maxInput.value) || 0;
                    const obtained = parseInt(obtainedInput.value) || 0;
                    
                    totalMax += max;
                    totalObtained += obtained;
                }
            });
            
            // Update display
            document.getElementById('total-max-display').value = totalMax;
            document.getElementById('total-obtained-display').value = totalObtained;
            
            const percentage = totalMax > 0 ? ((totalObtained / totalMax) * 100).toFixed(2) : 0;
            document.getElementById('percentage-display').value = percentage + '%';
            
            // Calculate grade
            let grade = '';
            if (percentage >= 90) grade = 'A+';
            else if (percentage >= 80) grade = 'A';
            else if (percentage >= 70) grade = 'B+';
            else if (percentage >= 60) grade = 'B';
            else if (percentage >= 50) grade = 'C+';
            else if (percentage >= 35) grade = 'C';
            else grade = 'F';
            
            document.getElementById('grade-display').value = grade;
            
            const resultDisplay = document.getElementById('overall-result-display');
            const resultText = percentage >= 35 ? 'PASSED' : 'FAILED';
            resultDisplay.value = resultText;
            
            // Apply result-based styling
            resultDisplay.className = 'form-control ';
            resultDisplay.className += percentage >= 35 ? 'text-success border-success' : 'text-danger border-danger';

            // Show changes indicator
            const originalPercentage = <?= $existing_marksheet['percentage'] ?>;
            const originalResult = '<?= $existing_marksheet['result'] ?>';
            
            if (Math.abs(percentage - originalPercentage) > 0.01 || resultText !== originalResult) {
                resultDisplay.style.fontWeight = 'bold';
                resultDisplay.title = `Original: ${originalPercentage}% - ${originalResult}`;
            } else {
                resultDisplay.style.fontWeight = 'normal';
                resultDisplay.title = '';
            }
        }

        // Updated form validation before submission
        document.getElementById('marksheet-form').addEventListener('submit', function(e) {
            let hasSubjects = false;
            
            // Check if at least one subject is filled (including existing ones)
            document.querySelectorAll('.subject-name').forEach(input => {
                if (input.value.trim() !== '') {
                    hasSubjects = true;
                }
            });
            
            // Also check if there are any existing subjects from PHP
            const existingSubjectsCount = <?= count($existing_subjects) ?>;
            if (existingSubjectsCount > 0) {
                hasSubjects = true;
            }
            
            if (!hasSubjects) {
                e.preventDefault();
                alert('Please add at least one subject before updating the marksheet.');
                return false;
            }

            // Confirm update
            const confirmation = confirm('Are you sure you want to update this marksheet? This action will modify the existing data.');
            if (!confirmation) {
                e.preventDefault();
                return false;
            }

            // Show loading state
            const submitBtn = document.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
            submitBtn.disabled = true;

            // Re-enable after 3 seconds in case of error
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 3000);
        });
    </script>
</body>
</html>