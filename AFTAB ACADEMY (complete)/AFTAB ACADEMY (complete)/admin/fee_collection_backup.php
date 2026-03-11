<?php
session_start();
require_once '../database/config.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';

// Get all courses
$courses_result = $conn->query("SELECT name FROM courses ORDER BY name");
$courses = [];
if ($courses_result !== false) {
    while ($row = $courses_result->fetch_assoc()) {
        $courses[] = $row['name'];
    }
}

// Handle edit payment
if (
    $_SERVER['REQUEST_METHOD'] == 'POST' &&
    isset($_POST['action']) &&
    $_POST['action'] === 'edit' &&
    isset($_POST['payment_id']) && is_numeric($_POST['payment_id'])
) {
    $payment_id = $_POST['payment_id'];
    $student_id = $_POST['student_id'];
    $amount = $_POST['amount'];
    $month = $_POST['month'];
    $year = $_POST['year'];
    $date_paid = $_POST['date_paid'];
    $status = $_POST['status'];
    if (!$student_id || !$amount || !$month || !$year || !$date_paid || !$status) {
        $error = "All fields are required.";
    } elseif (!is_numeric($amount) || $amount <= 0) {
        $error = "Amount must be a positive number.";
    } else {
        $sql = "UPDATE fee_payments SET student_id=?, amount=?, month=?, year=?, date_paid=?, status=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            $error = "Database error: " . $conn->error;
        } else {
            $stmt->bind_param("idssssi", $student_id, $amount, $month, $year, $date_paid, $status, $payment_id);
            if ($stmt->execute()) {
                $success = "Payment updated successfully!";
            } else {
                $error = "Error updating payment: " . $stmt->error;
            }
        }
    }
}

// Handle delete payment
if (
    $_SERVER['REQUEST_METHOD'] == 'POST' &&
    isset($_POST['action']) &&
    $_POST['action'] === 'delete' &&
    isset($_POST['payment_id']) && is_numeric($_POST['payment_id'])
) {
    $payment_id = $_POST['payment_id'];
    $sql = "DELETE FROM fee_payments WHERE id=?";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        $error = "Database error: " . $conn->error;
    } else {
        $stmt->bind_param("i", $payment_id);
        if ($stmt->execute()) {
            $success = "Payment deleted successfully!";
        } else {
            $error = "Error deleting payment: " . $stmt->error;
        }
    }
}

// Handle fee payment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] === 'pay_fee') {
    $student_id = $_POST['student_id'];
    $amount = $_POST['amount'];
    $month = $_POST['month'];
    $year = $_POST['year'];
    $date_paid = $_POST['date_paid'];
    $status = $_POST['status'];
    if (!$student_id || !$amount || !$month || !$year || !$date_paid || !$status) {
        $error = "All fields are required.";
    } elseif (!is_numeric($amount) || $amount <= 0) {
        $error = "Amount must be a positive number.";
    } else {
        $sql = "INSERT INTO fee_payments (student_id, amount, month, year, date_paid, status) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            $error = "Database error: " . $conn->error;
        } else {
            $stmt->bind_param("idssss", $student_id, $amount, $month, $year, $date_paid, $status);
            if ($stmt->execute()) {
                $success = "Fee payment recorded successfully!";
            } else {
                $error = "Error recording payment: " . $stmt->error;
            }
        }
    }
}

// Filters
$course_filter = $_GET['course'] ?? '';
$student_filter = $_GET['student'] ?? '';
$month_filter = $_GET['month'] ?? '';
if (!$month_filter) {
    $month_filter = date('F');
}
$year_filter = $_GET['year'] ?? date('Y');
$status_filter = $_GET['status'] ?? '';

// Get students for dropdown
$where = "WHERE status = 'Active'";
$params = [];
if ($course_filter) {
    $where .= " AND Course = ?";
    $params[] = $course_filter;
}
$sql = "SELECT id, name, gr_no, Course as course FROM students $where ORDER BY name";
$stmt = $conn->prepare($sql);
if ($stmt === false) {
    $error = "Database error: " . $conn->error;
    $students = [];
} else {
    if ($params) {
        $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    }
    $stmt->execute();
    $students_result = $stmt->get_result();
    $students = [];
    while ($row = $students_result->fetch_assoc()) {
        $students[] = $row;
    }
}

