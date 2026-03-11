<?php
require_once '../database/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = intval($_POST['student_id']);
    $month = $_POST['month'];
    $year = $_POST['year'];

    $sql = "SELECT SUM(amount) as paid FROM fee_payments WHERE student_id = ? AND month = ? AND year = ? AND status = 'Paid'";
    $stmt = $conn->prepare($sql);
    $paid = 0;
    if ($stmt) {
        $stmt->bind_param("iss", $student_id, $month, $year);
        $stmt->execute();
        $result = $stmt->get_result();
        $paid = $result->fetch_assoc()['paid'] ?? 0;
    }
    echo json_encode(['paid' => floatval($paid)]);
}
?>
