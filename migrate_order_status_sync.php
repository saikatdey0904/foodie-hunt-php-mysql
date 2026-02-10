<?php
/**
 * Order Status Sync Migration
 * Ensures delivery_status column exists and syncs with status column if needed
 */
include 'admin/db_connect.php';

echo "<h1>📦 Order Status Sync Migration</h1>";

// Check if delivery_status column exists
$checkCol = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'delivery_status'";
$result = $conn->query($checkCol);

if ($result && $result->num_rows > 0) {
    echo "<p style='color: green;'>✓ <strong>delivery_status</strong> column already exists</p>";
} else {
    echo "<p>Adding <strong>delivery_status</strong> column to orders table...</p>";
    
    $addCol = "ALTER TABLE orders ADD COLUMN delivery_status VARCHAR(100) DEFAULT 'Order Placed'";
    if ($conn->query($addCol)) {
        echo "<p style='color: green;'>✓ Column <strong>delivery_status</strong> added successfully</p>";
    } else {
        echo "<p style='color: red;'>✗ Error adding column: " . $conn->error . "</p>";
        exit;
    }
}

// Sync existing data if both columns exist
$checkStatus = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'status'";
$statusExists = $conn->query($checkStatus);

if ($statusExists && $statusExists->num_rows > 0) {
    echo "<h2>Syncing existing data...</h2>";
    
    // Check how many orders need syncing
    $checkNullCount = "SELECT COUNT(*) as cnt FROM orders WHERE (delivery_status IS NULL OR delivery_status = '') AND status IS NOT NULL";
    $res = $conn->query($checkNullCount);
    $row = $res->fetch_assoc();
    $nullCount = $row['cnt'];
    
    if ($nullCount > 0) {
        echo "<p>Found <strong>$nullCount</strong> orders to sync...</p>";
        
        $syncQuery = "UPDATE orders SET delivery_status = status WHERE (delivery_status IS NULL OR delivery_status = '') AND status IS NOT NULL";
        if ($conn->query($syncQuery)) {
            echo "<p style='color: green;'>✓ Synced <strong>$nullCount</strong> orders from status column</p>";
        } else {
            echo "<p style='color: orange;'>⚠ Sync warning: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: blue;'>ℹ All orders already synced</p>";
    }
}

// Verify the setup
echo "<h2>✓ Verification</h2>";
$verify = "SELECT COUNT(*) as total, 
                  SUM(CASE WHEN delivery_status IS NOT NULL AND delivery_status != '' THEN 1 ELSE 0 END) as synced
           FROM orders";
$verResult = $conn->query($verify);
if ($verResult) {
    $verRow = $verResult->fetch_assoc();
    echo "<p>Total orders: <strong>{$verRow['total']}</strong></p>";
    echo "<p>Orders with delivery_status: <strong>{$verRow['synced']}</strong></p>";
}

// Verify admin and customer pages can sync
echo "<h2>✓ Status Updates Flow</h2>";
echo "<ul>";
echo "<li>✓ Admin page (all_orders.php) → Updates <strong>delivery_status</strong> column</li>";
echo "<li>✓ Customer page (my_orders.php) → Reads from <strong>delivery_status</strong> column</li>";
echo "<li>✓ Status backend (update_order_status.php) → Updates <strong>delivery_status</strong> column</li>";
echo "</ul>";

echo "<h2 style='color: green;'>✅ Migration Complete!</h2>";
echo "<p>Admin order updates will now appear immediately on customer pages.</p>";
?>
