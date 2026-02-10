<?php
// Include session initialization and validation
include 'session_init.php';

date_default_timezone_set('Asia/Kolkata');
header('Content-Type: application/json');

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit();
}

// Include database connection if not already included
if (!isset($conn)) {
    include 'db_connect.php';
}

$order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;

if ($order_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    exit();
}

// Fetch order details
$order_query = "SELECT o.id, o.order_id, o.user_id, u.name, u.email, u.phone FROM orders o 
                LEFT JOIN users u ON o.user_id = u.id 
                WHERE o.id = ?";
$order_stmt = $conn->prepare($order_query);
$order_stmt->bind_param('i', $order_id);
$order_stmt->execute();
$order_result = $order_stmt->get_result();

if ($order_result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit();
}

$order = $order_result->fetch_assoc();
$order_stmt->close();

// Update order status to confirmed
$update_query = "UPDATE orders SET delivery_status = 'Confirmed', status = 'confirmed' WHERE id = ?";
$update_stmt = $conn->prepare($update_query);
$update_stmt->bind_param('i', $order_id);
$update_result = $update_stmt->execute();
$update_stmt->close();

if (!$update_result) {
    echo json_encode(['success' => false, 'message' => 'Failed to update order status']);
    exit();
}

// Create and send automatic message
$message_text = "Your order #{$order['order_id']} has been confirmed! Your delicious food is being prepared. Estimated delivery: 50-60 minutes.";

// Store message in database (if you have a messages table)
$message_query = "INSERT INTO messages (order_id, user_id, sender_type, message, created_at) VALUES (?, ?, 'admin', ?, NOW())";
$message_stmt = $conn->prepare($message_query);
if ($message_stmt) {
    $message_stmt->bind_param('iis', $order_id, $order['user_id'], $message_text);
    $message_stmt->execute();
    $message_stmt->close();
}

// Optional: Send email notification
if (!empty($order['email'])) {
    $to = $order['email'];
    $subject = "Order Confirmed - Foodie Hunt #" . $order['order_id'];
    $html_message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; }
            .container { max-width: 600px; margin: 0 auto; background: #f9f9f9; padding: 20px; border-radius: 10px; }
            .header { background: linear-gradient(135deg, #27ae60 0%, #229954 100%); color: white; padding: 20px; border-radius: 8px 8px 0 0; }
            .content { background: white; padding: 30px; }
            .order-info { background: #f0f0f0; padding: 15px; border-radius: 8px; margin: 20px 0; }
            .footer { background: #333; color: white; text-align: center; padding: 15px; border-radius: 0 0 8px 8px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Order Confirmed!</h2>
            </div>
            <div class='content'>
                <p>Hi " . htmlspecialchars($order['name']) . ",</p>
                <p>Great news! Your order has been confirmed and is now being prepared.</p>
                <div class='order-info'>
                    <p><strong>Order ID:</strong> #" . htmlspecialchars($order['order_id']) . "</p>
                    <p><strong>Status:</strong> Confirmed</p>
                    <p><strong>Estimated Delivery:</strong> 50-60 minutes</p>
                </div>
                <p>Thank you for choosing Foodie Hunt! Your delicious food will arrive shortly.</p>
                <p>For tracking, visit: <a href='http://localhost/VS%20CODE%20AI/Foodie_Hunt/my_orders.php'>Track Your Order</a></p>
            </div>
            <div class='footer'>
                <p>&copy; 2024 Foodie Hunt. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>";
    
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: noreply@foodiehunt.com\r\n";
    
    @mail($to, $subject, $html_message, $headers);
}

// Optional: Send SMS notification (if Twilio or similar is configured)
// This is optional - implement if SMS gateway is setup

echo json_encode([
    'success' => true,
    'message' => 'Order confirmed! Customer notified automatically.',
    'notification_sent_to' => $order['email'] ?? 'No email on file'
]);
?>
