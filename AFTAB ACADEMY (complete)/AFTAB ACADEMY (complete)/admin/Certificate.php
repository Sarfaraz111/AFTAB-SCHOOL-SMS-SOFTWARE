<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
require_once '../database/config.php'; // Make sure this path is correct

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Fetch all active students for the list with required fields
$sql = "SELECT id, gr_no, name, caste, course, batch, date_of_admission FROM students WHERE status = 'Active' ORDER BY course, batch, name";
$results = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Certificate Generator - AFTAB ACADEMY</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        /* General Page Styles */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            margin: 0;
            padding: 20px;
            color: #333;
        }
        .container {
            max-width: 1200px;
            margin: 20px auto;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            padding: 30px;
        }
        h2 {
            color: #0056b3;
            margin-bottom: 25px;
            text-align: center;
            font-weight: 600;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #dee2e6;
            padding: 12px;
            text-align: left;
        }
        th {
            background-color: #007bff;
            color: #fff;
            font-weight: 600;
            text-align: center;
        }
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        .btn {
            padding: 8px 18px;
            background-image: linear-gradient(to right, #007bff, #0056b3);
            color: #fff;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .btn:hover {
            opacity: 0.9;
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        .print-button-container {
            text-align: center;
            margin: 40px 0;
        }

        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.6);
            z-index: 100;
            display: none;
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background: #fff;
            padding: 30px;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }
        .modal-header {
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .modal-header h3 {
            margin: 0;
            font-size: 1.25rem;
        }
        .modal-body .form-group {
            margin-bottom: 15px;
        }
        .modal-body label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
        }
        .modal-body input, .modal-body select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .modal-footer {
            text-align: right;
            margin-top: 25px;
        }

        /* Landscape Certificate Styles */
        .certificate-page {
            width: 297mm; /* A4 Landscape width */
            height: 210mm; /* A4 Landscape height */
            margin: 30px auto;
            background: #ffffff;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.15);
            padding: 15mm;
            box-sizing: border-box;
            position: relative;
            display: flex;
            flex-direction: column;
            background-image: url('cert.php'); /* Path fixed for admin directory, relative for browser/print */
            background-size: 100% 100%;
            background-repeat: no-repeat;
        }
        .cert-watermark {
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            background-image: url('logo.png'); /* Path fixed for admin directory, relative for browser/print */
            background-size: contain;
            background-repeat: no-repeat;
            background-position: center;
            width: 350px; height: 350px;
            opacity: 0.08;
            z-index: 1;
        }
        .cert-content {
            position: relative; z-index: 2;
            width: 100%; height: 100%;
            font-family: 'Times New Roman', Times, serif;
            display: flex; /* Use flexbox for content arrangement */
            flex-direction: column;
            justify-content: space-between; /* Distribute space between header, body, footer */
        }
        .cert-header {
            display: flex; justify-content: space-between;
            align-items: center; padding-bottom: 10px;
            border-bottom: 2px solid #000;
        }
        .cert-logo { width: 90px; height: 90px; margin-left:20px; }
        .school-details { text-align: center; flex-grow: 1; } /* Allow school details to take available space */
        .school-name { font-size: 32px; font-weight: bold; color: #003366; }
        .school-address { font-size: 16px; }
        .regd-text { font-size: 16px; font-weight: bold; width: 90px; text-align: right; } /* Align Regd. text */
        .cert-title-container { text-align: center; margin: 15px 0; }
        .cert-title {
            display: inline-block; font-size: 22px;
            font-weight: bold; color: #003366;
            padding: 5px 25px; border: 2px solid #003366;
            border-radius: 20px;
        }
        .cert-body { line-height: 2.8; font-size: 17px; flex-grow: 1; margin-top: 30px; letter-spacing: 0.5px; } /* Improved line spacing and readability */
        .field-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2mm; }
        .field-group { display: flex; align-items: center; flex-wrap: nowrap; width: 100%; }
        .field-label { white-space: nowrap; padding-right: 8px; font-weight: 500; }
        .field-value {
    border-bottom: 1px solid #555;
    font-weight: bold;
    min-width: 80px;
    text-align: left;
    flex-grow: 1;
    padding: 0 2px 1px 2px;
    margin-left: 3px;
    margin-right: 3px;
    line-height: 1.3;
}
        .full-width { width: 100%; }
        .half-width { width: 48%; }
        .cert-footer { 
            font-size: 16px; 
            margin-top: auto;
            padding-top: 30px;
            padding-bottom: 40px;
        }
        .cert-footer .certification-text { 
            text-align: center; 
            margin: 20px 0 40px 0;
        }
        .cert-footer .signatures { 
            display: flex; 
            justify-content: space-between;
            margin-top: 50px;
        }
        .signature-box { font-weight: bold; border-top: 1px solid #000; padding-top: 5px; }

        /* Print Styles - FIXED */
        @page {
            size: A4 landscape;
            margin: 0;
        }
        
        @media print {
            body, html {
                width: 297mm;
                height: 210mm;
                margin: 0 !important;
                padding: 0 !important;
            }
            
            .certificate-page {
                position: relative;
                width: 100% !important;
                height: 100% !important;
                margin: 0 auto !important;
                padding: 15mm !important;
                box-sizing: border-box;
                page-break-after: always;
                page-break-inside: avoid;
                border: none !important;
                background: #fff !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                background-image: url('border.png') !important;
                background-size: 100% 100% !important;
                background-repeat: no-repeat !important;
                background-position: center !important;
                overflow: visible !important;
            }
            
            .cert-watermark {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                width: 80%;
                height: 80%;
                background: url('logo.png') center/contain no-repeat !important;
                opacity: 0.1;
                z-index: 1;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                pointer-events: none;
            }
            
            .cert-content {
                position: relative;
                z-index: 2;
                height: 100%;
                display: flex;
                flex-direction: column;
            }
            
            .cert-body {
                flex: 1;
                overflow: hidden;
            }
            
            .cert-footer {
                margin-top: auto;
                padding-top: 10mm;
            }
            
            .cert-header, .cert-footer, .cert-body, .field-row, .field-group, .field-label, .field-value {
                font-size: 12px !important;
                line-height: 1.3 !important;
            }
            
            .cert-logo {
                margin-left: 10px !important;
            }
        }

        @media print {
            /* Hide all direct children of the body */
            body > *:not(#print-area) { /* Exclude #print-area from being hidden */
                display: none !important;
            }
            /* Then, un-hide the print area and its children */
            #print-area {
                display: block !important;
                width: 100%; /* Ensure print area takes full width */
                margin: 0; /* Remove margin for printing */
                padding: 0; /* Remove padding for printing */
            }

            .certificate-page {
                margin: 0;
                width: 297mm; /* A4 Landscape width for print */
                height: 210mm; /* A4 Landscape height for print */
                box-shadow: none;
                border: none;
                padding: 10mm; /* Adjust padding for print if needed */
                page-break-after: always; /* Ensure each certificate is on a new page */
            }
            .certificate-page:last-child {
                page-break-after: avoid; /* Prevent extra blank page after last certificate */
            }
        }
    </style>
    <!-- numberToWords library for converting numbers to words -->
    <!-- <script src="https://cdnjs.cloudflare.com/ajax/libs/number-to-words/1.2.4/numberToWords.min.js"></script> -->
