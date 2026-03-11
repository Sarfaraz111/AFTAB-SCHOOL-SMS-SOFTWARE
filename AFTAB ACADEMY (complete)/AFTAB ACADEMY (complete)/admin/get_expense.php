<?php
session_start();
require_once '../database/config.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit();
}

$expense_id = intval($_GET['id'] ?? 0);
if (!$expense_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid expense ID']);
    exit();
}

// Get expense data
$stmt = $conn->prepare("SELECT * FROM expenses WHERE id = ?");
if ($stmt) {
    $stmt->bind_param("i", $expense_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $expense = $result->fetch_assoc();
    $stmt->close();

    if ($expense) {
        echo json_encode([
            'success' => true,
            'id' => $expense['id'],
            'amount' => $expense['amount'],
            'category' => $expense['category'],
            'description' => $expense['description'],
            'month' => $expense['month'],
            'year' => $expense['year'],
            'paid_date' => $expense['paid_date']
        ]);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Expense not found']);
    }
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $conn->error]);
}
?>
