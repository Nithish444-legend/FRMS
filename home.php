<?php
// Initialize the session
session_start();

// Redirect if already logged in
if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    header("location: index.php");
    exit;
} elseif(isset($_SESSION["student_loggedin"]) && $_SESSION["student_loggedin"] === true) {
    header("location: student_dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Face Recognition Attendance System</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        body { 
            font-family: Arial, sans-serif; 
            background-color: #f8f9fa;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .welcome-container {
            text-align: center;
            max-width: 800px;
            padding: 40px;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .welcome-title {
            color: #343a40;
            margin-bottom: 30px;
        }
        .login-options {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-top: 40px;
        }
        .login-option {
            padding: 30px;
            border-radius: 8px;
            width: 300px;
            text-align: center;
            transition: transform 0.3s, box-shadow 0.3s;
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
        }
        .login-option:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .login-option i {
            font-size: 48px;
            margin-bottom: 15px;
            color: #007bff;
        }
        .login-option h3 {
            margin-bottom: 20px;
            color: #495057;
        }
        .btn-custom {
            padding: 10px 25px;
            font-size: 16px;
            border-radius: 5px;
        }
        .system-title {
            color: #007bff;
            margin-bottom: 10px;
        }
        .system-description {
            color: #6c757d;
            margin-bottom: 30px;
            font-size: 18px;
        }
    </style>
</head>
<body>
    <div class="welcome-container">
        <h1 class="welcome-title">Face Recognition Attendance System</h1>
        <p class="system-description">Efficient and accurate attendance management using facial recognition technology</p>
        
        <div class="login-options">
            <div class="login-option">
                <i class="fas fa-user-shield"></i>
                <h3>Administrator</h3>
                <p>Manage students, view reports, and handle attendance records</p>
                <a href="login.php" class="btn btn-primary btn-custom">Admin Login</a>
            </div>
            <div class="login-option">
                <i class="fas fa-user-graduate"></i>
                <h3>Student</h3>
                <p>View your attendance records and history</p>
                <a href="student_login.php" class="btn btn-success btn-custom">Student Login</a>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
