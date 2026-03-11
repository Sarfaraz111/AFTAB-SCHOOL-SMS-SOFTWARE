<?php
require_once '../database/config.php';

$course = $_GET['course'] ?? '';

$sql = "SELECT id, name, gr_no FROM students WHERE status = 'Active'";
$params = [];
$types = '';

if ($course) {
    $sql .= " AND Course = ?";
    $params[] = $course;
    $types .= 's';
}

$sql .= " ORDER BY name";

$stmt = $conn->prepare($sql);

if ($params) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$students = [];
while ($row = $result->fetch_assoc()) {
    $students[] = $row;
}

header('Content-Type: application/json');
echo json_encode($students);
?>
