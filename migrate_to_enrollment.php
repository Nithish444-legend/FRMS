<?php
// Database configuration
$db_host = 'localhost';
$db_name = 'frms_db';
$db_user = 'root';
$db_pass = '';

// Create connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

try {
    // 1. Make enrollment_number unique in students table if not already
    $conn->query("ALTER TABLE `students` ADD UNIQUE (`enrollment_number`)");
    
    // 2. Update all student-related code to use enrollment_number instead of student_id
    // The actual code changes are in individual PHP files
    
    echo "Database prepared for enrollment-based identification.\n";
    echo "Please update the following files to use enrollment_number:\n";
    echo "- register_student.php\n";
    echo "- student_login.php\n";
    echo "- student_dashboard.php\n";
    echo "- Any other files that reference student_id\n\n";
    
    echo "Note: The attendance table remains unchanged and will continue to use student_id.\n";
    echo "The application will now use enrollment_number for all student identification.\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

$conn->close();
?>
