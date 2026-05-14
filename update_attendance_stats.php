<?php
// Initialize session and check login
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// Database connection
require_once "config.php";

// Function to update attendance statistics for all students
function updateAttendanceStats($conn) {
    // Get all students
    $students_query = "SELECT student_id FROM students";
    $students_result = mysqli_query($conn, $students_query);
    
    if (!$students_result) {
        die("Error fetching students: " . mysqli_error($conn));
    }
    
    while ($student = mysqli_fetch_assoc($students_result)) {
        $student_id = $student['student_id'];
        
        // Get total number of class days
        $class_days_query = "SELECT COUNT(DISTINCT attendance_date) as total_days 
                            FROM attendance 
                            WHERE student_id = ?";
        $stmt = mysqli_prepare($conn, $class_days_query);
        mysqli_stmt_bind_param($stmt, "i", $student_id);
        mysqli_stmt_execute($stmt);
        $class_days_result = mysqli_stmt_get_result($stmt);
        $class_days = mysqli_fetch_assoc($class_days_result)['total_days'];
        
        // Get total present days
        $present_days_query = "SELECT COUNT(DISTINCT attendance_date) as present_days 
                              FROM attendance 
                              WHERE student_id = ? AND status = 'Present'";
        $stmt = mysqli_prepare($conn, $present_days_query);
        mysqli_stmt_bind_param($stmt, "i", $student_id);
        mysqli_stmt_execute($stmt);
        $present_days_result = mysqli_stmt_get_result($stmt);
        $present_days = mysqli_fetch_assoc($present_days_result)['present_days'];
        
        // Calculate absent days
        $absent_days = $class_days - $present_days;
        
        // Update student record
        $update_query = "UPDATE students 
                        SET total_attendance = ?, 
                            days_absent = ? 
                        WHERE student_id = ?";
        $stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($stmt, "iii", $present_days, $absent_days, $student_id);
        
        if (!mysqli_stmt_execute($stmt)) {
            echo "Error updating student ID $student_id: " . mysqli_error($conn) . "<br>";
        }
    }
    
    return true;
}

// Execute the update
if (updateAttendanceStats($conn)) {
    echo "Attendance statistics updated successfully!";
} else {
    echo "Error updating attendance statistics.";
}

// Close connection
mysqli_close($conn);
?>
