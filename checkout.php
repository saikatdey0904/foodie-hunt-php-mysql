<?php
session_start();
date_default_timezone_set('Asia/Kolkata'); // Set timezone to Kolkata (IST)
include 'admin/db_connect.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: auth-form.php');
    exit;
}

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

// Handle add from GET
if (isset($_GET['add'])) {
    $item_id = intval($_GET['add']);
    
    // Get item from database
    $stmt = $conn->prepare('SELECT id, name, price, image FROM menu_items WHERE id = ?');
    if ($stmt === false) {
        die('Prepare failed: ' . $conn->error);
    }
    $stmt->bind_param('i', $item_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $item = $result->fetch_assoc();
    $stmt->close();
    
    if ($item) {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = array();
        }
        
        if (isset($_SESSION['cart'][$item_id])) {
            $_SESSION['cart'][$item_id]['quantity'] += 1;
        } else {
            $_SESSION['cart'][$item_id] = array(
                'id' => $item['id'],
                'name' => $item['name'],
                'price' => $item['price'],
                'image' => $item['image'],
                'quantity' => 1
            );
        }
    }
}

// Handle place order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'place_order') {
        // Check if cart has items or create from database
        if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
            // If cart is empty, return error
            echo json_encode([
                'success' => false,
                'message' => 'Your cart is empty. Please add items before checking out.'
            ]);
            exit;
        }

        $user_id = $_SESSION['user_id'];
        $payment_method = isset($_POST['payment_method']) ? trim($_POST['payment_method']) : 'cod';
        $delivery_address = isset($_POST['delivery_address']) ? trim($_POST['delivery_address']) : '';
        $payment_id = isset($_POST['payment_id']) ? trim($_POST['payment_id']) : NULL;
        
        // Calculate total
        $subtotal = 0;
        $delivery_fee = 30;
        
        foreach ($_SESSION['cart'] as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }
        
        $grand_total = $subtotal + $delivery_fee;
        // Generate order timestamp in Asia/Kolkata timezone
        // This time will be displayed for all items in the order
        $order_time = date('Y-m-d H:i:s');
        $delivery_status = 'Order Placed';
        
        // Generate unique order_id (format: DELX + 4 digit number)
        // Ensures each order gets a unique ID like DELX1234, DELX5678, etc.
        $unique_order_id = 'DELX' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);
        
        try {
            // Start transaction
            $conn->begin_transaction();

            // Insert order with generated unique order_id
            $insertSql = 'INSERT INTO orders (order_id, user_id, delivery_address, created_at, delivery_status, payment_method, payment_id, total_amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?)';

            $stmt = $conn->prepare($insertSql);
            if ($stmt === false) {
                throw new Exception('Prepare failed: ' . $conn->error);
            }

            // types: s - order_id, i - user_id, s - delivery_address, s - created_at,
            // s - delivery_status, s - payment_method, s - payment_id, d - total_amount
            $stmt->bind_param('ssissssd', $unique_order_id, $user_id, $delivery_address, $order_time, $delivery_status, $payment_method, $payment_id, $grand_total);

            if (!$stmt->execute()) {
                throw new Exception('Failed to create order: ' . $stmt->error);
            }
            
            // Get the auto-generated id (if needed for order_items)
            $order_row_id = $conn->insert_id;
            $stmt->close();

            // Insert order items using the row id
            foreach ($_SESSION['cart'] as $item) {
                $stmt = $conn->prepare('INSERT INTO order_items (order_id, menu_item_id, quantity, price) VALUES (?, ?, ?, ?)');
                
                if ($stmt === false) {
                    throw new Exception('Prepare failed: ' . $conn->error);
                }
                
                // order_id (i), menu_item_id (i), quantity (i), price (d)
                $stmt->bind_param('iiid', $order_row_id, $item['id'], $item['quantity'], $item['price']);
                
                if (!$stmt->execute()) {
                    throw new Exception('Failed to add order item: ' . $stmt->error);
                }
                
                $stmt->close();
            }
            
            // Commit transaction
            $conn->commit();
            
            // Clear cart
            unset($_SESSION['cart']);
            
            echo json_encode([
                'success' => true,
                'message' => 'Order placed successfully',
                'order_id' => $unique_order_id,
                'redirect' => 'order_success.php?order_id=' . urlencode($unique_order_id)
            ]);
        } catch (Exception $e) {
            // Rollback on error
            $conn->rollback();
            
            echo json_encode([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
        exit;
    }

    if ($_POST['action'] === 'update_address') {
        // Save address to database
        $user_id = $_SESSION['user_id'];
        $address = isset($_POST['address']) ? trim($_POST['address']) : '';
        $city = isset($_POST['city']) ? trim($_POST['city']) : '';
        $pincode = isset($_POST['pincode']) ? trim($_POST['pincode']) : '';
        
        if (!$address || !$city || !$pincode) {
            echo json_encode(['success' => false, 'message' => 'All address fields are required']);
            exit;
        }
        
        $stmt = $conn->prepare('UPDATE users SET address = ?, city = ?, postal_code = ? WHERE id = ?');
        if ($stmt === false) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
            exit;
        }
        
        $stmt->bind_param('sssi', $address, $city, $pincode, $user_id);
        
        if ($stmt->execute()) {
            $stmt->close();
            echo json_encode(['success' => true, 'message' => 'Address saved successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error saving address: ' . $stmt->error]);
            $stmt->close();
        }
        exit;
    }

    if ($_POST['action'] === 'remove_item') {
        $item_id = isset($_POST['item_id']) ? intval($_POST['item_id']) : 0;
        
        if ($item_id > 0 && isset($_SESSION['cart'][$item_id])) {
            unset($_SESSION['cart'][$item_id]);
            echo json_encode(['success' => true, 'message' => 'Item removed from cart']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Item not found in cart']);
        }
        exit;
    }

    if ($_POST['action'] === 'update_quantity') {
        $item_id = isset($_POST['item_id']) ? intval($_POST['item_id']) : 0;
        $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 0;
        
        if ($item_id > 0 && isset($_SESSION['cart'][$item_id]) && $quantity > 0) {
            $_SESSION['cart'][$item_id]['quantity'] = $quantity;
            echo json_encode(['success' => true, 'message' => 'Quantity updated']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid quantity or item']);
        }
        exit;
    }
}

// Fetch user delivery address from database
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare('SELECT name, email, phone FROM users WHERE id = ?');
if ($stmt === false) {
    die('Prepare failed: ' . $conn->error);
}
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_data = $result->fetch_assoc();
$stmt->close();

// Fetch all saved addresses for this user ONLY (from customer_addresses, not users table)
$saved_addresses = [];
$addresses_stmt = $conn->prepare('SELECT id, address_line1, landmark, city, postal_code, contact_number, is_default FROM customer_addresses WHERE user_id = ? ORDER BY is_default DESC, updated_at DESC');
if ($addresses_stmt !== false) {
    $addresses_stmt->bind_param('i', $user_id);
    $addresses_stmt->execute();
    $addr_result = $addresses_stmt->get_result();
    while ($addr_row = $addr_result->fetch_assoc()) {
        $saved_addresses[] = $addr_row;
    }
    $addresses_stmt->close();
}

// Initialize delivery address as empty (will be filled when user selects from list)
$delivery_address = '';
$delivery_city = '';
$delivery_pincode = '';

// Calculate totals
$subtotal = 0;
$delivery_fee = 30;

if (isset($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }
}

$grand_total = $subtotal + $delivery_fee;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Foodie Hunt</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="navbar-style.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="cart-checkout.css">
    <link rel="stylesheet" href="address-management.css">
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
</head>
<body>
    <!-- Include Navbar Component -->
    <?php include 'navbar.php'; ?>

    <!-- Checkout Container -->
    <div class="checkout-container" style="padding-top: 100px;">
        <a href="index.php#menu" class="back-to-menu-btn" style="display: inline-flex; align-items: center; gap: 6px; margin-bottom: 20px; padding: 8px 16px; background: #f0f0f0; color: #2a2a2a; text-decoration: none; border-radius: 6px; font-size: 13px; font-weight: 600; transition: all 0.3s ease; border: 1px solid #e0e0e0;" onmouseover="this.style.background='#e40754'; this.style.color='white'; this.style.boxShadow='0 4px 8px rgba(228, 7, 84, 0.2)';" onmouseout="this.style.background='#f0f0f0'; this.style.color='#2a2a2a'; this.style.boxShadow='none';">
            <i class="fas fa-arrow-left"></i> Back to Menu
        </a>
        <h1 class="checkout-title"><i class="fas fa-credit-card"></i> Checkout</h1>

        <div class="checkout-grid">
            <!-- Left Column -->
            <div>
                <!-- Address Section -->
                <div class="checkout-section">
                    <div class="section-header">
                        <div class="section-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <h3 class="section-title">📍 Delivery Address</h3>
                    </div>

                    <!-- Current Address Display -->
                    <div id="addressDisplay" class="address-display" style="background: linear-gradient(135deg, #f8f9fa 0%, #f1f3f5 100%); padding: 20px; border-radius: 12px; border-left: 4px solid #e40754; margin-bottom: 20px; min-height: 70px; display: flex; align-items: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
                        <div style="width: 100%;">
                            <?php 
                            if ($delivery_address) {
                                echo '<i class="fas fa-map-pin" style="color: #e40754; margin-right: 8px;"></i><strong style="color: #2c3e50; font-size: 15px;">' . htmlspecialchars($delivery_address);
                                if ($delivery_city) echo ', ' . htmlspecialchars($delivery_city);
                                if ($delivery_pincode) echo ' - ' . htmlspecialchars($delivery_pincode);
                                echo '</strong>';
                            } else {
                                echo '<i class="fas fa-exclamation-circle" style="color: #ff9800; margin-right: 8px;"></i><span style="color: #999;">No address selected yet. Please select a saved address below.</span>';
                            }
                            ?>
                        </div>
                    </div>

                    <!-- Saved Addresses -->
                    <div id="savedAddressesSection" style="margin-bottom: 30px; display: <?php echo count($saved_addresses) > 0 ? 'block' : 'none'; ?>;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
                            <h4 style="margin: 0; font-size: 14px; font-weight: 700; color: #2c3e50; text-transform: uppercase; letter-spacing: 0.5px; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-bookmark" style="color: #e40754;"></i> Your Saved Addresses
                            </h4>
                            <a href="profile.php?section=address" style="color: #e40754; font-size: 12px; font-weight: 600; text-decoration: none; display: flex; align-items: center; gap: 5px; transition: all 0.3s ease;" onmouseover="this.style.textDecoration='underline'; this.style.color='#d1003f';" onmouseout="this.style.textDecoration='none'; this.style.color='#e40754';">
                                <i class="fas fa-plus-circle"></i> Add/Manage
                            </a>
                        </div>
                        <div id="savedAddressesList" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 12px; max-height: 400px; overflow-y: auto; padding-right: 8px;">
                            <!-- Addresses will be loaded here -->
                            <?php if (count($saved_addresses) > 0): ?>
                                <?php foreach ($saved_addresses as $address): ?>
                                    <div class="saved-address-card" data-address-id="<?php echo $address['id']; ?>" data-address="<?php echo htmlspecialchars($address['address_line1']); ?>" data-city="<?php echo htmlspecialchars($address['city']); ?>" data-pincode="<?php echo htmlspecialchars($address['postal_code']); ?>" style="background: white; border: 2px solid #e0e0e0; border-radius: 12px; padding: 16px; transition: all 0.3s ease; cursor: pointer; position: relative; overflow: hidden;">
                                        <!-- Top decoration bar -->
                                        <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #e40754, #ff6b9d); opacity: 0; transition: opacity 0.3s ease;" class="address-card-bar"></div>
                                        
                                        <!-- Default badge -->
                                        <?php if ($address['is_default']): ?>
                                            <div style="position: absolute; top: 10px; right: 10px; background: linear-gradient(135deg, #e40754, #ff6b9d); color: white; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; display: flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-star"></i> Default
                                            </div>
                                        <?php endif; ?>
                                        
                                        <!-- Address Details -->
                                        <div style="margin-bottom: 12px; padding-right: 80px;">
                                            <div style="font-weight: 700; color: #2c3e50; font-size: 14px; margin-bottom: 6px; display: flex; align-items: flex-start; gap: 8px;">
                                                <i class="fas fa-map-pin" style="color: #e40754; margin-top: 2px; flex-shrink: 0;"></i>
                                                <span style="word-break: break-word;"><?php echo htmlspecialchars($address['address_line1']); ?></span>
                                            </div>
                                            <div style="color: #666; font-size: 12px; margin-bottom: 4px; display: flex; align-items: center; gap: 8px;">
                                                <i class="fas fa-city" style="color: #e40754;"></i>
                                                <?php echo htmlspecialchars($address['city']); ?>
                                            </div>
                                            <div style="color: #666; font-size: 12px; margin-bottom: 4px; display: flex; align-items: center; gap: 8px;">
                                                <i class="fas fa-envelope" style="color: #e40754;"></i>
                                                <?php echo htmlspecialchars($address['postal_code']); ?>
                                            </div>
                                            <?php if (!empty($address['contact_number'])): ?>
                                                <div style="color: #666; font-size: 12px; display: flex; align-items: center; gap: 8px;">
                                                    <i class="fas fa-phone" style="color: #e40754;"></i>
                                                    <?php echo htmlspecialchars($address['contact_number']); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <!-- Select Button -->
                                        <button type="button" class="select-address-btn" onclick="selectAddressForDelivery(this)" style="width: 100%; padding: 10px 12px; background: linear-gradient(135deg, #e40754, #ff6b9d); color: white; border: none; border-radius: 8px; font-weight: 700; font-size: 13px; cursor: pointer; transition: all 0.3s ease; display: flex; align-items: center; justify-content: center; gap: 8px;">
                                            <i class="fas fa-check-circle"></i> <span>Select</span>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div style="text-align: center; padding: 30px 20px; color: #999; grid-column: 1 / -1;">
                                    <i class="fas fa-inbox" style="font-size: 32px; color: #ddd; margin-bottom: 10px; display: block;"></i>
                                    <p style="margin: 0 0 10px 0; font-size: 14px; font-weight: 600;">No saved addresses yet</p>
                                    <a href="profile.php?section=address" style="color: #e40754; font-size: 13px; font-weight: 600; text-decoration: none;"><i class="fas fa-plus"></i> Add your first address</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Payment Method Section -->
                <div class="checkout-section" style="margin-top: 24px;">
                    <div class="section-header">
                        <div class="section-icon">
                            <i class="fas fa-wallet"></i>
                        </div>
                        <h3 class="section-title">Payment Method</h3>
                    </div>

                    <div class="payment-methods">
                        <label class="payment-option selected">
                            <input type="radio" name="payment_method" value="cod" checked>
                            <span class="payment-label">
                                <strong>Cash on Delivery</strong>
                                <div class="payment-desc">Pay when your order arrives</div>
                            </span>
                        </label>

                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="razorpay">
                            <span class="payment-label">
                                <strong>Pay with Razorpay</strong>
                                <div class="payment-desc">Card, UPI, Net Banking (Test Mode)</div>
                            </span>
                        </label>
                    </div>

                    <button type="button" class="razorpay-btn" id="razorpayBtn">
                        <i class="fas fa-lock"></i> Pay with Razorpay
                    </button>
                </div>
            </div>

            <!-- Right Column - Order Summary -->
            <div class="checkout-section checkout-summary">
                <h4 class="summary-title"><i class="fas fa-list"></i> Order Summary</h4>

                <div style="margin: 20px 0; max-height: 400px; overflow-y: auto;">
                    <?php if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])): ?>
                        <?php foreach ($_SESSION['cart'] as $item_id => $item): ?>
                        <div class="summary-item" data-item-id="<?php echo htmlspecialchars($item_id); ?>" style="display: grid; grid-template-columns: 60px 1fr 80px 32px; gap: 10px; padding: 12px; border: 1px solid #e0e0e0; border-radius: 8px; margin-bottom: 10px; background: #fafafa; align-items: center; transition: all 0.3s ease; position: relative;">
                            <img src="uploads/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" style="width: 60px; height: 60px; object-fit: cover; border-radius: 6px; cursor: pointer; transition: all 0.3s ease;" onclick="window.location.href='index.php?highlight=<?php echo htmlspecialchars($item_id); ?>#menu'" onmouseover="this.style.transform='scale(1.08)'; this.style.boxShadow='0 4px 12px rgba(228, 7, 84, 0.3)';" onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='none';" title="Click to view in menu">
                            <div class="summary-item-info">
                                <div class="summary-item-name" style="font-weight: 600; font-size: 14px; color: #2a2a2a; margin-bottom: 4px;"><?php echo htmlspecialchars($item['name']); ?></div>
                                <div class="summary-item-qty" style="font-size: 12px; color: #888;">
                                    <div style="display: flex; align-items: center; gap: 6px; margin-top: 6px;">
                                        <button class="qty-control-btn qty-minus" data-item-id="<?php echo htmlspecialchars($item_id); ?>" style="width: 24px; height: 24px; border: 1px solid #e40754; background: white; color: #e40754; border-radius: 4px; cursor: pointer; font-size: 12px; padding: 0;">−</button>
                                        <span class="qty-display" style="min-width: 30px; text-align: center; font-weight: 600;"><?php echo $item['quantity']; ?></span>
                                        <button class="qty-control-btn qty-plus" data-item-id="<?php echo htmlspecialchars($item_id); ?>" style="width: 24px; height: 24px; border: 1px solid #e40754; background: white; color: #e40754; border-radius: 4px; cursor: pointer; font-size: 12px; padding: 0;">+</button>
                                    </div>
                                </div>
                            </div>
                            <div class="summary-item-price" style="text-align: right; font-weight: 700; color: #e40754; font-size: 14px;">₹<span class="item-total"><?php echo number_format($item['price'] * $item['quantity'], 2); ?></span></div>
                            <button class="summary-item-delete-btn" data-item-id="<?php echo htmlspecialchars($item_id); ?>" data-item-name="<?php echo htmlspecialchars($item['name']); ?>" data-item-image="uploads/<?php echo htmlspecialchars($item['image']); ?>" style="width: 32px; height: 32px; border: none; background: #fff5f5; color: #e74c3c; border-radius: 6px; cursor: pointer; font-size: 16px; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease;" onmouseover="this.style.background='#ffebee'; this.style.boxShadow='0 2px 8px rgba(231, 76, 60, 0.2)';" onmouseout="this.style.background='#fff5f5'; this.style.boxShadow='none';" title="Remove item">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="text-align: center; padding: 30px; color: #999;">
                            <i class="fas fa-shopping-cart" style="font-size: 40px; margin-bottom: 10px; display: block;"></i>
                            No items in cart
                        </div>
                    <?php endif; ?>
                </div>

                <hr style="margin: 16px 0;">

                <div class="summary-row" style="display: flex; justify-content: space-between; padding: 8px 0; font-size: 14px;">
                    <span>Subtotal</span>
                    <span class="amount subtotal-amount" style="font-weight: 600;">₹<?php echo number_format($subtotal, 2); ?></span>
                </div>
                <div class="summary-row" style="display: flex; justify-content: space-between; padding: 8px 0; font-size: 14px;">
                    <span>Delivery Fee</span>
                    <span class="amount delivery-amount" style="font-weight: 600;">₹<?php echo number_format($delivery_fee, 2); ?></span>
                </div>
                <div class="summary-row total" style="display: flex; justify-content: space-between; padding: 12px 0; font-size: 18px; font-weight: 700; color: #e40754; border-top: 2px solid #e0e0e0; margin-top: 8px;">
                    <span>Total Amount</span>
                    <span class="amount total-amount">₹<?php echo number_format($grand_total, 2); ?></span>
                </div>

                <button type="button" class="confirm-btn" id="confirmOrderBtn" style="width: 100%; margin-top: 16px; background: linear-gradient(135deg, #e40754, #d32f4f); color: white; padding: 14px; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: all 0.3s;">
                    <i class="fas fa-check-circle"></i> Confirm Order
                </button>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Store original item prices for calculations
    const itemPrices = {
        <?php 
        if (isset($_SESSION['cart'])) {
            $first = true;
            foreach ($_SESSION['cart'] as $item_id => $item) {
                if (!$first) echo ",";
                echo $item_id . ": " . $item['price'];
                $first = false;
            }
        }
        ?>
    };

    const deliveryFee = <?php echo $delivery_fee; ?>;

    function updatePrices() {
        let subtotal = 0;

        // Recalculate each item's total and the cart subtotal
        document.querySelectorAll('.summary-item').forEach(itemEl => {
            const itemId = itemEl.dataset.itemId;
            const qtyEl = itemEl.querySelector('.qty-display');
            const qty = qtyEl ? parseInt(qtyEl.textContent) || 0 : 0;
            const price = parseFloat(itemPrices[itemId]) || 0;
            const lineTotal = price * qty;
            const totalSpan = itemEl.querySelector('.item-total');
            if (totalSpan) {
                totalSpan.textContent = lineTotal.toFixed(2);
            }
            subtotal += lineTotal;
        });

        const subtotalEl = document.querySelector('.subtotal-amount');
        if (subtotalEl) subtotalEl.textContent = '₹' + subtotal.toFixed(2);

        const deliveryEl = document.querySelector('.delivery-amount');
        if (deliveryEl) deliveryEl.textContent = '₹' + deliveryFee.toFixed(2);

        const totalEl = document.querySelector('.total-amount');
        if (totalEl) totalEl.textContent = '₹' + (subtotal + deliveryFee).toFixed(2);
    }

    function initializePaymentMethodUI() {
        const codRadio = document.querySelector('input[name="payment_method"][value="cod"]');
        const razorpayBtn = document.getElementById('razorpayBtn');
        const confirmOrderBtn = document.getElementById('confirmOrderBtn');

        if (codRadio && codRadio.checked) {
            if (razorpayBtn) razorpayBtn.style.display = 'none';
            if (confirmOrderBtn) confirmOrderBtn.style.display = 'block';
        }
    }

    function updateCartBadge() {
        fetch('get_cart_count.php')
            .then(r => r.json())
            .then(d => {
                const badge = document.querySelector('.cart-badge');
                if (badge) {
                    badge.textContent = d.count || 0;
                    if (d.count === 0) {
                        badge.style.display = 'none';
                    } else {
                        badge.style.display = 'flex';
                    }
                }
            })
            .catch(err => console.error('Error updating cart badge:', err));
    }

    function updateQuantityInCart(itemId, quantity) {
        fetch('checkout.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `action=update_quantity&item_id=${itemId}&quantity=${quantity}`
        })
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                showToast('Error updating quantity', 'error');
            }
        })
        .catch(error => {
            console.error('Error updating quantity:', error);
            showToast('Error updating quantity', 'error');
        });
    }

    function removeItemFromCart(itemId) {
        const itemElement = document.querySelector(`[data-item-id="${itemId}"]`);
        let itemName = '';
        let itemImage = '';
        let quantity = 1;

        if (itemElement) {
            itemName = itemElement.querySelector('.summary-item-name')?.textContent || '';
            itemImage = itemElement.querySelector('img')?.src || '';
            quantity = parseInt(itemElement.querySelector('.qty-display')?.textContent) || 1;
        }

        fetch('checkout.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `action=remove_item&item_id=${itemId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (itemElement) {
                    itemElement.style.animation = 'slideOutDown 0.4s ease-in forwards';
                    setTimeout(() => {
                        itemElement.remove();
                        updatePrices();
                        showRemovedPopup(itemName, itemImage, itemId, quantity);
                        updateCartBadge();
                    }, 400);
                }
            } else {
                showToast('Error removing item', 'error');
            }
        })
        .catch(error => {
            console.error('Error removing item:', error);
            showToast('Error removing item', 'error');
        });
    }

    function showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `toast-notification ${type}`;
        toast.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
            <span>${message}</span>
        `;
        toast.style.cssText = `
            position: fixed;
            top: 100px;
            right: 20px;
            background: ${type === 'success' ? '#27ae60' : type === 'error' ? '#e74c3c' : '#3498db'};
            color: white;
            padding: 12px 20px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
            z-index: 9999;
            animation: slideIn 0.3s ease-out;
        `;
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease-out';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    function showToastWithUndo(message, type = 'info', itemId = 0, quantity = 1, itemName = '', itemImage = '') {
        const toast = document.createElement('div');
        toast.className = `toast-notification ${type}`;
        toast.style.cssText = `
            position: fixed;
            top: 100px;
            right: 20px;
            background: ${type === 'success' ? '#27ae60' : type === 'error' ? '#e74c3c' : '#3498db'};
            color: white;
            padding: 12px 14px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
            z-index: 9999;
            animation: slideIn 0.3s ease-out;
        `;

        const text = document.createElement('span');
        text.textContent = message;
        toast.appendChild(text);

        const undoBtn = document.createElement('button');
        undoBtn.textContent = 'Undo';
        undoBtn.style.cssText = `
            margin-left: 8px;
            padding: 6px 10px;
            border-radius: 6px;
            background: rgba(255,255,255,0.15);
            color: white;
            border: none;
            cursor: pointer;
            font-weight: 700;
        `;
        toast.appendChild(undoBtn);

        document.body.appendChild(toast);

        let removed = false;

        undoBtn.addEventListener('click', function() {
            removed = true;
            toast.style.animation = 'slideOut 0.3s ease-out';
            setTimeout(() => toast.remove(), 300);
            restoreItemInline(itemId, itemName, itemImage, quantity);
        });

        setTimeout(() => {
            if (!removed) {
                toast.style.animation = 'slideOut 0.3s ease-out';
                setTimeout(() => toast.remove(), 300);
            }
        }, 5000);
    }

    function restoreItemInline(itemId, itemName, itemImage, quantity) {
        fetch('restore_item.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ item_id: itemId, quantity: quantity })
        })
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                const itemPriceVal = itemPrices[itemId] || 0;
                
                const itemHTML = `
                    <div class="summary-item" data-item-id="${itemId}" style="display: grid; grid-template-columns: 60px 1fr 80px 32px; gap: 10px; padding: 12px; border: 1px solid #e0e0e0; border-radius: 8px; margin-bottom: 10px; background: #fafafa; align-items: center; transition: all 0.3s ease; position: relative; animation: slideInUp 0.4s ease-out;">
                            <img src="uploads/${itemImage}" alt="${itemName}" style="width: 60px; height: 60px; object-fit: cover; border-radius: 6px; cursor: pointer; transition: all 0.3s ease;" onclick="window.location.href='index.php?highlight=${itemId}#menu'" onmouseover="this.style.transform='scale(1.08)'; this.style.boxShadow='0 4px 12px rgba(228, 7, 84, 0.3)';" onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='none';" title="Click to view in menu">
                            <div class="summary-item-info">
                                <div class="summary-item-name" style="font-weight: 600; font-size: 14px; color: #2a2a2a; margin-bottom: 4px;">${itemName}</div>
                                <div class="summary-item-qty" style="font-size: 12px; color: #888;">
                                    <div style="display: flex; align-items: center; gap: 6px; margin-top: 6px;">
                                        <button class="qty-control-btn qty-minus" data-item-id="${itemId}" style="width: 24px; height: 24px; border: 1px solid #e40754; background: white; color: #e40754; border-radius: 4px; cursor: pointer; font-size: 12px; padding: 0;">−</button>
                                        <span class="qty-display" style="min-width: 30px; text-align: center; font-weight: 600;">${quantity}</span>
                                        <button class="qty-control-btn qty-plus" data-item-id="${itemId}" style="width: 24px; height: 24px; border: 1px solid #e40754; background: white; color: #e40754; border-radius: 4px; cursor: pointer; font-size: 12px; padding: 0;">+</button>
                                    </div>
                                </div>
                            </div>
                            <div class="summary-item-price" style="text-align: right; font-weight: 700; color: #e40754; font-size: 14px;">₹<span class="item-total">${(itemPriceVal * quantity).toFixed(2)}</span></div>
                            <button class="summary-item-delete-btn" data-item-id="${itemId}" data-item-name="${itemName}" data-item-image="uploads/${itemImage}" style="width: 32px; height: 32px; border: none; background: #fff5f5; color: #e74c3c; border-radius: 6px; cursor: pointer; font-size: 16px; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease;" onmouseover="this.style.background='#ffebee'; this.style.boxShadow='0 2px 8px rgba(231, 76, 60, 0.2)';" onmouseout="this.style.background='#fff5f5'; this.style.boxShadow='none';" title="Remove item">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                `;

                const cartContainer = document.querySelector('.checkout-summary > div:first-of-type');
                if (cartContainer) {
                    const tempDiv = document.createElement('div');
                    tempDiv.innerHTML = itemHTML;
                    cartContainer.appendChild(tempDiv.firstChild);
                }

                updatePrices();
                updateCartBadge();
                showToast('Item restored', 'success');
            } else {
                showToast(d.message || 'Could not restore item', 'error');
            }
        })
        .catch(err => {
            console.error('Restore error', err);
            showToast('Error restoring item', 'error');
        });
    }

    function showRemovedPopup(itemName, itemImage, itemId, quantity) {
        const overlay = document.createElement('div');
        overlay.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10001;
            animation: fadeIn 0.3s ease-out;
        `;

        const modal = document.createElement('div');
        modal.style.cssText = `
            background: white;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 450px;
            text-align: center;
            animation: popupSlideIn 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        `;

        const checkIcon = document.createElement('div');
        checkIcon.style.cssText = `
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #27ae60, #229954);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 8px 16px rgba(39, 174, 96, 0.3);
        `;
        checkIcon.innerHTML = '<i class="fas fa-check" style="font-size: 40px; color: white;"></i>';
        modal.appendChild(checkIcon);

        const title = document.createElement('h3');
        title.style.cssText = `
            margin: 0 0 15px 0;
            color: #2c3e50;
            font-size: 22px;
            font-weight: 700;
        `;
        title.textContent = 'Item Removed';
        modal.appendChild(title);

        const itemInfo = document.createElement('div');
        itemInfo.style.cssText = `
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            border-left: 4px solid #e40754;
        `;
        itemInfo.innerHTML = `
            <p style="margin: 0 0 10px 0; color: #666; font-size: 14px;">Removed from cart</p>
            <p style="margin: 0; color: #2c3e50; font-weight: 600; font-size: 15px;">${itemName}</p>
            <p style="margin: 5px 0 0 0; color: #7f8c8d; font-size: 13px;">Qty: ${quantity}</p>
        `;
        modal.appendChild(itemInfo);

        const buttonContainer = document.createElement('div');
        buttonContainer.style.cssText = `
            display: flex;
            gap: 12px;
            justify-content: center;
        `;

        const undoBtn = document.createElement('button');
        undoBtn.style.cssText = `
            flex: 1;
            padding: 12px 20px;
            border: 2px solid #e40754;
            background: white;
            color: #e40754;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
        `;
        undoBtn.innerHTML = '<i class="fas fa-undo"></i> Undo';
        undoBtn.onmouseover = function() {
            this.style.background = '#ffe5e5';
        };
        undoBtn.onmouseout = function() {
            this.style.background = 'white';
        };
        undoBtn.addEventListener('click', function() {
            overlay.remove();
            restoreItemInline(itemId, itemName, itemImage, quantity);
        });
        buttonContainer.appendChild(undoBtn);

        const closeBtn = document.createElement('button');
        closeBtn.style.cssText = `
            flex: 1;
            padding: 12px 20px;
            border: none;
            background: linear-gradient(135deg, #e40754, #d32f4f);
            color: white;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
        `;
        closeBtn.innerHTML = 'Continue';
        closeBtn.onmouseover = function() {
            this.style.transform = 'translateY(-2px)';
            this.style.boxShadow = '0 8px 16px rgba(228, 7, 84, 0.3)';
        };
        closeBtn.onmouseout = function() {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = 'none';
        };
        closeBtn.addEventListener('click', function() {
            overlay.remove();
        });
        buttonContainer.appendChild(closeBtn);

        modal.appendChild(buttonContainer);
        overlay.appendChild(modal);
        document.body.appendChild(overlay);

        overlay.addEventListener('click', function(e) {
            if (e.target === overlay) {
                overlay.remove();
            }
        });
    }

    function showAddressSavedPopup(address, city, pincode) {
        const overlay = document.createElement('div');
        overlay.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10001;
            animation: fadeIn 0.3s ease-out;
        `;

        const modal = document.createElement('div');
        modal.style.cssText = `
            background: white;
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 480px;
            text-align: center;
            animation: popupSlideIn 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        `;

        const successIcon = document.createElement('div');
        successIcon.style.cssText = `
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #27ae60, #229954);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            box-shadow: 0 8px 16px rgba(39, 174, 96, 0.3);
        `;
        successIcon.innerHTML = '<i class="fas fa-check" style="font-size: 45px; color: white;"></i>';
        modal.appendChild(successIcon);

        const title = document.createElement('h2');
        title.style.cssText = `
            margin: 0 0 10px 0;
            color: #2c3e50;
            font-size: 26px;
            font-weight: 700;
        `;
        title.textContent = 'Address Saved';
        modal.appendChild(title);

        const subtitle = document.createElement('p');
        subtitle.style.cssText = `
            margin: 0 0 25px 0;
            color: #7f8c8d;
            font-size: 15px;
        `;
        subtitle.textContent = 'Your delivery address has been saved successfully';
        modal.appendChild(subtitle);

        const addressBox = document.createElement('div');
        addressBox.style.cssText = `
            background: linear-gradient(135deg, #f8f9fa, #ffffff);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            border-left: 5px solid #27ae60;
            text-align: left;
        `;
        addressBox.innerHTML = `
            <div style="margin-bottom: 12px;">
                <p style="margin: 0 0 6px 0; color: #7f8c8d; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Address</p>
                <p style="margin: 0; color: #2c3e50; font-weight: 600; font-size: 15px;">${address}</p>
            </div>
            <div style="margin-bottom: 12px;">
                <p style="margin: 0 0 6px 0; color: #7f8c8d; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">City</p>
                <p style="margin: 0; color: #2c3e50; font-weight: 600; font-size: 15px;">${city}</p>
            </div>
            <div>
                <p style="margin: 0 0 6px 0; color: #7f8c8d; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;">Postal Code</p>
                <p style="margin: 0; color: #2c3e50; font-weight: 600; font-size: 15px;">${pincode}</p>
            </div>
        `;
        modal.appendChild(addressBox);

        const closeBtn = document.createElement('button');
        closeBtn.style.cssText = `
            width: 100%;
            padding: 14px 20px;
            border: none;
            background: linear-gradient(135deg, #27ae60, #229954);
            color: white;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 15px;
            transition: all 0.3s ease;
        `;
        closeBtn.innerHTML = '<i class="fas fa-check-circle"></i> Continue';
        closeBtn.onmouseover = function() {
            this.style.transform = 'translateY(-2px)';
            this.style.boxShadow = '0 8px 16px rgba(39, 174, 96, 0.3)';
        };
        closeBtn.onmouseout = function() {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = 'none';
        };
        closeBtn.addEventListener('click', function() {
            overlay.remove();
        });
        modal.appendChild(closeBtn);

        overlay.appendChild(modal);
        document.body.appendChild(overlay);

        overlay.addEventListener('click', function(e) {
            if (e.target === overlay) {
                overlay.remove();
            }
        });
    }

    function showDeleteConfirmationPopup(itemName, itemImage, itemId) {
        const overlay = document.createElement('div');
        overlay.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
            animation: fadeIn 0.3s ease-out;
        `;

        const modal = document.createElement('div');
        modal.style.cssText = `
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            max-width: 400px;
            text-align: center;
            animation: popupSlideIn 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        `;

        modal.innerHTML = `
            <img src="${itemImage}" alt="${itemName}" style="
                width: 100px;
                height: 100px;
                border-radius: 8px;
                object-fit: cover;
                margin-bottom: 20px;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
                display: block;
                margin-left: auto;
                margin-right: auto;
            ">
            <h3 style="
                margin: 0 0 10px 0;
                color: #2c3e50;
                font-size: 18px;
                font-weight: 600;
            ">Remove from Cart?</h3>
            <p style="
                margin: 0 0 25px 0;
                color: #7f8c8d;
                font-size: 14px;
            ">${itemName}</p>
            <div style="display: flex; gap: 10px; justify-content: center;">
                <button id="keepItemBtn" style="
                    padding: 10px 20px;
                    border: none;
                    background: #ecf0f1;
                    color: #2c3e50;
                    border-radius: 6px;
                    cursor: pointer;
                    font-weight: 600;
                    transition: all 0.3s ease;
                    font-size: 14px;
                ">Keep Item</button>
                <button id="removeItemBtn" style="
                    padding: 10px 20px;
                    border: none;
                    background: linear-gradient(135deg, #e74c3c, #c0392b);
                    color: white;
                    border-radius: 6px;
                    cursor: pointer;
                    font-weight: 600;
                    transition: all 0.3s ease;
                    font-size: 14px;
                ">Remove</button>
            </div>
        `;

        overlay.appendChild(modal);
        document.body.appendChild(overlay);

        document.getElementById('keepItemBtn').addEventListener('click', function() {
            overlay.remove();
        });

        document.getElementById('removeItemBtn').addEventListener('click', function() {
            removeItemFromCart(itemId);
            overlay.remove();
        });

        overlay.addEventListener('click', function(e) {
            if (e.target === overlay) {
                overlay.remove();
            }
        });
    }

    // Add animation styles
    if (!document.getElementById('toastStyles')) {
        const style = document.createElement('style');
        style.id = 'toastStyles';
        style.textContent = `
            @keyframes slideIn {
                from {
                    transform: translateX(400px);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
            @keyframes slideOut {
                from {
                    transform: translateX(0);
                    opacity: 1;
                }
                to {
                    transform: translateX(400px);
                    opacity: 0;
                }
            }
            @keyframes slideOutDown {
                from {
                    opacity: 1;
                    transform: translateY(0);
                }
                to {
                    opacity: 0;
                    transform: translateY(100px);
                }
            }
            @keyframes slideInUp {
                from {
                    opacity: 0;
                    transform: translateY(20px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            @keyframes fadeIn {
                from {
                    opacity: 0;
                }
                to {
                    opacity: 1;
                }
            }
            @keyframes popupSlideIn {
                from {
                    opacity: 0;
                    transform: scale(0.8) translateY(20px);
                }
                to {
                    opacity: 1;
                    transform: scale(1) translateY(0);
                }
            }
            @keyframes fadeOut {
                from {
                    opacity: 1;
                }
                to {
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
    }

    // Auto-save address functionality
    let addressAutoSaveTimer = null;
    function autoSaveAddress() {
        const line1 = document.getElementById('line1')?.value.trim();
        const cityInputEl = document.getElementById('city_area');
        const citySelectEl = document.getElementById('city_select');
        let city_area = '';
        if (citySelectEl && citySelectEl.style.display !== 'none') {
            city_area = (citySelectEl.value || '').trim();
        } else if (cityInputEl) {
            city_area = (cityInputEl.value || '').trim();
        }
        const pincode = document.getElementById('pincode')?.value.trim();
        const landmark = document.getElementById('landmark')?.value.trim();
        const contact = document.getElementById('contact')?.value.trim();

        // Auto-save only if required fields are filled
        if (!line1 || !city_area || !pincode) {
            return;
        }

        const autosaveStatus = document.getElementById('autosaveStatus');
        const autosaveText = document.getElementById('autosaveText');
        
        if (autosaveStatus && autosaveText) {
            autosaveStatus.style.display = 'block';
            autosaveText.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Auto-saving...';
            autosaveText.style.color = '#666';
        }

        const composedAddress = landmark ? (line1 + ', ' + landmark) : line1;

        fetch('checkout.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `action=update_address&address=${encodeURIComponent(composedAddress)}&city=${encodeURIComponent(city_area)}&pincode=${encodeURIComponent(pincode)}&contact=${encodeURIComponent(contact)}`
        })
        .then(response => response.json())
        .then(data => {
            if (data && data.success) {
                if (autosaveStatus && autosaveText) {
                    autosaveText.innerHTML = '<i class="fas fa-check-circle"></i> Address saved automatically';
                    autosaveText.style.color = '#27ae60';
                    setTimeout(() => {
                        autosaveStatus.style.display = 'none';
                    }, 3000);
                }
            } else {
                if (autosaveStatus && autosaveText) {
                    autosaveText.innerHTML = '<i class="fas fa-exclamation-circle"></i> Error saving address';
                    autosaveText.style.color = '#e74c3c';
                }
            }
        })
        .catch(error => {
            console.error('Auto-save error:', error);
            if (autosaveStatus && autosaveText) {
                autosaveText.innerHTML = '<i class="fas fa-exclamation-circle"></i> Error saving address';
                autosaveText.style.color = '#e74c3c';
            }
        });
    }

    /**
     * Select address for delivery from saved addresses
     */
    function selectAddressForDelivery(buttonElement) {
        const card = buttonElement.closest('.saved-address-card');
        if (!card) return;
        
        const address = card.dataset.address;
        const city = card.dataset.city;
        const pincode = card.dataset.pincode;
        
        // Update the address display
        const addressDisplay = document.getElementById('addressDisplay');
        if (addressDisplay) {
            addressDisplay.innerHTML = `<i class="fas fa-map-pin" style="color: #e40754; margin-right: 8px;"></i><strong style="color: #2c3e50; font-size: 15px;">${address}, ${city} - ${pincode}</strong>`;
            addressDisplay.style.display = 'flex';
        }
        
        // Hide the form if visible
        const addressForm = document.getElementById('addressForm');
        if (addressForm) {
            addressForm.style.display = 'none';
        }
        
        // Update button state for all cards
        const allSelectButtons = document.querySelectorAll('.select-address-btn');
        allSelectButtons.forEach(btn => {
            const span = btn.querySelector('span');
            btn.style.background = 'linear-gradient(135deg, #e40754, #ff6b9d)';
            span.textContent = 'Select';
            btn.style.opacity = '1';
            btn.disabled = false;
        });
        
        // Highlight selected button
        const span = buttonElement.querySelector('span');
        buttonElement.style.background = 'linear-gradient(135deg, #27ae60, #2ecc71)';
        span.textContent = 'Selected';
        buttonElement.style.opacity = '0.9';
        buttonElement.disabled = true;
        
        // Smooth scroll to payment section
        setTimeout(() => {
            const paymentSection = document.querySelector('.checkout-section');
            if (paymentSection) {
                paymentSection.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }, 300);
        
        // Show success toast
        showToast('✓ Address selected for delivery!', 'success');
    }

    function setupAddressAutoSave() {
        const fields = ['line1', 'city_area', 'pincode', 'landmark', 'contact'];
        
        fields.forEach(fieldId => {
            const field = document.getElementById(fieldId);
            if (field) {
                // Auto-save on input with debounce (1.5 seconds)
                field.addEventListener('input', function() {
                    if (addressAutoSaveTimer) clearTimeout(addressAutoSaveTimer);
                    addressAutoSaveTimer = setTimeout(() => {
                        autoSaveAddress();
                    }, 1500);
                });
                
                // Auto-save on blur (when user leaves field)
                field.addEventListener('blur', function() {
                    if (addressAutoSaveTimer) clearTimeout(addressAutoSaveTimer);
                    addressAutoSaveTimer = setTimeout(() => {
                        autoSaveAddress();
                    }, 300);
                });
            }
        });

        // Also handle city select
        const citySelect = document.getElementById('city_select');
        if (citySelect) {
            citySelect.addEventListener('change', function() {
                if (addressAutoSaveTimer) clearTimeout(addressAutoSaveTimer);
                addressAutoSaveTimer = setTimeout(() => {
                    autoSaveAddress();
                }, 300);
            });
        }
    }

    // Initialize UI on page load and setup pincode auto-fill
    document.addEventListener('DOMContentLoaded', function() {
        initializePaymentMethodUI();
        setupAddressAutoSave();
        
        // Initialize saved address cards with hover effects
        const addressCards = document.querySelectorAll('.saved-address-card');
        addressCards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.borderColor = '#e40754';
                this.style.boxShadow = '0 8px 24px rgba(228, 7, 84, 0.15)';
                this.style.transform = 'translateY(-4px)';
                this.querySelector('.address-card-bar').style.opacity = '1';
            });
            card.addEventListener('mouseleave', function() {
                this.style.borderColor = '#e0e0e0';
                this.style.boxShadow = 'none';
                this.style.transform = 'translateY(0)';
                this.querySelector('.address-card-bar').style.opacity = '0';
            });
        });

        // Pincode lookup (debounced) — populate select for West Bengal
        const pincodeEl = document.getElementById('pincode');
        const cityInput = document.getElementById('city_area');
        const citySelect = document.getElementById('city_select');
        const cityNote = document.getElementById('cityNote');
        let pincodeTimer = null;

        function showCitySelect(names) {
            if (!citySelect || !cityInput) return;
            citySelect.innerHTML = '';
            names.forEach(n => {
                const opt = document.createElement('option');
                opt.value = n;
                opt.textContent = n;
                citySelect.appendChild(opt);
            });
            citySelect.style.display = names.length ? 'block' : 'none';
            cityInput.style.display = names.length ? 'none' : 'block';
        }

        function handlePincodeLookup(code) {
            if (!/^[0-9]{6}$/.test(code)) {
                if (cityNote) cityNote.textContent = '';
                if (cityInput) { cityInput.readOnly = false; cityInput.style.display = 'block'; }
                if (citySelect) citySelect.style.display = 'none';
                return;
            }

            fetch('api_pincode.php?pincode=' + encodeURIComponent(code))
                .then(r => r.json())
                .then(d => {
                    if (d && d.status === 'success' && Array.isArray(d.postOffices) && d.postOffices.length > 0) {
                        const postOffices = d.postOffices;
                        const wbPostOffices = postOffices.filter(po => (po.state || '').toLowerCase() === 'west bengal');
                        if (wbPostOffices.length > 0) {
                            const names = [...new Set(wbPostOffices.map(po => po.name || '').filter(Boolean))];
                            if (names.length === 0) names.push(wbPostOffices[0].district || '');
                            showCitySelect(names);
                            if (cityNote) cityNote.textContent = 'Select your town/area (auto-list for West Bengal)';
                        } else {
                            // Not West Bengal — let user type
                            showCitySelect([]);
                            if (cityNote) cityNote.textContent = '';
                            if (cityInput) cityInput.readOnly = false;
                        }
                    } else {
                        showCitySelect([]);
                        if (cityNote) cityNote.textContent = '';
                        if (cityInput) cityInput.readOnly = false;
                    }
                })
                .catch(err => {
                    console.error('Pincode lookup error', err);
                    showCitySelect([]);
                    if (cityNote) cityNote.textContent = '';
                    if (cityInput) cityInput.readOnly = false;
                });
        }

        if (pincodeEl) {
            pincodeEl.addEventListener('input', function() {
                const code = this.value.trim();
                if (pincodeTimer) clearTimeout(pincodeTimer);
                pincodeTimer = setTimeout(() => handlePincodeLookup(code), 500);
            });
        }
    });

    // Unified event delegation for ALL buttons and interactions
    document.addEventListener('click', function(e) {
        const target = e.target.closest('[data-action], button, input[type="radio"]');
        
        if (!target) return;

        // Quantity minus button
        if (target.closest('.qty-minus')) {
            e.preventDefault();
            e.stopPropagation();
            const btn = target.closest('.qty-minus');
            const itemId = btn.dataset.itemId;
            const itemElement = document.querySelector(`[data-item-id="${itemId}"]`);
            if (!itemElement) return;
            
            const qtyDisplay = itemElement.querySelector('.qty-display');
            let qty = parseInt(qtyDisplay.textContent);
            
            if (qty > 1) {
                qty--;
                qtyDisplay.textContent = qty;
                updateQuantityInCart(itemId, qty);
                updatePrices();
                updateCartBadge();
            } else {
                removeItemFromCart(itemId);
            }
        }
        
        // Quantity plus button
        else if (target.closest('.qty-plus')) {
            e.preventDefault();
            e.stopPropagation();
            const btn = target.closest('.qty-plus');
            const itemId = btn.dataset.itemId;
            const itemElement = document.querySelector(`[data-item-id="${itemId}"]`);
            if (!itemElement) return;
            
            const qtyDisplay = itemElement.querySelector('.qty-display');
            let qty = parseInt(qtyDisplay.textContent);
            qty++;
            qtyDisplay.textContent = qty;
            updateQuantityInCart(itemId, qty);
            updatePrices();
            updateCartBadge();
        }
        
        // Delete item button
        else if (target.closest('.summary-item-delete-btn')) {
            e.preventDefault();
            e.stopPropagation();
            const btn = target.closest('.summary-item-delete-btn');
            const itemId = btn.dataset.itemId;
            const itemName = btn.dataset.itemName;
            const itemImage = btn.dataset.itemImage;
            showDeleteConfirmationPopup(itemName, itemImage, itemId);
        }
        
        // Edit address button
        else if (target.id === 'editAddressBtn' || target.closest('#editAddressBtn')) {
            e.preventDefault();
            e.stopPropagation();
            const addressDisplay = document.getElementById('addressDisplay');
            const addressActions = document.getElementById('addressActions');
            const addressForm = document.getElementById('addressForm');
            if (addressDisplay) addressDisplay.style.display = 'none';
            if (addressActions) addressActions.style.display = 'none';
            if (addressForm) {
                addressForm.style.display = 'block';
                // Setup auto-save after form is visible
                setTimeout(() => setupAddressAutoSave(), 100);
            }
        }
        
        // Cancel edit address button
        else if (target.id === 'cancelEditBtn' || target.closest('#cancelEditBtn')) {
            e.preventDefault();
            e.stopPropagation();
            const addressDisplay = document.getElementById('addressDisplay');
            const addressActions = document.getElementById('addressActions');
            const addressForm = document.getElementById('addressForm');
            if (addressDisplay) addressDisplay.style.display = 'flex';
            if (addressActions) addressActions.style.display = 'flex';
            if (addressForm) addressForm.style.display = 'none';
        }

        // Delivery Here button
        else if (target.closest('.delivery-here-btn')) {
            e.preventDefault();
            e.stopPropagation();
            const btn = target.closest('.delivery-here-btn');
            const addressItem = btn.closest('.saved-address-item');
            
            const address = addressItem.dataset.address;
            const city = addressItem.dataset.city;
            const pincode = addressItem.dataset.pincode;
            
            // Update addressDisplay
            const addressDisplay = document.getElementById('addressDisplay');
            if (addressDisplay) {
                addressDisplay.innerHTML = '<strong style="color: #2a2a2a;">' + address + ', ' + city + ' - ' + pincode + '</strong>';
                addressDisplay.style.display = 'flex';
            }
            
            // Hide form and actions
            const addressActions = document.getElementById('addressActions');
            const addressForm = document.getElementById('addressForm');
            if (addressActions) addressActions.style.display = 'flex';
            if (addressForm) addressForm.style.display = 'none';
            
            // Show success feedback on button
            const originalHTML = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check"></i> Selected';
            btn.style.background = '#27ae60';
            setTimeout(() => {
                btn.innerHTML = originalHTML;
                btn.style.background = '#e40754';
            }, 1500);
            
            showToast('Address selected for delivery', 'success');
        }
        
        // Save address button
        else if (target.id === 'saveAddressBtn' || target.closest('#saveAddressBtn')) {
            e.preventDefault();
            e.stopPropagation();
            const line1 = document.getElementById('line1')?.value.trim();
            const cityInputEl = document.getElementById('city_area');
            const citySelectEl = document.getElementById('city_select');
            let city_area = '';
            if (citySelectEl && citySelectEl.style.display !== 'none') {
                city_area = (citySelectEl.value || '').trim();
            } else if (cityInputEl) {
                city_area = (cityInputEl.value || '').trim();
            }
            const pincode = document.getElementById('pincode')?.value.trim();
            const landmark = document.getElementById('landmark')?.value.trim();
            const contact = document.getElementById('contact')?.value.trim();

            if (!line1 || !city_area || !pincode) {
                showToast('Please fill Village/Town, City and Pincode', 'error');
                return;
            }

            const saveBtn = target.id === 'saveAddressBtn' ? target : target.closest('#saveAddressBtn');
            if (saveBtn) {
                saveBtn.disabled = true;
                saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
            }

            // Compose address for backend: line1, landmark (if any)
            const composedAddress = landmark ? (line1 + ', ' + landmark) : line1;

            fetch('checkout.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `action=update_address&address=${encodeURIComponent(composedAddress)}&city=${encodeURIComponent(city_area)}&pincode=${encodeURIComponent(pincode)}&contact=${encodeURIComponent(contact)}`
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data && data.success) {
                    const addressDisplay = document.getElementById('addressDisplay');
                    const addressActions = document.getElementById('addressActions');
                    const addressForm = document.getElementById('addressForm');
                    if (addressDisplay) addressDisplay.innerHTML = '<strong style="color: #2a2a2a;">' + line1 + (landmark ? ', ' + landmark : '') + ', ' + city_area + ' - ' + pincode + (contact ? '<br><small style="color:#666;">Contact: ' + contact + '</small>' : '') + '</strong>';
                    if (addressDisplay) addressDisplay.style.display = 'flex';
                    if (addressActions) addressActions.style.display = 'flex';
                    if (addressForm) addressForm.style.display = 'none';
                    showAddressSavedPopup(line1 + (landmark ? ', ' + landmark : ''), city_area, pincode);
                    showToast('Address saved successfully!', 'success');
                } else {
                    showToast(data?.message || 'Error updating address', 'error');
                }
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.innerHTML = '<i class="fas fa-save"></i> Save Address';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Error updating address. Please try again.', 'error');
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.innerHTML = '<i class="fas fa-save"></i> Save Address';
                }
            });
        }
        
        // Payment method radio button change
        else if (target.name === 'payment_method') {
            e.stopPropagation();
            const paymentOptions = document.querySelectorAll('.payment-option');
            const razorpayBtn = document.getElementById('razorpayBtn');
            const confirmOrderBtn = document.getElementById('confirmOrderBtn');
            
            paymentOptions.forEach(opt => opt.classList.remove('selected'));
            target.closest('.payment-option').classList.add('selected');

            const paymentMethod = target.value;
            
            if (paymentMethod === 'razorpay') {
                if (razorpayBtn) razorpayBtn.style.display = 'block';
                if (confirmOrderBtn) confirmOrderBtn.style.display = 'none';
            } else {
                if (razorpayBtn) razorpayBtn.style.display = 'none';
                if (confirmOrderBtn) confirmOrderBtn.style.display = 'block';
            }
        }
        
        // Razorpay payment button
        else if (target.id === 'razorpayBtn' || target.closest('#razorpayBtn')) {
            e.preventDefault();
            e.stopPropagation();
            const grand_total = parseFloat(document.querySelector('.total-amount').textContent.replace('₹', '').replace(/,/g, ''));
            const options = {
                key: 'rzp_test_1DP5mmOlF5G5ag',
                amount: Math.round(grand_total * 100),
                currency: 'INR',
                name: 'Foodie Hunt',
                description: 'Food Delivery Order',
                image: 'uploads/IMG_20250425_112659.png-removebg-preview.png',
                handler: function(response) {
                    completeOrder(response.razorpay_payment_id, 'razorpay');
                },
                prefill: {
                    name: '<?php echo htmlspecialchars($user_data['name'] ?? 'Guest'); ?>',
                    email: '<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>',
                    contact: '<?php echo htmlspecialchars($user_data['phone'] ?? ''); ?>'
                },
                theme: {
                    color: '#e40754'
                },
                modal: {
                    ondismiss: function() {
                        showToast('Payment cancelled', 'info');
                    }
                }
            };

            const rzp1 = new Razorpay(options);
            rzp1.open();
        }
        
        // Confirm order button
        else if (target.id === 'confirmOrderBtn' || target.closest('#confirmOrderBtn')) {
            e.preventDefault();
            e.stopPropagation();
            const addressDisplay = document.getElementById('addressDisplay');
            
            const addressText = addressDisplay.textContent.trim();
            if (!addressText || addressText === 'No address saved. Please add one.') {
                showToast('Please provide a delivery address', 'error');
                return;
            }

            const deliveryAddress = addressDisplay.textContent.trim();
            const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;

            fetch('checkout.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `action=place_order&payment_method=${encodeURIComponent(paymentMethod)}&delivery_address=${encodeURIComponent(deliveryAddress)}&payment_id=`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showOrderSuccessPopup(data.order_id);
                } else {
                    showToast(data.message || 'Error placing order', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Error placing order', 'error');
            });
        }
    });

    // Function to show order success popup
    function showOrderSuccessPopup(orderId) {
        // Fetch order details from database
        fetch('get_order_details.php?order_id=' + orderId)
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    console.error('Failed to fetch order details');
                    return;
                }

                const overlay = document.createElement('div');
                overlay.style.cssText = `
                    position: fixed;
                    top: 0;
                    left: 0;
                    right: 0;
                    bottom: 0;
                    background: rgba(0, 0, 0, 0.7);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    z-index: 10002;
                    animation: fadeIn 0.3s ease-out;
                    overflow-y: auto;
                `;

                const modal = document.createElement('div');
                modal.style.cssText = `
                    background: white;
                    padding: clamp(20px, 5vw, 40px);
                    border-radius: 16px;
                    box-shadow: 0 25px 70px rgba(0, 0, 0, 0.4);
                    max-width: 600px;
                    width: 90%;
                    max-height: 90vh;
                    overflow-y: auto;
                    animation: popupSlideIn 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275);
                    margin: auto;
                `;

                // Header
                const header = document.createElement('div');
                header.style.cssText = `
                    text-align: center;
                    margin-bottom: 30px;
                    padding-bottom: 20px;
                    border-bottom: 2px solid #e0e0e0;
                `;

                const successIcon = document.createElement('div');
                successIcon.style.cssText = `
                    width: clamp(70px, 20vw, 100px);
                    height: clamp(70px, 20vw, 100px);
                    background: linear-gradient(135deg, #27ae60, #229954);
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    margin: 0 auto 20px;
                    box-shadow: 0 10px 30px rgba(39, 174, 96, 0.4);
                    animation: popupSlideIn 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
                    font-size: clamp(30px, 10vw, 50px);
                `;
                successIcon.innerHTML = '<i class="fas fa-check" style="font-size: inherit; color: white;"></i>';
                header.appendChild(successIcon);

                const title = document.createElement('h2');
                title.style.cssText = `
                    margin: 0 0 8px 0;
                    color: #2c3e50;
                    font-size: clamp(22px, 5vw, 28px);
                    font-weight: 800;
                    letter-spacing: -0.5px;
                    line-height: 1.2;
                `;
                title.textContent = 'Order Placed Successfully!';
                header.appendChild(title);

                const subtitle = document.createElement('p');
                subtitle.style.cssText = `
                    margin: 0;
                    color: #7f8c8d;
                    font-size: 14px;
                `;
                subtitle.textContent = 'Your delicious food is being prepared';
                header.appendChild(subtitle);

                modal.appendChild(header);

                // Order ID and Time
                const orderInfo = document.createElement('div');
                orderInfo.style.cssText = `
                    background: linear-gradient(135deg, #e8f5e9 0%, #f1f8f6 100%);
                    padding: clamp(10px, 3vw, 16px);
                    border-radius: 10px;
                    margin-bottom: 16px;
                    border-left: 4px solid #27ae60;
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: clamp(8px, 2vw, 10px);
                    align-items: center;
                `;

                const idSection = document.createElement('div');
                idSection.style.cssText = `
                    flex: 1;
                `;
                idSection.innerHTML = `
                    <div style="font-size: 11px; color: #666; font-weight: 600; text-transform: uppercase;">Order ID</div>
                    <div style="font-size: 18px; color: #e40754; font-weight: 700;">#${data.order.order_id}</div>
                `;
                orderInfo.appendChild(idSection);

                const timeSection = document.createElement('div');
                timeSection.style.cssText = `
                    flex: 1;
                    text-align: right;
                `;
                timeSection.innerHTML = `
                    <div style="font-size: 11px; color: #666; font-weight: 600; text-transform: uppercase;">Order Placed</div>
                    <div style="font-size: 14px; color: #2c3e50; font-weight: 700;">${data.order.formatted_date}</div>
                `;
                orderInfo.appendChild(timeSection);

                modal.appendChild(orderInfo);

                // Order Items Section
                const itemsSection = document.createElement('div');
                itemsSection.style.cssText = `
                    margin-bottom: 20px;
                `;

                const itemsTitle = document.createElement('h3');
                itemsTitle.style.cssText = `
                    font-size: 15px;
                    font-weight: 700;
                    color: #2c3e50;
                    margin: 0 0 12px 0;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                `;
                itemsTitle.innerHTML = '<i class="fas fa-shopping-bag"></i> Order Items';
                itemsSection.appendChild(itemsTitle);

                const itemsList = document.createElement('div');
                itemsList.style.cssText = `
                    max-height: 280px;
                    overflow-y: auto;
                    display: flex;
                    flex-direction: column;
                    gap: 8px;
                    padding-right: 4px;
                `;

                data.items.forEach(item => {
                    const itemEl = document.createElement('div');
                    itemEl.style.cssText = `
                        display: grid;
                        grid-template-columns: 50px 1fr 70px;
                        gap: 10px;
                        padding: 10px;
                        background: #f8f9fa;
                        border-radius: 6px;
                        border-left: 3px solid #e40754;
                        align-items: center;
                    `;

                    itemEl.innerHTML = `
                        <img src="uploads/${item.image}" alt="${item.name}" 
                             style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;">
                        <div style="min-width: 0;">
                            <div style="font-weight: 600; color: #2c3e50; font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${item.name}</div>
                            <div style="font-size: 11px; color: #7f8c8d; margin-top: 2px;">Qty: ${item.quantity}</div>
                        </div>
                        <div style="text-align: right; font-weight: 700; color: #e40754; font-size: 13px;">₹${(item.price * item.quantity).toFixed(2)}</div>
                    `;

                    itemsList.appendChild(itemEl);
                });

                itemsSection.appendChild(itemsList);
                modal.appendChild(itemsSection);

                // Delivery Address Section
                const addressSection = document.createElement('div');
                addressSection.style.cssText = `
                    margin-bottom: 16px;
                    padding: 12px;
                    background: linear-gradient(135deg, #e3f2fd 0%, #f3f9ff 100%);
                    border-radius: 8px;
                    border-left: 4px solid #2196F3;
                `;
                addressSection.innerHTML = `
                    <div style="font-size: 10px; color: #666; font-weight: 700; text-transform: uppercase; margin-bottom: 6px;">📍 Address</div>
                    <div style="font-weight: 600; color: #2c3e50; font-size: 13px; line-height: 1.4;">
                        ${data.order.delivery_address || 'No address provided'}
                    </div>
                `;
                modal.appendChild(addressSection);

                // User Information Section
                const userSection = document.createElement('div');
                userSection.style.cssText = `
                    margin-bottom: 16px;
                    padding: 12px;
                    background: linear-gradient(135deg, #f0f4ff 0%, #f8faff 100%);
                    border-radius: 8px;
                    border-left: 4px solid #667eea;
                    display: grid;
                    grid-template-columns: 1fr 1fr;
                    gap: 10px;
                `;
                userSection.innerHTML = `
                    <div>
                        <div style="font-size: 10px; color: #666; font-weight: 700; text-transform: uppercase; margin-bottom: 3px;">Name</div>
                        <div style="font-weight: 600; color: #2c3e50; font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${data.user.name}</div>
                    </div>
                    <div>
                        <div style="font-size: 10px; color: #666; font-weight: 700; text-transform: uppercase; margin-bottom: 3px;">Phone</div>
                        <div style="font-weight: 600; color: #2c3e50; font-size: 13px;">${data.user.phone || 'N/A'}</div>
                    </div>
                    <div style="grid-column: 1 / -1;">
                        <div style="font-size: 10px; color: #666; font-weight: 700; text-transform: uppercase; margin-bottom: 3px;">Email</div>
                        <div style="font-weight: 600; color: #2c3e50; font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${data.user.email || 'N/A'}</div>
                    </div>
                `;
                modal.appendChild(userSection);

                // Order Summary
                const summary = document.createElement('div');
                summary.style.cssText = `
                    background: linear-gradient(135deg, #fff5f5 0%, #fff9f9 100%);
                    padding: 12px;
                    border-radius: 8px;
                    margin-bottom: 16px;
                    border-left: 4px solid #e40754;
                `;

                summary.innerHTML = `
                    <div style="display: flex; justify-content: space-between; margin-bottom: 6px; font-size: 13px;">
                        <span style="color: #666;">Subtotal</span>
                        <span style="color: #666; font-weight: 600;">₹${data.order.subtotal.toFixed(2)}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding-bottom: 6px; border-bottom: 1px solid #e0e0e0; margin-bottom: 6px; font-size: 13px;">
                        <span style="color: #666;">Delivery Fee</span>
                        <span style="color: #e40754; font-weight: 600;">₹${data.order.delivery_fee.toFixed(2)}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-weight: 700; color: #e40754; font-size: 15px;">
                        <span>Total</span>
                        <span>₹${data.order.total_amount.toFixed(2)}</span>
                    </div>
                `;

                modal.appendChild(summary);

                // Status Badge
                const statusBadge = document.createElement('div');
                statusBadge.style.cssText = `
                    text-align: center;
                    padding: 8px;
                    background: #e8f5e9;
                    border-radius: 6px;
                    margin-bottom: 16px;
                `;
                statusBadge.innerHTML = `
                    <span style="color: #27ae60; font-weight: 700; font-size: 12px;">
                        <i class="fas fa-check-circle"></i> Order Confirmed
                    </span>
                `;
                modal.appendChild(statusBadge);

                // Buttons
                const buttonContainer = document.createElement('div');
                buttonContainer.style.cssText = `
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
                    gap: 10px;
                    margin-top: 4px;
                `;

                const ordersBtn = document.createElement('button');
                ordersBtn.style.cssText = `
                    padding: clamp(10px, 2.5vw, 14px) clamp(12px, 3vw, 20px);
                    border: 2px solid #e40754;
                    background: white;
                    color: #e40754;
                    border-radius: 8px;
                    cursor: pointer;
                    font-weight: 700;
                    font-size: clamp(12px, 2.2vw, 14px);
                    transition: all 0.3s;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    gap: 6px;
                    white-space: nowrap;
                    min-height: 44px;
                `;
                ordersBtn.innerHTML = '<i class="fas fa-list-check"></i> My Orders';
                ordersBtn.onmouseover = function() {
                    this.style.background = '#ffe5e5';
                    this.style.transform = 'translateY(-2px)';
                };
                ordersBtn.onmouseout = function() {
                    this.style.background = 'white';
                    this.style.transform = 'translateY(0)';
                };
                ordersBtn.addEventListener('click', function() {
                    window.location.href = 'my_orders.php';
                });
                buttonContainer.appendChild(ordersBtn);

                const trackBtn = document.createElement('button');
                trackBtn.style.cssText = `
                    padding: clamp(10px, 2.5vw, 14px) clamp(12px, 3vw, 20px);
                    border: none;
                    background: linear-gradient(135deg, #e40754, #d32f4f);
                    color: white;
                    border-radius: 8px;
                    cursor: pointer;
                    font-weight: 700;
                    font-size: clamp(12px, 2.2vw, 14px);
                    transition: all 0.3s;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    gap: 6px;
                    white-space: nowrap;
                    min-height: 44px;
                    box-shadow: 0 6px 20px rgba(228, 7, 84, 0.3);
                `;
                trackBtn.innerHTML = '<i class="fas fa-location-dot"></i> Delivery';
                trackBtn.onmouseover = function() {
                    this.style.transform = 'translateY(-2px)';
                    this.style.boxShadow = '0 8px 25px rgba(228, 7, 84, 0.4)';
                };
                trackBtn.onmouseout = function() {
                    this.style.transform = 'translateY(0)';
                    this.style.boxShadow = '0 6px 20px rgba(228, 7, 84, 0.3)';
                };
                trackBtn.addEventListener('click', function() {
                    window.location.href = 'track_order.php?order_id=' + data.order.order_id;
                });
                buttonContainer.appendChild(trackBtn);

                modal.appendChild(buttonContainer);
                overlay.appendChild(modal);
                document.body.appendChild(overlay);

                // Auto-close after 10 seconds and refresh page
                let autoCloseTimer = setTimeout(() => {
                    if (overlay && overlay.parentNode) {
                        overlay.style.animation = 'fadeOut 0.3s ease-out';
                        setTimeout(() => {
                            if (overlay.parentNode) {
                                overlay.remove();
                            }
                            // Refresh page after popup closes
                            window.location.reload();
                        }, 300);
                    }
                }, 10000);

                // Close on overlay click
                overlay.addEventListener('click', function(e) {
                    if (e.target === overlay) {
                        clearTimeout(autoCloseTimer);
                        overlay.remove();
                    }
                });

                // Clear timer on button clicks
                ordersBtn.addEventListener('click', function() {
                    clearTimeout(autoCloseTimer);
                });
                trackBtn.addEventListener('click', function() {
                    clearTimeout(autoCloseTimer);
                });
            })
            .catch(error => {
                console.error('Error fetching order details:', error);
            });
    }

    // Helper function to complete order
    function completeOrder(paymentId = null, paymentMethod = null) {
        if (!paymentMethod) {
            paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;
        }

        const addressDisplay = document.getElementById('addressDisplay');
        const deliveryAddress = addressDisplay.textContent.trim();

        if (!deliveryAddress) {
            showToast('Please provide a delivery address', 'error');
            return;
        }

        fetch('checkout.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `action=place_order&payment_method=${encodeURIComponent(paymentMethod)}&delivery_address=${encodeURIComponent(deliveryAddress)}&payment_id=${encodeURIComponent(paymentId || '')}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showOrderSuccessPopup(data.order_id);
            } else {
                showToast(data.message || 'Error placing order', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('Error placing order', 'error');
        });
    }
    </script>

    <!-- Reorder Popup Modal -->
    <div id="reorderModal" class="reorder-modal" style="display: none;">
        <div class="reorder-modal-overlay"></div>
        <div class="reorder-modal-content">
            <div class="reorder-modal-header">
                <div class="reorder-modal-title">
                    <i class="fas fa-redo"></i> Order Placed Successfully
                </div>
                <button class="reorder-modal-close" onclick="closeReorderModal()">&times;</button>
            </div>
            
            <div class="reorder-success-message">
                <i class="fas fa-check-circle"></i>
                <p>Your reorder has been added to cart!</p>
            </div>

            <div class="reorder-items-section">
                <h4 style="margin: 0 0 16px 0; font-size: 16px; font-weight: 600; color: #2c3e50;">
                    <i class="fas fa-shopping-bag"></i> Reordered Items
                </h4>
                <div id="reorderItemsList" class="reorder-items-list"></div>
            </div>

            <div class="reorder-action-buttons">
                <button class="reorder-btn-continue" onclick="closeReorderModal()">
                    <i class="fas fa-arrow-down"></i> Continue to Checkout
                </button>
            </div>
        </div>
    </div>

    <style>
        .reorder-modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 10000;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .reorder-modal-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            animation: fadeInOverlay 0.3s ease-out;
        }

        .reorder-modal-content {
            position: relative;
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
            animation: slideInReorder 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .reorder-modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 24px;
            border-radius: 16px 16px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: none;
        }

        .reorder-modal-title {
            font-size: 18px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .reorder-modal-close {
            background: none;
            border: none;
            color: white;
            font-size: 28px;
            cursor: pointer;
            padding: 0;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .reorder-modal-close:hover {
            transform: scale(1.1);
            opacity: 0.8;
        }

        .reorder-success-message {
            text-align: center;
            padding: 30px 24px 20px;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
        }

        .reorder-success-message i {
            font-size: 48px;
            color: #667eea;
            margin-bottom: 12px;
            display: block;
        }

        .reorder-success-message p {
            margin: 0;
            color: #2c3e50;
            font-size: 16px;
            font-weight: 600;
        }

        .reorder-items-section {
            padding: 24px;
            border-top: 1px solid #e0e0e0;
        }

        .reorder-items-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
            max-height: 300px;
            overflow-y: auto;
            padding-right: 8px;
        }

        .reorder-items-list::-webkit-scrollbar {
            width: 6px;
        }

        .reorder-items-list::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 3px;
        }

        .reorder-items-list::-webkit-scrollbar-thumb {
            background: #667eea;
            border-radius: 3px;
        }

        .reorder-items-list::-webkit-scrollbar-thumb:hover {
            background: #764ba2;
        }

        .reorder-item {
            display: grid;
            grid-template-columns: 60px 1fr 80px;
            gap: 12px;
            padding: 12px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #667eea;
            align-items: center;
        }

        .reorder-item-img {
            width: 60px;
            height: 60px;
            border-radius: 6px;
            object-fit: cover;
        }

        .reorder-item-info {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .reorder-item-name {
            font-weight: 600;
            color: #2c3e50;
            font-size: 14px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .reorder-item-qty {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 4px;
        }

        .reorder-item-price {
            text-align: right;
            font-weight: 700;
            color: #e40754;
            font-size: 14px;
        }

        .reorder-action-buttons {
            padding: 20px 24px;
            border-top: 1px solid #e0e0e0;
            display: flex;
            gap: 12px;
            justify-content: center;
        }

        .reorder-btn-continue {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 14px 32px;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .reorder-btn-continue:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(102, 126, 234, 0.3);
        }

        .reorder-btn-continue:active {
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

        @keyframes slideInReorder {
            from {
                opacity: 0;
                transform: scale(0.9) translateY(30px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        @media (max-width: 768px) {
            .reorder-modal-content {
                width: 95%;
                max-height: 85vh;
            }

            .reorder-item {
                grid-template-columns: 50px 1fr 70px;
            }

            .reorder-item-img {
                width: 50px;
                height: 50px;
            }

            .reorder-modal-header {
                padding: 16px 20px;
            }

            .reorder-items-section {
                padding: 20px;
            }

            .reorder-action-buttons {
                padding: 16px 20px;
            }
        }
    </style>

    <script>
        // Reorder modal functions
        function closeReorderModal() {
            const modal = document.getElementById('reorderModal');
            if (modal) {
                modal.style.display = 'none';
            }
        }

        function showReorderModal(items) {
            const modal = document.getElementById('reorderModal');
            const itemsList = document.getElementById('reorderItemsList');
            
            if (!modal || !itemsList) return;

            itemsList.innerHTML = '';

            if (items && items.length > 0) {
                items.forEach(item => {
                    const itemEl = document.createElement('div');
                    itemEl.className = 'reorder-item';
                    itemEl.innerHTML = `
                        <img src="uploads/${item.image}" alt="${item.name}" class="reorder-item-img">
                        <div class="reorder-item-info">
                            <div class="reorder-item-name">${item.name}</div>
                            <div class="reorder-item-qty">Qty: ${item.quantity}</div>
                        </div>
                        <div class="reorder-item-price">₹${(item.price * item.quantity).toFixed(2)}</div>
                    `;
                    itemsList.appendChild(itemEl);
                });
            }

            modal.style.display = 'flex';
        }

        // Check if page is loaded with reorder flag
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const isReorder = urlParams.get('reorder') === 'true';
            const orderId = urlParams.get('order_id');

            if (isReorder && orderId) {
                // Fetch reorder details from server
                fetch('get_reorder_items.php?order_id=' + orderId)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.items) {
                            showReorderModal(data.items);
                        }
                    })
                    .catch(error => {
                        console.error('Error fetching reorder items:', error);
                    });
            }
        });

        // Close modal when clicking overlay
        document.addEventListener('click', function(e) {
            const modal = document.getElementById('reorderModal');
            if (modal && e.target === modal) {
                closeReorderModal();
            }
        });

        // Close modal with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeReorderModal();
            }
        });

        // Handle navbar tab navigation on checkout page
        document.addEventListener('DOMContentLoaded', function() {
            // Get all navbar nav-links that point to hash sections
            const navLinks = document.querySelectorAll('.nav-link[href^="#"]');
            
            navLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    const href = this.getAttribute('href');
                    // If on checkout page, redirect to index with the hash
                    if (window.location.pathname.includes('checkout.php')) {
                        e.preventDefault();
                        window.location.href = 'index.php' + href;
                    }
                });
            });
        });
    </script>
    <script src="navbar.js"></script>
    <script src="checkout-address.js"></script>

</body>
</html>
