# Face Recognition Attendance System (FRMS)

A PHP/MySQL attendance management system with face recognition support using face-api.js models.

## Overview

FRMS provides an admin and student interface for tracking attendance with webcam-based face recognition. It includes student registration, attendance marking, analytics, absence tracking, and a student dashboard.

## Key Features

- Admin login and management dashboard
- Student registration with face encoding storage
- Webcam-based attendance marking using face-api.js
- Daily attendance records and history
- Attendance analytics and bar chart reports
- Absent student management and reporting
- Student dashboard for attendance rate and history
- Model downloader for required face recognition assets

## Project Structure

- `index.php` - Main admin dashboard and attendance interface
- `login.php` / `register_admin.php` - Admin authentication pages
- `student_login.php` - Student login page
- `student_dashboard.php` - Logged-in student attendance portal
- `register_student.php` - API endpoint for registering students with face encoding
- `get_attendance.php` - API endpoint for attendance records by date
- `download_face_models.php` - Downloads required face-api.js models into `models/`
- `config.php` - Database connection settings
- `frms_db.sql` - Database schema and sample tables
- `models/` - Face recognition model files used by the browser

## Requirements

- PHP 7.x or later
- MySQL / MariaDB
- Apache (XAMPP/WAMP/LAMP)
- Modern browser with webcam access

## Setup

1. Place the project in your web server document root, for example `c:\xampp\htdocs\FRMS`.
2. Import the database schema from `frms_db.sql` into MySQL.
3. Update `config.php` with your database credentials if needed.
4. Open `download_face_models.php` in your browser and run it to download required face-api.js model files into `models/`.
5. Create an admin account by visiting `register_admin.php`.
6. Log in as admin via `login.php`.

## Usage

### Admin

- `login.php` - Log in as administrator
- `index.php` - Main dashboard for marking attendance and navigation
- `student_list.php` - View and manage registered students
- `set_student_password.php` - Assign or update student passwords
- `view_attendance.php` - Review attendance records by date
- `attendance_bar_analysis.php` / `attendance_analytics.php` - Run analytics reports
- `manage_absences.php` / `mark_absence.php` - Track and handle absences

### Student

- `student_login.php` - Student login portal
- `student_dashboard.php` - View attendance statistics, rates, and history

## Face Recognition Models

The `models/` directory stores face-api.js model files required for recognition. Files include:

- `ssd_mobilenetv1_model-shard1`
- `ssd_mobilenetv1_model-shard2`
- `ssd_mobilenetv1_model-weights_manifest.json`
- `face_landmark_68_model-shard1`
- `face_landmark_68_model-weights_manifest.json`
- `face_recognition_model-shard1`
- `face_recognition_model-shard2`
- `face_recognition_model-weights_manifest.json`

If the models are missing, run `download_face_models.php`.

## Notes

- Ensure webcam permission is granted by the browser for attendance marking.
- If the project is deployed on a different host or port, update the web URLs accordingly.
- The system stores face encodings in the `students` table as JSON strings.

## Troubleshooting

- If the database connection fails, verify `config.php` and ensure MySQL is running.
- If attendance does not record, confirm the browser can access both the webcam and the `models/` files.

## License

This repository does not include a license file. Use it as a reference or starting point for face recognition attendance projects.
