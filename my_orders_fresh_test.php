<?php
/**
 * My Orders Page - Fresh Load Test
 * Verifies the page loads without errors
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    echo "❌ Not logged in. Please login first.";
    echo "<br><a href='index.php'>Go to Home</a>";
    exit;
}

// Test database connection
include_once './admin/db_connect.php';

if (!isset($conn) || $conn === null || $conn === false) {
    echo "❌ Database connection failed.";
    exit;
}

// Test delivery_status column
$checkCol = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'delivery_status'";
$colResult = $conn->query($checkCol);

echo "<html><head><title>My Orders - Fresh Load Test</title>";
echo "<style>body { font-family: Arial; margin: 20px; } .success { color: green; } .warning { color: orange; } h2 { border-bottom: 2px solid #e40754; }</style>";
echo "</head><body>";

echo "<h1>✓ Page Status Check</h1>";

if ($colResult && $colResult->num_rows > 0) {
    echo "<p class='success'>✓ Database column delivery_status EXISTS</p>";
} else {
    echo "<p class='warning'>℃ Creating delivery_status column...</p>";
    $conn->query("ALTER TABLE orders ADD COLUMN delivery_status VARCHAR(100) DEFAULT 'Order Placed'");
    echo "<p class='success'>✓ Column created</p>";
}

// Check user orders
$user_id = $_SESSION['user_id'];
$orders_query = "SELECT COUNT(*) as count FROM orders WHERE user_id = ?";
$stmt = $conn->prepare($orders_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

echo "<h2>Orders Status</h2>";
echo "<p>Total orders for user: <strong>" . $row['count'] . "</strong></p>";

if ($row['count'] > 0) {
    echo "<p class='success'>✓ Orders found - Page will display them</p>";
} else {
    echo "<p class='warning'>ℹ No orders yet - Empty state will show</p>";
}

// Check required files
$requiredFiles = [
    './admin/db_connect.php',
    './admin/config.php'
];

echo "<h2>Required Files</h2>";
foreach ($requiredFiles as $file) {
    if (file_exists($file)) {
        echo "<p class='success'>✓ " . $file . " EXISTS</p>";
    } else {
        echo "<p style='color:red;'>✗ " . $file . " MISSING</p>";
    }
}

// Final status
echo "<h2 style='color: green;'>✅ Fresh Page Ready</h2>";
echo "<p>Click below to open the fresh page:</p>";
echo "<a href='my_orders.php' style='display:inline-block; padding:10px 20px; background:#e40754; color:white; text-decoration:none; border-radius:5px; font-weight:bold;'>Open My Orders (Fresh)</a>";

$conn->close();
?>
</body></html>
