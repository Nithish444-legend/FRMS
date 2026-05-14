<?php
// Include database connection
include 'db_connect.php';

// Start session for authentication
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get current date in YYYY-MM-DD format
$today = date('Y-m-d');
$selected_date = isset($_GET['date']) ? $_GET['date'] : $today;

// Function to get attendance status for a student on a date
function getAttendanceStatus($conn, $student_id, $date) {
    $sql = "SELECT status FROM attendance WHERE student_id = ? AND date = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('is', $student_id, $date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['status'];
    } else {
        return 'absent';
    }
}

// Get all students from database
$student_sql = "SELECT id, name, roll_number FROM students ORDER BY roll_number ASC";
$student_result = $conn->query($student_sql);
$students = [];
while ($row = $student_result->fetch_assoc()) {
    $students[] = $row;
}

// Get attendance summary for selected date
$total_students = count($students);
$present_count = 0;
$absent_count = 0;

foreach ($students as $student) {
    $status = getAttendanceStatus($conn, $student['id'], $selected_date);
    if ($status == 'present') {
        $present_count++;
    } else {
        $absent_count++;
    }
}

// Calculate previous and next dates
$prev_date = date('Y-m-d', strtotime($selected_date . ' -1 day'));
$next_date = date('Y-m-d', strtotime($selected_date . ' +1 day'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Dashboard</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.1/css/all.min.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .dashboard-container {
            max-width: 1200px;
            margin: 30px auto;
        }
        .status-present {
            background-color: #d4edda;
            color: #155724;
        }
        .status-absent {
            background-color: #f8d7da;
            color: #721c24;
        }
        .card {
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        .date-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .summary-box {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        .present-box {
            background-color: #d4edda;
            color: #155724;
        }
        .absent-box {
            background-color: #f8d7da;
            color: #721c24;
        }
        .total-box {
            background-color: #e2e3e5;
            color: #383d41;
        }
    </style>
</head>
<body>
    <div class="container dashboard-container">
        <h1 class="text-center mb-4">Face Recognition Attendance System</h1>
        
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Attendance Dashboard</h5>
            </div>
            
            <div class="card-body">
                <!-- Date Navigation -->
                <div class="date-nav">
                    <a href="?date=<?php echo $prev_date; ?>" class="btn btn-outline-primary"><i class="fas fa-chevron-left"></i> Previous Day</a>
                    <form class="form-inline">
                        <div class="form-group mx-sm-3">
                            <label for="date" class="mr-2">Select Date:</label>
                            <input type="date" class="form-control" id="date" name="date" value="<?php echo $selected_date; ?>" onchange="this.form.submit()">
                        </div>
                    </form>
                    <a href="?date=<?php echo $next_date; ?>" class="btn btn-outline-primary">Next Day <i class="fas fa-chevron-right"></i></a>
                </div>
                
                <!-- Attendance Summary -->
                <div class="row">
                    <div class="col-md-4">
                        <div class="summary-box total-box">
                            <h4><?php echo $total_students; ?></h4>
                            <p class="mb-0">Total Students</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="summary-box present-box">
                            <h4><?php echo $present_count; ?></h4>
                            <p class="mb-0">Present</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="summary-box absent-box">
                            <h4><?php echo $absent_count; ?></h4>
                            <p class="mb-0">Absent</p>
                        </div>
                    </div>
                </div>
                
                <!-- Attendance Table -->
                <div class="table-responsive mt-4">
                    <table class="table table-hover">
                        <thead class="thead-light">
                            <tr>
                                <th>Roll Number</th>
                                <th>Student Name</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                                <?php $status = getAttendanceStatus($conn, $student['id'], $selected_date); ?>
                                <tr>
                                    <td><?php echo $student['roll_number']; ?></td>
                                    <td><?php echo $student['name']; ?></td>
                                    <td>
                                        <span class="badge <?php echo $status == 'present' ? 'status-present' : 'status-absent'; ?>">
                                            <?php echo ucfirst($status); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form action="toggle_attendance.php" method="post" class="d-inline">
                                            <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">
                                            <input type="hidden" name="date" value="<?php echo $selected_date; ?>">
                                            <input type="hidden" name="current_status" value="<?php echo $status; ?>">
                                            <input type="hidden" name="redirect" value="attendance_dashboard.php?date=<?php echo $selected_date; ?>">
                                            <button type="submit" class="btn btn-sm <?php echo $status == 'present' ? 'btn-danger' : 'btn-success'; ?>">
                                                <?php echo $status == 'present' ? 'Mark Absent' : 'Mark Present'; ?>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
