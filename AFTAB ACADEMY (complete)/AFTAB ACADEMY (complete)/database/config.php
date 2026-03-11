<?php
// XAMPP MySQL Database Configuration
define('DB_HOST', 'localhost');  // XAMPP MySQL default host
define('DB_USER', 'root');       // XAMPP MySQL default username
define('DB_PASS', '');           // XAMPP MySQL default password (empty)
define('DB_NAME', 'AFTAB_ACADEMY');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset for proper encoding
$conn->set_charset("utf8mb4");

// Create database if not exists
$sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
if ($conn->query($sql) === TRUE) {
    // Select the database
    $conn->select_db(DB_NAME);
} else {
    die("Error creating database: " . $conn->error);
}

// Fetch courses from the database for the dropdown
$courses = [];
$courses_result = $conn->query("SELECT name FROM courses ORDER BY name ASC");
if ($courses_result) {
    while ($row = $courses_result->fetch_assoc()) {
        $courses[] = $row;
    }
} else {
    die("Error fetching courses: " . $conn->error);
}

// Create tables
$tables = [
    "CREATE TABLE IF NOT EXISTS admin_users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        email VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        gr_no INT UNIQUE NOT NULL,
        name VARCHAR(100) NOT NULL,
        caste VARCHAR(50),
        father_name VARCHAR(100),
        date_of_birth DATE,
        course VARCHAR(50),
        batch VARCHAR(50),
        monthly_fees DECIMAL(10,2) DEFAULT 0.00,
        admission_fees DECIMAL(10,2) DEFAULT 0.00,
        date_of_admission DATE,
        picture VARCHAR(255),
        gender ENUM('Male', 'Female', 'Other'),
        guardian_name VARCHAR(100),
        phone_number VARCHAR(15),
        cnic_no VARCHAR(15),
        optional_phone VARCHAR(15),
        district VARCHAR(50),
        city VARCHAR(50),
        full_address TEXT,
        status ENUM('Active', 'Left') DEFAULT 'Active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS left_students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT,
        gr_no INT,
        name VARCHAR(100),
        left_date DATE,
        reason TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id)
    )",
    
    "CREATE TABLE IF NOT EXISTS teachers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        phone VARCHAR(15),
        subject VARCHAR(50),
        salary DECIMAL(10,2),
        joining_date DATE,
        status ENUM('Active', 'Inactive') DEFAULT 'Active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS courses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) NOT NULL,
        fees DECIMAL(10,2),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS fees_structure (
        id INT AUTO_INCREMENT PRIMARY KEY,
        course_id INT NOT NULL,
        monthly_fees DECIMAL(10,2) NOT NULL,
        admission_fees DECIMAL(10,2),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (course_id) REFERENCES courses(id)
    )",
    
    "CREATE TABLE IF NOT EXISTS attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT,
        teacher_id INT,
        date DATE,
        status ENUM('Present', 'Absent', 'Late') DEFAULT 'Present',
        type ENUM('Student', 'Teacher') DEFAULT 'Student',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id),
        FOREIGN KEY (teacher_id) REFERENCES teachers(id)
    )",
    
    "CREATE TABLE IF NOT EXISTS salary_history (
        id INT AUTO_INCREMENT PRIMARY KEY,
        teacher_id INT,
        amount DECIMAL(10,2),
        month VARCHAR(20),
        year INT,
        payment_date DATE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (teacher_id) REFERENCES teachers(id)
    )",
    
    "CREATE TABLE IF NOT EXISTS timetable (
        id INT AUTO_INCREMENT PRIMARY KEY,
        course VARCHAR(50),
        day VARCHAR(20),
        batch VARCHAR(50),
        start_time TIME,
        end_time TIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS fee_payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT,
        amount DECIMAL(10,2) NOT NULL,
        month VARCHAR(20) NOT NULL,
        year INT NOT NULL,
        date_paid DATE NOT NULL,
        status ENUM('Paid', 'Unpaid') DEFAULT 'Paid',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students(id)
    )"
    
    // "CREATE TABLE IF NOT EXISTS marks (
    //     id INT AUTO_INCREMENT PRIMARY KEY,
    //     student_id INT,
    //     subject VARCHAR(50) NOT NULL,
    //     marks_obtained DECIMAL(5,2) NOT NULL,
    //     total_marks DECIMAL(5,2) NOT NULL,
    //     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    //     FOREIGN KEY (student_id) REFERENCES students(id)
    // )",
    
    // "CREATE TABLE IF NOT EXISTS student_results (
    //     id INT AUTO_INCREMENT PRIMARY KEY,
    //     student_id INT,
    //     total_obtained DECIMAL(8,2) NOT NULL,
    //     total_max DECIMAL(8,2) NOT NULL,
    //     percentage DECIMAL(5,2) NOT NULL,
    //     grade VARCHAR(5) NOT NULL,
    //     remarks VARCHAR(100) NOT NULL,
    //     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    //     FOREIGN KEY (student_id) REFERENCES students(id)
    // )"
];

// Execute table creation queries
foreach ($tables as $sql) {
    if ($conn->query($sql) !== TRUE) {
        echo "Error creating table: " . $conn->error . "<br>";
    }
}

// Insert default admin user
$admin_check = "SELECT * FROM admin_users WHERE username = 'admin'";
$result = $conn->query($admin_check);
if ($result->num_rows == 0) {
    $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
    $insert_admin = "INSERT INTO admin_users (username, password, email) VALUES ('admin', '$hashed_password', 'admin@school.com')";
    $conn->query($insert_admin);
}

// Insert default fees structure
$fees_check = "SELECT * FROM fees_structure";
$result = $conn->query($fees_check);
if ($result->num_rows == 0) {
    // Insert a default fees_structure row for each course in courses table
    $course_result = $conn->query("SELECT id FROM courses");
    while ($course_row = $course_result->fetch_assoc()) {
        $course_id = $course_row['id'];
        $fees = 2000; // or set a default logic as needed
        $insert_fees = "INSERT INTO fees_structure (course_id, monthly_fees, admission_fees) VALUES ($course_id, $fees, 5000)";
        $conn->query($insert_fees);
    }
}


?> 