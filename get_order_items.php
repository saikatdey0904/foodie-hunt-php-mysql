<?php
// Database connection
$conn = mysqli_connect("localhost", "root", "", "foodie_hunt");
if (!$conn) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Database connection failed']);
    exit();
}

header('Content-Type: application/json');

// Get order ID from query parameter
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if ($order_id <= 0) {
    echo json_encode(['error' => 'Invalid order ID', 'items' => []]);
    exit();
}

// Fetch order items with menu item details
$query = "SELECT oi.*, mi.name, mi.price 
          FROM order_items oi 
          LEFT JOIN menu_items mi ON oi.menu_item_id = mi.id 
          WHERE oi.order_id = ?";

$stmt = $conn->prepare($query);
if ($stmt === false) {
    echo json_encode(['error' => 'Query preparation failed', 'items' => []]);
    exit();
}

$stmt->bind_param("i", $order_id);
if (!$stmt->execute()) {
    echo json_encode(['error' => 'Query execution failed', 'items' => []]);
    exit();
}

$result = $stmt->get_result();
$items = [];

while ($row = $result->fetch_assoc()) {
    $items[] = [
        'id' => $row['id'],
        'name' => $row['name'] ?? 'Item',
        'quantity' => intval($row['quantity'] ?? 1),
        'price' => floatval($row['price'] ?? 0)
    ];
}

$stmt->close();
$conn->close();

echo json_encode([
    'success' => true,
    'items' => $items,
    'count' => count($items)
]);
