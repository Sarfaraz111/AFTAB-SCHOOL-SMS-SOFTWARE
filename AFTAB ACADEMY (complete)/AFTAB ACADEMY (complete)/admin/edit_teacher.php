<?php
session_start();
require_once '../database/config.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';
$teacher = null;

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: teachers.php");
    exit();
}

$teacher_id = $_GET['id'];

// Fetch teacher data
$stmt = $conn->prepare("SELECT * FROM teachers WHERE id = ?");
$stmt->bind_param("i", $teacher_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 1) {
    $teacher = $result->fetch_assoc();
} else {
    $error = "Teacher not found.";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $teacher) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $subject = trim($_POST['subject']);
    $salary = $_POST['salary'];
    $joining_date = $_POST['joining_date'];

    $errors = [];
    if (empty($name)) $errors[] = "Teacher name is required";
    if (empty($phone)) $errors[] = "Phone number is required";
    if (empty($subject)) $errors[] = "Subject is required";
    if (empty($salary)) $errors[] = "Salary is required";
    if (empty($joining_date)) $errors[] = "Joining date is required";

    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address";
    }

    if (!preg_match('/^03\d{9}$/', $phone)) {
        $errors[] = "Phone number must be in format: 03xxxxxxxxx";
    }

    if (!is_numeric($salary) || $salary < 0) {
        $errors[] = "Please enter a valid salary amount";
    }

    if (empty($errors)) {
        $sql = "UPDATE teachers SET name = ?, email = ?, phone = ?, subject = ?, salary = ?, joining_date = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssdsi", $name, $email, $phone, $subject, $salary, $joining_date, $teacher_id);
        
        if ($stmt->execute()) {
            $success = "Teacher updated successfully!";
            // Refresh teacher data
            $stmt = $conn->prepare("SELECT * FROM teachers WHERE id = ?");
            $stmt->bind_param("i", $teacher_id);
            $stmt->execute();
            $teacher = $stmt->get_result()->fetch_assoc();
        } else {
            $error = "Error updating teacher: " . $conn->error;
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

$subjects_result = $conn->query("SELECT DISTINCT subject FROM teachers WHERE subject IS NOT NULL ORDER BY subject");
$existing_subjects = [];
while ($row = $subjects_result->fetch_assoc()) {
    $existing_subjects[] = $row['subject'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Teacher - School Management System</title>
    <link rel="stylesheet" href="assets/css/font-awesome-custom.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .container { max-width: 800px; margin: 20px auto; }
        .form-header { background: white; padding: 25px; border-radius: 15px 15px 0 0; display: flex; justify-content: space-between; align-items: center; }
        .form-title { font-size: 24px; font-weight: 600; }
        .back-btn { background: #6c757d; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 500; }
        .form-container { background: white; border-radius: 0 0 15px 15px; padding: 30px; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-danger { background: #f8d7da; color: #721c24; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; }
        .form-control { width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; }
        .form-actions { display: flex; justify-content: center; margin-top: 20px; }
        .btn-submit { background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 12px 30px; border: none; border-radius: 8px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="container">
        <div class="form-header">
            <h1 class="form-title"><i class="fas fa-user-edit"></i> Edit Teacher</h1>
            <a href="teachers.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Teachers</a>
        </div>
        <div class="form-container">
            <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>

            <?php if ($teacher): ?>
            <form id="teacherForm" method="POST" action="">
                <div class="form-group">
                    <label for="name" class="required">Teacher Name</label>
                    <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($teacher['name']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($teacher['email']); ?>">
                </div>
                <div class="form-group">
                    <label for="phone" class="required">Phone Number</label>
                    <input type="text" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($teacher['phone']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="subject" class="required">Subject</label>
                    <input type="text" id="subject" name="subject" class="form-control" value="<?php echo htmlspecialchars($teacher['subject']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="salary" class="required">Salary</label>
                    <input type="number" id="salary" name="salary" class="form-control" value="<?php echo htmlspecialchars($teacher['salary']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="joining_date" class="required">Joining Date</label>
                    <input type="date" id="joining_date" name="joining_date" class="form-control" value="<?php echo htmlspecialchars($teacher['joining_date']); ?>" required>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-submit"><i class="fas fa-save"></i> Update Teacher</button>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
