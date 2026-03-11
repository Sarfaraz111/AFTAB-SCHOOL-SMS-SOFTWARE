<?php
session_start();
require_once '../database/config.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

$success = '';
$error = '';

// Initialize variables
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$php_days = ['Sunday','Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

// Get all courses from the courses table
$courses = [];
$courses_result = $conn->query("SELECT name FROM courses ORDER BY name");
if ($courses_result && $courses_result->num_rows > 0) {
    while ($row = $courses_result->fetch_assoc()) {
        $courses[] = $row['name'];
    }
}

// Get selected course and day from GET parameters or use defaults
$selected_course = $_GET['course'] ?? ($courses[0] ?? '');
$selected_day = $_GET['day'] ?? $php_days[date('N')]; // date('N') returns 1 (for Monday) through 7 (for Sunday)

// Ensure the selected day is valid
if (!in_array($selected_day, $days)) {
    $selected_day = $days[0];
}

// Get timetable for selected course and day
$timetable = [];
if (!empty($selected_course) && !empty($selected_day)) {
    $sql = "SELECT * FROM timetable WHERE course = ? AND day = ? ORDER BY start_time";
    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        $error = "Error preparing statement: " . $conn->error;
    } else {
        $stmt->bind_param("ss", $selected_course, $selected_day);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $timetable[] = $row;
            }
        } else {
            $error = "Error executing query: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Debug information (you can remove this after testing)
error_log("Selected Course: " . $selected_course);
error_log("Selected Day: " . $selected_day);
error_log("Timetable Records: " . print_r($timetable, true));

// Get all batches/classes
$batches = [];
for ($i = 1; $i <= 10; $i++) {
    $batches[] = "Batch $i";
}

// Handle add/edit/delete period
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add_period') {
            $course = $_POST['course'] ?? '';
            $day = $_POST['day'] ?? '';
            $batch = $_POST['batch'] ?? '';
            $start_time = $_POST['start_time'] ?? '';
            $end_time = $_POST['end_time'] ?? '';
       
            if (empty($course) || empty($day) || empty($batch) || empty($start_time) || empty($end_time)) {
                $_SESSION['error'] = "All fields are required.";
            } else {
                $sql = "INSERT INTO timetable (course, day, batch, start_time, end_time) VALUES (?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                if ($stmt === false) {
                    $_SESSION['error'] = "Error preparing statement: " . $conn->error;
                } else {
                    $stmt->bind_param("sssss", $course, $day, $batch, $start_time, $end_time);
                    if ($stmt->execute()) {
                        $_SESSION['success'] = "Period added successfully!";
                    } else {
                        $_SESSION['error'] = "Error adding period: " . $stmt->error;
                    }
                    $stmt->close();
                }
            }
            // Redirect to prevent form resubmission
            header("Location: " . $_SERVER['PHP_SELF'] . "?course=" . urlencode($course) . "&day=" . urlencode($day));
            exit();
            
        } elseif ($_POST['action'] === 'delete_period') {
            $id = $_POST['id'] ?? 0;
            // First, get the course and day before deleting to redirect back to the same view
            $sql = "SELECT course, day FROM timetable WHERE id = ?";
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param("i", $id);
                if ($stmt->execute()) {
                    $result = $stmt->get_result();
                    if ($row = $result->fetch_assoc()) {
                        $course = $row['course'];
                        $day = $row['day'];
                        
                        // Now delete the record
                        $stmt->close();
                        $sql = "DELETE FROM timetable WHERE id = ?";
                        $stmt = $conn->prepare($sql);
                        if ($stmt) {
                            $stmt->bind_param("i", $id);
                            if ($stmt->execute()) {
                                $_SESSION['success'] = "Period deleted successfully!";
                            } else {
                                $_SESSION['error'] = "Error deleting period: " . $stmt->error;
                            }
                            $stmt->close();
                            // Redirect to the same course and day view
                            header("Location: " . $_SERVER['PHP_SELF'] . "?course=" . urlencode($course) . "&day=" . urlencode($day));
                            exit();
                        }
                    }
                }
                $stmt->close();
            }
        }
    }
}

