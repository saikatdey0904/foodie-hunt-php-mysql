<?php
/**
 * Order Item Rating API
 * Handles customer ratings for delivered items
 */
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

include 'admin/db_connect.php';

$user_id = $_SESSION['user_id'];
$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($action === 'rate_item') {
    $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
    $menu_item_id = isset($_POST['menu_item_id']) ? intval($_POST['menu_item_id']) : 0;
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
    $review = isset($_POST['review']) ? trim($_POST['review']) : '';

    // Validate inputs
    if ($order_id <= 0 || $menu_item_id <= 0 || $rating < 1 || $rating > 5) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid input']);
        exit;
    }

    // Verify order belongs to user and is delivered
    $checkOrder = "SELECT o.id, o.delivery_status FROM orders o 
                   WHERE o.id = ? AND o.user_id = ?";
    $stmt = $conn->prepare($checkOrder);
    $stmt->bind_param("ii", $order_id, $user_id);
    $stmt->execute();
    $orderResult = $stmt->get_result();

    if ($orderResult->num_rows === 0) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Order not found']);
        exit;
    }

    $orderData = $orderResult->fetch_assoc();
    $status = strtolower(trim($orderData['delivery_status'] ?? ''));
    
    if (strpos($status, 'deliver') === false) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Can only rate delivered items']);
        exit;
    }

    // Insert or update rating
    $insertRating = "INSERT INTO order_ratings (order_id, menu_item_id, user_id, rating, review) 
                     VALUES (?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE 
                     rating = VALUES(rating), 
                     review = VALUES(review),
                     created_at = CURRENT_TIMESTAMP";
    
    $ratingStmt = $conn->prepare($insertRating);
    if (!$ratingStmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error']);
        exit;
    }

    $ratingStmt->bind_param("iiiss", $order_id, $menu_item_id, $user_id, $rating, $review);
    
    if ($ratingStmt->execute()) {
        // Update menu_items average rating
        $avgSQL = "SELECT AVG(rating) as avg_rating, COUNT(*) as count 
                   FROM order_ratings WHERE menu_item_id = ?";
        $avgStmt = $conn->prepare($avgSQL);
        $avgStmt->bind_param("i", $menu_item_id);
        $avgStmt->execute();
        $avgResult = $avgStmt->get_result();
        $avgData = $avgResult->fetch_assoc();

        $updateAvg = "UPDATE menu_items SET average_rating = ?, rating_count = ? WHERE id = ?";
        $updateStmt = $conn->prepare($updateAvg);
        $avgRating = round($avgData['avg_rating'], 2);
        $ratingCount = $avgData['count'];
        $updateStmt->bind_param("dii", $avgRating, $ratingCount, $menu_item_id);
        $updateStmt->execute();

        echo json_encode([
            'success' => true,
            'message' => 'Rating saved successfully',
            'rating' => $rating,
            'average_rating' => $avgRating,
            'rating_count' => $ratingCount
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to save rating']);
    }
    exit;
}

if ($action === 'get_ratings') {
    $order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
    
    if ($order_id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
        exit;
    }

    // Verify order belongs to user
    $checkOrder = "SELECT id FROM orders WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($checkOrder);
    $stmt->bind_param("ii", $order_id, $user_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    // Get all ratings for this order
    $ratingsSQL = "SELECT or.id, or.menu_item_id, or.rating, or.review, or.created_at, 
                          mi.name 
                   FROM order_ratings or
                   LEFT JOIN menu_items mi ON or.menu_item_id = mi.id
                   WHERE or.order_id = ? AND or.user_id = ?";
    
    $ratingStmt = $conn->prepare($ratingsSQL);
    $ratingStmt->bind_param("ii", $order_id, $user_id);
    $ratingStmt->execute();
    $ratingsResult = $ratingStmt->get_result();

    $ratings = [];
    while ($row = $ratingsResult->fetch_assoc()) {
        $ratings[] = $row;
    }

    echo json_encode([
        'success' => true,
        'ratings' => $ratings
    ]);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Invalid action']);
?>
