<?php
session_start();
require_once '../database/config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';

// Check if the fees_structure table exists
$table_check = $conn->query("SHOW TABLES LIKE 'fees_structure'");
$table_exists = $table_check->num_rows > 0;

// Check if monthly_fees column exists in courses table
$column_check = $conn->query("SHOW COLUMNS FROM courses LIKE 'monthly_fees'");
$column_exists = $column_check->num_rows > 0;

// Add monthly_fees column if it doesn't exist
if (!$column_exists) {
    $alter_sql = "ALTER TABLE courses ADD COLUMN monthly_fees DECIMAL(10,2) DEFAULT 0.00";
    if ($conn->query($alter_sql) === TRUE) {
        $success .= "Added monthly_fees column to courses table.\n";
    } else {
        $error .= "Error adding monthly_fees column: " . $conn->error . "\n";
    }
}

// Migrate data if the table exists
if ($table_exists) {
    // Update courses with data from fees_structure
    $migrate_sql = "UPDATE courses c 
                    INNER JOIN fees_structure fs ON c.id = fs.course_id 
                    SET c.monthly_fees = fs.monthly_fees";
    
    if ($conn->query($migrate_sql) === TRUE) {
        $success .= "Successfully migrated fees data to courses table.\n";
        
        // Now drop the fees_structure table
        $drop_sql = "DROP TABLE IF EXISTS fees_structure";
        if ($conn->query($drop_sql) === TRUE) {
            $success .= "Successfully removed fees_structure table.\n";
        } else {
            $error .= "Error dropping fees_structure table: " . $conn->error . "\n";
        }
    } else {
        $error .= "Error migrating fees data: " . $conn->error . "\n";
    }
}

// Remove the fees_structure entry from the database creation script
$config_file = '../database/config.php';
if (file_exists($config_file)) {
    $config_content = file_get_contents($config_file);
    $new_config = preg_replace(
        "/CREATE TABLE IF NOT EXISTS fees_structure \([^;]+;\)\s*,\s*/",
        "",
        $config_content
    );
    
    if (file_put_contents($config_file, $new_config) !== false) {
        $success .= "Updated database configuration.\n";
    } else {
        $error .= "Error updating database configuration file.\n";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fees Structure Migration</title>
    <link rel="stylesheet" href="assets/css/font-awesome-custom.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 20px;
            background-color: #f5f7fa;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        h1 {
            color: #2c3e50;
            text-align: center;
            margin-bottom: 30px;
        }
        .success {
            background-color: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            white-space: pre-line;
        }
        .error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            white-space: pre-line;
        }
        .btn {
            display: inline-block;
            background: #3498db;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #2980b9;
        }
        .status {
            margin: 20px 0;
            padding: 15px;
            border-radius: 5px;
            background: #f8f9fa;
            border-left: 5px solid #6c757d;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-exchange-alt"></i> Fees Structure Migration</h1>
        
        <?php if ($success): ?>
            <div class="success">
                <i class="fas fa-check-circle"></i> <strong>Success:</strong><br><?php echo nl2br(htmlspecialchars($success)); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error">
                <i class="fas fa-exclamation-triangle"></i> <strong>Errors:</strong><br><?php echo nl2br(htmlspecialchars($error)); ?>
            </div>
        <?php endif; ?>
        
        <div class="status">
            <p><strong>Current Status:</strong></p>
            <ul>
                <li>fees_structure table: <?php echo $table_exists ? 'Exists' : 'Does not exist'; ?></li>
                <li>monthly_fees column in courses table: <?php echo $column_exists ? 'Exists' : 'Added'; ?></li>
            </ul>
        </div>
        
        <a href="dashboard.php" class="btn"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        
        <?php if ($table_exists): ?>
            <form method="post" style="margin-top: 20px;">
                <button type="submit" name="migrate" class="btn" style="background: #28a745;">
                    <i class="fas fa-sync-alt"></i> Run Migration Now
                </button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
