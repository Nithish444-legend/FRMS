<?php
// Initialize the session
session_start();
 
// Check if the student is logged in, if not then redirect to student login page
if(!isset($_SESSION["student_loggedin"]) || $_SESSION["student_loggedin"] !== true){
    header("location: student_login.php");
    exit;
}

// Include config file for database connection
require_once "config.php";

// Check if database connection is established
if (!isset($conn) || !$conn) {
    die("<div class='alert alert-danger'>Database connection failed. Please try again later.</div>");
}

// Initialize variables
$attendanceData = [];
$attendanceRate = 0;
$totalDays = 0;
$presentDays = 0;
$absentDays = 0;

// Check if student is logged in and has required session variables
if (!isset($_SESSION["student_loggedin"]) || $_SESSION["student_loggedin"] !== true) {
    header("location: student_login.php");
    exit;
}

// Get student information from session
$student_id = $_SESSION["student_id"] ?? null;
$enrollment_number = $_SESSION["enrollment_number"] ?? null;
$student_name = $_SESSION["student_name"] ?? "Student";
$department = $_SESSION["department"] ?? "";

if (!$student_id || !$enrollment_number) {
    die("<div class='alert alert-danger'>Invalid student session. Please login again.</div>");
}

// Get all class days for the student
$classDays = [];
$classDaysSql = "SELECT DISTINCT a.attendance_date 
                FROM attendance a 
                JOIN students s ON a.student_id = s.student_id 
                WHERE s.enrollment_number = ? 
                ORDER BY a.attendance_date ASC";
if ($stmt = mysqli_prepare($conn, $classDaysSql)) {
    mysqli_stmt_bind_param($stmt, "s", $enrollment_number);
    if (mysqli_stmt_execute($stmt)) {
        $classDaysResult = mysqli_stmt_get_result($stmt);
        if ($classDaysResult) {
            while ($row = mysqli_fetch_assoc($classDaysResult)) {
                if (isset($row['attendance_date'])) {
                    $classDays[] = $row['attendance_date'];
                }
            }
            mysqli_free_result($classDaysResult);
        }
    }
    mysqli_stmt_close($stmt);
}

// Get all class days for the student's department
$classDays = [];
$classDaysQuery = "SELECT DISTINCT a.attendance_date 
                 FROM attendance a 
                 JOIN students s ON a.student_id = s.student_id 
                 WHERE s.department = (SELECT department FROM students WHERE enrollment_number = ?)
                 ORDER BY a.attendance_date";

if ($stmt = mysqli_prepare($conn, $classDaysQuery)) {
    mysqli_stmt_bind_param($stmt, "s", $enrollment_number);
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $classDays[] = $row['attendance_date'];
        }
        mysqli_free_result($result);
    }
    mysqli_stmt_close($stmt);
}

// Get student's attendance records
$attendanceRecords = [];
$attendanceQuery = "SELECT a.attendance_date, a.status 
                  FROM attendance a 
                  JOIN students s ON a.student_id = s.student_id 
                  WHERE s.enrollment_number = ?";
if ($stmt = mysqli_prepare($conn, $attendanceQuery)) {
    mysqli_stmt_bind_param($stmt, "s", $enrollment_number);
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $attendanceRecords[$row['attendance_date']] = $row['status'];
        }
        mysqli_free_result($result);
    }
    mysqli_stmt_close($stmt);
}

// Calculate present and absent days
$presentDays = 0;
$absentDays = 0;
$totalDays = count($classDays);

foreach ($classDays as $day) {
    if (isset($attendanceRecords[$day]) && $attendanceRecords[$day] === 'Present') {
        $presentDays++;
    } else {
        $absentDays++;
    }
}

// Update the students table with the latest counts
$updateStatsSql = "UPDATE students SET 
    total_attendance = ?,
    days_absent = ?
    WHERE student_id = ?";

