<?php
// Initialize session and check login
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

// Database connection
require_once "config.php";

define('DEFAULT_TIMEZONE', 'Asia/Kolkata');
date_default_timezone_set(DEFAULT_TIMEZONE);

// Get date from URL parameter or use today
$selectedDate = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Query to get absent students for the selected date
$sql = "SELECT s.student_id, s.name, s.enrollment_number, s.department,
               a.attendance_date, a.status, a.attendance_time
        FROM students s
        LEFT JOIN attendance a ON s.student_id = a.student_id 
            AND a.attendance_date = ?
        WHERE a.status = 'Absent' OR a.status IS NULL
        ORDER BY s.department, s.name";

// Count total absent students
$count_sql = "SELECT COUNT(*) as total_absent
              FROM students s
              LEFT JOIN attendance a ON s.student_id = a.student_id 
                  AND a.attendance_date = ?
              WHERE a.status = 'Absent' OR a.status IS NULL";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $selectedDate);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$count_stmt = mysqli_prepare($conn, $count_sql);
mysqli_stmt_bind_param($count_stmt, "s", $selectedDate);
mysqli_stmt_execute($count_stmt);
$count_result = mysqli_fetch_assoc(mysqli_stmt_get_result($count_stmt));
$total_absent = $count_result['total_absent'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Absent Students - FRMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .absent-card { 
            border-left: 5px solid #dc3545;
            margin-bottom: 1rem;
            transition: transform 0.2s;
        }
        .absent-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .date-picker {
            max-width: 250px;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-people-fill text-danger"></i> Absent Students</h2>
            <div class="d-flex align-items-center">
                <form method="GET" class="d-flex">
                    <input type="date" name="date" class="form-control me-2 date-picker" 
                           value="<?php echo htmlspecialchars($selectedDate); ?>" 
                           onchange="this.form.submit()">
                </form>
                <span class="badge bg-danger ms-2"><?php echo $total_absent; ?> Absent</span>
            </div>
        </div>

        <?php if (mysqli_num_rows($result) > 0): ?>
            <div class="row">
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card mb-3 absent-card">
                            <div class="card-body">
                                <h5 class="card-title text-danger">
                                    <i class="bi bi-person-x-fill"></i> 
                                    <?php echo htmlspecialchars($row['name']); ?>
                                </h5>
                                <h6 class="card-subtitle mb-2 text-muted">
                                    <?php echo htmlspecialchars($row['enrollment_number']); ?>
                                </h6>
                                <p class="card-text">
                                    <i class="bi bi-building"></i> <?php echo htmlspecialchars($row['department']); ?><br>
                                    <?php if (isset($row['email'])): ?>
                                        <i class="bi bi-envelope"></i> <?php echo htmlspecialchars($row['email']); ?><br>
                                    <?php endif; ?>
                                    <?php if (isset($row['phone_number'])): ?>
                                        <i class="bi bi-telephone"></i> <?php echo htmlspecialchars($row['phone_number']); ?>
                                    <?php endif; ?>
                                </p>
                                <span class="badge bg-danger">
                                    <i class="bi bi-calendar-x"></i> 
                                    Absent on <?php echo date('M d, Y', strtotime($selectedDate)); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle-fill"></i> No absent students found for <?php echo date('M d, Y', strtotime($selectedDate)); ?>.
            </div>
        <?php endif; ?>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
// Close connection
mysqli_close($conn);
?>
