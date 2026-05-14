<?php
// Set the default timezone to Asia/Kolkata (IST)
date_default_timezone_set('Asia/Kolkata');

// Include config file
require_once "config.php";

// Get current date
$currentDate = date("Y-m-d");

// First, get all students who are absent today
$absentSql = "SELECT s.student_id, s.name, s.enrollment_number, s.department
              FROM students s
              LEFT JOIN attendance a ON s.student_id = a.student_id 
                                 AND a.attendance_date = ?
              WHERE a.status = 'Absent'";

$absentStmt = mysqli_prepare($conn, $absentSql);
mysqli_stmt_bind_param($absentStmt, "s", $currentDate);
mysqli_stmt_execute($absentStmt);
$absentResult = mysqli_stmt_get_result($absentStmt);

// Process each absent student
while ($absentStudent = mysqli_fetch_assoc($absentResult)) {
    $studentId = $absentStudent['student_id'];
    
    // Check if student already exists in absent_students table
    $checkSql = "SELECT id, total_absences FROM absent_students 
                 WHERE student_id = ?";
    
    $checkStmt = mysqli_prepare($conn, $checkSql);
    mysqli_stmt_bind_param($checkStmt, "i", $studentId);
    mysqli_stmt_execute($checkStmt);
    $checkResult = mysqli_stmt_get_result($checkStmt);
    
    if (mysqli_num_rows($checkResult) > 0) {
        // Student exists, update total absences
        $row = mysqli_fetch_assoc($checkResult);
        $newAbsences = $row['total_absences'] + 1;
        
        $updateSql = "UPDATE absent_students 
                     SET total_absences = ?, 
                         absent_date = ? 
                     WHERE student_id = ?";
        
        $updateStmt = mysqli_prepare($conn, $updateSql);
        mysqli_stmt_bind_param($updateStmt, "isi", $newAbsences, $currentDate, $studentId);
        mysqli_stmt_execute($updateStmt);
        mysqli_stmt_close($updateStmt);
    } else {
        // Student doesn't exist, insert new record
        $insertSql = "INSERT INTO absent_students (student_id, name, enrollment_number, 
                                    department, absent_date, total_absences) 
                     VALUES (?, ?, ?, ?, ?, 1)";
        
        $insertStmt = mysqli_prepare($conn, $insertSql);
        mysqli_stmt_bind_param($insertStmt, "issss", 
            $studentId,
            $absentStudent['name'],
            $absentStudent['enrollment_number'],
            $absentStudent['department'],
            $currentDate
        );
        mysqli_stmt_execute($insertStmt);
        mysqli_stmt_close($insertStmt);
    }
    
    mysqli_stmt_close($checkStmt);
}

mysqli_stmt_close($absentStmt);

// Close connection
mysqli_close($conn);
?>
