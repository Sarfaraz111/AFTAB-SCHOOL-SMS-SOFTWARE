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
    if (!$student_id || ($amount === '' && $amount !== '0') || !$month || !$year || !$date_paid || !$status) {
        $error = "All fields are required.";
    } elseif (!is_numeric($amount) || $amount < 0) {
        $error = "Amount must be a non-negative number.";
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
    $student_id = $_POST['student'] ?? '';  // Changed from student_id to student to match the select name
    $amount = $_POST['amount'] ?? '';
    $month = $_POST['month'] ?? '';
    $year = $_POST['year'] ?? '';
    $date_paid = $_POST['date_paid'] ?? date('Y-m-d');  // Default to today if not provided
    $status = $_POST['status'] ?? 'Paid';  // Default status to 'Paid' if not provided
    if (!$student_id || ($amount === '' && $amount !== '0') || !$month || !$year || !$date_paid || !$status) {
        $error = "All fields are required.";
    } elseif (!is_numeric($amount) || $amount < 0) {
        $error = "Amount must be a non-negative number.";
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
$search_query = $_GET['search'] ?? ''; // Changed from student_id dropdown
$month_filter = $_GET['month'] ?? '';  // Can be empty for 'All Months'
$year_filter = $_GET['year'] ?? date('Y');

// Get students for dropdown
$dropdown_students = [];

// 1. First, get all active students (Ignore page filters for the dropdown - always show all)
$sql = "SELECT id, name, gr_no, Course as course, monthly_fees, date_of_admission, 'active' as student_type 
        FROM students WHERE status = 'Active'";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $dropdown_students[$row['id']] = $row;
    }
    $stmt->close();
}

// 2. Get all left students from the left_students table
$sql_left = "SELECT ls.*, s.Course, s.monthly_fees, s.date_of_admission 
             FROM left_students ls 
             LEFT JOIN students s ON ls.student_id = s.id";
$result_left = $conn->query($sql_left);

if ($result_left && $result_left->num_rows > 0) {
    while ($row = $result_left->fetch_assoc()) {
        // Skip if this student is already in the list
        if (isset($dropdown_students[$row['student_id']])) {
            continue;
        }
        
        $student = [
            'id' => $row['student_id'],
            'name' => $row['name'],
            'gr_no' => $row['gr_no'],
            'course' => $row['Course'] ?: 'Left Student',
            'monthly_fees' => $row['monthly_fees'] ?: 0,
            'date_of_admission' => $row['date_of_admission'] ?: ($row['left_date'] ?? ''),
            'student_type' => 'left',
            'left_date' => $row['left_date'] ?? '',
            'left_reason' => $row['reason'] ?? ''
        ];
        
        $dropdown_students[$row['student_id']] = $student;
    }
}

// 4. Sort students by name
usort($dropdown_students, function($a, $b) {
    return strcmp($a['name'], $b['name']);
});

// Debug: Log the number of students found
error_log("Total students in dropdown: " . count($dropdown_students));

// --- End Dropdown Logic ---

// --- Start Page Display Logic (Outstanding Dues Table) ---
$where = "WHERE 1=1";
$params = [];

if ($course_filter) {
    $where .= " AND s.Course = ?";
    $params[] = $course_filter;
}

if ($search_query) {
    $where .= " AND (s.name LIKE ? OR s.gr_no LIKE ?)";
    $search_term = "%$search_query%";
    $params[] = $search_term;
    $params[] = $search_term;
}

