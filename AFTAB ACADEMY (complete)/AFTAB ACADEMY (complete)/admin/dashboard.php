<?php
session_start();
require_once '../database/config.php';

// --- BEGIN: Unpaid Students for Current Month Popup ---
$unpaid_students = [];
$current_month = date('F');
$current_year = date('Y');
$students_result = $conn->query("SELECT id, gr_no, name, course FROM students WHERE status = 'Active'");
while ($stu = $students_result->fetch_assoc()) {
    $stu_id = $stu['id'];
    // Check if paid for current month
    $paid = $conn->query("SELECT COUNT(*) as cnt FROM fee_payments WHERE student_id = $stu_id AND month = '$current_month' AND year = '$current_year' AND status = 'Paid'")->fetch_assoc()['cnt'] ?? 0;
    if (!$paid) {
        $unpaid_students[] = [
            'gr_no' => $stu['gr_no'],
            'name' => $stu['name'],
            'course' => $stu['course']
        ];
    }
}
// --- END: Unpaid Students for Current Month Popup ---

// Check if user is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Get dashboard statistics
$stats = [];

// Total students
$result = $conn->query("SELECT COUNT(*) as total FROM students WHERE status = 'Active'");
$stats['students'] = $result->fetch_assoc()['total'];

// Total teachers
$result = $conn->query("SELECT COUNT(*) as total FROM teachers WHERE status = 'Active'");
$stats['teachers'] = $result->fetch_assoc()['total'];

// Total courses
$result = $conn->query("SELECT COUNT(*) as total FROM courses");
$stats['courses'] = $result->fetch_assoc()['total'];

// Left students
$result = $conn->query("SELECT COUNT(*) as total FROM left_students");
$stats['left_students'] = $result->fetch_assoc()['total'];

// PHP logic for New vs. Left Students chart filters
$current_month = date('m');
$current_year = date('Y');

$filter_month = $_GET['month'] ?? $current_month;
$filter_year = $_GET['year'] ?? $current_year;

// Count new students for the selected month and year
$new_sql = "SELECT COUNT(*) as count FROM students WHERE MONTH(date_of_admission) = ? AND YEAR(date_of_admission) = ?";
$new_stmt = $conn->prepare($new_sql);
$new_stmt->bind_param("ii", $filter_month, $filter_year);
$new_stmt->execute();
$new_students_count = $new_stmt->get_result()->fetch_assoc()['count'] ?? 0;

// Count left students for the selected month and year
$left_sql = "SELECT COUNT(*) as count FROM left_students WHERE MONTH(left_date) = ? AND YEAR(left_date) = ?";
$left_stmt = $conn->prepare($left_sql);
if ($left_stmt === false) {
    die('SQL Prepare Error: ' . htmlspecialchars($conn->error));
}
$left_stmt->bind_param("ii", $filter_month, $filter_year);
$left_stmt->execute();
$left_students_count = $left_stmt->get_result()->fetch_assoc()['count'] ?? 0;

// Get monthly student data for chart
$monthly_data = [];
$result = $conn->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count 
                       FROM students 
                       WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                       GROUP BY month ORDER BY month");
