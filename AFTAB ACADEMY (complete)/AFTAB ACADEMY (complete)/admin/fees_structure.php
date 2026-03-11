<?php
session_start();
require_once '../database/config.php';

// Check if user is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';

// Handle fee updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'update_fees') {
        $course_id = $_POST['course_id'];
        $monthly_fees = $_POST['monthly_fees'];
        
        // Validate input
        if (empty($course_id) || !is_numeric($monthly_fees)) {
            $error = "Please provide valid values for all fields.";
        } else {
            // Update course fees in the courses table
            $sql = "UPDATE courses SET monthly_fees = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("di", $monthly_fees, $course_id);
            
            if ($stmt->execute()) {
                $success = "Monthly fees updated successfully!";
            } else {
                $error = "Error updating fees: " . $conn->error;
            }
        }
    }
}

// Add monthly_fees column if it doesn't exist
$check_column = $conn->query("SHOW COLUMNS FROM courses LIKE 'monthly_fees'");
if ($check_column->num_rows == 0) {
    $alter_sql = "ALTER TABLE courses ADD COLUMN monthly_fees DECIMAL(10,2) DEFAULT 0.00";
    if (!$conn->query($alter_sql)) {
        die("Error adding monthly_fees column: " . $conn->error);
    }
}

// Get all courses with their fees
$courses_sql = "SELECT id, name, COALESCE(monthly_fees, 0) as monthly_fees FROM courses ORDER BY name ASC";
$courses_result = $conn->query($courses_sql);

if ($courses_result === false) {
    die("Error fetching courses: " . $conn->error);
}

// Store courses data in an array for later use
$fees_data = [];
while ($row = $courses_result->fetch_assoc()) {
    $fees_data[] = $row;
}

// Get all courses with their fees
$sql = "SELECT id, name, COALESCE(monthly_fees, 0) as monthly_fees 
        FROM courses 
        ORDER BY name ASC";
$result = $conn->query($sql);
if ($result === false) {
    die("Error executing query: " . htmlspecialchars($conn->error));
}
$fees_data = [];
while ($row = $result->fetch_assoc()) {
    $fees_data[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fees Structure - School Management System</title>
    <link rel="stylesheet" href="assets/css/font-awesome-custom.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f8f9fa;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .page-header {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-title {
            color: #333;
            font-size: 24px;
            font-weight: 600;
        }

        .back-btn {
            background: #6c757d;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            background: #5a6268;
            color: white;
            transform: translateY(-2px);
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .fees-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .fee-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .fee-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        .fee-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 20px;
            text-align: center;
        }

        .fee-header h3 {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .fee-header p {
            opacity: 0.9;
            font-size: 14px;
        }

        .fee-content {
            padding: 25px;
        }

        .fee-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #e1e5e9;
        }

        .fee-item:last-child {
            border-bottom: none;
        }

        .fee-label {
            color: #333;
            font-weight: 500;
        }

        .fee-amount {
            font-size: 18px;
            font-weight: 600;
            color: #667eea;
        }

        .edit-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            width: 100%;
            margin-top: 15px;
        }

        .edit-btn:hover {
            background: #5a6fd8;
            transform: translateY(-2px);
        }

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
        }

        .modal-content {
            background-color: white;
            margin: 10% auto;
            padding: 30px;
            border-radius: 15px;
            width: 90%;
            max-width: 500px;
            position: relative;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
        }

        .close {
            color: #aaa;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .close:hover {
            color: #000;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 14px;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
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
        }

        .btn-save {
            background: #667eea;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
        }

        .summary-section {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 25px;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .summary-item {
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
        }

        .summary-number {
            font-size: 24px;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 5px;
        }

        .summary-label {
            color: #666;
            font-size: 14px;
        }

        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }

            .fees-grid {
                grid-template-columns: 1fr;
            }

            .summary-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-dollar-sign"></i> Fees Structure
            </h1>
            <a href="dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Summary Section -->
        <div class="summary-section">
            <h3 style="margin-bottom: 20px; color: #333;">Fees Summary</h3>
            <div class="summary-grid">
                <?php
                $total_monthly = array_sum(array_column($fees_data, 'monthly_fees'));
                $avg_monthly = $total_monthly / max(1, count($fees_data));
                ?>
                <div class="summary-item">
                    <div class="summary-number"><?php echo count($fees_data); ?></div>
                    <div class="summary-label">Total Courses</div>
                </div>
                <div class="summary-item">
                    <div class="summary-number">Rs. <?php echo number_format($total_monthly, 2); ?></div>
                    <div class="summary-label">Total Monthly Fees</div>
                </div>
                <div class="summary-item">
                    <div class="summary-number">Rs. <?php echo number_format($avg_monthly, 2); ?></div>
                    <div class="summary-label">Avg. Monthly Fee</div>
                </div>
            </div>
        </div>

        <!-- Fees Cards -->
        <div class="fees-grid">
            <div class="fees-card">
                <h3><i class="fas fa-list"></i> Current Fees Structure</h3>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Course Name</th>
                                <th>Monthly Fees</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fees_data as $course): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($course['name']); ?></td>
                                <td>Rs. <?php echo number_format($course['monthly_fees'], 2); ?></td>
                                <td>
                                    <button class="btn-edit" onclick="editFees(<?php echo $course['id']; ?>, '<?php echo addslashes($course['name']); ?>', <?php echo $course['monthly_fees']; ?>)">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Monthly Fees</h3>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <form id="editFeeForm" method="POST" action="">
                <input type="hidden" name="action" value="update_fees">
                <input type="hidden" id="edit_course_id" name="course_id">
                
                <div class="form-group">
                    <label>Course</label>
                    <input type="text" id="edit_course_name" class="form-control" readonly>
                </div>
                
                <div class="form-group">
                    <label for="edit_monthly_fees">Monthly Fees (Rs.)</label>
                    <input type="number" id="edit_monthly_fees" name="monthly_fees" class="form-control" required step="0.01" min="0">
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editFees(courseId, courseName, monthlyFees) {
            document.getElementById('edit_course_id').value = courseId;
            document.getElementById('edit_course_name').value = courseName;
            document.getElementById('edit_monthly_fees').value = monthlyFees;
            document.getElementById('editModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        // Close modal when clicking outside of it
        window.onclick = function(event) {
            var modal = document.getElementById('editModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
    <script>
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });
    </script>
</body>
</html> 