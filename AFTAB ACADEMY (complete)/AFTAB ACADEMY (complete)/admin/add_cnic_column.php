<?php
require_once '../database/config.php';

// Add cnic_no column to students table if it doesn't exist
$sql = "SHOW COLUMNS FROM students LIKE 'cnic_no'";
$result = $conn->query($sql);

if ($result->num_rows == 0) {
    // Column doesn't exist, add it
    $alter_sql = "ALTER TABLE students 
                 ADD COLUMN cnic_no VARCHAR(15) NULL DEFAULT NULL COMMENT 'CNIC number in format 00000-0000000-0' ";
    
    if ($conn->query($alter_sql) === TRUE) {
        echo "Successfully added cnic_no column to students table.\n";
    } else {
        echo "Error adding cnic_no column: " . $conn->error . "\n";
    }
} else {
    echo "cnic_no column already exists in students table.\n";
}

$conn->close();
?>

<p><a href="add_student.php">Go back to Add Student</a></p>