while ($row = $result->fetch_assoc()) {
    $monthly_data[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - ACADEMY Management System</title>
    <link rel="stylesheet" href="../Assets/css/font-awesome-custom.css">
    <style>
    /* Fallback fonts in case Poppins is not available offline */
    body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Oxygen', 'Ubuntu', 'Cantarell', 'Fira Sans', 'Droid Sans', 'Helvetica Neue', sans-serif; }
</style>
    <script src="../Assets/js/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Oxygen', 'Ubuntu', 'Cantarell', 'Fira Sans', 'Droid Sans', 'Helvetica Neue', sans-serif;
            background: #f8f9fa;
            overflow-x: hidden;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
            color: white;
            transition: all 0.3s ease;
            position: fixed;
            height: 100vh;
            z-index: 1000;
            overflow-y: auto;
        }

        .sidebar.collapsed {
            width: 70px;
        }

        .sidebar.collapsed .nav-text,
        .sidebar.collapsed .sidebar-header h3,
        .sidebar.collapsed .sidebar-header p {
            display: none;
        }

        .sidebar.collapsed .nav-link {
            justify-content: center;
            padding: 15px 10px;
        }

        .sidebar.collapsed .nav-link i {
            margin-right: 0;
            font-size: 18px;
        }

        .sidebar.collapsed .submenu {
            display: none;
        }

        .sidebar.collapsed .nav-arrow {
            display: none;
        }

        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-header h3 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .sidebar-header p {
            font-size: 12px;
            opacity: 0.8;
        }

        .sidebar-toggle {
            position: absolute;
            top: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            padding: 8px;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .sidebar-toggle:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .nav-menu {
            padding: 20px 0;
        }

        .nav-item {
            position: relative;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.1);
            border-left-color: #fff;
            transform: translateX(5px);
        }

        .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
            border-left-color: #fff;
        }

        .nav-link i {
            width: 20px;
            margin-right: 15px;
            font-size: 16px;
        }

        .nav-text {
            font-size: 14px;
            font-weight: 500;
        }

        .submenu {
            background: rgba(0, 0, 0, 0.1);
            overflow: hidden;
            max-height: 0;
            transition: max-height 0.3s ease;
        }

        .submenu.active {
            max-height: 300px;
        }

        .submenu-link {
            padding: 12px 20px 12px 55px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            display: block;
            font-size: 13px;
            transition: all 0.3s ease;
        }

        .submenu-link:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }

        .nav-arrow {
            margin-left: auto;
            transition: transform 0.3s ease;
        }

        .nav-arrow.rotated {
            transform: rotate(90deg);
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            transition: margin-left 0.3s ease;
            padding: 20px;
        }

        .main-content.expanded {
            margin-left: 70px;
        }

        .top-bar {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 30px;
            padding: 20px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .welcome-text h1 {
            color: #333;
            font-size: 24px;
            font-weight: 600;
        }

        .welcome-text p {
            color: #666;
            font-size: 14px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }

        .logout-btn {
            background: #ff6b6b;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            font-size: 14px;
        }

        .logout-btn:hover {
            background: #ff5252;
            transform: translateY(-2px);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--gradient-start), var(--gradient-end));
        }

        .stat-card.students {
            --gradient-start: #667eea;
            --gradient-end: #764ba2;
        }

        .stat-card.teachers {
            --gradient-start: #f093fb;
            --gradient-end: #f5576c;
        }

        .stat-card.classes {
            --gradient-start: #4facfe;
            --gradient-end: #00f2fe;
        }

        .stat-card.left-students {
            --gradient-start: #43e97b;
            --gradient-end: #38f9d7;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            color: white;
            font-size: 24px;
        }

        .stat-number {
            font-size: 32px;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #666;
            font-size: 14px;
            font-weight: 500;
        }

        /* Charts Section */
        .charts-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }

        .chart-card {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            height: 300px;
        }

        .chart-container {
            height: 220px;
            position: relative;
        }

        .chart-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 20px;
        }

        .chart-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
        }

        .chart-filters {
            display: flex;
            gap: 10px;
        }

        .filter-btn {
            padding: 8px 15px;
            border: 1px solid #e1e5e9;
            background: white;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 12px;
        }

        .filter-btn.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .charts-section {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }

            .chart-card {
                height: 250px;
            }

            .chart-container {
                height: 180px;
            }
        }

        /* Keyboard Shortcuts */
        .shortcuts-info {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: rgba(0, 0, 0, 0.8);
            color: white;
            padding: 15px;
            border-radius: 10px;
            font-size: 12px;
            z-index: 1000;
            display: none;
        }

        .shortcuts-info.show {
            display: block;
        }

        .shortcut-key {
            background: #333;
            padding: 2px 6px;
            border-radius: 4px;
            margin: 0 2px;
        }
    </style>
</head>
<body>
<!-- <div style="position: absolute; top: 20px; right: 40px; z-index: 1000;">
     style="background: #667eea; color: #fff; padding: 10px 22px; border-radius: 8px; font-weight: 600; text-decoration: none; box-shadow: 0 2px 8px rgba(102,126,234,0.08);">Back to Dashboard</a>
