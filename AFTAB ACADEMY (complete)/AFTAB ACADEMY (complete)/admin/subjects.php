<?php
session_start();
require_once '../database/config.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';

// Handle add/edit/delete course
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add_course') {
        $name = trim($_POST['name']);
        $fees = floatval($_POST['fees']);
        if (!$name || !$fees) {
            $error = "All fields are required.";
        } else {
            $sql = "INSERT INTO courses (name, fees) VALUES (?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sd", $name, $fees);
            if ($stmt->execute()) {
                $success = "Course added successfully!";
            } else {
                $error = "Error adding course: " . $conn->error;
            }
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'delete_course') {
        $id = $_POST['id'];
        $sql = "DELETE FROM courses WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $success = "Course deleted successfully!";
        } else {
            $error = "Error deleting course: " . $conn->error;
        }
    }
}

// Fetch all courses
$sql = "SELECT * FROM courses ORDER BY name";
$courses_result = $conn->query($sql);
$courses = [];
if ($courses_result === false) {
    $error = "Error fetching courses: " . $conn->error;
} else {
    while ($row = $courses_result->fetch_assoc()) {
        $courses[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subjects - School Management System</title>
    <style>
    body {
        font-family: 'Poppins', sans-serif;
        background: #f8f9fa;
        margin: 0;
        padding: 0;
    }
    .container {
        max-width: 900px;
        margin: 40px auto;
        padding: 30px;
        background: #fff;
        border-radius: 15px;
        box-shadow: 0 4px 24px rgba(0,0,0,0.08);
    }
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
    }
    .page-title {
        font-size: 2rem;
        color: #667eea;
    }
    .add-btn {
    background: linear-gradient(135deg, #43e97b, #38f9d7);
    color: #fff;
    border: none;
    border-radius: 10px;
    padding: 12px 28px;
    font-weight: 600;
    font-size: 1rem;
    box-shadow: 0 4px 16px rgba(67,233,123,0.08);
    cursor: pointer;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
.add-btn:hover {
    background: linear-gradient(135deg, #38f9d7, #43e97b);
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(56,249,215,0.18);
}
    .filters-section {
        margin-bottom: 20px;
    }
    .filter-group label {
        font-weight: 500;
        margin-right: 8px;
    }
    .filter-input {
    padding: 7px 12px;
    border-radius: 6px;
    border: 1px solid #e1e5e9;
    width: 180px;
    min-width: 120px;
    max-width: 220px;
    font-size: 15px;
}
    .table-container {
        overflow-x: auto;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
    }
    th, td {
        padding: 13px 10px;
        border-bottom: 1px solid #e1e5e9;
        text-align: left;
    }
    th {
        background: #f7f7f9;
        font-weight: 600;
    }
    tr:hover {
        background: #f0f4fa;
    }
    .action-btn {
        background: #ff6b6b;
        color: #fff;
        border: none;
        border-radius: 6px;
        padding: 7px 18px;
        font-weight: 500;
        cursor: pointer;
        transition: background 0.2s;
    }
    .action-btn:hover {
        background: #e53e3e;
    }
    .no-data {
        text-align: center;
        color: #888;
        margin: 30px 0;
    }
    .alert-success {
        background: #e6fffa;
        color: #2c7a7b;
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 16px;
    }
    .alert-error {
        background: #fff5f5;
        color: #c53030;
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 16px;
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
        overflow: auto;
        background-color: rgba(0,0,0,0.3);
    }
    .modal-content {
        background: #fff;
        margin: 80px auto;
        padding: 30px 40px;
        border-radius: 12px;
        max-width: 420px;
        box-shadow: 0 8px 32px rgba(0,0,0,0.18);
        position: relative;
    }
    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }
    .close {
        color: #aaa;
        font-size: 32px;
        font-weight: 700;
        cursor: pointer;
        transition: color 0.2s;
    }
    .close:hover {
        color: #ff6b6b;
    }
    </style>
    <link rel="stylesheet" href="assets/css/font-awesome-custom.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f8f9fa; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .page-header { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
        .page-title { color: #333; font-size: 24px; font-weight: 600; }
        .add-btn { background: linear-gradient(135deg, #43e97b, #38f9d7); color: white; padding: 12px 25px; border: none; border-radius: 10px; text-decoration: none; font-weight: 500; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; }
        .add-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(67,233,123,0.3); color: white; }
        .filters-section { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); margin-bottom: 25px; }
        .filter-group { display: flex; flex-direction: column; }
        .filter-group label { margin-bottom: 8px; color: #333; font-weight: 500; font-size: 14px; }
        .filter-input { padding: 12px 15px; border: 2px solid #e1e5e9; border-radius: 10px; font-size: 14px; transition: all 0.3s ease; }
        .filter-input:focus { outline: none; border-color: #43e97b; box-shadow: 0 0 0 3px rgba(67,233,123,0.1); }
        .subjects-table { background: white; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); overflow: hidden; }
        .table-header { background: linear-gradient(135deg, #43e97b, #38f9d7); color: white; padding: 20px; }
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
        .action-btn { background: #dc3545; color: white; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 500; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 5px; }
        .action-btn:hover { background: #c82333; transform: translateY(-2px); }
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
        .form-control:focus { outline: none; border-color: #43e97b; }
        .modal-buttons { display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px; }
        .btn-cancel { background: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; }
        .btn-save { background: #43e97b; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; }
        @media (max-width: 768px) { .page-header { flex-direction: column; gap: 15px; text-align: center; } }
    </style>
</head>
<body>
<div style="position: absolute; top: 20px; right: 40px; z-index: 1000;">
    <a href="dashboard.php" course="btn-dashboard" style="background: #667eea; color: #fff; padding: 10px 22px; border-radius: 8px; font-weight: 600; text-decoration: none; box-shadow: 0 2px 8px rgba(102,126,234,0.08);">Back to Dashboard</a>
</div>
<div class="container">
    <div class="page-header">
        <h1 class="page-title"><i class="fas fa-book"></i> Subjects</h1>
        <button class="add-btn" onclick="openModal()"><i class="fas fa-plus"></i> Add Subject</button>
    </div>
    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
    <?php
    // Get selected course filter from GET
    $course_filter = isset($_GET['course']) ? $_GET['course'] : '';
?>
<div class="filters-section">
    <form method="GET" action="">
        <div class="filter-group">
            <label for="course">Filter by Course</label>
            <select id="course" name="course" class="filter-input" onchange="this.form.submit()">
                <option value="">All Courses</option>
                <?php foreach ($courses as $course): ?>
                    <option value="<?php echo htmlspecialchars($course['name']); ?>" <?php if ($course_filter == $course['name']) echo 'selected'; ?>><?php echo htmlspecialchars($course['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>
</div>
    <div class="courses-table">
        <div class="table-header"><h3>Courses List (<?php echo count($courses); ?> courses)</h3></div>
        <div class="table-container">
            <?php if (count($courses) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Course Name</th>
                        <th>Fees</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($courses as $course): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($course['name']); ?></td>
                        <td><?php echo htmlspecialchars($course['fees']); ?></td>
                        <td>
                            <form method="POST" action="" style="display:inline;">
                                <input type="hidden" name="action" value="delete_course">
                                <input type="hidden" name="id" value="<?php echo $course['id']; ?>">
                                <button type="submit" class="action-btn"><i class="fas fa-trash"></i> Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="no-data"><i class="fas fa-book"></i><h3>No courses found</h3></div>
            <?php endif; ?>
        </div>
    </div>
</div>
<!-- Add Course Modal -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Add Course</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="add_course">
            <div class="form-group">
                <label for="name">Course Name</label>
                <input type="text" id="name" name="name" class="form-control" required maxlength="50">
            </div>
            <div class="form-group">
                <label for="fees">Course Fees</label>
                <input type="number" id="fees" name="fees" class="form-control" required min="0" step="0.01">
            </div>
            <div course="modal-buttons">
                <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn-save">Save Course</button>
            </div>
        </form>
    </div>
</div>
<script>
function openModal() { document.getElementById('addModal').style.display = 'block'; }
function closeModal() { document.getElementById('addModal').style.display = 'none'; }
window.onclick = function(event) { var modal = document.getElementById('addModal'); if (event.target === modal) { modal.style.display = 'none'; } }
</script>
</body>
</html> 