<?php
// Initialize the session
session_start();
 
// Unset all of the session variables for students
unset($_SESSION["student_loggedin"]);
unset($_SESSION["student_id"]);
unset($_SESSION["student_name"]);
unset($_SESSION["enrollment_number"]);
unset($_SESSION["department"]);
 
// Redirect to login page
header("location: student_login.php");
exit;
?>
