<?php
session_start();
require_once '../database/config.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit();
}

$due_id = intval($_GET['id'] ?? 0);
if (!$due_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid monthly due ID']);
    exit();
}

// Get monthly due data
$stmt = $conn->prepare("SELECT * FROM monthly_dues WHERE id = ?");
if ($stmt) {
    $stmt->bind_param("i", $due_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $due = $result->fetch_assoc();
    $stmt->close();

    if ($due) {
        echo json_encode([
            'success' => true,
            'id' => $due['id'],
            'title' => $due['title'],
            'amount' => $due['amount'],
            'category' => $due['category'],
            'notes' => $due['notes'],
            'is_active' => $due['is_active']
        ]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Monthly due not found']);
    }
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $conn->error]);
}
?>
