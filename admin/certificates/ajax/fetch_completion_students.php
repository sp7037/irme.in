<?php
include_once("../../include/config.php");

if (!isset($_POST['course_id']) || empty($_POST['course_id'])) {
    echo "<p class='text-danger'>Invalid request.</p>";
    exit();
}

$course_id = mysqli_real_escape_string($conn, $_POST['course_id']);

// Fetch students with their completion certificate status
$query = "
    SELECT s.*, 
           c.id as cert_id,
           c.issue_date,
           c.session,
           c.duration,
           c.validity_date
    FROM students s 
    LEFT JOIN certificate c ON s.id = c.student_id 
                             AND c.course_id = '$course_id' 
                             AND c.certificate_type = 'completion'
    WHERE s.courseid = '$course_id' 
      AND s.status = 1
    ORDER BY s.name ASC
";

$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) > 0) {
    echo '<div class="card">
            <div class="card-header">
                <h6 class="mb-0"><i class="fas fa-users"></i> Students List - Completion Certificates</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>Enrollment No</th>
                                <th>Email</th>
                                <th>Certificate Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>';

    while ($student = mysqli_fetch_assoc($result)) {
        $hasCertificate = !empty($student['cert_id']);
        
        echo "<tr>
                <td>
                    <div class='d-flex align-items-center'>
                        <div class='avatar-sm me-3' style='width: 40px; height: 40px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; margin-right: 10px;'>
                            " . strtoupper(substr($student['name'], 0, 1)) . "
                        </div>
                        <div>
                            <strong>" . htmlspecialchars($student['name']) . "</strong><br>
                            <small class='text-muted'>ID: " . $student['id'] . "</small>
                        </div>
                    </div>
                </td>
                <td>" . htmlspecialchars($student['username']) . "</td>
                <td>" . htmlspecialchars($student['email']) . "</td>
                <td>";
        
        if ($hasCertificate) {
            echo "<span class='badge badge-success'>
                    <i class='fas fa-check-circle'></i> Generated
                  </span><br>
                  <small class='text-muted'>
                    Issued: " . date('d-m-Y', strtotime($student['issue_date'])) . "
                  </small>";
        } else {
            echo "<span class='badge badge-warning'>
                    <i class='fas fa-clock'></i> Not Generated
                  </span>";
        }
        
        echo "</td>
              <td>";
        
        if ($hasCertificate) {
            echo "<a href='view_certificate.php?id=" . $student['cert_id'] . "&type=completion' 
                     class='btn btn-sm btn-primary me-2' target='_blank'>
                    <i class='fas fa-eye'></i> View
                  </a>
                  <a href='download_certificate.php?id=" . $student['cert_id'] . "&type=completion' 
                     class='btn btn-sm btn-success' target='_blank'>
                    <i class='fas fa-download'></i> Download
                  </a>";
        } else {
            echo "<button class='btn btn-sm btn-primary generate-completion' 
                         data-student-id='" . $student['id'] . "'
                         data-student-name='" . htmlspecialchars($student['name']) . "'>
                    <i class='fas fa-certificate'></i> Generate Certificate
                  </button>";
        }
        
        echo "</td>
              </tr>";
    }

    echo '        </tbody>
                    </table>
                </div>
            </div>
          </div>';
} else {
    echo '<div class="alert alert-info">
            <i class="fas fa-info-circle"></i> No students found for this course.
          </div>';
}
?>