<?php
// Script to mark absences for any date regardless of system date
// This script doesn't depend on system date and can mark absences for any date

// Include config files for database connection and attendance settings
require_once "config.php";
require_once "attendance_config.php";

// Get command line arguments or query parameters
$date = isset($_GET['date']) ? $_GET['date'] : (isset($argv[1]) ? $argv[1] : null);
$class_name = isset($_GET['class']) ? $_GET['class'] : (isset($argv[2]) ? $argv[2] : null);
$force_all = isset($_GET['force_all']) ? $_GET['force_all'] : (isset($argv[3]) ? $argv[3] : false);

// If no date specified, use current date
if (empty($date)) {
    $date = date('Y-m-d');
}

// Current time for logging
$currentTime = date("H:i:s");
$systemDate = date("Y-m-d");
$dayOfWeek = date('w', strtotime($date));

echo "=== FRMS ABSENCE MARKING SYSTEM ===\n";
echo "System Date: {$systemDate}\n";
echo "Processing Date: {$date} (Day of week: {$dayOfWeek})\n";
if (!empty($class_name)) {
    echo "Class: {$class_name}\n";
}
echo "Current Time: {$currentTime}\n\n";

// Log the start of process
$logMessage = "[" . date("Y-m-d H:i:s") . "] Running absence marking for date: {$date}" . 
              (!empty($class_name) ? ", class: {$class_name}" : "") . "\n";
file_put_contents("absence_log.txt", $logMessage, FILE_APPEND);

// Test database connection
if (mysqli_connect_errno()) {
    $errorMsg = "[" . date("Y-m-d H:i:s") . "] Failed to connect to MySQL: " . mysqli_connect_error() . "\n";
    file_put_contents("absence_log.txt", $errorMsg, FILE_APPEND);
    echo "Database connection error: " . mysqli_connect_error();
    exit;
}

// Determine which classes to process
$classesToProcess = array();

// If force_all is set, process all classes regardless of time
if ($force_all) {
    // If specific class name is provided, only process that class
    if (!empty($class_name)) {
        $classesToProcess[] = ['name' => $class_name, 'start_time' => '00:00:00', 'end_time' => '23:59:59', 'grace_period' => $default_grace_period];
    } else {
        // Process all classes for the day
        if (isset($class_schedule[$dayOfWeek])) {
            foreach ($class_schedule[$dayOfWeek] as $class) {
                $classesToProcess[] = [
                    'name' => $class[0],
                    'start_time' => $class[1],
                    'end_time' => $class[2],
                    'grace_period' => $class[3]
                ];
            }
        } else {
            echo "No classes scheduled for day {$dayOfWeek} ({$date})\n";
            exit;
        }
    }
} else {
    // Process classes based on current time
    if (isset($class_schedule[$dayOfWeek])) {
        foreach ($class_schedule[$dayOfWeek] as $class) {
            // Class details
            $className = $class[0];
            $startTime = $class[1];
            $endTime = $class[2];
            $gracePeriod = $class[3];
            
            // Only process the specified class if a class name was provided
            if (!empty($class_name) && $class_name != $className) {
                continue;
            }
            
            // Calculate attendance deadline (start time + grace period)
            $deadlineTime = date('H:i:s', strtotime("+{$gracePeriod} minutes", strtotime($startTime)));
            
            // If current time is past the deadline for this class, process it
            if ($currentTime > $deadlineTime) {
                $classesToProcess[] = [
                    'name' => $className,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'grace_period' => $gracePeriod,
                    'deadline' => $deadlineTime
                ];
                
                echo "Processing class: {$className} (Start: {$startTime}, Grace period: {$gracePeriod} min, Deadline: {$deadlineTime})\n";
            } else {
                echo "Skipping class: {$className} - Not past attendance deadline yet (Deadline: {$deadlineTime}, Current: {$currentTime})\n";
            }
        }
    } else {
        echo "No classes scheduled for day {$dayOfWeek} ({$date})\n";
        exit;
    }
}

// If no classes to process, exit
if (empty($classesToProcess)) {
    echo "No classes to process at the current time.\n";
    $noClassMsg = "[" . date("Y-m-d H:i:s") . "] No classes to process at the current time.\n";
    file_put_contents("absence_log.txt", $noClassMsg, FILE_APPEND);
    exit;
}

// Get all students
$sql = "SELECT student_id, name, enrollment_number FROM students";
$result = mysqli_query($conn, $sql);

if (!$result) {
    $errorMsg = "[" . date("Y-m-d H:i:s") . "] Error fetching students: " . mysqli_error($conn) . "\n";
    file_put_contents("absence_log.txt", $errorMsg, FILE_APPEND);
    echo "Error fetching students: " . mysqli_error($conn);
    exit;
}

// Count total students for reference
$totalStudents = mysqli_num_rows($result);
if ($totalStudents == 0) {
    $msg = "[" . date("Y-m-d H:i:s") . "] No students found in the database.\n";
    file_put_contents("absence_log.txt", $msg, FILE_APPEND);
    echo "No students found in the database.";
    exit;
}

