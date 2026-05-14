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

// Initialize variables
$students = [];
$selectedDate = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
$message = '';
$messageType = '';

// Process form submission for marking absences
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['mark_absent'])) {
    $date = $_POST['date'];
    $studentIds = isset($_POST['student_ids']) ? $_POST['student_ids'] : [];
    $currentTime = date('H:i:s');
    $successCount = 0;
    $errorCount = 0;
    
    if (!empty($studentIds)) {
        // Start a transaction
        mysqli_begin_transaction($conn);
        
        try {
            foreach ($studentIds as $studentId) {
                // Check if attendance record already exists
                $checkSql = "SELECT attendance_id, status FROM attendance WHERE student_id = ? AND attendance_date = ?";
                $checkStmt = mysqli_prepare($conn, $checkSql);
                mysqli_stmt_bind_param($checkStmt, "is", $studentId, $date);
                mysqli_stmt_execute($checkStmt);
                mysqli_stmt_store_result($checkStmt);
                
                if (mysqli_stmt_num_rows($checkStmt) > 0) {
                    // Record exists, update it
                    mysqli_stmt_bind_result($checkStmt, $attendanceId, $status);
                    mysqli_stmt_fetch($checkStmt);
                    
                    if ($status !== 'Absent') {
                        // Only update if not already marked as absent
                        $updateSql = "UPDATE attendance SET status = 'Absent', attendance_time = ? WHERE attendance_id = ?";
                        $updateStmt = mysqli_prepare($conn, $updateSql);
                        mysqli_stmt_bind_param($updateStmt, "si", $currentTime, $attendanceId);
                        
                        if (mysqli_stmt_execute($updateStmt)) {
                            $successCount++;
                        } else {
                            $errorCount++;
                        }
                        
                        mysqli_stmt_close($updateStmt);
                    } else {
                        // Already marked as absent, count as success
                        $successCount++;
                    }
                } else {
                    // No record exists, insert new absence record
                    $insertSql = "INSERT INTO attendance (student_id, attendance_date, attendance_time, status) VALUES (?, ?, ?, 'Absent')";
                    $insertStmt = mysqli_prepare($conn, $insertSql);
                    mysqli_stmt_bind_param($insertStmt, "iss", $studentId, $date, $currentTime);
                    
                    if (mysqli_stmt_execute($insertStmt)) {
                        $successCount++;
                    } else {
                        $errorCount++;
                    }
                    
                    mysqli_stmt_close($insertStmt);
                }
                
                mysqli_stmt_close($checkStmt);
            }
            
            // Commit the transaction
            mysqli_commit($conn);
            
            if ($successCount > 0) {
                $message = $successCount . " student(s) marked as absent for " . date('F d, Y', strtotime($date));
                $messageType = "success";
            }
            
            if ($errorCount > 0) {
                $message .= " " . $errorCount . " error(s) occurred.";
                $messageType = "warning";
            }
            
            // Update selected date to the one just processed
            $selectedDate = $date;
            
        } catch (Exception $e) {
            // Something went wrong, rollback changes
            mysqli_rollback($conn);
            $message = "Error: " . $e->getMessage();
            $messageType = "danger";
        }
    } else {
        $message = "No students selected for marking absent.";
        $messageType = "warning";
    }
}

