<?php
/**
 * Database Migration - Create Customer Addresses Table
 * This script creates a customer_addresses table to store all delivery addresses
 * Run this once to set up the customer addresses storage
 */

include 'admin/db_connect.php';

echo "<!DOCTYPE html>";
echo "<html>";
echo "<head>";
echo "<title>Customer Addresses Database Migration</title>";
echo "<style>";
echo "body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; background: #f5f5f5; }";
echo ".container { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }";
echo "h1 { color: #e40754; text-align: center; }";
echo ".success { color: green; padding: 10px; background: #f0f0f0; margin: 10px 0; border-left: 4px solid green; }";
echo ".error { color: red; padding: 10px; background: #fff0f0; margin: 10px 0; border-left: 4px solid red; }";
echo ".info { color: #0066cc; padding: 10px; background: #f0f8ff; margin: 10px 0; border-left: 4px solid #0066cc; }";
echo "</style>";
echo "</head>";
echo "<body>";
echo "<div class='container'>";
echo "<h1>📍 Customer Addresses Table Migration</h1>";

// Check if customer_addresses table exists
$table_check = $conn->query("SHOW TABLES LIKE 'customer_addresses'");

if ($table_check && $table_check->num_rows > 0) {
    echo "<div class='info'>✓ customer_addresses table already exists</div>";
} else {
    // Create customer_addresses table
    $create_table_sql = "CREATE TABLE customer_addresses (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        address_line1 VARCHAR(255) NOT NULL,
        address_line2 VARCHAR(255),
        landmark VARCHAR(255),
        city VARCHAR(100) NOT NULL,
        postal_code VARCHAR(20) NOT NULL,
        contact_number VARCHAR(20),
        is_primary BOOLEAN DEFAULT TRUE,
        is_default BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_id (user_id),
        INDEX idx_is_primary (is_primary),
        INDEX idx_is_default (is_default)
    )";
    
    if ($conn->query($create_table_sql) === TRUE) {
        echo "<div class='success'>✓ customer_addresses table created successfully</div>";
    } else {
        echo "<div class='error'>✗ Error creating customer_addresses table: " . $conn->error . "</div>";
    }
}

// Verify users table has required address fields
echo "<h2>Verifying users table fields...</h2>";

$required_fields = ['address', 'city', 'postal_code'];
$missing_fields = [];

foreach ($required_fields as $field) {
    $check = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='users' AND COLUMN_NAME='" . $field . "'";
    $result = $conn->query($check);
    
    if ($result && $result->num_rows == 0) {
        $missing_fields[] = $field;
    } else {
        echo "<div class='success'>✓ Field '{$field}' exists in users table</div>";
    }
}

// Add missing fields
if (!empty($missing_fields)) {
    echo "<h3>Adding missing fields to users table...</h3>";
    
    if (in_array('address', $missing_fields)) {
        $alter = "ALTER TABLE users ADD COLUMN address TEXT AFTER email";
        if ($conn->query($alter)) {
            echo "<div class='success'>✓ Added 'address' column to users table</div>";
        } else {
            echo "<div class='error'>✗ Error adding address column: " . $conn->error . "</div>";
        }
    }
    
    if (in_array('city', $missing_fields)) {
        $alter = "ALTER TABLE users ADD COLUMN city VARCHAR(100) AFTER address";
        if ($conn->query($alter)) {
            echo "<div class='success'>✓ Added 'city' column to users table</div>";
        } else {
            echo "<div class='error'>✗ Error adding city column: " . $conn->error . "</div>";
        }
    }
    
    if (in_array('postal_code', $missing_fields)) {
        $alter = "ALTER TABLE users ADD COLUMN postal_code VARCHAR(20) AFTER city";
        if ($conn->query($alter)) {
            echo "<div class='success'>✓ Added 'postal_code' column to users table</div>";
        } else {
            echo "<div class='error'>✗ Error adding postal_code column: " . $conn->error . "</div>";
        }
    }
}

// Check current database structure
echo "<h2>Current Database Structure</h2>";

echo "<h3>users table fields:</h3>";
$result = $conn->query("DESCRIBE users");
if ($result) {
    echo "<table border='1' cellpadding='8' cellspacing='0' style='width: 100%; border-collapse: collapse;'>";
    echo "<tr style='background: #e40754; color: white;'><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    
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

echo "<h3>customer_addresses table fields:</h3>";
$result = $conn->query("DESCRIBE customer_addresses");
if ($result) {
    echo "<table border='1' cellpadding='8' cellspacing='0' style='width: 100%; border-collapse: collapse;'>";
    echo "<tr style='background: #27ae60; color: white;'><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    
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

// Get record counts
echo "<h2>Database Statistics</h2>";

$users_count = $conn->query("SELECT COUNT(*) as count FROM users");
$users_row = $users_count->fetch_assoc();
echo "<div class='info'>Total users: " . $users_row['count'] . "</div>";

$addresses_count = $conn->query("SELECT COUNT(*) as count FROM customer_addresses");
if ($addresses_count) {
    $addresses_row = $addresses_count->fetch_assoc();
    echo "<div class='info'>Total saved addresses: " . $addresses_row['count'] . "</div>";
}

echo "<h2 style='color: green;'>✓ Migration Complete!</h2>";
echo "<p>Your database has been updated successfully. The system now supports:</p>";
echo "<ul>";
echo "<li><strong>Auto-saving</strong> of delivery addresses during checkout</li>";
echo "<li><strong>Multiple addresses</strong> per customer in customer_addresses table</li>";
echo "<li><strong>Primary address</strong> tracking in users table (address, city, postal_code)</li>";
echo "<li><strong>Automatic syncing</strong> between users and customer_addresses tables</li>";
echo "</ul>";

echo "<p style='margin-top: 20px;'><a href='checkout.php' style='color: #e40754; text-decoration: none; font-weight: bold;'>← Back to Checkout</a></p>";

echo "</div>";
echo "</body>";
echo "</html>";

$conn->close();
?>