if ($stmt = mysqli_prepare($conn, $updateStatsSql)) {
    mysqli_stmt_bind_param($stmt, "iii", $totalDays, $absentDays, $student_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

// Get all attendance data for the student
$attendanceByDate = [];
$attendanceSql = "SELECT * FROM attendance WHERE student_id = ? ORDER BY attendance_date ASC";
if ($stmt = mysqli_prepare($conn, $attendanceSql)) {
    mysqli_stmt_bind_param($stmt, "i", $student_id);
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                if (isset($row['attendance_date'])) {
                    $attendanceByDate[$row['attendance_date']] = $row;
                }
            }
            mysqli_free_result($result);
        }
    }
    mysqli_stmt_close($stmt);
}

// Create complete attendance data with all class days
$attendanceData = [];
foreach ($classDays as $classDay) {
    if (isset($attendanceByDate[$classDay])) {
        $attendanceData[] = $attendanceByDate[$classDay];
    } else {
        // Add absent record for class days without attendance
        $attendanceData[] = [
            'attendance_date' => $classDay,
            'status' => 'Absent',
            'attendance_time' => null
        ];
    }
}

// Calculate attendance rate
$attendanceRate = $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 2) : 0;

// Get attendance streak (consecutive days)
$maxStreak = 0;
$streakSql = "SELECT 
                MAX(streak_length) as max_streak
              FROM (
                SELECT 
                  COUNT(*) as streak_length
                FROM (
                  SELECT 
                    attendance_date,
                    @counter := IF(@prev_date IS NULL OR DATEDIFF(attendance_date, @prev_date) = 1, 
                                 @counter, 
                                 @counter + 1) AS streak_counter,
                    @prev_date := attendance_date
                  FROM attendance
                  CROSS JOIN (SELECT @counter := 0, @prev_date := NULL) as vars
                  WHERE student_id = ? AND status = 'Present'
                  ORDER BY attendance_date
                ) as streak_data
                GROUP BY streak_counter
              ) as max_streaks";

if ($stmt = mysqli_prepare($conn, $streakSql)) {
    mysqli_stmt_bind_param($stmt, "i", $student_id);
    if (mysqli_stmt_execute($stmt)) {
        $streakResult = mysqli_stmt_get_result($stmt);
        if ($streakResult && $row = mysqli_fetch_assoc($streakResult)) {
            $maxStreak = (int)($row['max_streak'] ?? 0);
        }
        if ($streakResult) {
            mysqli_free_result($streakResult);
        }
    }
    mysqli_stmt_close($stmt);
}