</head>
<body>
<div style="position: absolute; top: 20px; right: 40px; z-index: 1000;">
    <a href="dashboard.php" class="btn-dashboard" style="background: #667eea; color: #fff; padding: 10px 22px; border-radius: 8px; font-weight: 600; text-decoration: none; box-shadow: 0 2px 8px rgba(102,126,234,0.08);">Back to Dashboard</a>
</div>

<div class="container">
    <h2>Certificate Generator - AFTAB PUBLIC SCHOOL LARKANA</h2>
    <p>Select students and click "Generate" to create a certificate.</p>
    <form method="post" id="bulk-form">
        <table>
            <thead>
                <tr>
                    <th><input type="checkbox" onclick="toggle(this);"></th>
                    <th>GR No</th>
                    <th>Name</th>
                    <th>Caste</th>
                    <th>Course</th>
                    <th>Batch</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($results && $results->num_rows > 0): ?>
                <?php while($student = $results->fetch_assoc()): ?>
                    <tr>
                        <td><input type="checkbox" name="selected_ids[]" value="<?php echo $student['id']; ?>"></td>
                        <td align="center"><?php echo htmlspecialchars($student['gr_no'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($student['name'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($student['caste'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($student['course'] ?? 'N/A'); ?></td>
                        <td align="center"><?php echo htmlspecialchars($student['batch'] ?? 'N/A'); ?></td>
                        <td align="center">
                            <button type="button" class="btn" onclick="openModal('<?php echo $student['id']; ?>', '<?php echo htmlspecialchars(addslashes($student['name'])); ?>')">Generate</button>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6" style="text-align:center;">No active students found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        <div style="margin-top:20px;">
            <button type="submit" name="print_bulk" class="btn">Generate for Selected (Bulk)</button>
        </div>
    </form>
</div>

<!-- Modal for certificate message -->
<div class="modal-overlay" id="details-modal">
    <div class="modal-content">
        <form method="post">
            <div class="modal-header">
                <h3>Certificate for <span id="modal-student-name"></span></h3>
            </div>
            <div class="modal-body">
                <input type="hidden" name="print_single" id="modal-student-id" value="">
                <div class="form-group">
                    <label for="certificate_message">Certificate Message</label>
                    <textarea id="certificate_message" name="certificate_message" rows="4" style="width: 100%; padding: 8px;" required>This is to certify that [Student Name] has successfully completed the course with distinction and is awarded this certificate of achievement.</textarea>
                </div>
                </div>
                <div class="form-group">
                    <label for="leaving_reason">Reason for Leaving</label>
                    <select id="leaving_reason" name="leaving_reason" required>
                        <option value="Higher Education">Higher Education</option>
                        <option value="Study Elsewhere">Study Elsewhere</option>
                        <option value="Personal Problem">Personal Problem</option>
                        <option value="Migration">Migration</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" style="background-image: none; background-color: #6c757d;" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn">Generate Certificate</button>
            </div>
        </form>
    </div>
</div>


<?php
// --- Certificate Generation Logic ---
$ids_to_print = [];
$is_single_print = false;
$progress = 'Good'; // Default value for bulk print
$leaving_date = date('Y-m-d'); // Default value for bulk print
$leaving_reason = 'N/A'; // Default value for bulk print

if (isset($_POST['print_single'])) {
    $ids_to_print[] = intval($_POST['print_single']);
    $is_single_print = true;
    // Get extra data from the modal form submission
    $progress = htmlspecialchars($_POST['progress'] ?? 'Good');
    $leaving_date = htmlspecialchars($_POST['leaving_date'] ?? date('Y-m-d'));
    $leaving_reason = htmlspecialchars($_POST['leaving_reason'] ?? 'N/A');

} elseif (isset($_POST['print_bulk']) && !empty($_POST['selected_ids'])) {
    $ids_to_print = array_map('intval', $_POST['selected_ids']);
}

if (!empty($ids_to_print)) {
    $placeholders = rtrim(str_repeat('?,', count($ids_to_print)), ',');
    // Select only the fields we need for the certificate
    $sql_cert = "SELECT id, gr_no, name FROM students WHERE id IN ($placeholders)";
    
    $stmt = $conn->prepare($sql_cert);
    if ($stmt) {
        $types = str_repeat('i', count($ids_to_print));
        $stmt->bind_param($types, ...$ids_to_print);
        $stmt->execute();
        $cert_results = $stmt->get_result();
    } else {
        die("Error in query preparation: " . $conn->error);
    }
    $stmt->execute();
    $cert_results = $stmt->get_result();

    // Print button is now outside #print-area so it gets hidden by @media print
    echo '<div class="print-button-container">
                <button class="btn" onclick="window.print()">Print Generated Certificate(s)</button>
              </div>';
    echo '<div id="print-area">';

    $serial_no = 1;
    while ($student = $cert_results->fetch_assoc()) {
?>
        <!-- Certificate Layout for Printing -->
        <div style="page-break-after: always; width: 100%; min-height: 100vh; display: flex; justify-content: center; align-items: center; padding: 20px; box-sizing: border-box;">
            <div style="width: 100%; height: 0; padding-bottom: 70%; position: relative; background-image: url('cert.jpg'); background-size: contain; background-repeat: no-repeat; background-position: center; display: flex; justify-content: center; align-items: center;">
                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 80%; max-width: 800px; text-align: center; padding: 20px;">
                    <!-- <h1 style="font-size: 3.5vw; margin-bottom: 3vw; color: #333; text-transform: uppercase; letter-spacing: 2px;">CERTIFICATE</h1> -->
                    
                    <p style="font-size: 1.8vw; margin: 2vw 0; color: #333;"></p>
                    
                    <div style="font-size: 5vw; font-weight: bold; margin-top: 22vw; text-transform: uppercase; color: #1a5276; min-height: 4vw; line-height: 1.2;">
                        <?php echo htmlspecialchars($student['name'] ?? ''); ?>
                    </div>
                    
                    <p style="font-size: 1.8vw; margin-top: 5vw; line-height: 1.6; color: #333; min-height: 8vw; display: flex; align-items: center; justify-content: center;">
                        <?php echo nl2br(htmlspecialchars($_POST['certificate_message'] ?? 'has successfully completed the course with distinction and is awarded this certificate of achievement.')); ?>
                    </p>
                    
                    <p style="font-size: 1.6vw; margin-top: 5vw; color: #333;">
                        Dated: <?php echo date('F d, Y'); ?>
                    </p>
                </div>
            </div>
        </div>
        
        <style type="text/css" media="print">
            @page {
                size: landscape;
                margin: 0;
            }
            body {
                margin: 0;
                padding: 0;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print {
                display: none !important;
            }
        </style>
<?php
    } // End of while loop
    echo '</div>'; // End of #print-area
}
?>

<script type="text/javascript">
// Function to open the certificate generation modal
function openModal(studentId, studentName) {
    const modal = document.getElementById('details-modal');
    const messageField = document.getElementById('certificate_message');
    
    document.getElementById('modal-student-id').value = studentId;
    document.getElementById('modal-student-name').textContent = studentName;
    
    // Update the default message with the student's name
    messageField.value = `This is to certify that ${studentName} has successfully completed the course with distinction and is awarded this certificate of achievement.`;
    
    modal.style.display = 'flex';
    messageField.focus();
}

// Function to close the modal
function closeModal() {
    document.getElementById('details-modal').style.display = 'none';
}

// Close modal when clicking outside of it
window.onclick = function(event) {
    const modal = document.getElementById('details-modal');
    if (event.target === modal) {
        closeModal();
    }
}

// Toggle all checkboxes
function toggle(source) {
    const checkboxes = document.querySelectorAll('input[type="checkbox"][name^="selected_ids"]');
    checkboxes.forEach(checkbox => {
        checkbox.checked = source.checked;
    });
}

// Handle form submission
if (document.getElementById('bulk-form')) {
    document.getElementById('bulk-form').addEventListener('submit', function(e) {
        const checkboxes = document.querySelectorAll('input[type="checkbox"][name^="selected_ids"]:checked');
        if (checkboxes.length === 0) {
            e.preventDefault();
            alert('Please select at least one student to generate certificates.');
            return false;
        }
        return true;
    });
}

// Auto-print when the page loads if it's a print view
if (window.location.search.includes('print=1')) {
    window.onload = function() {
        window.print();
    };
}

/**
 * Converts a date string (YYYY-MM-DD) into words.
 * Example: '2024-07-31' -> 'Thirty-first July Two Thousand Twenty-Four'
 * Requires numberToWords.min.js to be loaded.
 */
function dateToWords(dateStr) {
    try {
        if (!dateStr) return 'N/A';
        const parts = dateStr.split('-');
        if (parts.length !== 3) return dateStr; // Return original if format is unexpected

        const year = parseInt(parts[0], 10);
        const month = parseInt(parts[1], 10);
        const day = parseInt(parts[2], 10);

        if (isNaN(year) || isNaN(month) || isNaN(day)) return 'Invalid Date';
        const dateObj = new Date(year, month - 1, day); // Month is 0-indexed in JS Date
        if (isNaN(dateObj.getTime())) return 'Invalid Date'; // Check for invalid date object

        // Ensure numberToWords library is available
        if (typeof numberToWords === 'undefined' || typeof numberToWords.toWords !== 'function') {
            console.error('numberToWords library is not loaded or function is missing.');
            return dateStr; // Fallback to original date string
        }

        const monthName = dateObj.toLocaleString('en-US', { month: 'long' });
        const dayWords = numberToWords.toWords(day);
        const yearWords = numberToWords.toWords(year);
        
        // Capitalize the first letter of each word for proper formatting
        const capitalize = (s) => s.charAt(0).toUpperCase() + s.slice(1);
        
        return `${capitalize(dayWords)} ${monthName} ${capitalize(yearWords)}`;
        } catch (e) {
            console.error("Error in dateToWords function:", e);
            return dateStr; // Fallback to original date string on error
        }
    }

    /**
     * Iterates through all elements with class 'dob-in-words' and fills their text content
     * with the date of birth in words, using the 'data-dob' attribute.
     */
    function fillDobInWords() {
        document.querySelectorAll('.dob-in-words').forEach(element => {
            const dob = element.getAttribute('data-dob');
            if (dob) {
                element.textContent = dateToWords(dob);
            } else {
                element.innerHTML = '&nbsp;'; // Use non-breaking space for empty fields
            }
        });
    }

    // Run when the page first loads and after new certificates are generated
    window.addEventListener('load', fillDobInWords);

    /**
     * Toggles all checkboxes in the student list.
     * @param {HTMLInputElement} source - The checkbox that triggered the toggle.
     */
    function toggle(source) {
        let checkboxes = document.querySelectorAll('input[name="selected_ids[]"]');
        for (let i = 0; i < checkboxes.length; i++) {
            if (checkboxes[i] !== source) { // Ensure the source checkbox itself isn't affected by its own toggle
                checkboxes[i].checked = source.checked;
            }
        }
    }


</script>
</body>
</html>
