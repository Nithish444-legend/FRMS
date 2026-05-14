<?php
// Include config file for database connection
require_once "config.php";

// Function to get attendance data for the chart
function getAttendanceData($conn, $startDate, $endDate) {
    $data = array();
    
    // Initialize arrays for chart data
    $labels = array();
    $presentCounts = array();
    $absentCounts = array();
    $percentages = array();
    
    // Create a date range array
    $period = new DatePeriod(
        new DateTime($startDate),
        new DateInterval('P1D'),
        new DateTime($endDate . ' +1 day')
    );
    
    // Get total number of students for percentage calculation
    $totalStudentsSql = "SELECT COUNT(*) as total FROM students";
    $totalResult = mysqli_query($conn, $totalStudentsSql);
    $totalRow = mysqli_fetch_assoc($totalResult);
    $totalStudents = $totalRow['total'];
    
    // Iterate over each date in the range
    foreach ($period as $date) {
        $currentDate = $date->format('Y-m-d');
        $labels[] = $date->format('M d'); // Format as 'Jan 01'
        
        // Get present count for this date
        $presentSql = "SELECT COUNT(*) as count FROM attendance 
                      WHERE attendance_date = ? AND status = 'Present'";
        
        if ($presentStmt = mysqli_prepare($conn, $presentSql)) {
            mysqli_stmt_bind_param($presentStmt, "s", $currentDate);
            mysqli_stmt_execute($presentStmt);
            $presentResult = mysqli_stmt_get_result($presentStmt);
            $presentRow = mysqli_fetch_assoc($presentResult);
            $presentCount = $presentRow['count'];
            $presentCounts[] = $presentCount;
            mysqli_stmt_close($presentStmt);
        } else {
            $presentCounts[] = 0;
        }
        
        // Get absent count for this date
        $absentSql = "SELECT COUNT(*) as count FROM attendance 
                     WHERE attendance_date = ? AND status = 'Absent'";
        
        if ($absentStmt = mysqli_prepare($conn, $absentSql)) {
            mysqli_stmt_bind_param($absentStmt, "s", $currentDate);
            mysqli_stmt_execute($absentStmt);
            $absentResult = mysqli_stmt_get_result($absentStmt);
            $absentRow = mysqli_fetch_assoc($absentResult);
            $absentCount = $absentRow['count'];
            $absentCounts[] = $absentCount;
            mysqli_stmt_close($absentStmt);
        } else {
            $absentCounts[] = 0;
        }
        
        // Calculate attendance percentage
        $totalAttendance = $presentCount + $absentCount;
        if ($totalAttendance > 0 && $totalStudents > 0) {
            $percentage = round(($presentCount / $totalStudents) * 100, 1);
        } else {
            $percentage = 0;
        }
        $percentages[] = $percentage;
    }
    
    // Return the data as an array
    return array(
        'labels' => $labels,
        'presentCounts' => $presentCounts,
        'absentCounts' => $absentCounts,
        'percentages' => $percentages
    );
}

