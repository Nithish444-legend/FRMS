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

// Process only GET requests
if ($_SERVER["REQUEST_METHOD"] === "GET") {
    
    // Initialize response array
    $records = [];
    
    // Get date parameter from query string, default to today if not provided
    $date = isset($_GET["date"]) ? $_GET["date"] : date("Y-m-d");
    
    // Validate date format
    if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $date)) {
        echo json_encode([]);
        exit;
    }
    
    // Get attendance records for the specified date
    $sql = "SELECT a.attendance_id, a.student_id, s.name, s.enrollment_number, s.department, 
            a.attendance_date, a.attendance_time, a.status 
            FROM attendance a 
            JOIN students s ON a.student_id = s.student_id 
            WHERE a.attendance_date = ? 
            ORDER BY a.attendance_time DESC";
    
    if ($stmt = mysqli_prepare($conn, $sql)) {
        // Bind variables to the prepared statement as parameters
        mysqli_stmt_bind_param($stmt, "s", $date);
        
        // Execute the statement
        if (mysqli_stmt_execute($stmt)) {
            // Get the result
            $result = mysqli_stmt_get_result($stmt);
            
            // Fetch records
            while ($row = mysqli_fetch_assoc($result)) {
                $records[] = [
                    "attendance_id" => $row["attendance_id"],
                    "student_id" => $row["student_id"],
                    "name" => $row["name"],
                    "enrollment_number" => $row["enrollment_number"],
                    "department" => $row["department"],
                    "attendance_date" => $row["attendance_date"],
                    "attendance_time" => $row["attendance_time"],
                    "status" => $row["status"]
                ];
            }
        }
        
        // Close statement
        mysqli_stmt_close($stmt);
    }
    
    // Close connection
    mysqli_close($conn);
    
    // Return records as JSON
    echo json_encode($records);
    exit;
    
} else {
    // Return empty array for invalid request method
    echo json_encode([]);
    exit;
}
?>
