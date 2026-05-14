<?php
// Include database connection
include 'db_connect.php';

// Start session for authentication
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if we have all required parameters
if (!isset($_POST['student_id']) || !isset($_POST['date']) || !isset($_POST['current_status'])) {
    $_SESSION['error'] = 'Missing required parameters';
    header('Location: attendance_dashboard.php');
    exit();
}

// Get form data
$student_id = intval($_POST['student_id']);
$date = $_POST['date'];
$current_status = $_POST['current_status'];
$redirect_url = isset($_POST['redirect']) ? $_POST['redirect'] : 'attendance_dashboard.php';

// Toggle status
$new_status = ($current_status == 'present') ? 'absent' : 'present';

// Check if record exists already
$check_sql = "SELECT id FROM attendance WHERE student_id = ? AND date = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param('is', $student_id, $date);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows > 0) {
    // Update existing record
    $row = $check_result->fetch_assoc();
    $sql = "UPDATE attendance SET status = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('si', $new_status, $row['id']);
} else {
    // Insert new record
    $sql = "INSERT INTO attendance (student_id, date, status) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('iss', $student_id, $date, $new_status);
}

// Execute the query
if ($stmt->execute()) {
    // Log the action
    $log_message = date('Y-m-d H:i:s') . " - User {$_SESSION['user_id']} changed attendance status for student ID $student_id on $date from $current_status to $new_status\n";
    file_put_contents('attendance_log.txt', $log_message, FILE_APPEND);
    
    // Set success message
    $_SESSION['success'] = "Student marked " . ucfirst($new_status) . " for $date";
} else {
    // Set error message
    $_SESSION['error'] = "Error updating attendance: " . $stmt->error;
}

// Redirect back to the page
header("Location: $redirect_url");
exit();
