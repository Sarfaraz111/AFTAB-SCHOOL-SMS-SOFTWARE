<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

require_once '../database/config.php';

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_profile':
                $username = trim($_POST['username']);
                $email = trim($_POST['email']);
                $current_password = $_POST['current_password'];
                $new_password = $_POST['new_password'];
                $confirm_password = $_POST['confirm_password'];
                
                // Validate current password
                $stmt = $conn->prepare("SELECT password FROM admin_users WHERE username = ?");
                $stmt->bind_param("s", $_SESSION['admin_username']);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
                
                if (!password_verify($current_password, $user['password'])) {
                    $error = "Current password is incorrect.";
                } elseif ($new_password && $new_password !== $confirm_password) {
                    $error = "New passwords do not match.";
                } elseif ($new_password && strlen($new_password) < 6) {
                    $error = "New password must be at least 6 characters long.";
                } else {
                    // Update profile
                    if ($new_password) {
                        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                        $stmt = $conn->prepare("UPDATE admin_users SET username = ?, email = ?, password = ? WHERE username = ?");
                        $stmt->bind_param("ssss", $username, $email, $hashed_password, $_SESSION['admin_username']);
                    } else {
                        $stmt = $conn->prepare("UPDATE admin_users SET username = ?, email = ? WHERE username = ?");
                        $stmt->bind_param("sss", $username, $email, $_SESSION['admin_username']);
                    }
                    
                    if ($stmt->execute()) {
                        $_SESSION['admin_username'] = $username;
                        $message = "Profile updated successfully!";
                    } else {
                        $error = "Failed to update profile.";
                    }
                }
                break;
                
            case 'update_school_info':
                $school_name = trim($_POST['school_name']);
                $school_address = trim($_POST['school_address']);
                $school_phone = trim($_POST['school_phone']);
                $school_email = trim($_POST['school_email']);
                $principal_name = trim($_POST['principal_name']);
                
                // Create school_info table if it doesn't exist
                $conn->query("CREATE TABLE IF NOT EXISTS school_info (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    school_name VARCHAR(255) NOT NULL,
                    school_address TEXT,
                    school_phone VARCHAR(50),
                    school_email VARCHAR(255),
                    principal_name VARCHAR(255),
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                )");
                
                // Check if school info exists
                $result = $conn->query("SELECT COUNT(*) as count FROM school_info");
                $count = $result->fetch_assoc()['count'];
                
                if ($count > 0) {
                    $stmt = $conn->prepare("UPDATE school_info SET school_name = ?, school_address = ?, school_phone = ?, school_email = ?, principal_name = ?");
                    $stmt->bind_param("sssss", $school_name, $school_address, $school_phone, $school_email, $principal_name);
                } else {
                    $stmt = $conn->prepare("INSERT INTO school_info (school_name, school_address, school_phone, school_email, principal_name) VALUES (?, ?, ?, ?, ?)");
                    $stmt->bind_param("sssss", $school_name, $school_address, $school_phone, $school_email, $principal_name);
                }
                
                if ($stmt->execute()) {
                    $message = "School information updated successfully!";
                } else {
                    $error = "Failed to update school information.";
                }
                break;
        }
    }
}

// Get current admin info
$stmt = $conn->prepare("SELECT username, email FROM admin_users WHERE username = ?");
$stmt->bind_param("s", $_SESSION['admin_username']);
$stmt->execute();
$admin_info = $stmt->get_result()->fetch_assoc();

