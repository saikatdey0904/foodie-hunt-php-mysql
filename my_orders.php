<?php
session_start();
date_default_timezone_set('Asia/Kolkata'); // Set timezone to Kolkata (IST)

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// Database connection
include_once './admin/db_connect.php';
include_once './admin/config.php';

// Check if database connection exists
if (!isset($conn) || $conn === null || $conn === false) {
    die("Database connection failed. Please contact administrator.");
}

// Ensure delivery_status column exists (synced with admin panel)
$checkCol = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'delivery_status'";
$colResult = $conn->query($checkCol);
if (!$colResult || $colResult->num_rows === 0) {
    // Column doesn't exist, create it
    $conn->query("ALTER TABLE orders ADD COLUMN delivery_status VARCHAR(100) DEFAULT 'Order Placed'");
    // Sync existing data from status column if it exists
    $conn->query("UPDATE orders SET delivery_status = status WHERE status IS NOT NULL AND delivery_status IS NULL");
}

// Ensure rider_id column exists for tracking
$checkRiderCol = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'rider_id'";
$riderColResult = $conn->query($checkRiderCol);
if (!$riderColResult || $riderColResult->num_rows === 0) {
    // Add rider_id column if it doesn't exist
    $conn->query("ALTER TABLE orders ADD COLUMN rider_id INT NULL DEFAULT NULL AFTER user_id");
}

