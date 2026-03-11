<?php
session_start();
// If already logged in, redirect to dashboard
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: admin/dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome - Aftab ACADEMY </title>
    <link rel="stylesheet" href="Assets/css/font-awesome-custom.css">
    <!-- <link rel="stylesheet" href="assets/css/font-awesome-custom.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet"> -->
    <style>
        body {
            min-height: 100vh;
            margin: 0;
            padding: 0;
            font-family: 'Poppins', sans-serif;
            background: url('admin/background.jpg');
            background-repeat: no-repeat;
            background-position: center;
            background-size: cover;
            position: relative;
        }
        .overlay {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(44, 62, 80, 0.65);
            z-index: 1;
        }
        .content {
            position: relative;
            z-index: 2;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }
        .title {
            color: #fff;
            font-size: 3rem;
            font-weight: 700;
            letter-spacing: 2px;
            margin-bottom: 30px;
            text-shadow: 0 8px 32px rgba(0,0,0,0.3);
            display:block;

        }
        .title img{
            width: 20%;
          




        }
        .start-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            font-size: 1.5rem;
            font-weight: 600;
            padding: 18px 60px;
            border: none;
            border-radius: 12px;
            box-shadow: 0 8px 32px rgba(102,126,234,0.18);
            cursor: pointer;
            transition: all 0.3s cubic-bezier(.25,.8,.25,1);
            margin-top: 20px;
            letter-spacing: 1px;
        }
        .start-btn:hover {
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
            transform: translateY(-3px) scale(1.04);
            box-shadow: 0 16px 40px rgba(118,75,162,0.18);
        }
        @media (max-width: 600px) {
            .title { font-size: 2rem; }
            .start-btn { font-size: 1.1rem; padding: 14px 30px; }
        }
    </style>
</head>
<body>
    <div class="overlay"></div>
    <div class="content">
        <div class="title">
            <div><img src="admin/logo.png"></div>
            <div>WELCOME IN AFTAB ACADEMY</div>
        </div>
        <a href="admin/login.php" class="start-btn">Start <i class="fas fa-arrow-right"></i></a>
    </div>
</body>
</html> 




