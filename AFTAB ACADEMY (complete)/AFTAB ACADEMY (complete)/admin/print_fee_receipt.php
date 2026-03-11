<?php
require_once '../database/config.php';
// Get payment ID from GET
$payment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$payment_id) {
    die('Invalid receipt request.');
}
$sql = "SELECT f.*, s.name, s.gr_no, s.Course as course FROM fee_payments f JOIN students s ON f.student_id = s.id WHERE f.id = ?";
$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die('Error preparing statement: ' . $conn->error);
}
$stmt->bind_param('i', $payment_id);
$stmt->execute();
$result = $stmt->get_result();
$payment = $result->fetch_assoc();
if (!$payment) {
    die('Receipt not found.');
}
$school_name = 'AFTAB ACADEMY LARKANA';
$logo_path = 'logo.png';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Fee Payment Receipt</title>
    <style>
        body { font-family: 'Arial', sans-serif; background: #fff; margin: 0; padding: 0; }
        .receipt-container {
            width: 320px; /* 58mm/80mm thermal size */
            margin: 0 auto;
            background: #fff;
            padding: 18px 10px 10px 10px;
            border: 1px dashed #999;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .receipt-header {
            text-align: center;
            margin-bottom: 10px;
        }
        .receipt-logo {
            width: 60px; height: 60px; object-fit: contain; margin-bottom: 8px;
        }
        .school-name {
            font-size: 1.15rem;
            font-weight: bold;
            color: #222;
            letter-spacing: 1px;
        }
        .receipt-title {
            font-size: 1.05rem;
            font-weight: 600;
            margin: 8px 0 14px 0;
            color: #333;
        }
        .receipt-table {
            width: 100%;
            font-size: 0.98rem;
            margin-bottom: 10px;
        }
        .receipt-table td {
            padding: 2px 0;
        }
        .receipt-footer {
            text-align: center;
            font-size: 0.90rem;
            color: #888;
            margin-top: 12px;
        }
        @media print {
            body { background: #fff; }
            .receipt-container { box-shadow: none; border: none; }
            .print-btn { display: none; }
        }
    </style>
</head>
<body>
<div class="receipt-container">
    <div class="receipt-header">
        <img src="<?php echo $logo_path; ?>" alt="School Logo" class="receipt-logo" onerror="this.style.display='none'">
        <div class="school-name"><?php echo $school_name; ?></div>
        <div class="receipt-title">Fee Payment Receipt</div>
    </div>
    <table class="receipt-table">
        <tr><td>Student</td><td style="text-align:right;"><b><?php echo htmlspecialchars($payment['name']); ?></b></td></tr>
        <tr><td>GR No</td><td style="text-align:right;"><?php echo $payment['gr_no']; ?></td></tr>
        <tr><td>Course</td><td style="text-align:right;"><?php echo $payment['course']; ?></td></tr>
        <tr><td>Month</td><td style="text-align:right;"><?php echo $payment['month']; ?></td></tr>
        <tr><td>Year</td><td style="text-align:right;"><?php echo $payment['year']; ?></td></tr>
        <tr><td>Amount</td><td style="text-align:right;">Rs. <?php echo number_format($payment['amount']); ?></td></tr>
        <tr><td>Date Paid</td><td style="text-align:right;"><?php echo date('d M Y', strtotime($payment['date_paid'])); ?></td></tr>
        <tr><td>Status</td><td style="text-align:right;"><b><?php echo $payment['status']; ?></b></td></tr>
    </table>
    <div class="receipt-footer">
        Thank you for your payment!<br>
        <span style="font-size:0.9em;">Printed on <span id="current-time"><?php echo date('d M Y'); ?></span></span>
    </div>
    <button class="print-btn" onclick="updateTimeAndPrint()" style="width:100%;margin-top:10px;padding:7px 0;font-size:1rem;background:#667eea;color:#fff;border:none;border-radius:6px;cursor:pointer;">Print</button>
</div>

<script>
function updateTimeAndPrint() {
    // Get current client time
    const now = new Date();
    const timeString = now.toLocaleDateString('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric'
    });

    // Update the time display
    document.getElementById('current-time').textContent = timeString;

    // Print the receipt
    window.print();
}

// Auto-update time when page loads
document.addEventListener('DOMContentLoaded', function() {
    updateTimeAndPrint();
});
</script>
</body>
</html>