// Process mark all absent request
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['mark_all_absent'])) {
    $date = $_POST['date'];
    $currentTime = date('H:i:s');
    
    // Start a transaction
    mysqli_begin_transaction($conn);
    
    try {
        // First, get all students who don't have attendance records for this date
        $missingSql = "SELECT s.student_id 
                       FROM students s 
                       LEFT JOIN attendance a ON s.student_id = a.student_id AND a.attendance_date = ? 
                       WHERE a.attendance_id IS NULL";
        $missingStmt = mysqli_prepare($conn, $missingSql);
        mysqli_stmt_bind_param($missingStmt, "s", $date);
        mysqli_stmt_execute($missingStmt);
        $missingResult = mysqli_stmt_get_result($missingStmt);
        
        $insertCount = 0;
        
        // Insert absence records for students with no attendance record
        while ($student = mysqli_fetch_assoc($missingResult)) {
            $insertSql = "INSERT INTO attendance (student_id, attendance_date, attendance_time, status) VALUES (?, ?, ?, 'Absent')";
            $insertStmt = mysqli_prepare($conn, $insertSql);
            mysqli_stmt_bind_param($insertStmt, "iss", $student['student_id'], $date, $currentTime);
            
            if (mysqli_stmt_execute($insertStmt)) {
                $insertCount++;
            }
            
            mysqli_stmt_close($insertStmt);
        }
        
        mysqli_stmt_close($missingStmt);
        
        // Commit the transaction
        mysqli_commit($conn);
        
        $message = $insertCount . " student(s) marked as absent for " . date('F d, Y', strtotime($date));
        $messageType = "success";
        
        // Update selected date to the one just processed
        $selectedDate = $date;
        
    } catch (Exception $e) {
        // Something went wrong, rollback changes
        mysqli_rollback($conn);
        $message = "Error: " . $e->getMessage();
        $messageType = "danger";
    }
}

// Get list of students with their attendance status for the selected date
$query = "SELECT s.student_id, s.name, s.enrollment_number, s.department, 
                 a.status, a.attendance_time, a.attendance_id
          FROM students s
          LEFT JOIN attendance a ON s.student_id = a.student_id AND a.attendance_date = ?
          WHERE 1=1";

$params = [$selectedDate];
$types = 's';

if (!empty($searchTerm)) {
    $query .= " AND (s.name LIKE ? OR s.enrollment_number LIKE ?)";
    $searchParam = "%" . $searchTerm . "%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $types .= 'ss';
}

$query .= " ORDER BY s.name ASC";

// Prepare and execute the query
$stmt = mysqli_prepare($conn, $query);

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Fetch all students with their attendance status
while ($row = mysqli_fetch_assoc($result)) {
    $students[] = $row;
}

// Get attendance statistics for the selected date
$statsSql = "SELECT 
    COUNT(*) as total_records,
    SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_count,
    SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent_count
    FROM attendance WHERE attendance_date = ?";

$statsStmt = mysqli_prepare($conn, $statsSql);
mysqli_stmt_bind_param($statsStmt, "s", $selectedDate);
mysqli_stmt_execute($statsStmt);
$statsResult = mysqli_stmt_get_result($statsStmt);
$stats = mysqli_fetch_assoc($statsResult);

// Get total student count
$totalStudentsSql = "SELECT COUNT(*) as total FROM students";
$totalStudentsResult = mysqli_query($conn, $totalStudentsSql);
$totalStudents = mysqli_fetch_assoc($totalStudentsResult)['total'];

// Calculate unmarked students
$missingStudents = $totalStudents - ($stats['present_count'] + $stats['absent_count']);

