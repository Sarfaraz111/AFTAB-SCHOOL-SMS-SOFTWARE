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

// Get all teachers
$teachers_result = $conn->query("SELECT id, name FROM teachers WHERE status = 'Active' ORDER BY name");
$teachers = [];
if ($teachers_result !== false) {
    while ($row = $teachers_result->fetch_assoc()) {
        $teachers[] = $row;
    }
}

// Attendance type: student or teacher
$type = $_GET['type'] ?? 'student';
$date = $_GET['date'] ?? date('Y-m-d');
$course_filter = $_GET['course'] ?? '';
$teacher_filter = $_GET['teacher'] ?? '';

// Handle attendance submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_attendance') {
    $type = $_POST['type'];
    $date = $_POST['date'];
    $ids = $_POST['ids'] ?? [];
    $statuses = $_POST['status'] ?? [];
    $success_count = 0;
    foreach ($ids as $id) {
        $status = $statuses[$id] ?? 'Absent';
        if ($type === 'student') {
            $sql = "INSERT INTO attendance (student_id, date, status, type) VALUES (?, ?, ?, 'Student') ON DUPLICATE KEY UPDATE status = VALUES(status)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iss", $id, $date, $status);
        } else {
            $sql = "INSERT INTO attendance (teacher_id, date, status, type) VALUES (?, ?, ?, 'Teacher') ON DUPLICATE KEY UPDATE status = VALUES(status)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iss", $id, $date, $status);
        }
        if ($stmt->execute()) {
            $success_count++;
        }
    }
    $success = "Attendance marked for $success_count " . ($type === 'student' ? 'students' : 'teachers') . ".";
}

// Get list for marking attendance
$list = [];
if ($type === 'student') {
    $where = "WHERE status = 'Active'";
    $params = [];
    if ($course_filter) {
        $where .= " AND Course = ?";
        $params[] = $course_filter;
    }
    $sql = "SELECT * FROM students $where ORDER BY name";
    $stmt = $conn->prepare($sql);
    if ($params) {
        $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $list[] = $row;
    }
} else {
    $where = "WHERE status = 'Active'";
    $params = [];
    if ($teacher_filter) {
        $where .= " AND id = ?";
        $params[] = $teacher_filter;
    }
    $sql = "SELECT * FROM teachers $where ORDER BY name";
    $stmt = $conn->prepare($sql);
    if ($params) {
        $stmt->bind_param(str_repeat('i', count($params)), ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $list[] = $row;
    }
}

// Get existing attendance for the date
$attendance_map = [];
if ($type === 'student') {
    $ids = array_column($list, 'id');
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT student_id, status FROM attendance WHERE date = ? AND type = 'Student' AND student_id IN ($in)";
        $stmt = $conn->prepare($sql);
        $types = 's' . str_repeat('i', count($ids));
        $stmt->bind_param($types, $date, ...$ids);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $attendance_map[$row['student_id']] = $row['status'];
        }
    }
} else {
    $ids = array_column($list, 'id');
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT teacher_id, status FROM attendance WHERE date = ? AND type = 'Teacher' AND teacher_id IN ($in)";
        $stmt = $conn->prepare($sql);
        $types = 's' . str_repeat('i', count($ids));
        $stmt->bind_param($types, $date, ...$ids);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $attendance_map[$row['teacher_id']] = $row['status'];
        }
    }
}

