<?php
// Database connection
require_once 'config.php';

// Start transaction
mysqli_begin_transaction($conn);

try {
    // Step 1: Update attendance_time with time values where attendance_time is NULL
    $updateQuery = "UPDATE attendance SET attendance_time = time WHERE attendance_time IS NULL AND time IS NOT NULL";
    mysqli_query($conn, $updateQuery);
    $updated = mysqli_affected_rows($conn);
    
    // Step 2: Drop the time column
    $alterQuery = "ALTER TABLE attendance DROP COLUMN time";
    mysqli_query($conn, $alterQuery);
    
    // Commit the transaction
    mysqli_commit($conn);
    
    echo "Successfully migrated time data. Updated $updated records.\n";
    echo "The 'time' column has been removed from the attendance table.\n";
    
} catch (Exception $e) {
    // Rollback in case of error
    mysqli_rollback($conn);
    echo "Error: " . $e->getMessage() . "\n";
}

// Close the connection
mysqli_close($conn);

echo "Migration completed.\n";
