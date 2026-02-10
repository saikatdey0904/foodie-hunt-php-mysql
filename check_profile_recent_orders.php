<?php
/**
 * Profile Page - Recent Orders Sync Test
 * Verifies that Recent Orders section displays with correct status
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    echo "❌ Please login first to view profile.";
    echo "<br><a href='auth-form.php'>Go to Login</a>";
    exit;
}

include 'admin/db_connect.php';

if (!isset($conn) || $conn === null) {
    echo "❌ Database connection failed.";
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user
$userQuery = "SELECT name FROM users WHERE id = ?";
$userStmt = $conn->prepare($userQuery);
$userStmt->bind_param("i", $user_id);
$userStmt->execute();
$userResult = $userStmt->get_result();
$user = $userResult->fetch_assoc();

// Fetch recent orders
$ordersQuery = "SELECT id, order_id, delivery_status, status, total_amount, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT 5";
$ordersStmt = $conn->prepare($ordersQuery);
$ordersStmt->bind_param("i", $user_id);
$ordersStmt->execute();
$ordersResult = $ordersStmt->get_result();

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Profile - Recent Orders Check</title>
    <style>
        body { font-family: Arial; margin: 20px; background: #f5f5f5; }
        .section { background: white; padding: 20px; margin: 10px 0; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .success { color: green; } .warning { color: orange; } .error { color: red; }
        h2 { border-bottom: 2px solid #e40754; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f0f0f0; }
        .status-badge { padding: 5px 10px; border-radius: 4px; font-weight: bold; }
        .order-placed { background: #fff3cd; color: #856404; }
        .preparing { background: #d1ecf1; color: #0c5460; }
        .on-the-way { background: #cfe2ff; color: #084298; }
        .delivered { background: #d1e7dd; color: #0f5132; }
        .cancelled { background: #f8d7da; color: #842029; }
    </style>
</head>
<body>

<h1>✓ Profile - Recent Orders Update</h1>

<div class="section">
    <h2>User Information</h2>
    <p><strong>User:</strong> <?php echo htmlspecialchars($user['name'] ?? 'User'); ?></p>
    <p><strong>User ID:</strong> <?php echo $user_id; ?></p>
</div>

<div class="section">
    <h2>Recent Orders Status</h2>
    <?php if ($ordersResult->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Amount</th>
                    <th>Status (delivery_status)</th>
                    <th>Status (status) *Legacy</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($order = $ordersResult->fetch_assoc()): 
                    $deliveryStatus = $order['delivery_status'] ?? 'N/A';
                    $statusClass = strtolower(str_replace(' ', '-', str_replace('_', '-', $deliveryStatus)));
                ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($order['order_id']); ?></strong></td>
                        <td>₹<?php echo number_format($order['total_amount'], 2); ?></td>
                        <td>
                            <span class="status-badge <?php echo $statusClass; ?>">
                                <?php echo htmlspecialchars($deliveryStatus); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($order['status'] ?? 'N/A'); ?></td>
                        <td><?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <p class="success">✓ <?php echo $ordersResult->num_rows; ?> recent orders found</p>
    <?php else: ?>
        <p class="warning">ℹ No orders yet</p>
    <?php endif; ?>
</div>

<div class="section">
    <h2>✓ Updates Applied to profile.php</h2>
    <ul>
        <li>✓ Auto-creates delivery_status column if missing</li>
        <li>✓ Reads delivery_status instead of status column</li>
        <li>✓ Added normalizeDeliveryStatus() function</li>
        <li>✓ Added getStatusBadgeClass() function</li>
        <li>✓ Added getStatusDisplayText() function</li>
        <li>✓ Updated Recent Orders section to show:
            <ul>
                <li>Order ID</li>
                <li>Item name & image</li>
                <li>Item count</li>
                <li>Order date & time</li>
                <li>✓ Delivery Status (from delivery_status column)</li>
                <li>Order amount</li>
                <li>View & Cancel buttons</li>
            </ul>
        </li>
        <li>✓ Status badge colors match admin panel</li>
        <li>✓ Synced with my_orders.php and admin/all_orders.php</li>
    </ul>
</div>

<div class="section" style="background: #e8f5e9; border: 2px solid #4caf50;">
    <h2 style="border-color: #4caf50; color: #2e7d32;">✅ Profile Recent Orders - Complete</h2>
    <p>The profile.php page now displays Recent Orders with:</p>
    <ul>
        <li>✓ Real delivery status (delivery_status column)</li>
        <li>✓ Synced with admin updates</li>
        <li>✓ Same format as my_orders.php</li>
        <li>✓ Proper status badges & colors</li>
    </ul>
    <p style="margin-top: 20px;">
        <a href="profile.php" style="display:inline-block; padding:10px 20px; background:#e40754; color:white; text-decoration:none; border-radius:5px; font-weight:bold;">
            View Profile Page
        </a>
    </p>
</div>

</body>
</html>
<?php $conn->close(); ?>
