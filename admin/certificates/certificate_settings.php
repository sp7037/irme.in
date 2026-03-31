<?php
session_start();
include_once("../include/config.php");

// Check if Admin is logged in
if (!isset($_SESSION['aid']) || empty($_SESSION['aid'])) {
    header("location:../index.php");
    exit();
}

$successMsg = "";
$errorMsg = "";

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'update_settings') {
        $settings = [
            'institute_name' => $_POST['institute_name'],
            'institute_subtitle' => $_POST['institute_subtitle'],
            'institute_address' => $_POST['institute_address'],
            'certificate_validity_years' => $_POST['certificate_validity_years'],
            'certificate_prefix_completion' => $_POST['certificate_prefix_completion'],
            'certificate_prefix_council' => $_POST['certificate_prefix_council'],
            'council_reg_prefix' => $_POST['council_reg_prefix'],
            'auto_generate_serial' => isset($_POST['auto_generate_serial']) ? '1' : '0',
            'require_completion_for_council' => isset($_POST['require_completion_for_council']) ? '1' : '0'
        ];

        $success = true;
        foreach ($settings as $key => $value) {
            $value = mysqli_real_escape_string($conn, $value);
            $query = "INSERT INTO certificate_settings (setting_key, setting_value) 
                      VALUES ('$key', '$value') 
                      ON DUPLICATE KEY UPDATE setting_value = '$value', updated_at = NOW()";
            
            if (!mysqli_query($conn, $query)) {
                $success = false;
                break;
            }
        }

        if ($success) {
            $successMsg = "Settings updated successfully!";
        } else {
            $errorMsg = "Error updating settings: " . mysqli_error($conn);
        }
    }
}

// Fetch current settings
$settings = [];
$settingsQuery = mysqli_query($conn, "SELECT setting_key, setting_value FROM certificate_settings");
while ($row = mysqli_fetch_assoc($settingsQuery)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Default values if settings don't exist
$defaults = [
    'institute_name' => 'IRME INSTITUTE',
    'institute_subtitle' => 'Institute of Research and Management Education',
    'institute_address' => 'India',
    'certificate_validity_years' => '5',
    'certificate_prefix_completion' => 'CERT',
    'certificate_prefix_council' => 'CERT',
    'council_reg_prefix' => 'IRME',
    'auto_generate_serial' => '1',
    'require_completion_for_council' => '1'
];

foreach ($defaults as $key => $value) {
    if (!isset($settings[$key])) {
        $settings[$key] = $value;
    }
}

// Get certificate statistics
$stats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN certificate_type = 'completion' THEN 1 ELSE 0 END) as completion,
        SUM(CASE WHEN certificate_type = 'council' THEN 1 ELSE 0 END) as council,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
        SUM(CASE WHEN validity_date IS NOT NULL AND validity_date < CURDATE() THEN 1 ELSE 0 END) as expired
    FROM certificate 
    WHERE status != 'deleted'
"));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate Settings - IRME</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fc;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 20px;
        }
        .page-title {
            color: #2c3e50;
            font-weight: 700;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #2c3e50;
        }
        .stat-label {
            color: #7f8c8d;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .form-group label {
            font-weight: 600;
            color: #2c3e50;
        }
        .custom-control-label {
            font-weight: 500;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 25px;
            padding: 10px 30px;
        }
    </style>
