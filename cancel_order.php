<?php
session_start();
date_default_timezone_set('Asia/Kolkata');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit();
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

// Get order ID from POST
$order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;

if ($order_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    exit();
}

// Database connection
include_once './admin/db_connect.php';

if (!isset($conn) || $conn === null || $conn === false) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

$user_id = $_SESSION['user_id'];

// First, verify that the order belongs to the logged-in user
$verify_query = "SELECT id, status FROM orders WHERE id = ? AND user_id = ?";
$verify_stmt = $conn->prepare($verify_query);

if ($verify_stmt === false) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit();
}

$verify_stmt->bind_param("ii", $order_id, $user_id);
if (!$verify_stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit();
}

$verify_result = $verify_stmt->get_result();
if ($verify_result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit();
}

$order = $verify_result->fetch_assoc();

// Check if order is already cancelled or delivered
if (in_array(strtolower($order['status']), ['cancelled', 'delivered'])) {
    echo json_encode(['success' => false, 'message' => 'Cannot cancel this order']);
    exit();
}

// Update order status to cancelled
$cancel_query = "UPDATE orders SET status = 'cancelled', updated_at = NOW() WHERE id = ? AND user_id = ?";
$cancel_stmt = $conn->prepare($cancel_query);

if ($cancel_stmt === false) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit();
}

$cancel_stmt->bind_param("ii", $order_id, $user_id);

if (!$cancel_stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Failed to cancel order']);
    exit();
}

// Return success response
echo json_encode([
    'success' => true,
    'message' => 'Order cancelled successfully',
    'order_id' => $order_id
]);

$verify_stmt->close();
$cancel_stmt->close();
$conn->close();
?>
