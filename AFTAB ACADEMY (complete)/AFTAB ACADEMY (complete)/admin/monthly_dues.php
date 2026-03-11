<?php
session_start();
require_once '../database/config.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Ensure table exists (id, title, amount, category, notes, created_at, updated_at, is_active)
@$conn->query("CREATE TABLE IF NOT EXISTS monthly_dues (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    category VARCHAR(100) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$success = '';
$error = '';

// Handle add/edit/delete/activate actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');
        $amount = floatval($_POST['amount'] ?? 0);
        $category = trim($_POST['category'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        if ($title && $amount > 0) {
            $stmt = $conn->prepare("INSERT INTO monthly_dues (title, amount, category, notes, is_active) VALUES (?,?,?,?,1)");
            if ($stmt) {
                $stmt->bind_param('sdss', $title, $amount, $category, $notes);
                if ($stmt->execute()) {
                    $success = 'Monthly due added successfully!';
                } else {
                    $error = 'Failed to add monthly due: ' . $stmt->error;
                }
            } else {
                $error = 'Database error: ' . $conn->error;
            }
        } else {
            $error = 'Please provide a valid title and amount.';
        }
    } elseif ($action === 'toggle' && isset($_POST['id'])) {
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("UPDATE monthly_dues SET is_active = 1 - is_active WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $success = 'Monthly due status updated';
        } else {
            $error = 'Database error: ' . $conn->error;
        }
    } elseif ($action === 'edit' && isset($_POST['id'])) {
        $id = intval($_POST['id']);
        $title = trim($_POST['title'] ?? '');
        $amount = floatval($_POST['amount'] ?? 0);
        $category = trim($_POST['category'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        if ($title && $amount > 0) {
            $stmt = $conn->prepare("UPDATE monthly_dues SET title=?, amount=?, category=?, notes=? WHERE id=?");
            if ($stmt) {
                $stmt->bind_param('sdssi', $title, $amount, $category, $notes, $id);
                if ($stmt->execute()) {
                    $success = 'Monthly due updated successfully!';
                } else {
                    $error = 'Failed to update monthly due: ' . $stmt->error;
                }
            } else {
                $error = 'Database error: ' . $conn->error;
            }
        } else {
            $error = 'Please provide a valid title and amount.';
        }
    } elseif ($action === 'delete' && isset($_POST['id'])) {
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("DELETE FROM monthly_dues WHERE id=?");
        if ($stmt) {
            $stmt->bind_param('i', $id);
            if ($stmt->execute()) {
                $success = 'Monthly due deleted successfully!';
            } else {
                $error = 'Failed to delete monthly due: ' . $stmt->error;
            }
        } else {
            $error = 'Database error: ' . $conn->error;
        }
    }
}

// Fetch dues
$dues = [];
$res = $conn->query("SELECT * FROM monthly_dues ORDER BY is_active DESC, title ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) $dues[] = $row;
}

// Compute totals
$totalActive = 0.0;
$totalInactive = 0.0;
foreach ($dues as $d) {
    if (!empty($d['is_active'])) $totalActive += floatval($d['amount']); else $totalInactive += floatval($d['amount']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monthly Dues</title>
    <link rel="stylesheet" href="assets/css/font-awesome-custom.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #f8f9fa; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .page-header { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center; }
        .page-title { color: #333; font-size: 24px; font-weight: 600; }
        .smart-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 25px; }
        .card { background: white; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); padding: 22px; }
        .card h3 { margin: 0 0 8px 0; font-size: 16px; color: #555; display:flex; align-items:center; gap:8px; }
        .card .value { font-size: 26px; font-weight: 700; color: #667eea; }
        .btn { background:#667eea; color:#fff; padding:10px 16px; border:none; border-radius:8px; cursor:pointer; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:8px; }
        .form { background:#fff; padding:20px; border-radius:12px; box-shadow:0 4px 16px rgba(0,0,0,0.06); margin-bottom: 25px; }
        table { width:100%; border-collapse:collapse; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 4px 16px rgba(0,0,0,0.07); }
        th, td { padding:14px; border-bottom:1px solid #eee; text-align:left; }
        th { background:#f8f9fa; font-weight:600; color:#333; }
        .badge { padding:4px 10px; border-radius:16px; font-size:12px; font-weight:600; }
        .badge-active { background:#d4edda; color:#155724; }
        .badge-inactive { background:#f8d7da; color:#721c24; }
    </style>
    </head>
<body>
<div class="container">
    <a href="expenses.php" style="display:inline-block;margin-bottom:18px;background:#667eea;color:#fff;padding:10px 22px;border-radius:8px;font-weight:600;text-decoration:none;box-shadow:0 2px 8px rgba(102,126,234,0.08);"><i class="fas fa-arrow-left"></i> Back to Expenses</a>
    <div class="page-header">
        <h1 class="page-title"><i class="fas fa-list-check"></i> Monthly Dues</h1>
        <a href="#add" onclick="document.getElementById('title').focus();return false;" class="btn"><i class="fas fa-plus"></i> Add Monthly Due</a>
    </div>

    <?php if ($success): ?><div style="background:#d4edda;color:#155724;border:1px solid #c3e6cb;padding:12px;border-radius:8px;margin-bottom:15px;"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div><?php endif; ?>
    <?php if ($error): ?><div style="background:#f8d7da;color:#721c24;border:1px solid #f5c6cb;padding:12px;border-radius:8px;margin-bottom:15px;"><i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?></div><?php endif; ?>

    <div class="smart-cards">
        <div class="card">
            <h3><i class="fas fa-toggle-on"></i> Active Dues (Monthly)</h3>
            <div class="value">Rs. <?php echo number_format($totalActive, 2); ?></div>
        </div>
        <div class="card">
            <h3><i class="fas fa-toggle-off"></i> Inactive Dues</h3>
            <div class="value">Rs. <?php echo number_format($totalInactive, 2); ?></div>
        </div>
        <div class="card">
            <h3><i class="fas fa-coins"></i> Total Annual Impact</h3>
            <div class="value">Rs. <?php echo number_format(($totalActive)*12, 2); ?></div>
        </div>
    </div>

    <div class="form" id="add">
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div style="display:flex;gap:15px;flex-wrap:wrap;align-items:center;">
                <input type="text" id="title" name="title" placeholder="Title (e.g., Internet Bill)" required style="flex:2;padding:10px;border-radius:7px;border:1px solid #ddd;">
                <input type="number" name="amount" placeholder="Amount (Rs.)" required min="0" step="0.01" style="flex:1;padding:10px;border-radius:7px;border:1px solid #ddd;">
                <input type="text" name="category" placeholder="Category (optional)" style="flex:1;padding:10px;border-radius:7px;border:1px solid #ddd;">
                <input type="text" name="notes" placeholder="Notes (optional)" style="flex:2;padding:10px;border-radius:7px;border:1px solid #ddd;">
                <button type="submit" class="btn"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>

    <table>
        <thead>
            <tr>
                <th>Title</th>
                <th>Amount</th>
                <th>Category</th>
                <th>Notes</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($dues as $d): ?>
            <tr>
                <td><?php echo htmlspecialchars($d['title']); ?></td>
                <td>Rs. <?php echo number_format($d['amount'], 2); ?></td>
                <td><?php echo htmlspecialchars($d['category'] ?? '-'); ?></td>
                <td><?php echo htmlspecialchars($d['notes'] ?? '-'); ?></td>
                <td>
                    <span class="badge <?php echo $d['is_active'] ? 'badge-active' : 'badge-inactive'; ?>"><?php echo $d['is_active'] ? 'Active' : 'Inactive'; ?></span>
                </td>
                <td>
                    <button class="btn btn-edit" onclick="editMonthlyDue(<?php echo $d['id']; ?>)"><i class="fas fa-edit"></i> Edit</button>
                    <button class="btn btn-delete" onclick="deleteMonthlyDue(<?php echo $d['id']; ?>, '<?php echo htmlspecialchars($d['title']); ?>')"><i class="fas fa-trash"></i> Delete</button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Edit Monthly Due Modal -->
<div id="editModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.5);">
    <div class="modal-content" style="background-color: white; margin: 5% auto; padding: 30px; border-radius: 15px; width: 90%; max-width: 500px; position: relative;">
        <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 class="modal-title">Edit Monthly Due</h3>
            <span class="close" onclick="closeModal('editModal')" style="color: #aaa; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editDueId">

            <div class="form-group" style="margin-bottom: 20px;">
                <label for="editTitle" style="display: block; margin-bottom: 8px; color: #333; font-weight: 500;">Title</label>
                <input type="text" id="editTitle" name="title" required style="width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 14px;">
            </div>

            <div class="form-group" style="margin-bottom: 20px;">
                <label for="editAmount" style="display: block; margin-bottom: 8px; color: #333; font-weight: 500;">Amount (Rs.)</label>
                <input type="number" id="editAmount" name="amount" required min="0" step="0.01" style="width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 14px;">
            </div>

            <div class="form-group" style="margin-bottom: 20px;">
                <label for="editCategory" style="display: block; margin-bottom: 8px; color: #333; font-weight: 500;">Category</label>
                <input type="text" id="editCategory" name="category" style="width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 14px;">
            </div>

            <div class="form-group" style="margin-bottom: 20px;">
                <label for="editNotes" style="display: block; margin-bottom: 8px; color: #333; font-weight: 500;">Notes</label>
                <textarea id="editNotes" name="notes" rows="3" style="width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 14px;"></textarea>
            </div>

            <div class="modal-buttons" style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                <button type="button" class="btn-cancel" onclick="closeModal('editModal')" style="background: #6c757d; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer;">Cancel</button>
                <button type="submit" class="btn-confirm" style="background: #667eea; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer;">Update</button>
            </div>
        </form>
    </div>
</div>

<script>
function editMonthlyDue(dueId) {
    // Fetch monthly due data
    fetch(`get_monthly_due.php?id=${dueId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('editDueId').value = dueId;
                document.getElementById('editTitle').value = data.title;
                document.getElementById('editAmount').value = data.amount;
                document.getElementById('editCategory').value = data.category || '';
                document.getElementById('editNotes').value = data.notes || '';
                document.getElementById('editModal').style.display = 'block';
            } else {
                alert('Error loading monthly due data: ' + data.error);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error loading monthly due data');
        });
}

function deleteMonthlyDue(dueId, title) {
    if (confirm(`Are you sure you want to delete the monthly due: "${title}"?\n\nThis action cannot be undone.`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="${dueId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('editModal');
    if (event.target === modal) {
        modal.style.display = 'none';
    }
}
</script>
</body>
</html>


