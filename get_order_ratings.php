<?php
/**
 * Get Order Ratings for Admin Dashboard
 * Fetches customer ratings for delivered orders
 */

// Include session initialization and validation
include 'session_init.php';

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Include database connection
if (!isset($conn)) {
    include 'db_connect.php';
}

header('Content-Type: application/json');

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if (!$order_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    exit();
}

try {
    // Get all ratings for this order with customer info
    $sql = "SELECT 
            or.id as rating_id,
            or.order_id,
            or.menu_item_id,
            or.user_id,
            or.rating,
            or.review,
            or.created_at,
            mi.name as item_name,
            mi.image as item_image,
            u.name as customer_name,
            u.email as customer_email,
            u.phone as customer_phone
            FROM order_ratings or
            LEFT JOIN menu_items mi ON or.menu_item_id = mi.id
            LEFT JOIN users u ON or.user_id = u.id
            WHERE or.order_id = ?
            ORDER BY or.created_at DESC";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception($conn->error);
    }

    $stmt->bind_param("i", $order_id);
    if (!$stmt->execute()) {
        throw new Exception($stmt->error);
    }

    $result = $stmt->get_result();
    $ratings = [];

    while ($row = $result->fetch_assoc()) {
        $ratings[] = [
            'id' => intval($row['rating_id']),
            'menu_item_id' => intval($row['menu_item_id']),
            'item_name' => $row['item_name'] ?? 'Unknown Item',
            'item_image' => $row['item_image'] ?? '',
            'rating' => intval($row['rating']),
            'review' => $row['review'] ?? '',
            'customer_name' => $row['customer_name'] ?? 'Anonymous',
            'customer_email' => $row['customer_email'] ?? '',
            'customer_phone' => $row['customer_phone'] ?? '',
            'created_at' => $row['created_at']
        ];
    }

    // Get average rating for this order
    $avgSql = "SELECT AVG(rating) as avg_rating, COUNT(*) as total_ratings 
               FROM order_ratings WHERE order_id = ?";
    $avgStmt = $conn->prepare($avgSql);
    $avgStmt->bind_param("i", $order_id);
    $avgStmt->execute();
    $avgResult = $avgStmt->get_result();
    $avgData = $avgResult->fetch_assoc();

    echo json_encode([
        'success' => true,
        'order_id' => intval($order_id),
        'ratings' => $ratings,
        'average_rating' => floatval($avgData['avg_rating'] ?? 0),
        'total_ratings' => intval($avgData['total_ratings'] ?? 0)
    ]);

    $stmt->close();

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>
