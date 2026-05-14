<?php
// Initialize the session
session_start();
 
// Check if the user is logged in, if not then redirect to login page
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

// Include config file for database connection
require_once "config.php";

// Process only POST requests with JSON content type
if ($_SERVER["REQUEST_METHOD"] === "POST" && 
    (isset($_SERVER["CONTENT_TYPE"]) && strpos($_SERVER["CONTENT_TYPE"], "application/json") !== false)) {
    
    // Get the raw POST data
    $json = file_get_contents("php://input");
    
    // Decode the JSON data
    $data = json_decode($json, true);
    
    // Initialize response array
    $response = ["success" => false, "message" => "", "student" => null, "attendance" => null];
    
    // Check if face descriptor is present
    if (!isset($data["faceDescriptor"])) {
        $response["message"] = "Missing face descriptor";
        echo json_encode($response);
        exit;
    }
    
    // Get the current date and time
    $currentDate = date("Y-m-d");
    $currentTime = date("H:i:s");
    
    // Get all students from the database with both student_id and enrollment_number
    $sql = "SELECT student_id, name, enrollment_number, department, face_encoding FROM students";
    $result = mysqli_query($conn, $sql);
    
    if (!$result) {
        $response["message"] = "Error fetching students: " . mysqli_error($conn);
        echo json_encode($response);
        exit;
    }
    
    // Prepare face descriptor for comparison
    $targetDescriptor = $data["faceDescriptor"];
    $bestMatch = null;
    $bestMatchDistance = 0.4; // Threshold for face recognition (lower is more strict)
    
    // Loop through all students to find a matching face
    while ($row = mysqli_fetch_assoc($result)) {
        $studentId = $row["student_id"];
        $studentName = $row["name"];
        $studentEnrollment = $row["enrollment_number"];
        $studentDepartment = $row["department"];
        $storedEncoding = json_decode($row["face_encoding"], true);
        
        if (!$storedEncoding) continue;
        
        // Calculate Euclidean distance between face descriptors
        $distance = 0;
        for ($i = 0; $i < count($targetDescriptor); $i++) {
            $distance += pow($targetDescriptor[$i] - $storedEncoding[$i], 2);
        }
        $distance = sqrt($distance);
        
        // Check if this is the best match so far
        if ($distance < $bestMatchDistance) {
            $bestMatchDistance = $distance;
            $bestMatch = [
                "id" => $studentId,  // Keep student_id for attendance records
                "name" => $studentName,
                "enrollment_number" => $studentEnrollment,  // For display
                "department" => $studentDepartment
            ];
        }
    }
    
    // Check if a match was found
    if ($bestMatch) {
        // First, check if the student exists in the database
        $checkStudentSql = "SELECT student_id, name, enrollment_number FROM students WHERE student_id = ?";
        $studentExists = false;
        $studentInfo = null;
        
        if ($checkStudentStmt = mysqli_prepare($conn, $checkStudentSql)) {
            mysqli_stmt_bind_param($checkStudentStmt, "i", $bestMatch["id"]);
            if (mysqli_stmt_execute($checkStudentStmt)) {
                $result = mysqli_stmt_get_result($checkStudentStmt);
                if ($row = mysqli_fetch_assoc($result)) {
                    $studentExists = true;
                    $studentInfo = [
                        "id" => $row["student_id"],  // For attendance records
                        "name" => $row["name"],
                        "enrollment_number" => $row["enrollment_number"]  // For display
                    ];
                }
            }
            mysqli_stmt_close($checkStudentStmt);
        }

        if (!$studentExists) {
            $response["success"] = false;
            $response["message"] = "Error: This person is not registered in the system. Please contact the administrator to register.";
            $response["error_type"] = "unregistered_student";
            echo json_encode($response);
            mysqli_close($conn);
            exit;
        }

        // First, ensure there's an attendance record for today (should be created by mark_default_absent.php)
        // If not, create one with 'Absent' status
        $checkSql = "SELECT attendance_id, status FROM attendance WHERE student_id = ? AND attendance_date = ?";
        $attendanceId = null;
        $status = null;
        
        // Check if record exists
        if ($checkStmt = mysqli_prepare($conn, $checkSql)) {
            mysqli_stmt_bind_param($checkStmt, "is", $bestMatch["id"], $currentDate);
            if (mysqli_stmt_execute($checkStmt)) {
                mysqli_stmt_bind_result($checkStmt, $attendanceId, $status);
                mysqli_stmt_fetch($checkStmt);
            }
            mysqli_stmt_close($checkStmt);
        }
        
        // Create or update attendance record
        if (!$attendanceId) {
            // If no record exists, create one with 'Present' status
            $insertSql = "INSERT INTO attendance (student_id, attendance_date, status, time) VALUES (?, ?, 'Present', ?)";
            if ($insertStmt = mysqli_prepare($conn, $insertSql)) {
                mysqli_stmt_bind_param($insertStmt, "iss", $bestMatch["id"], $currentDate, $currentTime);
                if (mysqli_stmt_execute($insertStmt)) {
                    $attendanceId = mysqli_insert_id($conn);
                    $status = 'Present';
                    $response["success"] = true;
                    $response["student"] = $studentInfo;
                    $response["attendance"] = [
                        "status" => 'Present',
                        "time" => $currentTime
                    ];
                } else {
                    $response["message"] = "Error creating attendance record: " . mysqli_error($conn);
                }
                mysqli_stmt_close($insertStmt);
            }
        } else {
            // If record exists, update it to 'Present'
            $updateSql = "UPDATE attendance SET status = 'Present', time = ? WHERE attendance_id = ?";
            if ($updateStmt = mysqli_prepare($conn, $updateSql)) {
                mysqli_stmt_bind_param($updateStmt, "si", $currentTime, $attendanceId);
                if (mysqli_stmt_execute($updateStmt)) {
                    $response["success"] = true;
                    $response["student"] = $studentInfo;
                    $response["attendance"] = [
                        "status" => 'Present',
                        "time" => $currentTime
                    ];
                } else {
                    $response["message"] = "Error updating attendance: " . mysqli_error($conn);
                }
                mysqli_stmt_close($updateStmt);
            }
            $response["success"] = false;
            $response["message"] = "Your attendance has already been marked for today.";
            $response["student"] = $studentInfo;
            $response["attendance"] = ["date" => $currentDate, "time" => $currentTime];
            echo json_encode($response);
            mysqli_close($conn);
            exit;
        }
        
        // If we get here, there was an error updating the attendance
        $response["message"] = "Error updating attendance status: " . mysqli_error($conn);
    } else {
        $response["success"] = false;
        $response["message"] = "Face not registered. Please try again or contact the administrator if you're having trouble.";
        $response["error_type"] = "face_recognition_failed";
    }
    
    // Close connection
    mysqli_close($conn);
    
    // Return response as JSON
    echo json_encode($response);
    exit;
    
} else {
    // Return error for invalid request method or content type
    echo json_encode(["success" => false, "message" => "Invalid request method or content type"]);
    exit;
}
?>
