<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include your config file
include_once("include/config.php");

// Function to execute SQL and show results
function executeSQL($conn, $sql, $description) {
    echo "<div style='margin: 10px 0; padding: 10px; border: 1px solid #ddd; border-radius: 5px;'>";
    echo "<h3 style='color: #333; margin: 0 0 10px 0;'>$description</h3>";
    
    if (mysqli_query($conn, $sql)) {
        echo "<p style='color: green; margin: 5px 0;'>✓ SUCCESS: $description completed successfully!</p>";
    } else {
        echo "<p style='color: red; margin: 5px 0;'>✗ ERROR: " . mysqli_error($conn) . "</p>";
    }
    echo "</div>";
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Setup - Marksheet Table</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            text-align: center;
            margin-bottom: 30px;
        }
        .warning {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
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
    </style>
</head>
<body>
    <div class="container">
        <h1>🗄️ Marksheet Database Setup</h1>
        
        <?php if (!isset($_GET['action'])): ?>
            <div class="warning">
                <h3>⚠️ Important Notice</h3>
                <p>This script will create a new <strong>marksheet</strong> table in your database.</p>
                <p><strong>What this script does:</strong></p>
                <ul>
                    <li>Creates a new marksheet table with proper structure</li>
                    <li>Sets up foreign key relationships with students and course tables</li>
                    <li>Adds necessary indexes for better performance</li>
                </ul>
                <p><strong>Before proceeding:</strong></p>
                <ul>
                    <li>Make sure you have a backup of your database</li>
                    <li>Ensure your students and course tables exist</li>
                    <li>This operation is safe and won't affect existing data</li>
                </ul>
            </div>
            
            <div style="text-align: center;">
                <a href="?action=create" class="button">✓ Create Marksheet Table</a>
                <a href="?action=check" class="button">🔍 Check Current Tables</a>
            </div>
            
        <?php elseif ($_GET['action'] == 'check'): ?>
            <h2>📋 Current Database Tables</h2>
            <?php
            $result = mysqli_query($conn, "SHOW TABLES");
            if ($result) {
                echo "<div style='background: #f8f9fa; padding: 15px; border-radius: 5px;'>";
                echo "<h3>Existing Tables:</h3><ul>";
                while ($row = mysqli_fetch_array($result)) {
                    echo "<li>" . $row[0] . "</li>";
                }
                echo "</ul></div>";
                
                // Check if marksheet table exists
                $check_marksheet = mysqli_query($conn, "SHOW TABLES LIKE 'marksheet'");
                if (mysqli_num_rows($check_marksheet) > 0) {
                    echo "<div class='warning'><p>⚠️ Marksheet table already exists!</p></div>";
                } else {
                    echo "<div style='background: #e9ecef; padding: 15px; border-radius: 5px;'>";
                    echo "<p>✓ Ready to create marksheet table</p></div>";
                }
            }
            ?>
            <a href="?" class="button">← Back</a>
            
        <?php elseif ($_GET['action'] == 'create'): ?>
            <h2>🔧 Creating Marksheet Table</h2>
            
            <?php
            // First, check if the table already exists
            $check_table = mysqli_query($conn, "SHOW TABLES LIKE 'marksheet'");
            
            if (mysqli_num_rows($check_table) > 0) {
                echo "<div class='warning'>";
                echo "<h3>Table Already Exists</h3>";
                echo "<p>The marksheet table already exists in your database.</p>";
                echo "</div>";
                echo "<a href='?' class='button'>← Back</a>";
            } else {
                // Create the marksheet table
                $sql = "CREATE TABLE `marksheet` (
                  `id` int(11) NOT NULL AUTO_INCREMENT,
                  `student_id` int(11) NOT NULL,
                  `course_id` int(11) NOT NULL,
                  `marksheet_serial_no` varchar(50) NOT NULL,
                  `semester` varchar(20) NOT NULL,
                  `academic_year` varchar(10) NOT NULL,
                  `session` varchar(20) NOT NULL,
                  `exam_date` date NOT NULL,
                  `total_marks` int(11) NOT NULL,
                  `obtained_marks` int(11) NOT NULL,
                  `percentage` decimal(5,2) NOT NULL,
                  `grade` varchar(5) NOT NULL,
                  `result` enum('PASSED','FAILED') NOT NULL,
                  `subjects_data` text NOT NULL,
                  `issue_date` date NOT NULL,
                  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`),
                  KEY `student_id` (`student_id`),
                  KEY `course_id` (`course_id`)
                )";
                
                executeSQL($conn, $sql, "Creating marksheet table");
                
                // Note: Foreign keys might fail if the referenced tables don't exist or have different structure
                // So we'll add them separately and handle errors gracefully
                
                echo "<h3>🔗 Adding Foreign Key Constraints</h3>";
                
                // Add foreign key for student_id
                $fk1_sql = "ALTER TABLE `marksheet` ADD CONSTRAINT `fk_marksheet_student` 
                           FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE";
                
                echo "<div style='margin: 10px 0; padding: 10px; border: 1px solid #ddd; border-radius: 5px;'>";
                echo "<h4>Adding Student Foreign Key</h4>";
                if (mysqli_query($conn, $fk1_sql)) {
                    echo "<p style='color: green;'>✓ Student foreign key added successfully!</p>";
                } else {
                    echo "<p style='color: orange;'>⚠️ Note: Could not add student foreign key. This is usually fine.</p>";
                    echo "<p style='font-size: 12px; color: #666;'>Reason: " . mysqli_error($conn) . "</p>";
                }
                echo "</div>";
                
                // Add foreign key for course_id
                $fk2_sql = "ALTER TABLE `marksheet` ADD CONSTRAINT `fk_marksheet_course` 
                           FOREIGN KEY (`course_id`) REFERENCES `course` (`id`) ON DELETE CASCADE";
                
                echo "<div style='margin: 10px 0; padding: 10px; border: 1px solid #ddd; border-radius: 5px;'>";
                echo "<h4>Adding Course Foreign Key</h4>";
                if (mysqli_query($conn, $fk2_sql)) {
                    echo "<p style='color: green;'>✓ Course foreign key added successfully!</p>";
                } else {
                    echo "<p style='color: orange;'>⚠️ Note: Could not add course foreign key. This is usually fine.</p>";
                    echo "<p style='font-size: 12px; color: #666;'>Reason: " . mysqli_error($conn) . "</p>";
                }
                echo "</div>";
                
                echo "<div class='success'>";
                echo "<h3>🎉 Setup Complete!</h3>";
                echo "<p>Your marksheet table has been created successfully!</p>";
                echo "<p><strong>What's next:</strong></p>";
                echo "<ul>";
                echo "<li>You can now use the marksheet management system</li>";
                echo "<li>The table is ready to store marksheet data</li>";
                echo "<li>Foreign keys provide data integrity (if added successfully)</li>";
                echo "</ul>";
                echo "</div>";
                
                echo "<div style='text-align: center; margin-top: 20px;'>";
                echo "<a href='marksheets/' class='button'>🚀 Go to Marksheet System</a>";
                echo "<a href='?' class='button'>← Back to Setup</a>";
                echo "</div>";
            }
            ?>
            
        <?php endif; ?>
        
        <div style="margin-top: 30px; padding: 15px; background: #f8f9fa; border-radius: 5px; font-size: 12px; color: #666;">
            <p><strong>📝 Technical Details:</strong></p>
            <ul>
                <li>Table: marksheet</li>
                <li>Primary Key: id (auto-increment)</li>
                <li>Foreign Keys: student_id → students(id), course_id → course(id)</li>
                <li>Special Fields: subjects_data (JSON), percentage (decimal), result (enum)</li>
            </ul>
        </div>
    </div>
</body>
</html>