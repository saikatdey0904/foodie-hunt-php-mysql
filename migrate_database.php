<?php
/**
 * Database Migration - Add Address Fields
 * This script adds city and postal_code fields to the users table
 * Run this once to update your existing database
 */

include 'admin/db_connect.php';

echo "<h1>📦 Foodie Hunt - Database Migration</h1>";

// Check if city column exists
$check_city = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='users' AND COLUMN_NAME='city'";
$result = $conn->query($check_city);

if ($result && $result->num_rows == 0) {
    echo "<h2>Adding address fields to users table...</h2>";
    
    // Add city column
    $alter_city = "ALTER TABLE users ADD COLUMN city VARCHAR(100) DEFAULT '' AFTER address";
    if ($conn->query($alter_city)) {
        echo "<p style='color: green;'>✓ Added 'city' column to users table</p>";
    } else {
        echo "<p style='color: red;'>✗ Error adding city column: " . $conn->error . "</p>";
    }
    
    // Add postal_code column
    $alter_postal = "ALTER TABLE users ADD COLUMN postal_code VARCHAR(20) DEFAULT '' AFTER city";
    if ($conn->query($alter_postal)) {
        echo "<p style='color: green;'>✓ Added 'postal_code' column to users table</p>";
    } else {
        echo "<p style='color: red;'>✗ Error adding postal_code column: " . $conn->error . "</p>";
    }
    
    echo "<h2 style='color: green;'>✓ Migration Complete!</h2>";
    echo "<p>Your database has been updated successfully.</p>";
    echo "<p><strong>New fields in users table:</strong></p>";
    echo "<ul>";
    echo "<li><strong>address</strong> - Street address (TEXT)</li>";
    echo "<li><strong>city</strong> - City/Town (VARCHAR 100)</li>";
    echo "<li><strong>postal_code</strong> - Postal/ZIP code (VARCHAR 20)</li>";
    echo "</ul>";
} else {
    echo "<h2 style='color: blue;'>ℹ Database already up to date</h2>";
    echo "<p>The users table already has the required address fields.</p>";
    
    // Show current structure
    $show_structure = "DESCRIBE users";
    $result = $conn->query($show_structure);
    
    if ($result) {
        echo "<h3>Current users table structure:</h3>";
        echo "<table border='1' cellpadding='10' cellspacing='0' style='border-collapse: collapse;'>";
        echo "<tr style='background: #f0f0f0;'>";
        echo "<th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th>";
        echo "</tr>";
        
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Default'] ?? 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
}

$conn->close();
?>
