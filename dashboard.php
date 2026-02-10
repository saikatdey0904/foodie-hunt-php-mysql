<?php
    session_start();
    if (!isset($_SESSION['admin_id'])) {
        header("Location: login.php");
        exit();
    }

    include 'db_connect.php';


    
/* =========================================
   🔄 AUTO DELIVERY STATUS (1 HOUR SYSTEM)
   ========================================= */
$autoStatusSql = "
UPDATE orders
SET delivery_status = CASE
    WHEN TIMESTAMPDIFF(MINUTE, order_time, NOW()) < 10 THEN 'Order Placed'
    WHEN TIMESTAMPDIFF(MINUTE, order_time, NOW()) < 25 THEN 'Preparing Food'
    WHEN TIMESTAMPDIFF(MINUTE, order_time, NOW()) < 40 THEN 'Picked Up'
    WHEN TIMESTAMPDIFF(MINUTE, order_time, NOW()) < 60 THEN 'Out for Delivery'
    ELSE 'Delivered'
END
WHERE delivery_status != 'Delivered'
";
$conn->query($autoStatusSql);

/* =========================================
   DASHBOARD COUNTS
   ========================================= */


    // Get count of menu items
    $menu_sql = "SELECT COUNT(*) as menu_count FROM menu_items";
    $menu_result = $conn->query($menu_sql);
    $menu_count = $menu_result->fetch_assoc()['menu_count'];

    // Get count of gallery images
    $gallery_count = 0;
    try {
        $gallery_sql = "SELECT COUNT(*) as gallery_count FROM gallery_images";
        $gallery_result = $conn->query($gallery_sql);
        $gallery_count = $gallery_result->fetch_assoc()['gallery_count'];
    } catch (mysqli_sql_exception $e) {
        $gallery_count = 0;
    }

    // Get count of contact messages
    $message_sql = "SELECT COUNT(*) as message_count FROM contact_messages";
    $message_result = $conn->query($message_sql);
    $message_count = $message_result->fetch_assoc()['message_count'];

    // Get recent orders - Modified query to include customer_name
    $orders_sql = "SELECT o.*, c.full_name AS customer_name FROM orders o LEFT JOIN customers c ON o.customer_id = c.id ORDER BY o.id DESC LIMIT 5";
    $orders_result = $conn->query($orders_sql);

    // Get count of new/pending orders
    $new_orders_sql = "SELECT COUNT(*) as new_orders_count FROM orders WHERE delivery_status = 'Order Placed' OR status = 'pending'";
    $new_orders_result = $conn->query($new_orders_sql);
    $new_orders_count = ($new_orders_result && $new_orders_result->num_rows > 0) ? $new_orders_result->fetch_assoc()['new_orders_count'] : 0;

    // Get all recent orders
    $all_orders_sql = "SELECT o.id, o.order_code, o.order_id, o.status, o.delivery_status, o.total_amount, o.created_at, c.full_name AS customer_name FROM orders o LEFT JOIN customers c ON o.customer_id = c.id ORDER BY o.created_at DESC";
    $all_orders_result = $conn->query($all_orders_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Foodie Hunt Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/admin-ui.css">
</head>
<body>
    <div class="admin-container">
        <nav class="admin-sidebar">
            <div class="admin-logo">
                <img src="../uploads/IMG_20250425_112659.png-removebg-preview.png" alt="Foodie Hunt Logo" style="width: 150px; height: auto; margin-bottom: 10px;">
                <h2>Foodie Hunt Admin</h2>
            </div>
            <ul class="admin-menu">
                <li><a href="dashboard.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'class="active"' : ''; ?>><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="all_orders.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'all_orders.php') ? 'class="active"' : ''; ?>><i class="fas fa-shopping-bag"></i> All Orders <?php if ($new_orders_count > 0): ?><span class="order-badge"><?php echo $new_orders_count; ?></span><?php endif; ?></a></li>
                <li><a href="riders.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'riders.php') ? 'class="active"' : ''; ?>><i class="fas fa-motorcycle"></i> Our Riders</a></li>
                <li><a href="hero-editor.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'hero-editor.php') ? 'class="active"' : ''; ?>><i class="fas fa-image"></i> Hero Editor</a></li>
                <li><a href="menu-editor.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'menu-editor.php') ? 'class="active"' : ''; ?>><i class="fas fa-utensils"></i> Menu Editor</a></li>
                <li><a href="gallery-editor.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'gallery-editor.php') ? 'class="active"' : ''; ?>><i class="fas fa-images"></i> Gallery Editor</a></li>
            </ul>
        </nav>

        <main class="admin-content">
            <?php $page_title = 'Dashboard'; include 'admin-navbar.php'; ?>

            <div class="dashboard-stats">
                <div class="stat-card">
                    <i class="fas fa-utensils"></i>
                    <a href="menu-editor.php" style="text-decoration: none;"><h3>Menu Items</h3></a>
                    <p><?php echo $menu_count; ?> Items</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-images"></i>
                    <a href="gallery-editor.php" style="text-decoration: none;"><h3>Gallery Images</h3></a>
                    <p><?php echo $gallery_count; ?> Images</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-envelope"></i>
                    <h3>Messages</h3>
                    <p><?php echo $message_count; ?> Messages</p>
                </div>
                <div class="stat-card">
                    <i class="fas fa-receipt"></i>
                    <h3>Total Orders</h3>
                    <?php
                    $order_count_sql = "SELECT COUNT(*) as order_count FROM orders";
                    $order_count_result = $conn->query($order_count_sql);
                    if ($order_count_result && $order_count_result->num_rows > 0) {
                        $order_count = $order_count_result->fetch_assoc()['order_count'];
                        echo '<p>' . $order_count . ' Orders</p>';
                    } else {
                        echo '<p>0 Orders</p>';
                    }
                    ?>
                </div>
            </div>

            <div class="quick-actions">
                <h2>Quick Actions</h2>
                <div class="action-grid">
                    <a href="hero-editor.php" class="action-card">
                        <i class="fas fa-edit"></i>
                        <span>Edit Hero Section</span>
                    </a>
                    <a href="menu-editor.php" class="action-card">
                        <i class="fas fa-plus"></i>
                        <span>Add Menu Item</span>
                    </a>
                    <a href="gallery-editor.php" class="action-card">
                        <i class="fas fa-upload"></i>
                        <span>Upload Gallery Image</span>
                    </a>
                    <a href="deliverx_sync_logs.php" class="action-card">
                        <i class="fas fa-truck"></i>
                        <span>DeliverX Sync Logs</span>
                    </a>
                    <a href="bulk_status_ui.php" class="action-card">
                        <i class="fas fa-tasks"></i>
                        <span>Bulk Status Update</span>
                    </a>
                </div>
            </div>