// Process each class
foreach ($classesToProcess as $class) {
    $className = $class['name'];
    $startTime = $class['start_time'];
    $endTime = $class['end_time'];
    $gracePeriod = $class['grace_period'];
    $deadlineTime = isset($class['deadline']) ? $class['deadline'] : 
                    date('H:i:s', strtotime("+{$gracePeriod} minutes", strtotime($startTime)));
    
    echo "\n==========================\n";
    echo "Processing Class: {$className}\n";
    echo "Start Time: {$startTime}, End Time: {$endTime}\n";
    echo "Grace Period: {$gracePeriod} minutes, Deadline: {$deadlineTime}\n";
    echo "==========================\n";
    
    // Initialize counters
    $absenceCount = 0;
    $presentCount = 0;
    $skippedCount = 0;
    $absentStudents = array();
    
    // Reset result pointer
    mysqli_data_seek($result, 0);
    
    // Process each student for this class
    while ($student = mysqli_fetch_assoc($result)) {
        $studentId = $student["student_id"];
        $studentName = $student["name"];
        $studentEnrollment = $student["enrollment_number"];
        
        // Check if attendance was already marked for the student on this date and class
        $checkSql = "SELECT attendance_id, status FROM attendance 
                    WHERE student_id = ? AND attendance_date = ? 
                    AND class_name = ?";
        
        if ($stmt = mysqli_prepare($conn, $checkSql)) {
            // Bind variables to the prepared statement as parameters
            mysqli_stmt_bind_param($stmt, "iss", $studentId, $date, $className);
            
            // Execute the statement
            if (mysqli_stmt_execute($stmt)) {
                // Store result
                mysqli_stmt_store_result($stmt);
                
                if (mysqli_stmt_num_rows($stmt) > 0) {
                    // Get the attendance status
                    mysqli_stmt_bind_result($stmt, $attendanceId, $status);
                    mysqli_stmt_fetch($stmt);
                    
                    if ($status === 'Present') {
                        // Attendance already marked as present
                        $presentCount++;
                    } else {
                        // Already marked as absent
                        $skippedCount++;
                        $absentStudents[] = ["id" => $studentId, "name" => $studentName, "enrollment" => $studentEnrollment];
                    }
                } else {
                    // Student did not mark attendance for this class and date, mark as absent
                    $insertSql = "INSERT INTO attendance (student_id, attendance_date, attendance_time, status, class_name) 
                                 VALUES (?, ?, ?, 'Absent', ?)";
                    
                    if ($insertStmt = mysqli_prepare($conn, $insertSql)) {
                        // Bind variables to the prepared statement as parameters
                        mysqli_stmt_bind_param($insertStmt, "isss", $studentId, $date, $currentTime, $className);
                        
                        // Execute the statement
                        if (mysqli_stmt_execute($insertStmt)) {
                            $absenceCount++;
                            $absentStudents[] = ["id" => $studentId, "name" => $studentName, "enrollment" => $studentEnrollment];
                        } else {
                            $errorMsg = "[" . date("Y-m-d H:i:s") . "] Error marking student #" . $studentId . 
                                      " as absent for class {$className}: " . mysqli_error($conn) . "\n";
                            file_put_contents("absence_log.txt", $errorMsg, FILE_APPEND);
                            echo "Error marking student #" . $studentId . " as absent for class {$className}: " . 
                                 mysqli_error($conn) . "\n";
                        }
                        
                        // Close statement
                        mysqli_stmt_close($insertStmt);
                    }
                }
            } else {
                $errorMsg = "[" . date("Y-m-d H:i:s") . "] Error executing statement: " . mysqli_error($conn) . "\n";
                file_put_contents("absence_log.txt", $errorMsg, FILE_APPEND);
                echo "Error executing statement: " . mysqli_error($conn) . "\n";
            }
            
            // Close statement
            mysqli_stmt_close($stmt);
        } else {
            $errorMsg = "[" . date("Y-m-d H:i:s") . "] Error preparing statement: " . mysqli_error($conn) . "\n";
            file_put_contents("absence_log.txt", $errorMsg, FILE_APPEND);
            echo "Error preparing statement: " . mysqli_error($conn) . "\n";
        }
    }
    
    // Log results for the processed class
    $totalAbsent = $absenceCount + $skippedCount;
    $summaryMsg = "[" . date("Y-m-d H:i:s") . "] Absence check for " . $date . ", Class: " . $className . 
                 " | Total students: " . $totalStudents . 
                 ", Present: " . $presentCount . ", Newly marked absent: " . $absenceCount . 
                 ", Previously absent: " . $skippedCount . ", Total absent: " . $totalAbsent . "\n";
    file_put_contents("absence_log.txt", $summaryMsg, FILE_APPEND);
    
    // Log the absent students
    if (count($absentStudents) > 0) {
        $absentList = "[" . date("Y-m-d H:i:s") . "] Absent students for {$date}, Class: {$className}:\n";
        foreach ($absentStudents as $student) {
            $absentList .= "- ID: " . $student["id"] . ", Name: " . $student["name"] . ", Enrollment: " . $student["enrollment"] . "\n";
        }
        file_put_contents("absence_log.txt", $absentList, FILE_APPEND);
    }
    
    // Format output for display
    echo "RESULTS FOR DATE: " . $date . ", CLASS: " . $className . "\n";
    echo "----------------------------\n";
    echo "Total Students: " . $totalStudents . "\n";
    echo "Present: " . $presentCount . "\n";
    echo "Absent: " . $totalAbsent . " (" . $absenceCount . " newly marked, " . $skippedCount . " previously marked)\n\n";
    
    if (count($absentStudents) > 0) {
        echo "Absent Students:\n";
        echo "-------------------\n";
        foreach ($absentStudents as $student) {
            echo "- " . $student["name"] . " (" . $student["enrollment"] . ")\n";
        }
    }
}

// Close connection
mysqli_close($conn);

echo "\nAbsence marking completed at " . date("Y-m-d H:i:s") . "\n";
echo "System date: {$systemDate}, Processed date: {$date}\n";
?>
