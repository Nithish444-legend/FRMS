<?php
// Database connection
require_once 'config.php';

// Update query to set attendance_time = time where attendance_time is NULL
$updateQuery = "UPDATE attendance SET attendance_time = time WHERE attendance_time IS NULL AND time IS NOT NULL";

if (mysqli_query($conn, $updateQuery)) {
    $affectedRows = mysqli_affected_rows($conn);
    echo "Successfully updated $affectedRows records.\n";
} else {
    echo "Error updating records: " . mysqli_error($conn) . "\n";
}

// Close the connection
mysqli_close($conn);

echo "Update process completed.\n";
