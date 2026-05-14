<?php
// Include config file for database connection
require_once "config.php";

// Function to get detailed attendance data for bar charts
function getDetailedAttendanceData($conn, $startDate, $endDate) {
    $data = array();
    
    // Get all students
    $studentsSql = "SELECT student_id, name, enrollment_number FROM students ORDER BY name";
    $studentsResult = mysqli_query($conn, $studentsSql);
    
    if (!$studentsResult) {
        return array();
    }
    
    // Get all dates in the range
    $period = new DatePeriod(
        new DateTime($startDate),
        new DateInterval('P1D'),
        new DateTime($endDate . ' +1 day')
    );
    
    $dates = array();
    foreach ($period as $date) {
        $dates[] = $date->format('Y-m-d');
    }
    
    // Initialize data arrays
    $studentNames = array();
    $enrollments = array();
    $presentDays = array();
    $absentDays = array();
    $attendanceByWeekday = array(
        'Monday' => array('present' => 0, 'absent' => 0),
        'Tuesday' => array('present' => 0, 'absent' => 0),
        'Wednesday' => array('present' => 0, 'absent' => 0),
        'Thursday' => array('present' => 0, 'absent' => 0),
        'Friday' => array('present' => 0, 'absent' => 0),
        'Saturday' => array('present' => 0, 'absent' => 0),
        'Sunday' => array('present' => 0, 'absent' => 0)
    );
    $attendanceByHour = array();
    
    // Initialize attendance by hour (8 AM to 6 PM)
    for ($i = 8; $i <= 18; $i++) {
        $hour = sprintf("%02d:00", $i);
        $attendanceByHour[$hour] = 0;
    }
    
    // Process each student
    while ($student = mysqli_fetch_assoc($studentsResult)) {
        $studentId = $student['student_id'];
        $studentNames[] = $student['name'];
        $enrollments[] = $student['enrollment_number'];
        
        // Get attendance records for this student in the date range
        $attendanceSql = "SELECT attendance_date, attendance_time, status, 
                          DAYNAME(attendance_date) as day_name,
                          HOUR(attendance_time) as hour
                          FROM attendance 
                          WHERE student_id = ? AND attendance_date BETWEEN ? AND ?";
        
        $presentCount = 0;
        $absentCount = 0;
        
        if ($stmt = mysqli_prepare($conn, $attendanceSql)) {
            mysqli_stmt_bind_param($stmt, "iss", $studentId, $startDate, $endDate);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            // Initialize present and absent counts for the date range
        $totalDays = count($dates);
        $presentCount = 0;
        $absentCount = 0;
        
        // First, get all attendance records for this student
        $attendanceRecords = array();
        while ($attendance = mysqli_fetch_assoc($result)) {
            $attendanceDate = $attendance['attendance_date'];
            $attendanceRecords[$attendanceDate] = array(
                'status' => $attendance['status'],
                'attendance_time' => $attendance['attendance_time']
            );
        }
        
        // Process each day in the date range
        foreach ($dates as $date) {
            $dayName = date('l', strtotime($date));
            
            if (isset($attendanceRecords[$date])) {
                $status = $attendanceRecords[$date]['status'];
                if ($status == 'Present') {
                    $presentCount++;
                    $attendanceByWeekday[$dayName]['present']++;
                    
                    // Update hourly attendance for present students
                    if (isset($attendanceRecords[$date]['attendance_time'])) {
                        $hour = date('H', strtotime($attendanceRecords[$date]['attendance_time']));
                        $hourKey = sprintf("%02d:00", $hour);
                        if (isset($attendanceByHour[$hourKey])) {
                            $attendanceByHour[$hourKey]++;
                        }
                    }
                } else {
                    $absentCount++;
                    $attendanceByWeekday[$dayName]['absent']++;
                }
            } else {
                // If no record exists for this date, count as absent
                $absentCount++;
                $attendanceByWeekday[$dayName]['absent']++;
            }
        }
            
            mysqli_stmt_close($stmt);
        }
        
        $presentDays[] = $presentCount;
        $absentDays[] = $absentCount;
    }
    
    // Calculate consecutive present days and patterns
    $maxConsecutive = getConsecutiveAttendanceStreak($conn, $startDate, $endDate);
    
    // Return all the collected data
    return array(
        'studentNames' => $studentNames,
        'enrollments' => $enrollments,
        'presentDays' => $presentDays,
        'absentDays' => $absentDays,
        'attendanceByWeekday' => $attendanceByWeekday,
        'attendanceByHour' => $attendanceByHour,
        'dates' => $dates,
        'maxConsecutive' => $maxConsecutive
    );
}