// Close database connection
mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Absences</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        body { font-family: Arial, sans-serif; background-color: #f8f9fa; padding: 20px; }
        .wrapper { width: 95%; max-width: 1200px; margin: 0 auto; background-color: #fff; padding: 20px; border-radius: 5px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h1 { color: #343a40; text-align: center; margin-bottom: 30px; }
        .card { margin-bottom: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .card-header { background-color: #f8f9fa; font-weight: bold; }
        .table th { background-color: #f8f9fa; }
        .filter-section { background-color: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .stat-card { text-align: center; padding: 15px; border-radius: 5px; margin-bottom: 20px; color: white; }
        .actions-panel { background-color: #e9ecef; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .badge-present { background-color: #28a745; }
        .badge-absent { background-color: #dc3545; }
        .badge-none { background-color: #6c757d; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Manage Student Absences</h1>
            <div>
                <a href="index.php" class="btn btn-secondary"><i class="fas fa-arrow-left mr-1"></i> Back to Dashboard</a>
            </div>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        <?php endif; ?>
        
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stat-card bg-primary">
                    <i class="fas fa-users mb-2"></i>
                    <h3><?php echo $totalStudents; ?></h3>
                    <p>Total Students</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card bg-success">
                    <i class="fas fa-user-check mb-2"></i>
                    <h3><?php echo $stats['present_count'] ?? 0; ?></h3>
                    <p>Present</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card bg-danger">
                    <i class="fas fa-user-times mb-2"></i>
                    <h3><?php echo $stats['absent_count'] ?? 0; ?></h3>
                    <p>Absent</p>
                </div>
            </div>
        </div>
        
        <div class="filter-section">
            <form action="" method="GET" class="row">
                <div class="col-md-6 mb-2">
                    <label for="date">Select Date:</label>
                    <input type="date" id="date" name="date" class="form-control" value="<?php echo $selectedDate; ?>">
                </div>
                <div class="col-md-4 mb-2">
                    <label for="search">Search Student:</label>
                    <input type="text" id="search" name="search" class="form-control" placeholder="Name or enrollment" value="<?php echo htmlspecialchars($searchTerm); ?>">
                </div>
                <div class="col-md-2 mb-2">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary btn-block">Apply</button>
                </div>
            </form>
        </div>
        
        <form id="attendanceForm" method="POST">
            <input type="hidden" name="date" value="<?php echo $selectedDate; ?>">
            
            <div class="actions-panel">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <input type="checkbox" id="select-all" class="mr-2">
                        <label for="select-all">Select All</label>
                    </div>
                    <div>
                        <button type="submit" name="mark_absent" class="btn btn-danger mr-2">
                            <i class="fas fa-user-times mr-1"></i> Mark Selected as Absent
                        </button>
                        <button type="submit" name="mark_all_absent" class="btn btn-warning" onclick="return confirm('Are you sure you want to mark all unmarked students as absent?')">
                            <i class="fas fa-exclamation-triangle mr-1"></i> Mark All Unmarked as Absent
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <span>Student Attendance for <?php echo date('F d, Y', strtotime($selectedDate)); ?></span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0">
                            <thead>
                                <tr>
                                    <th width="50">Select</th>
                                    <th>Name</th>
                                    <th>Enrollment</th>
                                    <th>Department</th>
                                    <th>Status</th>
                                    <th>Time</th>
                                    <th width="100">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($students)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center">No students found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($students as $student): ?>
                                        <tr>
                                            <td>
                                                <input type="checkbox" name="student_ids[]" value="<?php echo $student['student_id']; ?>" class="student-checkbox">
                                            </td>
                                            <td><?php echo htmlspecialchars($student['name']); ?></td>
                                            <td><?php echo htmlspecialchars($student['enrollment_number']); ?></td>
                                            <td><?php echo htmlspecialchars($student['department'] ?? 'N/A'); ?></td>
                                            <td>
                                                <?php if ($student['status'] === 'Present'): ?>
                                                    <span class="badge badge-present">Present</span>
                                                <?php elseif ($student['status'] === 'Absent'): ?>
                                                    <span class="badge badge-absent">Absent</span>
                                                <?php else: ?>
                                                    <span class="badge badge-none">Not Marked</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo $student['attendance_time'] ?? 'N/A'; ?></td>
                                            <td>
                                                <?php if ($student['status'] !== 'Absent'): ?>
                                                    <button type="button" class="btn btn-sm btn-danger mark-absent-btn" data-student-id="<?php echo $student['student_id']; ?>">
                                                        <i class="fas fa-user-times"></i> Absent
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Bootstrap and jQuery -->
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Select all checkbox functionality
            $('#select-all').change(function() {
                $('.student-checkbox').prop('checked', $(this).prop('checked'));
            });
            
            // Mark absent button click handler
            $('.mark-absent-btn').click(function() {
                const studentId = $(this).data('student-id');
                
                // Uncheck all checkboxes first
                $('.student-checkbox').prop('checked', false);
                $('#select-all').prop('checked', false);
                
                // Check only this student's checkbox
                $(`input[name="student_ids[]"][value="${studentId}"]`).prop('checked', true);
                
                // Submit the form
                if (confirm('Are you sure you want to mark this student as absent?')) {
                    $('button[name="mark_absent"]').click();
                }
            });
        });
    </script>
</body>
</html>
