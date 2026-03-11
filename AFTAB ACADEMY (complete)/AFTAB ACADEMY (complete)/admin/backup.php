<?php
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
$offline_success = $offline_error = $online_success = $online_error = '';
$restore_success = $restore_error = $restorecloud_success = $restorecloud_error = '';
// Handle Offline Backup
if (isset($_POST['offline_backup'])) {
    $backup_file = 'backup_' . date('Ymd_His') . '.sql';
    $db_name = 'AFTAB_SCHOOL';
    $dumpPath = '"C:\\xampp\\mysql\\bin\\mysqldump.exe"';
    $cmd = "$dumpPath -u root --databases $db_name > $backup_file";
    $output = null;
    $result = null;
    exec($cmd, $output, $result);
    if ($result === 0 && file_exists($backup_file)) {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $backup_file . '"');
        readfile($backup_file);
        unlink($backup_file);
        exit();
    } else {
        $offline_error = 'Backup failed. Please check server permissions or mysqldump availability.';
    }
}
// Handle Online Backup (Firebase)
if (isset($_POST['online_backup'])) {
    // Step 1: Create local .sql backup
    $backup_file = 'backup_' . date('Ymd_His') . '.sql';
    $db_name = 'AFTAB_SCHOOL';
    $cmd = "mysqldump -u root --databases $db_name > $backup_file";
    $output = null;
    $result = null;
    exec($cmd, $output, $result);
    if ($result === 0 && file_exists($backup_file)) {
        // Step 2: Upload to Firebase Storage via REST API
        // You need to set your Firebase Storage bucket URL and get an access token
        $firebase_url = 'YOUR_FIREBASE_BUCKET_URL'; // e.g. https://firebasestorage.googleapis.com/v0/b/YOUR_PROJECT.appspot.com/o
        $token = 'YOUR_FIREBASE_ACCESS_TOKEN';
        $file_data = file_get_contents($backup_file);
        $filename_encoded = urlencode($backup_file);
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "$firebase_url/$filename_encoded?uploadType=media&name=$backup_file");
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $file_data);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/octet-stream',
            'Authorization: Bearer ' . $token
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        unlink($backup_file);
        if ($http_code === 200) {
            $online_success = 'Backup uploaded to Firebase Storage!';
        } else {
            $online_error = 'Upload failed. Check Firebase credentials and API permissions.';
        }
    } else {
        $online_error = 'Backup failed. Please check server permissions or mysqldump availability.';
    }
}
// Handle Offline Restore (Import)
if (isset($_POST['restore_offline']) && isset($_FILES['restore_file'])) {
    $file = $_FILES['restore_file'];
    if ($file['error'] === UPLOAD_ERR_OK && pathinfo($file['name'], PATHINFO_EXTENSION) === 'sql') {
        $tmp_name = $file['tmp_name'];
        $cmd = "mysql -u root " . escapeshellarg($db_name) . " < " . escapeshellarg($tmp_name);
        $output = null;
        $result = null;
        exec($cmd, $output, $result);
        if ($result === 0) {
            $restore_success = 'Database restored successfully!';
        } else {
            $restore_error = 'Restore failed. Please check server permissions or MySQL availability.';
        }
    } else {
        $restore_error = 'Invalid file. Please upload a valid .sql file.';
    }
}
// Handle Online Restore (from Cloud)
if (isset($_POST['restore_online']) && !empty($_POST['cloud_backup_file'])) {
    $filename = $_POST['cloud_backup_file'];
    // Download from Firebase Storage (user must configure bucket/token)
    $firebase_url = 'YOUR_FIREBASE_BUCKET_URL'; // e.g. https://firebasestorage.googleapis.com/v0/b/YOUR_PROJECT.appspot.com/o
    $token = 'YOUR_FIREBASE_ACCESS_TOKEN';
    $download_url = "$firebase_url/" . urlencode($filename) . "?alt=media&token=$token";
    $backup_data = @file_get_contents($download_url);
    if ($backup_data) {
        $tmp_file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $filename;
        file_put_contents($tmp_file, $backup_data);
        $cmd = "mysql -u root " . escapeshellarg($db_name) . " < " . escapeshellarg($tmp_file);
        $output = null;
        $result = null;
        exec($cmd, $output, $result);
        unlink($tmp_file);
        if ($result === 0) {
            $restorecloud_success = 'Database restored from cloud backup!';
        } else {
            $restorecloud_error = 'Restore failed. Please check MySQL or cloud file.';
        }
    } else {
        $restorecloud_error = 'Failed to download backup from cloud.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup - School Management System</title>
    <link rel="stylesheet" href="assets/css/font-awesome-custom.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f8f9fa; }
        .container { max-width: 600px; margin: 40px auto; background: #fff; border-radius: 12px; box-shadow: 0 8px 32px rgba(0,0,0,0.12); padding: 40px; }
        h2 { color: #333; margin-bottom: 30px; }
        .section { margin-bottom: 40px; }
        .btn { display: inline-block; padding: 12px 28px; border-radius: 8px; background: linear-gradient(135deg, #667eea, #764ba2); color: #fff; font-weight: 600; border: none; cursor: pointer; font-size: 16px; margin-top: 10px; }
        .btn:active { transform: scale(0.98); }
        .progress-bar { width: 100%; background: #eee; border-radius: 6px; margin: 16px 0; height: 18px; overflow: hidden; }
        .progress-bar-inner { height: 100%; width: 0; background: linear-gradient(135deg, #667eea, #764ba2); border-radius: 6px; transition: width 0.4s; }
        .success { color: #43e97b; margin-top: 10px; }
        .error { color: #f44336; margin-top: 10px; }
        .desc { color: #555; font-size: 15px; margin-bottom: 10px; }
        .cloud-note { background: #e3f2fd; padding: 12px 18px; border-radius: 6px; color: #1976d2; font-size: 14px; margin-bottom: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <h2><i class="fas fa-database"></i> Backup Options</h2>
        <div class="section">
            <h3>Offline Backup</h3>
            <div class="desc">Download a full MySQL backup (.sql) of your school database. You can import this file later via phpMyAdmin or MySQL CLI.</div>
            <form method="post">
                <button type="submit" name="offline_backup" class="btn" onclick="showProgress('offline')"><i class="fas fa-download"></i> Download Backup</button>
            </form>
            <div class="progress-bar" id="offline-progress" style="display:none;"><div class="progress-bar-inner" id="offline-progress-inner"></div></div>
            <?php if($offline_success) echo '<div class="success">'.$offline_success.'</div>'; ?>
            <?php if($offline_error) echo '<div class="error">'.$offline_error.'</div>'; ?>
        </div>
        <div class="section">
            <h3>Online Backup (Cloud)</h3>
            <div class="desc">Upload your backup to free cloud storage (Firebase Storage). <span class="cloud-note">You must set up a free Firebase project and paste your bucket URL and access token in the code.</span></div>
            <form method="post">
                <button type="submit" name="online_backup" class="btn" onclick="showProgress('online')"><i class="fas fa-cloud-upload-alt"></i> Upload to Cloud</button>
            </form>
            <div class="progress-bar" id="online-progress" style="display:none;"><div class="progress-bar-inner" id="online-progress-inner"></div></div>
            <?php if($online_success) echo '<div class="success">'.$online_success.'</div>'; ?>
            <?php if($online_error) echo '<div class="error">'.$online_error.'</div>'; ?>
        </div>
        <div class="section">
            <h3>Restore (Offline Import)</h3>
            <div class="desc">Upload a MySQL .sql backup file to restore your database. <b>Warning:</b> This will overwrite existing data!</div>
            <form method="post" enctype="multipart/form-data">
                <input type="file" name="restore_file" accept=".sql" required style="margin-bottom:10px;">
                <button type="submit" name="restore_offline" class="btn" onclick="showProgress('restore')"><i class="fas fa-upload"></i> Import & Restore</button>
            </form>
            <div class="progress-bar" id="restore-progress" style="display:none;"><div class="progress-bar-inner" id="restore-progress-inner"></div></div>
            <?php if(isset($restore_success)) echo '<div class="success">'.$restore_success.'</div>'; ?>
            <?php if(isset($restore_error)) echo '<div class="error">'.$restore_error.'</div>'; ?>
        </div>
        <div class="section">
            <h3>Restore from Cloud (Online)</h3>
            <div class="desc">Restore from a backup stored in Firebase Storage. <span class="cloud-note">You must configure Firebase and list available backups in the code.</span></div>
            <form method="post">
                <select name="cloud_backup_file" required style="padding:8px 10px; border-radius:6px; margin-bottom:10px;">
                    <option value="">Select Backup</option>
                    <!-- TODO: Dynamically list available cloud backups here -->
                    <option value="backup_example.sql">backup_example.sql</option>
                </select>
                <button type="submit" name="restore_online" class="btn" onclick="showProgress('restorecloud')"><i class="fas fa-cloud-download-alt"></i> Restore from Cloud</button>
            </form>
            <div class="progress-bar" id="restorecloud-progress" style="display:none;"><div class="progress-bar-inner" id="restorecloud-progress-inner"></div></div>
            <?php if(isset($restorecloud_success)) echo '<div class="success">'.$restorecloud_success.'</div>'; ?>
            <?php if(isset($restorecloud_error)) echo '<div class="error">'.$restorecloud_error.'</div>'; ?>
        </div>
    </div>
    <script>
        function showProgress(type) {
            var bar = document.getElementById(type + '-progress');
            var inner = document.getElementById(type + '-progress-inner');
            bar.style.display = 'block';
            var w = 0;
            var interval = setInterval(function() {
                if(w >= 100) { clearInterval(interval); return; }
                w += 5 + Math.random()*10;
                if(w > 100) w = 100;
                inner.style.width = w + '%';
            }, 200);
        }
    </script>
</body>
</html>
