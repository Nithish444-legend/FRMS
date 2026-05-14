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
$monthlyStats = [];
$currentYear = date('Y');
$currentMonth = date('m');
$selectedYear = isset($_GET['year']) ? $_GET['year'] : $currentYear;

// Debugging - Check database connection
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Get list of all students
$studentSql = "SELECT student_id, name, enrollment_number, department FROM students ORDER BY name";
$studentResult = mysqli_query($conn, $studentSql);

if (!$studentResult) {
    die("Error fetching students: " . mysqli_error($conn));
}

while ($row = mysqli_fetch_assoc($studentResult)) {
    $students[] = $row;
}

// Get monthly attendance stats for all students
$monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 
              'July', 'August', 'September', 'October', 'November', 'December'];

foreach ($students as $student) {
    $monthlyStudentStats = [];
    
    foreach ($monthNames as $month => $monthName) {
        $sql = "SELECT 
                    COUNT(*) as total_days,
                    SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_days,
                    SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent_days,
                    COUNT(CASE WHEN status = 'Absent' THEN 1 END) as actual_absent_days
                  FROM attendance 
                  WHERE student_id = ? 
                  AND YEAR(attendance_date) = ? 
                  AND MONTH(attendance_date) = ?";
        
        $stmt = mysqli_prepare($conn, $sql);
        $monthNum = $month + 1;
        mysqli_stmt_bind_param($stmt, "isi", $student['student_id'], $currentYear, $monthNum);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $monthResult = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        
        $monthlyStudentStats[] = [
            'month_name' => $monthNames[$month],
            'total_days' => (int)$monthResult['total_days'],
            'present_days' => (int)$monthResult['present_days'],
            'absent_days' => (int)$monthResult['actual_absent_days'],
            'attendance_rate' => (int)$monthResult['total_days'] > 0 ? 
                                round(((int)$monthResult['present_days'] / (int)$monthResult['total_days']) * 100, 2) : 0
        ];
    }
    
    $monthlyStats[$student['student_id']] = [
        'student_id' => $student['student_id'],
        'name' => $student['name'],
        'enrollment_number' => $student['enrollment_number'],
        'monthly_stats' => $monthlyStudentStats
    ];
}

