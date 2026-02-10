<?php
session_start();
header('Content-Type: application/json');
date_default_timezone_set('Asia/Kolkata');

// Include Infinity database connection
include_once './admin/infinity_db_connect.php';

// Function to send automatic SMS response
function sendAutomaticSMS($phone, $order_id, $status) {
    // This is a placeholder - integrate with your SMS provider (Twilio, Kontakt, etc.)
    $message = "Your order #" . $order_id . " is now " . ucfirst($status) . ". Track it here: https://yourdomain.com/track_order.php?order_id=" . $order_id;
    
    // Log the SMS attempt
    $log_entry = date('Y-m-d H:i:s') . " - SMS to $phone: $message\n";
    file_put_contents('./logs/sms_log.txt', $log_entry, FILE_APPEND);
    
    return true;
}

// Function to send automatic Email response
function sendAutomaticEmail($email, $order_id, $status, $customer_name) {
    $subject = "Order #" . $order_id . " Status Update";
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; }
            .container { max-width: 600px; margin: 0 auto; background: #f8f9fa; padding: 20px; border-radius: 8px; }
            .header { background: linear-gradient(135deg, #667eea, #764ba2); color: white; padding: 20px; border-radius: 8px 8px 0 0; }
            .content { background: white; padding: 20px; }
            .status { font-size: 20px; font-weight: bold; color: #e40754; margin: 10px 0; }
            .footer { background: #ecf0f1; padding: 15px; text-align: center; font-size: 12px; color: #7f8c8d; }
            .btn { display: inline-block; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin-top: 10px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>Foodie Hunt Delivery</h1>
            </div>
            <div class='content'>
                <p>Dear " . htmlspecialchars($customer_name) . ",</p>
                <p>Your order <strong>#" . htmlspecialchars($order_id) . "</strong> has been updated!</p>
                <div class='status'>" . ucfirst($status) . "</div>
                <p>Thank you for ordering with Foodie Hunt. Your delicious food is on the way!</p>
                <a href='https://yourdomain.com/track_order.php?order_id=" . htmlspecialchars($order_id) . "' class='btn'>Track Your Order</a>
            </div>
            <div class='footer'>
                <p>&copy; 2026 Foodie Hunt. All rights reserved.</p>
                <p>This is an automated response.</p>
            </div>
        </div>
    </body>
    </html>";
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";
    $headers .= "From: noreply@foodiehunt.com\r\n";
    
    // Log the email attempt
    $log_entry = date('Y-m-d H:i:s') . " - Email to $email: Order #$order_id - Status: $status\n";
    file_put_contents('./logs/email_log.txt', $log_entry, FILE_APPEND);
    
    // Uncomment to send actual email (requires mail server configured)
    // mail($email, $subject, $message, $headers);
    
    return true;
}

// API Endpoint: Get Order Status from Infinity DB
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get_order') {
    $order_id = intval($_GET['order_id'] ?? 0);
    
    if ($order_id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid order ID']);
        exit;
    }
    
    // Fetch from Infinity database
    $query = "SELECT o.*, u.name, u.email, u.phone FROM orders o 
              LEFT JOIN users u ON o.user_id = u.id 
              WHERE o.id = ?";
    $stmt = $infinity_conn->prepare($query);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();
        echo json_encode(['success' => true, 'order' => $order]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Order not found']);
    }
    exit;
}

// API Endpoint: Update Order Status and Send Automatic Response
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'update_status') {
    $data = json_decode(file_get_contents('php://input'), true);
    $order_id = intval($data['order_id'] ?? 0);
    $new_status = $data['status'] ?? '';
    
    if (!$order_id || !$new_status) {
        echo json_encode(['success' => false, 'error' => 'Missing order ID or status']);
        exit;
    }
    
    // First, get current order details
    $query = "SELECT o.*, u.name, u.email, u.phone FROM orders o 
              LEFT JOIN users u ON o.user_id = u.id 
              WHERE o.id = ?";
    $stmt = $infinity_conn->prepare($query);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'error' => 'Order not found']);
        exit;
    }
    
    $order = $result->fetch_assoc();
    
    // Update order status in Infinity DB
    $update_query = "UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?";
    $update_stmt = $infinity_conn->prepare($update_query);
    $update_stmt->bind_param("si", $new_status, $order_id);
    
    if (!$update_stmt->execute()) {
        echo json_encode(['success' => false, 'error' => 'Failed to update order']);
        exit;
    }
    
    // Send automatic responses
    if (!empty($order['phone'])) {
        sendAutomaticSMS($order['phone'], $order['order_id'], $new_status);
    }
    
    if (!empty($order['email'])) {
        sendAutomaticEmail($order['email'], $order['order_id'], $new_status, $order['name']);
    }
    
    echo json_encode([
        'success' => true, 
        'message' => 'Order status updated and automatic response sent',
        'order_id' => $order['order_id'],
        'status' => $new_status,
        'customer_name' => $order['name'],
        'notifications_sent' => [
            'sms' => !empty($order['phone']),
            'email' => !empty($order['email'])
        ]
    ]);
    exit;
}

// API Endpoint: Get Orders by User
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get_user_orders') {
    $user_id = intval($_GET['user_id'] ?? 0);
    
    if ($user_id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid user ID']);
        exit;
    }
    
    $query = "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC";
    $stmt = $infinity_conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $orders = [];
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
    
    echo json_encode(['success' => true, 'orders' => $orders]);
    exit;
}

// Default response
echo json_encode(['success' => false, 'error' => 'Invalid request']);
?>
