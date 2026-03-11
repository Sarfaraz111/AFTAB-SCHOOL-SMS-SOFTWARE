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

// Get next GR number
$result = $conn->query("SELECT MAX(gr_no) as max_gr FROM students");
$row = $result->fetch_assoc();
$next_gr = ($row['max_gr'] ?? 0) + 1;

// Get fees structure for auto-fetching
$fees_result = $conn->query("SELECT course_id, monthly_fees FROM fees_structure ORDER BY 
    CASE course_id 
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
    END");
$fees_structure = [];
if ($fees_result === false) {
    die("Error fetching fees structure: " . $conn->error);
}
while ($row = $fees_result->fetch_assoc()) {
    $fees_structure[$row['course_id']] = $row['monthly_fees'];
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate and sanitize input
    $name = trim($_POST['name']);
    $caste = trim($_POST['caste']);
    $father_name = trim($_POST['father_name']);
    $date_of_birth = $_POST['date_of_birth'];
    $class = $_POST['class'];
    $gender = $_POST['gender'];
    $guardian_name = trim($_POST['guardian_name']);
    $phone_number = trim($_POST['phone_number']);
    $optional_phone = trim($_POST['optional_phone']);
    $cnic_no = trim($_POST['cnic_no'] ?? '');
    $district = trim($_POST['district']);
    $city = trim($_POST['city']);
    $full_address = trim($_POST['full_address']);
    $date_of_admission = $_POST['date_of_admission'];
    $monthly_fees = $_POST['monthly_fees'];

    // Validation
    $errors = [];

    if (empty($name)) $errors[] = "Student name is required";
    if (empty($class)) $errors[] = "Class is required";
    if (empty($gender)) $errors[] = "Gender is required";
    // Phone number is now optional
    if (empty($district)) $errors[] = "District is required";
    if (empty($city)) $errors[] = "City is required";
    if (empty($full_address)) $errors[] = "Full address is required";
    if (empty($date_of_admission)) $errors[] = "Date of admission is required";
    
    // Make date_of_birth optional by setting a default value if empty
    if (empty($date_of_birth)) {
        $date_of_birth = null; // or set a default date like '2000-01-01'
    }

    // Phone number validation (format: 03xxxxxxxxx) - only if provided
    if (!empty($phone_number) && !preg_match('/^03\d{9}$/', $phone_number)) {
        $errors[] = "Phone number must be in format: 03xxxxxxxxx";
    }

    // Optional phone validation
    if (!empty($optional_phone) && !preg_match('/^03\d{9}$/', $optional_phone)) {
        $errors[] = "Optional phone number must be in format: 03xxxxxxxxx";
    }

    // CNIC validation (format: 00000-0000000-0)
    if (!empty($cnic_no) && !preg_match('/^\d{5}-\d{7}-\d$/', $cnic_no)) {
        $errors[] = "CNIC number must be in format: 00000-0000000-0";
    }

    // Check if GR number already exists
    $check_sql = "SELECT id FROM students WHERE gr_no = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $next_gr);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows > 0) {
        $errors[] = "GR number already exists. Please try again.";
    }

    if (empty($errors)) {
        // Handle file upload
        $picture = '';
        if (isset($_FILES['picture']) && $_FILES['picture']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['picture']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $upload_dir = '../uploads/students/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $new_filename = 'student_' . $next_gr . '.' . $ext;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['picture']['tmp_name'], $upload_path)) {
                    $picture = 'uploads/students/' . $new_filename;
                }
            }
        }

        // Get the selected batch
        $batch = isset($_POST['batch']) ? trim($_POST['batch']) : '';

        // Insert student
        $sql = "INSERT INTO students (gr_no, name, caste, father_name, date_of_birth, course, 
                monthly_fees, date_of_admission, picture, gender, guardian_name, phone_number, 
                optional_phone, cnic_no, district, city, full_address, batch) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }
        
        // Ensure all required variables are set
        $picture = $picture ?? ''; // Ensure picture has a default value if not set
        $optional_phone = $optional_phone ?? ''; // Ensure optional_phone has a default value if not set
        $batch = $batch ?? ''; // Ensure batch has a default value if not set
        $cnic_no = $cnic_no ?? ''; // Ensure cnic_no has a default value if not set
        
        $stmt->bind_param("isssssssssssssssss", 
            $next_gr, $name, $caste, $father_name, $date_of_birth, $class, 
            $monthly_fees, $date_of_admission, $picture, $gender, $guardian_name, 
            $phone_number, $optional_phone, $cnic_no, $district, $city, $full_address, $batch);
        
        if ($stmt->execute()) {
            $success = "Student added successfully! GR Number: " . $next_gr;
            // Get next GR number for new form
            $result = $conn->query("SELECT MAX(gr_no) as max_gr FROM students");
            $row = $result->fetch_assoc();
            $next_gr = ($row['max_gr'] ?? 0) + 1;
        } else {
            $error = "Error adding student: " . $conn->error;
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>
<!-- // Fetch courses from the database for the dropdown
$courses = [];
$courses_result = $conn->query("SELECT name FROM courses ORDER BY name ASC");
if ($courses_result) {
    while ($row = $courses_result->fetch_assoc()) {
        $courses[] = $row;
    }
} else {
    die("Error fetching courses: " . $conn->error);
} -->

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Student - School Management System</title>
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 900px;
            margin: 30px auto 0 auto;
            padding: 0 20px;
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
            grid-template-columns: 1fr;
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

        .file-upload-label i {
            font-size: 24px;
            color: #667eea;
            margin-bottom: 8px;
        }

        .preview-image {
            max-width: 150px;
            max-height: 150px;
            border-radius: 8px;
            margin-top: 10px;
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

        .btn-reset {
            background: #ffc107;
            color: #212529;
        }

        .btn-reset:hover {
            background: #e0a800;
            transform: translateY(-2px);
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

        @media (min-width: 992px) {
            .form-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
        @media (min-width: 1200px) {
            .container {
                max-width: 1000px;
            }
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
            .container {
                padding: 0 8px;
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
        .form-section:nth-child(3) { animation-delay: 0.3s; }
        .form-section:nth-child(4) { animation-delay: 0.4s; }
    </style>
</head>
<body>
    <div class="container">
        <div class="form-header">
            <h1 class="form-title">
                <i class="fas fa-user-plus"></i> Add New Student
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
                        <i class="fas fa-id-card"></i> GR Number: <?php echo $next_gr; ?>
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
                                       placeholder="Enter student's full name" maxlength="100">
                                <div class="error-message" id="name-error"></div>
                            </div>

                            <div class="form-group">
                                <label for="caste">Caste</label>
                                <input type="text" id="caste" name="caste" class="form-control"
                                       placeholder="Enter caste (optional)" maxlength="50">
                            </div>

                            <div class="form-group">
                                <label for="father_name">Father's Name (Optional)</label>
                                <input type="text" id="father_name" name="father_name" class="form-control"
                                       placeholder="Enter father's full name (optional)" maxlength="100">
                                <div class="error-message" id="father-name-error"></div>
                            </div>

                            <div class="form-group">
                                <label for="date_of_birth">Date of Birth (Optional)</label>
                                <input type="date" id="date_of_birth" name="date_of_birth" class="form-control">
                                <div class="error-message" id="dob-error"></div>
                            </div>

                            <div class="form-group">
                                <label for="gender" class="required">Gender</label>
                                <select id="gender" name="gender" class="form-control" required>
                                    <option value="">Select Gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                                <div class="error-message" id="gender-error"></div>
                            </div>

                            <div class="form-group">
                                <label for="picture">Student Picture</label>
                                <div class="file-upload">
                                    <input type="file" id="picture" name="picture" accept="image/*">
                                    <label for="picture" class="file-upload-label">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                        <div>Click to upload picture</div>
                                        <div style="font-size: 12px; color: #666;">JPG, PNG, GIF (Max 2MB)</div>
                                    </label>
                                </div>
                                <img id="preview" class="preview-image">
                            </div>
                        </div>

                        <!-- Academic Information -->
                        <div class="form-section">
                            <h3 class="section-title">
                                <i class="fas fa-graduation-cap"></i> Academic Information
                            </h3>
                            
                            <div class="form-group">
                                <label for="class" class="required">Admit in Course</label>
                                <select id="class" name="class" class="form-control" required>
                                    <option value="">Select Course</option>
                                    <?php foreach ($courses as $course): ?>
                                        <option value="<?php echo htmlspecialchars($course['name']); ?>"
                                            <?php if (isset($_POST['class']) && $_POST['class'] == $course['name']) echo 'selected'; ?>>
                                            <?php echo htmlspecialchars($course['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="error-message" id="class-error"></div>
                            </div>

                            <div class="form-group">
                                <label for="monthly_fees" class="required">Monthly Fees</label>
                                <input type="number" id="monthly_fees" name="monthly_fees" class="form-control" required
                                       placeholder="Monthly fees amount" min="0" step="0.01">
                                <div class="fees-display" id="fees-display"></div>
                                <div class="error-message" id="fees-error"></div>
                            </div>

                            <div class="form-group">
                                <label for="admission_fees" class="required">Admission Fees</label>
                                <input type="number" id="admission_fees" name="admission_fees" class="form-control" required
                                       placeholder="Admission fees amount" min="0" step="0.01" value="0.00">
                                <div class="error-message" id="admission-fees-error"></div>
                            </div>

                            <div class="form-group">
                                <label for="batch" class="required">Batch/Class</label>
                                <select id="batch" name="batch" class="form-control" required>
                                    <option value="">Select Batch/Class</option>
                                    <!-- Batches will be loaded dynamically via JavaScript -->
                                </select>
                                <div class="error-message" id="batch-error"></div>
                            </div>

                            <div class="form-group">
                                <label for="date_of_admission" class="required">Date of Admission</label>
                                <input type="date" id="date_of_admission" name="date_of_admission" class="form-control" required>
                                <div class="error-message" id="admission-error"></div>
                            </div>
                        </div>

                        <!-- Contact Information -->
                        <div class="form-section">
                            <h3 class="section-title">
                                <i class="fas fa-phone"></i> Contact Information
                            </h3>
                            
                            <div class="form-group">
                                <label for="guardian_name">Guardian Name (Optional)</label>
                                <input type="text" id="guardian_name" name="guardian_name" class="form-control"
                                       placeholder="Enter guardian's full name (optional)" maxlength="100">
                                <div class="error-message" id="guardian-error"></div>
                            </div>

                            <div class="form-group">
                                <label for="phone_number">Phone Number (Optional)</label>
                                <input type="text" id="phone_number" name="phone_number" class="form-control"
                                       placeholder="03xxxxxxxxx (optional)" maxlength="11" pattern="03[0-9]{9}">
                                <div class="error-message" id="phone-error"></div>
                            </div>

                            <div class="form-group">
                                <label for="optional_phone">Optional Phone Number</label>
                                <input type="text" id="optional_phone" name="optional_phone" class="form-control"
                                       placeholder="03xxxxxxxxx (optional)" maxlength="11" pattern="03[0-9]{9}">
                                <div class="error-message" id="optional-phone-error"></div>
                            </div>

                            <div class="form-group">
                                <label for="cnic_no">CNIC Number (Optional)</label>
                                <input type="text" id="cnic_no" name="cnic_no" class="form-control"
                                       placeholder="00000-0000000-0" maxlength="15">
                                <div class="error-message" id="cnic-error"></div>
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
                                       placeholder="Enter district" maxlength="50">
                                <div class="error-message" id="district-error"></div>
                            </div>

                            <div class="form-group">
                                <label for="city" class="required">City</label>
                                <input type="text" id="city" name="city" class="form-control" required
                                       placeholder="Enter city" maxlength="50">
                                <div class="error-message" id="city-error"></div>
                            </div>

                            <div class="form-group">
                                <label for="full_address" class="required">Full Address</label>
                                <textarea id="full_address" name="full_address" class="form-control" required
                                          placeholder="Enter complete address" rows="4" maxlength="500"></textarea>
                                <div class="error-message" id="address-error"></div>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Student
                        </button>
                        <button type="reset" class="btn btn-reset">
                            <i class="fas fa-undo"></i> Reset Form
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
            } catch (error) {
                console.error('Error loading batches:', error);
                batchSelect.innerHTML = '<option value="">Error loading batches</option>';
            }
        }

        // Fees structure data
        const feesStructure = <?php echo json_encode($fees_structure); ?>;

        // Auto-fetch fees and batches when class is selected
        document.getElementById('class').addEventListener('change', function() {
            const selectedClass = this.value;
            const feesInput = document.getElementById('monthly_fees');
            const feesDisplay = document.getElementById('fees-display');
            
            if (selectedClass) {
                // Update fees if available
                if (feesStructure[selectedClass]) {
                    feesInput.value = feesStructure[selectedClass];
                    feesDisplay.textContent = `Default fees for ${selectedClass}: Rs. ${feesStructure[selectedClass]}`;
                    feesDisplay.style.display = 'block';
                } else {
                    feesDisplay.style.display = 'none';
                }
                
                // Load batches for the selected course
                loadBatches(selectedClass);
            } else {
                // Clear batches if no class is selected
                const batchSelect = document.getElementById('batch');
                batchSelect.innerHTML = '<option value="">Select Batch/Class</option>';
                feesDisplay.style.display = 'none';
            }
        });

        // Image preview
        document.getElementById('picture').addEventListener('change', function() {
            const file = this.files[0];
            const preview = document.getElementById('preview');
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            } else {
                preview.style.display = 'none';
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
            
            // Validate CNIC format (optional field)
            const cnicError = document.getElementById('cnic-error');
            if (this.value && !/^\d{5}-\d{7}-\d$/.test(this.value)) {
                cnicError.textContent = 'CNIC must be in format: 00000-0000000-0';
                cnicError.style.display = 'block';
            } else {
                cnicError.style.display = 'none';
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

        // Form validation
        document.getElementById('studentForm').addEventListener('submit', function(e) {
            let isValid = true;
            
            // Required fields validation
            const requiredFields = ['name', 'class', 'gender', 
                                  'district', 'city', 'full_address', 
                                  'date_of_admission', 'monthly_fees'];
                                  
            // Validate CNIC format if provided
            const cnicInput = document.getElementById('cnic_no');
            const cnicError = document.getElementById('cnic-error');
            if (cnicInput.value && !/^\d{5}-\d{7}-\d$/.test(cnicInput.value)) {
                cnicError.textContent = 'CNIC must be in format: 00000-0000000-0';
                cnicError.style.display = 'block';
                isValid = false;
            } else {
                cnicError.style.display = 'none';
            }
            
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

            // Phone validation (only if provided)
            const phoneInput = document.getElementById('phone_number');
            if (phoneInput && phoneInput.value.trim() !== '') {
                if (!validatePhone(phoneInput)) {
                    document.getElementById('phone-error').textContent = 'Phone must be in format: 03xxxxxxxxx';
                    document.getElementById('phone-error').style.display = 'block';
                    isValid = false;
                }
            }

            if (!isValid) {
                e.preventDefault();
            }
        });

        // Set default admission date to today
        document.getElementById('date_of_admission').value = new Date().toISOString().split('T')[0];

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