</div> -->
<?php if (!empty($unpaid_students)) : ?>
<div id="unpaidPopup" style="position:fixed; top:30px; left:50%; transform:translateX(-50%); z-index:2000; background:#fffbe6; border:2px solid #ffb300; color:#222; box-shadow:0 6px 32px rgba(0,0,0,0.13); border-radius:10px; padding:24px 36px; min-width:320px; max-width:90vw;">
    <div style="font-weight:600; color:#b26a00; font-size:1.15rem; margin-bottom:12px;">
        <i class="fas fa-exclamation-triangle" style="color:#ffb300;"></i> Unpaid Students - <?php echo $current_month . ' ' . $current_year; ?>
    </div>
    <div style="max-height:220px; overflow-y:auto;">
        <table style="width:100%; font-size:1rem;">
            <thead><tr style="color:#b26a00;"><th>Gr. No</th><th>Name</th><th>Class</th></tr></thead>
            <tbody>
            <?php foreach($unpaid_students as $stu): ?>
                <tr><td><?php echo htmlspecialchars($stu['gr_no']); ?></td><td><?php echo htmlspecialchars($stu['name']); ?></td><td><?php echo htmlspecialchars($stu['course']); ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <button onclick="document.getElementById('unpaidPopup').style.display='none';" style="margin-top:14px; background:#ffb300; color:white; border:none; border-radius:6px; padding:7px 22px; font-weight:500; cursor:pointer;">Close</button>