// Handle student admission date filtering
if ($year_filter) {
    if ($month_filter) {
        // For specific month: only show students admitted on or before the selected month
        $month_number = date('n', strtotime("1 $month_filter 2000")); // Get month number (1-12)
        $where .= " AND (s.date_of_admission IS NULL OR 
                        YEAR(s.date_of_admission) < ? OR 
                        (YEAR(s.date_of_admission) = ? AND 
                         MONTH(s.date_of_admission) <= ?))";
        $params[] = $year_filter;
        $params[] = $year_filter;
        $params[] = $month_number;
    } else {
        // For 'All Months': show all students admitted in or before the selected year
        $where .= " AND (s.date_of_admission IS NULL OR YEAR(s.date_of_admission) <= ?)";
        $params[] = $year_filter;
    }
}
$sql = "SELECT s.id, s.name, s.gr_no, s.Course as course, s.monthly_fees, s.date_of_admission,
               ls.left_date 
        FROM students s
        LEFT JOIN left_students ls ON s.id = ls.student_id
        $where 
        ORDER BY s.name";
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
if ($search_query) {
    // Join students table if not already joined (it is joined as 's' below)
    $where .= " AND (s.name LIKE ? OR s.gr_no LIKE ?)";
    $search_term = "%$search_query%";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'ss';
}
// Always filter by year
$where .= " AND f.year = ?";
$params[] = $year_filter;
$types .= 's';

// Only filter by month if a specific month is selected (not 'All Months')
if ($month_filter) {
    $where .= " AND f.month = ?";
    $params[] = $month_filter;
    $types .= 's';
}

// Modify the ORDER BY to handle 'All Months' view
$order_by = $month_filter 
    ? "f.year DESC, f.month DESC, f.date_paid DESC" 
    : "f.month DESC, f.date_paid DESC";

$sql = "SELECT f.*, s.name, s.gr_no, s.Course as course 
        FROM fee_payments f 
        JOIN students s ON f.student_id = s.id 
        $where 
        ORDER BY $order_by";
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

// Enhanced Outstanding dues summary - show only students with dues > 0 for the selected period
$dues = array();
$unpaid_students_count = 0;

// If a specific month is selected, set up date filtering
$selected_date = null;
if ($month_filter && $year_filter) {
    $selected_date_str = "last day of $month_filter $year_filter";
    try {
        $selected_date = new DateTime($selected_date_str);
    } catch (Exception $e) {
        // Handle exception for invalid date format if necessary
        $selected_date = null;
    }
}

