<?php
// Initialize session and check login
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// Database connection
require_once "config.php";
date_default_timezone_set('Asia/Kolkata');
$currentDate = date("Y-m-d");

// Get date from URL parameter or use today
$selectedDate = isset($_GET['date']) ? $_GET['date'] : $currentDate;

// Query to get all students with attendance status for selected date
$sql = "SELECT s.student_id, s.name, s.enrollment_number, s.department,
               COALESCE(a.status, 'Absent') as status,
               a.attendance_time
        FROM students s
        LEFT JOIN attendance a ON s.student_id = a.student_id AND a.attendance_date = ?
        ORDER BY s.department, s.name";

// Count present and absent students
$stats_sql = "SELECT 
                COUNT(CASE WHEN a.status = 'Present' THEN 1 END) as present_count,
                COUNT(CASE WHEN a.status IS NULL OR a.status = 'Absent' THEN 1 END) as absent_count
              FROM students s
              LEFT JOIN attendance a ON s.student_id = a.student_id AND a.attendance_date = ?";

// Start HTML with improved styling
?>
<!DOCTYPE html>
<html>
<head>
    <title>Attendance Report - FRMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .attendance-card { 
            border-radius: 10px; 
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .present { background-color: #d4edda !important; }
        .absent { background-color: #f8d7da !important; }
        .status-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-weight: 500;
            font-size: 0.9em;
        }
        .present-badge { background-color: #28a745; color: white; }
        .absent-badge { background-color: #dc3545; color: white; }
        .date-picker { max-width: 200px; }
        .table-responsive { background: white; border-radius: 8px; }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Attendance Report</h2>
            <form method="get" class="d-flex">
                <input type="date" name="date" class="form-control me-2 date-picker" 
                       value="<?php echo htmlspecialchars($selectedDate); ?>">
                <button type="submit" class="btn btn-primary">Go</button>
            </form>
        </div>

        <div class="row mb-4">
            <div class="col-md-6 mb-3 mb-md-0">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <h5 class="card-title text-muted">Present</h5>
                        <?php
                        if($stmt = mysqli_prepare($conn, $stats_sql)) {
                            mysqli_stmt_bind_param($stmt, "s", $selectedDate);
                            mysqli_stmt_execute($stmt);
                            $stats = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                            echo '<h2 class="text-success">' . $stats['present_count'] . '</h2>';
                            mysqli_stmt_close($stmt);
                        }
                        ?>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <h5 class="card-title text-muted">Absent</h5>
                        <?php
                        if(isset($stats)) {
                            echo '<h2 class="text-danger">' . $stats['absent_count'] . '</h2>';
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="card attendance-card">
            <div class="card-header bg-white">
                <h5 class="mb-0">Student Attendance</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Enrollment #</th>
                                <th>Department</th>
                                <th>Status</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if($stmt = mysqli_prepare($conn, $sql)) {
                                mysqli_stmt_bind_param($stmt, "s", $selectedDate);
                                
                                if(mysqli_stmt_execute($stmt)) {
                                    $result = mysqli_stmt_get_result($stmt);
                                    $count = 1;
                                    
                                    while($row = mysqli_fetch_assoc($result)) {
                                        $status = $row['status'];
                                        $time = $row['attendance_time'] ? date('h:i A', strtotime($row['attendance_time'])) : '-';
                                        $badgeClass = $status === 'Present' ? 'present-badge' : 'absent-badge';
                                        
                                        echo '<tr class="'.strtolower($status).'">';
                                        echo '<td>'.htmlspecialchars($row['student_id']).'</td>';
                                        echo '<td>'.htmlspecialchars($row['name']).'</td>';
                                        echo '<td><span class="text-muted small">'.htmlspecialchars($row['student_id']).'</span><br>'.htmlspecialchars($row['enrollment_number']).'</td>';
                                        echo '<td>'.htmlspecialchars($row['department']).'</td>';
                                        echo '<td><span class="status-badge '.$badgeClass.'">'.htmlspecialchars($status).'</span></td>';
                                        echo '<td>'.$time.'</td>';
                                        echo '</tr>';
                                    }
                                }
                                mysqli_stmt_close($stmt);
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
mysqli_close($conn);
?>