<?php
include("include/config.php");

if (isset($_POST['id'])) {
    $id = mysqli_real_escape_string($conn, $_POST['id']);
    
    $deleteQuery = "DELETE FROM manual_marks_entry WHERE id='$id'";
    if (mysqli_query($conn, $deleteQuery)) {
        echo "success";
    } else {
        echo "error";
    }
}
?>