</head>
<body>
    <div class="container-fluid px-4">
        <!-- Header -->
        <div class="d-flex justify-content-between align-items-center py-3">
            <h2 class="page-title">
                <i class="fas fa-cog"></i> Certificate Settings
            </h2>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <!-- Success/Error Messages -->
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

        <div class="row">
            <!-- Statistics Cards -->
            <div class="col-md-12 mb-4">
                <div class="row">
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-number"><?= $stats['total'] ?></div>
                            <div class="stat-label">Total Certificates</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-number"><?= $stats['completion'] ?></div>
                            <div class="stat-label">Completion</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-number"><?= $stats['council'] ?></div>
                            <div class="stat-label">Council</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-number"><?= $stats['active'] ?></div>
                            <div class="stat-label">Active</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-number"><?= $stats['expired'] ?></div>
                            <div class="stat-label">Expired</div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stat-card">
                            <div class="stat-number"><?= $stats['total'] - $stats['active'] - $stats['expired'] ?></div>
                            <div class="stat-label">Other</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Settings Form -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-sliders-h"></i> Certificate Configuration</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_settings">
                            
                            <!-- Institute Information -->
                            <h6 class="text-primary mb-3"><i class="fas fa-university"></i> Institute Information</h6>
                            
                            <div class="form-group">
                                <label for="institute_name">Institute Name</label>
                                <input type="text" class="form-control" id="institute_name" name="institute_name" 
                                       value="<?= htmlspecialchars($settings['institute_name']) ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="institute_subtitle">Institute Subtitle</label>
                                <input type="text" class="form-control" id="institute_subtitle" name="institute_subtitle" 
                                       value="<?= htmlspecialchars($settings['institute_subtitle']) ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="institute_address">Institute Address</label>
                                <textarea class="form-control" id="institute_address" name="institute_address" rows="2"><?= htmlspecialchars($settings['institute_address']) ?></textarea>
                            </div>

                            <hr>

                            <!-- Certificate Settings -->
                            <h6 class="text-primary mb-3"><i class="fas fa-certificate"></i> Certificate Settings</h6>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="certificate_validity_years">Default Validity (Years)</label>
                                        <select class="form-control" id="certificate_validity_years" name="certificate_validity_years">
                                            <option value="3" <?= $settings['certificate_validity_years'] == '3' ? 'selected' : '' ?>>3 Years</option>
                                            <option value="5" <?= $settings['certificate_validity_years'] == '5' ? 'selected' : '' ?>>5 Years</option>
                                            <option value="7" <?= $settings['certificate_validity_years'] == '7' ? 'selected' : '' ?>>7 Years</option>
                                            <option value="10" <?= $settings['certificate_validity_years'] == '10' ? 'selected' : '' ?>>10 Years</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="council_reg_prefix">Council Registration Prefix</label>
                                        <input type="text" class="form-control" id="council_reg_prefix" name="council_reg_prefix" 
                                               value="<?= htmlspecialchars($settings['council_reg_prefix']) ?>" maxlength="10" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="certificate_prefix_completion">Completion Cert Prefix</label>
                                        <input type="text" class="form-control" id="certificate_prefix_completion" name="certificate_prefix_completion" 
                                               value="<?= htmlspecialchars($settings['certificate_prefix_completion']) ?>" maxlength="10" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="certificate_prefix_council">Council Cert Prefix</label>
                                        <input type="text" class="form-control" id="certificate_prefix_council" name="certificate_prefix_council" 
                                               value="<?= htmlspecialchars($settings['certificate_prefix_council']) ?>" maxlength="10" required>
                                    </div>
                                </div>
                            </div>

                            <hr>

                            <!-- System Settings -->
                            <h6 class="text-primary mb-3"><i class="fas fa-cogs"></i> System Settings</h6>
                            
                            <div class="custom-control custom-switch mb-3">
                                <input type="checkbox" class="custom-control-input" id="auto_generate_serial" name="auto_generate_serial" 
                                       <?= $settings['auto_generate_serial'] == '1' ? 'checked' : '' ?>>
                                <label class="custom-control-label" for="auto_generate_serial">
                                    Auto-generate Certificate Serial Numbers
                                </label>
                            </div>
                            
                            <div class="custom-control custom-switch mb-3">
                                <input type="checkbox" class="custom-control-input" id="require_completion_for_council" name="require_completion_for_council" 
                                       <?= $settings['require_completion_for_council'] == '1' ? 'checked' : '' ?>>
                                <label class="custom-control-label" for="require_completion_for_council">
                                    Require Completion Certificate before Council Certificate
                                </label>
                            </div>

                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save Settings
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- System Information -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-info-circle"></i> System Information</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>System Version:</strong> 1.0.0</p>
                        <p><strong>PHP Version:</strong> <?= phpversion() ?></p>
                        <p><strong>MySQL Version:</strong> <?= mysqli_get_server_info($conn) ?></p>
                        <p><strong>Last Settings Update:</strong> 
                        <?php 
                        $lastUpdate = mysqli_fetch_assoc(mysqli_query($conn, "SELECT MAX(updated_at) as last_update FROM certificate_settings"));
                        echo $lastUpdate['last_update'] ? date('d-m-Y H:i', strtotime($lastUpdate['last_update'])) : 'Never';
                        ?></p>
                        
                        <hr>
                        
                        <h6><i class="fas fa-database"></i> Database Status</h6>
                        <?php
                        $tables = ['certificate', 'certificate_logs', 'certificate_settings', 'certificate_templates'];
                        foreach ($tables as $table) {
                            $check = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
                            $exists = mysqli_num_rows($check) > 0;
                            echo "<p><i class='fas fa-" . ($exists ? 'check text-success' : 'times text-danger') . "'></i> $table</p>";
                        }
                        ?>
                        
                        <hr>
                        
                        <h6><i class="fas fa-folder"></i> Folder Permissions</h6>
                        <?php
                        $folders = ['exports/', 'exports/pdf/', 'exports/logs/'];
                        foreach ($folders as $folder) {
                            $writable = is_writable($folder);
                            echo "<p><i class='fas fa-" . ($writable ? 'check text-success' : 'times text-danger') . "'></i> $folder</p>";
                        }
                        ?>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-bolt"></i> Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <a href="manage_certificates.php" class="btn btn-outline-primary btn-block mb-2">
                            <i class="fas fa-list"></i> Manage All Certificates
                        </a>
                        <a href="bulk_generation.php" class="btn btn-outline-success btn-block mb-2">
                            <i class="fas fa-layer-group"></i> Bulk Generation
                        </a>
                        <button class="btn btn-outline-warning btn-block mb-2" onclick="clearLogs()">
                            <i class="fas fa-trash"></i> Clear Old Logs
                        </button>
                        <button class="btn btn-outline-info btn-block" onclick="exportSettings()">
                            <i class="fas fa-download"></i> Export Settings
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
        function clearLogs() {
            if (confirm('Are you sure you want to clear old certificate logs?\n\nThis will remove logs older than 90 days.')) {
                // Implementation for clearing logs
                alert('Feature coming soon!');
            }
        }
        
        function exportSettings() {
            // Implementation for exporting settings
            alert('Feature coming soon!');
        }

        // Auto-dismiss alerts
        setTimeout(function() {
            $('.alert').alert('close');
        }, 5000);
    </script>
</body>
</html>