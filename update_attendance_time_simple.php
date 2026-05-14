<?php
// Database connection
require_once 'config.php';

// Query to update attendance_time with time values
$updateQuery = "UPDATE attendance SET attendance_time = time WHERE time IS NOT NULL";

// Execute the query
if (mysqli_query($conn, $updateQuery)) {
    $affectedRows = mysqli_affected_rows($conn);
    echo "Successfully updated $affectedRows records.\n";
    
    // Show current time columns for verification
    $checkQuery = "SELECT attendance_id, time, attendance_time FROM attendance WHERE time IS NOT NULL LIMIT 5";
    $result = mysqli_query($conn, $checkQuery);

    if ($result && mysqli_num_rows($result) > 0) {
        echo "\nSample updated records (first 5):\n";
        echo "ID\tTime\t\tAttendance Time\n";
        echo "--------------------------------\n";
        while ($row = mysqli_fetch_assoc($result)) {
            echo $row['attendance_id'] . "\t" . 
                 ($row['time'] ?: 'NULL') . "\t" . 
                 ($row['attendance_time'] ?: 'NULL') . "\n";
        }
    } else {
        echo "\nNo records with time values found or error in query.\n";
    }
    
    // Verify counts
    $countQuery = "SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN attendance_time IS NOT NULL THEN 1 ELSE 0 END) as with_time,
        SUM(CASE WHEN attendance_time IS NULL THEN 1 ELSE 0 END) as without_time
        FROM attendance";
    $countResult = mysqli_query($conn, $countQuery);
    if ($countResult && $countRow = mysqli_fetch_assoc($countResult)) {
        echo "\nVerification:\n";
        echo "Total records: " . $countRow['total'] . "\n";
        echo "Records with attendance_time: " . $countRow['with_time'] . "\n";
        echo "Records without attendance_time: " . $countRow['without_time'] . "\n";
    }
    
} else {
    echo "Error updating records: " . mysqli_error($conn) . "\n";
}

// Close the connection
mysqli_close($conn);

echo "\nUpdate process completed.\n";
