<?php
session_start();
require_once '../database/config.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Test database connection
if (!$conn) {
    die("Database connection failed");
}
echo "<!-- Database connection successful -->";

// Handle form submissions (add/edit/delete expense)
$success = '';
$error = '';

// Filters
$months = ["All Months", "January","February","March","April","May","June","July","August","September","October","November","December"];
$filterMonth = $_GET['month'] ?? 'All Months';
$filterYear = isset($_GET['year']) && $_GET['year'] !== '' ? (int)$_GET['year'] : (int)date('Y');

// Create expenses table if not exists with all necessary fields
try {
    $conn->query("CREATE TABLE IF NOT EXISTS expenses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        amount DECIMAL(10,2) NOT NULL,
        category VARCHAR(100) NOT NULL,
        description TEXT,
        month VARCHAR(20) NOT NULL,
        year INT NOT NULL,
        paid_date DATE,
        date_incurred DATE DEFAULT CURRENT_DATE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    echo "<!-- Expenses table created/verified successfully -->";
} catch (Exception $e) {
    echo "<!-- Error with expenses table: " . $e->getMessage() . " -->";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add_expense') {
        $amount = floatval($_POST['amount']);
        $category = trim($_POST['category']);
        $description = trim($_POST['description']);
        $month = trim($_POST['month']);
        $year = intval($_POST['year']);
        $paid_date = trim($_POST['paid_date']);

        if ($amount > 0 && !empty($category) && !empty($month) && $year > 0) {
            try {
                $date_incurred = date('Y-m-d'); // Current date as default

                $stmt = $conn->prepare("INSERT INTO expenses (amount, category, description, month, year, paid_date, date_incurred) VALUES (?, ?, ?, ?, ?, ?, ?)");
                if ($stmt) {
                    $stmt->bind_param("dssssss", $amount, $category, $description, $month, $year, $paid_date, $date_incurred);
                    if ($stmt->execute()) {
                        $success = 'Expense added successfully!';
                        echo "<!-- Expense inserted successfully -->";
                    } else {
                        $error = 'Failed to add expense. Database error: ' . $stmt->error;
                        echo "<!-- Database error: " . $stmt->error . " -->";
                    }
                    $stmt->close();
                } else {
                    $error = 'Database error: Unable to prepare statement. ' . $conn->error;
                    echo "<!-- Prepare error: " . $conn->error . " -->";
                }
            } catch (Exception $e) {
                $error = 'Database error: ' . $e->getMessage();
                echo "<!-- Exception: " . $e->getMessage() . " -->";
            }
        } else {
            $error = 'Please fill all required fields with valid data. Amount must be greater than 0.';
            echo "<!-- Validation error: amount=$amount, category='$category', month='$month', year=$year -->";
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'edit_expense') {
        $expense_id = intval($_POST['expense_id']);
        $amount = floatval($_POST['amount']);
        $category = trim($_POST['category']);
        $description = trim($_POST['description']);
        $month = trim($_POST['month']);
        $year = intval($_POST['year']);
        $paid_date = trim($_POST['paid_date']);

        if ($expense_id > 0 && $amount > 0 && !empty($category) && !empty($month) && $year > 0) {
            try {
                $stmt = $conn->prepare("UPDATE expenses SET amount=?, category=?, description=?, month=?, year=?, paid_date=? WHERE id=?");
                if ($stmt) {
                    $stmt->bind_param("dsssssi", $amount, $category, $description, $month, $year, $paid_date, $expense_id);
                    if ($stmt->execute()) {
                        $success = 'Expense updated successfully!';
                    } else {
                        $error = 'Failed to update expense. Database error: ' . $stmt->error;
                    }
                    $stmt->close();
                } else {
                    $error = 'Database error: Unable to prepare statement. ' . $conn->error;
                }
            } catch (Exception $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        } else {
            $error = 'Please fill all required fields with valid data.';
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'delete_expense') {
        $expense_id = intval($_POST['expense_id']);

        if ($expense_id > 0) {
            try {
                $stmt = $conn->prepare("DELETE FROM expenses WHERE id=?");
                if ($stmt) {
                    $stmt->bind_param("i", $expense_id);
                    if ($stmt->execute()) {
                        $success = 'Expense deleted successfully!';
                    } else {
                        $error = 'Failed to delete expense. Database error: ' . $stmt->error;
                    }
                    $stmt->close();
                } else {
                    $error = 'Database error: Unable to prepare statement. ' . $conn->error;
                }
            } catch (Exception $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        } else {
            $error = 'Invalid expense ID.';
        }
    }
}
    // ... Edit/Delete logic can be added here ...
// Fetch expenses for selected month/year
try {
    $sql = "SELECT * FROM expenses";
    $params = [];
    $types = "";

    $whereClauses = [];
    if ($filterMonth !== 'All Months') {
        $whereClauses[] = "month = ?";
        $params[] = $filterMonth;
        $types .= "s";
    }
    $whereClauses[] = "year = ?";
    $params[] = $filterYear;
    $types .= "i";
    
    if (!empty($whereClauses)) {
        $sql .= " WHERE " . implode(" AND ", $whereClauses);
    }
    $sql .= " ORDER BY COALESCE(paid_date, STR_TO_DATE(CONCAT('1 ', month, ' ', year), '%e %M %Y')) DESC, id DESC";

    $stmtExpenses = $conn->prepare($sql);
    if ($stmtExpenses) {
        if (!empty($params)) {
            $stmtExpenses->bind_param($types, ...$params);
        }
        $stmtExpenses->execute();
        $expenses = $stmtExpenses->get_result();
        $stmtExpenses->close();
        echo "<!-- Expenses fetched successfully -->";
    } else {
        $expenses = [];
        echo "<!-- Failed to prepare expenses query: " . $conn->error . " -->";
    }
} catch (Exception $e) {
    $error = 'Database error: Unable to fetch expenses. ' . $e->getMessage();
    $expenses = [];
    echo "<!-- Exception fetching expenses: " . $e->getMessage() . " -->";
}

// Calculate totals for selected month/year
// Outcome (Expenses)
try {
    $sqlOutcome = "SELECT SUM(amount) as total FROM expenses";
    $paramsOutcome = [];
    $typesOutcome = "";

    $whereClauses = [];
    if ($filterMonth !== 'All Months') {
        $whereClauses[] = "month = ?";
        $paramsOutcome[] = $filterMonth;
        $typesOutcome .= "s";
    }
    $whereClauses[] = "year = ?";
    $paramsOutcome[] = $filterYear;
    $typesOutcome .= "i";
    
    if (!empty($whereClauses)) {
        $sqlOutcome .= " WHERE " . implode(" AND ", $whereClauses);
    }

    $stmtOutcome = $conn->prepare($sqlOutcome);
    if ($stmtOutcome) {
        if (!empty($paramsOutcome)) {
            $stmtOutcome->bind_param($typesOutcome, ...$paramsOutcome);
        }
        $stmtOutcome->execute();
        $outcome_result = $stmtOutcome->get_result();
        $outcome = ($outcome_result && $row = $outcome_result->fetch_assoc()) ? $row['total'] ?? 0 : 0;
        $stmtOutcome->close();
    } else {
        $outcome = 0;
    }
} catch (Exception $e) {
    $error = 'Database error: Unable to calculate outcome. ' . $e->getMessage();
    $outcome = 0;
}

// Income (Student Fees) for selected month/year
try {
    $sqlIncome = "SELECT SUM(amount) as total FROM fee_payments";
    $paramsIncome = [];
    $typesIncome = "";

    $whereClauses = [];
    if ($filterMonth !== 'All Months') {
        $whereClauses[] = "MONTHNAME(date_paid) = ?";
        $paramsIncome[] = $filterMonth;
        $typesIncome .= "s";
    }
    $whereClauses[] = "YEAR(date_paid) = ?";
    $paramsIncome[] = $filterYear;
    $typesIncome .= "i";
    
    if (!empty($whereClauses)) {
        $sqlIncome .= " WHERE " . implode(" AND ", $whereClauses);
    }

    $stmtIncome = $conn->prepare($sqlIncome);
    if ($stmtIncome) {
        if (!empty($paramsIncome)) {
            $stmtIncome->bind_param($typesIncome, ...$paramsIncome);
        }
        $stmtIncome->execute();
        $income_result = $stmtIncome->get_result();
        $income = ($income_result && $row = $income_result->fetch_assoc()) ? $row['total'] ?? 0 : 0;
        $stmtIncome->close();
    } else {
        $income = 0;
    }
} catch (Exception $e) {
    $error = 'Database error: Unable to calculate income. ' . $e->getMessage();
    $income = 0;
}

// Salary (Outcome) - Auto-calculate for current month
try {
    $sqlSalary = "SELECT SUM(amount) as total FROM salary_history";
    $paramsSalary = [];
    $typesSalary = "";

    $whereClauses = [];
    if ($filterMonth !== 'All Months') {
        $whereClauses[] = "month = ?";
        $paramsSalary[] = $filterMonth;
        $typesSalary .= "s";
    }
    $whereClauses[] = "year = ?";
    $paramsSalary[] = $filterYear;
    $typesSalary .= "i";
    
    if (!empty($whereClauses)) {
        $sqlSalary .= " WHERE " . implode(" AND ", $whereClauses);
    }

    $stmtSalary = $conn->prepare($sqlSalary);
    if ($stmtSalary) {
        if (!empty($paramsSalary)) {
            $stmtSalary->bind_param($typesSalary, ...$paramsSalary);
        }
        $stmtSalary->execute();
        $salary_result = $stmtSalary->get_result();
        $salary = ($salary_result && $row = $salary_result->fetch_assoc()) ? $row['total'] ?? 0 : 0;
        $stmtSalary->close();
    } else {
        $salary = 0;
    }
} catch (Exception $e) {
    $error = 'Database error: Unable to calculate salary. ' . $e->getMessage();
    $salary = 0;
}

$outcome += $salary;
$profit = $income - $outcome;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Expenses & Financial Report</title>
    <link rel="stylesheet" href="assets/css/font-awesome-custom.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f8f9fa; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .page-header { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
        .page-title { color: #333; font-size: 24px; font-weight: 600; }
        .smart-cards { display: flex; gap: 20px; margin-bottom: 30px; }
        .card { flex: 1; background: white; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); padding: 30px; text-align: center; }
        .card .icon { font-size: 2.5em; margin-bottom: 10px; }
        .card.outcome { border-left: 6px solid #e3342f; }
        .card.income { border-left: 6px solid #38c172; }
        .card.profit { border-left: 6px solid #f093fb; }
        .card .label { font-size: 1.1em; color: #888; }
        .card .value { font-size: 2em; font-weight: 700; margin-top: 8px; }
        .actions { display: flex; gap: 8px; }
        .btn { padding: 7px 15px; border-radius: 7px; border: none; cursor: pointer; font-weight: 500; }
        .btn-edit { background: #4facfe; color: white; }
        .btn-delete { background: #e3342f; color: white; }
        .expense-form { background: #fff; padding: 20px; border-radius: 12px; margin-bottom: 30px; box-shadow: 0 4px 16px rgba(0,0,0,0.06); }
        .expense-table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 16px rgba(0,0,0,0.07); }
        .expense-table th, .expense-table td { padding: 14px; border-bottom: 1px solid #eee; text-align: left; }
        .expense-table th { background: #f8f9fa; font-weight: 600; color: #333; }
        .expense-table tr:last-child td { border-bottom: none; }
        @media (max-width: 900px) { .smart-cards { flex-direction: column; } }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            animation: fadeIn 0.3s ease;
        }

        .modal.show {
            display: block;
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 0;
            border-radius: 15px;
            width: 90%;
            max-width: 600px;
            position: relative;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            animation: slideIn 0.3s ease;
        }

        @keyframes fadeIn {
            from {opacity: 0;}
            to {opacity: 1;}
        }

        @keyframes slideIn {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 20px 25px;
            border-radius: 15px 15px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-title {
            font-size: 18px;
            font-weight: 600;
            margin: 0;
        }

        .close {
            color: white;
            font-size: 24px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
        }

        .close:hover {
            background: rgba(255,255,255,0.3);
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .modal-buttons {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .btn-cancel {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-cancel:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .btn-confirm {
            background: #667eea;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-confirm:hover {
            background: #5a6fd8;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
<div class="container">
        <div class="page-header">
        <h1 class="page-title"><i class="fas fa-wallet"></i> Expenses & Financial Report</h1>
        <div style="display:flex;gap:10px;align-items:center;">
            <form method="GET" action="" style="display:flex;gap:10px;align-items:center;">
                <select name="month" class="filter-input" style="padding:8px 12px;border:1px solid #e1e5e9;border-radius:8px;">
                    <?php foreach ($months as $m): ?>
                        <option value="<?php echo $m; ?>" <?php if ($filterMonth === $m) echo 'selected'; ?>><?php echo $m; ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="number" name="year" value="<?php echo $filterYear; ?>" min="2000" max="<?php echo date('Y')+1; ?>" style="padding:8px 12px;border:1px solid #e1e5e9;border-radius:8px;width:110px;">
                <button type="submit" class="btn" style="background:#667eea;color:#fff;">Apply</button>
            </form>
            <a href="monthly_dues.php" class="btn" style="background:#667eea;color:#fff;padding:10px 16px;border-radius:8px;text-decoration:none;font-weight:600;display:inline-flex;align-items:center;gap:8px;"><i class="fas fa-list-check"></i> Monthly Dues</a>
        </div>
    </div>
    <div class="smart-cards">
        <div class="card outcome">
            <div class="icon"><i class="fas fa-arrow-circle-up"></i></div>
            <div class="label">Outcome (Total Expenses + Salary)</div>
            <div class="value">Rs. <?php echo number_format($outcome); ?></div>
        </div>
        <div class="card income">
            <div class="icon"><i class="fas fa-arrow-circle-down"></i></div>
            <div class="label">Income (Student Fees)</div>
            <div class="value">Rs. <?php echo number_format($income); ?></div>
        </div>
        <div class="card profit">
            <div class="icon"><i class="fas fa-chart-line"></i></div>
            <div class="label">Profit</div>
            <div class="value">Rs. <?php echo number_format($profit); ?></div>
        </div>
    </div>
    <?php
    // Monthly dues total card
    @$conn->query("CREATE TABLE IF NOT EXISTS monthly_dues (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        category VARCHAR(100) DEFAULT NULL,
        notes TEXT DEFAULT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $duesRes = $conn->query("SELECT SUM(amount) total FROM monthly_dues WHERE is_active = 1");
    $monthlyDuesTotal = ($duesRes && $r = $duesRes->fetch_assoc()) ? floatval($r['total'] ?? 0) : 0;
    ?>
    <div class="smart-cards" style="margin-top: -10px;">
        <div class="card" style="border-left:6px solid #ff9f43;">
            <div class="icon" style="color:#ff9f43"><i class="fas fa-receipt"></i></div>
            <div class="label">Monthly Dues (Active)</div>
            <div class="value">Rs. <?php echo number_format($monthlyDuesTotal); ?></div>
        </div>
    </div>
    <div class="expense-form">
        <form method="POST">
            <input type="hidden" name="action" value="add_expense">
            <div style="display:flex;gap:15px;flex-wrap:wrap;align-items:center;">
                <input type="number" name="amount" placeholder="Amount (Rs.)" required min="0" step="0.01" style="flex:1;padding:10px;border-radius:7px;border:1px solid #ddd;">
                <input type="text" name="category" placeholder="Category (e.g. Utilities)" required style="flex:1;padding:10px;border-radius:7px;border:1px solid #ddd;">
                <input type="text" name="description" placeholder="Description" style="flex:2;padding:10px;border-radius:7px;border:1px solid #ddd;">
                <select name="month" required style="flex:1;padding:10px;border-radius:7px;border:1px solid #ddd;">
                    <?php foreach ($months as $m): ?><option value="<?php echo $m; ?>" <?php if ($m == $filterMonth) echo 'selected'; ?>><?php echo $m; ?></option><?php endforeach; ?>
                </select>
                <input type="number" name="year" required min="2000" max="<?php echo date('Y')+1; ?>" value="<?php echo $filterYear; ?>" style="flex:1;padding:10px;border-radius:7px;border:1px solid #ddd;">
                <input type="date" name="paid_date" value="<?php echo date('Y-m-d'); ?>" style="flex:1;padding:10px;border-radius:7px;border:1px solid #ddd;">
                <button type="submit" class="btn" style="background:#38c172;color:#fff;">Add Expense</button>
            </div>
        </form>
        <?php if ($success): ?><div style="margin-top:10px;color:#38c172;"><?php echo $success; ?></div><?php endif; ?>
        <?php if ($error): ?><div style="margin-top:10px;color:#e3342f;"><?php echo $error; ?></div><?php endif; ?>
    </div>
    <table class="expense-table">
        <thead>
            <tr>
                <th>Amount</th>
                <th>Category</th>
                <th>Description</th>
                <th>Month</th>
                <th>Year</th>
                <th>Paid Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php while($row = $expenses->fetch_assoc()): ?>
            <tr>
                <td>Rs. <?php echo number_format($row['amount']); ?></td>
                <td><?php echo htmlspecialchars($row['category']); ?></td>
                <td><?php echo htmlspecialchars($row['description']); ?></td>
                <td><?php echo htmlspecialchars($row['month']); ?></td>
                <td><?php echo htmlspecialchars($row['year']); ?></td>
                <td><?php echo !empty($row['paid_date']) ? date('d M Y', strtotime($row['paid_date'])) : '-'; ?></td>
                <td class="actions">
                    <button class="btn btn-edit" onclick="editExpense(<?php echo $row['id']; ?>)"><i class="fas fa-edit"></i> Edit</button>
                    <button class="btn btn-delete" onclick="deleteExpense(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['description']); ?>')"><i class="fas fa-trash"></i> Delete</button>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Edit Expense Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Edit Expense</h3>
            <span class="close" onclick="closeModal('editModal')">&times;</span>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="edit_expense">
            <input type="hidden" name="expense_id" id="editExpenseId">

            <div class="form-group">
                <label for="editAmount">Amount (Rs.)</label>
                <input type="number" id="editAmount" name="amount" required min="0" step="0.01" class="form-control">
            </div>

            <div class="form-group">
                <label for="editCategory">Category</label>
                <input type="text" id="editCategory" name="category" required class="form-control">
            </div>

            <div class="form-group">
                <label for="editDescription">Description</label>
                <input type="text" id="editDescription" name="description" class="form-control">
            </div>

            <div class="form-group">
                <label for="editMonth">Month</label>
                <select id="editMonth" name="month" required class="form-control">
                    <?php foreach ($months as $m): ?>
                        <option value="<?php echo $m; ?>"><?php echo $m; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="editYear">Year</label>
                <input type="number" id="editYear" name="year" required min="2000" max="<?php echo date('Y')+1; ?>" class="form-control">
            </div>

            <div class="form-group">
                <label for="editPaidDate">Paid Date</label>
                <input type="date" id="editPaidDate" name="paid_date" class="form-control">
            </div>

            <div class="modal-buttons">
                <button type="button" class="btn-cancel" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn-confirm">Update Expense</button>
            </div>
        </form>
    </div>
</div>

<script>
function editExpense(expenseId) {
    // Fetch expense data
    fetch(`get_expense.php?id=${expenseId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('editExpenseId').value = expenseId;
                document.getElementById('editAmount').value = data.amount;
                document.getElementById('editCategory').value = data.category;
                document.getElementById('editDescription').value = data.description;
                document.getElementById('editMonth').value = data.month;
                document.getElementById('editYear').value = data.year;
                document.getElementById('editPaidDate').value = data.paid_date || '';
                document.getElementById('editModal').style.display = 'block';
            } else {
                alert('Error loading expense data: ' + data.error);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading expense data');
        });
}

function deleteExpense(expenseId, description) {
    if (confirm(`Are you sure you want to delete the expense: "${description}"?\n\nThis action cannot be undone.`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_expense">
            <input type="hidden" name="expense_id" value="${expenseId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('editModal');
    if (event.target === modal) {
        modal.style.display = 'none';
    }
}
</script>
</body>
</html>
