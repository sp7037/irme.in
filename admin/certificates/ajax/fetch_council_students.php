<?php
include_once("../../include/config.php");

if (!isset($_POST['course_id']) || empty($_POST['course_id'])) {
    echo "<p class='text-danger'>Invalid request.</p>";
    exit();
}

$course_id = mysqli_real_escape_string($conn, $_POST['course_id']);

// Fetch students with their council certificate status and completion status
$query = "
    SELECT s.*, 
           cc.id as council_cert_id,
           cc.issue_date as council_issue_date,
           cc.council_reg_no,
           cc.certificate_serial_no,
           cc.validity_date as council_validity,
           comp.id as completion_cert_id
    FROM students s 
    LEFT JOIN certificate cc ON s.id = cc.student_id 
                              AND cc.course_id = '$course_id' 
                              AND cc.certificate_type = 'council'
    LEFT JOIN certificate comp ON s.id = comp.student_id 
                                AND comp.course_id = '$course_id' 
                                AND comp.certificate_type = 'completion'
    WHERE s.courseid = '$course_id' 
      AND s.status = 1
    ORDER BY s.name ASC
";

$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) > 0) {
    echo '<div class="card">
            <div class="card-header">
                <h6 class="mb-0"><i class="fas fa-award"></i> Students List - Council Certificates</h6>
                <small class="text-white-50">Council certificates require completion certificate to be generated first</small>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>Enrollment No</th>
                                <th>Completion Cert</th>
                                <th>Council Cert</th>
                                <th>Registration No</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>';

    while ($student = mysqli_fetch_assoc($result)) {
        $hasCouncilCert = !empty($student['council_cert_id']);
        $hasCompletionCert = !empty($student['completion_cert_id']);
        
        echo "<tr>
                <td>
                    <div class='d-flex align-items-center'>
                        <div class='avatar-sm me-3' style='width: 40px; height: 40px; background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; margin-right: 10px;'>
                            " . strtoupper(substr($student['name'], 0, 1)) . "
                        </div>
                        <div>
                            <strong>" . htmlspecialchars($student['name']) . "</strong><br>
                            <small class='text-muted'>ID: " . $student['id'] . "</small>
                        </div>
                    </div>
                </td>
                <td>" . htmlspecialchars($student['username']) . "</td>
                <td>";
        
        if ($hasCompletionCert) {
            echo "<span class='badge badge-success'>
                    <i class='fas fa-check-circle'></i> Available
                  </span>";
        } else {
            echo "<span class='badge badge-danger'>
                    <i class='fas fa-times-circle'></i> Required
                  </span>";
        }
        
        echo "</td>
              <td>";
        
        if ($hasCouncilCert) {
            echo "<span class='badge badge-success'>
                    <i class='fas fa-check-circle'></i> Generated
                  </span><br>
                  <small class='text-muted'>
                    Issued: " . date('d-m-Y', strtotime($student['council_issue_date'])) . "
                  </small>";
        } else {
            echo "<span class='badge badge-warning'>
                    <i class='fas fa-clock'></i> Not Generated
                  </span>";
        }
        
        echo "</td>
              <td>";
        
        if ($hasCouncilCert) {
            echo "<strong>" . htmlspecialchars($student['council_reg_no']) . "</strong><br>
                  <small class='text-muted'>Serial: " . htmlspecialchars($student['certificate_serial_no']) . "</small>";
        } else {
            echo "<span class='text-muted'>Will be auto-generated</span>";
        }
        
        echo "</td>
              <td>";
        
        if ($hasCouncilCert) {
            echo "<a href='view_certificate.php?id=" . $student['council_cert_id'] . "&type=council' 
                     class='btn btn-sm btn-primary me-2' target='_blank'>
                    <i class='fas fa-eye'></i> View
                  </a>
                  <a href='download_certificate.php?id=" . $student['council_cert_id'] . "&type=council' 
                     class='btn btn-sm btn-success' target='_blank'>
                    <i class='fas fa-download'></i> Download
                  </a>";
        } else if ($hasCompletionCert) {
            echo "<button class='btn btn-sm btn-primary generate-council' 
                         data-student-id='" . $student['id'] . "'
                         data-student-name='" . htmlspecialchars($student['name']) . "'>
                    <i class='fas fa-award'></i> Generate Council Cert
                  </button>";
        } else {
            echo "<button class='btn btn-sm btn-secondary' disabled>
                    <i class='fas fa-lock'></i> Completion Cert Required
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