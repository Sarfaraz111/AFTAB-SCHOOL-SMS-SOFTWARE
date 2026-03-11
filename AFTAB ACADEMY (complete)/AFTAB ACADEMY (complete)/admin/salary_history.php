<?php
session_start();
require_once '../database/config.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';

// Get teachers for dropdown
$teachers_result = $conn->query("SELECT id, name, salary FROM teachers ORDER BY name");
$teachers = [];
$teacher_salary_map = [];
while ($row = $teachers_result->fetch_assoc()) {
    $teachers[] = $row;
    $teacher_salary_map[$row['id']] = $row['salary'];
}

// Handle add salary payment
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add_salary') {
        $teacher_id = $_POST['teacher_id'];
        $amount = $_POST['amount'];
        $month = $_POST['month'];
        $year = $_POST['year'];
        $payment_date = $_POST['payment_date'];

        if (!$teacher_id || !$amount || !$month || !$year || !$payment_date) {
            $error = "All fields are required.";
        } elseif (!is_numeric($amount) || $amount <= 0) {
            $error = "Amount must be a positive number.";
        } else {
            $sql = "INSERT INTO salary_history (teacher_id, amount, month, year, payment_date) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("idsss", $teacher_id, $amount, $month, $year, $payment_date);
            if ($stmt->execute()) {
                $success = "Salary payment added successfully!";
            } else {
                $error = "Error adding salary payment: " . $conn->error;
            }
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'edit_salary') {
        $id = $_POST['id'];
        $amount = $_POST['amount'];
        $payment_date = $_POST['payment_date'];
        if (!$id || !$amount || !$payment_date) {
            $error = "All fields are required for editing.";
        } elseif (!is_numeric($amount) || $amount <= 0) {
            $error = "Amount must be a positive number.";
        } else {
            $sql = "UPDATE salary_history SET amount = ?, payment_date = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("dsi", $amount, $payment_date, $id);
            if ($stmt->execute()) {
                $success = "Salary payment updated successfully!";
            } else {
                $error = "Error updating salary payment: " . $conn->error;
            }
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'delete_salary') {
        $id = $_POST['id'];
        if (!$id) {
            $error = "Invalid delete request.";
        } else {
            $sql = "DELETE FROM salary_history WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $success = "Salary payment deleted successfully!";
            } else {
                $error = "Error deleting salary payment: " . $conn->error;
            }
        }
    }
}

// Filters
$filter_teacher = $_GET['teacher_id'] ?? '';
$filter_year = $_GET['year'] ?? date('Y');
$filter_month = $_GET['month'] ?? '';

$where = [];
$params = [];
$types = '';
if ($filter_teacher) {
    $where[] = 'teacher_id = ?';
    $params[] = $filter_teacher;
    $types .= 'i';
}
if ($filter_year) {
    $where[] = 'year = ?';
    $params[] = $filter_year;
    $types .= 'i';
}
if ($filter_month) {
    $where[] = 'month = ?';
    $params[] = $filter_month;
    $types .= 's';
}
$where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT s.*, t.name as teacher_name, t.salary as teacher_salary FROM salary_history s JOIN teachers t ON s.teacher_id = t.id $where_clause ORDER BY s.year DESC, s.month DESC, s.payment_date DESC";
$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$salary_history = $stmt->get_result();

// Get years and months for filter
$years_result = $conn->query("SELECT DISTINCT year FROM salary_history ORDER BY year DESC");
$years = [];
while ($row = $years_result->fetch_assoc()) {
    $years[] = $row['year'];
}
$months = ["January","February","March","April","May","June","July","August","September","October","November","December"];

