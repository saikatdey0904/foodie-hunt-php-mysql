<?php
session_start();
header('Content-Type: application/json');

include_once './admin/db_connect.php';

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

$order_id = intval($_GET['order_id']);
$user_id = $_SESSION['user_id'];

// Fetch order details - ensure user can only see their own orders
$order_query = "SELECT 
                    o.id, o.order_id, o.user_id, o.delivery_address, 
                    o.created_at, o.status, o.total_amount,
                    o.payment_method
                FROM orders o 
                WHERE o.id = ? AND o.user_id = ?";
$order_stmt = $conn->prepare($order_query);

if ($order_stmt === false) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit();
}

$order_stmt->bind_param("ii", $order_id, $user_id);
if (!$order_stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Failed to fetch order']);
    exit();
}

$order_result = $order_stmt->get_result();
$order = $order_result->fetch_assoc();
$order_stmt->close();

if (!$order) {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit();
}

// Fetch customer details
$user_query = "SELECT id, name, email, phone FROM users WHERE id = ?";
$user_stmt = $conn->prepare($user_query);
$user_stmt->bind_param("i", $order['user_id']);
$user_stmt->execute();
$customer = $user_stmt->get_result()->fetch_assoc();
$user_stmt->close();

// Fetch order items
$items_query = "SELECT 
                    oi.menu_item_id, oi.quantity, 
                    COALESCE(oi.price, mi.price) as price,
                    mi.name, mi.image
                FROM order_items oi 
                LEFT JOIN menu_items mi ON oi.menu_item_id = mi.id 
                WHERE oi.order_id = ?";
$items_stmt = $conn->prepare($items_query);
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();

$items = [];
$subtotal = 0;

while ($item = $items_result->fetch_assoc()) {
    $item_total = floatval($item['price']) * intval($item['quantity']);
    $subtotal += $item_total;
    
    $items[] = [
        'id' => $item['menu_item_id'],
        'name' => $item['name'] ?? 'Item',
        'quantity' => intval($item['quantity']),
        'price' => floatval($item['price']),
        'image' => 'uploads/' . ($item['image'] ?? 'placeholder.png')
    ];
}

$items_stmt->close();

// Restaurant information
$restaurant = [
    'name' => 'Foodie Hunt',
    'tagline' => 'Food & Drink',
    'address' => 'Bangalore, India',
    'phone' => '+91 8597565181',
    'email' => 'info@foodiehunt.com',
    'website' => 'www.foodiehunt.com',
    'logo' => 'uploads/IMG_20250425_112659.png-removebg-preview.png'
];

// Calculate totals
$delivery_fee = 30;
$total_amount = $subtotal + $delivery_fee;

// Use calculated total if order total_amount is missing or zero
if (empty($order['total_amount']) || floatval($order['total_amount']) <= 0) {
    $order['total_amount'] = $total_amount;
}

// Format date
$order_date = new DateTime($order['created_at']);
$formatted_date = $order_date->format('d M Y, h:i A');

// Map status to display name
$status_map = [
    'pending' => 'Order Placed',
    'confirmed' => 'Confirmed',
    'preparing' => 'Preparing',
    'on_the_way' => 'On The Way',
    'delivered' => 'Delivered',
    'cancelled' => 'Cancelled'
];

$response = [
    'success' => true,
    'order' => [
        'order_id' => $order['order_id'],
        'created_at' => $formatted_date,
        'status' => $status_map[$order['status']] ?? ucfirst($order['status']),
        'delivery_address' => $order['delivery_address'] ?? 'Address not provided',
        'subtotal' => $subtotal,
        'delivery_fee' => $delivery_fee,
        'total_amount' => $total_amount,
        'payment_method' => $order['payment_method'] ?? 'cod'
    ],
    'customer' => [
        'name' => $customer['name'] ?? 'Guest',
        'email' => $customer['email'] ?? 'N/A',
        'phone' => $customer['phone'] ?? 'N/A'
    ],
    'items' => $items,
    'restaurant' => $restaurant
];

echo json_encode($response);
?>
