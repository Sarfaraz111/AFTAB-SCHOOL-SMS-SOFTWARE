<?php
require_once 'config.php';

// Check if the CNIC column exists in the students table
$check_column = "SHOW COLUMNS FROM students LIKE 'cnic_no'";
$result = $conn->query($check_column);

if ($result->num_rows > 0) {
    // Drop the CNIC column
    $sql = "ALTER TABLE students DROP COLUMN cnic_no";
    
    if ($conn->query($sql) === TRUE) {
        echo "CNIC column removed successfully from students table\n";
    } else {
        echo "Error removing CNIC column: " . $conn->error . "\n";
    }
} else {
    echo "CNIC column does not exist in the students table\n";
}

$conn->close();
?>
