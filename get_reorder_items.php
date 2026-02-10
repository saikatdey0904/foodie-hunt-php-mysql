<?php
session_start();
header('Content-Type: application/json');

// Check if order_id is provided
if (!isset($_GET['order_id'])) {
    echo json_encode(['success' => false, 'message' => 'Order ID not provided']);
    exit();
}

include_once './admin/db_connect.php';

$order_id = intval($_GET['order_id']);

// Fetch order items
$items_query = "SELECT oi.menu_item_id, oi.quantity, mi.name, mi.price, mi.image 
                FROM order_items oi 
                LEFT JOIN menu_items mi ON oi.menu_item_id = mi.id 
                WHERE oi.order_id = ?";
$items_stmt = $conn->prepare($items_query);

if ($items_stmt === false) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit();
}

$items_stmt->bind_param("i", $order_id);
if (!$items_stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Failed to fetch order items']);
    exit();
}

$result = $items_stmt->get_result();

$items = [];

// Add items to response
while ($item = $result->fetch_assoc()) {
    $items[] = array(
        'id' => $item['menu_item_id'],
        'name' => $item['name'],
        'price' => floatval($item['price']),
        'quantity' => intval($item['quantity']),
        'image' => $item['image']
    );
}

$items_stmt->close();

echo json_encode([
    'success' => true, 
    'items' => $items
]);
?>
