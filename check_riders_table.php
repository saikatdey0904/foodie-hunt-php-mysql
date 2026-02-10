<?php
// Check if riders table exists and show its structure
include 'admin/db_connect.php';

echo "<h1>Database Check</h1>";

// Check if riders table exists
$checkRiders = "SHOW TABLES LIKE 'riders'";
$result = $conn->query($checkRiders);

if ($result && $result->num_rows > 0) {
    echo "<p style='color: green;'><strong>✓ Riders table EXISTS</strong></p>";
    
    // Show table structure
    $describe = $conn->query("DESCRIBE riders");
    echo "<h2>Riders Table Structure:</h2>";
    echo "<table border='1' cellpadding='8' cellspacing='0' style='border-collapse: collapse;'>";
    echo "<tr style='background: #f0f0f0;'><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    while ($row = $describe->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
        echo "<td>" . htmlspecialchars($row['Key'] ?? '') . "</td>";
        echo "<td>" . htmlspecialchars($row['Default'] ?? 'NULL') . "</td>";
        echo "<td>" . htmlspecialchars($row['Extra'] ?? '') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Test an INSERT
    echo "<h2>Testing INSERT...</h2>";
    $testSql = "INSERT INTO riders (name, email, phone, address, bike_number, bike_type, bike_model, profile_photo, bike_image, license_number, license_expiry, aadhar_number, status, emergency_contact, bank_name, account_number, ifsc_code) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($testSql);
    if (!$stmt) {
        echo "<p style='color: red;'><strong>✗ Prepare error: " . htmlspecialchars($conn->error) . "</strong></p>";
    } else {
        echo "<p style='color: green;'><strong>✓ Prepared statement created successfully</strong></p>";
        $stmt->close();
    }
} else {
    echo "<p style='color: red;'><strong>✗ Riders table does NOT exist!</strong></p>";
    echo "<p>Run the migrate_riders.php script to create it.</p>";
}

$conn->close();
?>
