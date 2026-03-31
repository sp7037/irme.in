<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session and check student access
session_start();
if (!isset($_SESSION['username']) || $_SESSION['username'] == '') {
    header("location:index.php");
    exit();
}

// Database connection
include_once("include/config.php");

$userid = $_SESSION['userid'];
$username = $_SESSION['username'];

// Fetch all certificates for the logged-in student
$query = "SELECT c.*, 
           s.name as student_name, 
           s.username as enrollment_no, 
           co.coursename,
           co.id as course_id
    FROM certificate c 
    JOIN students s ON c.student_id = s.id 
    JOIN course co ON c.course_id = co.id 
    WHERE c.student_id = ?
    ORDER BY c.issue_date DESC";

$stmt = $conn->prepare($query);
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

$stmt->bind_param("i", $userid);
if (!$stmt->execute()) {
    die("Execute failed: " . $stmt->error);
}

$certificates = $stmt->get_result();
$stmt->close();

// Count certificates by type
$completion_count = 0;
$council_count = 0;
$total_count = $certificates->num_rows;

// Store certificates in array for reuse
$certificates_array = array();
while ($cert = $certificates->fetch_assoc()) {
    $certificates_array[] = $cert;
    if ($cert['certificate_type'] == 'completion') {
        $completion_count++;
    } elseif ($cert['certificate_type'] == 'council') {
        $council_count++;
    }
}

