<?php
// Enable detailed error reporting at the very top
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session before accessing session variables
session_start();
ob_start();

include_once("include/config.php");

// Check admin access
if (!isset($_SESSION['aid']) || empty($_SESSION['aid']) || !isset($_SESSION['type']) || $_SESSION['type'] != 'admin') {
    header("location:index.php");
    exit();
}

// Initialize messages
$successMsg = "";
$errorMsg = "";

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add Student Form Submission
    if (isset($_POST['action']) && $_POST['action'] === 'add_student') {
        $registration_no = trim($_POST['registration_no']);
        $student_name = trim($_POST['student_name']);
        $father_name = trim($_POST['father_name']);
        $roll_no = trim($_POST['roll_no']);
        $sr_no = trim($_POST['sr_no']);
        $course_name = trim($_POST['course_name']);

        // Validate required fields
        $errors = [];
        if (empty($registration_no)) $errors[] = "Registration number is required";
        if (empty($student_name)) $errors[] = "Student name is required";
        if (empty($father_name)) $errors[] = "Father's name is required";
        if (empty($course_name)) $errors[] = "Course name is required";

        if (count($errors) === 0) {
            // Insert using prepared statement
            $stmt = $conn->prepare("INSERT INTO marksheet_students 
                (registration_no, student_name, father_name, roll_no, sr_no, course_name) 
                VALUES (?, ?, ?, ?, ?, ?)");
            
            $stmt->bind_param("ssssss", 
                $registration_no, $student_name, $father_name, 
                $roll_no, $sr_no, $course_name);
            
            if ($stmt->execute()) {
                $successMsg = "Student added successfully!";
            } else {
                $errorMsg = "Error adding student: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $errorMsg = implode("<br>", $errors);
        }
    }

    // Add Marksheet Form Submission
    if (isset($_POST['action']) && $_POST['action'] === 'add_marksheet') {
        $student_id = (int)$_POST['student_id'];
        $registration_no = trim($_POST['registration_no']);
        $semester = trim($_POST['semester']);
        $academic_year = trim($_POST['academic_year']);
        $session = trim($_POST['session']);
        $date_of_issue = trim($_POST['date_of_issue']);

        // Validate required fields
        $errors = [];
        if (empty($student_id)) $errors[] = "Student selection is required";
        if (empty($semester)) $errors[] = "Semester is required";
        if (empty($academic_year)) $errors[] = "Academic year is required";
        if (empty($session)) $errors[] = "Session is required";
        if (empty($date_of_issue)) $errors[] = "Date of issue is required";

        // Validate date format
        if (!empty($date_of_issue) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_of_issue)) {
            $errors[] = "Invalid date format (YYYY-MM-DD required)";
        }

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
                if ($max_marks <= 0) {
                    $errors[] = "Max marks must be positive for subject $i";
                }
                if ($obtained_marks < 0) {
                    $errors[] = "Obtained marks cannot be negative for subject $i";
                }
                if ($obtained_marks > $max_marks) {
                    $errors[] = "Obtained marks exceed max marks for subject $i";
                }
                
                $result = ($obtained_marks >= ($max_marks * 0.35)) ? 'PASSED' : 'FAILED';
                
                $subjects_data[] = [
                    'name' => $subject_name,
                    'max' => $max_marks,
                    'obtained' => $obtained_marks,
                    'result' => $result,
                    'order' => $i
                ];
                
                $total_max += $max_marks;
                $total_obtained += $obtained_marks;
            }
        }
        
        // Validate at least one subject
        if (count($subjects_data) === 0) {
            $errors[] = "At least one subject is required";
        }

        if (count($errors) === 0) {
            // Calculate overall result
            $percentage = ($total_max > 0) ? round(($total_obtained / $total_max) * 100, 2) : 0;
            $overall_result = ($percentage >= 35) ? 'PASSED' : 'FAILED';

            // Start transaction
            $conn->begin_transaction();

            try {
                // Insert marksheet header
                $stmt = $conn->prepare("INSERT INTO marksheet_headers 
                    (student_id, registration_no, semester, academic_year, session, date_of_issue, 
                     total_max_marks, total_obtained_marks, percentage, overall_result) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                $stmt->bind_param("isssssiids", 
                    $student_id, $registration_no, $semester, $academic_year, $session,
                    $date_of_issue, $total_max, $total_obtained, $percentage, $overall_result);
                
                if (!$stmt->execute()) {
                    throw new Exception("Error adding marksheet: " . $stmt->error);
                }
                
                $marksheet_header_id = $conn->insert_id;
                $stmt->close();

                // Insert subjects
                foreach ($subjects_data as $subject) {
                    $stmt = $conn->prepare("INSERT INTO marksheet_subjects 
                        (marksheet_header_id, subject_name, max_marks, obtained_marks, result, subject_order) 
                        VALUES (?, ?, ?, ?, ?, ?)");
                    
                    $stmt->bind_param("issisi", 
                        $marksheet_header_id, $subject['name'], $subject['max'], 
                        $subject['obtained'], $subject['result'], $subject['order']);
                    
                    if (!$stmt->execute()) {
                        throw new Exception("Error adding subject: " . $stmt->error);
                    }
                    $stmt->close();
                }

                // Commit transaction
                $conn->commit();
                $successMsg = "Marksheet added successfully!";
            } catch (Exception $e) {
                $conn->rollback();
                $errorMsg = $e->getMessage();
            }
        } else {
            $errorMsg = implode("<br>", $errors);
        }
    }
}

