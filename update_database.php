<?php
// Script to update the database schema for class-based attendance

// Include database configuration
require_once "config.php";

// Display header
echo "===================================\n";
echo "FRMS Database Schema Update Tool\n";
echo "===================================\n\n";

// Read SQL script
$sql_file = file_get_contents('update_schema.sql');

if ($sql_file === false) {
    echo "Error: Could not read SQL file.\n";
    exit(1);
}

// Split SQL into individual statements
$sql_statements = explode(';', $sql_file);

// Execute each statement
$success = true;
$errors = [];

foreach ($sql_statements as $sql) {
    $sql = trim($sql);
    
    // Skip empty statements
    if (empty($sql)) {
        continue;
    }
    
    echo "Executing: " . substr($sql, 0, 50) . (strlen($sql) > 50 ? "..." : "") . "\n";
    
    if (!mysqli_query($conn, $sql)) {
        $success = false;
        $errors[] = "Error executing SQL: " . mysqli_error($conn);
    }
}

// Display results
if ($success) {
    echo "\nDatabase schema updated successfully.\n";
} else {
    echo "\nErrors occurred during schema update:\n";
    foreach ($errors as $error) {
        echo "- $error\n";
    }
}

// Close connection
mysqli_close($conn);
?>