</div>
<script>window.onload = function(){document.getElementById('unpaidPopup').style.display='block';}</script>
<?php endif; ?>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h3>AFTAB ACADEMY</h3>
                <p>Admin Panel</p>
                <button class="sidebar-toggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
            </div>

            <nav class="nav-menu">
                <div class="nav-item">
                    <a href="dashboard.php" class="nav-link active">
                        <i class="fas fa-tachometer-alt"></i>
                        <span class="nav-text">Dashboard</span>
                    </a>
                </div>

                <div class="nav-item">
                    <a href="#" class="nav-link" onclick="toggleSubmenu('students')">
                        <i class="fas fa-user-graduate"></i>
                        <span class="nav-text">Students</span>
                        <i class="fas fa-chevron-right nav-arrow" id="students-arrow"></i>
                    </a>
                    <div class="submenu" id="students-submenu">
                        <a href="students.php" class="submenu-link">All Students</a>
                        <a href="add_student.php" class="submenu-link">Add Student</a>
                        <a href="left_students.php" class="submenu-link">Left Students</a>
                    </div>
                </div>

                <div class="nav-item">
                    <a href="#" class="nav-link" onclick="toggleSubmenu('teachers')">
                        <i class="fas fa-chalkboard-teacher"></i>
                        <span class="nav-text">Teachers</span>
                        <i class="fas fa-chevron-right nav-arrow" id="teachers-arrow"></i>
                    </a>
                    <div class="submenu" id="teachers-submenu">
                        <a href="teachers.php" class="submenu-link">All Teachers</a>
                        <a href="add_teacher.php" class="submenu-link">Add Teacher</a>
                        <a href="salary_history.php" class="submenu-link">Salary History</a>
                    </div>
                </div>

                <div class="nav-item">
                    <a href="#" class="nav-link" onclick="toggleSubmenu('academics')">
                        <i class="fas fa-book"></i>
                        <span class="nav-text">Academics</span>
                        <i class="fas fa-chevron-right nav-arrow" id="academics-arrow"></i>
                    </a>
                    <div class="submenu" id="academics-submenu">
                        <a href="subjects.php" class="submenu-link">Subjects</a>
                        <a href="timetable.php" class="submenu-link">Time Table</a>
                        <a href="attendance.php" class="submenu-link">Attendance</a>
                        
                    </div>
                </div>

                <div class="nav-item">
                    <a href="#" class="nav-link" onclick="toggleSubmenu('finance')">
                        <i class="fas fa-dollar-sign"></i>
                        <span class="nav-text">Finance</span>
                        <i class="fas fa-chevron-right nav-arrow" id="finance-arrow"></i>
                    </a>
                    <div class="submenu" id="finance-submenu">
                        <a href="fee_collection.php" class="submenu-link">Fee Collection</a>
                        <a href="reports.php" class="submenu-link">Reports</a>
                        <a href="expenses.php" class="submenu-link"><i class="fas fa-wallet"></i> Expenses & Financial Report</a>
                    </div>
                </div>

                <!-- Stationary Work Submenu -->
                <div class="nav-item">
                    <a href="#" class="nav-link" onclick="toggleSubmenu('stationary')" id="stationary-link">
                        <i class="fas fa-archive"></i>
                        <span class="nav-text">Stationary Work</span>
                        <i class="fas fa-chevron-right nav-arrow" id="stationary-arrow"></i>
                    </a>
                    <div class="submenu" id="stationary-submenu">
                        <a href="notification_paper.php" class="submenu-link">
                            <i class="fas fa-file-alt"></i>
                            Notification Paper
                        </a>
                        <a href="Certificate.php" class="submenu-link">
                            <i class="fas fa-certificate"></i>
                            Certificate Generator
                        </a>
                    </div>
                </div>

                <!-- Settings -->
                <div class="nav-item">
                    <a href="settings.php" class="nav-link">
                        <i class="fas fa-cog"></i>
                        <span class="nav-text">Settings</span>
                    </a>
                </div>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <div class="top-bar">
                <div class="welcome-text">
                    <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>!</h1>
                    <p>Here's what's happening in your Academy today</p>
                </div>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['admin_username'], 0, 1)); ?>
                    </div>
                    <a href="logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card students">
                    <div class="stat-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <div class="stat-number"><?php echo $stats['students']; ?></div>
                    <div class="stat-label">Total Students</div>
                </div>

                <div class="stat-card teachers">
                    <div class="stat-icon">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <div class="stat-number"><?php echo $stats['teachers']; ?></div>
                    <div class="stat-label">Total Teachers</div>
                </div>

                <div class="stat-card classes">
                    <div class="stat-icon">
                        <i class="fas fa-school"></i>
                    </div>
                    <div class="stat-number"><?php echo $stats['courses']; ?></div>
                    <div class="stat-label">Active Courses</div>
                </div>

                <div class="stat-card left-students">
                    <div class="stat-icon">
                        <i class="fas fa-user-times"></i>
                    </div>
                    <div class="stat-number"><?php echo $stats['left_students']; ?></div>
                    <div class="stat-label">Left Students</div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="charts-section">
                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">Student Growth</h3>
                        <div class="chart-filters">
                            <button class="filter-btn active" onclick="updateChart('monthly')">Monthly</button>
                            <button class="filter-btn" onclick="updateChart('quarterly')">Quarterly</button>
                            <button class="filter-btn" onclick="updateChart('yearly')">Yearly</button>
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="studentChart"></canvas>
                    </div>
                </div>

                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">New vs. Left Students</h3>
                        <div class="chart-filters">
                            <form method="GET" action="" style="display: flex; align-items: center; gap: 10px; background: #f7f7f9; padding: 8px; border-radius: 10px;">
                                <select name="month" class="form-control form-control-sm" style="border-radius: 8px; border: 1px solid #e1e5e9;">
                                    <?php for ($m = 1; $m <= 12; $m++): ?>
                                        <option value="<?php echo $m; ?>" <?php if ($m == $filter_month) echo 'selected'; ?>><?php echo date('F', mktime(0, 0, 0, $m, 10)); ?></option>
                                    <?php endfor; ?>
                                </select>
                                <select name="year" class="form-control form-control-sm" style="border-radius: 8px; border: 1px solid #e1e5e9;">
                                    <?php for ($y = date('Y'); $y >= 2020; $y--): ?>
                                        <option value="<?php echo $y; ?>" <?php if ($y == $filter_year) echo 'selected'; ?>><?php echo $y; ?></option>
                                    <?php endfor; ?>
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm" style="background: #667eea; border: none; border-radius: 8px; padding: 8px 15px;">Filter</button>
                            </form>
                        </div>
                    </div>
                    <div class="chart-container">
                        <canvas id="classChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Keyboard Shortcuts Info -->
    <div class="shortcuts-info" id="shortcutsInfo">
        <h4>Keyboard Shortcuts:</h4>
        <ul style="padding-left: 18px;">
            <li><b>Alt+D</b> - Dashboard</li>
            <li><b>Alt+S</b> - Students</li>
            <li><b>Alt+T</b> - Teachers</li>
            <li><b>Alt+A</b> - Academics</li>
            <li><b>Alt+F</b> - Finance</li>
            <li><b>Alt+R</b> - Results</li>
            <li><b>Alt+C</b> - Settings</li>
            <li><b>Alt+I</b> - ID Card Records</li>
            <li><b>Alt+G</b> - Generate ID Card</li>
        </ul>
    </div>

    <script>
        // Wait for DOM to be fully loaded
        document.addEventListener('DOMContentLoaded', function() {
            // Charts
            const monthlyData = <?php echo json_encode($monthly_data); ?>;
            console.log('Monthly Data:', monthlyData); // Debug data

            // Student Growth Chart
            const studentCanvas = document.getElementById('studentChart');
            if (studentCanvas && monthlyData.length > 0) {
                const studentCtx = studentCanvas.getContext('2d');
                const studentChart = new Chart(studentCtx, {
                    type: 'line',
                    data: {
                        labels: monthlyData.map(item => item.month),
                        datasets: [{
                            label: 'New Students',
                            data: monthlyData.map(item => item.count),
                            borderColor: '#667eea',
                            backgroundColor: 'rgba(102, 126, 234, 0.1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: false
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: {
                                    color: 'rgba(0,0,0,0.1)'
                                }
                            },
                            x: {
                                grid: {
                                    display: false
                                }
                            }
                        }
                    }
                });
            }

            // Class Distribution Chart
            const classCanvas = document.getElementById('classChart');
            if (classCanvas) {
                const classCtx = classCanvas.getContext('2d');
                const classChart = new Chart(classCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['New Students', 'Left Students'],
                        datasets: [{
                            data: [<?php echo $new_students_count; ?>, <?php echo $left_students_count; ?>],
                            backgroundColor: [
                                '#667eea','#f5576c'
                            ],
                            borderWidth: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 20,
                                    usePointStyle: true
                                }
                            }
                        }
                    }
                });
            }
        });

        // Sidebar Toggle
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');
        }

        // Submenu Toggle
        function toggleSubmenu(menuId) {
            const submenu = document.getElementById(menuId + '-submenu');
            const arrow = document.getElementById(menuId + '-arrow');

            submenu.classList.toggle('active');
            arrow.classList.toggle('rotated');
        }

        function toggleShortcuts() {
            const shortcutsInfo = document.getElementById('shortcutsInfo');
            shortcutsInfo.classList.toggle('show');

            setTimeout(() => {
                shortcutsInfo.classList.remove('show');
            }, 5000);
        }

        // Chart Update Function
        function updateChart(period) {
            // Remove active class from all buttons
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.classList.remove('active');
            });

            // Add active class to clicked button
            event.target.classList.add('active');

            // Here you would typically make an AJAX call to get new data
            // For now, we'll just show a simple animation
            if (typeof studentChart !== 'undefined') {
                studentChart.data.datasets[0].data = monthlyData.map(item => item.count * (period === 'quarterly' ? 3 : (period === 'yearly' ? 12 : 1)));
                studentChart.update();
            }
        }

        // Mobile sidebar toggle
        function toggleMobileSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('active');
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar');
            const sidebarToggle = document.querySelector('.sidebar-toggle');

            if (window.innerWidth <= 768 &&
                !sidebar.contains(e.target) &&
                !sidebarToggle.contains(e.target)) {
                sidebar.classList.remove('active');
            }
        });
    </script>
</body>
</html> 