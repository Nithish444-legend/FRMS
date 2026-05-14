<?php
// Database connection
require_once 'config.php';

// Function to get all class dates
function getClassDates($conn) {
    $dates = [];
    $query = "SELECT DISTINCT attendance_date FROM attendance ORDER BY attendance_date";
    $result = mysqli_query($conn, $query);
    while ($row = mysqli_fetch_assoc($result)) {
        $dates[] = $row['attendance_date'];
    }
    return $dates;
}

// Function to get all student IDs
function getStudentIds($conn) {
    $ids = [];
    $query = "SELECT DISTINCT student_id FROM students";
    $result = mysqli_query($conn, $query);
    while ($row = mysqli_fetch_assoc($result)) {
        $ids[] = $row['student_id'];
    }
    return $ids;
}

// Function to check if attendance record exists
function attendanceExists($conn, $studentId, $date) {
    $query = "SELECT COUNT(*) as count FROM attendance 
              WHERE student_id = ? AND attendance_date = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "is", $studentId, $date);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    return $row['count'] > 0;
}

// Main process
try {
    // Start transaction
    mysqli_begin_transaction($conn);
    
    // Get all class dates
    $classDates = getClassDates($conn);
    if (empty($classDates)) {
        throw new Exception("No class dates found in the attendance table.");
    }
    
    // Get all student IDs
    $studentIds = getStudentIds($conn);
    if (empty($studentIds)) {
        throw new Exception("No student records found.");
    }
    
    echo "Processing " . count($classDates) . " class dates and " . count($studentIds) . " students...\n";
    
    $added = 0;
    $skipped = 0;
    
    // For each class date and student, check if attendance record exists
    foreach ($classDates as $date) {
        foreach ($studentIds as $studentId) {
            if (!attendanceExists($conn, $studentId, $date)) {
                // Add absent record
                $query = "INSERT INTO attendance 
                         (student_id, attendance_date, status, class_name) 
                         VALUES (?, ?, 'Absent', 'Default')";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "is", $studentId, $date);
                mysqli_stmt_execute($stmt);
                $added++;
            } else {
                $skipped++;
            }
        }
    }
    
    // Commit the transaction
    mysqli_commit($conn);
    
    echo "\nProcess completed successfully!\n";
    echo "Added $added absent records.\n";
    echo "Skipped $skipped existing records.\n";
    
    // Show summary
    $query = "SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present,
        SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent
        FROM attendance";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    
    echo "\nAttendance Summary:\n";
    echo "Total records: " . $row['total'] . "\n";
    echo "Present: " . $row['present'] . "\n";
    echo "Absent: " . $row['absent'] . "\n";
    
} catch (Exception $e) {
    // Rollback in case of error
    mysqli_rollback($conn);
    echo "Error: " . $e->getMessage() . "\n";
}

// Close the connection
mysqli_close($conn);
