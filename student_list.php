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

// Handle delete action
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["student_id"])) {
    $student_id = $_POST["student_id"];
    
    // First delete attendance records for this student
    $delete_attendance_sql = "DELETE FROM attendance WHERE student_id = ?";
    $delete_attendance_stmt = mysqli_prepare($conn, $delete_attendance_sql);
    mysqli_stmt_bind_param($delete_attendance_stmt, "i", $student_id);
    
    if (mysqli_stmt_execute($delete_attendance_stmt)) {
        // Now delete the student record
        $delete_student_sql = "DELETE FROM students WHERE student_id = ?";
        $delete_student_stmt = mysqli_prepare($conn, $delete_student_sql);
        mysqli_stmt_bind_param($delete_student_stmt, "i", $student_id);
        
        if (mysqli_stmt_execute($delete_student_stmt)) {
            // Redirect back to student list with success message
            header("location: student_list.php?success=true");
            exit;
        } else {
            echo "Error deleting student: " . mysqli_error($conn);
        }
    } else {
        echo "Error deleting attendance records: " . mysqli_error($conn);
    }
}

// Initialize variables
$students = [];
$searchTerm = '';
$department = '';

// Process search if submitted
if (isset($_GET['search']) || isset($_GET['department'])) {
    $searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
    $department = isset($_GET['department']) ? trim($_GET['department']) : '';
}

// Get list of departments for filter
$departmentsSql = "SELECT DISTINCT department FROM students WHERE department IS NOT NULL AND department != '' ORDER BY department";
$departmentsResult = mysqli_query($conn, $departmentsSql);
$departments = [];

if ($departmentsResult) {
    while ($row = mysqli_fetch_assoc($departmentsResult)) {
        $departments[] = $row['department'];
    }
}

// Build query based on search parameters
$query = "SELECT student_id, name, enrollment_number, department, created_at FROM students WHERE 1=1";
$params = [];
$types = '';

if (!empty($searchTerm)) {
    $query .= " AND (name LIKE ? OR enrollment_number LIKE ?)";
    $searchParam = "%" . $searchTerm . "%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= 'ss';
}

if (!empty($department)) {
    $query .= " AND department = ?";
    $params[] = $department;
    $types .= 's';
}

$query .= " ORDER BY name ASC";

// Prepare and execute the query
$stmt = mysqli_prepare($conn, $query);

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Fetch all students
while ($row = mysqli_fetch_assoc($result)) {
    $students[] = $row;
}

// Get total count for stats
$totalStudentsSql = "SELECT COUNT(*) as total FROM students";
$totalStudentsResult = mysqli_query($conn, $totalStudentsSql);
$totalStudents = mysqli_fetch_assoc($totalStudentsResult)['total'];

// Get count of students with face encodings
$withFaceSql = "SELECT COUNT(*) as total FROM students WHERE face_encoding IS NOT NULL";
$withFaceResult = mysqli_query($conn, $withFaceSql);
$withFaceCount = mysqli_fetch_assoc($withFaceResult)['total'];

// Close database connection
mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registered Students</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        body { 
            font-family: Arial, sans-serif; 
            background-color: #f8f9fa;
            padding: 20px;
        }
        .wrapper { 
            width: 95%;
            max-width: 1200px; 
            margin: 0 auto;
            background-color: #fff;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h1 { 
            color: #343a40;
            text-align: center;
            margin-bottom: 30px;
        }
        .card {
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .card-header {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        .table th {
            background-color: #f8f9fa;
        }
        .table-responsive {
            margin-top: 20px;
        }
        .search-form {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .stat-card {
            text-align: center;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 20px;
            color: white;
        }
        .bg-primary-light {
            background-color: #007bff;
        }
        .bg-success-light {
            background-color: #28a745;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Registered Students</h1>
            <div>
                <a href="home.php" class="btn btn-secondary"><i class="fas fa-home"></i> Home</a>
            </div>
        </div>

        <!-- Stats -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h5 class="card-title">Total Students</h5>
                        <p class="card-text display-4"><?php echo $totalStudents; ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h5 class="card-title">With Face Data</h5>
                        <p class="card-text display-4"><?php echo $withFaceCount; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search and Filter -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="form-inline">
                    <div class="form-group mr-3">
                        <input type="text" name="search" class="form-control" placeholder="Search by name or enrollment number" value="<?php echo htmlspecialchars($searchTerm); ?>">
                    </div>
                    <div class="form-group mr-3">
                        <select name="department" class="form-control">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo htmlspecialchars($dept); ?>" <?php echo ($dept == $department) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dept); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Search</button>
                </form>
            </div>
        </div>

        <!-- Student List -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Student ID</th>
                                <th>Name</th>
                                <th>Enrollment Number</th>
                                <th>Department</th>
                                <th>Registered Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                    <td><?php echo htmlspecialchars($student['name']); ?></td>
                                    <td><?php echo htmlspecialchars($student['enrollment_number']); ?></td>
                                    <td><?php echo htmlspecialchars($student['department']); ?></td>
                                    <td><?php echo date('Y-m-d H:i:s', strtotime($student['created_at'])); ?></td>
                                    <td>
                                        <a href="update_student.php?id=<?php echo $student['student_id']; ?>" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i></a>
                                        <button type="button" class="btn btn-sm btn-danger" data-toggle="modal" data-target="#deleteModal" data-student-id="<?php echo $student['student_id']; ?>" data-student-name="<?php echo htmlspecialchars($student['name']); ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Delete Confirmation Modal -->
        <div class="modal fade" id="deleteModal" tabindex="-1" role="dialog" aria-labelledby="deleteModalLabel" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="deleteModalLabel">Confirm Delete</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        Are you sure you want to delete student <span id="studentName"></span>?
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <form id="deleteForm" action="student_list.php" method="POST" style="display: inline;">
                            <input type="hidden" name="student_id" id="studentId">
                            <button type="submit" class="btn btn-danger">Delete</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Success Message -->
        <?php if (isset($_GET['success']) && $_GET['success'] == 'true'): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                Student deleted successfully!
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        <?php endif; ?>

    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
        $(document).ready(function() {
            // Set student name and ID when delete button is clicked
            $('#deleteModal').on('show.bs.modal', function(event) {
                var button = $(event.relatedTarget);
                var studentId = button.data('student-id');
                var studentName = button.data('student-name');
                
                $('#studentId').val(studentId);
                $('#studentName').text(studentName);
            });
        });
    </script>
</body>
</html>
