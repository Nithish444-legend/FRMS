<?php
// Database configuration
$db_host = 'localhost';
$db_name = 'frms_db';
$db_user = 'root';
$db_pass = '';

// Create connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get all table names
$tables = [];
$result = $conn->query("SHOW TABLES");
while ($row = $result->fetch_row()) {
    $tables[] = $row[0];
}

$output = "-- Database backup generated on " . date('Y-m-d H:i:s') . "\n";
$output .= "-- MySQL dump 10.13  Distrib 10.4.32-MariaDB\n\n";
$output .= "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
$output .= "START TRANSACTION;\n";
$output .= "SET time_zone = \"+00:00\";\n\n";

// Save table structures and data
foreach ($tables as $table) {
    // Table structure
    $output .= "--\n-- Table structure for table `$table`\n--\n\n";
    $output .= "DROP TABLE IF EXISTS `$table`;\n";
    $create = $conn->query("SHOW CREATE TABLE `$table`")->fetch_row();
    $output .= $create[1] . ";\n\n";
    
    // Table data
    $output .= "--\n-- Dumping data for table `$table`\n--\n\n";
    $result = $conn->query("SELECT * FROM `$table`");
    if ($result->num_rows > 0) {
        $output .= "INSERT INTO `$table` VALUES\n";
        $rows = [];
        while ($row = $result->fetch_row()) {
            $values = array_map(function($value) use ($conn) {
                if (is_null($value)) return 'NULL';
                return "'" . $conn->real_escape_string($value) . "'";
            }, $row);
            $rows[] = "(" . implode(", ", $values) . ")";
        }
        $output .= implode(",\n", $rows) . ";\n\n";
    }
}

$output .= "COMMIT;\n";

// Save to file
$backup_file = 'frms_db_backup_' . date('Ymd_His') . '.sql';
file_put_contents($backup_file, $output);

echo "Database backup created successfully: $backup_file\n";
?>