// Don't close the connection here as we need it for the attendance history section
// The connection will be closed automatically when the script ends
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Attendance Dashboard</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            background-color: #f8f9fa;
            padding: 20px;
        }
        .wrapper { 
            max-width: 1200px; 
            margin: 0 auto;
        }
        .card {
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .card-header {
            background-color: #28a745;
            color: white;
            border-radius: 10px 10px 0 0;
            padding: 15px 20px;
        }
        .card-body {
            padding: 20px;
        }
        .profile-section {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }
        .profile-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background-color: #28a745;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            margin-right: 20px;
        }
        .profile-info {
            flex: 1;
        }
        .profile-info h2 {
            margin: 0;
            color: #333;
        }
        .profile-info p {
            margin: 5px 0;
            color: #666;
        }
        .stats-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            text-align: center;
            margin-bottom: 20px;
        }
        .stats-card i {
            font-size: 32px;
            margin-bottom: 10px;
            color: #28a745;
        }
        .stats-card h3 {
            margin: 0;
            color: #333;
        }
        .stats-card p {
            margin: 5px 0 0;
            color: #666;
        }

        .attendance-table {
            margin-top: 20px;
        }
        .attendance-table th {
            background-color: #f8f9fa;
            border-top: none;
        }
        .attendance-table td {
            vertical-align: middle;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-weight: 500;
            font-size: 0.9em;
        }
        .present-badge { background-color: #28a745; color: white; }
        .absent-badge { background-color: #dc3545; color: white; }

        .logout-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="profile-section">
            <div class="profile-photo">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="profile-info">
                <h2><?php echo htmlspecialchars($_SESSION["student_name"]); ?></h2>
                <p><strong>Enrollment:</strong> <?php echo htmlspecialchars($_SESSION["enrollment_number"]); ?></p>
                <p><strong>Department:</strong> <?php echo htmlspecialchars($_SESSION["department"]); ?></p>
            </div>
        </div>

        
        <div class="card">
            <div class="card-header">Attendance History</div>
            <div class="card-body">
                <div class="table-responsive attendance-table">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Day</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            // Get all class days and their attendance status
                            $query = "
                                SELECT 
                                    cd.class_date,
                                    COALESCE(a.status, 'Absent') as status
                                FROM (
                                    -- Get all distinct class dates for the student's department
                                    SELECT DISTINCT a.attendance_date as class_date
                                    FROM attendance a
                                    JOIN students s ON a.student_id = s.student_id
                                    WHERE s.department = (
                                        SELECT department FROM students WHERE student_id = ?
                                    )
                                    
                                    UNION
                                    
                                    -- Also include all dates where this student has attendance records
                                    SELECT DISTINCT attendance_date as class_date
                                    FROM attendance
                                    WHERE student_id = ?
                                ) cd
                                LEFT JOIN attendance a ON cd.class_date = a.attendance_date AND a.student_id = ?
                                GROUP BY cd.class_date, a.status
                                ORDER BY cd.class_date DESC";
                            
                            if ($stmt = mysqli_prepare($conn, $query)) {
                                // Get the student's department using student_id
                                $dept_query = "SELECT department FROM students WHERE student_id = ?";
                                $dept_stmt = mysqli_prepare($conn, $dept_query);
                                if ($dept_stmt) {
                                    mysqli_stmt_bind_param($dept_stmt, "i", $student_id);
                                    if (mysqli_stmt_execute($dept_stmt)) {
                                        $dept_result = mysqli_stmt_get_result($dept_stmt);
                                        $dept_row = $dept_result ? mysqli_fetch_assoc($dept_result) : null;
                                        $department = $dept_row ? $dept_row['department'] : 'Unknown';
                                    } else {
                                        $department = 'Unknown';
                                    }
                                } else {
                                    $department = 'Unknown';
                                }
                                mysqli_stmt_close($dept_stmt);
                                
                                // Execute the main query
                                mysqli_stmt_bind_param($stmt, "iii", $student_id, $student_id, $student_id);
                                
                                if (mysqli_stmt_execute($stmt)) {
                                    $result = mysqli_stmt_get_result($stmt);
                                    
                                    if ($result === false) {
                                        echo '<tr><td colspan="3" class="text-center text-danger">Error loading attendance data: ' . htmlspecialchars(mysqli_error($conn)) . '</td></tr>';
                                    } else {
                                        if (mysqli_num_rows($result) > 0) {
                                            // Display all class days with their status
                                            while($record = mysqli_fetch_assoc($result)) {
                                                $date = $record['class_date'];
                                                $status = $record['status'];
                                                $statusClass = ($status == 'Present') ? 'present-badge' : 'absent-badge';
                                                
                                                echo '<tr>';
                                                echo '<td>' . htmlspecialchars($date ? date('M d, Y', strtotime($date)) : 'N/A') . '</td>';
                                                echo '<td>' . htmlspecialchars($date ? date('l', strtotime($date)) : 'N/A') . '</td>';
                                                echo '<td><span class="status-badge ' . htmlspecialchars($statusClass) . '">' . 
                                                     htmlspecialchars($status) . '</span></td>';
                                                echo '</tr>';
                                            }
                                        } else {
                                            echo '<tr><td colspan="3" class="text-center">No attendance records found</td></tr>';
                                        }
                                    }
                                    
                                    if ($result) {
                                        mysqli_free_result($result);
                                    }
                                } else {
                                    echo '<tr><td colspan="3" class="text-center text-danger">Error executing query: ' . htmlspecialchars(mysqli_error($conn)) . '</td></tr>';
                                }
                                mysqli_stmt_close($stmt);
                            } else {
                                echo '<tr><td colspan="3" class="text-center text-danger">Error preparing query: ' . htmlspecialchars(mysqli_error($conn)) . '</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Attendance Summary Section -->
        <div class="card mt-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="fas fa-chart-pie mr-2"></i>Attendance Summary
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="chart-container" style="position: relative; height: 250px;">
                            <canvas id="attendanceSummaryChart"></canvas>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="attendance-stats">
                            <h6 class="text-muted mb-3">Overall Attendance Summary</h6>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Total Days:</span>
                                <strong><?php echo $totalDays; ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2 text-success">
                                <span>Present:</span>
                                <strong><?php echo $presentDays; ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mb-2 text-danger">
                                <span>Absent:</span>
                                <strong><?php echo $absentDays; ?></strong>
                            </div>
                            <?php if($totalDays > 0): ?>
                            <div class="mt-4">
                                <div class="progress" style="height: 10px;">
                                    <div class="progress-bar bg-success" role="progressbar" 
                                         style="width: <?php echo ($presentDays/$totalDays)*100; ?>%" 
                                         aria-valuenow="<?php echo $presentDays; ?>" 
                                         aria-valuemin="0" 
                                         aria-valuemax="<?php echo $totalDays; ?>">
                                    </div>
                                </div>
                                <div class="text-center mt-2">
                                    <small class="text-muted">
                                        Attendance Rate: <?php echo round(($presentDays/$totalDays)*100, 1); ?>%
                                    </small>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <a href="logout.php" class="btn btn-danger logout-btn">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>

    <script>
        // No need for the monthly chart anymore as we're showing overall attendance

        // Initialize Attendance Summary Chart
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('attendanceSummaryChart');
            
            if (!ctx) {
                console.error('Attendance summary chart element not found!');
                return;
            }
            
            try {
                const presentDays = <?php echo $presentDays; ?>;
                const absentDays = <?php echo $absentDays; ?>;
                const totalDays = presentDays + absentDays;
                
                // Only show the chart if there's data
                if (totalDays > 0) {
                    const chart = new Chart(ctx, {
                        type: 'doughnut',
                        data: {
                            labels: ['Present', 'Absent'],
                            datasets: [{
                                data: [presentDays, absentDays],
                                backgroundColor: [
                                    'rgba(40, 167, 69, 0.9)',  // Green for Present
                                    'rgba(220, 53, 69, 0.9)'    // Red for Absent
                                ],
                                borderColor: [
                                    'rgba(40, 167, 69, 1)',
                                    'rgba(220, 53, 69, 1)'
                                ],
                                borderWidth: 1,
                                hoverOffset: 10
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '70%',
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: {
                                        padding: 15,
                                        usePointStyle: true,
                                        pointStyle: 'circle',
                                        font: {
                                            size: 12
                                        }
                                    }
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function(context) {
                                            const label = context.label || '';
                                            const value = context.raw || 0;
                                            const percentage = Math.round((value / totalDays) * 100);
                                            return `${label}: ${value} (${percentage}%)`;
                                        }
                                    }
                                }
                            },
                            animation: {
                                animateScale: true,
                                animateRotate: true
                            }
                        }
                    });
                    
                    
                } else {
                    ctx.parentElement.innerHTML = `
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle mr-2"></i>
                            No attendance data available.
                        </div>`;
                }
            } catch (error) {
                console.error('Error initializing attendance summary chart:', error);
                ctx.parentElement.innerHTML = `
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        Could not load attendance summary. Please try refreshing the page.
                    </div>`;
            }
        });
    </script>
</body>
</html>