// Ensure rider_deliveries table exists
$checkDeliveriesTable = "SHOW TABLES LIKE 'rider_deliveries'";
$deliveriesResult = $conn->query($checkDeliveriesTable);
if (!$deliveriesResult || $deliveriesResult->num_rows === 0) {
    $conn->query("CREATE TABLE IF NOT EXISTS rider_deliveries (
        id INT AUTO_INCREMENT PRIMARY KEY,
        rider_id INT NOT NULL,
        order_id INT NOT NULL,
        assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        picked_up_at TIMESTAMP NULL,
        delivered_at TIMESTAMP NULL,
        delivery_status VARCHAR(50) DEFAULT 'assigned',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (rider_id) REFERENCES riders(id) ON DELETE CASCADE,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
        KEY idx_rider_id (rider_id),
        KEY idx_order_id (order_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

// Initialize rating system tables and columns if they don't exist
$checkRatingsTable = "SHOW TABLES LIKE 'order_ratings'";
$ratingsResult = $conn->query($checkRatingsTable);
if (!$ratingsResult || $ratingsResult->num_rows === 0) {
    // Create ratings table
    $conn->query("CREATE TABLE IF NOT EXISTS order_ratings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        menu_item_id INT NOT NULL,
        user_id INT NOT NULL,
        rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
        review TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
        FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE CASCADE,
        UNIQUE KEY unique_item_rating (order_id, menu_item_id, user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

// Check and add average_rating column to menu_items
$checkAvgCol = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'menu_items' AND COLUMN_NAME = 'average_rating'";
$avgResult = $conn->query($checkAvgCol);
if (!$avgResult || $avgResult->num_rows === 0) {
    $conn->query("ALTER TABLE menu_items ADD COLUMN average_rating DECIMAL(3,2) DEFAULT 0.00");
}

// Check and add rating_count column to menu_items
$checkCountCol = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'menu_items' AND COLUMN_NAME = 'rating_count'";
$countResult = $conn->query($checkCountCol);
if (!$countResult || $countResult->num_rows === 0) {
    $conn->query("ALTER TABLE menu_items ADD COLUMN rating_count INT DEFAULT 0");
}

// Initialize order-level ratings table
$checkOrderRatingsTable = "SHOW TABLES LIKE 'order_delivery_ratings'";
$orderRatingsResult = $conn->query($checkOrderRatingsTable);
if (!$orderRatingsResult || $orderRatingsResult->num_rows === 0) {
    // Create order-level ratings table (one rating per order, not per item)
    $conn->query("CREATE TABLE IF NOT EXISTS order_delivery_ratings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        user_id INT NOT NULL,
        rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
        feedback TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
        UNIQUE KEY unique_order_rating (order_id, user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

$user_id = $_SESSION['user_id'];

// Fetch only orders for the logged-in user with error handling
// This ensures each user sees only their own orders
// Orders are sorted by most recent first (created_at DESC)
// created_at timestamp is set to Asia/Kolkata timezone when order is created
$orders_query = "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC";
$stmt = $conn->prepare($orders_query);

if ($stmt === false) {
    die("Prepare failed: " . $conn->error);
}

// Bind the user_id parameter
$stmt->bind_param("i", $user_id);

if (!$stmt->execute()) {
    die("Execute failed: " . $stmt->error);
}

$orders_result = $stmt->get_result();

// Fetch user details with error handling
$user_query = "SELECT * FROM users WHERE id = ?";
$user_stmt = $conn->prepare($user_query);

if ($user_stmt === false) {
    die("Prepare failed: " . $conn->error);
}

$user_stmt->bind_param("i", $user_id);

if (!$user_stmt->execute()) {
    die("Execute failed: " . $user_stmt->error);
}

$user_result = $user_stmt->get_result();
$user_data = $user_result->fetch_assoc();

// Set default user data if not found
if (!$user_data) {
    $user_data = ['name' => 'User', 'email' => 'user@example.com'];
}

// Function to normalize status values
function normalizeStatus($status) {
    $status = strtolower(trim($status ?? ''));
    
    // Map common status variations to standard values (matches admin panel)
    $statusMap = [
        // Admin panel statuses (from all_orders.php)
        'order placed' => 'pending',
        'order_placed' => 'pending',
        'preparing food' => 'preparing',
        'preparing_food' => 'preparing',
        'picked up' => 'on_the_way',
        'picked_up' => 'on_the_way',
        'out for delivery' => 'on_the_way',
        'out_for_delivery' => 'on_the_way',
        // Customer variations
        'placed' => 'pending',
        'confirmed' => 'confirmed',
        'preparing' => 'preparing',
        'on_the_way' => 'on_the_way',
        'ontheway' => 'on_the_way',
        'delivery' => 'on_the_way',
        'delivered' => 'delivered',
        'cancelled' => 'cancelled',
        'cancel' => 'cancelled'
    ];
    
    return $statusMap[$status] ?? 'pending';
}

// Function to get order status badge color
function getStatusBadge($status) {
    $status = normalizeStatus($status);
    $badges = [
        'pending' => 'warning',
        'confirmed' => 'info',
        'preparing' => 'primary',
        'on_the_way' => 'secondary',
        'delivered' => 'success',
        'cancelled' => 'danger'
    ];
    return $badges[$status] ?? 'secondary';
}

// Function to get order status progress
function getStatusProgress($status) {
    $status = normalizeStatus($status);
    $progress = [
        'pending' => 25,
        'confirmed' => 40,
        'preparing' => 60,
        'on_the_way' => 80,
        'delivered' => 100,
        'cancelled' => 0
    ];
    return $progress[$status] ?? 0;
}

// Function to get status display name
function getStatusDisplay($status) {
    $status = normalizeStatus($status);
    $display = [
        'pending' => 'Order Placed',
        'confirmed' => 'Confirmed',
        'preparing' => 'Preparing',
        'on_the_way' => 'On The Way',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled'
    ];
    return $display[$status] ?? 'Processing';
}

// Function to calculate estimated delivery time
function getEstimatedDeliveryTime($order_date, $status) {
    $status = normalizeStatus($status);
    $order_time = new DateTime($order_date);
    $current_time = new DateTime();
    
    // Base delivery time is 50-60 minutes
    $delivery_minutes = 50 + rand(0, 10);
    
    // Adjust based on status
    $status_adjustments = [
        'pending' => 0,
        'confirmed' => -5,
        'preparing' => -10,
        'on_the_way' => -20,
        'delivered' => 0,
        'cancelled' => 0
    ];
    
    $delivery_minutes += $status_adjustments[$status] ?? 0;
    
    $estimated_time = clone $order_time;
    $estimated_time->add(new DateInterval('PT' . max(0, $delivery_minutes) . 'M'));
    
    $diff = $estimated_time->diff($current_time);
    
    if ($diff->invert == 0) {
        return ['time' => 'Delivered', 'minutes' => 0];
    }
    
    return ['time' => $diff->format('%H:%i'), 'minutes' => $diff->days * 1440 + $diff->h * 60 + $diff->i];
}

// Random rider names for demo
$rider_names = ['Raj', 'Arjun', 'Vikram', 'Rohit', 'Amit', 'Simran', 'Priya', 'Neha', 'Disha'];
$rider_initials = ['R', 'A', 'V', 'Ro', 'Am', 'S', 'P', 'N', 'D'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - Foodie Hunt | Food Delivery</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="navbar-style.css">
    <link rel="stylesheet" href="my_orders.css">
</head>
<body>
    <!-- Navbar -->
    <?php include 'navbar.php'; ?>

    <div class="main-container">
        <!-- Header Section -->
        <div class="orders-header">
            <div class="header-title">
                <a href="index.php" class="back-btn" style="display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; margin-bottom: 12px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; text-decoration: none; border-radius: 6px; font-weight: 600; font-size: 14px; transition: all 0.3s ease;">
                    <i class="fas fa-arrow-left"></i> Back to Menu
                </a>
                <h1><i class="fas fa-shopping-bag"></i> My Orders</h1>
                <p class="header-subtitle">Track your delicious food delivery in real-time</p>
            </div>
            <div class="user-info" style="cursor: pointer; transition: all 0.3s ease;" onclick="window.location.href='profile.php'" onmouseover="this.style.background='rgba(255, 255, 255, 0.25)'; this.style.transform='scale(1.02)'" onmouseout="this.style.background='rgba(255, 255, 255, 0.15)'; this.style.transform='scale(1)'">
                <div class="user-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div>
                    <div class="user-name"><?php echo htmlspecialchars($user_data['name'] ?? 'User'); ?></div>
                    <div class="user-email"><?php echo htmlspecialchars($user_data['email'] ?? ''); ?></div>
                </div>
            </div>
        </div>

        <!-- Filter Tabs Section -->
        <div class="filter-section">
            <div class="filter-label">Filter by Status</div>
            <div class="filter-tabs">
                <button class="filter-btn active" data-filter="all"><i class="fas fa-list"></i> All Orders</button>
                <button class="filter-btn" data-filter="pending"><i class="fas fa-clock"></i> Pending</button>
                <button class="filter-btn" data-filter="confirmed"><i class="fas fa-check-circle"></i> Confirmed</button>
                <button class="filter-btn" data-filter="preparing"><i class="fas fa-fire"></i> Preparing</button>
                <button class="filter-btn" data-filter="on_the_way"><i class="fas fa-bicycle"></i> On the Way</button>
                <button class="filter-btn" data-filter="delivered"><i class="fas fa-home"></i> Delivered</button>
                <button class="filter-btn" data-filter="cancelled"><i class="fas fa-ban"></i> Cancelled</button>
            </div>
        </div>

        <!-- Orders Container -->
        <div class="orders-container">
            <?php
            if ($orders_result->num_rows == 0) {
                echo '
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-inbox"></i>
                    </div>
                    <h2>No Orders Yet</h2>
                    <p>You haven\'t placed any orders yet. Start exploring and place your first order!</p>
                    <a href="index.php" class="btn btn-primary" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none;">
                        <i class="fas fa-utensils"></i> Order Now
                    </a>
                </div>
                ';
            } else {
                while ($order = $orders_result->fetch_assoc()) {
                    $order_id = $order['order_id'];
                    // Use delivery_status to match admin page updates
                    $status = normalizeStatus($order['delivery_status'] ?? $order['status'] ?? 'pending');
                    $status_badge = getStatusBadge($status);
                    $status_display = getStatusDisplay($status);
                    $progress = getStatusProgress($status);
                    
                    // Get estimated delivery time
                    $delivery_time = getEstimatedDeliveryTime($order['created_at'], $status);
                    
                    // Random rider assignment
                    $rider_index = (int)$order_id % count($rider_names);
                    $rider_name = $rider_names[$rider_index];
                    $rider_initial = $rider_initials[$rider_index];
                    
                    // Fetch order items (with menu item details) and compute totals
                    $items_query = "SELECT oi.*, mi.name, mi.image, 
                                   COALESCE(mi.price, oi.price) as price 
                                   FROM order_items oi 
                                   LEFT JOIN menu_items mi ON oi.menu_item_id = mi.id 
                                   WHERE oi.order_id = ?";
                    $items_stmt = $conn->prepare($items_query);

                    $items = [];
                    if ($items_stmt !== false) {
                        $items_stmt->bind_param("i", $order['id']);
                        if ($items_stmt->execute()) {
                            $res = $items_stmt->get_result();
                            while ($r = $res->fetch_assoc()) {
                                $items[] = $r;
                            }
                        }
                        $items_stmt->close();
                    }

                    // Fetch any existing ratings by this user for the current order (item-level)
                    $user_ratings = [];
                    $ratingQuery = "SELECT menu_item_id, rating FROM order_ratings WHERE order_id = ? AND user_id = ?";
                    $ratingStmt = $conn->prepare($ratingQuery);
                    if ($ratingStmt) {
                        $ratingStmt->bind_param("ii", $order['id'], $user_id);
                        if ($ratingStmt->execute()) {
                            $rr = $ratingStmt->get_result();
                            while ($rrow = $rr->fetch_assoc()) {
                                $user_ratings[intval($rrow['menu_item_id'])] = intval($rrow['rating']);
                            }
                        }
                        $ratingStmt->close();
                    }

                    // Fetch order-level rating (if exists)
                    $order_rating = 0;
                    $order_feedback = '';
                    $orderRatingQuery = "SELECT rating, feedback FROM order_delivery_ratings WHERE order_id = ? AND user_id = ?";
                    $orderRatingStmt = $conn->prepare($orderRatingQuery);
                    if ($orderRatingStmt) {
                        $orderRatingStmt->bind_param("ii", $order['id'], $user_id);
                        if ($orderRatingStmt->execute()) {
                            $orderRatingResult = $orderRatingStmt->get_result();
                            if ($orderRatingResult->num_rows > 0) {
                                $orderRatingData = $orderRatingResult->fetch_assoc();
                                $order_rating = intval($orderRatingData['rating']);
                                $order_feedback = $orderRatingData['feedback'] ?? '';
                            }
                        }
                        $orderRatingStmt->close();
                    }

                    $first_item = $items[0] ?? null;
                    $first_image = $first_item['image'] ?? '';
                    $first_name = $first_item['name'] ?? '';
                    $items_count = count($items);

                    // Delivery fee constant
                    $delivery_fee = 30;

                    // Compute total from order items if order total not stored
                    $calculated_total = 0;
                    foreach ($items as $it) {
                        $item_price = floatval($it['price'] ?? 0);
                        $item_qty = intval($it['quantity'] ?? 1);
                        $calculated_total += ($item_price * $item_qty);
                    }

                    // Add delivery fee to calculated total
                    $subtotal = $calculated_total;
                    $calculated_total += $delivery_fee;

                    $display_total = floatval($order['total_amount'] ?? 0);
                    if ($display_total <= 0) {
                        $display_total = $calculated_total;
                    }

                    // Format date
                    $order_date = new DateTime($order['created_at']);
                    $formatted_date = $order_date->format('d M Y, h:i A');
                    
                    echo '
                    <div class="order-card" data-status="' . htmlspecialchars($status) . '" data-order-id="' . intval($order['id']) . '" data-order-number="' . htmlspecialchars($order_id) . '" data-total="' . htmlspecialchars($display_total) . '" data-progress="' . $progress . '" data-rider-name="' . htmlspecialchars($rider_name) . '" data-rider-initial="' . htmlspecialchars($rider_initial) . '">
                        <div class="order-header">
                            <div style="display:flex; align-items:center; gap:12px; flex:1; min-width:0; cursor:pointer;" onclick="openTrackingPopup(' . intval($order['id']) . ')">
                                <div style="flex:0 0 auto; transition: all 0.3s ease; border-radius:8px; overflow:hidden;">
                                    <img src="' . (!empty($first_image) ? 'uploads/' . htmlspecialchars($first_image) : 'uploads/placeholder.png') . '" alt="Item" style="width:64px;height:64px;object-fit:cover;border-radius:8px; transition: transform 0.3s ease; cursor:pointer;" class="order-item-img" onmouseover="this.style.transform=\'scale(1.08)\'" onmouseout="this.style.transform=\'scale(1)\'">
                                </div>
                                <div style="flex:1; min-width:0;">
                                    <a href="track_order.php?order_id=' . intval($order['id']) . '" style="text-decoration:none; display:inline-block;">
                                        <div style="font-size:14px;color:#e40754;font-weight:900;margin-bottom:8px; letter-spacing:1px; transition: all 0.3s ease; cursor:pointer;" onmouseover="this.style.transform=\'scale(1.05)\'; this.style.color=\'#d63650\';" onmouseout="this.style.transform=\'scale(1)\'; this.style.color=\'#e40754\';">
                                            <i class="fas fa-barcode"></i> ' . htmlspecialchars($order_id) . '
                                        </div>
                                    </a>
                                    <div class="order-item-name" style="font-weight:700;font-size:14px;color:#2c3e50;white-space:nowrap;overflow:hidden;text-overflow:ellipsis; cursor:pointer; transition: color 0.3s ease;" onmouseover="this.style.color=\'#ef4f5f\'" onmouseout="this.style.color=\'#2c3e50\'">' . htmlspecialchars($first_name ?: 'Order Items') . '</div>
                                    <div style="font-size:12px;color:#7f8c8d;margin-top:4px;">' . $items_count . ' item' . ($items_count > 1 ? 's' : '') . '</div>
                                    <div style="font-size:11px;color:#7f8c8d;margin-top:6px;"><i class="fas fa-calendar"></i> ' . $formatted_date . '</div>
                                </div>
                            </div>
                            <div style="text-align:right; flex:0 0 auto; display:flex; flex-direction:column; align-items:flex-end; gap:8px;">
                                <span class="order-status-badge badge badge-' . $status_badge . '"><i class="fas fa-' . ($status == 'delivered' ? 'check-circle' : ($status == 'cancelled' ? 'times-circle' : ($status == 'on_the_way' ? 'bicycle' : 'hourglass-half'))) . '"></i> ' . $status_display . '</span>
                                <div style="margin-top:4px;font-weight:800;color:#e40754;">₹' . number_format($display_total, 2) . '</div>
                                
                                <!-- Order Rating Section (Only for Delivered Orders) - Positioned to LEFT of buttons -->
                                ' . ($status == 'delivered' ? '
                                <div class="order-rating-section-compact" data-order-id="' . intval($order['id']) . '" style="margin-top:8px; padding: 12px; background: linear-gradient(135deg, #fff5f7 0%, #ffe8f1 100%); border-radius: 8px; border-left: 3px solid #e40754; width: 100%; text-align: left;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <div class="order-rating-stars" data-order-id="' . intval($order['id']) . '" data-rated="' . ($order_rating > 0 ? '1' : '0') . '" style="display: flex; gap: 4px; font-size: 18px; ' . ($order_rating > 0 ? 'pointer-events: none;' : '') . '">
                                            ' . implode('', array_map(function($i) use ($order_rating) {
                                                $is_filled = $i <= $order_rating;
                                                return '<span class="order-star" data-rating="' . $i . '" style="cursor: ' . ($order_rating > 0 ? 'default' : 'pointer') . '; color: ' . ($is_filled ? '#e40754' : '#ddd') . '; transition: all 0.2s ease; filter: ' . ($is_filled ? 'drop-shadow(0 0 3px rgba(228, 7, 84, 0.3))' : 'none') . ';">★</span>';
                                            }, range(1, 5))) . '
                                        </div>
                                        <span class="rating-label" style="font-weight: 600; color: ' . ($order_rating > 0 ? '#27ae60' : '#999') . '; font-size: 12px; white-space: nowrap;">
                                            ' . ($order_rating > 0 ? $order_rating . '★' : 'Rate') . '
                                        </span>
                                    </div>
                                    ' . ($order_feedback ? '<div style="margin-top: 6px; font-size: 11px; color: #666; font-style: italic; max-width: 200px; word-wrap: break-word;">💬 ' . htmlspecialchars($order_feedback) . '</div>' : '') . '
                                </div>
                                ' : '') . '
                                
                                <div style="margin-top:6px; display:flex; gap:6px; flex-wrap:wrap; justify-content:flex-end;">
                                    <button class="btn-action btn-reorder" onclick="reorder(' . intval($order['id']) . ')" style="flex:0 1 auto; min-width:70px; padding:10px 12px; font-size:11px;">REORDER</button>
                                    <button class="btn-action btn-track" onclick="openTrackingPopup(' . intval($order['id']) . ')" style="flex:0 1 auto; min-width:70px; padding:10px 12px; font-size:11px;">TRACK</button>
                                    <button class="btn-action" onclick="viewInvoice(' . intval($order['id']) . ')" style="flex:0 1 auto; min-width:80px; padding:10px 12px; font-size:11px; background:#667eea; color:white; border:2px solid #667eea;">INVOICE</button>
                                    ' . ($status != 'delivered' ? '<button class="btn-action" onclick="cancelOrder(' . intval($order['id']) . ')" style="flex:0 1 auto; min-width:70px; padding:10px 12px; font-size:11px; background:#ffe6e6; color:#d32f2f; border:2px solid #d32f2f;">CANCEL</button>' : '') . '
                                </div>
                            </div>
                        </div>

                        <div class="order-content">
                            <!-- Delivery Time & Rider Section -->
                            ' . ($status != 'delivered' && $status != 'cancelled' ? '
                            <div class="tracking-section">
                                <div class="delivery-time-section">
                                    <div class="delivery-time-left">
                                        <div class="delivery-time-label">Estimated Delivery Time</div>
                                        <div class="delivery-time-value">' . $delivery_time['time'] . '</div>
                                    </div>
                                    <div class="delivery-rider-info">
                                        <div class="rider-avatar">' . htmlspecialchars($rider_initial) . '</div>
                                        <div class="rider-details">
                                            <div class="rider-name">' . htmlspecialchars($rider_name) . '</div>
                                            <div class="rider-status"><i class="fas fa-map-pin"></i> Near your location</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            ' : '') . '

                            <!-- Tracking Section -->
                            <div class="tracking-section">
                                <div class="tracking-title">
                                    <i class="fas fa-map-marker-alt"></i> Order Tracking
                                </div>
                                
                                <div class="progress-container">
                                    <div class="progress-label-top">
                                        <span class="progress-current">' . $status_display . '</span>
                                        <span class="progress-time">Progress</span>
                                    </div>
                                    <div class="progress-bar-custom">
                                        <div class="progress-fill" style="width: ' . $progress . '%"></div>
                                    </div>
                                </div>

                                <div class="progress-steps">
                                    <div class="progress-step">
                                        <div class="step-circle ' . ($progress >= 25 ? ($progress >= 100 ? 'completed' : 'active') : '') . '">
                                            <i class="fas fa-check"></i>
                                        </div>
                                        <div class="step-label ' . ($progress >= 25 ? 'active' : '') . '">Placed</div>
                                    </div>
                                    <div class="progress-step">
                                        <div class="step-circle ' . ($progress >= 40 ? ($progress >= 100 ? 'completed' : 'active') : '') . '">
                                            <i class="fas fa-thumbs-up"></i>
                                        </div>
                                        <div class="step-label ' . ($progress >= 40 ? 'active' : '') . '">Confirmed</div>
                                    </div>
                                    <div class="progress-step">
                                        <div class="step-circle ' . ($progress >= 60 ? ($progress >= 100 ? 'completed' : 'active') : '') . '">
                                            <i class="fas fa-fire"></i>
                                        </div>
                                        <div class="step-label ' . ($progress >= 60 ? 'active' : '') . '">Cooking</div>
                                    </div>
                                    <div class="progress-step">
                                        <div class="step-circle ' . ($progress >= 80 ? ($progress >= 100 ? 'completed' : 'active') : '') . '">
                                            <i class="fas fa-bicycle"></i>
                                        </div>
                                        <div class="step-label ' . ($progress >= 80 ? 'active' : '') . '">Delivery</div>
                                    </div>
                                    <div class="progress-step">
                                        <div class="step-circle ' . ($progress >= 100 ? 'completed' : '') . '">
                                            <i class="fas fa-home"></i>
                                        </div>
                                        <div class="step-label ' . ($progress >= 100 ? 'completed' : '') . '">Delivered</div>
                                    </div>
                                </div>

                                <!-- Live Tracking Map -->
                                ' . ($status != 'delivered' && $status != 'cancelled' ? '<div class="tracking-map"></div>' : '') . '
                            </div>

                            <!-- Order Items Section -->
                            <div class="order-items-section">
                                <div class="tracking-title">
                                    <i class="fas fa-list"></i> Order Items
                                </div>
                                
                                <!-- Order Placed Time -->
                                <div style="background: linear-gradient(135deg, #e8f5e9 0%, #f1f8f6 100%); padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; border-left: 4px solid #4caf50; display: flex; align-items: center; gap: 10px;">
                                    <i class="fas fa-check-circle" style="color: #4caf50; font-size: 18px;"></i>
                                    <div>
                                        <div style="font-size: 11px; color: #666; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Order Placed</div>
                                        <div style="font-size: 13px; color: #2c3e50; font-weight: 700;">' . $formatted_date . '</div>
                                    </div>
                                </div>
                                
                                <div class="order-items">
                    ';
                    
                    // Display items from the $items array that was already fetched
                    foreach ($items as $item) {
                        $item_price = floatval($item['price'] ?? 0);
                        $item_qty = intval($item['quantity'] ?? 1);
                        $item_total = $item_price * $item_qty;
                        $item_image = $item['image'] ?? 'placeholder.png';
                        $menu_item_id = intval($item['menu_item_id'] ?? 0);

                        // Check if user has already rated this menu item for this order
                        $user_rating = isset($user_ratings[$menu_item_id]) ? intval($user_ratings[$menu_item_id]) : 0;

                        // Build star HTML (pre-fill if user_rating exists)
                        $stars_html = '';
                        for ($s = 1; $s <= 5; $s++) {
                            $color = ($user_rating && $s <= $user_rating) ? '#27ae60' : '#ffc107';
                            $stars_html .= '<span class="star" data-rating="' . $s . '" style="cursor: pointer; color: ' . $color . '; font-size: 16px;">★</span>';
                        }

                        // Rating text and display
                        $rating_text_style = $user_rating ? 'display: none;' : '';
                        $item_rating_display = $user_rating ? '<div class="item-rating-display" style="margin-top: 4px; color: #27ae60; font-weight: 600; font-size: 11px; display:block;">✓ Rated ' . $user_rating . ' star' . ($user_rating > 1 ? 's' : '') . '</div>' : '<div class="item-rating-display" style="margin-top: 4px; color: #27ae60; font-weight: 600; font-size: 11px; display: none;"></div>';

                        ?>
                            <div class="order-item" style="display: grid; grid-template-columns: 70px 1fr 80px; gap: 12px; padding: 12px; background: #f8f9fa; border-radius: 8px; border-left: 3px solid #e40754; align-items: center; margin-bottom: 8px;">
                                <img src="uploads/<?php echo htmlspecialchars($item_image); ?>" alt="<?php echo htmlspecialchars($item['name'] ?? 'Item'); ?>"
                                     style="width: 70px; height: 70px; object-fit: cover; border-radius: 6px; box-shadow: 0 2px 6px rgba(0,0,0,0.1);"
                                     onerror="this.src='uploads/placeholder.png'">
                                <div>
                                    <div style="font-weight: 600; color: #2c3e50; font-size: 14px;">
                                        <?php echo htmlspecialchars($item['name'] ?? 'Item'); ?>
                                    </div>
                                    <div style="font-size: 12px; color: #7f8c8d; margin-top: 4px;">
                                        <i class="fas fa-barcode"></i> ID: #<?php echo $menu_item_id; ?>
                                    </div>
                                    <div style="font-size: 12px; color: #666; margin-top: 4px;">
                                        <strong>Qty:</strong> <?php echo $item_qty; ?>
                                    </div>
                                    <?php if ($status == 'delivered'): ?>
                                    <div style="font-size: 12px; margin-top: 8px;">
                                        <div class="rating-stars" data-order-id="<?php echo intval($order['id']); ?>" data-item-id="<?php echo $menu_item_id; ?>" style="display: flex; gap: 4px; align-items: center;">
                                            <?php echo $stars_html; ?>
                                            <span class="rating-text" style="margin-left: 8px; color: #27ae60; font-weight: 600; font-size: 12px; <?php echo $rating_text_style; ?>">Rate this</span>
                                        </div>
                                        <?php echo $item_rating_display; ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <div style="text-align: right; font-weight: 700; color: #e40754; font-size: 14px;">
                                    ₹<?php echo number_format($item_total, 2); ?>
                                </div>
                            </div>
                        <?php
                    }
                    
                    echo '
                                </div>
                            </div>

                            <!-- Order Summary -->
                            <div class="order-summary">
                                <div style="display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid #e0e0e0; margin-bottom:10px;">
                                    <span class="summary-label">Subtotal</span>
                                    <span style="color:#666; font-weight:600;">₹' . number_format($subtotal, 2) . '</span>
                                </div>
                                <div style="display:flex; justify-content:space-between; padding:10px 0; border-bottom:2px solid #e40754; margin-bottom:10px;">
                                    <span class="summary-label">Delivery Fee</span>
                                    <span style="color:#e40754; font-weight:600;">₹' . number_format($delivery_fee, 2) . '</span>
                                </div>
                                <div style="display:flex; justify-content:space-between; padding:10px 0; font-weight:700; font-size:16px; color:#e40754;">
                                    <span class="summary-label">Total Amount</span>
                                    <span class="summary-amount">₹' . number_format($display_total, 2) . '</span>
                                </div>
                            </div>

                            <!-- Delivery Address -->
                            <div class="delivery-address">
                                <div class="delivery-label">
                                    <i class="fas fa-map-pin"></i> Delivery Address
                                </div>
                                <div class="delivery-address-text">
                                    ' . htmlspecialchars($order['delivery_address'] ?? $user_data['address'] ?? 'Address not provided') . '
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="action-buttons">
                                <button class="btn-action btn-reorder" onclick="reorder(' . intval($order['id']) . ')">
                                    <i class="fas fa-redo"></i> Reorder
                                </button>
                                <button class="btn-action btn-track">
                                    <i class="fas fa-tracking"></i> Details
                                </button>

                            </div>
                        </div>
                    </div>
                    ';
                }
            }
            ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="rider-tracking.js"></script>
    <script>
        // Enhanced Filter functionality
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const filter = this.dataset.filter;
                const cards = document.querySelectorAll('.order-card');
                let visibleCount = 0;
                
                cards.forEach(card => {
                    if (filter === 'all' || card.dataset.status === filter) {
                        card.style.display = 'block';
                        setTimeout(() => {
                            card.style.opacity = '1';
                            card.style.transform = 'translateY(0)';
                        }, 10);
                        visibleCount++;
                    } else {
                        card.style.opacity = '0';
                        card.style.transform = 'translateY(10px)';
                        setTimeout(() => card.style.display = 'none', 300);
                    }
                });

                // Show empty message if no cards visible
                if (visibleCount === 0 && filter !== 'all') {
                    // No orders with this filter
                }
            });
        });

        // Reorder function with better UX
        function reorder(orderId) {
            showReorderConfirmModal(orderId);
        }

        // Live tracking simulation
        function updateDeliveryTime() {
            const deliveryTimes = document.querySelectorAll('.delivery-time-value');
            deliveryTimes.forEach(time => {
                let minutes = parseInt(time.textContent);
                if (minutes > 0) {
                    // Simulate time passing (for demo purposes)
                    // In real implementation, this would fetch from server
                }
            });
        }

        // Auto-refresh order statuses every 30 seconds (synced with admin updates)
        function refreshOrderStatuses() {
            // Silently check for updates in background - don't reload page
            // This keeps the page fresh without interrupting user interaction
        }

        // Add smooth animations on page load
        window.addEventListener('load', function() {
            document.querySelectorAll('.order-card').forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'all 0.5s cubic-bezier(0.4, 0, 0.2, 1)';
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 80);
            });

            // Update delivery times every minute
            updateDeliveryTime();
            setInterval(updateDeliveryTime, 60000);
        });

        // Smooth scroll for navigation
        document.addEventListener('DOMContentLoaded', function() {
            const links = document.querySelectorAll('a[href^="#"]');
            links.forEach(link => {
                link.addEventListener('click', function(e) {
                    const targetId = this.getAttribute('href');
                    if (targetId !== '#' && document.querySelector(targetId)) {
                        e.preventDefault();
                        document.querySelector(targetId).scrollIntoView({ behavior: 'smooth' });
                    }
                });
            });
        });

        // ===== TRACKING POPUP FUNCTIONS =====
        let currentOrderId = null;

        function openTrackingPopup(orderId) {
            currentOrderId = orderId;
            
            // Show modal with loading state
            const modal = document.getElementById('trackingModal');
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
            
            // Set loading state
            document.getElementById('modalOrderNumber').textContent = String(orderId).padStart(5, '0');
            document.getElementById('modalStatus').textContent = 'Loading...';
            document.getElementById('modalRider').textContent = 'Fetching...';
            document.getElementById('modalETA').textContent = 'Calculating...';
            const riderTrackingInfo = document.getElementById('riderTrackingInfo');
            if (riderTrackingInfo) {
                riderTrackingInfo.innerHTML = '<div class="p-3 text-muted"><i class="fas fa-spinner fa-spin"></i> Loading rider information...</div>';
            }
            
            // Fetch order tracking data from server
            fetch('get_order_tracking_data.php?order_id=' + orderId)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Failed to fetch tracking data');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success && data.order) {
                        const order = data.order;
                        const rider = data.rider;
                        
                        // Update modal with order data
                        document.getElementById('modalOrderNumber').textContent = order.order_id ? 
                            String(order.order_id).padStart(5, '0') : String(order.id).padStart(5, '0');
                        document.getElementById('modalOrderAmount').textContent = '₹' + parseFloat(order.amount).toFixed(2);
                        document.getElementById('modalStatus').textContent = order.status || 'Processing';
                        document.getElementById('modalETA').textContent = order.estimated_time + ' mins';
                        
                        // Update rider info
                        if (rider && rider.id) {
                            document.getElementById('modalRider').textContent = rider.name || 'Rider Assigned';
                            displayRiderInfo(rider);
                        } else {
                            document.getElementById('modalRider').textContent = 'Not Assigned Yet';
                            if (riderTrackingInfo) {
                                riderTrackingInfo.innerHTML = '<div class="p-3" style="text-align: center; color: #999;"><i class="fas fa-motorcycle"></i><br><br>Rider not assigned yet. We\'re finding the best rider for you.</div>';
                            }
                        }
                        
                        // Update progress bar and steps
                        const progressFill = document.getElementById('modalProgressFill');
                        if (progressFill) {
                            progressFill.style.width = order.progress + '%';
                        }
                        updateProgressSteps(order.progress);
                    } else {
                        document.getElementById('modalStatus').textContent = 'Error Loading';
                        document.getElementById('modalRider').textContent = 'N/A';
                    }
                })
                .catch(error => {
                    console.error('Error fetching tracking data:', error);
                    document.getElementById('modalStatus').textContent = 'Error Loading';
                    document.getElementById('modalRider').textContent = 'N/A';
                    const riderTrackingInfo = document.getElementById('riderTrackingInfo');
                    if (riderTrackingInfo) {
                        riderTrackingInfo.innerHTML = '<div class="p-3 text-danger"><i class="fas fa-exclamation-triangle"></i> Error loading rider information. Please try again.</div>';
                    }
                });

            // Initialize rider tracking for live updates
            initializeRiderTracking(orderId);
        }
        
        function displayRiderInfo(rider) {
            const riderTrackingInfo = document.getElementById('riderTrackingInfo');
            if (!riderTrackingInfo) return;
            
            const ratingStars = rider.rating > 0 ? 
                `<div style="color: #f39c12; font-weight: 600;">
                    <i class="fas fa-star"></i> ${rider.rating.toFixed(1)}
                </div>` : '';
            
            const phoneDisplay = rider.phone ? 
                `<div style="margin-top: 12px;">
                    <a href="tel:${rider.phone}" style="display: inline-block; padding: 8px 16px; background: #3498db; color: white; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 600;">
                        <i class="fas fa-phone"></i> Call Rider
                    </a>
                </div>` : '';
            
            const bikeInfo = rider.bike_number ? 
                `<div style="font-size: 13px; color: #666; margin-top: 8px;">
                    <i class="fas fa-motorcycle"></i> ${rider.bike_number}
                </div>` : '';
            
            const locationInfo = rider.current_location ? 
                `<div style="font-size: 13px; color: #666; margin-top: 8px;">
                    <i class="fas fa-map-pin"></i> ${rider.current_location}
                </div>` : '';
            
            const profileImg = rider.profile_photo ? 
                `<img src="uploads/${rider.profile_photo}" alt="${rider.name}" style="width: 70px; height: 70px; border-radius: 50%; object-fit: cover; border: 3px solid #e40754;">` :
                `<div style="width: 70px; height: 70px; border-radius: 50%; background: linear-gradient(135deg, #e40754, #d32f4f); display: flex; align-items: center; justify-content: center; color: white; font-size: 32px;">
                    <i class="fas fa-user"></i>
                </div>`;
            
            riderTrackingInfo.innerHTML = `
                <div style="border-top: 1px solid #e0e0e0; padding-top: 20px; margin-top: 20px;">
                    <h4 style="margin: 0 0 16px 0; color: #2c3e50; font-size: 16px; font-weight: 600;">
                        <i class="fas fa-motorcycle"></i> Delivery Rider
                    </h4>
                    <div style="display: flex; gap: 16px; align-items: flex-start;">
                        <div style="flex-shrink: 0;">
                            ${profileImg}
                        </div>
                        <div style="flex: 1;">
                            <h5 style="margin: 0 0 4px 0; color: #2c3e50; font-size: 15px; font-weight: 600;">
                                ${rider.name || 'Rider'}
                            </h5>
                            ${ratingStars}
                            <div style="font-size: 13px; color: #666; margin-top: 8px;">
                                <i class="fas fa-check-circle" style="color: #27ae60;"></i> ${rider.total_deliveries || 0} deliveries completed
                            </div>
                            ${bikeInfo}
                            ${locationInfo}
                            <div style="font-size: 13px; color: #666; margin-top: 8px;">
                                <i class="fas fa-circle" style="color: ${rider.availability_status === 'available' ? '#27ae60' : '#e74c3c'};"></i> 
                                ${rider.availability_status ? rider.availability_status.charAt(0).toUpperCase() + rider.availability_status.slice(1) : 'Offline'}
                            </div>
                            ${phoneDisplay}
                        </div>
                    </div>
                </div>
            `;
        }

        function closeTrackingPopup() {
            const modal = document.getElementById('trackingModal');
            modal.classList.remove('show');
            document.body.style.overflow = 'auto';
            currentOrderId = null;
            // Stop rider tracking
            stopRiderTracking();
        }

        function updateProgressSteps(progress) {
            // Update progress steps based on percentage
            const steps = [
                { percent: 25, stepId: 'step-1' },
                { percent: 40, stepId: 'step-2' },
                { percent: 60, stepId: 'step-3' },
                { percent: 80, stepId: 'step-4' },
                { percent: 100, stepId: 'step-5' }
            ];

            steps.forEach(step => {
                const element = document.getElementById(step.stepId);
                if (progress >= step.percent) {
                    element.classList.remove('active');
                    if (progress >= 100) {
                        element.classList.add('completed');
                    } else if (progress >= step.percent) {
                        element.classList.add('active');
                    } else {
                        element.classList.remove('completed', 'active');
                    }
                    // Update label
                    const label = element.nextElementSibling;
                    if (label) {
                        label.classList.add('active');
                        if (progress >= 100 && step.percent <= progress) {
                            label.classList.remove('active');
                            label.classList.add('completed');
                        }
                    }
                } else {
                    element.classList.remove('active', 'completed');
                    const label = element.nextElementSibling;
                    if (label) {
                        label.classList.remove('active', 'completed');
                    }
                }
            });
        }

        function doReorder() {
            if (currentOrderId) {
                if (closeTrackingPopup(), confirm('Would you like to reorder items from this order?')) {
                    alert('Items added to cart! You can proceed to checkout.');
                    // TODO: Implement actual reorder logic
                }
            }
        }

        function contactSupport() {
            if (currentOrderId) {
                alert('Support team will contact you shortly. Order #' + document.getElementById('modalOrderNumber').textContent);
                closeTrackingPopup();
            }
        }

        function cancelOrder(orderId) {
            // Show cancellation confirmation modal
            const modal = document.getElementById('cancelConfirmModal');
            const orderCard = document.querySelector(`[data-order-id="${orderId}"]`);
            
            if (!modal || !orderCard) return;
            
            // Store the order ID for later use
            modal.dataset.orderId = orderId;
            
            // Update modal order number
            const orderNumber = orderCard.dataset.orderNumber;
            document.getElementById('cancelOrderNumber').textContent = String(orderNumber).padStart(5, '0');
            
            // Show modal
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
        }
        
        function closeCancelConfirmModal() {
            const modal = document.getElementById('cancelConfirmModal');
            modal.classList.remove('show');
            document.body.style.overflow = 'auto';
            modal.dataset.orderId = '';
        }
        
        function confirmCancelOrder() {
            const modal = document.getElementById('cancelConfirmModal');
            const orderId = parseInt(modal.dataset.orderId);
            
            if (!orderId) return;
            
            const confirmBtn = document.getElementById('confirmCancelBtn');
            confirmBtn.disabled = true;
            confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Cancelling...';
            
            // Send cancellation request
            const formData = new FormData();
            formData.append('order_id', orderId);
            
            fetch('cancel_order.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    closeCancelConfirmModal();
                    showCancelSuccessToast();
                    // Reload page after 2 seconds
                    setTimeout(() => {
                        location.reload();
                    }, 2000);
                } else {
                    confirmBtn.disabled = false;
                    confirmBtn.innerHTML = '<i class="fas fa-trash"></i> Yes, Cancel Order';
                    showCancelErrorToast(data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                confirmBtn.disabled = false;
                confirmBtn.innerHTML = '<i class="fas fa-trash"></i> Yes, Cancel Order';
                showCancelErrorToast('Failed to cancel order. Please try again.');
            });
        }
        
        function showCancelSuccessToast() {
            const toast = document.createElement('div');
            toast.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: linear-gradient(135deg, #27ae60, #229954);
                color: white;
                padding: 16px 24px;
                border-radius: 8px;
                display: flex;
                align-items: center;
                gap: 12px;
                font-weight: 600;
                font-size: 15px;
                z-index: 10001;
                animation: slideIn 0.3s ease-out;
                box-shadow: 0 8px 24px rgba(39, 174, 96, 0.3);
            `;
            toast.innerHTML = `
                <i class="fas fa-check-circle"></i>
                <span>Order cancelled successfully. Reloading...</span>
            `;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.style.animation = 'slideOut 0.3s ease-out';
                setTimeout(() => toast.remove(), 300);
            }, 2000);
        }
        
        function showCancelErrorToast(message) {
            const toast = document.createElement('div');
            toast.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: linear-gradient(135deg, #e74c3c, #c0392b);
                color: white;
                padding: 16px 24px;
                border-radius: 8px;
                display: flex;
                align-items: center;
                gap: 12px;
                font-weight: 600;
                font-size: 15px;
                z-index: 10001;
                animation: slideIn 0.3s ease-out;
                box-shadow: 0 8px 24px rgba(231, 76, 60, 0.3);
            `;
            toast.innerHTML = `
                <i class="fas fa-exclamation-circle"></i>
                <span>${message}</span>
            `;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.style.animation = 'slideOut 0.3s ease-out';
                setTimeout(() => toast.remove(), 300);
            }, 4000);
        }

        // Close modal when clicking outside
        document.getElementById('trackingModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeTrackingPopup();
            }
        });

        // Close modal with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeTrackingPopup();
            }
        });

        // ===== ORDER-LEVEL RATING HANDLER =====
        document.addEventListener('click', function(e) {
            // Handle order-level star ratings
            if (e.target.classList.contains('order-star')) {
                const starsContainer = e.target.closest('.order-rating-stars');
                if (!starsContainer) return;
                
                const isAlreadyRated = starsContainer.dataset.rated === '1';
                if (isAlreadyRated) return; // Prevent re-rating
                
                const rating = parseInt(e.target.dataset.rating);
                const orderId = parseInt(starsContainer.dataset.orderId);
                
                if (!rating || !orderId) return;
                
                // Disable further clicks during submission
                const allStars = starsContainer.querySelectorAll('.order-star');
                allStars.forEach(star => star.style.pointerEvents = 'none');
                
                // Visual feedback for selected stars
                allStars.forEach(star => {
                    const starRating = parseInt(star.dataset.rating);
                    if (starRating <= rating) {
                        star.style.color = '#e40754';
                        star.style.filter = 'drop-shadow(0 0 4px rgba(228, 7, 84, 0.4))';
                    } else {
                        star.style.color = '#ddd';
                        star.style.filter = 'none';
                    }
                });
                
                // Update label
                const ratingSection = starsContainer.closest('.order-rating-section-compact');
                const ratingLabel = ratingSection ? ratingSection.querySelector('.rating-label') : starsContainer.closest('.order-rating-section').querySelector('.rating-label');
                if (ratingLabel) {
                    ratingLabel.textContent = 'Saving...';
                    ratingLabel.style.color = '#999';
                }
                
                // Send rating to API
                const formData = new FormData();
                formData.append('order_id', orderId);
                formData.append('rating', rating);
                formData.append('feedback', '');
                
                fetch('api_save_order_rating.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Lock the rating UI permanently
                        starsContainer.dataset.rated = '1';
                        starsContainer.style.pointerEvents = 'none';
                        allStars.forEach(star => star.style.cursor = 'default');
                        
                        // Update label with success message
                        if (ratingLabel) {
                            ratingLabel.textContent = rating + ' star' + (rating > 1 ? 's' : '') + ' - Thank you!';
                            ratingLabel.style.color = '#27ae60';
                            ratingLabel.style.fontWeight = '700';
                        }
                    } else {
                        // Show error
                        if (ratingLabel) {
                            ratingLabel.textContent = data.message || 'Error saving rating';
                            ratingLabel.style.color = '#e74c3c';
                        }
                        // Re-enable stars on error
                        allStars.forEach(star => star.style.pointerEvents = 'auto');
                    }
                })
                .catch(error => {
                    console.error('Rating error:', error);
                    if (ratingLabel) {
                        ratingLabel.textContent = 'Error saving rating';
                        ratingLabel.style.color = '#e74c3c';
                    }
                    // Re-enable stars
                    allStars.forEach(star => star.style.pointerEvents = 'auto');
                });
            }
        });

        // Rating Handler (for item-level ratings)
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('star')) {
                const ratingContainer = e.target.closest('.rating-stars');
                if (!ratingContainer) return;
                
                // Check if already rated for this item
                const displayDiv = ratingContainer.nextElementSibling;
                if (displayDiv && displayDiv.classList.contains('item-rating-display') && displayDiv.textContent.includes('✓ Rated')) {
                    return; // Item already rated, prevent duplicate
                }
                
                const rating = parseInt(e.target.dataset.rating);
                const orderId = parseInt(ratingContainer.dataset.orderId);
                const itemId = parseInt(ratingContainer.dataset.itemId);
                
                if (!rating || !orderId || !itemId) return;
                
                // Disable further clicks during submission
                const stars = ratingContainer.querySelectorAll('.star');
                stars.forEach(star => star.style.pointerEvents = 'none');
                
                // Visual feedback
                stars.forEach(star => {
                    if (parseInt(star.dataset.rating) <= rating) {
                        star.style.color = '#27ae60';
                    } else {
                        star.style.color = '#ffc107';
                    }
                });
                
                // Update label
                const ratingText = ratingContainer.querySelector('.rating-text');
                if (ratingText) {
                    ratingText.textContent = 'Saving...';
                    ratingText.style.color = '#666';
                }
                
                // Send rating to API
                const formData = new FormData();
                formData.append('action', 'rate_item');
                formData.append('order_id', orderId);
                formData.append('menu_item_id', itemId);
                formData.append('rating', rating);
                
                fetch('api_order_ratings.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const displayDiv = ratingContainer.nextElementSibling;
                        if (ratingText) {
                            ratingText.style.display = 'none';
                        }
                        
                        // Lock the rating UI permanently
                        stars.forEach(star => star.style.pointerEvents = 'none');
                        
                        if (displayDiv && displayDiv.classList.contains('item-rating-display')) {
                            displayDiv.style.display = 'block';
                            displayDiv.textContent = '✓ Rated ' + rating + ' star' + (rating > 1 ? 's' : '') + ' | Avg: ' + parseFloat(data.average_rating).toFixed(1) + '★ (' + data.rating_count + ' ratings)';
                        }
                    } else {
                        if (ratingText) {
                            ratingText.textContent = 'Error rating. Try again.';
                            ratingText.style.color = '#e74c3c';
                        }
                        
                        // Re-enable stars on error
                        setTimeout(() => {
                            stars.forEach(star => star.style.pointerEvents = 'auto');
                            if (ratingText) {
                                ratingText.textContent = 'Rate this';
                                ratingText.style.color = '#27ae60';
                                stars.forEach(star => star.style.color = '#ffc107');
                            }
                        }, 2000);
                    }
                })
                .catch(error => {
                    console.error('Rating error:', error);
                    if (ratingText) {
                        ratingText.textContent = 'Error. Try again.';
                        ratingText.style.color = '#e74c3c';
                    }
                    
                    // Re-enable stars
                    setTimeout(() => {
                        stars.forEach(star => star.style.pointerEvents = 'auto');
                        if (ratingText) {
                            ratingText.textContent = 'Rate this';
                            ratingText.style.color = '#27ae60';
                            stars.forEach(star => star.style.color = '#ffc107');
                        }
                    }, 2000);
                });
            }
        });
    </script>

    <!-- Tracking Popup Modal -->
    <div id="trackingModal" class="tracking-modal">
        <div class="tracking-modal-content">
            <div class="tracking-modal-header">
                <div class="tracking-modal-title">
                    <i class="fas fa-map-marker-alt"></i> Live Tracking
                </div>
                <button class="close-modal" onclick="closeTrackingPopup()">&times;</button>
            </div>

            <div class="modal-order-info">
                <div class="modal-order-id">Order #<span id="modalOrderNumber">00000</span></div>
                <div class="modal-order-amount" id="modalOrderAmount">₹0.00</div>
            </div>

            <div class="modal-delivery-details">
                <div class="delivery-detail-row">
                    <span class="detail-label">Status</span>
                    <span class="detail-value" id="modalStatus">Processing</span>
                </div>
                <div class="delivery-detail-row">
                    <span class="detail-label">Rider</span>
                    <span class="detail-value" id="modalRider">Assigned</span>
                </div>
                <div class="delivery-detail-row">
                    <span class="detail-label">Estimated Time</span>
                    <span class="detail-value" id="modalETA">50 mins</span>
                </div>
            </div>

            <div class="modal-progress-section">
                <div class="modal-progress-title">
                    <i class="fas fa-tasks"></i> Order Progress
                </div>
                <div class="modal-progress-bar">
                    <div class="modal-progress-fill" id="modalProgressFill" style="width: 50%;"></div>
                </div>

                <div class="modal-progress-steps">
                    <div class="modal-step">
                        <div class="modal-step-circle" id="step-1">
                            <i class="fas fa-check"></i>
                        </div>
                        <div class="modal-step-label">Placed</div>
                    </div>
                    <div class="modal-step">
                        <div class="modal-step-circle" id="step-2">
                            <i class="fas fa-thumbs-up"></i>
                        </div>
                        <div class="modal-step-label">Confirmed</div>
                    </div>
                    <div class="modal-step">
                        <div class="modal-step-circle" id="step-3">
                            <i class="fas fa-fire"></i>
                        </div>
                        <div class="modal-step-label">Cooking</div>
                    </div>
                    <div class="modal-step">
                        <div class="modal-step-circle" id="step-4">
                            <i class="fas fa-bicycle"></i>
                        </div>
                        <div class="modal-step-label">Delivery</div>
                    </div>
                    <div class="modal-step">
                        <div class="modal-step-circle" id="step-5">
                            <i class="fas fa-home"></i>
                        </div>
                        <div class="modal-step-label">Delivered</div>
                    </div>
                </div>
            </div>

            <!-- Live Rider Tracking Section -->
            <div id="riderTrackingInfo" class="rider-tracking-section">
                <!-- Rider info will be loaded here -->
            </div>

            <div class="modal-action-buttons">
                <button class="modal-btn modal-btn-secondary" onclick="doReorder()">
                    <i class="fas fa-redo"></i> Reorder
                </button>
                <button class="modal-btn modal-btn-info" onclick="contactSupport()">
                    <i class="fas fa-headset"></i> Support
                </button>
            </div>
        </div>
    </div>

    <!-- Reorder Confirmation Modal -->
    <div id="reorderConfirmModal" class="reorder-confirm-modal" style="display: none;">
        <div class="reorder-confirm-overlay"></div>
        <div class="reorder-confirm-content">
            <div class="reorder-confirm-header">
                <div class="reorder-confirm-title">
                    <i class="fas fa-redo-alt"></i> Confirm Reorder
                </div>
                <button class="reorder-confirm-close" onclick="closeReorderConfirmModal()">&times;</button>
            </div>
            
            <div class="reorder-confirm-body">
                <div class="reorder-confirm-icon">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <h3>Reorder from Previous Order?</h3>
                <p>Would you like to add all items from <strong id="reorderOrderNumber">Order #00000</strong> back to your cart?</p>
                
                <div class="reorder-confirm-summary">
                    <div class="summary-item-count">
                        <i class="fas fa-list"></i>
                        <span id="reorderItemCount">0</span> item(s) will be added
                    </div>
                </div>
            </div>

            <div class="reorder-confirm-actions">
                <button class="reorder-btn cancel-btn" onclick="closeReorderConfirmModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button class="reorder-btn confirm-btn" onclick="processReorderConfirm()">
                    <i class="fas fa-check"></i> Yes, Reorder
                </button>
            </div>
        </div>
    </div>

    <style>
        .reorder-confirm-modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .reorder-confirm-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.55);
            backdrop-filter: blur(3px);
            animation: fadeInOverlay 0.3s ease-out;
        }

        .reorder-confirm-content {
            position: relative;
            background: white;
            border-radius: 16px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.35);
            width: 90%;
            max-width: 500px;
            animation: slideInReorderConfirm 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .reorder-confirm-header {
            background: linear-gradient(135deg, #e40754 0%, #d32f4f 100%);
            color: white;
            padding: 24px;
            border-radius: 16px 16px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .reorder-confirm-title {
            font-size: 20px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .reorder-confirm-close {
            background: none;
            border: none;
            color: white;
            font-size: 32px;
            cursor: pointer;
            padding: 0;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            line-height: 1;
        }

        .reorder-confirm-close:hover {
            transform: scale(1.15) rotate(90deg);
            opacity: 0.8;
        }

        .reorder-confirm-body {
            padding: 40px 30px;
            text-align: center;
        }

        .reorder-confirm-icon {
            font-size: 60px;
            color: #e40754;
            margin-bottom: 20px;
            display: block;
            animation: bounceIcon 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        }

        .reorder-confirm-body h3 {
            margin: 0 0 12px 0;
            color: #2c3e50;
            font-size: 22px;
            font-weight: 700;
        }

        .reorder-confirm-body p {
            margin: 0 0 24px 0;
            color: #7f8c8d;
            font-size: 15px;
            line-height: 1.5;
        }

        .reorder-confirm-body p strong {
            color: #e40754;
            font-weight: 600;
        }

        .reorder-confirm-summary {
            background: linear-gradient(135deg, rgba(228, 7, 84, 0.1) 0%, rgba(211, 47, 79, 0.1) 100%);
            padding: 16px;
            border-radius: 10px;
            margin-bottom: 24px;
            border-left: 4px solid #e40754;
        }

        .summary-item-count {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            color: #2c3e50;
            font-weight: 600;
            font-size: 15px;
        }

        .summary-item-count i {
            color: #e40754;
            font-size: 18px;
        }

        .reorder-confirm-actions {
            display: flex;
            gap: 12px;
            padding: 24px;
            border-top: 1px solid #e0e0e0;
            justify-content: center;
        }

        .reorder-btn {
            padding: 12px 28px;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
            min-width: 140px;
            justify-content: center;
        }

        .reorder-btn.cancel-btn {
            background: #ecf0f1;
            color: #7f8c8d;
            border: 2px solid #bdc3c7;
        }

        .reorder-btn.cancel-btn:hover {
            background: #d5dbdb;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .reorder-btn.confirm-btn {
            background: linear-gradient(135deg, #e40754, #d32f4f);
            color: white;
            border: none;
        }

        .reorder-btn.confirm-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(228, 7, 84, 0.35);
        }

        .reorder-btn.confirm-btn:active {
            transform: translateY(0);
        }

        @keyframes fadeInOverlay {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @keyframes slideInReorderConfirm {
            from {
                opacity: 0;
                transform: scale(0.85) translateY(40px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        @keyframes bounceIcon {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.1);
            }
        }

        @media (max-width: 768px) {
            .reorder-confirm-content {
                width: 92%;
                max-width: 450px;
            }

            .reorder-confirm-header {
                padding: 20px;
            }

            .reorder-confirm-title {
                font-size: 18px;
            }

            .reorder-confirm-body {
                padding: 30px 20px;
            }

            .reorder-confirm-body h3 {
                font-size: 20px;
            }

            .reorder-btn {
                padding: 10px 20px;
                font-size: 14px;
                min-width: 130px;
            }

            .reorder-confirm-actions {
                padding: 20px;
                gap: 10px;
                flex-wrap: wrap;
            }
        }
    </style>

    <script>
        let currentReorderOrderId = null;

        function showReorderConfirmModal(orderId) {
            const modal = document.getElementById('reorderConfirmModal');
            if (!modal) return;

            // Get order number from the card
            const orderCard = document.querySelector(`[data-order-id="${orderId}"]`);
            if (orderCard) {
                const orderNumber = orderCard.dataset.orderNumber || String(orderId).padStart(5, '0');
                const itemCount = orderCard.dataset.orderNumber ? 
                    orderCard.querySelectorAll('[data-item-id]')?.length || 0 : 
                    (orderCard.textContent.match(/(\d+)\s+item/) || ['', '0'])[1];
                
                document.getElementById('reorderOrderNumber').textContent = 'Order #' + orderNumber;
                document.getElementById('reorderItemCount').textContent = 
                    orderCard.querySelector('.order-items')?.children.length || 
                    (orderCard.textContent.match(/(\d+)\s+item/) || ['', '1'])[1];
            } else {
                document.getElementById('reorderOrderNumber').textContent = 'Order #' + String(orderId).padStart(5, '0');
            }

            currentReorderOrderId = orderId;
            modal.style.display = 'flex';
        }

        function closeReorderConfirmModal() {
            const modal = document.getElementById('reorderConfirmModal');
            if (modal) {
                modal.style.display = 'none';
            }
            currentReorderOrderId = null;
        }

        function processReorderConfirm() {
            if (!currentReorderOrderId) return;

            const confirmBtn = document.querySelector('.reorder-btn.confirm-btn');
            if (confirmBtn) {
                confirmBtn.disabled = true;
                confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            }

            // Send reorder request to server
            const formData = new FormData();
            formData.append('order_id', currentReorderOrderId);

            fetch('process_reorder.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    closeReorderConfirmModal();
                    // Show success message and redirect to checkout
                    const itemCount = data.item_count;
                    const message = `${itemCount} item${itemCount !== 1 ? 's' : ''} added to cart!`;
                    
                    // Show success toast
                    showReorderSuccessToast(message, data.redirect);
                } else {
                    if (confirmBtn) {
                        confirmBtn.disabled = false;
                        confirmBtn.innerHTML = '<i class="fas fa-check"></i> Yes, Reorder';
                    }
                    showReorderErrorToast('Error: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                if (confirmBtn) {
                    confirmBtn.disabled = false;
                    confirmBtn.innerHTML = '<i class="fas fa-check"></i> Yes, Reorder';
                }
                showReorderErrorToast('Failed to process reorder. Please try again.');
            });
        }

        function showReorderSuccessToast(message, redirectUrl) {
            const toast = document.createElement('div');
            toast.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: linear-gradient(135deg, #27ae60, #229954);
                color: white;
                padding: 16px 24px;
                border-radius: 8px;
                display: flex;
                align-items: center;
                gap: 12px;
                font-weight: 600;
                font-size: 15px;
                z-index: 10001;
                animation: slideIn 0.3s ease-out;
                box-shadow: 0 8px 24px rgba(39, 174, 96, 0.3);
            `;
            toast.innerHTML = `
                <i class="fas fa-check-circle"></i>
                <span>${message} Redirecting to checkout...</span>
            `;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.style.animation = 'slideOut 0.3s ease-out';
                setTimeout(() => {
                    toast.remove();
                    window.location.href = redirectUrl;
                }, 300);
            }, 2000);
        }

        function showReorderErrorToast(message) {
            const toast = document.createElement('div');
            toast.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: linear-gradient(135deg, #e74c3c, #c0392b);
                color: white;
                padding: 16px 24px;
                border-radius: 8px;
                display: flex;
                align-items: center;
                gap: 12px;
                font-weight: 600;
                font-size: 15px;
                z-index: 10001;
                animation: slideIn 0.3s ease-out;
                box-shadow: 0 8px 24px rgba(231, 76, 60, 0.3);
            `;
            toast.innerHTML = `
                <i class="fas fa-exclamation-circle"></i>
                <span>${message}</span>
            `;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.style.animation = 'slideOut 0.3s ease-out';
                setTimeout(() => toast.remove(), 300);
            }, 4000);
        }

        // Close modal when clicking overlay
        document.addEventListener('click', function(e) {
            const modal = document.getElementById('reorderConfirmModal');
            if (modal && e.target === modal || e.target === modal?.querySelector('.reorder-confirm-overlay')) {
                closeReorderConfirmModal();
            }
        });

        // Close modal with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeReorderConfirmModal();
            }
        });
    </script>

    <!-- Invoice Modal -->
    <div id="invoiceModal" class="invoice-modal" style="display: none;">
        <div class="invoice-modal-overlay"></div>
        <div class="invoice-modal-content">
            <div class="invoice-modal-header">
                <div class="invoice-modal-title">
                    <i class="fas fa-file-invoice-dollar"></i> Order Invoice
                </div>
                <button class="invoice-modal-close" onclick="closeInvoiceModal()">&times;</button>
            </div>
            
            <div class="invoice-modal-body" id="invoiceContent">
                <!-- Invoice content will be loaded here -->
            </div>

            <div class="invoice-modal-actions">
                <button class="invoice-btn" onclick="downloadInvoicePDF()" style="background: #27ae60; color: white;">
                    <i class="fas fa-download"></i> Download PDF
                </button>
                <button class="invoice-btn" onclick="printInvoice()" style="background: #3498db; color: white;">
                    <i class="fas fa-print"></i> Print
                </button>
                <button class="invoice-btn" onclick="closeInvoiceModal()" style="background: #95a5a6; color: white;">
                    <i class="fas fa-times"></i> Close
                </button>
            </div>
        </div>
    </div>

    <style>
        .invoice-modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 10002;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .invoice-modal-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(4px);
            animation: fadeInOverlay 0.3s ease-out;
        }

        .invoice-modal-content {
            position: relative;
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
            width: 90%;
            max-width: 800px;
            max-height: 85vh;
            overflow-y: auto;
            animation: slideInInvoice 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .invoice-modal-header {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 20px 24px;
            border-radius: 12px 12px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .invoice-modal-title {
            font-size: 20px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .invoice-modal-close {
            background: none;
            border: none;
            color: white;
            font-size: 28px;
            cursor: pointer;
            padding: 0;
            transition: all 0.3s ease;
        }

        .invoice-modal-close:hover {
            transform: scale(1.1);
        }

        .invoice-modal-body {
            padding: 30px;
            max-height: 60vh;
            overflow-y: auto;
        }

        .invoice-content {
            background: white;
            padding: 30px;
            border-radius: 8px;
            font-family: 'Arial', sans-serif;
        }

        .invoice-header {
            display: grid;
            grid-template-columns: 100px 1fr 200px;
            gap: 20px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e40754;
        }

        .invoice-logo {
            width: 100px;
            height: 100px;
            object-fit: contain;
            border-radius: 8px;
        }

        .invoice-restaurant-info {
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .invoice-restaurant-name {
            font-size: 24px;
            font-weight: 700;
            color: #2c3e50;
            margin: 0;
        }

        .invoice-restaurant-tagline {
            color: #e40754;
            font-size: 14px;
            font-weight: 600;
            margin: 4px 0 0 0;
        }

        .invoice-restaurant-details {
            font-size: 12px;
            color: #666;
            margin-top: 8px;
            line-height: 1.6;
        }

        .invoice-order-info {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 6px;
            border-left: 4px solid #e40754;
        }

        .invoice-order-number {
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 4px;
        }

        .invoice-order-date {
            font-size: 12px;
            color: #666;
        }

        .invoice-customer-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .invoice-customer-info,
        .invoice-delivery-info {
            font-size: 13px;
        }

        .invoice-section-title {
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 8px;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .invoice-section-value {
            color: #555;
            line-height: 1.6;
        }

        .invoice-items {
            margin-bottom: 30px;
        }

        .invoice-items-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }

        .invoice-items-table th {
            background: #2c3e50;
            color: white;
            padding: 12px;
            text-align: left;
            font-size: 13px;
            font-weight: 600;
        }

        .invoice-items-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #e0e0e0;
            font-size: 13px;
        }

        .invoice-items-table tr:last-child td {
            border-bottom: none;
        }

        .invoice-item-name {
            color: #2c3e50;
            font-weight: 600;
        }

        .invoice-item-qty {
            text-align: center;
            color: #666;
        }

        .invoice-item-price {
            text-align: right;
            color: #666;
        }

        .invoice-item-total {
            text-align: right;
            font-weight: 600;
            color: #e40754;
        }

        .invoice-totals {
            display: flex;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .invoice-totals-content {
            width: 300px;
            border-top: 2px solid #e0e0e0;
            padding-top: 15px;
        }

        .invoice-total-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            font-size: 13px;
            color: #666;
        }

        .invoice-total-row.highlight {
            background: linear-gradient(135deg, #fff5f5 0%, #ffe8e8 100%);
            padding: 12px;
            border-radius: 6px;
            font-weight: 700;
            border-left: 4px solid #e40754;
            margin-top: 8px;
        }

        .invoice-total-row.highlight .label {
            color: #e40754;
            font-size: 15px;
        }

        .invoice-total-row.highlight .value {
            color: #e40754;
            font-size: 15px;
            font-weight: 700;
        }

        .invoice-footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
            text-align: center;
            font-size: 12px;
            color: #999;
        }

        .invoice-modal-actions {
            padding: 20px 24px;
            border-top: 1px solid #e0e0e0;
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .invoice-btn {
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .invoice-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);
        }

        @keyframes slideInInvoice {
            from {
                opacity: 0;
                transform: scale(0.9) translateY(30px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        @media print {
            .invoice-modal-overlay,
            .invoice-modal-header,
            .invoice-modal-actions {
                display: none;
            }

            .invoice-modal-content {
                max-width: 100%;
                width: 100%;
                height: auto;
                max-height: none;
            }
        }

        @media (max-width: 768px) {
            .invoice-modal-content {
                width: 95%;
                max-height: 90vh;
            }

            .invoice-header {
                grid-template-columns: 80px 1fr;
            }

            .invoice-order-info {
                display: none;
            }

            .invoice-customer-section {
                grid-template-columns: 1fr;
            }

            .invoice-modal-body {
                padding: 20px;
            }

            .invoice-content {
                padding: 20px;
            }
        }
    </style>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    
    <script>
        let currentInvoiceData = null;

        function viewInvoice(orderId) {
            console.log('Loading invoice for order:', orderId);
            
            if (!orderId) {
                alert('Order ID is missing');
                return;
            }

            // Fetch order details and display invoice
            fetch('get_invoice_data.php?order_id=' + orderId)
                .then(response => {
                    console.log('Response status:', response.status);
                    if (!response.ok) {
                        throw new Error('HTTP error, status = ' + response.status);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Invoice data received:', data);
                    if (data.success) {
                        currentInvoiceData = data;
                        displayInvoice(data);
                        const modal = document.getElementById('invoiceModal');
                        if (modal) {
                            modal.style.display = 'flex';
                        } else {
                            console.error('Invoice modal not found');
                            alert('Invoice modal not found');
                        }
                    } else {
                        console.error('Error from server:', data.message);
                        alert('Error loading invoice data: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error fetching invoice:', error);
                    alert('Failed to load invoice. Please check console for details.');
                });
        }

        function displayInvoice(data) {
            console.log('Displaying invoice:', data);
            
            const invoiceContent = document.getElementById('invoiceContent');
            if (!invoiceContent) {
                console.error('Invoice content element not found');
                alert('Invoice display error: Element not found');
                return;
            }

            if (!data || !data.items || !data.restaurant || !data.order || !data.customer) {
                console.error('Invalid invoice data structure:', data);
                alert('Invoice data is incomplete');
                return;
            }
            
            const itemsHTML = data.items.map(item => `
                <tr>
                    <td style="width: 50px; text-align: center;">
                        <img src="${item.image || 'uploads/placeholder.png'}" alt="${item.name || 'Item'}" 
                             style="width: 45px; height: 45px; border-radius: 4px; object-fit: cover;" 
                             onerror="this.src='uploads/placeholder.png'">
                    </td>
                    <td class="invoice-item-name">${item.name || 'Item'}</td>
                    <td class="invoice-item-qty">${item.quantity || 0}</td>
                    <td class="invoice-item-price">₹${(item.price || 0).toFixed(2)}</td>
                    <td class="invoice-item-total">₹${((item.price || 0) * (item.quantity || 0)).toFixed(2)}</td>
                </tr>
            `).join('');

            const html = `
                <div class="invoice-content">
                    <div class="invoice-header">
                        <img src="${data.restaurant.logo || 'uploads/placeholder.png'}" alt="Logo" class="invoice-logo" onerror="this.src='uploads/placeholder.png'">
                        <div class="invoice-restaurant-info">
                            <h1 class="invoice-restaurant-name">${data.restaurant.name || 'Foodie Hunt'}</h1>
                            <p class="invoice-restaurant-tagline">${data.restaurant.tagline || 'Food & Drink'}</p>
                            <div class="invoice-restaurant-details">
                                <div><i class="fas fa-map-marker-alt"></i> ${data.restaurant.address || 'Address Not Available'}</div>
                                <div><i class="fas fa-phone"></i> ${data.restaurant.phone || 'N/A'}</div>
                                <div><i class="fas fa-envelope"></i> ${data.restaurant.email || 'N/A'}</div>
                            </div>
                        </div>
                        <div class="invoice-order-info">
                            <div class="invoice-order-number">Order #${data.order.order_id || 'N/A'}</div>
                            <div class="invoice-order-date">${data.order.created_at || 'N/A'}</div>
                            <div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #ddd; font-size: 11px; color: #e40754; font-weight: 600;">Status: ${data.order.status || 'Unknown'}</div>
                        </div>
                    </div>

                    <div class="invoice-customer-section">
                        <div class="invoice-customer-info">
                            <div class="invoice-section-title">Customer Information</div>
                            <div class="invoice-section-value">
                                <div><strong>${data.customer.name || 'Guest'}</strong></div>
                                <div>${data.customer.email || 'N/A'}</div>
                                <div>${data.customer.phone || 'N/A'}</div>
                            </div>
                        </div>
                        <div class="invoice-delivery-info">
                            <div class="invoice-section-title">Delivery Address</div>
                            <div class="invoice-section-value">
                                ${data.order.delivery_address || 'Address not provided'}
                            </div>
                        </div>
                    </div>

                    <div class="invoice-items">
                        <h3 class="invoice-section-title">Order Items</h3>
                        <table class="invoice-items-table">
                            <thead>
                                <tr>
                                    <th style="width: 50px; text-align: center;">Image</th>
                                    <th>Item Name</th>
                                    <th style="text-align: center;">Qty</th>
                                    <th style="text-align: right;">Price</th>
                                    <th style="text-align: right;">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${itemsHTML}
                            </tbody>
                        </table>
                    </div>

                    <div class="invoice-totals">
                        <div class="invoice-totals-content">
                            <div class="invoice-total-row">
                                <span class="label">Subtotal:</span>
                                <span class="value">₹${data.order.subtotal.toFixed(2)}</span>
                            </div>
                            <div class="invoice-total-row">
                                <span class="label">Delivery Fee:</span>
                                <span class="value">₹${data.order.delivery_fee.toFixed(2)}</span>
                            </div>
                            <div class="invoice-total-row highlight">
                                <span class="label">Total Amount:</span>
                                <span class="value">₹${data.order.total_amount.toFixed(2)}</span>
                            </div>
                        </div>
                    </div>

                    <div class="invoice-footer">
                        <p>Thank you for your order! Please keep this invoice for your records.</p>
                        <p style="margin-top: 12px; font-size: 11px;">Foodie Hunt © 2024 | www.foodiehunt.com</p>
                    </div>
                </div>
            `;

            invoiceContent.innerHTML = html;
        }

        function downloadInvoicePDF() {
            const element = document.getElementById('invoiceContent').querySelector('.invoice-content');
            const opt = {
                margin: 10,
                filename: 'invoice_' + currentInvoiceData.order.order_id + '.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2 },
                jsPDF: { orientation: 'portrait', unit: 'mm', format: 'a4' }
            };
            html2pdf().set(opt).from(element).save();
        }

        function printInvoice() {
            window.print();
        }

        function closeInvoiceModal() {
            document.getElementById('invoiceModal').style.display = 'none';
            currentInvoiceData = null;
        }

        // Close modal when clicking overlay
        document.addEventListener('click', function(e) {
            const modal = document.getElementById('invoiceModal');
            if (modal && (e.target === modal || e.target === modal.querySelector('.invoice-modal-overlay'))) {
                closeInvoiceModal();
            }
        });

        // Close with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeInvoiceModal();
            }
        });
        
        // Close cancellation modal when clicking overlay
        document.addEventListener('click', function(e) {
            const modal = document.getElementById('cancelConfirmModal');
            if (modal && (e.target === modal || e.target === modal.querySelector('.cancel-confirm-overlay'))) {
                closeCancelConfirmModal();
            }
        });
        
        // Close cancellation modal with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const modal = document.getElementById('cancelConfirmModal');
                if (modal && modal.classList.contains('show')) {
                    closeCancelConfirmModal();
                }
            }
        });
    </script>

    <!-- Cancellation Confirmation Modal -->
    <div id="cancelConfirmModal" class="cancel-confirm-modal">
        <div class="cancel-confirm-overlay"></div>
        <div class="cancel-confirm-content">
            <div class="cancel-confirm-header">
                <div class="cancel-confirm-title">
                    <i class="fas fa-exclamation-triangle"></i> Cancel Order
                </div>
                <button class="cancel-confirm-close" onclick="closeCancelConfirmModal()">&times;</button>
            </div>
            
            <div class="cancel-confirm-body">
                <div class="cancel-confirm-icon">
                    <i class="fas fa-question-circle"></i>
                </div>
                <h3>Are you sure you want to cancel this order?</h3>
                <p>Order #<strong id="cancelOrderNumber">00000</strong></p>
                <div class="cancel-confirm-warning">
                    <i class="fas fa-info-circle"></i>
                    <span>This action cannot be undone. You will receive a refund to your original payment method.</span>
                </div>
            </div>

            <div class="cancel-confirm-actions">
                <button class="cancel-btn dismiss-btn" onclick="closeCancelConfirmModal()">
                    <i class="fas fa-times"></i> Keep Order
                </button>
                <button class="cancel-btn confirm-btn" id="confirmCancelBtn" onclick="confirmCancelOrder()">
                    <i class="fas fa-trash"></i> Yes, Cancel Order
                </button>
            </div>
        </div>
    </div>

    <style>
        .cancel-confirm-modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 10002;
            display: none;
            align-items: center;
            justify-content: center;
        }

        .cancel-confirm-modal.show {
            display: flex;
        }

        .cancel-confirm-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(4px);
            animation: fadeInOverlay 0.3s ease-out;
        }

        .cancel-confirm-content {
            position: relative;
            background: white;
            border-radius: 16px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.35);
            width: 90%;
            max-width: 480px;
            animation: slideInCancel 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .cancel-confirm-header {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
            padding: 24px;
            border-radius: 16px 16px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .cancel-confirm-title {
            font-size: 20px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .cancel-confirm-close {
            background: none;
            border: none;
            color: white;
            font-size: 32px;
            cursor: pointer;
            padding: 0;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            line-height: 1;
        }

        .cancel-confirm-close:hover {
            transform: scale(1.15) rotate(90deg);
            opacity: 0.8;
        }

        .cancel-confirm-body {
            padding: 40px 30px;
            text-align: center;
        }

        .cancel-confirm-icon {
            font-size: 70px;
            color: #e74c3c;
            margin-bottom: 20px;
            display: block;
            animation: bounceIcon 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        }

        .cancel-confirm-body h3 {
            margin: 0 0 12px 0;
            color: #2c3e50;
            font-size: 22px;
            font-weight: 700;
        }

        .cancel-confirm-body p {
            margin: 0 0 24px 0;
            color: #7f8c8d;
            font-size: 15px;
            line-height: 1.5;
        }

        .cancel-confirm-body p strong {
            color: #e74c3c;
            font-weight: 600;
        }

        .cancel-confirm-warning {
            background: linear-gradient(135deg, rgba(231, 76, 60, 0.1) 0%, rgba(192, 57, 43, 0.1) 100%);
            padding: 16px;
            border-radius: 10px;
            margin: 20px 0 0 0;
            border-left: 4px solid #e74c3c;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #2c3e50;
            font-size: 14px;
            line-height: 1.5;
        }

        .cancel-confirm-warning i {
            color: #e74c3c;
            font-size: 16px;
            flex-shrink: 0;
        }

        .cancel-confirm-actions {
            display: flex;
            gap: 12px;
            padding: 24px;
            border-top: 1px solid #e0e0e0;
            justify-content: center;
            flex-wrap: wrap;
        }

        .cancel-btn {
            padding: 12px 28px;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
            min-width: 140px;
            justify-content: center;
        }

        .cancel-btn.dismiss-btn {
            background: #ecf0f1;
            color: #7f8c8d;
            border: 2px solid #bdc3c7;
        }

        .cancel-btn.dismiss-btn:hover {
            background: #d5dbdb;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .cancel-btn.dismiss-btn:active {
            transform: translateY(0);
        }

        .cancel-btn.confirm-btn {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            border: none;
        }

        .cancel-btn.confirm-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(231, 76, 60, 0.35);
        }

        .cancel-btn.confirm-btn:active {
            transform: translateY(0);
        }

        .cancel-btn.confirm-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        @keyframes bounceIcon {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.1);
            }
        }

        @keyframes slideInCancel {
            from {
                opacity: 0;
                transform: scale(0.85) translateY(40px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(400px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes slideOut {
            from {
                opacity: 1;
                transform: translateX(0);
            }
            to {
                opacity: 0;
                transform: translateX(400px);
            }
        }

        @media (max-width: 768px) {
            .cancel-confirm-content {
                width: 92%;
                max-width: 450px;
            }

            .cancel-confirm-header {
                padding: 20px;
            }

            .cancel-confirm-title {
                font-size: 18px;
            }

            .cancel-confirm-body {
                padding: 30px 20px;
            }

            .cancel-confirm-body h3 {
                font-size: 20px;
            }

            .cancel-btn {
                padding: 10px 20px;
                font-size: 14px;
                min-width: 130px;
            }

            .cancel-confirm-actions {
                padding: 20px;
                gap: 10px;
            }
        }

        /* ===== RIDER TRACKING STYLES ===== */
        .rider-tracking-section {
            margin: 20px 0;
            padding: 15px 0;
            border-top: 1px solid #e0e0e0;
            border-bottom: 1px solid #e0e0e0;
        }

        .rider-tracking-card {
            background: linear-gradient(135deg, #f5f7fa 0%, #fafbfc 100%);
            border-radius: 12px;
            padding: 18px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        }

        .rider-header {
            margin-bottom: 18px;
            padding-bottom: 18px;
            border-bottom: 2px solid rgba(228, 7, 84, 0.1);
        }

        .rider-profile-section {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .rider-profile-img {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #e40754;
            box-shadow: 0 2px 8px rgba(228, 7, 84, 0.2);
        }

        .rider-avatar-placeholder {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: linear-gradient(135deg, #e40754, #d32f4f);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            color: white;
            border: 3px solid #e40754;
            box-shadow: 0 2px 8px rgba(228, 7, 84, 0.2);
        }

        .rider-name-section {
            flex: 1;
        }

        .rider-name {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
            color: #2c3e50;
            line-height: 1;
            margin-bottom: 6px;
        }

        .rider-rating {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 14px;
            color: #f39c12;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .rider-rating i {
            font-size: 13px;
        }

        .rider-detail-item {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: #7f8c8d;
            margin-bottom: 4px;
        }

        .rider-detail-item i {
            color: #e40754;
            font-size: 12px;
        }

        .rider-details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 12px;
            margin-bottom: 15px;
        }

        .detail-box {
            background: white;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid rgba(228, 7, 84, 0.1);
            text-align: center;
            transition: all 0.3s ease;
        }

        .detail-box:hover {
            border-color: #e40754;
            box-shadow: 0 2px 6px rgba(228, 7, 84, 0.1);
        }

        .detail-box label {
            display: block;
            font-size: 11px;
            color: #7f8c8d;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 6px;
        }

        .detail-box label i {
            margin-right: 4px;
            color: #e40754;
        }

        .detail-box .detail-value {
            font-size: 16px;
            font-weight: 700;
            color: #2c3e50;
        }

        .detail-value.status-available {
            color: #27ae60;
        }

        .detail-value.status-busy {
            color: #f39c12;
        }

        .detail-value.status-offline {
            color: #e74c3c;
        }

        .rider-location {
            background: white;
            padding: 12px;
            border-radius: 8px;
            border-left: 4px solid #e40754;
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 15px;
            font-size: 14px;
            color: #2c3e50;
        }

        .rider-location i {
            color: #e40754;
            font-size: 16px;
            flex-shrink: 0;
        }

        .rider-actions {
            display: flex;
            gap: 10px;
        }

        .modal-btn-contact,
        .modal-btn-track {
            flex: 1;
            padding: 12px 16px;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s ease;
            color: white;
        }

        .modal-btn-contact {
            background: linear-gradient(135deg, #3498db, #2980b9);
        }

        .modal-btn-contact:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
        }

        .modal-btn-track {
            background: linear-gradient(135deg, #27ae60, #229954);
        }

        .modal-btn-track:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(39, 174, 96, 0.3);
        }

        @media (max-width: 768px) {
            .rider-profile-section {
                flex-direction: column;
                text-align: center;
            }

            .rider-details-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .rider-actions {
                flex-direction: column;
            }

            .modal-btn-contact,
            .modal-btn-track {
                width: 100%;
            }
        }
    </style>
</body>
</html>