// Calculate remaining payment for each teacher/month/year
$remaining_map = [];
if ($filter_teacher && $filter_year) {
    $teacher_ids = $filter_teacher ? [$filter_teacher] : array_column($teachers, 'id');
    $month_filter = $filter_month ? "AND month = '" . $conn->real_escape_string($filter_month) . "'" : '';
    foreach ($teacher_ids as $tid) {
        foreach ($months as $m) {
            if ($filter_month && $m !== $filter_month) continue;
            $salary = $teacher_salary_map[$tid] ?? 0;
            $sql = "SELECT SUM(amount) as paid FROM salary_history WHERE teacher_id = $tid AND year = $filter_year AND month = '$m'";
            $res = $conn->query($sql);
            $paid = 0;
            if ($res && $row = $res->fetch_assoc()) {
                $paid = $row['paid'] ?? 0;
            }
            $remaining_map[$tid][$m] = $salary - $paid;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salary History - School Management System</title>
    <link rel="stylesheet" href="assets/css/font-awesome-custom.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f8f9fa; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .page-header { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
        .page-title { color: #333; font-size: 24px; font-weight: 600; }
        .add-btn { background: linear-gradient(135deg, #f093fb, #f5576c); color: white; padding: 12px 25px; border: none; border-radius: 10px; text-decoration: none; font-weight: 500; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; }
        .add-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(240,147,251,0.3); color: white; }
        .filters-section { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); margin-bottom: 25px; }
        .filters-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; align-items: end; }
        .filter-group { display: flex; flex-direction: column; }
        .filter-group label { margin-bottom: 8px; color: #333; font-weight: 500; font-size: 14px; }
        .filter-input { padding: 12px 15px; border: 2px solid #e1e5e9; border-radius: 10px; font-size: 14px; transition: all 0.3s ease; }
        .filter-input:focus { outline: none; border-color: #f093fb; box-shadow: 0 0 0 3px rgba(240,147,251,0.1); }
        .filter-btn { background: #f093fb; color: white; border: none; padding: 12px 25px; border-radius: 10px; cursor: pointer; font-weight: 500; transition: all 0.3s ease; }
        .filter-btn:hover { background: #f5576c; transform: translateY(-2px); }
        .salary-table { background: white; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); overflow: hidden; }
        .table-header { background: linear-gradient(135deg, #f093fb, #f5576c); color: white; padding: 20px; }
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
        .status-paid { background: #d4edda; color: #155724; padding: 5px 12px; border-radius: 20px; font-weight: 600; font-size: 0.9em; }
        .status-partial { background: #fff3cd; color: #856404; padding: 5px 12px; border-radius: 20px; font-weight: 600; font-size: 0.9em; }
        .status-unpaid { background: #f8d7da; color: #721c24; padding: 5px 12px; border-radius: 20px; font-weight: 600; font-size: 0.9em; }
        .edit-btn { background: #4facfe; color: white; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 500; margin-left: 5px; transition: all 0.3s ease; }
        .edit-btn:hover { background: #007bff; }
        .delete-btn { background: #e3342f; color: white; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 500; margin-left: 5px; transition: all 0.3s ease; }
        /* Modal Styles */
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); }
        .modal-content { background-color: white; margin: 10% auto; padding: 30px; border-radius: 15px; width: 90%; max-width: 500px; position: relative; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .modal-title { font-size: 18px; font-weight: 600; color: #333; }
        .close { color: #aaa; font-size: 28px; font-weight: bold; cursor: pointer; }
        .close:hover { color: #000; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #333; font-weight: 500; }
        .form-control { width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 14px; }
        .form-control:focus { outline: none; border-color: #f093fb; }
        .modal-buttons { display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px; }
        .btn-cancel { background: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; }
        .btn-save { background: #f093fb; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; }
        @media (max-width: 768px) { .page-header { flex-direction: column; gap: 15px; text-align: center; } .filters-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div style="position: absolute; top: 20px; right: 40px; z-index: 1000;">
    <a href="dashboard.php" class="btn-dashboard" style="background: #667eea; color: #fff; padding: 10px 22px; border-radius: 8px; font-weight: 600; text-decoration: none; box-shadow: 0 2px 8px rgba(102,126,234,0.08);">Back to Dashboard</a>
</div>
<div class="container">
    <div class="page-header">
        <h1 class="page-title"><i class="fas fa-money-check-alt"></i> Salary History</h1>
        <button class="add-btn" onclick="openModal()"><i class="fas fa-plus"></i> Add Payment</button>
    </div>
    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
    <div class="filters-section">
        <form method="GET" action="">
            <div class="filters-grid">
                <div class="filter-group">
                    <label for="teacher_id">Teacher</label>
                    <select id="teacher_id" name="teacher_id" class="filter-input">
                        <option value="">All Teachers</option>
                        <?php foreach ($teachers as $t): ?>
                            <option value="<?php echo $t['id']; ?>" <?php if ($filter_teacher == $t['id']) echo 'selected'; ?>><?php echo htmlspecialchars($t['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="year">Year</label>
                    <select id="year" name="year" class="filter-input">
                        <option value="">All Years</option>
                        <?php foreach ($years as $y): ?>
                            <option value="<?php echo $y; ?>" <?php if ($filter_year == $y) echo 'selected'; ?>><?php echo $y; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="month">Month</label>
                    <select id="month" name="month" class="filter-input">
                        <option value="">All Months</option>
                        <?php foreach ($months as $m): ?>
                            <option value="<?php echo $m; ?>" <?php if ($filter_month == $m) echo 'selected'; ?>><?php echo $m; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <button type="submit" class="filter-btn"><i class="fas fa-search"></i> Filter</button>
                </div>
            </div>
        </form>
    </div>
    <div class="salary-table">
        <div class="table-header"><h3>Salary Payments (<?php echo $salary_history->num_rows; ?> records)</h3></div>
        <div class="table-container">
            <?php if ($salary_history->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Teacher</th>
                        <th>Month</th>
                        <th>Year</th>
                        <th>Amount</th>
                        <th>Payment Date</th>
                        <th>Remaining</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $salary_history->fetch_assoc()):
                        $salary = $row['teacher_salary'];
                        $paid = 0;
                        $sql_paid = "SELECT SUM(amount) as paid FROM salary_history WHERE teacher_id = {$row['teacher_id']} AND year = '{$row['year']}' AND month = '{$row['month']}'";
                        $res_paid = $conn->query($sql_paid);
                        if ($res_paid && $r = $res_paid->fetch_assoc()) {
                            $paid = $r['paid'] ?? 0;
                        }
                        $remaining = $salary - $paid;
                        if ($remaining <= 0) {
                            $status = '<span class="status-paid">Paid</span>';
                        } elseif ($paid > 0 && $remaining > 0) {
                            $status = '<span class="status-partial">Partial</span>';
                        } else {
                            $status = '<span class="status-unpaid">Unpaid</span>';
                        }
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['teacher_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['month']); ?></td>
                        <td><?php echo htmlspecialchars($row['year']); ?></td>
                        <td>Rs. <?php echo number_format($row['amount']); ?></td>
                        <td><?php echo date('d M Y', strtotime($row['payment_date'])); ?></td>
                        <td>Rs. <?php echo number_format(max($remaining,0)); ?></td>
                        <td><?php echo $status; ?></td>
                        <td>
                            <button class="edit-btn" onclick="openEditModal(<?php echo $row['id']; ?>, '<?php echo $row['amount']; ?>', '<?php echo $row['payment_date']; ?>')"><i class="fas fa-edit"></i> Edit</button>
                            <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this salary payment?');">
                                <input type="hidden" name="action" value="delete_salary">
                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                <button type="submit" class="delete-btn" style="background:#e3342f;color:#fff;border:none;padding:6px 14px;border-radius:6px;cursor:pointer;margin-left:6px;"><i class="fas fa-trash"></i> Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="no-data"><i class="fas fa-money-check-alt"></i><h3>No salary payments found</h3></div>
            <?php endif; ?>
        </div>
    </div>
</div>
<!-- Add Payment Modal -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Add Salary Payment</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="add_salary">
            <div class="form-group">
                <label for="teacher_id_modal">Teacher</label>
                <select id="teacher_id_modal" name="teacher_id" class="form-control" required>
                    <option value="">Select Teacher</option>
                    <?php foreach ($teachers as $t): ?>
                        <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="amount">Amount (Rs.)</label>
                <input type="number" id="amount" name="amount" class="form-control" required min="0" step="0.01">
            </div>
            <div class="form-group">
                <label for="month">Month</label>
                <select id="month" name="month" class="form-control" required>
                    <?php foreach ($months as $m): ?>
                        <option value="<?php echo $m; ?>"><?php echo $m; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="year">Year</label>
                <input type="number" id="year_modal" name="year" class="form-control" required min="2000" max="<?php echo date('Y')+1; ?>" value="<?php echo date('Y'); ?>">
            </div>
            <div class="form-group">
                <label for="payment_date">Payment Date</label>
                <input type="date" id="payment_date" name="payment_date" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="modal-buttons">
                <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn-save">Save Payment</button>
            </div>
        </form>
    </div>
</div>
<!-- Edit Payment Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Edit Salary Payment</h3>
            <span class="close" onclick="closeEditModal()">&times;</span>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="edit_salary">
            <input type="hidden" id="edit_id" name="id">
            <div class="form-group">
                <label for="edit_amount">Amount (Rs.)</label>
                <input type="number" id="edit_amount" name="amount" class="form-control" required min="0" step="0.01">
            </div>
            <div class="form-group">
                <label for="edit_payment_date">Payment Date</label>
                <input type="date" id="edit_payment_date" name="payment_date" class="form-control" required>
            </div>
            <div class="modal-buttons">
                <button type="button" class="btn-cancel" onclick="closeEditModal()">Cancel</button>
                <button type="submit" class="btn-save">Update Payment</button>
            </div>
        </form>
    </div>
</div>
<script>
function openModal() { document.getElementById('addModal').style.display = 'block'; }
function closeModal() { document.getElementById('addModal').style.display = 'none'; }
window.onclick = function(event) {
    var addModal = document.getElementById('addModal');
    var editModal = document.getElementById('editModal');
    if (event.target === addModal) { addModal.style.display = 'none'; }
    if (event.target === editModal) { editModal.style.display = 'none'; }
}
function openEditModal(id, amount, payment_date) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_amount').value = amount;
    document.getElementById('edit_payment_date').value = payment_date;
    document.getElementById('editModal').style.display = 'block';
}
function closeEditModal() { document.getElementById('editModal').style.display = 'none'; }
</script>
</body>
</html> 