<div class="recent-orders-section">
    <h2>Recent Orders</h2>
    <div class="recent-orders">
        <?php
        $orders_sql = "SELECT o.id, o.order_code, o.*, c.full_name AS customer_name, c.address AS customer_address 
                       FROM orders o 
                       LEFT JOIN customers c ON o.customer_id = c.id 
                       ORDER BY o.id DESC LIMIT 5";
        $orders_result = $conn->query($orders_sql);

        ?> 
        <?php if ($orders_result && $orders_result->num_rows > 0): ?>
            <table class="orders-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Image</th>
                        <th>Items</th>
                        <th>Customer</th>
                        <th>Address</th>
                        <th>Payment</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($orders_result && $orders_result->num_rows > 0) { ?>
                    <?php while ($order = $orders_result->fetch_assoc()) { 
                        $order_id = $order['id'];

                        // Fetch order items
                        $items_sql = "SELECT oi.*, mi.name, mi.image, mi.price 
                                      FROM order_items oi 
                                      JOIN menu_items mi ON oi.menu_item_id = mi.id 
                                      WHERE oi.order_id = $order_id";
                        $items_result = $conn->query($items_sql);

                        $items = [];
                        $item_images = [];
                        $order_total = 0;

                        while ($item = $items_result->fetch_assoc()) {
                            $items[] = $item['name'];
                            $item_images[] = $item['image'];
                            $order_total += $item['price'] * $item['quantity'];
                        }
                    ?>
                    <tr id="order-row-<?php echo $order['id']; ?>">
                        <td><?php echo htmlspecialchars($order['order_code'] ?? getOrderCode($order['id'])); ?></td>
                        <td>
                            <?php foreach ($item_images as $img) { ?>
                                <img src="../uploads/<?php echo htmlspecialchars($img); ?>" alt="Item" style="height:40px; margin-right:5px; border-radius:5px;">
                            <?php } ?>
                        </td>
                        <td><?php echo htmlspecialchars(implode(', ', $items)); ?></td>
                        <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                        <td><?php echo htmlspecialchars($order['customer_address']); ?></td>
                        <td>
                            <?php
                                $mode = strtolower($order['payment_method']);
                                echo ($mode === 'cod' || $mode === 'cash on delivery') ? 'Cash on Delivery' : 'Online Payment';
                            ?>
                        </td>
                        <td>₹<?php echo number_format($order_total, 2); ?></td>
                        <td><?php echo isset($order['created_at']) ? date('M d, Y', strtotime($order['created_at'])) : 'N/A'; ?></td>
                        <td>
                            <button class="approve-btn" onclick="approveOrder(<?php echo $order['id']; ?>)">
                                <i class="fas fa-check"></i> Approve
                            </button>
                            <button class="delete-btn" onclick="deleteOrder(<?php echo $order['id']; ?>)">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </td>
                    </tr>
                    <?php } ?>
                <?php } else { ?>
                    <tr><td colspan="9">No recent orders found.</td></tr>
                <?php } ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

            <div class="recent-messages">
                <h2>Recent Messages</h2>
                <div id="message-alert" style="display:none; margin-bottom:10px; padding:10px; background:#d4edda; color:#155724; border:1px solid #c3e6cb; border-radius:5px;"></div>
                <div class="message-list">
                    <?php
                    $recent_messages_sql = "SELECT * FROM contact_messages ORDER BY id DESC LIMIT 5";
                    $recent_messages_result = $conn->query($recent_messages_sql);

                    if ($recent_messages_result->num_rows > 0) {
                        while($message = $recent_messages_result->fetch_assoc()) {
                            echo '<div class="message-card" id="message-' . $message['id'] . '">';
                            echo '<div class="message-header">';
                            echo '<div class="message-user-info">';
                            echo '<h4>' . htmlspecialchars($message['name']) . '</h4>';
                            echo '</div>';
                            echo '</div>';
                            echo '<p class="message-subject">' . htmlspecialchars($message['subject']) . '</p>';
                            echo '<p class="message-preview">' . htmlspecialchars(substr($message['message'], 0, 100)) . '...</p>';
                            echo '<div class="message-footer">';
                            echo '<span class="message-email">' . htmlspecialchars($message['email']) . '</span>';
                            echo '<button class="delete-btn" onclick="deleteMessage(' . $message['id'] . ')"><i class="fas fa-trash"></i> Delete</button>';
                            echo '</div>';
                            echo '</div>';
                        }
                    } else {
                        echo '<p>No messages yet.</p>';
                    }
                    ?>
                </div>
            </div>
        </main>
    </div>

    <script>
        function showMessageAlert(message) {
            const alertDiv = document.getElementById('message-alert');
            if (alertDiv) {
                alertDiv.textContent = message;
                alertDiv.style.display = 'block';
                setTimeout(() => { alertDiv.style.display = 'none'; }, 3000);
            }
        }

        function deleteMessage(messageId) {
            if (!confirm('Are you sure you want to delete this message?')) return;

            fetch('delete_message.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'message_id=' + messageId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const messageCard = document.getElementById('message-' + messageId);
                    if (messageCard) {
                        messageCard.style.animation = 'slideUp 0.3s ease forwards';
                        setTimeout(() => messageCard.remove(), 300);
                    }
                    showMessageAlert('Message deleted successfully!');
                } else {
                    showMessageAlert('Error deleting message: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showMessageAlert('Error deleting message');
            });
        }

        function showOrderAlert(message) {
            let alertDiv = document.getElementById('order-alert');
            if (!alertDiv) {
                alertDiv = document.createElement('div');
                alertDiv.id = 'order-alert';
                alertDiv.style.cssText = 'display:none; margin-bottom:10px; padding:10px; background:#d4edda; color:#155724; border:1px solid #c3e6cb; border-radius:5px;';
                document.querySelector('.recent-orders-section').prepend(alertDiv);
            }
            alertDiv.textContent = message;
            alertDiv.style.display = 'block';
            setTimeout(() => { alertDiv.style.display = 'none'; }, 3000);
        }

        function deleteOrder(orderId) {
            if (confirm('Are you sure you want to delete this order?')) {
                fetch('delete_order.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'order_id=' + orderId
                })
                .then(response => {
                    if (!response.ok) throw new Error('Network response was not ok');
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        const orderRow = document.getElementById('order-row-' + orderId);
                        if (orderRow) {
                            orderRow.remove();
                            showOrderAlert('Order deleted successfully!');
                        } else {
                            location.reload();
                        }
                    } else {
                        throw new Error(data.message || 'Failed to delete order');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showOrderAlert('Failed to delete order: ' + error.message);
                });
            }
        }

        function approveOrder(orderId) {
            fetch('send_order_message.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'order_id=' + orderId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showOrderAlert('Order #' + orderId + ' approved! ' + data.message);
                } else {
                    showOrderAlert('Order approved, but: ' + data.message);
                }
            })
            .catch(() => {
                showOrderAlert('Order approved, but failed to notify customer.');
            });
        }

        // Orders Modal Functions removed - functionality moved to all_orders.php

    </script>


</body>
</html>