<?php
session_start();
require_once '../database/config.php';

// Check if user is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Handle student actions
$error = '';
$success = '';

if (isset($_POST['action'])) {
    $student_id = $_POST['student_id'];
    
    switch ($_POST['action']) {
        case 'delete':
            // Delete action disabled
            $error = "Delete action is disabled.";
            break;
            
        case 'left':
            $leave_type = $_POST['leave_type'] ?? 'permanent';
            $reason = $_POST['reason'] ?? 'No reason provided';
            $left_date = $_POST['left_date'] ?? date('Y-m-d');

            // Get student data
            $sql = "SELECT * FROM students WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $student_id);
            $stmt->execute();
            $student = $stmt->get_result()->fetch_assoc();

            if ($leave_type === 'permanent') {
                $table = 'left_students';
                $message = 'permanently';
            } else {
                $table = 'temporary_left_students';
                $message = 'temporarily';
            }

            $sql = "INSERT INTO $table (student_id, gr_no, name, left_date, reason) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            
            if ($stmt) {
                $stmt->bind_param("issss", $student_id, $student['gr_no'], $student['name'], $left_date, $reason);
                if ($stmt->execute()) {
                    // Also update the student's status to 'Left'
                    $update_sql = "UPDATE students SET status = 'Left' WHERE id = ?";
                    $update_stmt = $conn->prepare($update_sql);
                    $update_stmt->bind_param("i", $student_id);
                    $update_stmt->execute();
                    $success = "Student marked as $message left successfully!";
                } else {
                    $error = "Error marking student as $message left: " . $stmt->error;
                }
            } else {
                $error = "Error preparing statement for $table: " . $conn->error;
            }
            break;
        }
    }


// Get filter parameters
$course_filter = $_GET['class'] ?? '';
$batch_filter = $_GET['batch'] ?? '';
$search = $_GET['search'] ?? '';


// Build query
$where_conditions = ["status = 'Active'"];
$params = [];
$types = "";

if ($course_filter) {
    $where_conditions[] = "Course = ?";
    $params[] = $course_filter;
    $types .= "s";
}

if ($batch_filter) {
    $where_conditions[] = "batch = ?";
    $params[] = $batch_filter;
    $types .= "s";
}