// Get fee payments
$where = "WHERE 1=1";
$params = [];
$types = '';
if ($course_filter) {
    $where .= " AND s.course = ?";
    $params[] = $course_filter;
    $types .= 's';
}
if ($student_filter) {
    $where .= " AND f.student_id = ?";
    $params[] = $student_filter;
    $types .= 'i';
}
if ($month_filter) {
    $where .= " AND f.month = ?";
    $params[] = $month_filter;
    $types .= 's';
}
if ($year_filter) {
    $where .= " AND f.year = ?";
    $params[] = $year_filter;
    $types .= 's';
}
if ($status_filter) {
    $where .= " AND f.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}
$sql = "SELECT f.*, s.name, s.gr_no, s.Course as course FROM fee_payments f JOIN students s ON f.student_id = s.id $where ORDER BY f.year DESC, f.month DESC, f.date_paid DESC";
$stmt = $conn->prepare($sql);
if ($stmt === false) {
    $error = "Database error: " . $conn->error;
    $payments = [];
} else {
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $payments_result = $stmt->get_result();
    $payments = [];
    while ($row = $payments_result->fetch_assoc()) {
        $payments[] = $row;
    }
}

// Enhanced Outstanding dues summary - show only students with dues > 0 for the selected month
$dues = array();
$unpaid_students_count = 0;

if ($month_filter) {
    // Calculate dues only for the selected month
    foreach ($students as $student) {
        $monthly_fees = $student['monthly_fees'] ?? 0;

        // Check if student has ANY record (paid or unpaid) for the selected month
        $has_record = 0;
        $sql = "SELECT COUNT(*) as cnt FROM fee_payments WHERE student_id = ? AND year = ? AND month = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("iss", $student['id'], $year_filter, $month_filter);
            $stmt->execute();
            $has_record = $stmt->get_result()->fetch_assoc()['cnt'] ?? 0;
        }

        // If no record exists for this month, they're unpaid
        if (!$has_record) {
            $dues[] = [
                'name' => $student['name'],
                'gr_no' => $student['gr_no'],
                'course' => $student['course'] ?? $student['class'] ?? '',
                'due' => $monthly_fees
            ];
            $unpaid_students_count++;
        } else {
            // If record exists, check if it's actually paid
            $paid = 0;
            $sql = "SELECT SUM(amount) as paid FROM fee_payments WHERE student_id = ? AND year = ? AND month = ? AND status = 'Paid'";
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param("iss", $student['id'], $year_filter, $month_filter);
                $stmt->execute();
                $paid = $stmt->get_result()->fetch_assoc()['paid'] ?? 0;
            }

            $due_amount = 0;
            if ($paid < $monthly_fees) {
                $due_amount = $monthly_fees - $paid;
            }

            if ($due_amount > 0) {
                $dues[] = [
                    'name' => $student['name'],
                    'gr_no' => $student['gr_no'],
                    'course' => $student['course'] ?? $student['class'] ?? '',
                    'due' => $due_amount
                ];
                $unpaid_students_count++;
            }
        }
    }
} else {
    // If no specific month selected, show all students with any outstanding dues across all months
    foreach ($students as $student) {
        $monthly_fees = $student['monthly_fees'] ?? 0;
        $total_due = 0;
        $months = ["January","February","March","April","May","June","July","August","September","October","November","December"];
        foreach ($months as $m) {
            $paid = 0;
            $sql = "SELECT SUM(amount) as paid FROM fee_payments WHERE student_id = ? AND year = ? AND month = ? AND status = 'Paid'";
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param("iss", $student['id'], $year_filter, $m);
                $stmt->execute();
                $paid = $stmt->get_result()->fetch_assoc()['paid'] ?? 0;
            }
            if ($paid < $monthly_fees) {
                $total_due += ($monthly_fees - $paid);
            }
        }
        if ($total_due > 0) {
            $dues[] = [
                'name' => $student['name'],
                'gr_no' => $student['gr_no'],
                'course' => $student['course'] ?? $student['class'] ?? '',
                'due' => $total_due
            ];
            $unpaid_students_count++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fee Collection - School Management System</title>
    <link rel="stylesheet" href="assets/css/font-awesome-custom.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f8f9fa; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .page-header { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
        .page-title { color: #333; font-size: 24px; font-weight: 600; }
        .add-btn { background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 12px 25px; border: none; border-radius: 10px; text-decoration: none; font-weight: 500; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; }
        .add-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(102,126,234,0.3); color: white; }
        .filters-section { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); margin-bottom: 25px; }
        .filters-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; align-items: end; }
        .filter-group { display: flex; flex-direction: column; }
        .filter-group label { margin-bottom: 8px; color: #333; font-weight: 500; font-size: 14px; }
        .filter-input { padding: 12px 15px; border: 2px solid #e1e5e9; border-radius: 10px; font-size: 14px; transition: all 0.3s ease; }
        .filter-input:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 3px rgba(102,126,234,0.1); }
        .filter-btn { background: #667eea; color: white; border: none; padding: 12px 25px; border-radius: 10px; cursor: pointer; font-weight: 500; transition: all 0.3s ease; }
        .filter-btn:hover { background: #764ba2; transform: translateY(-2px); }
        .summary-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 25px; }
        .summary-card { background: #fff; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); padding: 20px; text-align: center; border-left: 4px solid #667eea; }
        .summary-number { font-size: 24px; font-weight: 700; color: #667eea; margin-bottom: 5px; }
        .summary-label { color: #666; font-size: 14px; }
        .fee-table { background: white; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); overflow: hidden; }
        .table-header { background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 20px; }
        .table-header h3 { font-size: 18px; font-weight: 600; }
        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px; border-bottom: 1px solid #e1e5e9; text-align: left; }
        th { background: #f8f9fa; font-weight: 600; color: #333; }
        tr:hover { background: #f8f9fa; }
        .no-data { text-align: center; padding: 50px; color: #666; }
        .no-data i { font-size: 48px; margin-bottom: 15px; color: #ddd; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: 500; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .action-btn { background: #43e97b; color: white; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 500; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 5px; }
        .action-btn:hover { background: #38f9d7; transform: translateY(-2px); }
        /* Modal Styles */
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); }
        .modal-content { background-color: white; margin: 5% auto; padding: 30px; border-radius: 15px; width: 90%; max-width: 500px; position: relative; max-height: 80vh; overflow-y: auto; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .modal-title { font-size: 18px; font-weight: 600; color: #333; }
        .close { color: #aaa; font-size: 28px; font-weight: bold; cursor: pointer; }
        .close:hover { color: #000; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #333; font-weight: 500; }
        .form-control { width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 14px; }
        .form-control:focus { outline: none; border-color: #667eea; }
        .modal-buttons { display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px; }
        .btn-cancel { background: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; }
        .btn-save { background: #667eea; color: #fff; }
        .btn-cancel { background: #e1e5e9; color: #333; }
        .btn-action { background: transparent; border: none; cursor: pointer; font-size: 16px; padding: 5px; margin: 0 2px;}
        .btn-edit { color: #667eea; }
        .btn-delete { color: #ef4444; }
        @media (max-width: 768px) { .page-header { flex-direction: column; gap: 15px; text-align: center; } .filters-grid { grid-template-columns: 1fr; } .summary-cards { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div style="position: absolute; top: 20px; right: 40px; z-index: 1000;">
    <a href="dashboard.php" class="btn-dashboard" style="background: #667eea; color: #fff; padding: 10px 22px; border-radius: 8px; font-weight: 600; text-decoration: none; box-shadow: 0 2px 8px rgba(102,126,234,0.08);">Back to Dashboard</a>
</div>
<div class="container">
    <div class="page-header">
        <h1 class="page-title"><i class="fas fa-cash-register"></i> Fee Collection</h1>
        <button class="add-btn" type="button" onclick="openModal()"><i class="fas fa-plus"></i> Record Payment</button>
    </div>
    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
    <div class="filters-section">
        <form method="GET" action="">
            <div class="filters-grid">
                <div class="filter-group">
                    <label for="course">Course</label>
                    <select name="course" id="course_filter" class="filter-input">
                        <option value="">All Courses</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?php echo htmlspecialchars($course); ?>" <?php if ($course_filter == $course) echo 'selected'; ?>><?php echo htmlspecialchars($course); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="student">Student</label>
                    <select id="student" name="student" class="filter-input" onchange="this.form.submit()">
                        <option value="">All Students</option>
                        <?php foreach ($students as $student): ?>
                            <option value="<?php echo $student['id']; ?>" <?php if ($student_filter == $student['id']) echo 'selected'; ?>><?php echo htmlspecialchars($student['name']); ?> (GR: <?php echo $student['gr_no']; ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="month">Month</label>
                    <select id="month" name="month" class="filter-input" onchange="this.form.submit()">
                        <option value="">All Months</option>
                        <?php foreach (["January","February","March","April","May","June","July","August","September","October","November","December"] as $m): ?>
                            <option value="<?php echo $m; ?>" <?php if ($month_filter == $m) echo 'selected'; ?>><?php echo $m; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="year">Year</label>
                    <input type="number" id="year" name="year" class="filter-input" value="<?php echo $year_filter; ?>" onchange="this.form.submit()">
                </div>
                <div class="filter-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="filter-input" onchange="this.form.submit()">
                        <option value="">All Status</option>
                        <option value="Paid" <?php if ($status_filter == 'Paid') echo 'selected'; ?>>Paid</option>
                        <option value="Unpaid" <?php if ($status_filter == 'Unpaid') echo 'selected'; ?>>Unpaid</option>
                    </select>
                </div>
            </div>
        </form>
    </div>
    <div class="summary-cards">
        <div class="summary-card">
            <div class="summary-number">
                <?php
                // Calculate total paid fees for selected month/year
                $total_paid = 0;
                if ($month_filter) {
                    $sql = "SELECT SUM(amount) as total FROM fee_payments WHERE year = ? AND month = ? AND status = 'Paid'";
                    $stmt = $conn->prepare($sql);
                    if ($stmt) {
                        $stmt->bind_param("ss", $year_filter, $month_filter);
                        $stmt->execute();
                        $total_paid = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
                    }
                } else {
                    $sql = "SELECT SUM(amount) as total FROM fee_payments WHERE year = ? AND status = 'Paid'";
                    $stmt = $conn->prepare($sql);
                    if ($stmt) {
                        $stmt->bind_param("s", $year_filter);
                        $stmt->execute();
                        $total_paid = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
                    }
                }
                echo 'Rs. ' . number_format($total_paid);
                ?>
            </div>
            <div class="summary-label"><?php echo $month_filter ? 'Total Paid (' . $month_filter . ')' : 'Total Paid (Year)'; ?></div>
        </div>
        <div class="summary-card">
            <div class="summary-number"><?php echo count(array_filter($payments, function($p){ return $p['status']==='Paid'; })); ?></div>
            <div class="summary-label">Paid Records</div>
        </div>
        <div class="summary-card">
            <div class="summary-number"><?php echo $unpaid_students_count; ?></div>
            <div class="summary-label"><?php echo $month_filter ? 'Unpaid Students (' . $month_filter . ')' : 'Students with Dues'; ?></div>
        </div>
    </div>
    <div class="fee-table">
        <div class="table-header"><h3>Fee Payments (<?php echo count($payments); ?> records)</h3></div>
        <div class="table-container">
            <?php if (count($payments) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>GR No</th>
                        <th>Course</th>
                        <th>Month</th>
                        <th>Year</th>
                        <th>Amount</th>
                        <th>Date Paid</th>
                        <th>Status</th>
                        <th>Receipt</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $p): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($p['name']); ?></td>
                        <td><?php echo $p['gr_no']; ?></td>
                                                <td><?php echo htmlspecialchars($p['course']); ?></td>
                        <td><?php echo $p['month']; ?></td>
                        <td><?php echo $p['year']; ?></td>
                        <td>Rs. <?php echo number_format($p['amount']); ?></td>
                        <td><?php echo date('d M Y', strtotime($p['date_paid'])); ?></td>
                        <td><span style="padding:4px 10px;border-radius:6px;font-weight:600;color:#fff; background:<?php echo ($p['status']==='Paid')?'#43e97b':'#f44336'; ?>;">
    <?php echo $p['status']; ?>
</span></td>
<td><a href="print_fee_receipt.php?id=<?php echo $p['id']; ?>" target="_blank" class="btn-print-receipt" style="background:#222;color:#fff;padding:6px 16px;border-radius:6px;font-size:0.97em;text-decoration:none;font-weight:600;">Print Receipt</a></td>
                        <td>
                            <button class="btn-action btn-edit" onclick='editPayment(<?php echo json_encode($p); ?>)'><i class="fas fa-edit"></i></button>
                            <button class="btn-action btn-delete" onclick="deletePayment(<?php echo $p['id']; ?>)"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="no-data"><i class="fas fa-cash-register"></i><h3>No payments found</h3></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="fee-table" style="margin-top:30px;">
    <div class="table-header">
        <h3><?php echo $month_filter ? 'Outstanding Dues (' . $month_filter . ' ' . $year_filter . ')' : 'Outstanding Dues (' . $year_filter . ')'; ?></h3>
        <p style="color: #666; font-size: 14px; margin: 5px 0 0 0;"><?php echo $month_filter ? 'Students who haven\'t paid their fees for ' . $month_filter : 'Students with outstanding fees across all months'; ?></p>
    </div>
    <div class="table-container">
        <?php if (count($dues) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Student Name</th>
                    <th>GR No</th>
                    <th>Course</th>
                    <th>Amount Due</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($dues as $due): ?>
                <tr>
                    <td><?php echo htmlspecialchars($due['name']); ?></td>
                    <td><?php echo htmlspecialchars($due['gr_no']); ?></td>
                    <td><?php echo htmlspecialchars($due['course']); ?></td>
                    <td>Rs. <?php echo number_format($due['due']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="no-data"><i class="fas fa-check-circle"></i><h3>All students are up to date for <?php echo $month_filter ? $month_filter . ' ' . $year_filter : 'the year ' . $year_filter; ?>!</h3></div>
        <?php endif; ?>
    </div>
</div>

<!-- Payment Modal -->
<div id="paymentModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title" id="modalTitle">Record New Payment</h5>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <form id="paymentForm" method="POST" action="">
            <input type="hidden" name="action" id="formAction" value="pay_fee">
            <input type="hidden" name="payment_id" id="paymentId">
            <div class="form-group">
                <label for="student_id">Student</label>
                <select name="student_id" id="student_id" class="form-control" required>
                    <option value="">Select Student</option>
                    <?php foreach ($students as $student): ?>
                        <option value="<?php echo $student['id']; ?>"><?php echo htmlspecialchars($student['name']) . ' (GR: ' . $student['gr_no'] . ')'; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="amount">Amount</label>
                <input type="number" name="amount" id="amount" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="month">Month</label>
                <select name="month" id="month" class="form-control" required>
                    <?php foreach (["January","February","March","April","May","June","July","August","September","October","November","December"] as $m): ?>
                        <option value="<?php echo $m; ?>"><?php echo $m; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="year">Year</label>
                <input type="number" name="year" id="year" class="form-control" value="<?php echo date('Y'); ?>" required>
            </div>
            <div class="form-group">
                <label for="date_paid">Date Paid</label>
                <input type="date" name="date_paid" id="date_paid" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select name="status" id="status" class="form-control" required>
                    <option value="Paid">Paid</option>
                    <option value="Unpaid">Unpaid</option>
                </select>
            </div>
            <div class="modal-buttons">
                <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn-save">Save Payment</button>
            </div>
        </form>
    </div>
</div>

<script>
    const modal = document.getElementById('paymentModal');
    const modalTitle = document.getElementById('modalTitle');
    const form = document.getElementById('paymentForm');
    const formAction = document.getElementById('formAction');
    const paymentId = document.getElementById('paymentId');

    function openModal() {
        form.reset();
        modalTitle.textContent = 'Record New Payment';
        formAction.value = 'pay_fee';
        paymentId.value = '';
        modal.style.display = 'block';
    }

    function closeModal() {
        modal.style.display = 'none';
    }

    function editPayment(payment) {
        form.reset();
        modalTitle.textContent = 'Edit Payment';
        formAction.value = 'edit';
        paymentId.value = payment.id;
        document.getElementById('student_id').value = payment.student_id;
        document.getElementById('amount').value = payment.amount;
        document.getElementById('month').value = payment.month;
        document.getElementById('year').value = payment.year;
        document.getElementById('date_paid').value = payment.date_paid;
        document.getElementById('status').value = payment.status;
        modal.style.display = 'block';
    }

    function deletePayment(id) {
        if (confirm('Are you sure you want to delete this payment record?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '';
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'delete';
            form.appendChild(actionInput);

            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'payment_id';
            idInput.value = id;
            form.appendChild(idInput);

            document.body.appendChild(form);
            form.submit();
        }
    }

    window.onclick = function(event) {
        if (event.target == modal) {
            closeModal();
        }
    }

    document.getElementById('course_filter').addEventListener('change', function() {
        const course = this.value;
        const studentSelect = document.getElementById('student');
        studentSelect.innerHTML = '<option value="">Loading...</option>';

        fetch(`get_students_by_course.php?course=${course}`)
            .then(response => response.json())
            .then(data => {
                studentSelect.innerHTML = '<option value="">All Students</option>';
                data.forEach(student => {
                    studentSelect.innerHTML += `<option value="${student.id}">${student.name} (GR: ${student.gr_no})</option>`;
                });
            });
    });
</script>

</body>
</html> 