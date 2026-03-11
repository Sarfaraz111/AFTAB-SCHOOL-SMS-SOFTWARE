<?php
session_start();
require_once '../database/config.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    die('Unauthorized access');
}

$teacher_id = intval($_GET['id'] ?? 0);
if (!$teacher_id) {
    die('Invalid teacher ID');
}

// Get teacher info
$stmt = $conn->prepare("SELECT name, subject, salary FROM teachers WHERE id = ?");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$teacher = $stmt->get_result()->fetch_assoc();

if (!$teacher) {
    die('Teacher not found');
}

// Get salary history
$stmt = $conn->prepare("SELECT * FROM salary_history WHERE teacher_id = ? ORDER BY year DESC, month DESC");
$salary_data = [];
if ($stmt) {
    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $salary_data[] = $row;
    }
    $stmt->close();
}

// Check if salary_history table has the required columns, if not, add them
try {
    $conn->query("ALTER TABLE salary_history ADD COLUMN IF NOT EXISTS status ENUM('Paid', 'Unpaid') DEFAULT 'Paid'");
    $conn->query("ALTER TABLE salary_history ADD COLUMN IF NOT EXISTS date_paid DATE");
} catch (Exception $e) {
    // Columns might not be addable, continue anyway
}

echo '<div style="padding: 20px;">';
echo '<h4 style="color: #333; margin-bottom: 15px;"><i class="fas fa-chalkboard-teacher"></i> ' . htmlspecialchars($teacher['name']) . '</h4>';

if (count($salary_data) > 0) {
    echo '<h5 style="color: #667eea; margin-bottom: 10px;"><i class="fas fa-money-bill-wave"></i> Salary History</h5>';
    echo '<table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">';
    echo '<thead><tr style="background: #f8f9fa;">';
    echo '<th style="padding: 8px; border: 1px solid #ddd;">Month</th>';
    echo '<th style="padding: 8px; border: 1px solid #ddd;">Year</th>';
    echo '<th style="padding: 8px; border: 1px solid #ddd;">Amount</th>';
    echo '<th style="padding: 8px; border: 1px solid #ddd;">Date Paid</th>';
    echo '<th style="padding: 8px; border: 1px solid #ddd;">Status</th>';
    echo '</tr></thead><tbody>';

    foreach ($salary_data as $salary) {
        echo '<tr>';
        echo '<td style="padding: 8px; border: 1px solid #ddd;">' . htmlspecialchars($salary['month'] ?? 'N/A') . '</td>';
        echo '<td style="padding: 8px; border: 1px solid #ddd;">' . ($salary['year'] ?? 'N/A') . '</td>';
        echo '<td style="padding: 8px; border: 1px solid #ddd;">Rs. ' . number_format($salary['amount'] ?? 0) . '</td>';

        // Handle date_paid field (it might be called payment_date in the table)
        $date_paid = $salary['date_paid'] ?? $salary['payment_date'] ?? null;
        if ($date_paid) {
            echo '<td style="padding: 8px; border: 1px solid #ddd;">' . date('d M Y', strtotime($date_paid)) . '</td>';
        } else {
            echo '<td style="padding: 8px; border: 1px solid #ddd;">N/A</td>';
        }

        // Handle status field
        $status = $salary['status'] ?? 'Paid'; // Default to Paid if not set
        echo '<td style="padding: 8px; border: 1px solid #ddd;">';
        echo '<span style="padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; color: #fff; background: ' . ($status === 'Paid' ? '#28a745' : '#dc3545') . ';">';
        echo htmlspecialchars($status);
        echo '</span></td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
} else {
    echo '<div style="text-align: center; padding: 20px; color: #666;">';
    echo '<i class="fas fa-info-circle"></i> No salary records found';
    echo '</div>';
}

echo '</div>';
?>
