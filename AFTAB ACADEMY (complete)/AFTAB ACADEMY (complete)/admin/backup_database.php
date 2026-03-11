<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

require_once '../database/config.php';

// Set headers for file download
$filename = 'aftab_academy_backup_' . date('Y-m-d_H-i-s') . '.sql';
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename=' . $filename);
header('Content-Transfer-Encoding: binary');

// Get all table names
$tables = [];
$result = $conn->query("SHOW TABLES");
while ($row = $result->fetch_row()) {
    $tables[] = $row[0];
}

// Create backup SQL
$backup_sql = "-- AFTAB ACADEMY Database Backup\n";
$backup_sql .= "-- Generated on: " . date('Y-m-d H:i:s') . "\n";
$backup_sql .= "-- Tables: " . implode(', ', $tables) . "\n\n";
$backup_sql .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

// Backup each table
foreach ($tables as $table) {
    // Get table structure
    $create_result = $conn->query("SHOW CREATE TABLE `$table`");
    $create_row = $create_result->fetch_row();
    $backup_sql .= "DROP TABLE IF EXISTS `$table`;\n";
    $backup_sql .= $create_row[1] . ";\n\n";

    // Get table data
    $data_result = $conn->query("SELECT * FROM `$table`");
    if ($data_result->num_rows > 0) {
        $backup_sql .= "INSERT INTO `$table` VALUES\n";
        $rows = [];
        while ($row = $data_result->fetch_row()) {
            $values = array_map(function($value) {
                return $value === null ? 'NULL' : "'" . $GLOBALS['conn']->real_escape_string($value) . "'";
            }, $row);
            $rows[] = "(" . implode(", ", $values) . ")";
        }
        $backup_sql .= implode(",\n", $rows) . ";\n\n";
    }
}

$backup_sql .= "SET FOREIGN_KEY_CHECKS = 1;\n";

echo $backup_sql;
?>
