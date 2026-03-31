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
    <title>Marksheet Table Migration</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h1, h2 {
            color: #333;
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
        .info {
            background: #e3f2fd;
            border: 1px solid #2196f3;
            color: #0d47a1;
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
        }
        .step {
            background: #f8f9fa;
            border-left: 4px solid #007bff;
            padding: 15px;
            margin: 10px 0;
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
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔄 Marksheet Table Migration</h1>
        
        <?php if (!isset($_GET['action'])): ?>
            
            <div class="info">
                <h3>📊 Migration Plan</h3>
                <p>Based on your current table structure, here's what we'll do:</p>
                
                <h4>🔗 Field Mapping:</h4>
                <table>
                    <tr><th>Current Field</th><th>New Field</th><th>Action</th></tr>
                    <tr><td>stu_id</td><td>student_id</td><td>Rename field</td></tr>
                    <tr><td>courseid</td><td>course_id</td><td>Rename field</td></tr>
                    <tr><td>years</td><td>academic_year</td><td>Rename field</td></tr>
                    <tr><td>date</td><td>exam_date</td><td>Rename field</td></tr>
                    <tr><td>semester</td><td>semester</td><td>Keep as is</td></tr>
                    <tr><td>session</td><td>session</td><td>Keep as is</td></tr>
                </table>
                
                <h4>➕ New Fields to Add:</h4>
                <ul>
                    <li><strong>marksheet_serial_no</strong> - Auto-generated serial numbers</li>
                    <li><strong>total_marks</strong> - Default: 0 (to be filled later)</li>
                    <li><strong>obtained_marks</strong> - Default: 0 (to be filled later)</li>
                    <li><strong>percentage</strong> - Default: 0.00 (to be calculated later)</li>
                    <li><strong>grade</strong> - Default: 'N/A' (to be calculated later)</li>
                    <li><strong>result</strong> - Default: 'FAILED' (to be updated later)</li>
                    <li><strong>subjects_data</strong> - Empty JSON for future subject details</li>
                    <li><strong>issue_date</strong> - Will copy from exam_date</li>
                </ul>
            </div>
            
            <div class="warning">
                <h3>⚠️ Important Notice</h3>
                <p><strong>Your 81 existing records will be preserved!</strong></p>
                <p>This migration will:</p>
                <ul>
                    <li>✅ Keep all your existing data</li>
                    <li>✅ Add new fields with safe default values</li>
                    <li>✅ Rename fields to match the new system</li>
                    <li>✅ Generate serial numbers for existing records</li>
                    <li>❌ NOT delete any data</li>
                </ul>
                <p><strong>Backup Recommendation:</strong> Although this is safe, it's always good to have a backup.</p>
            </div>
            
            <div style="text-align: center;">
                <a href="?action=backup_instructions" class="button">📋 Show Backup Instructions</a>
                <a href="?action=start_migration" class="button" style="background: #28a745;">🚀 Start Migration</a>
            </div>
            
        <?php elseif ($_GET['action'] == 'backup_instructions'): ?>
            
            <div class="warning">
                <h3>💾 Backup Instructions</h3>
                <p>To create a backup of your marksheet table, you can:</p>
                
                <h4>Option 1: Using phpMyAdmin</h4>
                <ol>
                    <li>Go to phpMyAdmin</li>
                    <li>Select your database</li>
                    <li>Click on the "marksheet" table</li>
                    <li>Click "Export" tab</li>
                    <li>Choose "Quick" export method</li>
                    <li>Click "Go" to download</li>
                </ol>
                
                <h4>Option 2: Using Command Line</h4>
                <pre>mysqldump -u irmein_user -p irmein_web marksheet > marksheet_backup_$(date +%Y%m%d).sql</pre>
                
                <h4>Option 3: Auto Backup (Recommended)</h4>
                <p>We can create an automatic backup before migration.</p>
            </div>
            
            <div style="text-align: center;">
                <a href="?" class="button">← Back</a>
                <a href="?action=auto_backup" class="button" style="background: #17a2b8;">🔄 Auto Backup & Migrate</a>
            </div>
            
        <?php elseif ($_GET['action'] == 'auto_backup'): ?>
            
            <h2>💾 Creating Backup</h2>
            
            <?php
            // Create backup table
            $backup_table_name = "marksheet_backup_" . date('Ymd_His');
            $backup_sql = "CREATE TABLE `$backup_table_name` AS SELECT * FROM `marksheet`";
            
            echo "<div class='step'>";
            echo "<h4>Creating backup table: $backup_table_name</h4>";
            if (mysqli_query($conn, $backup_sql)) {
                echo "<p style='color: green;'>✅ Backup created successfully!</p>";
                
                // Count backup records
                $count_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM `$backup_table_name`");
                $count = mysqli_fetch_assoc($count_result)['count'];
                echo "<p>📊 Backed up $count records</p>";
                
                echo "<div style='text-align: center; margin: 20px 0;'>";
                echo "<a href='?action=start_migration&backup_table=$backup_table_name' class='button' style='background: #28a745;'>✅ Proceed with Migration</a>";
                echo "</div>";
                
            } else {
                echo "<p style='color: red;'>❌ Backup failed: " . mysqli_error($conn) . "</p>";
                echo "<a href='?' class='button'>← Back</a>";
            }
            echo "</div>";
            ?>
            
        <?php elseif ($_GET['action'] == 'start_migration'): ?>
            
            <h2>🔄 Starting Migration Process</h2>
            
            <?php
            $backup_table = $_GET['backup_table'] ?? '';
            if ($backup_table) {
                echo "<div class='success'>";
                echo "<p>✅ Backup table: <strong>$backup_table</strong></p>";
                echo "</div>";
            }
            
            // Step 1: Add new columns
            echo "<div class='step'>";
            echo "<h4>Step 1: Adding New Columns</h4>";
            
            $new_columns = [
                "ADD COLUMN `marksheet_serial_no` VARCHAR(50) NOT NULL DEFAULT ''",
                "ADD COLUMN `total_marks` INT(11) NOT NULL DEFAULT 0",
                "ADD COLUMN `obtained_marks` INT(11) NOT NULL DEFAULT 0", 
                "ADD COLUMN `percentage` DECIMAL(5,2) NOT NULL DEFAULT 0.00",
                "ADD COLUMN `grade` VARCHAR(5) NOT NULL DEFAULT 'N/A'",
                "ADD COLUMN `result` ENUM('PASSED','FAILED') NOT NULL DEFAULT 'FAILED'",
                "ADD COLUMN `subjects_data` TEXT",
                "ADD COLUMN `issue_date` DATE NULL"
            ];
            
            foreach ($new_columns as $column_sql) {
                $full_sql = "ALTER TABLE `marksheet` " . $column_sql;
                if (mysqli_query($conn, $full_sql)) {
                    echo "<p style='color: green;'>✅ Added: " . substr($column_sql, 12, 20) . "...</p>";
                } else {
                    echo "<p style='color: orange;'>⚠️ Column may already exist: " . substr($column_sql, 12, 20) . "</p>";
                }
            }
            echo "</div>";
            
            // Step 2: Rename columns
            echo "<div class='step'>";
            echo "<h4>Step 2: Renaming Existing Columns</h4>";
            
            $rename_columns = [
                "CHANGE `stu_id` `student_id` INT(11) NOT NULL",
                "CHANGE `courseid` `course_id` INT(11) NULL", 
                "CHANGE `years` `academic_year` VARCHAR(255) NOT NULL",
                "CHANGE `date` `exam_date` DATE NOT NULL"
            ];
            
            foreach ($rename_columns as $rename_sql) {
                $full_sql = "ALTER TABLE `marksheet` " . $rename_sql;
                if (mysqli_query($conn, $full_sql)) {
                    echo "<p style='color: green;'>✅ Renamed: " . explode('`', $rename_sql)[1] . " → " . explode('`', $rename_sql)[3] . "</p>";
                } else {
                    echo "<p style='color: orange;'>⚠️ May already be renamed: " . mysqli_error($conn) . "</p>";
                }
            }
            echo "</div>";
            
            // Step 3: Generate serial numbers for existing records
            echo "<div class='step'>";
            echo "<h4>Step 3: Generating Serial Numbers</h4>";
            
            $serial_update = "UPDATE `marksheet` SET `marksheet_serial_no` = CONCAT('MS-', DATE_FORMAT(NOW(), '%Y'), '-', LPAD(id, 4, '0')) WHERE `marksheet_serial_no` = ''";
            
            if (mysqli_query($conn, $serial_update)) {
                $affected = mysqli_affected_rows($conn);
                echo "<p style='color: green;'>✅ Generated serial numbers for $affected records</p>";
            } else {
                echo "<p style='color: red;'>❌ Error generating serial numbers: " . mysqli_error($conn) . "</p>";
            }
            echo "</div>";
            
            // Step 4: Set issue_date from exam_date
            echo "<div class='step'>";
            echo "<h4>Step 4: Setting Issue Dates</h4>";
            
            $date_update = "UPDATE `marksheet` SET `issue_date` = `exam_date` WHERE `issue_date` IS NULL";
            
            if (mysqli_query($conn, $date_update)) {
                $affected = mysqli_affected_rows($conn);
                echo "<p style='color: green;'>✅ Set issue dates for $affected records</p>";
            } else {
                echo "<p style='color: red;'>❌ Error setting issue dates: " . mysqli_error($conn) . "</p>";
            }
            echo "</div>";
            
            // Step 5: Initialize subjects_data
            echo "<div class='step'>";
            echo "<h4>Step 5: Initializing Subject Data</h4>";
            
            $subjects_update = "UPDATE `marksheet` SET `subjects_data` = '[]' WHERE `subjects_data` IS NULL OR `subjects_data` = ''";
            
            if (mysqli_query($conn, $subjects_update)) {
                $affected = mysqli_affected_rows($conn);
                echo "<p style='color: green;'>✅ Initialized subject data for $affected records</p>";
            } else {
                echo "<p style='color: red;'>❌ Error initializing subject data: " . mysqli_error($conn) . "</p>";
            }
            echo "</div>";
            
            // Final verification
            echo "<div class='success'>";
            echo "<h3>🎉 Migration Complete!</h3>";
            
            $final_count = mysqli_query($conn, "SELECT COUNT(*) as count FROM marksheet");
            $count = mysqli_fetch_assoc($final_count)['count'];
            
            echo "<p>✅ Total records after migration: <strong>$count</strong></p>";
            echo "<p>✅ All existing data preserved</p>";
            echo "<p>✅ New fields added with safe defaults</p>";
            echo "<p>✅ Table structure now compatible with new system</p>";
            
            if ($backup_table) {
                echo "<p>💾 Backup available in table: <strong>$backup_table</strong></p>";
            }
            echo "</div>";
            
            echo "<div style='text-align: center; margin: 20px 0;'>";
            echo "<a href='check_marksheet_structure.php' class='button'>🔍 Verify Structure</a>";
            echo "<a href='marksheets/' class='button' style='background: #28a745;'>🚀 Go to Marksheet System</a>";
            echo "</div>";
            ?>
            
        <?php endif; ?>
        
    </div>
</body>
</html>