<?php
// Database connection
$conn = mysqli_connect("localhost", "irmein_user", "Irmein@321", "irmein_web") or die("Connection Not Established: " . mysqli_connect_error());

// Set timezone
date_default_timezone_set('Asia/Kolkata');
$time = date('Y-m-d H:i:s');

// Query to fetch course list
$query = "SELECT * FROM course ORDER BY id DESC";

// Execute the query
$result = mysqli_query($conn, $query);

// Check if the query executed successfully
if (!$result) {
    die("Query failed: " . mysqli_error($conn));
}

// Check if any rows are returned
if (mysqli_num_rows($result) > 0) {
    echo "<h3>Course List:</h3>";
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>ID</th><th>Course Name</th><th>Amount</th><th>Created</th><th>Status</th></tr>";

    // Fetch and display each row
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['coursename'] . "</td>";
        echo "<td>" . $row['amount'] . "</td>";
        echo "<td>" . $row['created'] . "</td>";
        echo "<td>" . ($row['status'] == 1 ? 'Active' : 'Inactive') . "</td>";
        echo "</tr>";
    }

    echo "</table>";
} else {
    echo "No courses found in the database.";
}

// Close the connection
mysqli_close($conn);
?>
