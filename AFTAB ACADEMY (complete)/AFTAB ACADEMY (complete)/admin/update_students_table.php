<?php
require_once '../database/config.php';

// Add batch column if it doesn't exist
$sql = "SHOW COLUMNS FROM students LIKE 'batch'";
$result = $conn->query($sql);
if ($result->num_rows == 0) {
    $sql = "ALTER TABLE students ADD COLUMN batch VARCHAR(50) AFTER course";
    if ($conn->query($sql) === TRUE) {
        echo "Added 'batch' column to students table<br>";
    } else {
        die("Error adding batch column: " . $conn->error);
    }
} else {
    echo "'batch' column already exists in students table<br>";
}

// Add admission_fees column if it doesn't exist
$sql = "SHOW COLUMNS FROM students LIKE 'admission_fees'";
$result = $conn->query($sql);
if ($result->num_rows == 0) {
    $sql = "ALTER TABLE students ADD COLUMN admission_fees DECIMAL(10,2) DEFAULT 0.00 AFTER monthly_fees";
    if ($conn->query($sql) === TRUE) {
        echo "Added 'admission_fees' column to students table<br>";
    } else {
        die("Error adding admission_fees column: " . $conn->error);
    }
} else {
    echo "'admission_fees' column already exists in students table<br>";
}

// Rename Course to course if needed
$sql = "SHOW COLUMNS FROM students LIKE 'Course'";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    // Check if 'course' column already exists
    $check_sql = "SHOW COLUMNS FROM students LIKE 'course'";
    $check_result = $conn->query($check_sql);
    
    if ($check_result->num_rows == 0) {
        // Rename Course to course
        $sql = "ALTER TABLE students CHANGE COLUMN Course course VARCHAR(50)";
        if ($conn->query($sql) === TRUE) {
            echo "Renamed 'Course' column to 'course'<br>";
        } else {
            echo "Error renaming column: " . $conn->error . "<br>";
        }
    } else {
        // If both columns exist, copy data and drop the old column
        $sql = "UPDATE students SET course = Course WHERE course IS NULL OR course = ''";
        if ($conn->query($sql) === TRUE) {
            echo "Copied data from 'Course' to 'course' column<br>";
            
            // Now drop the old column
            $sql = "ALTER TABLE students DROP COLUMN Course";
            if ($conn->query($sql) === TRUE) {
                echo "Dropped old 'Course' column<br>";
            } else {
                echo "Error dropping column: " . $conn->error . "<br>";
            }
        } else {
            echo "Error copying data: " . $conn->error . "<br>";
        }
    }
}

echo "Database update completed successfully!";
?>
