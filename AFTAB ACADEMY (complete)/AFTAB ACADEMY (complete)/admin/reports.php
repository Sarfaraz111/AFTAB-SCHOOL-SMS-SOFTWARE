<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

require_once '../database/config.php';

// Check database connection
if (!isset($conn) || !$conn) {
    die('<div style="color:red; font-weight:bold;">Database connection not established. Please check your config.php file.</div>');
}
if ($conn->connect_error) {
    die('<div style="color:red; font-weight:bold;">Database connection failed: ' . htmlspecialchars($conn->connect_error) . '</div>');
}

// Get filter parameters
$report_type = $_GET['report_type'] ?? 'students';
$class_filter = $_GET['class'] ?? '';
$month_filter = $_GET['month'] ?? '';
$year_filter = $_GET['year'] ?? date('Y');
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$student_search = $_GET['student_search'] ?? '';

// Get data based on report type
$data = [];
$summary = [];

function safe_prepare($conn, $query, $types = '', $params = []) {
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        die('<div style="color:red; font-weight:bold;">Query preparation failed: ' . htmlspecialchars($conn->error) . '</div>');
    }
    if ($types && $params) {
        $stmt->bind_param($types, ...$params);
    }
    if (!$stmt->execute()) {
        die('<div style="color:red; font-weight:bold;">Query execution failed: ' . htmlspecialchars($stmt->error) . '</div>');
    }
    return $stmt;
}

switch ($report_type) {
    case 'students':
        $query = "SELECT * FROM students WHERE 1=1";
        $params = [];
        $types = "";
        if ($class_filter) {
            $query .= " AND class = ?";
            $params[] = $class_filter;
            $types .= "s";
        }
        if ($student_search) {
            $query .= " AND (name LIKE ? OR gr_no LIKE ?)";
            $searchTerm = "%{$student_search}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $types .= "ss";
        }
        $stmt = safe_prepare($conn, $query, $types, $params);
        $result = $stmt->get_result();
        if (!$result) {
            die('<div style="color:red; font-weight:bold;">Failed to fetch students: ' . htmlspecialchars($stmt->error) . '</div>');
        }
        $data = $result->fetch_all(MYSQLI_ASSOC);
        // Summary
        $summary['total'] = count($data);
        $summary['by_class'] = [];
        foreach ($data as $student) {
            $class = $student['course'];
            if (!isset($summary['by_class'][$class])) {
                $summary['by_class'][$class] = 0;
            }
            $summary['by_class'][$class]++;
        }
        break;
    case 'fees':
        $query = "SELECT fp.*, s.name as student_name, s.Course, s.gr_no 
                  FROM fee_payments fp 
                  JOIN students s ON fp.student_id = s.id 
                  WHERE 1=1";
        $params = [];
        $types = "";
        if ($class_filter) {
            $query .= " AND s.course = ?";
            $params[] = $class_filter;
            $types .= "s";
        }
        if ($month_filter) {
            $query .= " AND fp.month = ?";
            $params[] = $month_filter;
            $types .= "s";
        }
        if ($year_filter) {
            $query .= " AND fp.year = ?";
            $params[] = $year_filter;
            $types .= "i";
        }
        $stmt = safe_prepare($conn, $query, $types, $params);
        $result = $stmt->get_result();
        if (!$result) {
            die('<div style="color:red; font-weight:bold;">Failed to fetch fees: ' . htmlspecialchars($stmt->error) . '</div>');
        }
        $data = $result->fetch_all(MYSQLI_ASSOC);
        // Summary
        $summary['total_paid'] = 0;
        $summary['total_unpaid'] = 0;
        foreach ($data as $payment) {
            if ($payment['status'] == 'Paid') {
                $summary['total_paid'] += $payment['amount'];
            } else {
                $summary['total_unpaid'] += $payment['amount'];
            }
        }
        break;
    case 'attendance':
        $query = "SELECT a.*, s.name as student_name, s.Course, s.gr_no 
                  FROM attendance a 
                  JOIN students s ON a.student_id = s.id 
                  WHERE a.type = 'student'";
        $params = [];
        $types = "";
        if ($class_filter) {
            $query .= " AND s.Course = ?";
            $params[] = $class_filter;
            $types .= "s";
        }
        if ($date_from) {
            $query .= " AND a.date >= ?";
            $params[] = $date_from;
            $types .= "s";
        }
        if ($date_to) {
            $query .= " AND a.date <= ?";
            $params[] = $date_to;
            $types .= "s";
        }
        $stmt = safe_prepare($conn, $query, $types, $params);
        $result = $stmt->get_result();
        if (!$result) {
            die('<div style="color:red; font-weight:bold;">Failed to fetch attendance: ' . htmlspecialchars($stmt->error) . '</div>');
        }
        $data = $result->fetch_all(MYSQLI_ASSOC);
        // Summary
        $summary['present'] = 0;
        $summary['absent'] = 0;
        $summary['late'] = 0;
        foreach ($data as $attendance) {
            switch ($attendance['status']) {
                case 'Present':
                    $summary['present']++;
                    break;
                case 'Absent':
                    $summary['absent']++;
                    break;
                case 'Late':
                    $summary['late']++;
                    break;
            }
        }
        break;
    case 'teachers':
        $query = "SELECT * FROM teachers WHERE 1=1";
        $stmt = safe_prepare($conn, $query);
        $result = $stmt->get_result();
        if (!$result) {
            die('<div style="color:red; font-weight:bold;">Failed to fetch teachers: ' . htmlspecialchars($stmt->error) . '</div>');
        }
        $data = $result->fetch_all(MYSQLI_ASSOC);
        // Summary
        $summary['total'] = count($data);
        $summary['active'] = 0;
        $summary['inactive'] = 0;
        foreach ($data as $teacher) {
            if ($teacher['status'] == 'Active') {
                $summary['active']++;
            } else {
                $summary['inactive']++;
            }
        }
        break;
}

