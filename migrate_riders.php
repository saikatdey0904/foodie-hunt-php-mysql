<?php
/**
 * Riders Database Migration
 * Creates the riders table needed for the rider management system
 */

include 'db_connect.php';

// Drop table if exists (for fresh start)
$dropSql = "DROP TABLE IF EXISTS riders";
if ($conn->query($dropSql) === TRUE) {
    echo "<p style='color: green;'>Previous riders table removed.</p>";
} else {
    echo "<p style='color: orange;'>Notice: " . $conn->error . "</p>";
}

// Create riders table with all required fields
$createSql = "CREATE TABLE riders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE,
    phone VARCHAR(15) NOT NULL UNIQUE,
    address TEXT,
    bike_number VARCHAR(20) UNIQUE,
    bike_type VARCHAR(50),
    bike_model VARCHAR(100),
    bike_image VARCHAR(255),
    profile_photo VARCHAR(255),
    license_number VARCHAR(50) UNIQUE,
    license_expiry DATE,
    aadhar_number VARCHAR(12),
    status ENUM('active', 'inactive', 'on-leave') DEFAULT 'active',
    rating DECIMAL(3,2) DEFAULT 0.00,
    total_deliveries INT DEFAULT 0,
    current_location VARCHAR(255),
    latitude DECIMAL(10,8),
    longitude DECIMAL(11,8),
    is_available BOOLEAN DEFAULT 1,
    availability_status ENUM('available', 'busy', 'offline') DEFAULT 'offline',
    emergency_contact VARCHAR(15),
    bank_name VARCHAR(100),
    account_number VARCHAR(20),
    ifsc_code VARCHAR(11),
    joining_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if ($conn->query($createSql) === TRUE) {
    echo "<p style='color: green;'>✓ Riders table created successfully!</p>";
} else {
    echo "<p style='color: red;'>✗ Error creating riders table: " . $conn->error . "</p>";
}

// Create rider_deliveries table to track which orders each rider delivered
$deliveriesSql = "DROP TABLE IF EXISTS rider_deliveries; CREATE TABLE rider_deliveries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rider_id INT NOT NULL,
    order_id INT NOT NULL,
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    picked_up_at TIMESTAMP NULL,
    delivered_at TIMESTAMP NULL,
    delivery_status ENUM('assigned', 'picked_up', 'in_transit', 'delivered', 'failed') DEFAULT 'assigned',
    delivery_notes TEXT,
    customer_rating DECIMAL(3,2),
    customer_feedback TEXT,
    FOREIGN KEY (rider_id) REFERENCES riders(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

if ($conn->query($deliveriesSql) === TRUE) {
    echo "<p style='color: green;'>✓ Rider Deliveries table created successfully!</p>";
} else {
    echo "<p style='color: red;'>✗ Error creating rider deliveries table: " . $conn->error . "</p>";
}

// Add rider_id column to orders table if it doesn't exist
$checkColumnSql = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME='orders' AND COLUMN_NAME='rider_id'";
$result = $conn->query($checkColumnSql);

if ($result->num_rows == 0) {
    $addColumnSql = "ALTER TABLE orders ADD COLUMN rider_id INT, ADD FOREIGN KEY (rider_id) REFERENCES riders(id) ON DELETE SET NULL";
    if ($conn->query($addColumnSql) === TRUE) {
        echo "<p style='color: green;'>✓ Rider ID column added to orders table!</p>";
    } else {
        echo "<p style='color: orange;'>Notice: " . $conn->error . "</p>";
    }
} else {
    echo "<p style='color: blue;'>ℹ Rider ID column already exists in orders table.</p>";
}

echo "<p style='color: blue;'><strong>Migration Complete!</strong> You can now use the Rider Management system.</p>";
echo "<p><a href='riders.php' style='padding: 10px 20px; background-color: #e40754; color: white; text-decoration: none; border-radius: 5px; display: inline-block;'>Go to Riders Management</a></p>";
?>
