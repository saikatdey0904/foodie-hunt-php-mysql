<?php
    // Include session initialization and validation
    include 'session_init.php';
    
    // Validate admin session - redirects to login if invalid
    checkAdminSession();
    
    // Include database connection if not already included
    if (!isset($conn)) {
        include 'db_connect.php';
    }

    /* =========================================
       ENSURE delivery_status COLUMN EXISTS
       ========================================= */
    // Check if delivery_status column exists, create if missing
    $checkCol = "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'delivery_status'";
    $colResult = $conn->query($checkCol);
    if (!$colResult || $colResult->num_rows === 0) {
        // Column doesn't exist, create it
        $conn->query("ALTER TABLE orders ADD COLUMN delivery_status VARCHAR(100) DEFAULT 'Order Placed'");
        // Sync existing data from status column if it exists
        $conn->query("UPDATE orders SET delivery_status = status WHERE status IS NOT NULL AND delivery_status IS NULL");
    }

    /* =========================================
       🔄 AUTO DELIVERY STATUS (1 HOUR SYSTEM)
       ========================================= */
    $autoStatusSql = "
    UPDATE orders
    SET delivery_status = CASE
        WHEN TIMESTAMPDIFF(MINUTE, created_at, NOW()) < 10 THEN 'Order Placed'
        WHEN TIMESTAMPDIFF(MINUTE, created_at, NOW()) < 25 THEN 'Preparing Food'
        WHEN TIMESTAMPDIFF(MINUTE, created_at, NOW()) < 40 THEN 'Picked Up'
        WHEN TIMESTAMPDIFF(MINUTE, created_at, NOW()) < 60 THEN 'Out for Delivery'
        ELSE 'Delivered'
    END
    WHERE delivery_status NOT IN ('Delivered', 'Cancelled')
    ";
    $conn->query($autoStatusSql);

    /* =========================================
       INITIALIZE RATING SYSTEM
       ========================================= */
    // Create order_ratings table if it doesn't exist
    $checkRatingsTable = "SHOW TABLES LIKE 'order_ratings'";
    $ratingsResult = $conn->query($checkRatingsTable);
    if (!$ratingsResult || $ratingsResult->num_rows === 0) {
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

    /* =========================================
       INITIALIZE ORDER-LEVEL RATINGS TABLE
       ========================================= */
    $checkOrderRatingsTable = "SHOW TABLES LIKE 'order_delivery_ratings'";
    $orderRatingsResult = $conn->query($checkOrderRatingsTable);
    if (!$orderRatingsResult || $orderRatingsResult->num_rows === 0) {
        // Create order-level ratings table (one rating per order)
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

    /* =========================================
       ENSURE RIDER TRACKING SYSTEM
       ========================================= */
    // Check if rider_id column exists in orders table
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

    /* =========================================
       GET ALL ORDERS DATA
       ========================================= */
    $all_orders_sql = "SELECT o.id, o.order_id, o.delivery_status, o.total_amount, o.created_at, o.rider_id, u.name as customer_name, u.email, u.phone, odr.rating as order_rating FROM orders o LEFT JOIN users u ON o.user_id = u.id LEFT JOIN order_delivery_ratings odr ON o.id = odr.order_id ORDER BY o.created_at DESC";
    $all_orders_result = $conn->query($all_orders_sql);

    // Get count of new/pending orders
    $new_orders_sql = "SELECT COUNT(*) as new_orders_count FROM orders WHERE delivery_status = 'Order Placed' OR delivery_status = 'pending'";
    $new_orders_result = $conn->query($new_orders_sql);
    $new_orders_count = ($new_orders_result && $new_orders_result->num_rows > 0) ? $new_orders_result->fetch_assoc()['new_orders_count'] : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Orders - Foodie Hunt Admin</title>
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
                <li><a href="all_orders.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'all_orders.php') ? 'class="active"' : ''; ?> style="color: #e40754;"><i class="fas fa-shopping-bag"></i> All Orders <?php if ($new_orders_count > 0): ?><span class="order-badge"><?php echo $new_orders_count; ?></span><?php endif; ?></a></li>
                <li><a href="riders.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'riders.php') ? 'class="active"' : ''; ?>><i class="fas fa-motorcycle"></i> Our Riders</a></li>
                <li><a href="hero-editor.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'hero-editor.php') ? 'class="active"' : ''; ?>><i class="fas fa-image"></i> Hero Editor</a></li>
                <li><a href="menu-editor.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'menu-editor.php') ? 'class="active"' : ''; ?>><i class="fas fa-utensils"></i> Menu Editor</a></li>
                <li><a href="gallery-editor.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'gallery-editor.php') ? 'class="active"' : ''; ?>><i class="fas fa-images"></i> Gallery Editor</a></li>
            </ul>
        </nav>

        <main class="admin-content">
            <?php $page_title = 'All Orders'; include 'admin-navbar.php'; ?>

            <div class="orders-content">
                <div id="order-alert" class="alert" aria-live="polite"></div>

                <!-- Statistics Cards (reused from riders.php layout) -->
                <?php
                // Calculate statistics
                $total_orders = $conn->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
                $pending_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE delivery_status = 'Order Placed' OR status = 'pending'")->fetch_assoc()['count'];
                $delivered_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status = 'delivered' OR delivery_status = 'Delivered'")->fetch_assoc()['count'];
                $total_revenue = $conn->query("SELECT SUM(total_amount) as revenue FROM orders")->fetch_assoc()['revenue'];
                ?>
                <div class="stats-grid">
                    <div class="stat-card">
                        <i class="fas fa-shopping-bag"></i>
                        <h3><?php echo $total_orders; ?></h3>
                        <p>Total Orders</p>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-hourglass-half"></i>
                        <h3><?php echo $pending_orders; ?></h3>
                        <p>Pending Orders</p>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-truck"></i>
                        <h3><?php echo $delivered_orders; ?></h3>
                        <p>Delivered Orders</p>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-rupee-sign"></i>
                        <h3>₹<?php echo number_format($total_revenue ?? 0, 0); ?></h3>
                        <p>Total Revenue</p>
                    </div>
                </div>

                <!-- Orders Table -->
                <div class="orders-table-container">
                    <table class="orders-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Status</th>
                                <th>Amount</th>
                                <th>Rating</th>
                                <th>Order Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            if ($all_orders_result && $all_orders_result->num_rows > 0) {
                                while ($order = $all_orders_result->fetch_assoc()) {
                                    $status = strtolower($order['delivery_status'] ?? 'pending');
                                    $status_badge_class = 'status-pending';
                                    
                                    if (strpos($status, 'pending') !== false || strpos($status, 'placed') !== false) $status_badge_class = 'status-pending';
                                    elseif (strpos($status, 'confirmed') !== false) $status_badge_class = 'status-confirmed';
                                    elseif (strpos($status, 'preparing') !== false || strpos($status, 'food') !== false) $status_badge_class = 'status-preparing';
                                    elseif (strpos($status, 'delivery') !== false || strpos($status, 'way') !== false || strpos($status, 'pickup') !== false) $status_badge_class = 'status-on-the-way';
                                    elseif (strpos($status, 'delivered') !== false) $status_badge_class = 'status-delivered';
                            ?>
                            <tr id="order-row-<?php echo $order['id']; ?>">
                                <td><strong>#<?php echo htmlspecialchars($order['order_id'] ?? 'N/A'); ?></strong></td>
                                <td><?php echo htmlspecialchars($order['customer_name'] ?? 'N/A'); ?></td>
                                <td>
                                    <span class="order-status-badge <?php echo $status_badge_class; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $order['delivery_status'] ?? 'Pending')); ?>
                                    </span>
                                </td>
                                <td><strong>₹<?php echo number_format($order['total_amount'] ?? 0, 2); ?></strong></td>
                                <td>
                                    <?php 
                                    $order_rating = intval($order['order_rating'] ?? 0);
                                    if ($order_rating > 0) {
                                        // Display read-only filled stars only for rated orders
                                        echo '<span style="color: #e40754; font-size: 14px; letter-spacing: 2px;" title="' . $order_rating . ' star' . ($order_rating > 1 ? 's' : '') . '">';
                                        for ($i = 1; $i <= 5; $i++) {
                                            echo ($i <= $order_rating) ? '★' : '☆';
                                        }
                                        echo '</span> <span style="color: #666; font-weight: 600; font-size: 12px;">' . $order_rating . '</span>';
                                    } else {
                                        // No rating for this order
                                        echo '<span style="color: #bbb; font-size: 12px;">—</span>';
                                    }
                                    ?>
                                </td>
                                <td><?php echo date('M d, Y h:i A', strtotime($order['created_at'] ?? 'now')); ?></td>
                                <td>
                                    <button class="approve-btn" data-order-id="<?php echo $order['id']; ?>" data-action="approve" onclick="approveOrder(<?php echo $order['id']; ?>)">
                                        <i class="fas fa-check-circle"></i> Approve
                                    </button>
                                    <button class="approve-btn" data-order-id="<?php echo $order['id']; ?>" data-action="assign" onclick="assignRider(<?php echo $order['id']; ?>, '<?php echo htmlspecialchars($order['customer_name'] ?? 'Customer'); ?>')" style="background: linear-gradient(135deg, #ff6b9d 0%, #ff4757 100%);">
                                        <i class="fas fa-motorcycle"></i> Assign Rider
                                    </button>
                                    <button class="details-btn" data-order-id="<?php echo $order['id']; ?>" data-action="details" onclick="viewOrderDetails(<?php echo $order['id']; ?>)">
                                        <i class="fas fa-eye"></i> Details
                                    </button>
                                    <button class="delete-btn" data-order-id="<?php echo $order['id']; ?>" data-action="delete" onclick="deleteOrder(<?php echo $order['id']; ?>)">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </td>
                            </tr>
                            <?php 
                                }
                            } else {
                                echo '<tr><td colspan="6" style="text-align:center; padding: 20px; color: #999;">No orders found</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Modal instances (created on demand)
        let approveOrderId = null;
        let deleteOrderId = null;
        let currentAssignOrderId = null;

        function showOrderAlert(message, type = 'success') {
            const alertDiv = document.getElementById('order-alert');
            alertDiv.textContent = message;
            alertDiv.className = 'alert alert-' + (type === 'success' ? 'success' : 'danger');
            setTimeout(() => { 
                alertDiv.className = 'alert';
                alertDiv.textContent = '';
            }, 4000);
        }

        // --- Approve flow: open confirmation modal ---
        function approveOrder(orderId) {
            approveOrderId = orderId;
            const modalEl = document.getElementById('approveModal');
            if (modalEl) {
                const bs = new bootstrap.Modal(modalEl);
                bs.show();
            }
        }

        function performApprove() {
            if (!approveOrderId) return;
            const modalEl = document.getElementById('approveModal');
            const confirmBtn = modalEl.querySelector('.confirm-approve-btn');
            confirmBtn.disabled = true;
            confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Approving...';

            fetch('approve_order.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'order_id=' + encodeURIComponent(approveOrderId)
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showOrderAlert('Order approved! Customer notified automatically.', 'success');
                    const orderRow = document.getElementById('order-row-' + approveOrderId);
                    if (orderRow) {
                        const statusCell = orderRow.querySelector('td:nth-child(3)');
                        if (statusCell) {
                            statusCell.innerHTML = '<span class="order-status-badge status-confirmed"><i class="fas fa-check-circle"></i> Confirmed</span>';
                        }
                        const approveBtn = orderRow.querySelector('button[data-action="approve"]');
                        if (approveBtn) {
                            approveBtn.innerHTML = '<i class="fas fa-check-circle"></i> Approved';
                            approveBtn.disabled = true;
                            approveBtn.style.opacity = '0.6';
                            approveBtn.style.cursor = 'default';
                        }
                    }
                    const bs = bootstrap.Modal.getInstance(modalEl);
                    if (bs) bs.hide();
                } else {
                    showOrderAlert('Error: ' + (data.message || 'Unable to approve'), 'error');
                }
            })
            .catch(err => {
                console.error(err);
                showOrderAlert('Failed to approve order', 'error');
            })
            .finally(() => {
                confirmBtn.disabled = false;
                confirmBtn.innerHTML = '<i class="fas fa-check-circle"></i> Approve';
                approveOrderId = null;
            });
        }

        // --- Delete flow: open confirmation modal ---
        function deleteOrder(orderId) {
            deleteOrderId = orderId;
            const modalEl = document.getElementById('deleteModal');
            if (modalEl) {
                const bs = new bootstrap.Modal(modalEl);
                bs.show();
            }
        }

        function performDelete() {
            if (!deleteOrderId) return;
            const modalEl = document.getElementById('deleteModal');
            const confirmBtn = modalEl.querySelector('.confirm-delete-btn');
            confirmBtn.disabled = true;
            confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';

            fetch('delete_order.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'order_id=' + encodeURIComponent(deleteOrderId)
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const orderRow = document.getElementById('order-row-' + deleteOrderId);
                    if (orderRow) orderRow.remove();
                    showOrderAlert('Order deleted successfully!', 'success');
                    const bs = bootstrap.Modal.getInstance(modalEl);
                    if (bs) bs.hide();
                } else {
                    showOrderAlert('Error: ' + (data.message || 'Failed to delete order'), 'error');
                }
            })
            .catch(err => {
                console.error(err);
                showOrderAlert('Failed to delete order', 'error');
            })
            .finally(() => {
                confirmBtn.disabled = false;
                confirmBtn.innerHTML = '<i class="fas fa-trash"></i> Delete';
                deleteOrderId = null;
            });
        }

        // --- Assign Rider: reuse existing logic but show bootstrap modal ---
        function assignRider(orderId, customerName) {
            currentAssignOrderId = orderId;
            const modalEl = document.getElementById('assignRiderModal');
            if (!modalEl) return;

            // set placeholders
            document.getElementById('assignOrderId').textContent = orderId;
            document.getElementById('assignCustomerName').textContent = customerName;
            document.getElementById('assignCustomerAddress').textContent = 'Loading address...';
            document.getElementById('riderInstruction').textContent = 'Please select a rider';
            document.getElementById('ridersContainer').innerHTML = '<div class="p-3 text-muted">Loading riders...</div>';

            const bs = new bootstrap.Modal(modalEl);
            bs.show();

            // Fetch order address
            fetch('get_order_details.php?order_id=' + orderId)
                .then(resp => resp.json())
                .then(data => {
                    if (data.success && data.order) {
                        const addr = data.order.address || data.order.delivery_address || data.order.customer_address || '';
                        document.getElementById('assignCustomerAddress').textContent = addr || 'Address not available';
                    } else {
                        document.getElementById('assignCustomerAddress').textContent = 'Address not available';
                    }
                })
                .catch(err => {
                    console.error('Error fetching order address:', err);
                    document.getElementById('assignCustomerAddress').textContent = 'Address not available';
                });

            // Fetch and populate riders
            const container = document.getElementById('ridersContainer');
            fetch('get_available_riders.php?order_id=' + orderId)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.riders && data.riders.length) {
                        container.innerHTML = '';
                        data.riders.forEach((rider, idx) => {
                            const card = document.createElement('div');
                            card.className = 'd-flex align-items-center gap-3 p-2 mb-2 border rounded bg-white rider-card';
                            card.dataset.riderId = rider.id;

                            const img = document.createElement('img');
                            const prof = rider.profile_image || rider.profile_photo || rider.profile || rider.profile_photo_path || '';
                            img.src = prof ? ('../' + prof) : '../uploads/admin_profiles/default.png';
                            img.alt = rider.name || 'Rider';
                            img.className = 'rounded-circle';
                            img.style.width = '48px'; img.style.height = '48px'; img.style.objectFit = 'cover';

                            const info = document.createElement('div');
                            info.className = 'flex-grow-1';
                            info.innerHTML = '<div class="fw-semibold text-dark">' + (rider.name || 'Rider') + '</div>' +
                                             '<div class="text-muted small mt-1">' + (rider.bike_number ? rider.bike_number + ' • ' : '') + (rider.total_deliveries ? rider.total_deliveries + ' deliveries' : '') + '</div>';

                            const radioWrap = document.createElement('div');
                            radioWrap.innerHTML = '<input type="radio" name="selectedRider" value="' + rider.id + '">';

                            card.appendChild(img);
                            card.appendChild(info);
                            card.appendChild(radioWrap);

                            card.addEventListener('click', function() {
                                const r = this.querySelector('input[type=radio]');
                                if (r) r.checked = true;
                                document.getElementById('riderInstruction').textContent = '';
                                document.querySelectorAll('.rider-card').forEach(c => c.classList.remove('shadow-sm'));
                                this.classList.add('shadow-sm');
                            });

                            container.appendChild(card);

                            if (idx === 0) {
                                const firstRadio = card.querySelector('input[type=radio]');
                                if (firstRadio) {
                                    firstRadio.checked = true;
                                    card.classList.add('shadow-sm');
                                    document.getElementById('riderInstruction').textContent = '';
                                }
                            }
                        });
                    } else {
                        container.innerHTML = '<div class="p-3 text-muted">No riders available</div>';
                        document.getElementById('riderInstruction').textContent = 'No riders available';
                    }
                })
                .catch(error => {
                    console.error('Error fetching riders:', error);
                    container.innerHTML = '<div class="p-3 text-danger">Error loading riders</div>';
                    document.getElementById('riderInstruction').textContent = 'Error loading riders';
                });
        }

        function submitRiderAssignment() {
            const checked = document.querySelector('input[name="selectedRider"]:checked');
            if (!checked) {
                const instr = document.getElementById('riderInstruction');
                if (instr) {
                    instr.textContent = 'Please select a rider';
                    instr.scrollIntoView({behavior: 'smooth', block: 'center'});
                } else {
                    alert('Please select a rider');
                }
                return;
            }
            const riderId = checked.value;
            const btn = document.getElementById('assignSubmitBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Assigning...';

            fetch('assign_rider.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'order_id=' + encodeURIComponent(currentAssignOrderId) + '&rider_id=' + encodeURIComponent(riderId)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const modalEl = document.getElementById('assignRiderModal');
                    const bs = bootstrap.Modal.getInstance(modalEl);
                    if (bs) bs.hide();
                    showOrderAlert('Rider assigned successfully!', 'success');
                    setTimeout(() => { location.reload(); }, 1200);
                } else {
                    alert('Error: ' + (data.message || 'Failed to assign rider'));
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-motorcycle"></i> Assign Rider';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to assign rider');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-motorcycle"></i> Assign Rider';
            });
        }

        // --- Details: populate and show modal ---
        function viewOrderDetails(orderId) {
            fetch('get_order_details.php?order_id=' + orderId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        populateDetailsModal(data);
                        const modalEl = document.getElementById('orderDetailsModal');
                        const bs = new bootstrap.Modal(modalEl);
                        bs.show();
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        function populateDetailsModal(data) {
            const body = document.getElementById('orderDetailsBody');
            if (!body) return;

            const itemsHTML = data.items.map(item => {
                let ratingHTML = '';
                if (item.average_rating > 0) {
                    ratingHTML = `<div class="small mt-2" style="color:#27ae60; font-weight:600;">
                        <i class="fas fa-star" style="color:#ffc107;"></i> ${item.average_rating.toFixed(1)} (${item.rating_count} ${item.rating_count === 1 ? 'rating' : 'ratings'})
                    </div>`;
                }
                return `
                <div class="d-flex gap-3 align-items-flex-start mb-3 p-2 rounded" style="background:#f8f9fa; border-left:4px solid #e40754;">
                    <img src="../uploads/${item.image}" alt="${item.name}" style="width:70px; height:70px; object-fit:cover; border-radius:6px;">
                    <div class="flex-grow-1">
                        <div class="fw-semibold text-dark">${item.name}</div>
                        <div class="small text-muted mt-1"><i class="fas fa-barcode"></i> ID: #${item.id}</div>
                        <div class="small text-muted mt-1"><strong>Qty:</strong> ${item.quantity}</div>
                        ${ratingHTML}
                    </div>
                    <div class="text-end fw-bold text-danger">₹${(item.price * item.quantity).toFixed(2)}</div>
                </div>
            `}).join('');

            body.innerHTML = `
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center p-3 rounded-top" style="background:linear-gradient(135deg,#e40754 0%,#d32f4f 100%); color:white;">
                        <div>
                            <div class="fw-bold">Order Details</div>
                            <div class="small opacity-75">Order #${data.order.order_id}</div>
                        </div>
                        <div>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                    </div>
                </div>
                <div class="p-3" style="max-height:60vh; overflow:auto;">
                    <div class="mb-3 p-3 rounded" style="background:#f8f9fa; border-left:4px solid #27ae60;">
                        <div class="d-grid" style="grid-template-columns:1fr 1fr; grid-auto-flow:column; gap:12px;">
                            <div>
                                <div class="small text-muted text-uppercase">Date & Time</div>
                                <div class="fw-semibold text-dark">${data.order.formatted_date}</div>
                            </div>
                            <div>
                                <div class="small text-muted text-uppercase">Status</div>
                                <div class="fw-semibold text-danger">${data.order.status}</div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="fw-bold text-dark text-uppercase small mb-2"><i class="fas fa-shopping-bag"></i> Items</div>
                        ${itemsHTML}
                    </div>

                    <div class="p-3 rounded" style="background:linear-gradient(135deg,#fff5f5 0%,#fff9f9 100%); border-left:4px solid #e40754;">
                        <div class="d-flex justify-content-between mb-2 small"><span>Subtotal</span><span>₹${data.order.subtotal.toFixed(2)}</span></div>
                        <div class="d-flex justify-content-between mb-2 small"><span>Delivery Fee</span><span>₹${data.order.delivery_fee.toFixed(2)}</span></div>
                        <div class="d-flex justify-content-between fw-bold text-danger"><span>Total</span><span>₹${data.order.total_amount.toFixed(2)}</span></div>
                    </div>
                </div>
            `;
        }

        // --- View Ratings ---
        function viewOrderRatings(orderId, orderNumber) {
            const modalEl = document.getElementById('ratingsModal');
            const ratingsList = document.getElementById('ratingsList');
            
            if (!modalEl || !ratingsList) return;

            // Show loading state
            ratingsList.innerHTML = '<div class="text-center p-4"><i class="fas fa-spinner fa-spin"></i> Loading ratings...</div>';
            
            fetch('get_order_ratings.php?order_id=' + orderId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayRatings(data);
                        const bs = new bootstrap.Modal(modalEl);
                        bs.show();
                    } else {
                        ratingsList.innerHTML = '<div class="alert alert-warning"><i class="fas fa-info-circle"></i> ' + (data.message || 'No ratings found') + '</div>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    ratingsList.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> Error loading ratings</div>';
                });
        }

        function displayRatings(data) {
            const ratingsList = document.getElementById('ratingsList');
            const ratingHeader = document.getElementById('ratingHeader');
            
            if (!ratingsList || !ratingHeader) return;

            // Update header with average rating
            const avgRating = parseFloat(data.average_rating || 0);
            const totalRatings = parseInt(data.total_ratings || 0);
            const stars = '⭐'.repeat(Math.round(avgRating)) + '☆'.repeat(5 - Math.round(avgRating));
            
            ratingHeader.innerHTML = `
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="m-0">Customer Ratings & Reviews</h5>
                        <small class="text-muted">Order #${data.order_id}</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="mt-3 p-3 rounded" style="background:#fff9e6; border-left:4px solid #f39c12;">
                    <div class="d-flex align-items-center gap-3">
                        <div style="font-size:32px; color:#f39c12; font-weight:bold;">${avgRating > 0 ? avgRating.toFixed(1) : 'N/A'}</div>
                        <div>
                            <div style="font-size:18px; color:#f39c12;">★★★★★</div>
                            <div class="small text-muted">${totalRatings} ${totalRatings === 1 ? 'rating' : 'ratings'}</div>
                        </div>
                    </div>
                </div>
            `;

            if (totalRatings === 0) {
                ratingsList.innerHTML = '<div class="alert alert-info m-3"><i class="fas fa-info-circle"></i> No ratings yet for this order</div>';
                return;
            }

            // Display each rating
            const ratingsHTML = data.ratings.map(rating => {
                const stars = '⭐'.repeat(rating.rating) + '☆'.repeat(5 - rating.rating);
                const date = new Date(rating.created_at).toLocaleDateString('en-IN', { 
                    year: 'numeric', 
                    month: 'short', 
                    day: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                });
                
                return `
                    <div class="p-3 mb-2 rounded" style="background:#f8f9fa; border-left:4px solid ${rating.rating >= 4 ? '#27ae60' : rating.rating >= 3 ? '#f39c12' : '#e74c3c'};">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <div class="fw-semibold text-dark">${rating.customer_name || 'Anonymous'}</div>
                                <div class="small text-muted">${rating.customer_email || ''}</div>
                            </div>
                            <div style="font-size:18px; color:#f39c12;">${stars}</div>
                        </div>
                        <div class="mb-2">
                            <span class="badge" style="background:${rating.rating >= 4 ? '#27ae60' : rating.rating >= 3 ? '#f39c12' : '#e74c3c'}; color:white;">
                                ${rating.rating} / 5 stars
                            </span>
                        </div>
                        <div class="mb-2">
                            <strong class="text-primary">${rating.item_name}</strong>
                        </div>
                        ${rating.review ? `
                            <div class="small text-dark" style="margin:8px 0; line-height:1.5;">
                                <em>"${rating.review}"</em>
                            </div>
                        ` : ''}
                        <div class="small text-muted mt-2"><i class="fas fa-calendar"></i> ${date}</div>
                    </div>
                `;
            }).join('');

            ratingsList.innerHTML = ratingsHTML;
        }
    </script>

    <!-- Approve Confirmation Modal -->
    <div class="modal fade" id="approveModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header border-0">
            <h5 class="modal-title">Approve Order</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <p>Are you sure you want to approve this order and notify the customer?</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="button" class="btn btn-primary confirm-approve-btn" onclick="performApprove()"><i class="fas fa-check-circle"></i> Approve</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header border-0">
            <h5 class="modal-title">Delete Order</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <p>Are you sure you want to delete this order? This action cannot be undone.</p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="button" class="btn btn-danger confirm-delete-btn" onclick="performDelete()"><i class="fas fa-trash"></i> Delete</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Assign Rider Modal -->
    <div class="modal fade" id="assignRiderModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title"><i class="fas fa-motorcycle"></i> Assign Delivery Rider</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
                <p class="mb-1"><strong>Order ID:</strong> <span id="assignOrderId"></span></p>
                <p class="mb-1"><strong>Customer:</strong> <span id="assignCustomerName"></span></p>
                <p class="mb-0"><strong>Delivery Address:</strong> <span id="assignCustomerAddress">Loading address...</span></p>
            </div>

            <div class="mb-3">
                <label class="form-label">Select Rider *</label>
                <div id="riderInstruction" class="text-danger small mb-2">Please select a rider</div>
                <div id="ridersContainer" class="d-flex flex-column gap-2" style="max-height:280px; overflow:auto;"></div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button id="assignSubmitBtn" type="button" class="btn btn-primary" onclick="submitRiderAssignment()"><i class="fas fa-motorcycle"></i> Assign Rider</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Order Details Modal -->
    <div class="modal fade" id="orderDetailsModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
          <div class="modal-body p-0">
            <div id="orderDetailsBody"></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Ratings Modal -->
    <div class="modal fade" id="ratingsModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
          <div class="modal-header border-0 pb-0">
            <div id="ratingHeader" style="width:100%;"></div>
          </div>
          <div class="modal-body" style="max-height:60vh; overflow-y:auto;">
            <div id="ratingsList"></div>
          </div>
        </div>
      </div>
    </div>

</body>
</html>