// Get absent details for all students
$absentDetails = [];
foreach ($monthlyStats as $studentId => $studentData) {
    // Get total absences and last absent date
    $absentStatsSql = "SELECT total_absences, absent_date 
                       FROM absent_students 
                       WHERE student_id = ?";
    
    $absentStatsStmt = mysqli_prepare($conn, $absentStatsSql);
    mysqli_stmt_bind_param($absentStatsStmt, "i", $studentId);
    mysqli_stmt_execute($absentStatsStmt);
    $absentStatsResult = mysqli_stmt_get_result($absentStatsStmt);
    $absentStats = mysqli_fetch_assoc($absentStatsResult);
    
    // Get all absent dates
    $absentDatesSql = "SELECT DISTINCT DATE(attendance_date) as absent_date 
                       FROM attendance 
                       WHERE student_id = ? 
                       AND status = 'Absent'
                       ORDER BY attendance_date DESC";
    
    $absentDatesStmt = mysqli_prepare($conn, $absentDatesSql);
    mysqli_stmt_bind_param($absentDatesStmt, "i", $studentId);
    mysqli_stmt_execute($absentDatesStmt);
    $absentDatesResult = mysqli_stmt_get_result($absentDatesStmt);
    
    $absentDates = [];
    while ($dateRow = mysqli_fetch_assoc($absentDatesResult)) {
        $absentDates[] = date('M d, Y', strtotime($dateRow['absent_date']));
    }
    
    $absentDetails[$studentId] = [
        'total_absences' => $absentStats['total_absences'] ?? 0,
        'absent_date' => $absentStats['absent_date'] ?? null,
        'absent_dates' => $absentDates
    ];
    
    mysqli_stmt_close($absentStatsStmt);
    mysqli_stmt_close($absentDatesStmt);
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Attendance Analysis</title>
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
        .stat-card {
            padding: 20px;
            border-radius: 5px;
            text-align: center;
        }
        .stat-card h5 {
            color: #6c757d;
            margin-bottom: 10px;
        }
        .stat-card h2 {
            margin: 0;
            font-size: 24px;
        }
        .chart-container {
            background-color: #fff;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .absent-details {
            display: flex;
            flex-direction: column;
            gap: 10px;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 5px;
        }
        .total-absences .badge {
            font-size: 0.9rem;
            padding: 8px 15px;
        }
        .last-absent .badge {
            font-size: 0.85rem;
            padding: 6px 12px;
        }
        .bg-primary-light {
            background-color: #4e73df;
        }
        .bg-success-light {
            background-color: #1cc88a;
        }
        .bg-warning-light {
            background-color: #f6c23e;
        }
        .bg-danger-light {
            background-color: #e74a3b;
        }
        .progress {
            height: 20px;
            margin-bottom: 10px;
        }
        .attendance-bar {
            display: flex;
            margin-bottom: 5px;
        }
        .attendance-bar .month {
            width: 100px;
            text-align: right;
            padding-right: 10px;
        }
        .attendance-bar .bar {
            flex-grow: 1;
            background-color: #e9ecef;
            border-radius: 3px;
            overflow: hidden;
        }
        .attendance-bar .bar .present {
            background-color: #1cc88a;
            height: 20px;
        }
        .absent-dates {
            max-height: 150px;
            overflow-y: auto;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            padding: 5px;
        }
        .absent-date {
            padding: 2px 5px;
            margin: 2px 0;
            background-color: #f8d7da;
            color: #721c24;
            border-radius: 3px;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Student Attendance Analysis</h1>
            <div>
                <span class="mr-3">Welcome, <?php echo htmlspecialchars($_SESSION["username"]); ?></span>
                <a href="student_list.php" class="btn btn-info mr-2"><i class="fas fa-users"></i> Student List</a>
                <a href="set_student_password.php" class="btn btn-warning mr-2"><i class="fas fa-key"></i> Student Passwords</a>
                <a href="view_attendance.php" class="btn btn-primary mr-2">View Attendance</a>
                <div class="mt-2 text-right">
                    <a href="logout.php" class="btn btn-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    <a href="student_login.php" class="btn btn-success ml-2"><i class="fas fa-user-graduate"></i> Student Login</a>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Student Attendance Analysis</span>
                    </div>
                    <div class="card-body">
                        <!-- Summary Statistics -->
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <div class="stat-card bg-success text-white">
                                    <h5>Total Students</h5>
                                    <h2><?php echo count($monthlyStats); ?></h2>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card bg-info text-white">
                                    <h5>Average Attendance</h5>
                                    <h2><?php 
                                        $totalRate = 0;
                                        foreach ($monthlyStats as $stats) {
                                            foreach ($stats['monthly_stats'] as $monthStats) {
                                                $totalRate += $monthStats['attendance_rate'];
                                            }
                                        }
                                        $avgRate = round($totalRate / (count($monthlyStats) * 12), 2);
                                        echo $avgRate . '%';
                                    ?></h2>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card bg-warning text-dark">
                                    <h5>Below 75%</h5>
                                    <h2><?php 
                                        $below75 = 0;
                                        foreach ($monthlyStats as $stats) {
                                            foreach ($stats['monthly_stats'] as $monthStats) {
                                                if ($monthStats['attendance_rate'] < 75) {
                                                    $below75++;
                                                }
                                            }
                                        }
                                        echo $below75 . ' instances';
                                    ?></h2>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card bg-danger text-white">
                                    <h5>Below 50%</h5>
                                    <h2><?php 
                                        $below50 = 0;
                                        foreach ($monthlyStats as $stats) {
                                            foreach ($stats['monthly_stats'] as $monthStats) {
                                                if ($monthStats['attendance_rate'] < 50) {
                                                    $below50++;
                                                }
                                            }
                                        }
                                        echo $below50 . ' instances';
                                    ?></h2>
                                </div>
                            </div>
                        </div>

                        <!-- Student Absent Days Table -->
                        <div class="table-responsive mt-4">
                            <table class="table table-striped table-bordered">
                                <thead class="bg-primary text-white">
                                    <tr>
                                        <th>Student Name</th>
                                        <th>Total Days</th>
                                        <th>Present Days</th>
                                        <th>Absent Days</th>
                                        <th>Absence Rate</th>
                                        <th>Status</th>
                                        <th>Absent Details</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    foreach ($monthlyStats as $studentId => $studentData) {
                                        $totalDays = 0;
                                        $presentDays = 0;
                                        $absentDays = 0;
                                        
                                        foreach ($studentData['monthly_stats'] as $monthStats) {
                                            $totalDays += $monthStats['total_days'];
                                            $presentDays += $monthStats['present_days'];
                                            $absentDays += $monthStats['absent_days'];
                                        }
                                        
                                        $absenceRate = $totalDays > 0 ? ($absentDays / $totalDays) * 100 : 0;
                                        
                                        $status = '';
                                        if ($absenceRate >= 50) {
                                            $status = '<span class="badge bg-danger">High Risk</span>';
                                        } elseif ($absenceRate >= 30) {
                                            $status = '<span class="badge bg-warning">Concerning</span>';
                                        } else {
                                            $status = '<span class="badge bg-success">Good</span>';
                                        }
                                        
                                        echo "<tr>";
                                        echo "<td>" . htmlspecialchars($studentData['name']) . "</td>";
                                        echo "<td>" . $totalDays . "</td>";
                                        echo "<td>" . $presentDays . "</td>";
                                        // Get all absent dates for display
                                        $absentDatesSql = "SELECT DISTINCT DATE(attendance_date) as absent_date 
                                                       FROM attendance 
                                                       WHERE student_id = ? 
                                                       AND status = 'Absent'
                                                       ORDER BY attendance_date DESC";
                                        
                                        $absentDatesStmt = mysqli_prepare($conn, $absentDatesSql);
                                        mysqli_stmt_bind_param($absentDatesStmt, "i", $studentId);
                                        mysqli_stmt_execute($absentDatesStmt);
                                        $absentDatesResult = mysqli_stmt_get_result($absentDatesStmt);
                                        
                                        $absentDates = [];
                                        while ($dateRow = mysqli_fetch_assoc($absentDatesResult)) {
                                            $absentDates[] = date('M d, Y', strtotime($dateRow['absent_date']));
                                        }
                                        
                                        mysqli_stmt_close($absentDatesStmt);
                                        
                                        // Display both count and dates
                                        echo "<div class='attendance-bar'>";
                                        echo "<div class='month'>" . $absentDays . " days</div>";
                                        if (!empty($absentDates)) {
                                            echo "<div class='bar'>";
                                            echo "<div class='absent-dates' style='max-height: 100px; overflow-y: auto; padding: 5px;'>";
                                            foreach ($absentDates as $date) {
                                                echo "<span class='absent-date' style='display: block; padding: 2px 5px; margin: 2px 0; background-color: #f8d7da; color: #721c24; border-radius: 3px;'>" . $date . "</span>";
                                            }
                                            echo "</div>";
                                            echo "</div>";
                                        }
                                        echo "</div>";
                                        echo "<td>" . number_format($absenceRate, 1) . "%</td>";
                                        echo "<td>" . $status . "</td>";
                                        echo "<td>";
                                        if ($absentDetails[$studentId]) {
                                            echo "<div class='absent-details'>";
                                            echo "<div class='total-absences'>";
                                            echo "<span class='badge bg-primary'>Total Absences: " . $absentDetails[$studentId]['total_absences'] . "</span>";
                                            echo "</div>";
                                            echo "<div class='last-absent'>";
                                            echo "<span class='badge bg-secondary'>Last Absent: " . date('M d, Y', strtotime($absentDetails[$studentId]['absent_date'])) . "</span>";
                                            echo "</div>";
                                            
                                            // Display all absent dates
                                            if (!empty($absentDetails[$studentId]['absent_dates'])) {
                                                echo "<div class='absent-dates'>";
                                                foreach ($absentDetails[$studentId]['absent_dates'] as $date) {
                                                    echo "<span class='absent-date'>" . $date . "</span>";
                                                }
                                                echo "</div>";
                                            }
                                            echo "</div>";
                                        }
                                        echo "</td>";
                                        echo "</tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Attendance Bar Chart -->
                        <div class="chart-container" style="position: relative; height:500px;">
                            <canvas id="attendanceBarChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    // Initialize data for JavaScript
    window.monthlyStats = <?php echo json_encode($monthlyStats); ?>;

    // Wait for DOM to be fully loaded
    document.addEventListener('DOMContentLoaded', function() {
        try {
            // Check if we have data to display
            if (!window.monthlyStats || Object.keys(window.monthlyStats).length === 0) {
                console.log('No data available to display');
                return;
            }

            // Initialize attendance bar chart
            const attendanceCanvas = document.getElementById('attendanceBarChart');
            if (!attendanceCanvas) {
                console.error('Attendance chart canvas not found');
                return;
            }

            const attendanceCtx = attendanceCanvas.getContext('2d');
            
            // Clear any existing chart
            if (window.attendanceChart) {
                window.attendanceChart.destroy();
            }

            // Prepare chart data
            const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 
                              'July', 'August', 'September', 'October', 'November', 'December'];
            
            const datasets = [];
            
            // Generate color palette
            const colors = [
                'rgba(75, 192, 192, 0.5)',
                'rgba(54, 162, 235, 0.5)',
                'rgba(153, 102, 255, 0.5)',
                'rgba(255, 99, 132, 0.5)',
                'rgba(255, 159, 64, 0.5)',
                'rgba(201, 203, 207, 0.5)',
                'rgba(255, 205, 86, 0.5)',
                'rgba(192, 192, 192, 0.5)',
                'rgba(128, 128, 128, 0.5)',
                'rgba(144, 238, 144, 0.5)'
            ];

            // Create dataset for each student
            let colorIndex = 0;
            Object.values(window.monthlyStats).forEach(student => {
                const studentData = {
                    label: student.name,
                    data: monthNames.map(month => student.monthly_stats[monthNames.indexOf(month) + 1]?.attendance_rate || 0),
                    backgroundColor: colors[colorIndex % colors.length],
                    borderColor: colors[colorIndex % colors.length].replace('0.5', '1'),
                    borderWidth: 1,
                    categoryPercentage: 0.8,
                    barPercentage: 0.9
                };
                datasets.push(studentData);
                colorIndex++;
            });

            // Create the attendance chart
            window.attendanceChart = new Chart(attendanceCtx, {
                type: 'bar',
                data: {
                    labels: monthNames,
                    datasets: datasets
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                boxWidth: 20,
                                padding: 10
                                }
                            },
                            legend: {
                                position: 'top',
                                labels: {
                                    boxWidth: 15,
                                    font: {
                                        size: 12
                                    }
                                }
                            },
                            tooltip: {
                                mode: 'index',
                                intersect: false,
                                callbacks: {
                                    label: function(tooltipItem, data) {
                                        const student = data.datasets[tooltipItem.datasetIndex];
                                        const monthIndex = tooltipItem.index;
                                        if (student) {
                                            const monthStats = student.monthly_stats[monthIndex + 1];
                                            const attendanceRate = monthStats?.attendance_rate || 0;
                                            const color = attendanceRate >= 75 ? 'success' : 
                                                         attendanceRate >= 50 ? 'warning' : 'danger';
                                            return `<span class="badge bg-${color}">${student.label}</span>: ${attendanceRate}%`;
                                        }
                                        return 'No data available';
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 100,
                                ticks: {
                                    stepSize: 10,
                                    callback: function(value) {
                                        return value + '%';
                                    }
                                },
                                grid: {
                                    display: true,
                                    drawBorder: true
                                }
                            },
                            x: {
                                grid: {
                                    display: false
                                }
                            }
                        },
                        interaction: {
                            intersect: false,
                            mode: 'index'
                        }
                    }
                });

                // Add hover effect to legend
                const legendContainer = document.querySelector('.chartjs-legend');
                if (legendContainer) {
                    legendContainer.addEventListener('mouseover', function(e) {
                        const element = e.target.closest('.chartjs-legend-item-box');
                        if (element) {
                            const datasetIndex = Array.from(legendContainer.children).indexOf(element.parentElement);
                            if (datasetIndex >= 0) {
                                attendanceChart.setDatasetAt(datasetIndex, {
                                    ...attendanceChart.data.datasets[datasetIndex],
                                    borderWidth: 3
                                });
                                attendanceChart.update();
                            }
                        }
                    });

                    legendContainer.addEventListener('mouseout', function(e) {
                        attendanceChart.update();
                    });
                }

            } catch (error) {
                console.error('Error initializing attendance chart:', error);
            }
        });
    </script>
</body>
</html>

<?php
// Close the database connection
mysqli_close($conn);
?>
