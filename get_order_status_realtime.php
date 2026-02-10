<?php
/**
 * Real-Time Order Status API
 * Allows customer pages to fetch latest order status via AJAX
 * 
 * Usage:
 * fetch('get_order_status_realtime.php?order_id=123')
 *   .then(r => r.json())
 *   .then(data => console.log(data.delivery_status))
 */

session_start();
header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

include 'admin/db_connect.php';

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$user_id = $_SESSION['user_id'];

if ($order_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    exit;
}

// Fetch order with ownership verification (security)
$query = "SELECT id, order_id, delivery_status, status, user_id, total_amount, created_at 
          FROM orders 
          WHERE id = ? AND user_id = ?";

$stmt = $conn->prepare($query);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

$stmt->bind_param("ii", $order_id, $user_id);
if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Execute error']);
    exit;
}

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit;
}

$order = $result->fetch_assoc();
$stmt->close();

// Return current status
echo json_encode([
    'success' => true,
    'order_id' => $order['order_id'],
    'delivery_status' => $order['delivery_status'] ?? $order['status'] ?? 'Order Placed',
    'total_amount' => $order['total_amount'],
    'created_at' => $order['created_at'],
    'timestamp' => date('Y-m-d H:i:s')
]);

$conn->close();
?>
