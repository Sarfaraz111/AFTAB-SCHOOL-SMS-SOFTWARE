<?php
// notification_paper.php
// Enhanced version: border, editable fields, new header style
$title = isset($_POST['title']) ? htmlspecialchars($_POST['title']) : (isset($_GET['title']) ? htmlspecialchars($_GET['title']) : 'Notification');
$message = isset($_POST['message']) ? htmlspecialchars($_POST['message']) : (isset($_GET['message']) ? htmlspecialchars($_GET['message']) : 'This is to inform all concerned ...');
$date = date('d-m-Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $title; ?> - AFTAB ACADEMY</title>
    <style>
        @media print {
            body, html { width: 210mm; height: 297mm; }
            .no-print { display: none; }
        }
        body {
            width: 210mm;
            height: 297mm;
            margin: 0 auto;
            padding: 0;
            background: #fff;
            position: relative;
            font-family: 'Times New Roman', Times, serif;
        }
        .a4-border {
            position: relative;
            width: 210mm;
            height: 297mm;
            min-height: 297mm;
            margin: 30px auto 0 auto;
            border: 4px double #222;
            box-sizing: border-box;
            background: #fff;
            position: relative;
            padding: 0;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
        }
        .header {
            display: flex;
            align-items: center;
            background: #111 !important;
            color: #fff !important;
            border-bottom: 2px solid #333;
            padding: 32px 0 18px 0;
            margin-bottom: 30px;
            border-radius: 8px 8px 0 0;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .header-logo {
            width: 90px;
            height: 90px;
            margin-left: 48px;
            margin-right: 32px;
        }
        .header-title {
            font-size: 2.2rem;
            font-weight: bold;
            color: #fff;
            letter-spacing: 2px;
            margin-bottom: 2px;
        }
        .header-subtitle {
            font-size: 1rem;
            color: #eee;
            margin-top: 2px;
            letter-spacing: 1px;
            font-weight: 400;
        }
        .watermark {
            position: absolute;
            left: 50%;
            top: 57%;
            transform: translate(-50%, -50%);
            opacity: 0.08;
            z-index: 0;
            width: 70%;
            max-width: 600px;
        }
        .notification-content {
            position: relative;
            z-index: 1;
            padding: 30px 60px 0 60px;
        }
        .notification-title {
            text-align: center;
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 18px;
            color: #1a237e;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .notification-message {
            font-size: 1.18rem;
            text-align: center;
            margin: 0 auto 36px auto;
            color: #222;
            line-height: 1.7;
            min-height: 90px;
        }
        .notification-date {
            text-align: right;
            font-size: 1rem;
            margin-bottom: 48px;
            margin-right: 20px;
            color: #666;
        }
        .footer {
            width: 100%;
            background: #111 !important;
            color: #fff !important;
            text-align: center;
            font-size: 1rem;
            font-weight: 400;
            padding: 10px 0 8px 0;
            position: absolute;
            bottom: 0;
            left: 0;
            border-radius: 0 0 8px 8px;
            letter-spacing: 1px;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .signature-section {
            position: absolute;
            bottom: 60px;
            right: 70px;
            text-align: right;
        }
        .signature-line {
            display: inline-block;
            border-bottom: 1.5px solid #333;
            width: 220px;
            height: 18px;
            margin-bottom: 8px;
        }
        .principal-label {
            font-size: 1.1rem;
            font-weight: 500;
            color: #333;
        }
    </style>
</head>
<body>
    <div class="no-print" style="text-align:center;color:#b00;font-weight:600;margin-bottom:10px;">
        For best results, enable "Print Background Colors and Images" in your browser's print dialog.
    </div>
    <form method="post" id="notifForm" class="no-print" style="max-width:700px;margin:30px auto 0 auto;padding:24px 32px;background:#f2f2f2;border-radius:10px;box-shadow:0 2px 12px rgba(0,0,0,0.06);border:1.5px solid #bbb;">
        <h2 style="margin-bottom:18px;color:#1a237e;">Create Notification</h2>
        <label style="font-weight:500;">Title:</label>
        <input type="text" name="title" id="titleInput" value="<?php echo htmlspecialchars($title); ?>" style="width:100%;padding:8px 12px;margin-bottom:14px;border-radius:6px;border:1px solid #888;font-size:1.1rem;">
        <label style="font-weight:500;">Message:</label>
        <textarea name="message" id="messageInput" rows="4" style="width:100%;padding:8px 12px;border-radius:6px;border:1px solid #888;font-size:1.1rem;"><?php echo htmlspecialchars($message); ?></textarea>
        <button type="submit" style="margin-top:18px;background:#1a237e;color:#fff;padding:9px 30px;border:none;border-radius:6px;font-size:1.1rem;cursor:pointer;">Update Preview</button>
    </form>
    <div class="a4-border">
        <img src="logo.png" alt="AFTAB ACADEMY Watermark" class="watermark" />
        <div class="header">
            <img src="logo.png" alt="AFTAB ACADEMY Logo" class="header-logo" />
            <div>
                <div class="header-title">AFTAB ACADEMY</div>
                <div class="header-subtitle">Of Computer and Technical Education</div>
            </div>
        </div>
        <div class="notification-content">
            <div class="notification-title" id="notifTitle"><?php echo $title; ?></div>
            <div class="notification-message" id="notifMsg"><?php echo nl2br($message); ?></div>
            <div class="notification-date">Date: <?php echo $date; ?></div>
        </div>
        <div class="signature-section">
            <div class="signature-line"></div><br>
            <span class="principal-label">Principal: Sir Aamir Ali Abro</span>
        </div>
    <div class="footer">
        AFTAB ACADEMY | Add Of Computer and Technical Education
    </div>
    <button class="no-print" onclick="window.print()" style="position:fixed;top:30px;right:40px;padding:10px 22px;font-size:1rem;background:#1a237e;color:#fff;border:none;border-radius:6px;cursor:pointer;">Print</button>
    <script>
    // Optional: live update preview (client-side only, not after submit)
    document.getElementById('titleInput').addEventListener('input', function() {
        document.getElementById('notifTitle').textContent = this.value;
    });
    document.getElementById('messageInput').addEventListener('input', function() {
        document.getElementById('notifMsg').innerHTML = this.value.replace(/\n/g,'<br>');
    });
    </script>
</body>
</html>
