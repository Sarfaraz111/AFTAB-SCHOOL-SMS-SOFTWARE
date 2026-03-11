<?php
session_start();
require_once '../database/config.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    die('Unauthorized access');
}

$student_id = intval($_GET['id'] ?? 0);
if (!$student_id) {
    die('Invalid student ID');
}

// Get student info
$stmt = $conn->prepare("SELECT name, gr_no, Course FROM students WHERE id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    die('Student not found');
}

// Get fee payments
$stmt = $conn->prepare("SELECT * FROM fee_payments WHERE student_id = ? ORDER BY year DESC, month DESC, date_paid DESC");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$payments = $stmt->get_result();

echo '<div style="padding: 20px;">';
echo '<h4 style="color: #333; margin-bottom: 15px;"><i class="fas fa-user"></i> ' . htmlspecialchars($student['name']) . ' (GR: ' . $student['gr_no'] . ')</h4>';

if ($payments->num_rows > 0) {
    echo '<h5 style="color: #667eea; margin-bottom: 10px;"><i class="fas fa-money-bill-wave"></i> Fee Payment History</h5>';
    echo '<table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">';
    echo '<thead><tr style="background: #f8f9fa;">';
    echo '<th style="padding: 8px; border: 1px solid #ddd;">Month</th>';
    echo '<th style="padding: 8px; border: 1px solid #ddd;">Year</th>';
    echo '<th style="padding: 8px; border: 1px solid #ddd;">Amount</th>';
    echo '<th style="padding: 8px; border: 1px solid #ddd;">Date Paid</th>';
    echo '<th style="padding: 8px; border: 1px solid #ddd;">Status</th>';
    echo '</tr></thead><tbody>';
    
    while ($payment = $payments->fetch_assoc()) {
        echo '<tr>';
        echo '<td style="padding: 8px; border: 1px solid #ddd;">' . htmlspecialchars($payment['month']) . '</td>';
        echo '<td style="padding: 8px; border: 1px solid #ddd;">' . $payment['year'] . '</td>';
        echo '<td style="padding: 8px; border: 1px solid #ddd;">Rs. ' . number_format($payment['amount']) . '</td>';
        echo '<td style="padding: 8px; border: 1px solid #ddd;">' . date('d M Y', strtotime($payment['date_paid'])) . '</td>';
        echo '<td style="padding: 8px; border: 1px solid #ddd;">';
        echo '<span style="padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; color: #fff; background: ' . ($payment['status'] === 'Paid' ? '#28a745' : '#dc3545') . ';">';
        echo $payment['status'];
        echo '</span></td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
} else {
    echo '<div style="text-align: center; padding: 20px; color: #666;">';
    echo '<i class="fas fa-info-circle"></i> No payment records found';
    echo '</div>';
}

echo '</div>';
?>
