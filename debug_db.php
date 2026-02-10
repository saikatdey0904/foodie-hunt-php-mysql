<?php
// Database Connection
$conn = mysqli_connect("localhost", "root", "", "foodie_hunt");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

echo "<h2>Database Debug Information</h2>";

// Check if users table exists
$tables_query = "SHOW TABLES LIKE 'users'";
$tables_result = $conn->query($tables_query);

if ($tables_result && $tables_result->num_rows === 0) {
    echo "<p style='color:red;'><strong>❌ Users table does NOT exist!</strong></p>";
    echo "<p>Please create the users table from phpMyAdmin.</p>";
    exit;
} else {
    echo "<p style='color:green;'><strong>✅ Users table exists</strong></p>";
}

// Show table structure
echo "<h3>Table Structure:</h3>";
$structure_query = "DESCRIBE users";
$structure_result = $conn->query($structure_query);

if ($structure_result) {
    echo "<table border='1' cellpadding='8' cellspacing='0'>";
    echo "<tr>
            <th>Field</th>
            <th>Type</th>
            <th>Null</th>
            <th>Key</th>
            <th>Default</th>
          </tr>";

    while ($row = $structure_result->fetch_assoc()) {
        echo "<tr>
                <td>{$row['Field']}</td>
                <td>{$row['Type']}</td>
                <td>{$row['Null']}</td>
                <td>{$row['Key']}</td>
                <td>{$row['Default']}</td>
              </tr>";
    }
    echo "</table>";
}

// Show users list
echo "<h3>Registered Users:</h3>";
$users_query = "SELECT id, name, email, phone, created_at FROM users ORDER BY created_at DESC";
$users_result = $conn->query($users_query);

if ($users_result && $users_result->num_rows > 0) {
    echo "<table border='1' cellpadding='8' cellspacing='0'>";
    echo "<tr>
            <th>ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Registered At</th>
          </tr>";

    while ($row = $users_result->fetch_assoc()) {
        echo "<tr>
                <td>{$row['id']}</td>
                <td>{$row['name']}</td>
                <td>{$row['email']}</td>
                <td>{$row['phone']}</td>
                <td>{$row['created_at']}</td>
              </tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color:orange;'><strong>⚠️ No users registered yet</strong></p>";
}

$conn->close();
?>
