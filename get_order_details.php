<?php
session_start();
date_default_timezone_set('Asia/Kolkata');
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit();
}

// Check if order_id is provided
if (!isset($_GET['order_id'])) {
    echo json_encode(['success' => false, 'message' => 'Order ID not provided']);
    exit();
}

include './admin/db_connect.php';

$order_id_param = isset($_GET['order_id']) ? trim($_GET['order_id']) : '';
$user_id = $_SESSION['user_id'];

// Fetch order details BY order_id (string), not id (int)
$order_query = "SELECT * FROM orders WHERE order_id = ? AND user_id = ?";
$order_stmt = $conn->prepare($order_query);

if ($order_stmt === false) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit();
}

$order_stmt->bind_param('si', $order_id_param, $user_id);
if (!$order_stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Failed to fetch order']);
    exit();
}

$order_result = $order_stmt->get_result();
if ($order_result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit();
}

$order = $order_result->fetch_assoc();
$order_stmt->close();

// Fetch user information
$user_query = "SELECT name, email, phone FROM users WHERE id = ?";
$user_stmt = $conn->prepare($user_query);
$user_stmt->bind_param('i', $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();
$user_stmt->close();

// Fetch order items with ratings
$items_query = "SELECT oi.menu_item_id, oi.quantity, oi.price, mi.name, mi.image, 
                COALESCE(mi.average_rating, 0) as average_rating, 
                COALESCE(mi.rating_count, 0) as rating_count
                FROM order_items oi 
                LEFT JOIN menu_items mi ON oi.menu_item_id = mi.id 
                WHERE oi.order_id = ?";

$items_stmt = $conn->prepare($items_query);

if ($items_stmt === false) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit();
}

$items_stmt->bind_param('i', $order['id']);
if (!$items_stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Failed to fetch items']);
    exit();
}

$items_result = $items_stmt->get_result();
$items = [];

while ($item = $items_result->fetch_assoc()) {
    $items[] = [
        'id' => $item['menu_item_id'],
        'name' => $item['name'] ?? 'Item',
        'quantity' => intval($item['quantity']),
        'price' => floatval($item['price']),
        'image' => $item['image'] ?? 'placeholder.png',
        'average_rating' => floatval($item['average_rating']),
        'rating_count' => intval($item['rating_count'])
    ];
}

$items_stmt->close();

// Calculate totals
$subtotal = 0;
foreach ($items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}

$delivery_fee = 30;
$total_amount = $subtotal + $delivery_fee;

// Format the date
$order_date = new DateTime($order['created_at']);
$formatted_date = $order_date->format('d M Y, h:i A');

echo json_encode([
    'success' => true,
    'order' => [
        'id' => $order['id'],
        'order_id' => $order['order_id'],
        'status' => $order['delivery_status'] ?? 'Order Placed',
        'formatted_date' => $formatted_date,
        'subtotal' => $subtotal,
        'delivery_fee' => $delivery_fee,
        'total_amount' => $total_amount,
        'delivery_address' => $order['delivery_address'] ?? ''
    ],
    'user' => [
        'name' => $user['name'] ?? 'Guest',
        'email' => $user['email'] ?? '',
        'phone' => $user['phone'] ?? ''
    ],
    'items' => $items
]);
?>
