<?php
// Initialize the session
session_start();
 
// Check if the user is logged in, if not then redirect to login page
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

// Include config file
require_once "config.php";

// Define variables and initialize with empty values
$students = [];
$selected_student = "";
$password = $confirm_password = "";
$password_err = $confirm_password_err = "";
$success_message = $error_message = "";

// Get all students
$sql = "SELECT student_id, name, enrollment_number, department FROM students ORDER BY name";
$result = mysqli_query($conn, $sql);
if ($result) {
    while($row = mysqli_fetch_assoc($result)) {
        $students[] = $row;
    }
}

// Processing form data when form is submitted
if($_SERVER["REQUEST_METHOD"] == "POST"){
    
    // Validate student selection
    if(empty(trim($_POST["student_id"]))){
        $error_message = "Please select a student.";
    } else{
        $selected_student = trim($_POST["student_id"]);
    }
    
    // Validate password
    if(empty(trim($_POST["password"]))){
        $password_err = "Please enter a password.";
    } elseif(strlen(trim($_POST["password"])) < 6){
        $password_err = "Password must have at least 6 characters.";
    } else{
        $password = trim($_POST["password"]);
    }
    
    // Validate confirm password
    if(empty(trim($_POST["confirm_password"]))){
        $confirm_password_err = "Please confirm password.";
    } else{
        $confirm_password = trim($_POST["confirm_password"]);
        if(empty($password_err) && ($password != $confirm_password)){
            $confirm_password_err = "Password did not match.";
        }
    }
    
    // Check input errors before updating the database
    if(empty($error_message) && empty($password_err) && empty($confirm_password_err)){
        
        // Prepare an update statement
        $sql = "UPDATE students SET password = ? WHERE student_id = ?";
        
        if($stmt = mysqli_prepare($conn, $sql)){
            // Bind variables to the prepared statement as parameters
            mysqli_stmt_bind_param($stmt, "si", $param_password, $param_student_id);
            
            // Set parameters
            $param_password = password_hash($password, PASSWORD_DEFAULT); // Creates a password hash
            $param_student_id = $selected_student;
            
            // Attempt to execute the prepared statement
            if(mysqli_stmt_execute($stmt)){
                // Get student name for success message
                $student_sql = "SELECT name, enrollment_number FROM students WHERE student_id = ?";
                $student_stmt = mysqli_prepare($conn, $student_sql);
                mysqli_stmt_bind_param($student_stmt, "i", $selected_student);
                mysqli_stmt_execute($student_stmt);
                $student_result = mysqli_stmt_get_result($student_stmt);
                $student_data = mysqli_fetch_assoc($student_result);
                
                // Password updated successfully
                $success_message = "Password for student <strong>" . htmlspecialchars($student_data['name']) . "</strong> (" . htmlspecialchars($student_data['enrollment_number']) . ") has been set successfully.";
                
                // Clear form data
                $selected_student = "";
                $password = $confirm_password = "";
            } else{
                $error_message = "Something went wrong. Please try again later.";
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
    <title>Set Student Password</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        body { 
            font-family: Arial, sans-serif; 
            background-color: #f8f9fa;
            padding: 20px;
        }
        .wrapper { 
            width: 600px; 
            margin: 0 auto;
            background-color: #fff;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h2 { 
            text-align: center; 
            margin-bottom: 20px; 
            color: #343a40;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .btn-toolbar {
            margin-top: 30px;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <h2><i class="fas fa-key mr-2"></i>Set Student Password</h2>
        <p class="text-center mb-4">Use this form to set or reset passwords for students</p>
        
        <?php 
        if(!empty($success_message)){
            echo '<div class="alert alert-success">' . $success_message . '</div>';
        }
        if(!empty($error_message)){
            echo '<div class="alert alert-danger">' . $error_message . '</div>';
        }        
        ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label>Select Student</label>
                <select name="student_id" class="form-control <?php echo (!empty($error_message)) ? 'is-invalid' : ''; ?>">
                    <option value="">-- Select a student --</option>
                    <?php foreach($students as $student): ?>
                    <option value="<?php echo $student['student_id']; ?>" <?php echo ($selected_student == $student['student_id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($student['name']); ?> (<?php echo htmlspecialchars($student['enrollment_number']); ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>    
            <div class="form-group">
                <label>Password</label>
                <div class="input-group">
                    <input type="password" name="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $password; ?>">
                    <div class="input-group-append">
                        <span class="input-group-text" id="generate-password"><i class="fas fa-random"></i></span>
                    </div>
                    <div class="invalid-feedback"><?php echo $password_err; ?></div>
                </div>
                <small class="form-text text-muted">Must be at least 6 characters long.</small>
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control <?php echo (!empty($confirm_password_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $confirm_password; ?>">
                <span class="invalid-feedback"><?php echo $confirm_password_err; ?></span>
            </div>
            <div class="btn-toolbar justify-content-between">
                <a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left mr-1"></i> Back to Dashboard</a>
                <input type="submit" class="btn btn-primary" value="Set Password">
            </div>
        </form>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
        // Password generator function
        function generatePassword() {
            const length = 8;
            const charset = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*";
            let password = "";
            for (let i = 0; i < length; i++) {
                password += charset.charAt(Math.floor(Math.random() * charset.length));
            }
            return password;
        }
        
        // Generate password button click handler
        $(document).ready(function() {
            $("#generate-password").click(function() {
                const password = generatePassword();
                $("input[name='password']").val(password);
                $("input[name='confirm_password']").val(password);
            });
        });
    </script>
</body>
</html>
