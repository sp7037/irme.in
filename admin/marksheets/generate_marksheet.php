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

// Initialize messages
$successMsg = "";
$errorMsg = "";
// Function to generate unique marksheet serial number
function generateMarksheetSerial($conn) {
    $year = date('Y');
    $prefix = "MS-{$year}-";
    
    // Get the highest existing number for this year
    $stmt = $conn->prepare("SELECT marksheet_serial_no FROM marksheet WHERE marksheet_serial_no LIKE ? ORDER BY marksheet_serial_no DESC LIMIT 1");
    $pattern = $prefix . "%";
    $stmt->bind_param("s", $pattern);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $lastSerial = $result->fetch_assoc()['marksheet_serial_no'];
        $lastNumber = (int)substr($lastSerial, strlen($prefix));
        $newNumber = $lastNumber + 1;
    } else {
        $newNumber = 1;
    }
    
    $stmt->close();
    return $prefix . str_pad($newNumber, 3, '0', STR_PAD_LEFT);
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add Marksheet Form Submission
    if (isset($_POST['action']) && $_POST['action'] === 'add_marksheet') {
        $student_id = (int)$_POST['student_id'];
        $course_id = (int)$_POST['course_id'];
        $semester = trim($_POST['semester']);
        $academic_year = trim($_POST['academic_year']);
        $session = trim($_POST['session']);
        $exam_date = trim($_POST['exam_date']);
        $marksheet_serial_no = trim($_POST['marksheet_serial_no']);

        // Validate required fields
        $errors = [];
        if (empty($student_id)) $errors[] = "Student selection is required";
        if (empty($course_id)) $errors[] = "Course selection is required";
        if (empty($semester)) $errors[] = "Semester is required";
        if (empty($academic_year)) $errors[] = "Academic year is required";
        if (empty($session)) $errors[] = "Session is required";
        if (empty($exam_date)) $errors[] = "Exam date is required";
        if (empty($marksheet_serial_no)) $errors[] = "Marksheet serial number is required";

        // Check for duplicate marksheet serial number
        if (!empty($marksheet_serial_no)) {
            $check_stmt = $conn->prepare("SELECT id FROM marksheet WHERE marksheet_serial_no = ?");
            $check_stmt->bind_param("s", $marksheet_serial_no);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows > 0) {
                $errors[] = "Marksheet serial number already exists. Please use a unique serial number.";
            }
            $check_stmt->close();
        }

        // Check if student already has a marksheet for this course and semester
        if (!empty($student_id) && !empty($course_id) && !empty($semester)) {
            $check_stmt = $conn->prepare("SELECT id FROM marksheet WHERE student_id = ? AND course_id = ? AND semester = ?");
            $check_stmt->bind_param("iis", $student_id, $course_id, $semester);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows > 0) {
                $errors[] = "This student already has a marksheet for this course and semester.";
            }
            $check_stmt->close();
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
                // Insert marksheet
                $stmt = $conn->prepare("INSERT INTO marksheet 
                    (student_id, course_id, marksheet_serial_no, semester, academic_year, session, 
                     exam_date, total_marks, obtained_marks, percentage, grade, result, 
                     subjects_data, issue_date) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

                $subjects_json = json_encode($subjects_data);
                $issue_date = date('Y-m-d');

                // Corrected bind_param with 14 parameters
                $stmt->bind_param("iisssssiidssss", 
                    $student_id, $course_id, $marksheet_serial_no, $semester, $academic_year, 
                    $session, $exam_date, $total_max, $total_obtained, $percentage, 
                    $grade, $overall_result, $subjects_json, $issue_date);
                
                if (!$stmt->execute()) {
                    throw new Exception("Error adding marksheet: " . $stmt->error);
                }
                
                $marksheet_id = $conn->insert_id;
                $stmt->close();

                // Commit transaction
                $conn->commit();
                $successMsg = "Marksheet added successfully! <a href='view_marksheet.php?id={$marksheet_id}' target='_blank' class='btn btn-sm btn-primary ml-2'><i class='fas fa-eye'></i> View Marksheet</a>";
                
                // Refresh marksheets list
                $marksheets = $conn->query("
                    SELECT m.*, s.name as student_name, s.username as enrollment_no, c.coursename
                    FROM marksheet m
                    JOIN students s ON m.student_id = s.id
                    JOIN course c ON m.course_id = c.id
                    ORDER BY m.id DESC
                ");
                
            } catch (Exception $e) {
                $conn->rollback();
                $errorMsg = $e->getMessage();
            }
        } else {
            $errorMsg = implode("<br>", $errors);
        }
    }
    
    // Delete Marksheet Form Submission
    if (isset($_POST['action']) && $_POST['action'] === 'delete_marksheet') {
        $marksheet_id = (int)$_POST['marksheet_id'];
        
        if ($marksheet_id > 0) {
            // Start transaction
            $conn->begin_transaction();
            
            try {
                // First check if marksheet exists
                $check_stmt = $conn->prepare("SELECT id FROM marksheet WHERE id = ?");
                $check_stmt->bind_param("i", $marksheet_id);
                $check_stmt->execute();
                $exists = $check_stmt->get_result()->num_rows > 0;
                $check_stmt->close();
                
                if (!$exists) {
                    throw new Exception("Marksheet not found");
                }
                
                // Delete marksheet
                $stmt = $conn->prepare("DELETE FROM marksheet WHERE id = ?");
                $stmt->bind_param("i", $marksheet_id);
                
                if (!$stmt->execute()) {
                    throw new Exception("Error deleting marksheet: " . $stmt->error);
                }
                
                $affected_rows = $stmt->affected_rows;
                $stmt->close();
                
                if ($affected_rows === 0) {
                    throw new Exception("No marksheet was deleted. It may have already been removed.");
                }
                
                // Commit transaction
                $conn->commit();
                $successMsg = "Marksheet deleted successfully!";
                
                // Refresh marksheets list
                $marksheets = $conn->query("
                    SELECT m.*, s.name as student_name, s.username as enrollment_no, c.coursename
                    FROM marksheet m
                    JOIN students s ON m.student_id = s.id
                    JOIN course c ON m.course_id = c.id
                    ORDER BY m.id DESC
                ");
                
            } catch (Exception $e) {
                $conn->rollback();
                $errorMsg = "Error deleting marksheet: " . $e->getMessage();
            }
        } else {
            $errorMsg = "Invalid marksheet ID";
        }
    }
}

