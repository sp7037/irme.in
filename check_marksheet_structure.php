<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include your config file
include_once("include/config.php");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marksheet Table Analysis</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h1, h2 {
            color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        .action-box {
            background: #e3f2fd;
            border: 1px solid #2196f3;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
        .warning {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
        }
        .success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
        }
        .button {
            background: #007bff;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 10px 5px;
        }
        .button:hover {
            background: #0056b3;
        }
        .danger {
            background: #dc3545;
        }
        .danger:hover {
            background: #c82333;
        }
        pre {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📊 Marksheet Table Structure Analysis</h1>
        
        <?php
        // Check current marksheet table structure
        echo "<h2>🔍 Current Marksheet Table Structure</h2>";
        
        $structure_query = "DESCRIBE marksheet";
        $result = mysqli_query($conn, $structure_query);
        
        if ($result) {
            echo "<table>";
            echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
            
            $current_fields = [];
            while ($row = mysqli_fetch_assoc($result)) {
                $current_fields[] = $row['Field'];
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Default'] ?? 'NULL') . "</td>";
                echo "<td>" . htmlspecialchars($row['Extra']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            // Check if it has the new structure we need
            $required_fields = [
                'id', 'student_id', 'course_id', 'marksheet_serial_no', 
                'semester', 'academic_year', 'session', 'exam_date',
                'total_marks', 'obtained_marks', 'percentage', 'grade', 
                'result', 'subjects_data', 'issue_date'
            ];
            
            $missing_fields = array_diff($required_fields, $current_fields);
            $extra_fields = array_diff($current_fields, $required_fields);
            
            echo "<h2>📋 Compatibility Analysis</h2>";
            
            if (empty($missing_fields)) {
                echo "<div class='success'>";
                echo "<h3>✅ Perfect Match!</h3>";
                echo "<p>Your marksheet table already has all the required fields for the new system.</p>";
                echo "<p>You can proceed directly to use the marksheet management system.</p>";
                echo "</div>";
                
                echo "<div style='text-align: center;'>";
                echo "<a href='marksheets/' class='button'>🚀 Go to Marksheet System</a>";
                echo "</div>";
                
            } else {
                echo "<div class='warning'>";
                echo "<h3>⚠️ Missing Fields Detected</h3>";
                echo "<p>Your current marksheet table is missing some required fields:</p>";
                echo "<ul>";
                foreach ($missing_fields as $field) {
                    echo "<li><strong>$field</strong></li>";
                }
                echo "</ul>";
                echo "</div>";
                
                echo "<div class='action-box'>";
                echo "<h3>🔧 Recommended Action</h3>";
                echo "<p>We need to add the missing fields to make your table compatible with the new system.</p>";
                echo "<a href='?action=update_table' class='button'>🔄 Update Table Structure</a>";
                echo "<a href='?action=backup_first' class='button warning'>📋 Show Backup Instructions</a>";
                echo "</div>";
            }
            
            if (!empty($extra_fields)) {
                echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
                echo "<h4>ℹ️ Additional Fields Found</h4>";
                echo "<p>These fields exist in your table but aren't used by the new system:</p>";
                echo "<ul>";
                foreach ($extra_fields as $field) {
                    echo "<li>$field</li>";
                }
                echo "</ul>";
                echo "<p><small>These fields will be preserved and won't affect the new system.</small></p>";
                echo "</div>";
            }
        }
        
        // Check data in current table
        echo "<h2>📊 Current Data</h2>";
        $data_query = "SELECT COUNT(*) as count FROM marksheet";
        $data_result = mysqli_query($conn, $data_query);
        
        if ($data_result) {
            $count = mysqli_fetch_assoc($data_result)['count'];
            echo "<p>Current records in marksheet table: <strong>$count</strong></p>";
            
            if ($count > 0) {
                echo "<div class='warning'>";
                echo "<h4>⚠️ Existing Data Found</h4>";
                echo "<p>You have $count records in your marksheet table. Please ensure you have a backup before making any structural changes.</p>";
                echo "</div>";
                
                // Show sample data
                $sample_query = "SELECT * FROM marksheet LIMIT 3";
                $sample_result = mysqli_query($conn, $sample_query);
                
                if ($sample_result && mysqli_num_rows($sample_result) > 0) {
                    echo "<h3>📋 Sample Data (First 3 records)</h3>";
                    echo "<div style='overflow-x: auto;'>";
                    echo "<table>";
                    
                    // Get column names
                    $fields = mysqli_fetch_fields($sample_result);
                    echo "<tr>";
                    foreach ($fields as $field) {
                        echo "<th>" . htmlspecialchars($field->name) . "</th>";
                    }
                    echo "</tr>";
                    
                    // Show data
                    while ($row = mysqli_fetch_assoc($sample_result)) {
                        echo "<tr>";
                        foreach ($row as $value) {
                            $display_value = strlen($value) > 50 ? substr($value, 0, 47) . "..." : $value;
                            echo "<td>" . htmlspecialchars($display_value ?? 'NULL') . "</td>";
                        }
                        echo "</tr>";
                    }
                    echo "</table>";
                    echo "</div>";
                }
            }
        }
        
        // Handle actions
        if (isset($_GET['action'])) {
            if ($_GET['action'] == 'backup_first') {
                echo "<div class='warning'>";
                echo "<h3>💾 Backup Instructions</h3>";
                echo "<p>Before making any changes, please backup your marksheet table:</p>";
                echo "<pre>mysqldump -u your_username -p your_database marksheet > marksheet_backup.sql</pre>";
                echo "<p>Or use phpMyAdmin to export the table.</p>";
                echo "<a href='?' class='button'>← Back</a>";
                echo "</div>";
                
            } elseif ($_GET['action'] == 'update_table') {
                echo "<h2>🔄 Updating Table Structure</h2>";
                
                // Add missing fields one by one
                $updates = [
                    "ALTER TABLE marksheet ADD COLUMN IF NOT EXISTS student_id INT(11) NOT NULL DEFAULT 0",
                    "ALTER TABLE marksheet ADD COLUMN IF NOT EXISTS course_id INT(11) NOT NULL DEFAULT 0", 
                    "ALTER TABLE marksheet ADD COLUMN IF NOT EXISTS marksheet_serial_no VARCHAR(50) NOT NULL DEFAULT ''",
                    "ALTER TABLE marksheet ADD COLUMN IF NOT EXISTS semester VARCHAR(20) NOT NULL DEFAULT ''",
                    "ALTER TABLE marksheet ADD COLUMN IF NOT EXISTS academic_year VARCHAR(10) NOT NULL DEFAULT ''",
                    "ALTER TABLE marksheet ADD COLUMN IF NOT EXISTS session VARCHAR(20) NOT NULL DEFAULT ''",
                    "ALTER TABLE marksheet ADD COLUMN IF NOT EXISTS exam_date DATE NULL",
                    "ALTER TABLE marksheet ADD COLUMN IF NOT EXISTS total_marks INT(11) NOT NULL DEFAULT 0",
                    "ALTER TABLE marksheet ADD COLUMN IF NOT EXISTS obtained_marks INT(11) NOT NULL DEFAULT 0",
                    "ALTER TABLE marksheet ADD COLUMN IF NOT EXISTS percentage DECIMAL(5,2) NOT NULL DEFAULT 0.00",
                    "ALTER TABLE marksheet ADD COLUMN IF NOT EXISTS grade VARCHAR(5) NOT NULL DEFAULT ''",
                    "ALTER TABLE marksheet ADD COLUMN IF NOT EXISTS result ENUM('PASSED','FAILED') NOT NULL DEFAULT 'FAILED'",
                    "ALTER TABLE marksheet ADD COLUMN IF NOT EXISTS subjects_data TEXT",
                    "ALTER TABLE marksheet ADD COLUMN IF NOT EXISTS issue_date DATE NULL"
                ];
                
                foreach ($updates as $sql) {
                    echo "<div style='margin: 10px 0; padding: 10px; border: 1px solid #ddd; border-radius: 5px;'>";
                    if (mysqli_query($conn, $sql)) {
                        echo "<p style='color: green;'>✓ Update successful</p>";
                    } else {
                        echo "<p style='color: red;'>✗ Error: " . mysqli_error($conn) . "</p>";
                    }
                    echo "</div>";
                }
                
                echo "<div class='success'>";
                echo "<h3>🎉 Update Complete!</h3>";
                echo "<p>Your marksheet table has been updated with the required fields.</p>";
                echo "<a href='?' class='button'>🔄 Check Structure Again</a>";
                echo "<a href='marksheets/' class='button'>🚀 Go to Marksheet System</a>";
                echo "</div>";
            }
        }
        ?>
        
    </div>
</body>
</html>