<?php
// Initialize the session
session_start();
 
// Check if the student is already logged in, if yes redirect to student dashboard
if(isset($_SESSION["student_loggedin"]) && $_SESSION["student_loggedin"] === true){
    header("location: student_dashboard.php");
    exit;
}
 
// Include config file
require_once "config.php";
 
// Define variables and initialize with empty values
$enrollment = $password = "";
$enrollment_err = $password_err = $login_err = "";
 
// Processing form data when form is submitted
if($_SERVER["REQUEST_METHOD"] == "POST"){
 
    // Check if enrollment number is empty
    if(empty(trim($_POST["enrollment"]))){
        $enrollment_err = "Please enter your enrollment number.";
    } else{
        $enrollment = trim($_POST["enrollment"]);
    }
    
    // Check if password is empty
    if(empty(trim($_POST["password"]))){
        $password_err = "Please enter your password.";
    } else{
        $password = trim($_POST["password"]);
    }
    
    // Validate credentials
    if(empty($enrollment_err) && empty($password_err)){
        // Prepare a select statement
        $sql = "SELECT student_id, name, enrollment_number, department, password FROM students WHERE enrollment_number = ?";
        
        if($stmt = mysqli_prepare($conn, $sql)){
            // Bind variables to the prepared statement as parameters
            mysqli_stmt_bind_param($stmt, "s", $param_enrollment);
            
            // Set parameters
            $param_enrollment = $enrollment;
            
            // Attempt to execute the prepared statement
            if(mysqli_stmt_execute($stmt)){
                // Store result
                mysqli_stmt_store_result($stmt);
                
                // Check if enrollment number exists, if yes then verify password
                if(mysqli_stmt_num_rows($stmt) == 1){                    
                    // Bind result variables
                    mysqli_stmt_bind_result($stmt, $student_id, $name, $enrollment_number, $department, $hashed_password);
                    if(mysqli_stmt_fetch($stmt)){
                        // Check if password is set (not null)
                        if($hashed_password === null){
                            $login_err = "Your account is not activated yet. Please contact administrator.";
                        }
                        else if(password_verify($password, $hashed_password)){
                            // Password is correct, so start a new session
                            session_start();
                            
                            // Store data in session variables
                            $_SESSION["student_loggedin"] = true;
                            $_SESSION["student_id"] = $student_id; // Keep student_id for attendance
                            $_SESSION["enrollment_number"] = $enrollment_number;
                            $_SESSION["student_name"] = $name;
                            $_SESSION["department"] = $department;
                            
                            // Redirect user to student dashboard
                            header("location: student_dashboard.php");
                        } else{
                            // Password is not valid, display a generic error message
                            $login_err = "Invalid enrollment number or password.";
                        }
                    }
                } else{
                    // Enrollment number doesn't exist, display a generic error message
                    $login_err = "Invalid enrollment number or password.";
                }
            } else{
                echo "Oops! Something went wrong. Please try again later.";
            }

            // Close statement
            mysqli_stmt_close($stmt);
        }
    }
    
    // Close connection
    mysqli_close($conn);
}
?>
 
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login - Face Recognition Attendance System</title>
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
            margin: 0;
            padding: 0;
        }
        .wrapper { 
            width: 100%;
            max-width: 400px;
            padding: 20px;
        }
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            overflow: hidden;
            width: 100%;
        }
        .card-header {
            background-color: #28a745;
            color: white;
            text-align: center;
            padding: 20px;
            border-radius: 0;
        }
        .card-header h2 {
            margin: 0;
            font-size: 24px;
        }
        .card-body {
            padding: 30px;
            background-color: white;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            font-weight: 500;
            margin-bottom: 5px;
            display: block;
        }
        .form-control {
            border-radius: 5px;
            border: 1px solid #ced4da;
            padding: 10px;
            height: auto;
        }
        .form-control:focus {
            border-color: #28a745;
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
        }
        .btn-login {
            background-color: #28a745;
            border: none;
            width: 100%;
            padding: 12px;
            font-size: 16px;
            font-weight: 500;
            transition: all 0.3s ease;
            border-radius: 5px;
        }
        .btn-login:hover {
            background-color: #218838;
            transform: translateY(-1px);
        }
        .back-to-home {
            text-align: center;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        .back-to-home a {
            color: #6c757d;
            text-decoration: none;
            transition: color 0.3s ease;
            font-weight: 500;
        }
        .back-to-home a:hover {
            color: #218838;
            text-decoration: none;
        }
        .student-icon {
            display: block;
            text-align: center;
            font-size: 48px;
            color: white;
            margin-bottom: 15px;
        }
        .alert {
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .invalid-feedback {
            display: block;
            margin-top: 5px;
            color: #dc3545;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="card">
            <div class="card-header">
                <i class="fas fa-user-graduate student-icon"></i>
                <h2>Student Login</h2>
            </div>
            <div class="card-body">
                <p class="text-center">View Your Attendance Records</p>

                <?php 
                if(!empty($login_err)){
                    echo '<div class="alert alert-danger">' . $login_err . '</div>';
                }        
                ?>

                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <div class="form-group">
                        <label for="enrollment">Enrollment Number</label>
                        <input type="text" name="enrollment" class="form-control <?php echo (!empty($enrollment_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $enrollment; ?>" required>
                        <span class="invalid-feedback"><?php echo $enrollment_err; ?></span>
                    </div>    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" name="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>" required>
                        <span class="invalid-feedback"><?php echo $password_err; ?></span>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-login">Login</button>
                    </div>
                </form>

                <div class="back-to-home">
                    <a href="home.php">Back to Home</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
