<?php
/**
 * Assign Rider to Order
 * Handles rider assignment and tracking initialization
 */

// Include session initialization and validation
include 'session_init.php';

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Include database connection if not already included
if (!isset($conn)) {
    include 'db_connect.php';
}

header('Content-Type: application/json');

$order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
$rider_id = isset($_POST['rider_id']) ? intval($_POST['rider_id']) : 0;

if (!$order_id || !$rider_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid order or rider ID']);
    exit();
}

try {
    // Check if order exists
    $checkOrderSql = "SELECT id, rider_id FROM orders WHERE id = ?";
    $checkStmt = $conn->prepare($checkOrderSql);
    if (!$checkStmt) {
        throw new Exception($conn->error);
    }
    $checkStmt->bind_param("i", $order_id);
    if (!$checkStmt->execute()) {
        throw new Exception($checkStmt->error);
    }
    $orderResult = $checkStmt->get_result();
    if ($orderResult->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Order not found']);
        exit();
    }
    $orderData = $orderResult->fetch_assoc();
    $checkStmt->close();

    // Check if rider exists
    $checkRiderSql = "SELECT id, name, phone, profile_photo FROM riders WHERE id = ?";
    $riderStmt = $conn->prepare($checkRiderSql);
    if (!$riderStmt) {
        throw new Exception($conn->error);
    }
    $riderStmt->bind_param("i", $rider_id);
    if (!$riderStmt->execute()) {
        throw new Exception($riderStmt->error);
    }
    $riderResult = $riderStmt->get_result();
    if ($riderResult->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Rider not found']);
        exit();
    }
    $riderData = $riderResult->fetch_assoc();
    $riderStmt->close();

    // Start transaction
    $conn->begin_transaction();

    // Assign rider to order (update orders.rider_id)
    $assignSql = "UPDATE orders SET rider_id = ? WHERE id = ?";
    $stmt = $conn->prepare($assignSql);
    if (!$stmt) {
        throw new Exception($conn->error);
    }
    $stmt->bind_param("ii", $rider_id, $order_id);

    if (!$stmt->execute()) {
        throw new Exception("Failed to assign rider: " . $stmt->error);
    }
    $stmt->close();

    // Create rider delivery record
    $deliverySql = "INSERT INTO rider_deliveries (rider_id, order_id, assigned_at, delivery_status) 
                    VALUES (?, ?, NOW(), 'assigned')
                    ON DUPLICATE KEY UPDATE assigned_at = NOW(), delivery_status = 'assigned'";
    $stmt2 = $conn->prepare($deliverySql);
    if (!$stmt2) {
        throw new Exception($conn->error);
    }
    $stmt2->bind_param("ii", $rider_id, $order_id);

    if (!$stmt2->execute()) {
        throw new Exception("Failed to create delivery record: " . $stmt2->error);
    }
    $stmt2->close();

    // Update order status to 'Picked Up' only if not already in a later status
    $statusSql = "UPDATE orders SET delivery_status = 'Picked Up' 
                  WHERE id = ? AND delivery_status IN ('Order Placed', 'Confirmed', 'pending')";
    $stmt3 = $conn->prepare($statusSql);
    if (!$stmt3) {
        throw new Exception($conn->error);
    }
    $stmt3->bind_param("i", $order_id);

    if (!$stmt3->execute()) {
        throw new Exception("Failed to update order status: " . $stmt3->error);
    }
    $stmt3->close();

    // Commit transaction
    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Rider assigned successfully',
        'rider_id' => intval($rider_id),
        'rider_name' => $riderData['name'] ?? '',
        'rider_phone' => $riderData['phone'] ?? '',
        'rider_profile' => $riderData['profile_photo'] ?? ''
    ]);

} catch (Exception $e) {
    // Rollback on error
    if ($conn) {
        $conn->rollback();
    }
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

if (isset($conn)) {
    $conn->close();
}
?>