// Function to get student-wise attendance statistics
function getStudentAttendanceStats($conn, $startDate, $endDate) {
    $students = array();
    
    // Get the list of students
    $studentsSql = "SELECT student_id, name, enrollment_number FROM students ORDER BY name";
    $studentsResult = mysqli_query($conn, $studentsSql);
    
    if (!$studentsResult) {
        return array();
    }
    
    // Calculate total days in the period
    $start = new DateTime($startDate);
    $end = new DateTime($endDate);
    $interval = $start->diff($end);
    $totalDays = $interval->days + 1; // Include both start and end date
    
    // For each student, get their present/absent records
    while ($student = mysqli_fetch_assoc($studentsResult)) {
        $studentId = $student['student_id'];
        
        // Get present count
        $presentSql = "SELECT COUNT(*) as count FROM attendance 
                      WHERE student_id = ? AND attendance_date BETWEEN ? AND ? AND status = 'Present'";
        
        if ($presentStmt = mysqli_prepare($conn, $presentSql)) {
            mysqli_stmt_bind_param($presentStmt, "iss", $studentId, $startDate, $endDate);
            mysqli_stmt_execute($presentStmt);
            $presentResult = mysqli_stmt_get_result($presentStmt);
            $presentRow = mysqli_fetch_assoc($presentResult);
            $presentDays = $presentRow['count'];
            mysqli_stmt_close($presentStmt);
        } else {
            $presentDays = 0;
        }
        
        // Get absent count
        $absentSql = "SELECT COUNT(*) as count FROM attendance 
                     WHERE student_id = ? AND attendance_date BETWEEN ? AND ? AND status = 'Absent'";
        
        if ($absentStmt = mysqli_prepare($conn, $absentSql)) {
            mysqli_stmt_bind_param($absentStmt, "iss", $studentId, $startDate, $endDate);
            mysqli_stmt_execute($absentStmt);
            $absentResult = mysqli_stmt_get_result($absentStmt);
            $absentRow = mysqli_fetch_assoc($absentResult);
            $absentDays = $absentRow['count'];
            mysqli_stmt_close($absentStmt);
        } else {
            $absentDays = 0;
        }
        
        // Calculate attendance percentage
        $recordedDays = $presentDays + $absentDays;
        $percentage = ($totalDays > 0 && $recordedDays > 0) ? round(($presentDays / $recordedDays) * 100, 1) : 0;
        
        // Add student record to the array
        $students[] = array(
            'id' => $studentId,
            'name' => $student['name'],
            'enrollment' => $student['enrollment_number'],
            'present' => $presentDays,
            'absent' => $absentDays,
            'percentage' => $percentage
        );
    }
    
    return $students;
}

// Get date range from GET parameters or use default (last 30 days)
$endDate = date('Y-m-d'); // Today
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : $endDate;

// Get data for charts
$chartData = getAttendanceData($conn, $startDate, $endDate);
$studentStats = getStudentAttendanceStats($conn, $startDate, $endDate);

// Calculate overall statistics
$totalDays = count($chartData['labels']);
$totalPresent = array_sum($chartData['presentCounts']);
$totalAbsent = array_sum($chartData['absentCounts']);
$avgAttendance = ($totalDays > 0) ? round(array_sum($chartData['percentages']) / $totalDays, 1) : 0;

