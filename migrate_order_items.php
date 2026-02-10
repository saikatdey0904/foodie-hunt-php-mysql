<?php
/**
 * Migration: create order_items table if it doesn't exist
 * Run this by visiting http://localhost/VS%20CODE%20AI/Foodie_Hunt/migrate_order_items.php
 */
include 'admin/db_connect.php';

echo "<h1>Create order_items table</h1>";

$createSql = "CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `order_id` INT NOT NULL,
  `menu_item_id` INT NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX (`order_id`),
  INDEX (`menu_item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if ($conn->query($createSql) === TRUE) {
    echo "<p style='color:green;'>✓ order_items table created or already exists.</p>";
} else {
    echo "<p style='color:red;'>✗ Failed to create table: " . htmlspecialchars($conn->error) . "</p>";
}

echo "<p>Verify by checking your database or placing an order.</p>";

$conn->close();

?>
