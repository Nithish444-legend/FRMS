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
    $response = ["success" => false, "message" => ""];
    
    // Check if all required fields are present
    if (!isset($data["name"]) || !isset($data["enrollmentNumber"]) || 
        !isset($data["department"]) || !isset($data["faceEncoding"])) {
        $response["message"] = "Missing required fields";
        echo json_encode($response);
        exit;
    }
    
    // Prepare data for insertion
    $name = $data["name"];
    $enrollmentNumber = $data["enrollmentNumber"];
    $department = $data["department"];
    $faceEncoding = json_encode($data["faceEncoding"]); // Store face encoding as JSON string
    
    // Check if enrollment number already exists
    $sql = "SELECT student_id FROM students WHERE enrollment_number = ?";
    
    if ($stmt = mysqli_prepare($conn, $sql)) {
        // Bind variables to the prepared statement as parameters
        mysqli_stmt_bind_param($stmt, "s", $enrollmentNumber);
        
        // Execute the statement
        if (mysqli_stmt_execute($stmt)) {
            // Store result
            mysqli_stmt_store_result($stmt);
            
            if (mysqli_stmt_num_rows($stmt) > 0) {
                $response["message"] = "Enrollment number already exists";
                echo json_encode($response);
                mysqli_stmt_close($stmt);
                exit;
            }
        } else {
            $response["message"] = "Error checking enrollment number";
            echo json_encode($response);
            mysqli_stmt_close($stmt);
            exit;
        }
        
        // Close statement
        mysqli_stmt_close($stmt);
    }
    
    // Insert student record
    $sql = "INSERT INTO students (name, enrollment_number, department, face_encoding) VALUES (?, ?, ?, ?)";
    
    if ($stmt = mysqli_prepare($conn, $sql)) {
        // Bind variables to the prepared statement as parameters
        mysqli_stmt_bind_param($stmt, "ssss", $name, $enrollmentNumber, $department, $faceEncoding);
        
        // Execute the statement
        if (mysqli_stmt_execute($stmt)) {
            $response["success"] = true;
            $response["message"] = "Student registered successfully";
            $response["enrollmentNumber"] = $enrollmentNumber;
            $response["studentId"] = mysqli_insert_id($conn); // Return student_id for attendance tracking
        } else {
            $response["message"] = "Error registering student: " . mysqli_error($conn);
        }
        
        // Close statement
        mysqli_stmt_close($stmt);
    } else {
        $response["message"] = "Error preparing statement: " . mysqli_error($conn);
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