// Close the database connection
mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Analytics Dashboard</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        .dashboard-header {
            background-color: #343a40;
            color: white;
            padding: 15px 0;
            margin-bottom: 30px;
        }
        .card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            border: none;
        }
        .stat-card {
            text-align: center;
            padding: 20px;
        }
        .stat-card h3 {
            font-size: 1.2rem;
            color: #6c757d;
        }
        .stat-card .stat-value {
            font-size: 2.5rem;
            font-weight: bold;
            margin: 10px 0;
        }
        .chart-container {
            position: relative;
            height: 350px;
            padding: 20px;
        }
        .present {
            color: #28a745;
        }
        .absent {
            color: #dc3545;
        }
        .percentage {
            color: #007bff;
        }
        .date-range {
            padding: 20px;
            background-color: white;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .student-list {
            max-height: 500px;
            overflow-y: auto;
        }
        .progress {
            height: 20px;
        }
    </style>
</head>
<body>
    <div class="dashboard-header">
        <div class="container">
            <h1 class="h3">Attendance Analytics Dashboard</h1>
            <p class="lead">Comprehensive insights into student attendance patterns</p>
        </div>
    </div>
    
    <div class="container">
        <!-- Date Range Selector -->
        <div class="date-range card">
            <form action="" method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="start_date" class="form-label">Start Date</label>
                    <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $startDate; ?>">
                </div>
                <div class="col-md-4">
                    <label for="end_date" class="form-label">End Date</label>
                    <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $endDate; ?>">
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100">Apply Filter</button>
                </div>
            </form>
        </div>
        
        <!-- Summary Stats -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card stat-card">
                    <h3>Total Days</h3>
                    <div class="stat-value"><?php echo $totalDays; ?></div>
                    <p>In selected period</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card">
                    <h3>Present</h3>
                    <div class="stat-value present"><?php echo $totalPresent; ?></div>
                    <p>Student-days present</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card">
                    <h3>Absent</h3>
                    <div class="stat-value absent"><?php echo $totalAbsent; ?></div>
                    <p>Student-days absent</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card">
                    <h3>Avg. Attendance</h3>
                    <div class="stat-value percentage"><?php echo $avgAttendance; ?>%</div>
                    <p>Overall attendance rate</p>
                </div>
            </div>
        </div>
        
        <!-- Charts -->
        <div class="row mb-4">
            <div class="col-md-8">
                <div class="card chart-container">
                    <h5 class="card-title">Daily Attendance Trend</h5>
                    <canvas id="attendanceChart"></canvas>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card chart-container">
                    <h5 class="card-title">Present vs Absent</h5>
                    <canvas id="pieChart"></canvas>
                </div>
            </div>
        </div>
        
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card chart-container">
                    <h5 class="card-title">Daily Attendance Percentage</h5>
                    <canvas id="percentageChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Student-wise Statistics -->
        <div class="card mb-4">
            <div class="card-header">
                <h5>Student-wise Attendance Analysis</h5>
            </div>
            <div class="card-body student-list">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Student Name</th>
                            <th>Enrollment</th>
                            <th>Present</th>
                            <th>Absent</th>
                            <th>Attendance %</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($studentStats as $student): ?>
                        <tr>
                            <td><?php echo $student['name']; ?></td>
                            <td><?php echo $student['enrollment']; ?></td>
                            <td class="present"><?php echo $student['present']; ?></td>
                            <td class="absent"><?php echo $student['absent']; ?></td>
                            <td>
                                <div class="progress">
                                    <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $student['percentage']; ?>%" 
                                         aria-valuenow="<?php echo $student['percentage']; ?>" aria-valuemin="0" aria-valuemax="100">
                                        <?php echo $student['percentage']; ?>%
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if ($student['percentage'] >= 75): ?>
                                    <span class="badge bg-success">Good</span>
                                <?php elseif ($student['percentage'] >= 50): ?>
                                    <span class="badge bg-warning">Average</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Poor</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Chart data from PHP
        const labels = <?php echo json_encode($chartData['labels']); ?>;
        const presentData = <?php echo json_encode($chartData['presentCounts']); ?>;
        const absentData = <?php echo json_encode($chartData['absentCounts']); ?>;
        const percentageData = <?php echo json_encode($chartData['percentages']); ?>;
        
        // Bar chart for daily attendance
        const attendanceCtx = document.getElementById('attendanceChart').getContext('2d');
        const attendanceChart = new Chart(attendanceCtx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Present',
                        data: presentData,
                        backgroundColor: 'rgba(40, 167, 69, 0.7)',
                        borderColor: 'rgba(40, 167, 69, 1)',
                        borderWidth: 1
                    },
                    {
                        label: 'Absent',
                        data: absentData,
                        backgroundColor: 'rgba(220, 53, 69, 0.7)',
                        borderColor: 'rgba(220, 53, 69, 1)',
                        borderWidth: 1
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Number of Students'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Date'
                        }
                    }
                }
            }
        });
        
        // Pie chart for overall present vs absent
        const pieCtx = document.getElementById('pieChart').getContext('2d');
        const pieChart = new Chart(pieCtx, {
            type: 'pie',
            data: {
                labels: ['Present', 'Absent'],
                datasets: [{
                    data: [<?php echo $totalPresent; ?>, <?php echo $totalAbsent; ?>],
                    backgroundColor: [
                        'rgba(40, 167, 69, 0.7)',
                        'rgba(220, 53, 69, 0.7)'
                    ],
                    borderColor: [
                        'rgba(40, 167, 69, 1)',
                        'rgba(220, 53, 69, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
        
        // Line chart for attendance percentage
        const percentageCtx = document.getElementById('percentageChart').getContext('2d');
        const percentageChart = new Chart(percentageCtx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Attendance Percentage',
                    data: percentageData,
                    fill: false,
                    backgroundColor: 'rgba(0, 123, 255, 0.7)',
                    borderColor: 'rgba(0, 123, 255, 1)',
                    tension: 0.1,
                    pointBackgroundColor: 'rgba(0, 123, 255, 1)',
                    pointRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        title: {
                            display: true,
                            text: 'Attendance Percentage (%)'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Date'
                        }
                    }
                },
                plugins: {
                    annotation: {
                        annotations: {
                            line1: {
                                type: 'line',
                                yMin: 75,
                                yMax: 75,
                                borderColor: 'rgba(40, 167, 69, 0.5)',
                                borderWidth: 2,
                                borderDash: [5, 5],
                                label: {
                                    content: 'Required (75%)',
                                    enabled: true
                                }
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>
