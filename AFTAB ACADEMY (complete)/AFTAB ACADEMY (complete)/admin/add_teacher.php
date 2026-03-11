<?php
session_start();
require_once '../database/config.php';

// Check if user is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate and sanitize input
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $subject = trim($_POST['subject']);
    $salary = $_POST['salary'];
    $joining_date = $_POST['joining_date'];

    // Validation
    $errors = [];

    if (empty($name)) $errors[] = "Teacher name is required";
    if (empty($phone)) $errors[] = "Phone number is required";
    if (empty($subject)) $errors[] = "Subject is required";
    if (empty($salary)) $errors[] = "Salary is required";
    if (empty($joining_date)) $errors[] = "Joining date is required";

    // Email validation
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address";
    }

    // Phone number validation (format: 03xxxxxxxxx)
    if (!preg_match('/^03\d{9}$/', $phone)) {
        $errors[] = "Phone number must be in format: 03xxxxxxxxx";
    }

    // Salary validation
    if (!is_numeric($salary) || $salary < 0) {
        $errors[] = "Please enter a valid salary amount";
    }

    if (empty($errors)) {
        // Insert teacher
        $sql = "INSERT INTO teachers (name, email, phone, subject, salary, joining_date) 
                VALUES (?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssds", $name, $email, $phone, $subject, $salary, $joining_date);
        
        if ($stmt->execute()) {
            $success = "Teacher added successfully!";
            // Clear form data
            $_POST = array();
        } else {
            $error = "Error adding teacher: " . $conn->error;
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

// Get unique subjects for dropdown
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
    <title>Add Teacher - School Management System</title>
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
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
        }

        .form-header {
            background: white;
            padding: 25px;
            border-radius: 15px 15px 0 0;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .form-title {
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

        .form-container {
            background: white;
            border-radius: 0 0 15px 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .form-content {
            padding: 30px;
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

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
        }

        .form-section {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 12px;
            border-left: 4px solid #f093fb;
        }

        .section-title {
            color: #333;
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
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

        .form-group label.required::after {
            content: ' *';
            color: #dc3545;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: white;
        }

        .form-control:focus {
            outline: none;
            border-color: #f093fb;
            box-shadow: 0 0 0 3px rgba(240, 147, 251, 0.1);
            transform: translateY(-1px);
        }

        .form-control.error {
            border-color: #dc3545;
            box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1);
        }

        .form-control.success {
            border-color: #28a745;
            box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
        }

        .error-message {
            color: #dc3545;
            font-size: 12px;
            margin-top: 5px;
            display: none;
        }

        .success-message {
            color: #28a745;
            font-size: 12px;
            margin-top: 5px;
            display: none;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
            padding-top: 30px;
            border-top: 1px solid #e1e5e9;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #f093fb, #f5576c);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(240, 147, 251, 0.3);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .btn-reset {
            background: #ffc107;
            color: #212529;
        }

        .btn-reset:hover {
            background: #e0a800;
            transform: translateY(-2px);
        }

        .subject-suggestions {
            background: white;
            border: 1px solid #e1e5e9;
            border-radius: 8px;
            max-height: 150px;
            overflow-y: auto;
            display: none;
            position: absolute;
            width: 100%;
            z-index: 1000;
        }

        .suggestion-item {
            padding: 10px 15px;
            cursor: pointer;
            border-bottom: 1px solid #f8f9fa;
        }

        .suggestion-item:hover {
            background: #f8f9fa;
        }

        .suggestion-item:last-child {
            border-bottom: none;
        }

        .subject-input-container {
            position: relative;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-actions {
                flex-direction: column;
            }

            .form-header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
        }

        /* Animation for form sections */
        .form-section {
            animation: slideInUp 0.6s ease-out;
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

        .form-section:nth-child(1) { animation-delay: 0.1s; }
        .form-section:nth-child(2) { animation-delay: 0.2s; }
    </style>
</head>
<body>
    <div class="container">
        <div class="form-header">
            <h1 class="form-title">
                <i class="fas fa-user-plus"></i> Add New Teacher
            </h1>
            <a href="teachers.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Teachers
            </a>
        </div>

        <div class="form-container">
            <div class="form-content">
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

                <form method="POST" action="" id="teacherForm">
                    <div class="form-grid">
                        <!-- Personal Information -->
                        <div class="form-section">
                            <h3 class="section-title">
                                <i class="fas fa-user"></i> Personal Information
                            </h3>
                            
                            <div class="form-group">
                                <label for="name" class="required">Teacher Name</label>
                                <input type="text" id="name" name="name" class="form-control" required
                                       placeholder="Enter teacher's full name" maxlength="100"
                                       value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                                <div class="error-message" id="name-error"></div>
                            </div>

                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <input type="email" id="email" name="email" class="form-control"
                                       placeholder="Enter email address (optional)" maxlength="100"
                                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                                <div class="error-message" id="email-error"></div>
                            </div>

                            <div class="form-group">
                                <label for="phone" class="required">Phone Number</label>
                                <input type="text" id="phone" name="phone" class="form-control" required
                                       placeholder="03xxxxxxxxx" maxlength="11" pattern="03[0-9]{9}"
                                       value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                                <div class="error-message" id="phone-error"></div>
                            </div>
                        </div>

                        <!-- Professional Information -->
                        <div class="form-section">
                            <h3 class="section-title">
                                <i class="fas fa-chalkboard-teacher"></i> Professional Information
                            </h3>
                            
                            <div class="form-group">
                                <label for="subject" class="required">Subject</label>
                                <div class="subject-input-container">
                                    <input type="text" id="subject" name="subject" class="form-control" required
                                           placeholder="Enter subject name" maxlength="50"
                                           value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>">
                                    <div class="subject-suggestions" id="subject-suggestions"></div>
                                </div>
                                <div class="error-message" id="subject-error"></div>
                            </div>

                            <div class="form-group">
                                <label for="salary" class="required">Monthly Salary (Rs.)</label>
                                <input type="number" id="salary" name="salary" class="form-control" required
                                       placeholder="Enter monthly salary" min="0" step="0.01"
                                       value="<?php echo htmlspecialchars($_POST['salary'] ?? ''); ?>">
                                <div class="error-message" id="salary-error"></div>
                            </div>

                            <div class="form-group">
                                <label for="joining_date" class="required">Joining Date</label>
                                <input type="date" id="joining_date" name="joining_date" class="form-control" required
                                       value="<?php echo $_POST['joining_date'] ?? date('Y-m-d'); ?>">
                                <div class="error-message" id="joining-error"></div>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Teacher
                        </button>
                        <button type="reset" class="btn btn-reset">
                            <i class="fas fa-undo"></i> Reset Form
                        </button>
                        <a href="teachers.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Existing subjects for suggestions
        const existingSubjects = <?php echo json_encode($existing_subjects); ?>;

        // Subject suggestions
        const subjectInput = document.getElementById('subject');
        const suggestionsContainer = document.getElementById('subject-suggestions');

        subjectInput.addEventListener('input', function() {
            const value = this.value.toLowerCase();
            const suggestions = existingSubjects.filter(subject => 
                subject.toLowerCase().includes(value)
            );

            if (suggestions.length > 0 && value.length > 0) {
                suggestionsContainer.innerHTML = '';
                suggestions.forEach(subject => {
                    const item = document.createElement('div');
                    item.className = 'suggestion-item';
                    item.textContent = subject;
                    item.onclick = function() {
                        subjectInput.value = subject;
                        suggestionsContainer.style.display = 'none';
                    };
                    suggestionsContainer.appendChild(item);
                });
                suggestionsContainer.style.display = 'block';
            } else {
                suggestionsContainer.style.display = 'none';
            }
        });

        // Hide suggestions when clicking outside
        document.addEventListener('click', function(e) {
            if (!subjectInput.contains(e.target) && !suggestionsContainer.contains(e.target)) {
                suggestionsContainer.style.display = 'none';
            }
        });

        // Phone number validation
        function validatePhone(input) {
            const phone = input.value.replace(/\D/g, '');
            if (phone.length === 11 && phone.startsWith('03')) {
                input.classList.remove('error');
                input.classList.add('success');
                return true;
            } else {
                input.classList.remove('success');
                input.classList.add('error');
                return false;
            }
        }

        document.getElementById('phone').addEventListener('input', function() {
            validatePhone(this);
        });

        // Email validation
        function validateEmail(input) {
            const email = input.value;
            if (email === '' || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                input.classList.remove('error');
                input.classList.add('success');
                return true;
            } else {
                input.classList.remove('success');
                input.classList.add('error');
                return false;
            }
        }

        document.getElementById('email').addEventListener('input', function() {
            validateEmail(this);
        });

        // Form validation
        document.getElementById('teacherForm').addEventListener('submit', function(e) {
            let isValid = true;
            
            // Required fields validation
            const requiredFields = ['name', 'phone', 'subject', 'salary', 'joining_date'];
            
            requiredFields.forEach(field => {
                const input = document.getElementById(field);
                const error = document.getElementById(field + '-error');
                
                if (!input.value.trim()) {
                    input.classList.add('error');
                    error.textContent = 'This field is required';
                    error.style.display = 'block';
                    isValid = false;
                } else {
                    input.classList.remove('error');
                    error.style.display = 'none';
                }
            });

            // Phone validation
            if (!validatePhone(document.getElementById('phone'))) {
                document.getElementById('phone-error').textContent = 'Phone must be in format: 03xxxxxxxxx';
                document.getElementById('phone-error').style.display = 'block';
                isValid = false;
            }

            // Email validation (if provided)
            const emailInput = document.getElementById('email');
            if (emailInput.value && !validateEmail(emailInput)) {
                document.getElementById('email-error').textContent = 'Please enter a valid email address';
                document.getElementById('email-error').style.display = 'block';
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
            }
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                document.getElementById('teacherForm').submit();
            }
        });
    </script>
</body>
</html> 