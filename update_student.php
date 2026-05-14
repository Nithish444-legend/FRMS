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

// Process update form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Validate and sanitize input
    $student_id = trim($_POST["student_id"]);
    $name = trim($_POST["name"]);
    $enrollment_number = trim($_POST["enrollment_number"]);
    $department = trim($_POST["department"]);
    
    // Update student record
    $sql = "UPDATE students SET name = ?, enrollment_number = ?, department = ? WHERE student_id = ?";
    
    if ($stmt = mysqli_prepare($conn, $sql)) {
        // Bind variables to the prepared statement as parameters
        mysqli_stmt_bind_param($stmt, "sssi", $name, $enrollment_number, $department, $student_id);
        
        // Execute the prepared statement
        if (mysqli_stmt_execute($stmt)) {
            // Redirect to student list with success message
            header("location: student_list.php?success=true");
            exit;
        } else {
            echo "Error updating student: " . mysqli_error($conn);
        }
    }
    
    // Close statement
    mysqli_stmt_close($stmt);
}

// Get student data for editing
$student_id = isset($_GET["id"]) ? trim($_GET["id"]) : "";
if (empty($student_id)) {
    header("location: student_list.php");
    exit;
}

$sql = "SELECT * FROM students WHERE student_id = ?";
if ($stmt = mysqli_prepare($conn, $sql)) {
    // Bind variables to the prepared statement as parameters
    mysqli_stmt_bind_param($stmt, "i", $student_id);
    
    // Execute the prepared statement
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) == 1) {
            $student = mysqli_fetch_assoc($result);
        } else {
            header("location: student_list.php");
            exit;
        }
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}

// Close connection
mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Student</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
</head>
<body>
    <div class="container mt-5">
        <div class="row">
            <div class="col-md-8 offset-md-2">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0">Update Student Information</h4>
                    </div>
                    <div class="card-body">
                        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                            <input type="hidden" name="student_id" value="<?php echo $student["student_id"]; ?>">
                            
                            <div class="form-group">
                                <label>Name</label>
                                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($student["name"]); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Enrollment Number</label>
                                <input type="text" name="enrollment_number" class="form-control" value="<?php echo htmlspecialchars($student["enrollment_number"]); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Department</label>
                                <input type="text" name="department" class="form-control" value="<?php echo htmlspecialchars($student["department"]); ?>">
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary">Update Student</button>
                                <a href="student_list.php" class="btn btn-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