// Attendance summary
$summary = ['Present' => 0, 'Absent' => 0, 'Leave' => 0];
foreach ($attendance_map as $status) {
    if (isset($summary[$status])) $summary[$status]++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - School Management System</title>
    <link rel="stylesheet" href="assets/css/font-awesome-custom.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f8f9fa; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .page-header { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
        .page-title { color: #333; font-size: 24px; font-weight: 600; }
        .switch-btn { background: linear-gradient(135deg, #f093fb, #f5576c); color: white; padding: 10px 20px; border: none; border-radius: 8px; font-weight: 500; cursor: pointer; transition: all 0.3s ease; }
        .switch-btn:hover { background: #f5576c; }
        .filters-section { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); margin-bottom: 25px; }
        .filters-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; align-items: end; }
        .filter-group { display: flex; flex-direction: column; }
        .filter-group label { margin-bottom: 8px; color: #333; font-weight: 500; font-size: 14px; }
        .filter-input { padding: 12px 15px; border: 2px solid #e1e5e9; border-radius: 10px; font-size: 14px; transition: all 0.3s ease; }
        .filter-input:focus { outline: none; border-color: #f093fb; box-shadow: 0 0 0 3px rgba(240,147,251,0.1); }
        .attendance-table { background: white; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); overflow: hidden; }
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
        .summary-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 20px; margin-bottom: 25px; }
        .summary-card { background: #fff; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); padding: 20px; text-align: center; border-left: 4px solid #f093fb; }
        .summary-number { font-size: 24px; font-weight: 700; color: #f093fb; margin-bottom: 5px; }
        .summary-label { color: #666; font-size: 14px; }
        .btn-present { background: #43e97b; color: white; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 500; }
        .btn-absent { background: #dc3545; color: white; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 500; }
        .btn-leave { background: #ff9800; color: white; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 500; }
        .btn-present.selected, .btn-absent.selected, .btn-leave.selected { box-shadow: 0 0 0 2px #f093fb; }
        .select-all { margin-bottom: 10px; }
        @media (max-width: 768px) { .page-header { flex-direction: column; gap: 15px; text-align: center; } .filters-grid { grid-template-columns: 1fr; } .summary-cards { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div style="position: absolute; top: 20px; right: 40px; z-index: 1000;">
    <a href="dashboard.php" class="btn-dashboard" style="background: #667eea; color: #fff; padding: 10px 22px; border-radius: 8px; font-weight: 600; text-decoration: none; box-shadow: 0 2px 8px rgba(102,126,234,0.08);">Back to Dashboard</a>
</div>
<div class="container">
    <div class="page-header">
        <h1 class="page-title"><i class="fas fa-user-check"></i> Attendance</h1>
        <form method="GET" action="" style="margin:0;">
            <input type="hidden" name="type" value="<?php echo $type === 'student' ? 'teacher' : 'student'; ?>">
            <button type="submit" class="switch-btn">
                Switch to <?php echo $type === 'student' ? 'Teacher' : 'Student'; ?> Attendance
            </button>
        </form>
    </div>
    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
    <div class="filters-section">
        <form method="GET" action="">
            <input type="hidden" name="type" value="<?php echo $type; ?>">
            <div class="filters-grid">
                <div class="filter-group">
                    <label for="date">Date</label>
                    <input type="date" id="date" name="date" class="filter-input" value="<?php echo $date; ?>" onchange="this.form.submit()">
                </div>
                <?php if ($type === 'student'): ?>
                <div class="filter-group">
                    <label for="course">Course</label>
                    <select id="course" name="course" class="filter-input" onchange="this.form.submit()">
                        <option value="">All Courses</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?php echo $course; ?>" <?php if ($course_filter == $course) echo 'selected'; ?>><?php echo $course; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php else: ?>
                <div class="filter-group">
                    <label for="teacher">Teacher</label>
                    <select id="teacher" name="teacher" class="filter-input" onchange="this.form.submit()">
                        <option value="">All Teachers</option>
                        <?php foreach ($teachers as $t): ?>
                            <option value="<?php echo $t['id']; ?>" <?php if ($teacher_filter == $t['id']) echo 'selected'; ?>><?php echo htmlspecialchars($t['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
            </div>
        </form>
    </div>
    <div class="summary-cards">
        <div class="summary-card">
            <div class="summary-number"><?php echo $summary['Present']; ?></div>
            <div class="summary-label">Present</div>
        </div>
        <div class="summary-card">
            <div class="summary-number"><?php echo $summary['Absent']; ?></div>
            <div class="summary-label">Absent</div>
        </div>
        <div class="summary-card">
            <div class="summary-number"><?php echo $summary['Leave']; ?></div>
            <div class="summary-label">Leave</div>
        </div>
    </div>
    <div class="attendance-table">
        <div class="table-header"><h3><?php echo ucfirst($type); ?> Attendance for <?php echo date('d M Y', strtotime($date)); ?></h3></div>
        <div class="table-container">
            <?php if (count($list) > 0): ?>
            <form method="POST" action="">
                <input type="hidden" name="action" value="mark_attendance">
                <input type="hidden" name="type" value="<?php echo $type; ?>">
                <input type="hidden" name="date" value="<?php echo $date; ?>">
                <div class="select-all">
                    <label><input type="checkbox" id="selectAllPresent"> Mark all Present</label>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th><?php echo $type === 'student' ? 'Student' : 'Teacher'; ?></th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($list as $item): $id = $item['id']; ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($item['name'] ?? ($item['name'] ?? '')); ?>
                                <?php if ($type === 'student'): ?>
                                    <br><span style="font-size:12px;color:#888;">GR: <?php echo $item['gr_no']; ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <input type="hidden" name="ids[]" value="<?php echo $id; ?>">
                                <button type="button" class="btn-present<?php if (($attendance_map[$id] ?? 'Present') === 'Present') echo ' selected'; ?>" onclick="setStatus('<?php echo $id; ?>','Present',this)">Present</button>
                                <button type="button" class="btn-absent<?php if (($attendance_map[$id] ?? '') === 'Absent') echo ' selected'; ?>" onclick="setStatus('<?php echo $id; ?>','Absent',this)">Absent</button>
                                <button type="button" class="btn-leave<?php if (($attendance_map[$id] ?? '') === 'Leave') echo ' selected'; ?>" onclick="setStatus('<?php echo $id; ?>','Leave',this)">Leave</button>
                                <input type="hidden" name="status[<?php echo $id; ?>]" id="status_<?php echo $id; ?>" value="<?php echo $attendance_map[$id] ?? 'Present'; ?>">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div style="margin-top:20px;text-align:center;">
                    <button type="submit" class="switch-btn"><i class="fas fa-save"></i> Save Attendance</button>
                </div>
            </form>
            <?php else: ?>
            <div class="no-data"><i class="fas fa-user-check"></i><h3>No <?php echo $type === 'student' ? 'students' : 'teachers'; ?> found</h3></div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
function setStatus(id, status, btn) {
    document.getElementById('status_' + id).value = status;
    var row = btn.parentNode;
    row.querySelectorAll('button').forEach(function(b){ b.classList.remove('selected'); });
    btn.classList.add('selected');
}
document.getElementById('selectAllPresent')?.addEventListener('change', function(){
    var checked = this.checked;
    document.querySelectorAll('input[name^="status["]').forEach(function(input){
        input.value = checked ? 'Present' : input.value;
    });
    document.querySelectorAll('.btn-present').forEach(function(btn){
        if(checked){ btn.classList.add('selected'); }
    });
});
</script>
</body>
</html> 