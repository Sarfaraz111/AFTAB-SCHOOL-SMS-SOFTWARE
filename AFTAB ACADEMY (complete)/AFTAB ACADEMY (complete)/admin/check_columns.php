<?php
require_once '../database/config.php';

// Check if fees_structure table exists
$result = $conn->query("SHOW TABLES LIKE 'fees_structure'");
if ($result->num_rows == 0) {
    die("fees_structure table does not exist");
}

// Get column information
$result = $conn->query("SHOW COLUMNS FROM fees_structure");
if ($result === false) {
    die("Error getting column info: " . $conn->error);
}

echo "<h2>Columns in fees_structure table:</h2>";
echo "<table border='1'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
    echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
    echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
    echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
    echo "<td>" . htmlspecialchars($row['Default'] ?? 'NULL') . "</td>";
    echo "<td>" . htmlspecialchars($row['Extra']) . "</td>";
    echo "</tr>";
}
echo "</table>";

// Show sample data
echo "<h2>Sample data from fees_structure:</h2>";
$sample = $conn->query("SELECT * FROM fees_structure LIMIT 5");
if ($sample === false) {
    die("Error getting sample data: " . $conn->error);
}

echo "<table border='1'><tr>";
if ($sample->num_rows > 0) {
    // Get column names
    $finfo = $sample->fetch_fields();
    foreach ($finfo as $val) {
        echo "<th>" . htmlspecialchars($val->name) . "</th>";
    }
    echo "</tr>";
    
    // Get data
    $sample->data_seek(0);
    while ($row = $sample->fetch_assoc()) {
        echo "<tr>";
        foreach ($row as $value) {
            echo "<td>" . htmlspecialchars($value) . "</td>";
        }
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='10'>No data found in fees_structure table</td></tr>";
}
echo "</table>";
?>