// Get success/error messages from session and clear them
if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}
if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Time Table - School Management System</title>
    <link rel="stylesheet" href="assets/css/font-awesome-custom.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f8f9fa; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .page-header { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
        .page-title { color: #333; font-size: 24px; font-weight: 600; }
        .add-btn { background: linear-gradient(135deg, #4facfe, #00f2fe); color: white; padding: 12px 25px; border: none; border-radius: 10px; text-decoration: none; font-weight: 500; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; }
        .add-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(79,172,254,0.3); color: white; }
        .filters-section { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); margin-bottom: 25px; }
        .filters-row { display: flex; gap: 20px; flex-wrap: wrap; }
        .filter-group { display: flex; flex-direction: column; }
        .filter-group label { margin-bottom: 8px; color: #333; font-weight: 500; font-size: 14px; }
        .filter-input { padding: 12px 15px; border: 2px solid #e1e5e9; border-radius: 10px; font-size: 14px; transition: all 0.3s ease; }
        .filter-input:focus { outline: none; border-color: #4facfe; box-shadow: 0 0 0 3px rgba(79,172,254,0.1); }
        .timetable-table { background: white; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); overflow: hidden; }
        .table-header { background: linear-gradient(135deg, #4facfe, #00f2fe); color: white; padding: 20px; }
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
        .modal-content { background-color: white; margin: 5% auto; padding: 30px; border-radius: 15px; width: 90%; max-width: 500px; position: relative; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .modal-title { font-size: 18px; font-weight: 600; color: #333; }
        .close { color: #aaa; font-size: 28px; font-weight: bold; cursor: pointer; }
        .close:hover { color: #000; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #333; font-weight: 500; }
        .form-control { width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 14px; }
        .form-control:focus { outline: none; border-color: #4facfe; }
        .modal-buttons { display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px; }
        .btn-cancel { background: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; }
        .btn-save { background: #4facfe; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; }
        @media (max-width: 768px) { .page-header { flex-direction: column; gap: 15px; text-align: center; } .filters-row { flex-direction: column; gap: 10px; } }
    </style>
</head>
<body>
<div class="container">
    <div class="page-header">
        <h1 class="page-title"><i class="fas fa-calendar-alt"></i> Time Table</h1>
        <button class="add-btn" onclick="openModal()"><i class="fas fa-plus"></i> Add Period</button>
    </div>
    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
    <div class="filters-section">
        <form method="GET" action="">
            <div class="filters-row">
                <div class="filter-group">
                    <label for="course">Select Course</label>
                    <select id="course" name="course" class="filter-input" onchange="this.form.submit()">
                        <?php foreach ($courses as $course): ?>
                            <option value="<?php echo $course; ?>" <?php if ($selected_course == $course) echo 'selected'; ?>><?php echo $course; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="day">Select Day</label>
                    <select id="day" name="day" class="filter-input" onchange="this.form.submit()">
                        <?php foreach ($days as $day): ?>
                            <option value="<?php echo $day; ?>" <?php if ($selected_day == $day) echo 'selected'; ?>><?php echo $day; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </form>
    </div>
    <div class="timetable-table">
        <div class="table-header"><h3>Course <?php echo htmlspecialchars($selected_course); ?> Timetable - <?php echo htmlspecialchars($selected_day); ?></h3></div>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Day</th>
                        <th>Start Time</th>
                        <th>End Time</th>
                        <th>Batch</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if (!empty($timetable)): 
                        foreach ($timetable as $period): 
                            if (!isset($period['day']) || !isset($period['start_time']) || !isset($period['end_time'])) continue;
                    ?>
                            <tr>
                                <td><?php echo htmlspecialchars($period['day']); ?></td>
                                <td><?php echo date('h:i A', strtotime($period['start_time'])); ?></td>
                                <td><?php echo date('h:i A', strtotime($period['end_time'])); ?></td>
                                <td><?php echo htmlspecialchars($period['batch'] ?? 'N/A'); ?></td>
                                <td>
                                    <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this period?');">
                                        <input type="hidden" name="action" value="delete_period">
                                        <input type="hidden" name="id" value="<?php echo $period['id']; ?>">
                                        <button type="submit" class="action-btn" title="Delete Period">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                    <?php 
                        endforeach; 
                    else: 
                    ?>
                        <tr>
                            <td colspan="5" class="no-data">
                                <i class="fas fa-inbox"></i> No periods found for <?php echo htmlspecialchars($selected_course); ?> on <?php echo htmlspecialchars($selected_day); ?>.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<!-- Add Period Modal -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">Add Period</h3>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="add_period">
            <div class="form-group">
                <label for="course_modal">Course</label>
                <select id="course_modal" name="course" class="form-control" required>
                    <?php foreach ($courses as $course): ?>
                        <option value="<?php echo $course; ?>" <?php if ($selected_course == $course) echo 'selected'; ?>><?php echo $course; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="day">Day</label>
                <select id="day_modal" name="day" class="form-control" required>
                    <?php foreach ($days as $day): ?>
                        <option value="<?php echo $day; ?>" <?php if ($selected_day == $day) echo 'selected'; ?>><?php echo $day; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="start_time">Start Time</label>
                <input type="time" id="start_time" name="start_time" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="end_time">End Time</label>
                <input type="time" id="end_time" name="end_time" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="batch_modal">Batch</label>
                <input type="text" id="batch_modal" name="batch" class="form-control" required>
            </div>
            <div class="modal-buttons">
                <button type="button" class="btn-cancel" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn-save">Save Period</button>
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