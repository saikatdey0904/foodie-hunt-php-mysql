<?php
/**
 * Get Order Tracking Data API
 * Returns complete order and rider information for tracking modal
 * Used by: my_orders.php tracking modal
 */

session_start();
include_once './admin/db_connect.php';

header('Content-Type: application/json');

// Validate user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$user_id = $_SESSION['user_id'];

if (!$order_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    exit();
}

try {
    // Fetch order with rider details
    $sql = "SELECT 
            o.id,
            o.order_id,
            o.user_id,
            o.total_amount,
            o.delivery_status,
            o.status,
            o.created_at,
            o.rider_id,
            r.id as rider_id_check,
            r.name as rider_name,
            r.phone as rider_phone,
            r.profile_photo,
            r.rating,
            r.total_deliveries,
            r.bike_number,
            r.availability_status,
            r.current_location,
            rd.assigned_at,
            rd.picked_up_at,
            rd.delivered_at
            FROM orders o
            LEFT JOIN riders r ON o.rider_id = r.id
            LEFT JOIN rider_deliveries rd ON rd.order_id = o.id AND rd.rider_id = o.rider_id
            WHERE o.id = ? AND o.user_id = ?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception($conn->error);
    }

    $stmt->bind_param("ii", $order_id, $user_id);
    if (!$stmt->execute()) {
        throw new Exception($stmt->error);
    }

    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Order not found']);
        exit();
    }

    $order = $result->fetch_assoc();
    
    // Calculate estimated time based on delivery status
    $estimatedTime = 50; // default in minutes
    if ($order['delivery_status']) {
        $status_lower = strtolower($order['delivery_status']);
        if (strpos($status_lower, 'placed') !== false) {
            $estimatedTime = 50;
        } elseif (strpos($status_lower, 'preparing') !== false || strpos($status_lower, 'confirmed') !== false) {
            $estimatedTime = 35;
        } elseif (strpos($status_lower, 'picked') !== false || strpos($status_lower, 'out') !== false) {
            $estimatedTime = 15;
        } elseif (strpos($status_lower, 'delivered') !== false) {
            $estimatedTime = 0;
        }
    }

    // Calculate order progress percentage
    $progress = 25; // default
    if ($order['delivery_status']) {
        $status_lower = strtolower($order['delivery_status']);
        if (strpos($status_lower, 'delivered') !== false) {
            $progress = 100;
        } elseif (strpos($status_lower, 'out') !== false) {
            $progress = 80;
        } elseif (strpos($status_lower, 'picked') !== false) {
            $progress = 60;
        } elseif (strpos($status_lower, 'preparing') !== false || strpos($status_lower, 'confirmed') !== false) {
            $progress = 40;
        } else {
            $progress = 25;
        }
    }

    // Build response
    $response = [
        'success' => true,
        'order' => [
            'id' => intval($order['id']),
            'order_id' => $order['order_id'] ?? '',
            'amount' => floatval($order['total_amount'] ?? 0),
            'status' => $order['delivery_status'] ?? 'Pending',
            'created_at' => $order['created_at'],
            'progress' => $progress,
            'estimated_time' => $estimatedTime
        ],
        'rider' => null
    ];

    // Add rider details if assigned
    if ($order['rider_id'] && $order['rider_id_check']) {
        $response['rider'] = [
            'id' => intval($order['rider_id']),
            'name' => $order['rider_name'] ?? 'Unknown',
            'phone' => $order['rider_phone'] ?? '',
            'profile_photo' => $order['profile_photo'] ?? '',
            'rating' => floatval($order['rating'] ?? 0),
            'total_deliveries' => intval($order['total_deliveries'] ?? 0),
            'bike_number' => $order['bike_number'] ?? '',
            'availability_status' => $order['availability_status'] ?? 'offline',
            'current_location' => $order['current_location'] ?? '',
            'assigned_at' => $order['assigned_at'],
            'picked_up_at' => $order['picked_up_at'],
            'delivered_at' => $order['delivered_at']
        ];
    }

    echo json_encode($response);
    $stmt->close();

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

$conn->close();
?>
