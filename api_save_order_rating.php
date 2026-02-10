<?php
/**
 * API: Save Order Rating
 * Description: Saves a 5-star rating and optional feedback for a delivered order
 * Security: Validates user ownership of order, requires authenticated session
 * Method: POST
 */

session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Validate request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

// Get and validate input parameters
$order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
$rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
$feedback = isset($_POST['feedback']) ? trim($_POST['feedback']) : '';

// Validate rating value
if ($rating < 1 || $rating > 5) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid rating. Must be between 1 and 5.']);
    exit();
}

// Validate order_id
if ($order_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid order ID.']);
    exit();
}

// Database connection
include_once './admin/db_connect.php';

// Check if connection exists
if (!isset($conn) || $conn === null || $conn === false) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit();
}

// Verify order exists and belongs to the user
$order_check_query = "SELECT id, delivery_status, user_id FROM orders WHERE id = ? AND user_id = ?";
$order_stmt = $conn->prepare($order_check_query);
if (!$order_stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    exit();
}

$order_stmt->bind_param("ii", $order_id, $user_id);
if (!$order_stmt->execute()) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $order_stmt->error]);
    $order_stmt->close();
    exit();
}

$order_result = $order_stmt->get_result();
if ($order_result->num_rows === 0) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Order not found or you do not have permission to rate this order.']);
    $order_stmt->close();
    exit();
}

$order_data = $order_result->fetch_assoc();
$order_stmt->close();

// Check if order is delivered
$delivery_status = strtolower($order_data['delivery_status']);
if (strpos($delivery_status, 'deliver') === false) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Order must be delivered before rating.']);
    exit();
}

// Sanitize feedback
$feedback = $conn->real_escape_string(substr($feedback, 0, 500)); // Limit to 500 characters

// Insert or update rating
// Using INSERT...ON DUPLICATE KEY UPDATE to handle existing ratings
$rating_query = "INSERT INTO order_delivery_ratings (order_id, user_id, rating, feedback, created_at, updated_at) 
                 VALUES (?, ?, ?, ?, NOW(), NOW())
                 ON DUPLICATE KEY UPDATE 
                 rating = VALUES(rating), 
                 feedback = VALUES(feedback), 
                 updated_at = NOW()";

$rating_stmt = $conn->prepare($rating_query);
if (!$rating_stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    exit();
}

$rating_stmt->bind_param("iiss", $order_id, $user_id, $rating, $feedback);

if (!$rating_stmt->execute()) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to save rating: ' . $rating_stmt->error]);
    $rating_stmt->close();
    exit();
}

$rating_stmt->close();

// Return success response with the saved rating details
http_response_code(200);
echo json_encode([
    'success' => true, 
    'message' => 'Rating saved successfully!',
    'data' => [
        'order_id' => $order_id,
        'rating' => $rating,
        'feedback' => $feedback,
        'timestamp' => date('Y-m-d H:i:s')
    ]
]);
exit();