// Get courses for filter
$classes = [];
$courses_result = $conn->query("SELECT name FROM courses ORDER BY name");
if ($courses_result) {
    while ($row = $courses_result->fetch_assoc()) {
        $classes[] = $row['name'];
    }
}
$months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - School Management System</title>
    <link rel="stylesheet" href="assets/css/font-awesome-custom.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            animation: slideInDown 0.6s ease-out;
        }

        .header h1 {
            color: #2c3e50;
            font-size: 2.5rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header p {
            color: #7f8c8d;
            font-size: 1.1rem;
        }

        .filters-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
            animation: slideInUp 0.6s ease-out;
        }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }

        .filter-group select,
        .filter-group input {
            padding: 12px 15px;
            border: 2px solid #e1e8ed;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        .filter-group select:focus,
        .filter-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .filter-buttons {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(245, 87, 108, 0.3);
        }

        .btn-success {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(79, 172, 254, 0.3);
        }

        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .summary-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
            animation: slideInUp 0.6s ease-out;
            transition: transform 0.3s ease;
        }

        .summary-card:hover {
            transform: translateY(-5px);
        }

        .summary-card h3 {
            color: #2c3e50;
            font-size: 1.2rem;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .summary-value {
            font-size: 2.5rem;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 10px;
        }

        .summary-label {
            color: #7f8c8d;
            font-size: 0.9rem;
        }

        .report-table {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            animation: slideInUp 0.6s ease-out;
        }

        .table-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-header h2 {
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .export-buttons {
            display: flex;
            gap: 10px;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 15px 20px;
            text-align: left;
            border-bottom: 1px solid #e1e8ed;
        }

        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
            font-size: 0.9rem;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-paid {
            background: #d4edda;
            color: #155724;
        }

        .status-unpaid {
            background: #f8d7da;
            color: #721c24;
        }

        .status-present {
            background: #d4edda;
            color: #155724;
        }

        .status-absent {
            background: #f8d7da;
            color: #721c24;
        }

        .status-late {
            background: #fff3cd;
            color: #856404;
        }

        .status-active {
            background: #d4edda;
            color: #155724;
        }

        .status-inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .no-data {
            text-align: center;
            padding: 50px;
            color: #7f8c8d;
            font-size: 1.1rem;
        }

        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }
            
            .header h1 {
                font-size: 2rem;
            }
            
            .filters-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-buttons {
                flex-direction: column;
            }
            
            .summary-cards {
                grid-template-columns: 1fr;
            }
            
            .table-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .export-buttons {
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
        <!-- Header -->
        <div class="header">
            <h1>
                <i class="fas fa-chart-bar"></i>
                Reports & Analytics
            </h1>
            <p>Generate comprehensive reports and analyze school data</p>
        </div>

        <!-- Filters Section -->
        <div class="filters-section">
            <form method="GET" action="">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label for="student_search"><i class="fas fa-search"></i> Search Student</label>
                        <input type="text" id="student_search" name="student_search" value="<?= htmlspecialchars($student_search ?? '') ?>" placeholder="Enter Name, GR No, etc.">
                    </div>
                    <div class="filter-group">
                        <label for="report_type"><i class="fas fa-file-alt"></i> Report Type</label>
                        <select id="report_type" name="report_type" onchange="this.form.submit()">
                            <option value="students" <?php echo $report_type == 'students' ? 'selected' : ''; ?>>Student Reports</option>
                            <option value="fees" <?php echo $report_type == 'fees' ? 'selected' : ''; ?>>Fee Reports</option>
                            <option value="attendance" <?php echo $report_type == 'attendance' ? 'selected' : ''; ?>>Attendance Reports</option>
                            <option value="teachers" <?php echo $report_type == 'teachers' ? 'selected' : ''; ?>>Teacher Reports</option>
                        </select>
                    </div>

                    <?php if ($report_type == 'students' || $report_type == 'fees' || $report_type == 'attendance'): ?>
                    <div class="filter-group">
                        <label for="class">Course</label>
                        <select id="class" name="class">
                            <option value="">All Courses</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class; ?>" <?php echo $class_filter == $class ? 'selected' : ''; ?>><?php echo $class; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <?php if ($report_type == 'fees'): ?>
                    <div class="filter-group">
                        <label for="month">Month</label>
                        <select id="month" name="month">
                            <option value="">All Months</option>
                            <?php foreach ($months as $month): ?>
                                <option value="<?php echo $month; ?>" <?php echo $month_filter == $month ? 'selected' : ''; ?>><?php echo $month; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <?php if ($report_type == 'fees' || $report_type == 'attendance'): ?>
                    <div class="filter-group">
                        <label for="year">Year</label>
                        <input type="number" id="year" name="year" value="<?php echo $year_filter; ?>" min="2000" max="<?php echo date('Y')+1; ?>">
                    </div>
                    <?php endif; ?>

                    <?php if ($report_type == 'attendance'): ?>
                    <div class="filter-group">
                        <label for="date_from">Date From</label>
                        <input type="date" id="date_from" name="date_from" value="<?php echo $date_from; ?>">
                    </div>
                    <div class="filter-group">
                        <label for="date_to">Date To</label>
                        <input type="date" id="date_to" name="date_to" value="<?php echo $date_to; ?>">
                    </div>
                    <?php endif; ?>
                </div>

                </div>
            </form>
            <div class="filter-buttons">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i>
                        Apply Filters
                    </button>
                    <a href="reports.php" class="btn btn-secondary">
                        <i class="fas fa-refresh"></i>
                        Reset Filters
                    </a>
                </div>
            </form>
        </div>

        <!-- Summary Cards -->
        <?php if (!empty($summary)): ?>
        <div class="summary-cards">
            <?php if ($report_type == 'students'): ?>
                <div class="summary-card">
                    <h3><i class="fas fa-users"></i> Total Students</h3>
                    <div class="summary-value"><?php echo $summary['total']; ?></div>
                    <div class="summary-label">Registered students</div>
                </div>
                <?php foreach ($summary['by_class'] as $class => $count): ?>
                <div class="summary-card">
                    <h3><i class="fas fa-graduation-cap"></i> Class <?php echo $class; ?></h3>
                    <div class="summary-value"><?php echo $count; ?></div>
                    <div class="summary-label">Students in class</div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if ($report_type == 'fees'): ?>
                <div class="summary-card">
                    <h3><i class="fas fa-money-bill-wave"></i> Total Paid</h3>
                    <div class="summary-value">Rs. <?php echo number_format($summary['total_paid'], 2); ?></div>
                    <div class="summary-label">Total fees collected</div>
                </div>
                <div class="summary-card">
                    <h3><i class="fas fa-exclamation-triangle"></i> Total Unpaid</h3>
                    <div class="summary-value">Rs. <?php echo number_format($summary['total_unpaid'], 2); ?></div>
                    <div class="summary-label">Outstanding fees</div>
                </div>
            <?php endif; ?>

            <?php if ($report_type == 'attendance'): ?>
                <div class="summary-card">
                    <h3><i class="fas fa-check-circle"></i> Present</h3>
                    <div class="summary-value"><?php echo $summary['present']; ?></div>
                    <div class="summary-label">Students present</div>
                </div>
                <div class="summary-card">
                    <h3><i class="fas fa-times-circle"></i> Absent</h3>
                    <div class="summary-value"><?php echo $summary['absent']; ?></div>
                    <div class="summary-label">Students absent</div>
                </div>
                <div class="summary-card">
                    <h3><i class="fas fa-clock"></i> Late</h3>
                    <div class="summary-value"><?php echo $summary['late']; ?></div>
                    <div class="summary-label">Students late</div>
                </div>
            <?php endif; ?>

            <?php if ($report_type == 'teachers'): ?>
                <div class="summary-card">
                    <h3><i class="fas fa-chalkboard-teacher"></i> Total Teachers</h3>
                    <div class="summary-value"><?php echo $summary['total']; ?></div>
                    <div class="summary-label">Registered teachers</div>
                </div>
                <div class="summary-card">
                    <h3><i class="fas fa-user-check"></i> Active</h3>
                    <div class="summary-value"><?php echo $summary['active']; ?></div>
                    <div class="summary-label">Active teachers</div>
                </div>
                <div class="summary-card">
                    <h3><i class="fas fa-user-times"></i> Inactive</h3>
                    <div class="summary-value"><?php echo $summary['inactive']; ?></div>
                    <div class="summary-label">Inactive teachers</div>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Report Table -->
        <div class="report-table">
            <div class="table-header">
                <h2>
                    <?php
                    switch ($report_type) {
                        case 'students':
                            echo '<i class="fas fa-users"></i> Student Report';
                            break;
                        case 'fees':
                            echo '<i class="fas fa-money-bill-wave"></i> Fee Report';
                            break;
                        case 'attendance':
                            echo '<i class="fas fa-calendar-check"></i> Attendance Report';
                            break;
                        case 'teachers':
                            echo '<i class="fas fa-chalkboard-teacher"></i> Teacher Report';
                            break;
                    }
                    ?>
                </h2>
                <div class="export-buttons">
                    <button class="btn btn-success" onclick="exportToPDF()">
                        <i class="fas fa-file-pdf"></i> Export PDF
                    </button>
                    <button class="btn btn-primary" onclick="exportToExcel()">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </button>
                </div>
            </div>

            <div class="table-container">
                <?php if (empty($data)): ?>
                    <div class="no-data">
                        <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 20px; color: #bdc3c7;"></i>
                        <p>No data found for the selected filters.</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <?php
                                switch ($report_type) {
                                    case 'students':
                                        echo '<th>GR No</th><th>Name</th><th>Class</th><th>Gender</th><th>Phone</th><th>Admission Date</th>';
                                        break;
                                    case 'fees':
                                        echo '<th>Student</th><th>GR No</th><th>Class</th><th>Amount</th><th>Month</th><th>Year</th><th>Date Paid</th><th>Status</th>';
                                        break;
                                    case 'attendance':
                                        echo '<th>Student</th><th>GR No</th><th>Class</th><th>Date</th><th>Status</th>';
                                        break;
                                    case 'teachers':
                                        echo '<th>Name</th><th>Email</th><th>Phone</th><th>Subject</th><th>Salary</th><th>Status</th>';
                                        break;
                                }
                                ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($data as $row): ?>
                                <tr>
                                    <?php
                                    switch ($report_type) {
                                        case 'students':
                                            echo '<td>' . htmlspecialchars($row['gr_no']) . '</td>';
                                            echo '<td>' . htmlspecialchars($row['name']) . '</td>';
                                            echo '<td>' . htmlspecialchars($row['course']) . '</td>';
                                            echo '<td>' . htmlspecialchars($row['gender']) . '</td>';
                                            echo '<td>' . htmlspecialchars($row['phone'] ?? '-') . '</td>';
                                            echo '<td>' . htmlspecialchars($row['admission_date'] ?? '-') . '</td>';
                                            break;
                                        case 'fees':
                                            echo '<td>' . htmlspecialchars($row['student_name']) . '</td>';
                                            echo '<td>' . htmlspecialchars($row['gr_no']) . '</td>';
                                            echo '<td>' . htmlspecialchars($row['Course']) . '</td>';
                                            echo '<td>Rs. ' . number_format($row['amount'], 2) . '</td>';
                                            echo '<td>' . htmlspecialchars($row['month']) . '</td>';
                                            echo '<td>' . htmlspecialchars($row['year']) . '</td>';
                                            echo '<td>' . htmlspecialchars($row['date_paid']) . '</td>';
                                            echo '<td><span class="status-badge status-' . strtolower($row['status']) . '">' . htmlspecialchars($row['status']) . '</span></td>';
                                            break;
                                        case 'attendance':
                                            echo '<td>' . htmlspecialchars($row['student_name']) . '</td>';
                                            echo '<td>' . htmlspecialchars($row['gr_no']) . '</td>';
                                            echo '<td>' . htmlspecialchars($row['course']) . '</td>';
                                            echo '<td>' . htmlspecialchars($row['date']) . '</td>';
                                            echo '<td><span class="status-badge status-' . strtolower($row['status']) . '">' . htmlspecialchars($row['status']) . '</span></td>';
                                            break;
                                        case 'teachers':
                                            echo '<td>' . htmlspecialchars($row['name']) . '</td>';
                                            echo '<td>' . htmlspecialchars($row['email']) . '</td>';
                                            echo '<td>' . htmlspecialchars($row['phone']) . '</td>';
                                            echo '<td>' . htmlspecialchars($row['subject']) . '</td>';
                                            echo '<td>Rs. ' . number_format($row['salary'], 2) . '</td>';
                                            echo '<td><span class="status-badge status-' . strtolower($row['status']) . '">' . htmlspecialchars($row['status']) . '</span></td>';
                                            break;
                                    }
                                    ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function exportToPDF() {
            alert('PDF export functionality will be implemented here. For now, you can use browser print function (Ctrl+P) to save as PDF.');
        }

        function exportToExcel() {
            alert('Excel export functionality will be implemented here. For now, you can copy the data manually.');
        }

        // Auto-submit form when filters change
        document.querySelectorAll('select[name], input[name]').forEach(element => {
            if (element.name !== 'report_type') {
                element.addEventListener('change', function() {
                    document.querySelector('form').submit();
                });
            }
        });
    </script>
</body>
</html> 