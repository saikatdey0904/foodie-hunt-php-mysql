<?php
session_start();
header('Content-Type: application/json');
include 'admin/db_connect.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['item_id']) || !isset($data['name']) || !isset($data['price'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$item_id = intval($data['item_id']);
$name = $data['name'];
$price = floatval($data['price']);
$image = $data['image'] ?? '';

// Verify item exists in database
$stmt = $conn->prepare('SELECT id, name, price, image FROM menu_items WHERE id = ?');
$stmt->bind_param('i', $item_id);
$stmt->execute();
$result = $stmt->get_result();
$db_item = $result->fetch_assoc();
$stmt->close();

if (!$db_item) {
    echo json_encode(['success' => false, 'message' => 'Item not found']);
    exit;
}

// Initialize cart in session if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

// Add or update item in cart
if (isset($_SESSION['cart'][$item_id])) {
    $_SESSION['cart'][$item_id]['quantity'] += 1;
} else {
    $_SESSION['cart'][$item_id] = array(
        'id' => $item_id,
        'name' => $db_item['name'],
        'price' => $db_item['price'],
        'image' => $db_item['image'],
        'quantity' => 1
    );
}

echo json_encode(['success' => true, 'message' => 'Item added to cart']);
?>