// Get consecutive attendance streaks
function getConsecutiveAttendanceStreak($conn, $startDate, $endDate) {
    $streakData = array();
    
    // Get all students
    $studentsSql = "SELECT student_id, name FROM students";
    $studentsResult = mysqli_query($conn, $studentsSql);
    
    if (!$studentsResult) {
        return array();
    }
    
    while ($student = mysqli_fetch_assoc($studentsResult)) {
        $studentId = $student['student_id'];
        $studentName = $student['name'];
        
        // Get all dates in the range
        $period = new DatePeriod(
            new DateTime($startDate),
            new DateInterval('P1D'),
            new DateTime($endDate . ' +1 day')
        );
        
        $attendanceDates = array();
        $maxStreak = 0;
        $currentStreak = 0;
        
        // Get attendance records for this student
        $sql = "SELECT attendance_date, status 
               FROM attendance 
               WHERE student_id = ? AND attendance_date BETWEEN ? AND ? 
               ORDER BY attendance_date";
        
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "iss", $studentId, $startDate, $endDate);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            // Create an array of dates where student was present
            $presentDates = array();
            while ($row = mysqli_fetch_assoc($result)) {
                if ($row['status'] == 'Present') {
                    $presentDates[] = $row['attendance_date'];
                }
            }
            
            // Calculate consecutive days
            $currentStreak = 0;
            foreach ($period as $date) {
                $dateStr = $date->format('Y-m-d');
                
                if (in_array($dateStr, $presentDates)) {
                    $currentStreak++;
                    $maxStreak = max($maxStreak, $currentStreak);
                } else {
                    $currentStreak = 0;
                }
            }
            
            mysqli_stmt_close($stmt);
        }
        
        $streakData[] = array(
            'name' => $studentName,
            'maxStreak' => $maxStreak
        );
    }
    
    // Sort by max streak
    usort($streakData, function($a, $b) {
        return $b['maxStreak'] - $a['maxStreak'];
    });
    
    return array_slice($streakData, 0, 5); // Return top 5
}

// Get date range parameters
$endDate = date('Y-m-d'); // Today
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : $endDate;

// Calculate days in the period
$start = new DateTime($startDate);
$end = new DateTime($endDate);
$interval = $start->diff($end);
$totalDays = $interval->days + 1;

// Initialize variables
$attendanceData = [
    'studentNames' => [],
    'presentDays' => [],
    'absentDays' => [],
    'attendanceByWeekday' => [
        'Monday' => ['present' => 0, 'absent' => 0],
        'Tuesday' => ['present' => 0, 'absent' => 0],
        'Wednesday' => ['present' => 0, 'absent' => 0],
        'Thursday' => ['present' => 0, 'absent' => 0],
        'Friday' => ['present' => 0, 'absent' => 0],
        'Saturday' => ['present' => 0, 'absent' => 0],
        'Sunday' => ['present' => 0, 'absent' => 0]
    ],
    'maxConsecutive' => []
];

// Get detailed attendance data with error handling
try {
    $attendanceData = getDetailedAttendanceData($conn, $startDate, $endDate);
    if (!is_array($attendanceData)) {
        throw new Exception('Failed to retrieve attendance data');
    }
} catch (Exception $e) {
    error_log('Error getting attendance data: ' . $e->getMessage());
    $attendanceData = $attendanceData; // Use initialized empty data
}

// Calculate overall statistics with null checks
$totalPresent = !empty($attendanceData['presentDays']) ? array_sum($attendanceData['presentDays']) : 0;
$totalAbsent = !empty($attendanceData['absentDays']) ? array_sum($attendanceData['absentDays']) : 0;
$totalRecords = $totalPresent + $totalAbsent;