// Include header if available
if (file_exists('include/header.php')) {
    include('include/header.php');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Certificates - IRME Student Portal</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px 0;
        }

        /* Student Header */
        .student-header {
            background: rgba(255, 255, 255, 0.95);
            padding: 15px 0;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .student-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .student-info {
            display: flex;
            align-items: center;
        }

        .student-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 20px;
            margin-right: 15px;
        }

        .student-details h5 {
            margin: 0;
            color: #2c3e50;
            font-weight: 600;
        }

        .student-details small {
            color: #7f8c8d;
        }

        .nav-buttons .btn {
            margin-left: 10px;
            border-radius: 25px;
            font-weight: 500;
        }

        .container-wrapper {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Page Title */
        .page-title {
            text-align: center;
            color: white;
            margin-bottom: 30px;
        }

        .page-title h2 {
            font-weight: 700;
            margin-bottom: 10px;
        }

        /* Statistics Cards */
        .stats-row {
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            border-left: 4px solid transparent;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card.completion {
            border-left-color: #28a745;
        }

        .stat-card.council {
            border-left-color: #007bff;
        }

        .stat-card.total {
            border-left-color: #6f42c1;
        }

        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }

        .completion-icon { color: #28a745; }
        .council-icon { color: #007bff; }
        .total-icon { color: #6f42c1; }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 10px;
        }

        /* Certificate Cards */
        .certificate-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            border-left: 5px solid transparent;
        }

        .certificate-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }

        .certificate-card.completion {
            border-left-color: #28a745;
        }

        .certificate-card.council {
            border-left-color: #007bff;
        }

        .certificate-type-badge {
            display: inline-flex;
            align-items: center;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 15px;
        }

        .completion-badge {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }

        .council-badge {
            background: linear-gradient(135deg, #007bff, #6610f2);
            color: white;
        }

        .certificate-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 15px;
        }

        .certificate-details {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }

        .btn-view-certificate {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 10px 25px;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
        }

        .btn-view-certificate:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
            color: white;
            text-decoration: none;
        }

        .btn-view-certificate i {
            margin-right: 8px;
        }

        .certificate-status {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: 10px;
            font-size: 0.8rem;
            color: #28a745;
        }

        .certificate-status i {
            margin-right: 5px;
        }

        .no-certificates {
            text-align: center;
            padding: 50px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .no-certificates i {
            font-size: 3rem;
            color: #6c757d;
            margin-bottom: 20px;
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .student-nav {
                flex-direction: column;
                text-align: center;
            }

            .nav-buttons {
                margin-top: 15px;
            }

            .nav-buttons .btn {
                margin: 5px;
            }

            .certificate-details .col-md-6 {
                margin-bottom: 10px;
            }
        }
    </style>
</head>

<body>
    <!-- Student Header (only if header.php not included) -->
    <?php if (!file_exists('include/header.php')): ?>
    <div class="student-header">
        <div class="student-nav">
            <div class="student-info">
                <div class="student-avatar">
                    <?= strtoupper(substr($username, 0, 1)) ?>
                </div>
                <div class="student-details">
                    <h5><?= htmlspecialchars($username) ?></h5>
                    <small>Student Portal | My Certificates</small>
                </div>
            </div>
            <div class="nav-buttons">
                <a href="dashboard.php" class="btn btn-outline-primary">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="my_marksheets.php" class="btn btn-outline-info">
                    <i class="fas fa-file-alt"></i> Marksheets
                </a>
                <a href="logout.php" class="btn btn-outline-danger">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="container-wrapper">
        <!-- Page Title -->
        <div class="page-title">
            <h2><i class="fas fa-certificate"></i> My Certificates</h2>
            <p>View and download your academic certificates</p>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-row">
            <div class="row">
                <div class="col-md-4">
                    <div class="stat-card completion">
                        <i class="fas fa-graduation-cap stat-icon completion-icon"></i>
                        <div class="stat-number"><?= $completion_count ?></div>
                        <div>Completion Certificates</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card council">
                        <i class="fas fa-medal stat-icon council-icon"></i>
                        <div class="stat-number"><?= $council_count ?></div>
                        <div>Council Certificates</div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="stat-card total">
                        <i class="fas fa-certificate stat-icon total-icon"></i>
                        <div class="stat-number"><?= $total_count ?></div>
                        <div>Total Certificates</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Certificates List -->
        <?php if ($total_count > 0): ?>
            <?php foreach ($certificates_array as $cert): ?>
                <div class="certificate-card <?= $cert['certificate_type'] ?>">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <div class="certificate-type-badge <?= $cert['certificate_type'] == 'completion' ? 'completion-badge' : 'council-badge' ?>">
                                <i class="fas fa-<?= $cert['certificate_type'] == 'completion' ? 'graduation-cap' : 'medal' ?>"></i>
                                <?= ucfirst($cert['certificate_type']) ?> Certificate
                            </div>
                            
                            <div class="certificate-title">
                                <?= htmlspecialchars($cert['coursename']) ?>
                            </div>
                            
                            <div class="certificate-details">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Certificate No:</strong> <?= htmlspecialchars($cert['certificate_serial_no'] ?? 'N/A') ?><br>
                                        <strong>Issue Date:</strong> <?= date('d M, Y', strtotime($cert['issue_date'])) ?><br>
                                        <?php if ($cert['certificate_type'] == 'council'): ?>
                                            <strong>Registration No:</strong> <?= htmlspecialchars($cert['council_reg_no'] ?? 'N/A') ?><br>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Session:</strong> <?= htmlspecialchars($cert['session'] ?? 'N/A') ?><br>
                                        <strong>Duration:</strong> <?= htmlspecialchars($cert['duration'] ?? 'N/A') ?><br>
                                        <?php if (!empty($cert['validity_date']) && $cert['validity_date'] != '0000-00-00'): ?>
                                            <strong>Valid Until:</strong> <?= date('d M, Y', strtotime($cert['validity_date'])) ?>
                                        <?php else: ?>
                                            <strong>Validity:</strong> Lifetime
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4 text-center">
                            <?php if ($cert['certificate_type'] == 'completion'): ?>
                                <a href="view_certificate.php?course_id=<?= $cert['course_id'] ?>" 
                                   class="btn-view-certificate" target="_blank">
                                    <i class="fas fa-eye"></i> View Certificate
                                </a>
                            <?php else: ?>
                                <a href="view_council_certificate.php?student_id=<?= $userid ?>&course_id=<?= $cert['course_id'] ?>" 
                                   class="btn-view-certificate" target="_blank">
                                    <i class="fas fa-eye"></i> View Certificate
                                </a>
                            <?php endif; ?>
                            
                            <div class="certificate-status">
                                <i class="fas fa-shield-alt"></i>
                                Verified & Authentic
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
        <?php else: ?>
            <div class="no-certificates">
                <i class="fas fa-certificate"></i>
                <h4>No Certificates Available</h4>
                <p class="text-muted">You don't have any certificates issued yet. Certificates will appear here once they are generated by the administration.</p>
                <a href="dashboard.php" class="btn btn-primary">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        <?php endif; ?>

        <!-- Information Section -->
        <?php if ($total_count > 0): ?>
        <div class="mt-4">
            <div class="alert alert-info">
                <h5><i class="fas fa-info-circle"></i> Certificate Information</h5>
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Completion Certificate:</strong> Official proof of course completion, valid for all academic and professional purposes.</p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Council Certificate:</strong> Professional registration certificate required for practice in your field.</p>
                    </div>
                </div>
                <hr>
                <p class="mb-0">
                    <i class="fas fa-globe"></i> <strong>Verification:</strong> 
                    All certificates can be verified online at <strong>www.irme.in</strong>
                </p>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/4.6.2/js/bootstrap.min.js"></script>
    <script>
        $(document).ready(function() {
            // Add hover effects
            $('.certificate-card').hover(
                function() {
                    $(this).find('.btn-view-certificate').css('transform', 'translateY(-2px) scale(1.05)');
                },
                function() {
                    $(this).find('.btn-view-certificate').css('transform', 'translateY(0) scale(1)');
                }
            );

            // Click tracking
            $('.btn-view-certificate').click(function() {
                var certificateType = $(this).closest('.certificate-card').hasClass('completion') ? 'Completion' : 'Council';
                console.log('Opening ' + certificateType + ' Certificate');
            });

            // Success message
            <?php if ($total_count > 0): ?>
                console.log('<?= $total_count ?> certificate(s) loaded successfully');
            <?php endif; ?>
        });
    </script>
</body>
</html>

<?php
// Include footer if available
if (file_exists('include/footer.php')) {
    include('include/footer.php');
}
?>