// Fetch courses for dropdown
$courses = $conn->query("SELECT * FROM course WHERE status = 1 ORDER BY coursename");

// Fetch marksheets for the view tab
if (!isset($marksheets)) {
    $marksheets = $conn->query("
        SELECT m.*, s.name as student_name, s.username as enrollment_no, c.coursename
        FROM marksheet m
        JOIN students s ON m.student_id = s.id
        JOIN course c ON m.course_id = c.id
        ORDER BY m.id DESC
    ");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Marksheet Management System</title>
    <meta name="description" content="Admin Dashboard">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap & FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/admin.css">

    </head>
<body>
<?php
$sidebar = __DIR__ . "/../partials/admin_sidebar.php";

if (!file_exists($sidebar)) {
    die("Sidebar missing: " . $sidebar);
}

include_once($sidebar);
?>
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

            <h2><i class="fas fa-file-contract"></i> Marksheet Management System</h2>
            
            <!-- Navigation Tabs -->
            <ul class="nav nav-tabs" id="myTab" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="add-marksheet-tab" data-toggle="tab" href="#add-marksheet" role="tab">
                        <i class="fas fa-file-alt"></i> Generate Marksheet
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="view-marksheets-tab" data-toggle="tab" href="#view-marksheets" role="tab">
                        <i class="fas fa-list"></i> View Marksheets
                    </a>
                </li>
            </ul>
            
            <div class="tab-content" id="myTabContent">
                <!-- Add Marksheet Tab -->
                <div class="tab-pane fade show active" id="add-marksheet" role="tabpanel">
                    <div class="card mt-3">
                        <div class="card-header">Generate New Marksheet</div>
                        <div class="card-body">
                            <form method="POST" id="marksheet-form">
                                <input type="hidden" name="action" value="add_marksheet">
                                
                                <!-- Course and Student Selection -->
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label><i class="fas fa-graduation-cap"></i> Select Course *</label>
                                            <select name="course_id" id="course_id" class="form-control" required onchange="loadStudents()">
                                                <option value="">Select Course</option>
                                                <?php while ($course = $courses->fetch_assoc()): ?>
                                                    <option value="<?= $course['id']; ?>">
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
                                                <option value="">First select a course</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Marksheet Details -->
                                <div class="row">
                                        <div class="col-md-4">
    <div class="form-group">
        <label><i class="fas fa-id-card"></i> Marksheet Serial No *</label>
        <div class="input-group">
            <input type="text" name="marksheet_serial_no" id="marksheet_serial_no" class="form-control" required 
                   placeholder="MS-2024-001" autocomplete="off">
            <div class="input-group-append">
                <button type="button" class="btn btn-outline-secondary" onclick="generateSerialNumber()">
                    <i class="fas fa-magic"></i> Auto
                </button>
            </div>
        </div>
        <small class="form-text text-muted">Printed on the marksheet as &quot;Sr No&quot;. This is only stored in <code>marksheet_serial_no</code> — it does not change the student&apos;s database ID.</small>
    </div>
</div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label><i class="fas fa-book"></i> Semester *</label>
                                            <input type="text" name="semester" class="form-control" required 
                                                   placeholder="1st Semester">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label><i class="fas fa-calendar-alt"></i> Academic Year *</label>
                                            <input type="text" name="academic_year" class="form-control" required 
                                                   placeholder="2024-25">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label><i class="fas fa-clock"></i> Session *</label>
                                            <input type="text" name="session" class="form-control" required 
                                                   placeholder="2024-2025">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label><i class="fas fa-calendar-day"></i> Exam Date *</label>
                                            <input type="date" name="exam_date" class="form-control" required>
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
                                
                                <!-- Add this after the subjects-container div -->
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
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-success mt-3">
                                    <i class="fas fa-save"></i> Generate Marksheet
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
                            <div class="form-group mb-3">
                                <label for="marksheet-name-filter" class="mb-1"><i class="fas fa-search"></i> Search by student name</label>
                                <input type="text" id="marksheet-name-filter" class="form-control" placeholder="Type to filter the list…" autocomplete="off">
                            </div>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover" id="marksheets-table">
                                    <thead class="thead-dark">
                                        <tr>
                                            <th>Serial No</th>
                                            <th>Student Name</th>
                                            <th>Enrollment No</th>
                                            <th>Course</th>
                                            <th>Semester</th>
                                            <th>Percentage</th>
                                            <th>Grade</th>
                                            <th>Result</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($marksheets->num_rows > 0): ?>
                                            <?php while ($marksheet = $marksheets->fetch_assoc()): ?>
                                                <tr class="marksheet-list-row" data-student-name="<?= htmlspecialchars($marksheet['student_name'], ENT_QUOTES, 'UTF-8'); ?>">
                                                    <td><?= htmlspecialchars($marksheet['marksheet_serial_no']); ?></td>
                                                    <td><?= htmlspecialchars($marksheet['student_name']); ?></td>
                                                    <td><?= htmlspecialchars($marksheet['enrollment_no']); ?></td>
                                                    <td><?= htmlspecialchars($marksheet['coursename']); ?></td>
                                                    <td><?= htmlspecialchars($marksheet['semester']); ?></td>
                                                    <td><?= number_format($marksheet['percentage'], 2); ?>%</td>
                                                    <td><?= htmlspecialchars($marksheet['grade']); ?></td>
                                                    <td>
                                                        <span class="result-badge <?= ($marksheet['result'] == 'PASSED') ? 'badge-passed' : 'badge-failed'; ?>">
                                                            <?= $marksheet['result']; ?>
                                                        </span>
                                                    </td>
                                                    <td class="action-buttons">
                                                        <a href="view_marksheet.php?id=<?= $marksheet['id']; ?>" class="btn btn-sm btn-primary" target="_blank" title="View Marksheet">
                                                            <i class="fas fa-eye"></i> View
                                                        </a>
                                                        <a href="edit_marksheet.php?id=<?= $marksheet['id']; ?>" class="btn btn-sm btn-warning" title="Edit Marksheet">
                                                            <i class="fas fa-edit"></i> Edit
                                                        </a>
                                                        <a href="download_marksheet.php?id=<?= $marksheet['id']; ?>" class="btn btn-sm btn-success" target="_blank" title="Download PDF">
                                                            <i class="fas fa-download"></i> Download
                                                        </a>
                                                        <button class="btn btn-sm btn-danger" onclick="deleteMarksheet(<?= $marksheet['id']; ?>, '<?= htmlspecialchars($marksheet['student_name']); ?>')" title="Delete Marksheet">
                                                            <i class="fas fa-trash"></i> Delete
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="9" class="text-center">No marksheets found</td>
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
    </div>

    <!-- JavaScript -->
   
    <script>
        $(document).ready(function() {
            // Handle window resize
            $(window).on('resize', function() {
                if ($(window).width() > 992) {
                    $('.left-panel').removeClass('active');
                    $('body').removeClass('sidebar-active');
                }
            });
           
            // Auto-dismiss alerts after 5 seconds
            setTimeout(function() {
                $('.alert').alert('close');
            }, 5000);

            // Auto-show/hide subject rows based on content
            $(document).on('input', '.subject-name', function() {
                updateSubjectVisibility();
                
                // If user starts typing in the last visible row, show the next one
                const allRows = document.querySelectorAll('.subject-row');
                const currentRowIndex = Array.from(allRows).indexOf(this.closest('.subject-row'));
                
                if (this.value.trim() !== '' && currentRowIndex === getLastVisibleRowIndex()) {
                    showMoreSubjects();
                }
            });

            // Initialize subject visibility on page load
            updateSubjectVisibility();

            // View tab: filter marksheets by student name (client-side)
            $('#marksheet-name-filter').on('input', function() {
                var q = $(this).val().toLowerCase().trim();
                var $rows = $('#marksheets-table tbody tr.marksheet-list-row');
                $rows.each(function() {
                    var $tr = $(this);
                    var name = (($tr.attr('data-student-name') || '') + '').toLowerCase();
                    $tr.toggle(q === '' || name.indexOf(q) !== -1);
                });
            });
        });

        function loadStudents() {
            const courseId = document.getElementById('course_id').value;
            const studentSelect = document.getElementById('student_id');
            
            if (courseId) {
                fetch('get_students.php?course_id=' + courseId)
                    .then(response => response.json())
                    .then(data => {
                        studentSelect.innerHTML = '<option value="">Select Student</option>';
                        data.forEach(student => {
                            studentSelect.innerHTML += `<option value="${student.id}">${student.name} (${student.username})</option>`;
                        });
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        studentSelect.innerHTML = '<option value="">Error loading students</option>';
                    });
            } else {
                studentSelect.innerHTML = '<option value="">First select a course</option>';
            }
        }

        function generateSerialNumber() {
            // Simple client-side generation based on current timestamp
            const year = new Date().getFullYear();
            const timestamp = Date.now().toString().slice(-6);
            const serialNo = `MS-${year}-${timestamp}`;
            
            document.getElementById('marksheet_serial_no').value = serialNo;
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

        // Add this new function to manage subject row visibility
        function updateSubjectVisibility() {
            const subjectRows = document.querySelectorAll('.subject-row');
            let visibleEmptyRows = 0;
            
            // First, hide all empty rows
            subjectRows.forEach((row, index) => {
                const nameInput = row.querySelector('.subject-name');
                const hasContent = nameInput.value.trim() !== '';
                
                if (!hasContent) {
                    row.style.display = 'none';
                } else {
                    row.style.display = 'block';
                }
            });
            
            // Then show at least 3 empty rows
            subjectRows.forEach((row, index) => {
                const nameInput = row.querySelector('.subject-name');
                const hasContent = nameInput.value.trim() !== '';
                
                if (!hasContent && visibleEmptyRows < 3) {
                    row.style.display = 'block';
                    visibleEmptyRows++;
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

        // Auto-calculate totals as user enters marks
        $(document).on('input', '.max-marks, .obtained-marks', function() {
            calculateTotals();
        });

        function calculateTotals() {
            let totalMax = 0;
            let totalObtained = 0;
            
            // Loop through all subject rows
            document.querySelectorAll('.subject-row').forEach(row => {
                const nameInput = row.querySelector('.subject-name');
                
                // Only calculate if subject name is provided and row is visible
                if (nameInput.value.trim() !== '' && row.style.display !== 'none') {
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
        }

        // Delete marksheet function
        function deleteMarksheet(marksheetId, studentName) {
            if (confirm(`Are you sure you want to delete the marksheet for ${studentName}?\n\nThis action cannot be undone and will permanently remove all marksheet data.`)) {
                // Show loading
                const btn = event.target.closest('button');
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                btn.disabled = true;
                
                // Create form to submit delete request
                const form = document.createElement('form');
                form.method = 'POST';
                form.style.display = 'none';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'delete_marksheet';
                
                const idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = 'marksheet_id';
                idInput.value = marksheetId;
                
                form.appendChild(actionInput);
                form.appendChild(idInput);
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Initial calculation on page load
        document.addEventListener('DOMContentLoaded', function() {
            calculateTotals();
            updateSubjectVisibility();
        });
    </script>
    <!-- jQuery + Bootstrap (same as dashboard) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>
<script src="../assets/admin.js"></script>
</body>
</html>
