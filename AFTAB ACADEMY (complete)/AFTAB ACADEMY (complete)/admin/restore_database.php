<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo 'Access denied';
    exit();
}

require_once '../database/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo 'Invalid request method';
    exit();
}

if (!isset($_FILES['backup_file']) || $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK) {
    echo 'No file uploaded or upload error';
    exit();
}

$file = $_FILES['backup_file'];
$filename = $file['name'];
$tmp_path = $file['tmp_name'];

// Check file extension
$allowed_extensions = ['sql'];
$file_extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

if (!in_array($file_extension, $allowed_extensions)) {
    echo 'Only SQL files are allowed';
    exit();
}

// Read file content
$sql_content = file_get_contents($tmp_path);
if ($sql_content === false) {
    echo 'Failed to read backup file';
    exit();
}

// Split SQL file into individual statements
$statements = [];
$lines = explode("\n", $sql_content);
$current_statement = '';
$in_string = false;
$escape_next = false;

foreach ($lines as $line) {
    $line = trim($line);

    // Skip comments and empty lines
    if (empty($line) || strpos($line, '--') === 0 || strpos($line, '/*') === 0) {
        continue;
    }

    // Handle string literals
    for ($i = 0; $i < strlen($line); $i++) {
        $char = $line[$i];

        if ($escape_next) {
            $escape_next = false;
            continue;
        }

        if ($char === '\\') {
            $escape_next = true;
            continue;
        }

        if ($char === "'" || $char === '"') {
            $in_string = !$in_string;
            continue;
        }
    }

    $current_statement .= $line . "\n";

    // If we're not in a string and the line ends with a semicolon, it's a complete statement
    if (!$in_string && substr($line, -1) === ';') {
        $statements[] = trim($current_statement);
        $current_statement = '';
        $in_string = false;
        $escape_next = false;
    }
}

// Execute statements
$success_count = 0;
$total_count = count($statements);

foreach ($statements as $statement) {
    if (empty($statement)) continue;

    try {
        if ($conn->query($statement) === TRUE) {
            $success_count++;
        }
    } catch (Exception $e) {
        // Log error but continue with other statements
        error_log('SQL Error: ' . $e->getMessage());
    }
}

// Clear any existing data first (optional - depends on backup structure)
if ($success_count > 0) {
    echo 'success';
} else {
    echo 'No statements were executed successfully';
}
?>
