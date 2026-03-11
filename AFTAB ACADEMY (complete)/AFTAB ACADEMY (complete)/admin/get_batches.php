<?php
session_start();
require_once '../database/config.php';

// Check if user is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['error' => 'Unauthorized access']);
    exit();
}

header('Content-Type: application/json');

if (!isset($_GET['course']) || empty($_GET['course'])) {
    echo json_encode(['error' => 'Course is required']);
    exit();
}

$course = trim($_GET['course']);
$batches = [];

try {
    // First, try to get distinct batches from the timetable for the selected course
    $sql = "SELECT DISTINCT batch FROM timetable WHERE course = ? ORDER BY batch";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $course);
    
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                if (!empty($row['batch'])) {
                    $batches[] = $row['batch'];
                }
            }
        } else {
            // If no batches found in timetable, check if we have any batches in the database at all
            $sql_all = "SELECT DISTINCT batch FROM timetable WHERE batch IS NOT NULL AND batch != '' ORDER BY batch";
            $result_all = $conn->query($sql_all);
            
            if ($result_all && $result_all->num_rows > 0) {
                while ($row = $result_all->fetch_assoc()) {
                    $batches[] = $row['batch'];
                }
            } else {
                // If still no batches found, provide some default batches
                for ($i = 1; $i <= 5; $i++) {
                    $batches[] = "Batch $i";
                }
            }
        }
    } else {
        throw new Exception("Error executing query: " . $stmt->error);
    }
    
    // Remove any duplicates and sort
    $batches = array_unique($batches);
    sort($batches);
    
    echo json_encode(array_values($batches));
    
} catch (Exception $e) {
    error_log("Error in get_batches.php: " . $e->getMessage());
    echo json_encode(['error' => 'Error fetching batches']);
}

$conn->close();
?>