// Fetch students for dropdown
$students = $conn->query("SELECT * FROM marksheet_students WHERE status = 'active' ORDER BY student_name");

// Fetch marksheets for the view tab
$marksheets = $conn->query("
    SELECT ms.student_name, ms.registration_no, mh.semester, mh.academic_year, 
           mh.percentage, mh.overall_result, mh.date_of_issue, mh.id
    FROM marksheet_students ms
    JOIN marksheet_headers mh ON ms.id = mh.student_id
    WHERE ms.status = 'active' AND mh.status = 'active'
    ORDER BY mh.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marksheet Management System</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fb;
            padding-top: 20px;
        }
        .card {
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.05);
            margin-bottom: 20px;
            border: none;
        }
        .card-header {
            background: linear-gradient(45deg, #4e73df, #224abe);
            color: white;
            border-radius: 10px 10px 0 0 !important;
            font-weight: 600;
        }
        .nav-tabs .nav-link {
            color: #4e73df;
            font-weight: 500;
            border: none;
            border-bottom: 3px solid transparent;
        }
        .nav-tabs .nav-link.active {
            color: #4e73df;
            border-bottom: 3px solid #4e73df;
            background: transparent;
        }
        .nav-tabs .nav-link:hover {
            border-bottom: 3px solid #4e73df;
        }
        .btn-primary {
            background: linear-gradient(45deg, #4e73df, #224abe);
            border: none;
        }
        .btn-success {
            background: linear-gradient(45deg, #1cc88a, #13855c);
            border: none;
        }
        .subject-row {
            background-color: #f8f9fc;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 10px;
        }
        .hidden {
            display: none;
        }
        .alert-box {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            max-width: 400px;
        }
        .result-badge {
            font-size: 0.9rem;
            padding: 5px 10px;
            border-radius: 15px;
        }
        .badge-passed {
            background-color: #1cc88a;
        }
        .badge-failed {
            background-color: #e74a3b;
        }
        .totals-card {
            background-color: #e3f2fd;
            border-left: 4px solid #4e73df;
        }
        .error-highlight {
            border: 1px solid #e74a3b !important;
        }
        .action-buttons .btn {
            margin-right: 5px;
        }
        .tab-content {
            background-color: white;
            border-radius: 0 0 10px 10px;
            padding: 20px;
            border: 1px solid #e3e6f0;
            border-top: none;
        }
        h2 {
            color: #4e73df;
            margin-bottom: 20px;
            font-weight: 700;
        }
        .form-control:focus {
            border-color: #4e73df;
            box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
        }
    </style>
</head>
<body>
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

        <h2><i class="fas fa-file-contract"></i> Marksheet Management System</h2>
        
        <!-- Navigation Tabs -->
        <ul class="nav nav-tabs" id="myTab" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" id="add-student-tab" data-toggle="tab" href="#add-student" role="tab">
                    <i class="fas fa-user-plus"></i> Add Student
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="add-marksheet-tab" data-toggle="tab" href="#add-marksheet" role="tab">
                    <i class="fas fa-file-alt"></i> Add Marksheet
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="view-marksheets-tab" data-toggle="tab" href="#view-marksheets" role="tab">
                    <i class="fas fa-list"></i> View Marksheets
                </a>
            </li>
        </ul>
        
        <div class="tab-content" id="myTabContent">
            <!-- Add Student Tab -->
            <div class="tab-pane fade show active" id="add-student" role="tabpanel">
                <div class="card mt-3">
                    <div class="card-header">Add New Student</div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="add_student">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label><i class="fas fa-id-card"></i> Registration No *</label>
                                        <input type="text" name="registration_no" class="form-control" required 
                                               pattern="[A-Za-z0-9-]{5,20}" title="Alphanumeric characters and hyphens (5-20 chars)">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label><i class="fas fa-user"></i> Student Name *</label>
                                        <input type="text" name="student_name" class="form-control" required 
                                               pattern="[A-Za-z\s]{3,50}" title="Letters and spaces only (3-50 chars)">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label><i class="fas fa-user-friends"></i> Father's Name *</label>
                                        <input type="text" name="father_name" class="form-control" required 
                                               pattern="[A-Za-z\s]{3,50}" title="Letters and spaces only (3-50 chars)">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label><i class="fas fa-sort-numeric-up"></i> Roll No</label>
                                        <input type="text" name="roll_no" class="form-control">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label><i class="fas fa-list-ol"></i> Sr No</label>
                                        <input type="text" name="sr_no" class="form-control">
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label><i class="fas fa-graduation-cap"></i> Course Name *</label>
                                <input type="text" name="course_name" class="form-control" required 
                                       pattern="[A-Za-z0-9\s&]{3,100}" title="Alphanumeric, spaces, and & (3-100 chars)">
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-plus-circle"></i> Add Student
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Add Marksheet Tab -->
            <div class="tab-pane fade" id="add-marksheet" role="tabpanel">
                <div class="card mt-3">
                    <div class="card-header">Add Marksheet</div>
                    <div class="card-body">
                        <form method="POST" id="marksheet-form">
                            <input type="hidden" name="action" value="add_marksheet">
                            
                            <!-- Student Selection -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label><i class="fas fa-user-graduate"></i> Select Student *</label>
                                        <select name="student_id" class="form-control" required onchange="updateRegistrationNo(this)">
                                            <option value="">Select Student</option>
                                            <?php while ($student = $students->fetch_assoc()): ?>
                                                <option value="<?= $student['id']; ?>" data-regno="<?= htmlspecialchars($student['registration_no']); ?>">
                                                    <?= htmlspecialchars($student['student_name']); ?> (<?= htmlspecialchars($student['registration_no']); ?>)
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label><i class="fas fa-id-card"></i> Registration No</label>
                                        <input type="text" name="registration_no" id="registration_no" class="form-control" readonly>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Academic Details -->
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label><i class="fas fa-book"></i> Semester *</label>
                                        <input type="text" name="semester" class="form-control" required 
                                               pattern="[1-9][a-z]{0,2} Semester" title="e.g., '1st Semester'">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label><i class="fas fa-calendar-alt"></i> Academic Year *</label>
                                        <input type="text" name="academic_year" class="form-control" required 
                                               pattern="\d{4}-\d{2}" title="e.g., '2024-25'">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label><i class="fas fa-clock"></i> Session *</label>
                                        <input type="text" name="session" class="form-control" required 
                                               pattern="\d{4}-\d{4}" title="e.g., '2024-2025'">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label><i class="fas fa-calendar-day"></i> Date of Issue *</label>
                                        <input type="date" name="date_of_issue" class="form-control" required 
                                               min="2000-01-01" max="<?= date('Y-m-d', strtotime('+1 year')); ?>"
                                               value="<?= date('Y-m-d'); ?>">
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Subjects Section -->
                            <h5><i class="fas fa-book-open"></i> Subject Marks</h5>
                            <div id="subjects-container">
                                <?php for ($i = 1; $i <= 10; $i++): ?>
                                    <div class="row subject-row" id="subject-<?= $i; ?>">
                                        <div class="col-md-5">
                                            <div class="form-group">
                                                <label>Subject <?= $i; ?> Name</label>
                                                <input type="text" name="subject_<?= $i; ?>_name" class="form-control subject-name" 
                                                       placeholder="Enter subject name">
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Max Marks</label>
                                                <input type="number" name="subject_<?= $i; ?>_max_marks" class="form-control max-marks" 
                                                       value="100" min="1" max="1000">
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>Obtained Marks</label>
                                                <input type="number" name="subject_<?= $i; ?>_obtained_marks" class="form-control obtained-marks" 
                                                       min="0" max="1000">
                                            </div>
                                        </div>
                                        <div class="col-md-1">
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
                            
                            <!-- Totals Display -->
                            <div class="mt-4">
                                <div class="card totals-card">
                                    <div class="card-body">
                                        <h5 class="card-title"><i class="fas fa-calculator"></i> Marksheet Summary</h5>
                                        <div class="row">
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label>Total Max Marks</label>
                                                    <input type="text" id="total-max-display" class="form-control" readonly>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label>Total Obtained Marks</label>
                                                    <input type="text" id="total-obtained-display" class="form-control" readonly>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label>Percentage</label>
                                                    <input type="text" id="percentage-display" class="form-control" readonly>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label>Overall Result</label>
                                                    <input type="text" id="overall-result-display" class="form-control" readonly>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-success mt-3">
                                <i class="fas fa-save"></i> Add Marksheet
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- View Marksheets Tab -->
            <div class="tab-pane fade" id="view-marksheets" role="tabpanel">
                <div class="card mt-3">
                    <div class="card-header">All Marksheets</div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="thead-dark">
                                    <tr>
                                        <th>Student Name</th>
                                        <th>Registration No</th>
                                        <th>Semester</th>
                                        <th>Academic Year</th>
                                        <th>Percentage</th>
                                        <th>Result</th>
                                        <th>Date of Issue</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($marksheets->num_rows > 0): ?>
                                        <?php while ($marksheet = $marksheets->fetch_assoc()): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($marksheet['student_name']); ?></td>
                                                <td><?= htmlspecialchars($marksheet['registration_no']); ?></td>
                                                <td><?= htmlspecialchars($marksheet['semester']); ?></td>
                                                <td><?= htmlspecialchars($marksheet['academic_year']); ?></td>
                                                <td><?= number_format($marksheet['percentage'], 2); ?>%</td>
                                                <td>
                                                    <span class="result-badge <?= ($marksheet['overall_result'] == 'PASSED') ? 'badge-passed' : 'badge-failed'; ?>">
                                                        <?= $marksheet['overall_result']; ?>
                                                    </span>
                                                </td>
                                                <td><?= date('d-m-Y', strtotime($marksheet['date_of_issue'])); ?></td>
                                                <td class="action-buttons">
                                                    <a href="view_marksheet.php?id=<?= $marksheet['id']; ?>" class="btn btn-sm btn-primary">
                                                        <i class="fas fa-eye"></i> View
                                                    </a>
                                                    <a href="edit_marksheet.php?id=<?= $marksheet['id']; ?>" class="btn btn-sm btn-warning">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center">No marksheets found</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function updateRegistrationNo(select) {
        var selectedOption = select.options[select.selectedIndex];
        var regNo = selectedOption.getAttribute('data-regno');
        document.getElementById('registration_no').value = regNo || '';
    }

    function clearSubject(subjectNum) {
        document.querySelector(`input[name="subject_${subjectNum}_name"]`).value = '';
        document.querySelector(`input[name="subject_${subjectNum}_max_marks"]`).value = '100';
        document.querySelector(`input[name="subject_${subjectNum}_obtained_marks"]`).value = '';
        calculateTotals();
    }

    // Auto-calculate totals as user enters marks
    document.querySelectorAll('.max-marks, .obtained-marks').forEach(input => {
        input.addEventListener('input', calculateTotals);
    });

    function calculateTotals() {
        let totalMax = 0;
        let totalObtained = 0;
        
        // Loop through all subject rows
        document.querySelectorAll('.subject-row').forEach(row => {
            const nameInput = row.querySelector('.subject-name');
            
            // Only calculate if subject name is provided
            if (nameInput.value.trim() !== '') {
                const maxInput = row.querySelector('.max-marks');
                const obtainedInput = row.querySelector('.obtained-marks');
                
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
        
        const resultDisplay = document.getElementById('overall-result-display');
        const resultText = percentage >= 35 ? 'PASSED' : 'FAILED';
        resultDisplay.value = resultText;
        
        // Apply result-based styling
        resultDisplay.className = 'form-control ';
        resultDisplay.className += percentage >= 35 ? 'text-success border-success' : 'text-danger border-danger';
    }

    // Initial calculation on page load
    document.addEventListener('DOMContentLoaded', calculateTotals);

    // Auto-dismiss alerts after 5 seconds
    $(document).ready(function() {
        setTimeout(function() {
            $('.alert').alert('close');
        }, 5000);
    });

    // Highlight fields with errors
    document.addEventListener('DOMContentLoaded', function() {
        <?php if ($errorMsg): ?>
            setTimeout(function() {
                $('input, select').each(function() {
                    if ($(this).val() === '') {
                        $(this).addClass('error-highlight');
                    }
                });
            }, 100);
        <?php endif; ?>
    });
    </script>
</body>
</html>