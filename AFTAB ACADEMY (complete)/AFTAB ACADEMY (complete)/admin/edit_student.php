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

// Get student ID from URL
$student_id = $_GET['id'] ?? 0;

if (!$student_id) {
    header("Location: students.php");
    exit();
}

// Get student data
$sql = "SELECT * FROM students WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    header("Location: students.php");
    exit();
}

// Get courses for dropdown
$courses_result = $conn->query("SELECT name FROM courses ORDER BY 
    CASE name 
        WHEN 'KG' THEN 1
        WHEN 'Nursery' THEN 2
        WHEN 'One' THEN 3
        WHEN 'Two' THEN 4
        WHEN 'Three' THEN 5
        WHEN 'Four' THEN 6
        WHEN 'Five' THEN 7
        WHEN 'Six' THEN 8
        WHEN 'Seven' THEN 9
        WHEN 'Eight' THEN 10
        ELSE 11
    END, name");
$courses = [];
if ($courses_result !== false) {
    while ($row = $courses_result->fetch_assoc()) {
        $courses[] = $row;
    }
}

// Get fees structure for auto-fetching
$fees_result = $conn->query("SELECT course_id, monthly_fees FROM fees_structure");
$fees_structure = [];
if ($fees_result !== false) {
    while ($row = $fees_result->fetch_assoc()) {
        $fees_structure[$row['course_id']] = $row['monthly_fees'];
    }
}

// Get batches for the current student's course (will be loaded via AJAX)
$currentBatch = '';
if (!empty($student['batch_id'])) {
    $batch_query = $conn->query("SELECT batch_name FROM batches WHERE id = '{$student['batch_id']}'");
    if ($batch_query && $batch_query->num_rows > 0) {
        $currentBatch = $batch_query->fetch_assoc()['batch_name'];
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate and sanitize input
    $name = trim($_POST['name']);
    $caste = trim($_POST['caste']);
    $father_name = trim($_POST['father_name']);
    $date_of_birth = $_POST['date_of_birth'];
    $course = $_POST['class'];
    $gender = $_POST['gender'];
    $guardian_name = trim($_POST['guardian_name']);
    $phone_number = trim($_POST['phone_number']);
    $cnic_no = trim($_POST['cnic_no']);
    $optional_phone = trim($_POST['optional_phone']);
    $district = trim($_POST['district']);
    $city = trim($_POST['city']);
    $full_address = trim($_POST['full_address']);
    $date_of_admission = $_POST['date_of_admission'];
    $monthly_fees = $_POST['monthly_fees'];

    // Validation
    $errors = [];

    if (empty($name)) $errors[] = "Student name is required";
    if (empty($course)) $errors[] = "Course is required";
    if (empty($gender)) $errors[] = "Gender is required";
    if (empty($district)) $errors[] = "District is required";
    if (empty($city)) $errors[] = "City is required";
    if (empty($full_address)) $errors[] = "Full address is required";
    if (empty($date_of_admission)) $errors[] = "Date of admission is required";

    // Make date_of_birth optional by setting a default value if empty
    if (empty($date_of_birth)) {
        $date_of_birth = null; // or set a default date like '2000-01-01'
    }

    // Make CNIC optional and validate only if provided
    if (!empty($cnic_no) && !preg_match('/^\d{5}-\d{7}-\d$/', $cnic_no)) {
        $errors[] = "CNIC number must be in format: 00000-0000000-0";
    }

    // Phone number validation (format: 03xxxxxxxxx) - only if provided
    if (!empty($phone_number)) {
        if (!preg_match('/^03\d{9}$/', $phone_number)) {
            $errors[] = "Phone number must be in format: 03xxxxxxxxx";
        }
    }

    // Optional phone validation
    if (!empty($optional_phone) && !preg_match('/^03\d{9}$/', $optional_phone)) {
        $errors[] = "Optional phone number must be in format: 03xxxxxxxxx";
    }

    if (empty($errors)) {
        // Handle file upload
        $picture = $student['picture']; // Keep existing picture
        if (isset($_FILES['picture']) && $_FILES['picture']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['picture']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $upload_dir = '../uploads/students/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $new_filename = 'student_' . $student['gr_no'] . '.' . $ext;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['picture']['tmp_name'], $upload_path)) {
                    $picture = 'uploads/students/' . $new_filename;
                }
            }
        }

        // Update student
        $sql = "UPDATE students SET name = ?, caste = ?, father_name = ?, date_of_birth = ?, 
                Course = ?, monthly_fees = ?, date_of_admission = ?, picture = ?, gender = ?, 
                guardian_name = ?, phone_number = ?, cnic_no = ?, optional_phone = ?, 
                district = ?, city = ?, full_address = ? WHERE id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssssssssssssi", 
            $name, $caste, $father_name, $date_of_birth, $course, 
            $monthly_fees, $date_of_admission, $picture, $gender, $guardian_name, 
            $phone_number, $cnic_no, $optional_phone, $district, $city, $full_address, $student_id);
        
        if ($stmt->execute()) {
            $success = "Student updated successfully!";
            // Refresh student data
            $sql = "SELECT * FROM students WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $student_id);
            $stmt->execute();
            $student = $stmt->get_result()->fetch_assoc();
        } else {
            $error = "Error updating student: " . $conn->error;
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Student - School Management System</title>
    <link href="../Assets/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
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

        .gr-number-display {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 20px;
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
            border-left: 4px solid #667eea;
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
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            transform: translateY(-1px);
        }

        .file-upload {
            position: relative;
            display: inline-block;
            width: 100%;
        }

        .file-upload input[type=file] {
            position: absolute;
            left: -9999px;
        }

        .file-upload-label {
            display: block;
            padding: 12px 15px;
            border: 2px dashed #e1e5e9;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
        }

        .file-upload-label:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }

        .current-picture {
            max-width: 100px;
            max-height: 100px;
            border-radius: 8px;
            margin: 10px 0;
        }

        .fees-display {
            background: #e8f5e8;
            border: 1px solid #28a745;
            padding: 10px;
            border-radius: 6px;
            margin-top: 5px;
            font-size: 14px;
            color: #155724;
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
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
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
    </style>
</head>
<body>
    <div class="container">
        <div class="form-header">
            <h1 class="form-title">
                <i class="fas fa-user-edit"></i> Edit Student
            </h1>
            <a href="students.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Students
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

                <form method="POST" action="" enctype="multipart/form-data" id="studentForm">
                    <!-- GR Number Display -->
                    <div class="gr-number-display">
                        <i class="fas fa-id-card"></i> GR Number: <?php echo $student['gr_no']; ?>
                    </div>

                    <div class="form-grid">
                        <!-- Personal Information -->
                        <div class="form-section">
                            <h3 class="section-title">
                                <i class="fas fa-user"></i> Personal Information
                            </h3>
                            
                            <div class="form-group">
                                <label for="name" class="required">Student Name</label>
                                <input type="text" id="name" name="name" class="form-control" required
                                       value="<?php echo htmlspecialchars($student['name']); ?>" maxlength="100">
                            </div>

                            <div class="form-group">
                                <label for="caste">Caste</label>
                                <input type="text" id="caste" name="caste" class="form-control"
                                       value="<?php echo htmlspecialchars($student['caste']); ?>" maxlength="50">
                            </div>

                            <div class="form-group">
                                <label for="father_name">Father's Name</label>
                                <input type="text" id="father_name" name="father_name" class="form-control"
                                       value="<?php echo htmlspecialchars($student['father_name']); ?>" maxlength="100">
                            </div>

                            <div class="form-group">
                                <label for="date_of_birth">Date of Birth (Optional)</label>
                                <input type="date" id="date_of_birth" name="date_of_birth" class="form-control"
                                       value="<?php echo $student['date_of_birth']; ?>">
                            </div>

                            <div class="form-group">
                                <label for="gender" class="required">Gender</label>
                                <select id="gender" name="gender" class="form-control" required>
                                    <option value="">Select Gender</option>
                                    <option value="Male" <?php echo $student['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="Female" <?php echo $student['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                                    <option value="Other" <?php echo $student['gender'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="picture">Student Picture</label>
                                <div class="file-upload">
                                    <input type="file" id="picture" name="picture" accept="image/*">
                                    <label for="picture" class="file-upload-label">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                        <div>Click to upload new picture</div>
                                        <div style="font-size: 12px; color: #666;">JPG, PNG, GIF (Max 2MB)</div>
                                    </label>
                                </div>
                                <?php if ($student['picture']): ?>
                                    <div>
                                        <p style="font-size: 12px; color: #666; margin: 10px 0;">Current Picture:</p>
                                        <img src="../<?php echo $student['picture']; ?>" alt="Current Picture" class="current-picture">
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Academic Information -->
                        <div class="form-section">
                            <h3 class="section-title">
                                <i class="fas fa-graduation-cap"></i> Academic Information
                            </h3>
                            
                            <div class="form-group">
                                <label for="course" class="required">Course</label>
                                <select id="class" name="class" class="form-control" required onchange="loadBatches(this.value)">
                                    <option value="">Select Course</option>
                                    <?php foreach ($courses as $course): ?>
                                        <option value="<?php echo htmlspecialchars($course['name']); ?>"
                                            <?php echo (isset($student['course']) && $student['course'] == $course['name']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($course['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="batch" class="required">Batch/Class</label>
                                <select id="batch" name="batch" class="form-control" required>
                                    <?php if (!empty($currentBatch)): ?>
                                        <option value="<?php echo $student['batch_id']; ?>" selected>
                                            <?php echo htmlspecialchars($currentBatch); ?>
                                        </option>
                                    <?php else: ?>
                                        <option value="">Select Batch/Class</option>
                                    <?php endif; ?>
                                </select>
                                <div class="error-message" id="batch-error"></div>
                            </div>

                            <div class="form-group">
                                <label for="monthly_fees" class="required">Monthly Fees</label>
                                <input type="number" id="monthly_fees" name="monthly_fees" class="form-control" required
                                       value="<?php echo $student['monthly_fees']; ?>" min="0" step="0.01">
                                <div class="fees-display" id="fees-display"></div>
                            </div>

                            <div class="form-group">
                                <label for="date_of_admission" class="required">Date of Admission</label>
                                <input type="date" id="date_of_admission" name="date_of_admission" class="form-control" required
                                       value="<?php echo $student['date_of_admission']; ?>">
                            </div>
                        </div>

                        <!-- Contact Information -->
                        <div class="form-section">
                            <h3 class="section-title">
                                <i class="fas fa-phone"></i> Contact Information
                            </h3>
                            
                            <div class="form-group">
                                <label for="guardian_name">Guardian Name</label>
                                <input type="text" id="guardian_name" name="guardian_name" class="form-control"
                                       value="<?php echo htmlspecialchars($student['guardian_name']); ?>" maxlength="100">
                            </div>

                            <div class="form-group">
                                <label for="phone_number">Phone Number</label>
                                <input type="text" id="phone_number" name="phone_number" class="form-control"
                                       value="<?php echo htmlspecialchars($student['phone_number']); ?>" maxlength="11" pattern="03[0-9]{9}">
                            </div>

                            <div class="form-group">
                                <label for="optional_phone">Optional Phone Number</label>
                                <input type="text" id="optional_phone" name="optional_phone" class="form-control"
                                       value="<?php echo htmlspecialchars($student['optional_phone']); ?>" maxlength="11" pattern="03[0-9]{9}">
                            </div>

                            <div class="form-group">
                                <label for="cnic_no">CNIC Number (Optional)</label>
                                <input type="text" id="cnic_no" name="cnic_no" class="form-control"
                                       value="<?php echo htmlspecialchars($student['cnic_no']); ?>" 
                                       placeholder="00000-0000000-0" maxlength="15">
                            </div>
                        </div>

                        <!-- Address Information -->
                        <div class="form-section">
                            <h3 class="section-title">
                                <i class="fas fa-map-marker-alt"></i> Address Information
                            </h3>
                            
                            <div class="form-group">
                                <label for="district" class="required">District</label>
                                <input type="text" id="district" name="district" class="form-control" required
                                       value="<?php echo htmlspecialchars($student['district']); ?>" maxlength="50">
                            </div>

                            <div class="form-group">
                                <label for="city" class="required">City</label>
                                <input type="text" id="city" name="city" class="form-control" required
                                       value="<?php echo htmlspecialchars($student['city']); ?>" maxlength="50">
                            </div>

                            <div class="form-group">
                                <label for="full_address" class="required">Full Address</label>
                                <textarea id="full_address" name="full_address" class="form-control" required
                                          rows="4" maxlength="500"><?php echo htmlspecialchars($student['full_address']); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Student
                        </button>
                        <a href="students.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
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
                
                batchSelect.innerHTML = '<option value="">Select Batch/Class</option>';
                batches.forEach(batch => {
                    const option = document.createElement('option');
                    option.value = batch;
                    option.textContent = batch;
                    batchSelect.appendChild(option);
                });
                
                // If there's only one batch, select it by default
                if (batches.length === 1) {
                    batchSelect.value = batches[0];
                }
            } catch (error) {
                console.error('Error loading batches:', error);
                batchSelect.innerHTML = '<option value="">Error loading batches</option>';
            }
        }
        
        // Load batches when the page loads if a course is already selected
        document.addEventListener('DOMContentLoaded', function() {
            const courseSelect = document.getElementById('class');
            if (courseSelect && courseSelect.value) {
                loadBatches(courseSelect.value);
            }
        });

        // Fees structure data
        const feesStructure = <?php echo json_encode($fees_structure); ?>;

        // Auto-fetch fees when course is selected
        document.getElementById('course').addEventListener('change', function() {
            const selectedCourse = this.value;
            const feesInput = document.getElementById('monthly_fees');
            const feesDisplay = document.getElementById('fees-display');
            
            if (selectedCourse && feesStructure[selectedCourse]) {
                feesInput.value = feesStructure[selectedCourse];
                feesDisplay.textContent = `Default fees for ${selectedCourse}: Rs. ${feesStructure[selectedCourse]}`;
                feesDisplay.style.display = 'block';
            } else {
                feesDisplay.style.display = 'none';
            }
        });

        // CNIC formatting
        document.getElementById('cnic_no').addEventListener('input', function() {
            let value = this.value.replace(/\D/g, '');
            if (value.length <= 5) {
                this.value = value;
            } else if (value.length <= 12) {
                this.value = value.slice(0, 5) + '-' + value.slice(5);
            } else {
                this.value = value.slice(0, 5) + '-' + value.slice(5, 12) + '-' + value.slice(12, 13);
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

        document.getElementById('phone_number').addEventListener('input', function() {
            validatePhone(this);
        });

        document.getElementById('optional_phone').addEventListener('input', function() {
            if (this.value) {
                validatePhone(this);
            } else {
                this.classList.remove('error', 'success');
            }
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.key === 's') {
                e.preventDefault();
                document.getElementById('studentForm').submit();
            }
        });
    </script>
</body>
</html> 