// Prepare data for weekday analysis
$weekdayLabels = array_keys($attendanceData['attendanceByWeekday']);
$weekdayPresent = array();
$weekdayAbsent = array();
$weekdayPercentage = array();

foreach ($attendanceData['attendanceByWeekday'] as $day => $counts) {
    $weekdayPresent[] = $counts['present'];
    $weekdayAbsent[] = $counts['absent'];
    $total = $counts['present'] + $counts['absent'];
    $weekdayPercentage[] = $total > 0 ? round(($counts['present'] / $total) * 100, 1) : 0;
}

// Prepare hourly attendance data
$hourlyLabels = array_keys($attendanceData['attendanceByHour']);
$hourlyAttendance = array_values($attendanceData['attendanceByHour']);

// Close the database connection
mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Bar Analysis</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f7f9fc;
        }
        .header {
            background-color: #3a57af;
            color: white;
            padding: 20px 0;
            margin-bottom: 30px;
        }
        .card {
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 25px;
            border: none;
        }
        .chart-card {
            height: 400px;
            padding: 20px;
        }
        .card-header {
            background-color: #f8f9fa;
            border-bottom: 1px solid #eaecef;
            font-weight: bold;
        }
        .stat-value {
            font-size: 2rem;
            font-weight: bold;
        }
        .present-color {
            color: #28a745;
        }
        .absent-color {
            color: #dc3545;
        }
        .legend-item {
            display: inline-block;
            margin-right: 20px;
        }
        .legend-color {
            display: inline-block;
            width: 15px;
            height: 15px;
            margin-right: 5px;
            border-radius: 3px;
        }
        .date-filter {
            background-color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .top-performers {
            list-style-type: none;
            padding-left: 0;
        }
        .top-performers li {
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .top-performers li:last-child {
            border-bottom: none;
        }
        .streak-badge {
            background-color: #6f42c1;
            color: white;
            padding: 3px 10px;
            border-radius: 50px;
            font-weight: bold;
            float: right;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1>Attendance Bar Analysis</h1>
                <a href="index.php" class="btn btn-secondary"><i class="fas fa-home"></i> Home</a>
            </div>
            <p class="lead">Detailed bar chart analytics of student attendance patterns</p>
        </div>
    </div>
    
    <div class="container">
        <!-- Date range filter -->
        <div class="card date-filter">
            <form action="" method="GET" class="row g-3">
                <div class="col-md-4">
                    <label for="start_date" class="form-label">Start Date</label>
                    <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $startDate; ?>">
                </div>
                <div class="col-md-4">
                    <label for="end_date" class="form-label">End Date</label>
                    <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $endDate; ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">&nbsp;</label>
                    <button type="submit" class="btn btn-primary w-100">Update Analysis</button>
                </div>
            </form>
        </div>
        
        <!-- Overview Statistics -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card text-center p-4">
                    <h3>Period</h3>
                    <div class="stat-value"><?php echo $totalDays; ?> days</div>
                    <p class="text-muted"><?php echo $startDate; ?> to <?php echo $endDate; ?></p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center p-4">
                    <h3>Present</h3>
                    <div class="stat-value present-color"><?php echo $totalPresent; ?></div>
                    <p class="text-muted"><?php echo ($totalRecords > 0) ? round(($totalPresent / $totalRecords) * 100, 1) . '%' : '0%'; ?> of total records</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center p-4">
                    <h3>Absent</h3>
                    <div class="stat-value absent-color"><?php echo $totalAbsent; ?></div>
                    <p class="text-muted"><?php echo ($totalRecords > 0) ? round(($totalAbsent / $totalRecords) * 100, 1) . '%' : '0%'; ?> of total records</p>
                </div>
            </div>
        </div>
        
        <!-- Student-wise Attendance Bar Chart -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card chart-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Student-wise Attendance</span>
                        <div class="legend">
                            <div class="legend-item">
                                <span class="legend-color" style="background-color: rgba(40, 167, 69, 0.7);"></span> Present
                            </div>
                            <div class="legend-item">
                                <span class="legend-color" style="background-color: rgba(220, 53, 69, 0.7);"></span> Absent
                            </div>
                        </div>
                    </div>
                    <div class="card-body" style="position: relative; height: 400px;">
                        <canvas id="studentAttendanceChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row mb-4">
            <!-- Weekday Analysis Bar Chart -->
            <div class="col-md-8">
                <div class="card chart-card">
                    <div class="card-header">
                        <span>Attendance by Day of Week</span>
                    </div>
                    <div class="card-body" style="position: relative; height: 350px;">
                        <canvas id="weekdayChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Top Attendance Streaks -->
            <div class="col-md-4">
                <div class="card chart-card">
                    <div class="card-header">
                        <span>Top Attendance Streaks</span>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Students with longest consecutive attendance:</p>
                        <ul class="top-performers">
                            <?php foreach ($attendanceData['maxConsecutive'] as $streak): ?>
                                <li>
                                    <?php echo $streak['name']; ?>
                                    <span class="streak-badge"><?php echo $streak['maxStreak']; ?> days</span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        

    </div>
    
    <!-- Bootstrap and Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <script>
        // Debug: Check if Chart.js is loaded
        console.log('Chart.js loaded:', typeof Chart !== 'undefined');
        
        // Chart data from PHP with null checks and default values
        const studentNames = <?php echo !empty($attendanceData['studentNames']) ? json_encode($attendanceData['studentNames']) : '[]'; ?>;
        const presentDays = <?php echo !empty($attendanceData['presentDays']) ? json_encode($attendanceData['presentDays']) : '[]'; ?>;
        const absentDays = <?php echo !empty($attendanceData['absentDays']) ? json_encode($attendanceData['absentDays']) : '[]'; ?>;
        
        // Debug: Log student data
        console.log('Student Data:', {
            names: studentNames,
            present: presentDays,
            absent: absentDays
        });
        
        // Ensure weekday data is properly initialized
        const weekdayData = {
            labels: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
            present: [0, 0, 0, 0, 0, 0, 0],
            absent: [0, 0, 0, 0, 0, 0, 0]
        };
        
        // Initialize weekday data from PHP
        try {
            <?php
            // Ensure these variables are arrays
            $weekdayPresent = isset($weekdayPresent) && is_array($weekdayPresent) ? $weekdayPresent : array_fill(0, 7, 0);
            $weekdayAbsent = isset($weekdayAbsent) && is_array($weekdayAbsent) ? $weekdayAbsent : array_fill(0, 7, 0);
            ?>
            
            const phpPresent = <?php echo json_encode($weekdayPresent); ?>;
            const phpAbsent = <?php echo json_encode($weekdayAbsent); ?>;
            
            // Debug: Log weekday data
            console.log('Weekday Data (PHP):', {
                present: phpPresent,
                absent: phpAbsent
            });
            
            // Map the data to our weekday structure
            weekdayData.present = phpPresent;
            weekdayData.absent = phpAbsent;
            
        } catch (error) {
            console.error('Error initializing weekday data:', error);
        }
        
        // Function to safely calculate date range
        function calculateDateRange(startDate, endDate) {
            try {
                const date1 = new Date(startDate);
                const date2 = new Date(endDate);
                if (!isNaN(date1.getTime()) && !isNaN(date2.getTime())) {
                    const diffTime = Math.abs(date2 - date1);
                    return Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1; // +1 to include both start and end dates
                }
            } catch (e) {
                console.error('Error calculating date range:', e);
            }
            return 1; // Default to 1 day if there's an error
        }

        const totalDaysInRange = calculateDateRange('<?php echo $startDate; ?>', '<?php echo $endDate; ?>');
        
        // Initialize Student Attendance Chart
        function initStudentChart() {
            const ctx = document.getElementById('studentAttendanceChart');
            if (!ctx) {
                console.error('Student attendance chart canvas element not found');
                return;
            }
            
            // Ensure we have data to display
            if (!studentNames.length) {
                console.warn('No student data available for chart');
                ctx.parentElement.innerHTML = '<div class="alert alert-warning">No student attendance data available for the selected date range.</div>';
                return;
            }
            
            try {
                new Chart(ctx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: studentNames,
                        datasets: [
                            {
                                label: 'Present Days',
                                data: presentDays,
                                backgroundColor: 'rgba(40, 167, 69, 0.7)',
                                borderColor: 'rgba(40, 167, 69, 1)',
                                borderWidth: 1,
                                stack: 'Stack 0'
                            },
                            {
                                label: 'Absent Days',
                                data: absentDays,
                                backgroundColor: 'rgba(220, 53, 69, 0.7)',
                                borderColor: 'rgba(220, 53, 69, 1)',
                                borderWidth: 1,
                                stack: 'Stack 0'
                            },
                            {
                                label: 'Not Recorded',
                                data: presentDays.map((present, index) => {
                                    const absent = absentDays[index] || 0;
                                    return Math.max(0, totalDaysInRange - present - absent);
                                }),
                                backgroundColor: 'rgba(108, 117, 125, 0.5)',
                                borderColor: 'rgba(108, 117, 125, 1)',
                                borderWidth: 1,
                                stack: 'Stack 0'
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: {
                                stacked: true,
                                title: {
                                    display: true,
                                    text: 'Students',
                                    font: {
                                        weight: 'bold'
                                    }
                                },
                                ticks: {
                                    autoSkip: false,
                                    maxRotation: 45,
                                    minRotation: 45
                                }
                            },
                            y: {
                                stacked: true,
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: 'Number of Days',
                                    font: {
                                        weight: 'bold'
                                    }
                                },
                                ticks: {
                                    stepSize: 1,
                                    precision: 0
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                position: 'top',
                                labels: {
                                    font: {
                                        size: 12
                                    }
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        let label = context.dataset.label || '';
                                        if (label) {
                                            label += ': ';
                                        }
                                        label += context.raw + ' days';
                                        return label;
                                    }
                                }
                            }
                        }
                    }
                });
                console.log('Student chart initialized successfully');
            } catch (error) {
                console.error('Error initializing student chart:', error);
                if (ctx && ctx.parentElement) {
                    ctx.parentElement.innerHTML = '<div class="alert alert-danger">Error loading student attendance chart. Please check console for details.</div>';
                }
            }
        }
        
        // Initialize Weekday Chart
        function initWeekdayChart() {
            const ctx = document.getElementById('weekdayChart');
            if (!ctx) {
                console.error('Weekday chart canvas element not found');
                return;
            }
            
            try {
                new Chart(ctx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: weekdayData.labels,
                        datasets: [
                            {
                                label: 'Present',
                                data: weekdayData.present,
                                backgroundColor: 'rgba(40, 167, 69, 0.7)',
                                borderColor: 'rgba(40, 167, 69, 1)',
                                borderWidth: 1
                            },
                            {
                                label: 'Absent',
                                data: weekdayData.absent,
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
                            x: {
                                title: {
                                    display: true,
                                    text: 'Day of Week',
                                    font: {
                                        weight: 'bold'
                                    }
                                },
                                ticks: {
                                    font: {
                                        size: 12
                                    }
                                }
                            },
                            y: {
                                beginAtZero: true,
                                title: {
                                    display: true,
                                    text: 'Number of Students',
                                    font: {
                                        weight: 'bold'
                                    }
                                },
                                ticks: {
                                    stepSize: 1,
                                    precision: 0
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                position: 'top',
                                labels: {
                                    font: {
                                        size: 12
                                    }
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        let label = context.dataset.label || '';
                                        if (label) {
                                            label += ': ';
                                        }
                                        label += context.raw + ' students';
                                        return label;
                                    }
                                }
                            }
                        }
                    }
                });
                console.log('Weekday chart initialized successfully');
            } catch (error) {
                console.error('Error initializing weekday chart:', error);
                if (ctx && ctx.parentElement) {
                    ctx.parentElement.innerHTML = '<div class="alert alert-danger">Error loading weekday attendance chart. Please check console for details.</div>';
                }
            }
        }
        
        // Initialize charts when the page loads
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM fully loaded, initializing charts...');
            
            // Initialize charts
            initStudentChart();
            initWeekdayChart();
            
            // Make sure the navigation buttons work
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    e.preventDefault();
                    const target = this.getAttribute('href');
                    if (target && target !== '#') {
                        window.location.href = target;
                    }
                });
            });
        });
    </script>
</body>
</html>