if ($month_filter) {
    // Calculate dues based on month selection
    $selected_month_num = date('n', strtotime("1 $month_filter 2000"));
    
    foreach ($students as $student) {
        // Skip if student was admitted after the selected month/year
        if (isset($student['date_of_admission']) && !empty($student['date_of_admission'])) {
            try {
                $admission_date = new DateTime($student['date_of_admission']);
                $admission_month = (int)$admission_date->format('n');
                $admission_year = (int)$admission_date->format('Y');
                
                if ($admission_year > $year_filter || 
                    ($admission_year == $year_filter && $admission_month > $selected_month_num)) {
                    continue; // Skip students admitted after the selected month/year
                }
            } catch (Exception $e) {
                continue; // Skip if there's an error parsing the date
            }
        }
        
        // Skip if student left before this month
        if (!empty($student['left_date'])) {
            try {
                $left_date = new DateTime($student['left_date']);
                // Use 1st of selected month for comparison
                $billing_date = new DateTime("$year_filter-$selected_month_num-01");
                
                // If billing month starts strictly after left date, skip dues
                if ($billing_date > $left_date) {
                    continue;
                }
            } catch (Exception $e) {
                // Ignore invalid dates
            }
        }

        $monthly_fees = $student['monthly_fees'] ?? 0;
        $has_payment = false;
        $paid_amount = 0;

        // Check for any payment record for this month
        $sql = "SELECT status, amount FROM fee_payments 
                WHERE student_id = ? AND year = ? AND month = ? 
                ORDER BY date_paid DESC LIMIT 1";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("iss", $student['id'], $year_filter, $month_filter);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                $has_payment = true;
                if ($row['status'] === 'Paid') {
                    $paid_amount = (float)$row['amount'];
                }
            }
        }

        // Calculate due amount
        $due_amount = 0;
        if (!$has_payment || $paid_amount < $monthly_fees) {
            $due_amount = $monthly_fees - $paid_amount;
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
} else {
    // For 'All Months' view, calculate dues for each month up to current month in selected year
    $current_year = (int)date('Y');
    $current_month = (int)date('n');
    $months = ["January", "February", "March", "April", "May", "June", 
              "July", "August", "September", "October", "November", "December"];
    
    foreach ($students as $student) {
        $monthly_fees = $student['monthly_fees'] ?? 0;
        $total_due = 0;
        $admission_date = null;
        $admission_month = 1;
        $admission_year = (int)$year_filter; // Default to selected year if no admission date

        // Get student's admission date if available
        if (!empty($student['date_of_admission'])) {
            try {
                $admission_date = new DateTime($student['date_of_admission']);
                $admission_month = (int)$admission_date->format('n');
                $admission_year = (int)$admission_date->format('Y');
            } catch (Exception $e) {
                // If date is invalid, use default values
            }
        }

        // Only process months up to current month if current year is selected
        $end_month = ($year_filter == $current_year) ? $current_month : 12;
        
        // For each month from January to end_month
        for ($i = 1; $i <= $end_month; $i++) {
            $month_name = $months[$i - 1];
            
            // Skip if student was admitted after this month
            if ($admission_date) {
                if ($admission_year > $year_filter || 
                    ($admission_year == $year_filter && $admission_month > $i)) {
                    continue;
                }
            }
            
            // Skip if student left before this month
            if (!empty($student['left_date'])) {
                try {
                    $left_date = new DateTime($student['left_date']);
                    // Use 1st of current loop month for comparison
                    $billing_date = new DateTime("$year_filter-$i-01");
                    
                    // If billing month starts strictly after left date, skip dues
                    if ($billing_date > $left_date) {
                        continue;
                    }
                } catch (Exception $e) {
                    // Ignore invalid dates
                }
            }

            // Get payment status for this month
            $sql = "SELECT status, amount FROM fee_payments 
                    WHERE student_id = ? AND year = ? AND month = ? 
                    ORDER BY date_paid DESC LIMIT 1";
            $stmt = $conn->prepare($sql);
            $paid_amount = 0;
            $has_payment = false;
            
            if ($stmt) {
                $stmt->bind_param("iss", $student['id'], $year_filter, $month_name);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($row = $result->fetch_assoc()) {
                    $has_payment = true;
                    if ($row['status'] === 'Paid') {
                        $paid_amount = (float)$row['amount'];
                    }
                }
            }

            // Add to total due if payment is missing or insufficient
            if (!$has_payment || $paid_amount < $monthly_fees) {
                $total_due += ($monthly_fees - $paid_amount);
            }
        }

        // Add to dues if there's any amount due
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
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css" />
    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fee Collection - School Management System</title>
    <link rel="stylesheet" href="assets/css/font-awesome-custom.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .radio-group {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .radio-group label {
            display: flex;
            align-items: center;
            margin-right: 20px;
            cursor: pointer;
            font-weight: 500;
        }
        
        .radio-group input[type="radio"] {
            margin-right: 8px;
        }
        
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
        
        /* Status badge for temporary left students */
        .status-badge {
            font-size: 0.8em;
            padding: 2px 6px;
            border-radius: 4px;
            margin-left: 5px;
            font-weight: 600;
        }
        
        .temp-left {
            background-color: #ffc107;
            color: #000;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 600;
            margin-left: 5px;
            display: inline-block;
        }
        
        .perm-left {
            background-color: #dc3545;
            color: #fff;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 600;
            margin-left: 5px;
            display: inline-block;
        }
        
        /* Style for Choices.js dropdown */
        .choices__list--dropdown .choices__item--selectable {
            padding-right: 10px;
        }
        
        @media (max-width: 768px) { 
            .page-header { 
                flex-direction: column; 
                gap: 15px; 
                text-align: center; 
            } 
            .filters-grid { 
                grid-template-columns: 1fr; 
            } 
            .summary-cards { 
                grid-template-columns: 1fr; 
            } 
        }
        
        .btn-print {
            background: white; 
            color: #667eea; 
            font-weight: 600; 
            padding: 8px 15px; 
            border: 2px solid #e1e5e9; 
            border-radius: 8px; 
            display: inline-flex; 
            align-items: center; 
            gap: 8px; 
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        .btn-print:hover {
            background: #f8f9fa;
            border-color: #667eea;
            transform: translateY(-1px);
            box-shadow: 0 4px 6px rgba(102,126,234,0.15);
        }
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
                    <label for="search">Search Student</label>
                    <input type="text" id="search" name="search" class="filter-input" placeholder="Name or GR No" value="<?php echo htmlspecialchars($search_query); ?>" onchange="this.form.submit()">
                </div>
                <div class="filter-group">
                    <label for="month">Month</label>
                    <select id="month" name="month" class="filter-input" onchange="this.form.submit()">
                        <option value="" <?php echo empty($month_filter) ? 'selected' : ''; ?>>All Months</option>
                        <?php 
                        $months = ["January","February","March","April","May","June",
                                 "July","August","September","October","November","December"];
                        foreach ($months as $m): 
                        ?>
                            <option value="<?php echo $m; ?>" <?php echo $month_filter === $m ? 'selected' : ''; ?>>
                                <?php echo $m; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="year">Year</label>
                    <input type="number" id="year" name="year" class="filter-input" value="<?php echo $year_filter; ?>" onchange="this.form.submit()">
                </div>
            </div>
        </form>
    </div>
    <div class="summary-cards">
        <?php if ($month_filter): // Specific month selected ?>
        <!-- Monthly View Cards -->
        <div class="summary-card">
            <div class="summary-number">
                <?php
                // Calculate total paid fees for selected month
                $total_paid = 0;
                $sql = "SELECT SUM(amount) as total FROM fee_payments WHERE year = ? AND month = ? AND status = 'Paid'";
                $stmt = $conn->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param("ss", $year_filter, $month_filter);
                    $stmt->execute();
                    $total_paid = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
                }
                echo 'Rs. ' . number_format($total_paid);
                ?>
            </div>
            <div class="summary-label">Total Paid (<?php echo htmlspecialchars($month_filter) ?>)</div>
        </div>
        <div class="summary-card">
            <div class="summary-number">
                <?php 
                // Count paid records for the selected month
                $paid_count = 0;
                $sql = "SELECT COUNT(*) as count FROM fee_payments WHERE year = ? AND month = ? AND status = 'Paid'";
                $stmt = $conn->prepare($sql);
                if ($stmt) {
                    $stmt->bind_param("ss", $year_filter, $month_filter);
                    $stmt->execute();
                    $paid_count = $stmt->get_result()->fetch_assoc()['count'] ?? 0;
                }
                echo $paid_count;
                ?>
            </div>
            <div class="summary-label">Paid Records</div>
        </div>
        <div class="summary-card">
            <div class="summary-number">
                <?php 
                // Use the count calculated from the dues loop which respects admission/left logic
                echo $unpaid_students_count;
                ?>
            </div>
            <div class="summary-label">Unpaid Students</div>
        </div>
        <?php else: // All Months selected ?>
        <!-- Annual View Cards -->
        <div class="summary-card" style="background: #e8f5e9;">
            <div class="summary-number" style="font-size: 24px; color: #2e7d32;">
                <?php
                // Calculate total collected fees for the year
                $sql = "SELECT SUM(amount) as total FROM fee_payments WHERE year = ? AND status = 'Paid'";
                $stmt = $conn->prepare($sql);
                $total_collected = 0;
                if ($stmt) {
                    $stmt->bind_param("s", $year_filter);
                    $stmt->execute();
                    $total_collected = $stmt->get_result()->fetch_assoc()['total'] ?? 0;
                }
                echo 'Rs. ' . number_format($total_collected);
                ?>
            </div>
            <div class="summary-label" style="font-weight: 600; color: #2e7d32;">Total Collected (<?php echo htmlspecialchars($year_filter) ?>)</div>
        </div>
        <?php endif; ?>
        
        <!-- Total Outstanding Dues Card (Shown in both views) -->
        <div class="summary-card" style="background: <?php echo $month_filter ? '' : '#ffebee;' ?>">
            <div class="summary-number" style="color: <?php echo $month_filter ? '' : '#c62828; font-size: 24px;' ?>">
                <?php
                $total_dues = 0;
                foreach ($dues as $due) {
                    $total_dues += $due['due'];
                }
                echo 'Rs. ' . number_format($total_dues);
                ?>
            </div>
            <div class="summary-label" style="font-weight: <?php echo $month_filter ? 'normal' : '600' ?>; color: <?php echo $month_filter ? '' : '#c62828' ?>">
                Total Outstanding Dues<?php echo $month_filter ? ' (' . htmlspecialchars($month_filter) . ')' : ' (' . htmlspecialchars($year_filter) . ')' ?>
            </div>
        </div>
            <div class="summary-label"></div>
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
<td>
                            <a href="print_fee_receipt.php?id=<?php echo $p['id']; ?>" target="_blank" class="btn-print-receipt" style="background:#222;color:#fff;padding:6px 12px;border-radius:6px;font-size:0.9em;text-decoration:none;font-weight:600;display:inline-flex;align-items:center;gap:5px;margin:2px;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="6 9 6 2 18 2 18 9"></polyline>
                                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                                    <rect x="6" y="14" width="12" height="8"></rect>
                                </svg>
                                Print
                            </a>
                        </td>
                        <td>
                            <div style="display: flex; gap: 5px; justify-content: center;">
                                <button onclick='editPayment(<?php echo htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8'); ?>)' class="btn-action" title="Edit" style="background: #4CAF50; border: none; border-radius: 4px; color: white; padding: 5px 10px; cursor: pointer; font-size: 14px; display: flex; align-items: center; justify-content: center; width: 32px; height: 32px;">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                    </svg>
                                </button>
                                <button onclick="if(confirm('Are you sure you want to delete this payment?')) { deletePayment(<?php echo $p['id']; ?>); }" class="btn-action" title="Delete" style="background: #f44336; border: none; border-radius: 4px; color: white; padding: 5px 10px; cursor: pointer; font-size: 14px; display: flex; align-items: center; justify-content: center; width: 32px; height: 32px;">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="3 6 5 6 21 6"></polyline>
                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                        <line x1="10" y1="11" x2="10" y2="17"></line>
                                        <line x1="14" y1="11" x2="14" y2="17"></line>
                                    </svg>
                                </button>
                            </div>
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
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h3><?php echo $month_filter ? 'Outstanding Dues (' . $month_filter . ' ' . $year_filter . ')' : 'Outstanding Dues (' . $year_filter . ')'; ?></h3>
            <button onclick="printDuesList()" class="btn-print" title="Print this list">
                <i class="fas fa-print"></i> Print Dues List
            </button>
        </div>
        <p style="color: #fff; font-size: 14px; margin: 5px 0 0 0; opacity: 0.9;"><?php echo $month_filter ? 'Students who haven\'t paid their fees for ' . $month_filter : 'Students with outstanding fees across all months'; ?></p>
    </div>
    <div class="table-container" id="outstandingDuesTable">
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
                <label>Student Type</label>
                <div class="radio-group" style="margin-bottom: 10px;">
                    <label style="display: inline-flex; align-items: center; margin-right: 20px; cursor: pointer;">
                        <input type="radio" name="student_type" value="active" checked style="margin-right: 5px;">
                        Active Students
                    </label>
                    <label style="display: inline-flex; align-items: center; cursor: pointer;">
                        <input type="radio" name="student_type" value="left" style="margin-right: 5px;">
                        Left Students
                    </label>
                </div>
                <label for="student_id">Student</label>
                <select name="student" id="student-select" class="form-control" required>
                    <option value="">Select Student</option>
                    <!-- Options will be populated by JavaScript -->
                </select>
                <div id="student-count" style="font-size: 12px; color: #666; margin-top: 5px;">
                    <!-- Count will be updated by JavaScript -->
                </div>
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
    // Inject student data from PHP
    const allStudents = <?php echo json_encode(array_values($dropdown_students)); ?>;

    const modal = document.getElementById('paymentModal');
    const modalTitle = document.getElementById('modalTitle');
    const form = document.getElementById('paymentForm');
    const formAction = document.getElementById('formAction');
    const paymentId = document.getElementById('paymentId');
    const studentSelectElement = document.getElementById('student-select');
    const studentTypeRadios = document.querySelectorAll('input[name="student_type"]');
    const studentCountElement = document.getElementById('student-count');
    
    let studentChoices = null;

    // Initialize Choices.js
    function initChoices() {
        if (studentSelectElement) {
            studentChoices = new Choices(studentSelectElement, {
                searchEnabled: true,
                removeItemButton: true,
                placeholder: true,
                placeholderValue: 'Select a student',
                searchPlaceholderValue: 'Search for a student',
                searchResultLimit: 100,
                shouldSort: true,
                itemSelectText: 'Press to select',
            });
        }
    }

    // Filter and update dropdown
    function filterStudents() {
        if (!studentChoices) return;

        const selectedType = document.querySelector('input[name="student_type"]:checked').value;
        const filteredStudents = [];
        let activeCount = 0;
        let leftCount = 0;
        let tempLeftCount = 0;

        // Reset to empty first (keeping placeholder)
        studentChoices.clearStore();
        
        const choicesData = [];

        // Always add placeholder/default option logic if needed, 
        // Filter students
        allStudents.forEach(student => {
            const type = student.student_type || 'active'; // Default to active if missing
            let shouldShow = false;

            // Strict filtering logic
            if (selectedType === 'active') {
                // If active is selected, SHOW ONLY active
                if (type === 'active') {
                    shouldShow = true;
                    activeCount++;
                }
            } else {
                // If left is selected, SHOW ONLY left
                if (type === 'left') {
                    shouldShow = true;
                    leftCount++;
                }
            }
            
            // Log for debugging (remove in production)
            // console.log(`Student: ${student.name}, Type: ${type}, Selected: ${selectedType}, Show: ${shouldShow}`);

            if (shouldShow) {
                const label = `${student.name} (GR: ${student.gr_no})`;
                choicesData.push({
                    value: student.id.toString(),
                    label: label,
                    selected: false,
                    disabled: false,
                    customProperties: {
                        description: student.course,
                        type: type
                    }
                });
            }
        });
        
        // Debug
        console.log(`Filtering for ${selectedType}: Found ${choicesData.length} matches.`);

        // Force clear and update
        studentChoices.clearStore();
        studentChoices.setChoices(choicesData, 'value', 'label', true);

        // Sort alphabetically
        // (Choices.js might do this automatically based on config, but ensuring clean slate)
        
        // Update Count Text
        if (selectedType === 'active') {
            studentCountElement.textContent = `Showing: ${choicesData.length} active students`;
        } else {
            const totalShown = leftCount + tempLeftCount;
            // Ensure friendly text if 0
            if (totalShown === 0) {
                 studentCountElement.textContent = `No left students found.`;
            } else {
                 const leftText = leftCount > 0 ? `${leftCount} left` : '';
                 const tempLeftText = tempLeftCount > 0 ? `${tempLeftCount} temporary left` : '';
                 const separator = (leftCount > 0 && tempLeftCount > 0) ? ', ' : '';
                 studentCountElement.textContent = `Showing: ${totalShown} students (${leftText}${separator}${tempLeftText})`;
            }
        }
    }

    // Event Listeners
    studentTypeRadios.forEach(radio => {
        radio.addEventListener('change', filterStudents);
    });

    document.addEventListener('DOMContentLoaded', function() {
        initChoices();
        // Don't run filterStudents immediately on load if modal is hidden, 
        // wait for modal open or just init once.
        // But we need to prepopulate it at least once.
        filterStudents();
    });

    function openModal() {
        form.reset();
        modalTitle.textContent = 'Record New Payment';
        formAction.value = 'pay_fee';
        paymentId.value = '';
        modal.style.display = 'block';
        
        // Reset to Active students by default when opening new
        document.querySelector('input[name="student_type"][value="active"]').checked = true;
        filterStudents();
    }

    function closeModal() {
        modal.style.display = 'none';
    }

    function editPayment(payment) {
        form.reset();
        modalTitle.textContent = 'Edit Payment';
        formAction.value = 'edit';
        paymentId.value = payment.id;
        
        // Check if student is active or left to set radio button
        // We need to find the student in our allStudents array
        const student = allStudents.find(s => s.id == payment.student_id);
        if (student) {
            const type = student.student_type || 'active';
            const radioValue = (type === 'active') ? 'active' : 'left';
            document.querySelector(`input[name="student_type"][value="${radioValue}"]`).checked = true;
            
            // Re-filter options so the correct student is available to be selected
            filterStudents();
        }

        // Now set the fields
        // We need to wait for Choices to update, but sticking it in the execution flow usually works 
        // because setChoices is synchronous in standard usage, 
        // but let's set value using Choices API
        if (studentChoices) {
            studentChoices.setChoiceByValue(payment.student_id.toString());
        }
        
        // Set other form fields
        document.getElementById('amount').value = payment.amount;
        document.getElementById('month').value = payment.month;
        document.getElementById('year').value = payment.year;
        document.getElementById('date_paid').value = payment.date_paid;
        document.getElementById('status').value = payment.status || 'Paid';
        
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
    function printDuesList() {
        try {
            const tableContainer = document.getElementById('outstandingDuesTable');
            if (!tableContainer) {
                console.error('Print Error: Table container not found');
                alert('Error: Could not find the dues table to print.');
                return;
            }
            
            const tableContent = tableContainer.innerHTML;
            const titleElement = document.querySelector('.fee-table:last-of-type h3');
            const titleText = titleElement ? titleElement.textContent : 'Outstanding Dues';
            
            const printWindow = window.open('', '_blank', 'height=600,width=800,scrollbars=yes');
            if (!printWindow) {
                alert('Please allow popups for this site to print.');
                return;
            }

            printWindow.document.write('<!DOCTYPE html><html><head><title>Print Dues List</title>');
            printWindow.document.write('<style>');
            printWindow.document.write('body { font-family: "Poppins", sans-serif; padding: 20px; color: #333; }');
            printWindow.document.write('h2 { text-align: center; color: #333; margin-bottom: 20px; border-bottom: 2px solid #667eea; padding-bottom: 10px; }');
            printWindow.document.write('table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 12px; }');
            printWindow.document.write('th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }');
            printWindow.document.write('th { background-color: #f2f2f2; font-weight: 600; -webkit-print-color-adjust: exact; print-color-adjust: exact; }');
            printWindow.document.write('.no-data { text-align: center; padding: 20px; color: #666; font-style: italic; }');
            printWindow.document.write('@media print { body { -webkit-print-color-adjust: exact; } th { background-color: #f2f2f2 !important; } }');
            printWindow.document.write('</style>');
            
            // Add font link
            printWindow.document.write('<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">');
            
            printWindow.document.write('</head><body>');
            printWindow.document.write('<h2>' + titleText + '</h2>');
            printWindow.document.write(tableContent);
            printWindow.document.write('</body></html>');
            
            printWindow.document.close();
            
            // Wait for content (and font) to load
            setTimeout(() => {
                if (printWindow) {
                    printWindow.focus();
                    printWindow.print();
                    // Optional: Close after print. Some users prefer to keep it open.
                    // printWindow.close();
                }
            }, 1000);
        } catch (e) {
            console.error('Print function error:', e);
            alert('An error occurred while trying to print. Please check console.');
        }
    }
</script>

<!-- Fallback for when Choices.js fails to load -->
<noscript>
  <style>
    /* Hide the enhanced select if JS is disabled */
    .choices { display: none; }
    #student-select { display: block !important; }
  </style>
</noscript>
</body>
</html> 