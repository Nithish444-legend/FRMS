<?php
// Initialize the session
session_start();

// Check if user is logged in
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

require_once "config.php";

// Get student information
$studentId = $_SESSION["id"];
$sql = "SELECT name, enrollment_number, department FROM students WHERE student_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $studentId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$student = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Get attendance history for the last 7 days
$sql = "SELECT attendance_date, status, time 
        FROM attendance 
        WHERE student_id = ? 
        AND attendance_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) 
        ORDER BY attendance_date DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $studentId);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$attendanceHistory = [];

while ($row = mysqli_fetch_assoc($result)) {
    $attendanceHistory[] = [
        'date' => date('M d, Y', strtotime($row['attendance_date'])),
        'status' => $row['status'],
        'time' => $row['time']
    ];
}
mysqli_stmt_close($stmt);

// Close connection
mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Face Recognition Attendance System</title>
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
        .video-container {
            position: relative;
            width: 640px;
            height: 480px;
            margin: 0 auto 20px;
            border: 3px solid #007bff;
            border-radius: 5px;
            overflow: hidden;
        }
        #video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        canvas {
            position: absolute;
            top: 0;
            left: 0;
        }
        #snapshot-container {
            display: none;
            margin: 20px auto;
            text-align: center;
        }
        #snapshot {
            max-width: 320px;
            border: 1px solid #ddd;
        }
        .controls {
            display: flex;
            justify-content: center;
            margin-bottom: 20px;
        }
        .controls button {
            margin: 0 10px;
        }
        .tab-content {
            padding: 20px 0;
        }
        .table-container {
            margin-top: 30px;
        }
        .loading {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.7);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            color: white;
            font-size: 24px;
        }
        .student-form {
            max-width: 600px;
            margin: 20px auto;
        }
        .success-message {
            display: none;
            background-color: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            text-align: center;
        }
        .error-message {
            display: none;
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="loading" id="loading" style="display:none;">
        <div>
            <i class="fas fa-spinner fa-spin" style="font-size:48px;"></i>
            <p>Loading models...</p>
        </div>
    </div>

    <div class="wrapper">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Face Recognition Attendance System</h1>
            <div>
                <span class="mr-3">Welcome, <?php echo htmlspecialchars($_SESSION["username"]); ?></span>
                <div class="d-flex flex-wrap align-items-center mb-3">
                    <a href="student_list.php" class="btn btn-info mr-3"><i class="fas fa-users"></i> Student List</a>
                    <a href="set_student_password.php" class="btn btn-warning mr-3"><i class="fas fa-key"></i> Student Passwords</a>
                </div>
                <div class="d-flex flex-wrap align-items-center mb-3">
                    <a href="view_attendance.php" class="btn btn-primary mr-3">View Attendance</a>
                    <a href="attendance_bar_analysis.php" class="btn btn-success mr-3"><i class="fas fa-chart-bar"></i> Attendance Analysis</a>
                </div>
                <div class="mt-2 text-right">
                    <a href="logout.php" class="btn btn-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
        </div>

        <ul class="nav nav-tabs" id="myTab" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" id="attendance-tab" data-toggle="tab" href="#attendance" role="tab">Mark Attendance</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="register-tab" data-toggle="tab" href="#register" role="tab">Register Student</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="records-tab" data-toggle="tab" href="#records" role="tab">Attendance Records</a>
            </li>
        </ul>

        <div class="tab-content" id="myTabContent">
            <!-- Attendance Tab -->
            <div class="tab-pane fade show active" id="attendance" role="tabpanel">
                <div class="alert alert-info text-center">
                    <p><i class="fas fa-info-circle"></i> Position your face in front of the camera to mark your attendance.</p>
                </div>

                <div class="success-message" id="attendance-success">
                    <i class="fas fa-check-circle"></i> <span id="attendance-success-message"></span>
                </div>

                <div class="error-message" id="attendance-error">
                    <i class="fas fa-exclamation-circle"></i> <span id="attendance-error-message"></span>
                </div>

                <div class="video-container">
                    <video id="video" playsinline autoplay></video>
                    <canvas id="overlay"></canvas>
                </div>

                <div class="controls">
                    <button id="start-camera" class="btn btn-primary"><i class="fas fa-video"></i> Start Camera</button>
                    <button id="mark-attendance" class="btn btn-success" disabled><i class="fas fa-user-check"></i> Mark Attendance</button>
                </div>

                <div id="recognition-result" class="mt-3 text-center"></div>
            </div>

            <!-- Register Tab -->
            <div class="tab-pane fade" id="register" role="tabpanel">
                <div class="alert alert-info text-center">
                    <p><i class="fas fa-info-circle"></i> Register a new student with face recognition.</p>
                </div>

                <div class="success-message" id="register-success">
                    <i class="fas fa-check-circle"></i> Student successfully registered!
                </div>

                <div class="error-message" id="register-error">
                    <i class="fas fa-exclamation-circle"></i> <span id="register-error-message"></span>
                </div>

                <div class="video-container">
                    <video id="register-video" playsinline autoplay></video>
                    <canvas id="register-overlay"></canvas>
                </div>

                <div class="controls">
                    <button id="start-register-camera" class="btn btn-primary"><i class="fas fa-video"></i> Start Camera</button>
                    <button id="capture-face" class="btn btn-success" disabled><i class="fas fa-camera"></i> Capture Face</button>
                </div>

                <div id="snapshot-container">
                    <h4>Captured Image</h4>
                    <canvas id="snapshot"></canvas>
                </div>

                <form id="student-form" class="student-form">
                    <div class="form-group">
                        <label for="student-name">Full Name</label>
                        <input type="text" class="form-control" id="student-name" required>
                    </div>
                    <div class="form-group">
                        <label for="enrollment-number">Enrollment Number</label>
                        <input type="text" class="form-control" id="enrollment-number" pattern="[A-Za-z0-9]+" required>
                        <small class="form-text text-muted">Enter your unique enrollment/registration number</small>
                    </div>
                    <div class="form-group">
                        <label for="department">Department</label>
                        <input type="text" class="form-control" id="department" required>
                    </div>
                    <div class="form-group">
                        <input type="hidden" id="face-data">
                        <button type="submit" class="btn btn-success btn-block" id="register-student" disabled>
                            <i class="fas fa-user-plus"></i> Register Student
                        </button>
                    </div>
                </form>
            </div>

            <!-- Records Tab -->
            <div class="tab-pane fade" id="records" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h3>Attendance Records</h3>
                    <div>
                        <input type="date" class="form-control" id="date-filter" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>

                <div class="table-container">
                    <table class="table table-striped table-bordered">
                        <thead class="thead-dark">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Enrollment Number</th>
                                <th>Department</th>
                                <th>Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="attendance-data">
                            <!-- Attendance data will be populated here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Include face-api.js library -->
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
    
    <script>
        // DOM elements
        const video = document.getElementById('video');
        const registerVideo = document.getElementById('register-video');
        const overlay = document.getElementById('overlay');
        const registerOverlay = document.getElementById('register-overlay');
        const startCameraBtn = document.getElementById('start-camera');
        const startRegisterCameraBtn = document.getElementById('start-register-camera');
        const markAttendanceBtn = document.getElementById('mark-attendance');
        const captureFaceBtn = document.getElementById('capture-face');
        const registerStudentBtn = document.getElementById('register-student');
        const snapshotCanvas = document.getElementById('snapshot');
        const snapshotContainer = document.getElementById('snapshot-container');
        const loadingElement = document.getElementById('loading');
        const attendanceSuccess = document.getElementById('attendance-success');
        const attendanceError = document.getElementById('attendance-error');
        const registerSuccess = document.getElementById('register-success');
        const registerError = document.getElementById('register-error');
        const attendanceSuccessMessage = document.getElementById('attendance-success-message');
        const attendanceErrorMessage = document.getElementById('attendance-error-message');
        const registerErrorMessage = document.getElementById('register-error-message');
        const recognitionResult = document.getElementById('recognition-result');
        const studentForm = document.getElementById('student-form');
        const dateFilter = document.getElementById('date-filter');

        // Global variables
        let stream = null;
        let registerStream = null;
        let faceMatcher = null;
        let capturedFaceDescriptor = null;
        let modelsLoaded = false;
        
        // Initialize tabs
        $('#myTab a').on('click', function (e) {
            e.preventDefault();
            $(this).tab('show');
        });

        // Initialize date filter with today's date
        const today = new Date();
        const dateString = today.toISOString().split('T')[0];
        dateFilter.value = dateString;

        // Load face-api.js models
        async function loadModels() {
            loadingElement.style.display = 'flex';
            try {
                // First check if model files exist
                const checkModelFiles = await fetch('check_models.php');
                const modelStatus = await checkModelFiles.json();
                
                if (modelStatus.redirect) {
                    window.location.href = 'home.php';
                    return false;
                }
                
                if (!modelStatus.modelsExist) {
                    loadingElement.style.display = 'none';
                    alert('Face recognition models are missing. Please click the "Download Face Models" button to download them first.');
                    return false;
                }
                
                await Promise.all([
                    faceapi.nets.ssdMobilenetv1.loadFromUri('models'),
                    faceapi.nets.faceLandmark68Net.loadFromUri('models'),
                    faceapi.nets.faceRecognitionNet.loadFromUri('models')
                ]);
                modelsLoaded = true;
                console.log('Models loaded successfully');
                return true;
            } catch (error) {
                console.error('Error loading models:', error);
                alert('Error loading face recognition models: ' + error.message + '. Please download the models first.');
                return false;
            } finally {
                loadingElement.style.display = 'none';
            }
        }

        // Start webcam for attendance
        async function startCamera() {
            const modelsLoaded = await loadModels();
            if (!modelsLoaded) {
                return;
            }
            
            if (stream) {
                stopCamera();
            }

            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: {} });
                video.srcObject = stream;
                startCameraBtn.disabled = true;
                markAttendanceBtn.disabled = false;
                overlay.width = video.clientWidth;
                overlay.height = video.clientHeight;
                // Start face detection
                detectFaces();
            } catch (error) {
                console.error('Error starting camera:', error);
                attendanceError.style.display = 'block';
                attendanceErrorMessage.textContent = 'Could not access camera. Please check permissions.';
            }
        }

        // Stop webcam for attendance
        function stopCamera() {
            if (stream) {
                stream.getTracks().forEach(track => track.stop());
                video.srcObject = null;
                startCameraBtn.disabled = false;
                markAttendanceBtn.disabled = true;
            }
        }

        // Start webcam for registration
        async function startRegisterCamera() {
            const modelsLoaded = await loadModels();
            if (!modelsLoaded) {
                return;
            }
            
            if (registerStream) {
                stopRegisterCamera();
            }

            try {
                registerStream = await navigator.mediaDevices.getUserMedia({ video: {} });
                registerVideo.srcObject = registerStream;
                startRegisterCameraBtn.disabled = true;
                captureFaceBtn.disabled = false;
                registerOverlay.width = registerVideo.clientWidth;
                registerOverlay.height = registerVideo.clientHeight;
                // Start face detection
                detectRegisterFaces();
            } catch (error) {
                console.error('Error starting registration camera:', error);
                registerError.style.display = 'block';
                registerErrorMessage.textContent = 'Could not access camera. Please check permissions.';
            }
        }

        // Stop webcam for registration
        function stopRegisterCamera() {
            if (registerStream) {
                registerStream.getTracks().forEach(track => track.stop());
                registerVideo.srcObject = null;
                startRegisterCameraBtn.disabled = false;
                captureFaceBtn.disabled = true;
            }
        }

        // Detect faces for attendance
        async function detectFaces() {
            const displaySize = { width: video.clientWidth, height: video.clientHeight };
            faceapi.matchDimensions(overlay, displaySize);

            setInterval(async () => {
                if (!video.srcObject) return;
                
                const detections = await faceapi.detectAllFaces(video)
                    .withFaceLandmarks()
                    .withFaceDescriptors();
                
                const resizedDetections = faceapi.resizeResults(detections, displaySize);
                
                // Clear previous drawings
                const ctx = overlay.getContext('2d');
                ctx.clearRect(0, 0, overlay.width, overlay.height);
                
                // Draw detection results
                if (resizedDetections.length > 0) {
                    faceapi.draw.drawDetections(overlay, resizedDetections);
                    faceapi.draw.drawFaceLandmarks(overlay, resizedDetections);
                }
            }, 100);
        }

        // Detect faces for registration
        async function detectRegisterFaces() {
            const displaySize = { width: registerVideo.clientWidth, height: registerVideo.clientHeight };
            faceapi.matchDimensions(registerOverlay, displaySize);

            setInterval(async () => {
                if (!registerVideo.srcObject) return;
                
                const detections = await faceapi.detectAllFaces(registerVideo)
                    .withFaceLandmarks();
                
                const resizedDetections = faceapi.resizeResults(detections, displaySize);
                
                // Clear previous drawings
                const ctx = registerOverlay.getContext('2d');
                ctx.clearRect(0, 0, registerOverlay.width, registerOverlay.height);
                
                // Draw detection results
                if (resizedDetections.length > 0) {
                    faceapi.draw.drawDetections(registerOverlay, resizedDetections);
                    faceapi.draw.drawFaceLandmarks(registerOverlay, resizedDetections);
                }
            }, 100);
        }

        // Capture face for student registration
        async function captureFace() {
            try {
                // Hide previous messages
                registerSuccess.style.display = 'none';
                registerError.style.display = 'none';
                
                // Detect faces with descriptors
                const detections = await faceapi.detectAllFaces(registerVideo)
                    .withFaceLandmarks()
                    .withFaceDescriptors();
                
                if (detections.length === 0) {
                    registerError.style.display = 'block';
                    registerErrorMessage.textContent = 'No face detected. Please position your face in front of the camera.';
                    return;
                }
                
                if (detections.length > 1) {
                    registerError.style.display = 'block';
                    registerErrorMessage.textContent = 'Multiple faces detected. Please ensure only one face is visible.';
                    return;
                }
                
                // Get face descriptor
                capturedFaceDescriptor = detections[0].descriptor;
                
                // Draw the snapshot
                snapshotCanvas.width = 320;
                snapshotCanvas.height = 240;
                const ctx = snapshotCanvas.getContext('2d');
                ctx.drawImage(registerVideo, 0, 0, snapshotCanvas.width, snapshotCanvas.height);
                snapshotContainer.style.display = 'block';
                
                // Enable the register button
                document.getElementById('face-data').value = JSON.stringify(Array.from(capturedFaceDescriptor));
                registerStudentBtn.disabled = false;
                
                registerError.style.display = 'none';
                console.log('Face captured successfully');
            } catch (error) {
                console.error('Error capturing face:', error);
                registerError.style.display = 'block';
                registerErrorMessage.textContent = 'Error capturing face: ' + error.message;
            }
        }

        // Mark attendance
        async function markAttendance() {
            try {
                // Hide previous messages
                attendanceSuccess.style.display = 'none';
                attendanceError.style.display = 'none';
                recognitionResult.innerHTML = '';
                
                // Detect faces with descriptors
                const detections = await faceapi.detectAllFaces(video)
                    .withFaceLandmarks()
                    .withFaceDescriptors();
                
                if (detections.length === 0) {
                    attendanceError.style.display = 'block';
                    attendanceErrorMessage.textContent = 'No face detected. Please position your face in front of the camera.';
                    return;
                }
                
                if (detections.length > 1) {
                    attendanceError.style.display = 'block';
                    attendanceErrorMessage.textContent = 'Multiple faces detected. Please ensure only one face is visible.';
                    return;
                }
                
                const faceDescriptor = detections[0].descriptor;
                
                // Send the face descriptor to the server for matching
                const response = await fetch('process_attendance.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        faceDescriptor: Array.from(faceDescriptor)
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    attendanceSuccess.style.display = 'block';
                    attendanceSuccessMessage.textContent = `Attendance marked successfully for ${data.student.name}`;
                    markAttendanceBtn.disabled = true;
                    setTimeout(() => {
                        location.reload();
                    }, 2000);
                    
                    // Display recognition result
                    recognitionResult.innerHTML = `
                        <div class="alert alert-success">
                            <h4>Student Identified</h4>
                            <p><strong>Name:</strong> ${data.student.name}</p>
                            <p><strong>Enrollment:</strong> ${data.student.enrollment_number}</p>
                            <p><strong>Department:</strong> ${data.student.department}</p>
                            <p><strong>Time:</strong> ${data.attendance.time}</p>
                        </div>
                    `;
                    
                    // Refresh attendance records if we're on the records tab
                    if (document.getElementById('records-tab').classList.contains('active')) {
                        loadAttendanceRecords();
                    }
                } else {
                    attendanceError.style.display = 'block';
                    if (data.error_type === 'unregistered_student') {
                        attendanceErrorMessage.innerHTML = `
                            <div class="alert alert-danger">
                                <h4>Error: Unregistered Student</h4>
                                <p>${data.message}</p>
                                <p>Please contact the administrator to register your details.</p>
                            </div>
                        `;
                    } else if (data.error_type === 'face_recognition_failed') {
                        attendanceErrorMessage.innerHTML = `
                            <div class="alert alert-warning">
                                <h4>Face Recognition Failed</h4>
                                <p>${data.message}</p>
                                <p>Please try again or contact the administrator if you continue to have issues.</p>
                            </div>
                        `;
                    } else {
                        attendanceErrorMessage.textContent = data.message || 'An error occurred. Please try again.';
                    }
                }
            } catch (error) {
                console.error('Error marking attendance:', error);
                attendanceError.style.display = 'block';
                attendanceErrorMessage.textContent = 'Error processing attendance. Please try again.';
            }
        }

        // Register student
        async function registerStudent(event) {
            event.preventDefault();
            
            // Hide previous messages
            registerSuccess.style.display = 'none';
            registerError.style.display = 'none';
            
            const name = document.getElementById('student-name').value;
            const enrollmentNumber = document.getElementById('enrollment-number').value.trim();
            const department = document.getElementById('department').value;
            const faceData = document.getElementById('face-data').value;
            
            if (!name || !enrollmentNumber || !department || !faceData) {
                registerError.style.display = 'block';
                registerErrorMessage.textContent = 'Please fill all fields and capture a face image.';
                return;
            }
            
            // Validate enrollment number format (alphanumeric, at least 6 characters)
            const enrollmentRegex = /^[A-Za-z0-9]{6,}$/;
            if (!enrollmentRegex.test(enrollmentNumber)) {
                registerError.style.display = 'block';
                registerErrorMessage.textContent = 'Please enter a valid enrollment number (at least 6 alphanumeric characters).';
                return;
            }
            
            try {
                const response = await fetch('register_student.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        name: name,
                        enrollmentNumber: enrollmentNumber,
                        department: department,
                        faceEncoding: JSON.parse(faceData)
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    registerSuccess.style.display = 'block';
                    studentForm.reset();
                    snapshotContainer.style.display = 'none';
                    registerStudentBtn.disabled = true;
                    
                    // Stop the camera after successful registration
                    stopRegisterCamera();
                } else {
                    registerError.style.display = 'block';
                    registerErrorMessage.textContent = data.message || 'Error registering student. Please try again.';
                }
            } catch (error) {
                console.error('Error registering student:', error);
                registerError.style.display = 'block';
                registerErrorMessage.textContent = 'Error registering student. Please try again.';
            }
        }

        // Load attendance records
        async function loadAttendanceRecords() {
            const date = dateFilter.value;
            const tableBody = document.getElementById('attendance-data');
            
            try {
                const response = await fetch(`get_attendance.php?date=${date}`);
                const data = await response.json();
                
                tableBody.innerHTML = '';
                
                if (data.length === 0) {
                    tableBody.innerHTML = `<tr><td colspan="7" class="text-center">No attendance records found for ${date}</td></tr>`;
                    return;
                }
                
                data.forEach(record => {
                    tableBody.innerHTML += `
                        <tr>
                            <td>${record.student_id}</td>
                            <td>${record.name}</td>
                            <td>${record.enrollment_number}</td>
                            <td>${record.department}</td>
                            <td>${record.attendance_date}</td>
                           
                            <td><span class="badge badge-success">Present</span></td>
                        </tr>
                    `;
                });
            } catch (error) {
                console.error('Error loading attendance records:', error);
                tableBody.innerHTML = `<tr><td colspan="7" class="text-center text-danger">Error loading attendance records</td></tr>`;
            }
        }

        // Event listeners
        document.addEventListener('DOMContentLoaded', function() {
            // Load models when page loads
            loadModels();
            
            // Add event listeners to buttons
            startCameraBtn.addEventListener('click', startCamera);
            startRegisterCameraBtn.addEventListener('click', startRegisterCamera);
            markAttendanceBtn.addEventListener('click', markAttendance);
            captureFaceBtn.addEventListener('click', captureFace);
            studentForm.addEventListener('submit', registerStudent);
            dateFilter.addEventListener('change', loadAttendanceRecords);
            
            // Load attendance records when switching to records tab
            $('#records-tab').on('shown.bs.tab', function (e) {
                loadAttendanceRecords();
            });
        });
    </script>
</body>
</html>