if ($search) {
    $where_conditions[] = "(name LIKE ? OR gr_no LIKE ? OR father_name LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

$where_clause = implode(" AND ", $where_conditions);

$sql = "SELECT * FROM students WHERE $where_clause ORDER BY gr_no";
$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$students = $stmt->get_result();

// Get unique courses for filter
$courses_result = $conn->query("SELECT name FROM courses ORDER BY name");
$courses = [];
if ($courses_result !== false) {
    while ($row = $courses_result->fetch_assoc()) {
        $courses[] = $row['name'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students - School Management System</title>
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
            max-width: 1400px;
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

        .add-btn {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .add-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
            color: white;
        }

        .filters-section {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 25px;
        }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            align-items: end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }

        .filter-input {
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .filter-input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .filter-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .filter-btn:hover {
            background: #5a6fd8;
            transform: translateY(-2px);
        }

        .clear-btn {
            background: #6c757d;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .clear-btn:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .students-table {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .table-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 20px;
        }

        .table-header h3 {
            font-size: 18px;
            font-weight: 600;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #e1e5e9;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #e1e5e9;
            vertical-align: middle;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .student-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 14px;
        }

        .student-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .student-details h4 {
            color: #333;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .student-details p {
            color: #666;
            font-size: 12px;
        }

        .class-badge {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-action {
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-edit {
            background: #17a2b8;
            color: white;
        }

        .btn-edit:hover {
            background: #138496;
            transform: translateY(-2px);
        }

        .btn-delete {
            background: #dc3545;
            color: white;
        }

        .btn-delete:hover {
            background: #c82333;
            transform: translateY(-2px);
        }

        .btn-left {
            background: #6f42c1;
            color: white;
        }

        .btn-left:hover {
            background: #5a32a3;
            transform: translateY(-2px);
        }

        .btn-view {
            background: #17a2b8;
            color: white;
        }

        .btn-view:hover {
            background: #138496;
            transform: translateY(-2px);
        }

        .no-data {
            text-align: center;
            padding: 50px;
            color: #666;
        }

        .no-data i {
            font-size: 48px;
            margin-bottom: 15px;
            color: #ddd;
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
            max-width: 800px;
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
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }

        .btn-temporary {
            background-color: #ffc107; /* Amber */
            color: #fff;
        }

        .btn-permanent {
            background-color: #dc3545; /* Red */
            color: #fff;
        }

        .btn-cancel {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
        }

        .btn-confirm {
            background: #dc3545;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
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

            .action-buttons {
                flex-direction: column;
            }

            .btn-action {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
<div style="position: absolute; top: 20px; right: 40px; z-index: 1000;">
    <a href="dashboard.php" class="btn-dashboard" style="background: #667eea; color: #fff; padding: 10px 22px; border-radius: 8px; font-weight: 600; text-decoration: none; box-shadow: 0 2px 8px rgba(102,126,234,0.08);">Back to Dashboard</a>
</div>
    <div class="container">
        <?php if (!empty($success)): ?>
            <div class="alert alert-success" style="background: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error" style="background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="page-header">
            <h1 class="page-title">
                <i class="fas fa-user-graduate"></i> Students Management
            </h1>
            <a href="add_student.php" class="add-btn">
                <i class="fas fa-plus"></i> Add New Student
            </a>
        </div>

        <!-- Filters Section -->
        <div class="filters-section">
            <form method="GET" action="">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label for="search">Search Students</label>
                        <input type="text" id="search" name="search" class="filter-input" 
                               placeholder="Search by name, GR No, or father's name" 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="class">Filter by Course</label>
                        <select id="class" name="class" class="filter-input" onchange="return loadBatches(this.value)">
                            <option value="">All Classes</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo htmlspecialchars($course); ?>" 
                                        <?php echo $course_filter === $course ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($course); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="batch">Filter by Batch</label>
                        <select id="batch" name="batch" class="filter-input" onchange="this.form.submit()">
                            <option value="">All Batches</option>
                            <?php 
                            // Get batches based on selected course or all batches if no course is selected
                            $batch_sql = "SELECT DISTINCT batch FROM students WHERE batch IS NOT NULL AND batch != ''";
                            $params = [];
                            $types = "";
                            
                            if ($course_filter) {
                                $batch_sql .= " AND course = ?";
                                $params[] = $course_filter;
                                $types .= "s";
                            }
                            
                            $batch_sql .= " ORDER BY batch";
                            $batch_stmt = $conn->prepare($batch_sql);
                            
                            if (!empty($params)) {
                                $batch_stmt->bind_param($types, ...$params);
                            }
                            
                            $batch_stmt->execute();
                            $batches_result = $batch_stmt->get_result();
                            
                            while ($batch = $batches_result->fetch_assoc()): ?>
                                <option value="<?php echo htmlspecialchars($batch['batch']); ?>" 
                                        <?php echo $batch_filter === $batch['batch'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($batch['batch']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <button type="submit" class="filter-btn">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </div>
                    
                    <div class="filter-group">
                        <a href="students.php" class="clear-btn" style="text-decoration: none; text-align: center;">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Students Table -->
        <div class="students-table">
            <div class="table-header">
                <h3>Students List (<?php echo $students->num_rows; ?> students found)</h3>
            </div>
            
            <div class="table-container">
                <?php if ($students->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>GR No</th>
                                <th>Course</th>
                                <th>Batch</th>
                                <th>Father's Name</th>
                                <th>Phone</th>
                                <th>Admission Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($student = $students->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div class="student-info">
                                            <div class="student-avatar">
                                                <?php echo strtoupper(substr($student['name'], 0, 1)); ?>
                                            </div>
                                            <div class="student-details">
                                                <h4><?php echo htmlspecialchars($student['name']); ?></h4>
                                                <p><?php echo htmlspecialchars($student['caste']); ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td><strong><?php echo $student['gr_no']; ?></strong></td>
                                    <td><span class="class-badge"><?php echo htmlspecialchars($student['course']); ?></span></td>
                                    <td><?php echo !empty($student['batch']) ? htmlspecialchars($student['batch']) : '-'; ?></td>
                                    <td><?php echo htmlspecialchars($student['father_name']); ?></td>
                                    <td><?php echo htmlspecialchars($student['phone_number']); ?></td>
                                    <td><?php echo date('d M Y', strtotime($student['date_of_admission'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            
                                            <button class="btn-action btn-view" 
                                                    onclick="showStudentHistory(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars($student['name']); ?>')">
                                                <i class="fas fa-eye"></i> View
                                            </button>
                                            
                                            <a href="edit_student.php?id=<?php echo $student['id']; ?>" 
                                               class="btn-action btn-edit">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            
                                            <button class="btn-action btn-left" 
                                                    onclick="showLeftModal(<?php echo $student['id']; ?>, '<?php echo htmlspecialchars($student['name']); ?>')">
                                                <i class="fas fa-user-times"></i> Left
                                            </button>
                                            
                                            
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-user-graduate"></i>
                        <h3>No students found</h3>
                        <p>Try adjusting your search criteria or add a new student.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
    // Function to load batches for selected course
    async function loadBatches(course) {
        const batchSelect = document.getElementById('batch');
        batchSelect.innerHTML = '<option value="">Loading batches...</option>';
        
        try {
            const response = await fetch(`get_batches.php?course=${encodeURIComponent(course)}`);
            const batches = await response.json();
            
            // Clear existing options and add default
            batchSelect.innerHTML = '<option value="">All Batches</option>';
            
            // Add new batch options
            batches.forEach(batch => {
                if (batch) {
                    const option = new Option(batch, batch);
                    batchSelect.add(option);
                }
            });
            
        } catch (error) {
            console.error('Error loading batches:', error);
            batchSelect.innerHTML = '<option value="">Error loading batches</option>';
        }
    }
    
    // Initialize when DOM is loaded
    document.addEventListener('DOMContentLoaded', function() {
        const courseSelect = document.getElementById('class');
        const batchSelect = document.getElementById('batch');
        
        // If a course is already selected in the URL, load its batches
        const urlParams = new URLSearchParams(window.location.search);
        const courseFromUrl = urlParams.get('class');
        const batchFromUrl = urlParams.get('batch');
        
        if (courseFromUrl) {
            // Set the selected course
            const options = courseSelect.options;
            for (let i = 0; i < options.length; i++) {
                if (options[i].value === courseFromUrl) {
                    courseSelect.selectedIndex = i;
                    break;
                }
            }
            
            // Only load batches if we don't have a batch selected yet
            if (!batchFromUrl) {
                loadBatches(courseFromUrl);
            }
        }
    });
    </script>
    
    <!-- Left Student Modal -->
    <div id="leftModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Mark Student as Left</h3>
                <span class="close" onclick="closeModal('leftModal')">&times;</span>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="left">
                <input type="hidden" name="student_id" id="leftStudentId">
                
                <div class="form-group">
                    <label for="left_date">Left Date</label>
                    <input type="date" name="left_date" id="left_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="form-group">
                    <label for="reason">Reason for leaving</label>
                    <textarea name="reason" id="reason" class="form-control" rows="4" 
                              placeholder="Enter the reason why the student left..."></textarea>
                </div>
                
                <div class="modal-buttons">
                    <button type="button" class="btn-cancel" onclick="closeModal('leftModal')">Cancel</button>
                    <!-- Temporary button removed as requested -->
                    <button type="submit" name="leave_type" value="permanent" class="btn-confirm btn-permanent">Permanent</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Delete Student</h3>
                <span class="close" onclick="closeModal('deleteModal')">&times;</span>
            </div>
            <p>Are you sure you want to delete <strong id="deleteStudentName"></strong>? This action cannot be undone.</p>
            
            <form method="POST" action="">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="student_id" id="deleteStudentId">
                
                <div class="modal-buttons">
                    <button type="button" class="btn-cancel" onclick="closeModal('deleteModal')">Cancel</button>
                    <button type="submit" class="btn-confirm">Delete</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showLeftModal(studentId, studentName) {
            document.getElementById('leftStudentId').value = studentId;
            document.getElementById('leftModal').style.display = 'block';
        }

        function deleteStudent(studentId, studentName) {
            document.getElementById('deleteStudentId').value = studentId;
            document.getElementById('deleteStudentName').textContent = studentName;
            document.getElementById('deleteModal').style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            });
        }

        // Student History Modal
        function showStudentHistory(studentId, studentName) {
            // Create modal
            const modal = document.createElement('div');
            modal.id = 'historyModal';
            modal.className = 'modal';

            modal.innerHTML = `
                <div class="modal-content">
                    <div class="modal-header">
                        <h3 class="modal-title">Account History - ${studentName}</h3>
                        <span class="close" onclick="closeModal('historyModal')">&times;</span>
                    </div>
                    <div class="modal-body" id="historyContent">
                        <div style="text-align: center; padding: 20px;">
                            <i class="fas fa-spinner fa-spin"></i> Loading...
                        </div>
                    </div>
                </div>
            `;

            document.body.appendChild(modal);

            // Show modal with animation
            setTimeout(() => {
                modal.classList.add('show');
            }, 10);

            // Load student fees history
            fetch(`get_student_history.php?id=${studentId}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.text();
                })
                .then(data => {
                    document.getElementById('historyContent').innerHTML = data;
                })
                .catch(error => {
                    console.error('Error loading history:', error);
                    document.getElementById('historyContent').innerHTML = '<div style="text-align: center; padding: 20px; color: #dc3545;"><i class="fas fa-exclamation-triangle"></i> Error loading history. Please try again.</div>';
                });
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.remove('show');
                setTimeout(() => {
                    modal.remove();
                }, 300); // Wait for animation to complete
            }
        }

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 'n') {
                e.preventDefault();
                window.location.href = 'add_student.php';
            }
        });
    </script>
</body>
</html> 