// Get school info
$school_info = [];
$result = $conn->query("SELECT * FROM school_info LIMIT 1");
if ($result && $result->num_rows > 0) {
    $school_info = $result->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - ACADEMY Management System</title>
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
            max-width: 1200px;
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

        .settings-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        .settings-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
            animation: slideInUp 0.6s ease-out;
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f3f4;
        }

        .card-header h2 {
            color: #2c3e50;
            font-size: 1.5rem;
            font-weight: 600;
        }

        .card-icon {
            width: 50px;
            height: 50px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
        }

        .profile-icon {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .school-icon {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e8ed;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .password-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
        }

        .password-section h3 {
            color: #2c3e50;
            font-size: 1.1rem;
            margin-bottom: 15px;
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

        .alert {
            padding: 15px 20px;
            border-radius: 10px;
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

        .back-btn {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
            padding: 10px 20px;
            border-radius: 10px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(79, 172, 254, 0.3);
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
            
            .settings-grid {
                grid-template-columns: 1fr;
            }
            
            .settings-card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Back Button -->
        <a href="dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i>
            Back to Dashboard
        </a>

        <!-- Header -->
        <div class="header">
            <h1>
                <i class="fas fa-cog"></i>
                Settings
            </h1>
            <p>Manage your profile and Academy information</p>
        </div>

        <!-- Alerts -->
        <?php if ($message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Settings Grid -->
        <div class="settings-grid">
            <!-- Profile Settings -->
            <div class="settings-card">
                <div class="card-header">
                    <div class="card-icon profile-icon">
                        <i class="fas fa-user"></i>
                    </div>
                    <h2>Profile Settings</h2>
                </div>

                <form method="POST" action="">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($admin_info['username']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($admin_info['email'] ?? ''); ?>" required>
                    </div>

                    <div class="password-section">
                        <h3>Change Password</h3>
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" id="current_password" name="current_password" placeholder="Enter current password">
                        </div>

                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" placeholder="Enter new password (optional)">
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Update Profile
                    </button>
                </form>
            </div>

            <!-- School Information -->
            <div class="settings-card">
                <div class="card-header">
                    <div class="card-icon school-icon">
                        <i class="fas fa-school"></i>
                    </div>
                    <h2>ACADEMY Information</h2>
                </div>

                <form method="POST" action="">
                    <input type="hidden" name="action" value="update_school_info">
                    
                    <div class="form-group">
                        <label for="school_name">Institute Name</label>
                        <input type="text" id="school_name" name="school_name" value="<?php echo htmlspecialchars($school_info['school_name'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="principal_name">Principal Name</label>
                        <input type="text" id="principal_name" name="principal_name" value="<?php echo htmlspecialchars($school_info['principal_name'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="school_phone">Institute Phone</label>
                        <input type="tel" id="school_phone" name="school_phone" value="<?php echo htmlspecialchars($school_info['school_phone'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="school_email">Institute Email</label>
                        <input type="email" id="school_email" name="school_email" value="<?php echo htmlspecialchars($school_info['school_email'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="school_address">Institute Address</label>
                        <textarea id="school_address" name="school_address" placeholder="Enter complete Institute address"><?php echo htmlspecialchars($school_info['school_address'] ?? ''); ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-secondary">
                        <i class="fas fa-save"></i>
                        Update Institute Info
                    </button>
                </form>
            </div>
        </div>

        <!-- Database Management Section -->
        <div class="settings-grid">
            <!-- Database Management -->
            <div class="settings-card">
                <div class="card-header">
                    <div class="card-icon" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                        <i class="fas fa-database"></i>
                    </div>
                    <h2>Database Management</h2>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;">
                    <button type="button" onclick="createBackup()" class="btn btn-primary" style="background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);">
                        <i class="fas fa-download"></i>
                        Create Backup
                    </button>

                    <button type="button" onclick="document.getElementById('restoreInput').click()" class="btn btn-secondary" style="background: linear-gradient(135deg, #ff9800 0%, #f57c00 100%);">
                        <i class="fas fa-upload"></i>
                        Restore Database
                    </button>
                </div>

                <input type="file" id="restoreInput" accept=".sql" style="display: none;" onchange="restoreDatabase(this)">

                <div id="backupStatus" style="margin-top: 15px; padding: 10px; border-radius: 8px; display: none;"></div>

                <div style="margin-top: 20px; font-size: 0.9rem; color: #666;">
                    <p><strong>Backup:</strong> Creates a SQL file with all database data</p>
                    <p><strong>Restore:</strong> Overwrites current database with selected SQL file</p>
                    <p style="color: #e74c3c; margin-top: 10px;"><i class="fas fa-exclamation-triangle"></i> <strong>Warning:</strong> Restore will permanently replace all current data!</p>
                </div>
            </div>

            <!-- Database Status -->
            <div class="settings-card">
                <div class="card-header">
                    <div class="card-icon" style="background: linear-gradient(135deg, #2196F3 0%, #21CBF3 100%);">
                        <i class="fas fa-server"></i>
                    </div>
                    <h2>Database Status</h2>
                </div>

                <?php
                // Get database statistics
                $stats = [];
                $tables = ['students', 'teachers', 'courses', 'fee_payments', 'attendance', 'salary_history'];

                foreach ($tables as $table) {
                    $result = $conn->query("SELECT COUNT(*) as count FROM $table");
                    $stats[$table] = $result ? $result->fetch_assoc()['count'] : 0;
                }

                $db_size_result = $conn->query("SELECT SUM(data_length + index_length) as size FROM information_schema.tables WHERE table_schema = '" . DB_NAME . "'");
                $db_size = $db_size_result ? $db_size_result->fetch_assoc()['size'] : 0;
                ?>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 15px; margin-bottom: 20px;">
                    <?php foreach ($stats as $table => $count): ?>
                    <div style="text-align: center; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                        <div style="font-size: 1.5rem; font-weight: bold; color: #667eea;"><?php echo $count; ?></div>
                        <div style="font-size: 0.8rem; color: #666;"><?php echo ucfirst(str_replace('_', ' ', $table)); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div style="background: #e3f2fd; padding: 15px; border-radius: 8px; text-align: center;">
                    <div style="font-size: 1.2rem; font-weight: bold; color: #1976d2;">
                        <?php echo number_format($db_size / 1024, 2); ?> KB
                    </div>
                    <div style="font-size: 0.8rem; color: #666;">Database Size</div>
                </div>
            </div>
        </div>

        <!-- SOFTWARE INFORMATION -->
        <div class="settings-card">
            <div class="card-header">
                <div class="card-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <i class="fas fa-info-circle"></i>
                </div>
                <h2>SOFTWARE INFORMATION</h2>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px;">
                <div>
                    <h3 style="color: #2c3e50; margin-bottom: 6px;">Software Developed By</h3>
                    <p style="color: #7f8c8d; font-weight:600;">SDH-SARFARAZ DIGITAL HUB/HOUSE</p>
                </div>
                <div>
                    <h3 style="color: #2c3e50; margin-bottom: 6px;">SOFTWARE Developer</h3>
                    <p style="color: #7f8c8d; font-weight:600;">Sir.FARAZ ALI TUNIO</p>
                </div>
                <div>
                    <h3 style="color: #2c3e50; margin-bottom: 6px;">Contact Us</h3>
                    <p style="color: #7f8c8d; font-weight:600;">03453853040</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;

            if (newPassword && confirmPassword && newPassword !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });

        document.getElementById('new_password').addEventListener('input', function() {
            const confirmPassword = document.getElementById('confirm_password');
            if (confirmPassword.value) {
                if (this.value !== confirmPassword.value) {
                    confirmPassword.setCustomValidity('Passwords do not match');
                } else {
                    confirmPassword.setCustomValidity('');
                }
            }
        });

        // Database Backup Function
        function createBackup() {
            const statusDiv = document.getElementById('backupStatus');
            statusDiv.style.display = 'block';
            statusDiv.innerHTML = '<div style="color: #2196F3;"><i class="fas fa-spinner fa-spin"></i> Creating backup...</div>';

            // Create a link to trigger download
            const link = document.createElement('a');
            link.href = 'backup_database.php';
            link.style.display = 'none';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);

            setTimeout(() => {
                statusDiv.innerHTML = '<div style="color: #4CAF50;"><i class="fas fa-check-circle"></i> Backup completed successfully!</div>';
            }, 2000);
        }

        // Database Restore Function
        function restoreDatabase(input) {
            const file = input.files[0];
            if (!file) return;

            if (!confirm('WARNING: This will permanently replace all current data with the selected backup file. Are you sure you want to continue?')) {
                input.value = '';
                return;
            }

            const formData = new FormData();
            formData.append('backup_file', file);

            const statusDiv = document.getElementById('backupStatus');
            statusDiv.style.display = 'block';
            statusDiv.innerHTML = '<div style="color: #ff9800;"><i class="fas fa-spinner fa-spin"></i> Restoring database...</div>';

            fetch('restore_database.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(result => {
                if (result.includes('success')) {
                    statusDiv.innerHTML = '<div style="color: #4CAF50;"><i class="fas fa-check-circle"></i> Database restored successfully!</div>';
                    setTimeout(() => location.reload(), 2000);
                } else {
                    statusDiv.innerHTML = '<div style="color: #f44336;"><i class="fas fa-exclamation-triangle"></i> Restore failed: ' + result + '</div>';
                }
            })
            .catch(error => {
                statusDiv.innerHTML = '<div style="color: #f44336;"><i class="fas fa-exclamation-triangle"></i> Restore failed: ' + error.message + '</div>';
            });

            input.value = '';
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s ease';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html> 