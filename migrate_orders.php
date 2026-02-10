<?php
include 'admin/db_connect.php';

echo "<h1>Orders table migration</h1>";
echo "<p>Starting migration... (make a DB backup first)</p>";

// Check if table exists
$checkTable = "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders'";
$res = $conn->query($checkTable);
if (!$res || $res->num_rows === 0) {
    echo "<p style='color: red;'>Orders table not found in the current database.</p>";
    exit;
}

// Check for index named 'order_id'
$checkIndex = "SELECT INDEX_NAME FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND INDEX_NAME = 'order_id'";
$idxRes = $conn->query($checkIndex);

if ($idxRes && $idxRes->num_rows > 0) {
    echo "<p>Found index <strong>order_id</strong>. Dropping index...</p>";
    if ($conn->query("ALTER TABLE `orders` DROP INDEX `order_id`")) {
        echo "<p style='color:green;'>Dropped index `order_id`.</p>";
    } else {
        echo "<p style='color:red;'>Failed to drop index: " . htmlspecialchars($conn->error) . "</p>";
        exit;
    }
} else {
    echo "<p>No index named <strong>order_id</strong> found. Skipping drop.</p>";
}

// Check if column exists
$checkCol = "SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'order_id'";
$colRes = $conn->query($checkCol);

if ($colRes && $colRes->num_rows > 0) {
    $col = $colRes->fetch_assoc();
    echo "<p>Column <strong>order_id</strong> exists (type: " . htmlspecialchars($col['COLUMN_TYPE']) . "). Altering to allow NULL...</p>";
    if ($conn->query("ALTER TABLE `orders` MODIFY `order_id` VARCHAR(255) NULL DEFAULT NULL")) {
        echo "<p style='color:green;'>Altered `order_id` to VARCHAR(255) NULL DEFAULT NULL.</p>";
    } else {
        echo "<p style='color:red;'>Failed to alter column: " . htmlspecialchars($conn->error) . "</p>";
        exit;
    }
} else {
    echo "<p>Column <strong>order_id</strong> not found. No column changes applied.</p>";
}

echo "<p style='color:green;'>Migration completed. Try placing the order again.</p>";

$conn->close();

?>
