<?php
/**
 * Live Rider Tracking API
 * Fetches real-time rider information and delivery status
 */

session_start();
include_once '../admin/db_connect.php';

header('Content-Type: application/json');

// Validate user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit();
}

$action = isset($_GET['action']) ? $_GET['action'] : '';
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$user_id = $_SESSION['user_id'];

// Get Rider Info for an Order
if ($action == 'get_rider' && $order_id > 0) {
    $sql = "SELECT 
            o.id,
            o.order_id,
            o.status,
            o.delivery_status,
            r.id as rider_id,
            r.name as rider_name,
            r.phone as rider_phone,
            r.profile_photo,
            r.rating,
            r.total_deliveries,
            r.bike_number,
            r.bike_image,
            r.availability_status,
            r.current_location,
            r.latitude,
            r.longitude,
            rd.assigned_at,
            rd.picked_up_at,
            rd.delivered_at,
            rd.delivery_status as delivery_stage
            FROM orders o
            LEFT JOIN riders r ON o.rider_id = r.id
            LEFT JOIN rider_deliveries rd ON rd.order_id = o.id AND rd.rider_id = r.id
            WHERE o.id = ? AND o.user_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $order_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();
        if ($order['rider_id']) {
            echo json_encode([
                'success' => true,
                'rider' => [
                    'id' => $order['rider_id'],
                    'name' => $order['rider_name'],
                    'phone' => $order['rider_phone'],
                    'profile_photo' => $order['profile_photo'],
                    'rating' => $order['rating'],
                    'total_deliveries' => $order['total_deliveries'],
                    'bike_number' => $order['bike_number'],
                    'bike_image' => $order['bike_image'],
                    'availability_status' => $order['availability_status'],
                    'current_location' => $order['current_location'],
                    'latitude' => $order['latitude'],
                    'longitude' => $order['longitude'],
                    'assigned_at' => $order['assigned_at'],
                    'picked_up_at' => $order['picked_up_at'],
                    'delivered_at' => $order['delivered_at'],
                    'delivery_status' => $order['delivery_stage'],
                    'delivery_status_text' => ucfirst(str_replace('_', ' ', $order['delivery_status'] ?? 'pending'))
                ]
            ]);
        } else {
            echo json_encode(['success' => true, 'rider' => null, 'message' => 'Rider not assigned yet']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Order not found']);
    }
    exit();
}

// Get All Rider Deliveries for a Customer
if ($action == 'get_customer_riders') {
    $sql = "SELECT DISTINCT
            r.*,
            COUNT(rd.id) as last_delivery_count,
            MAX(rd.delivered_at) as last_delivery_date
            FROM riders r
            INNER JOIN rider_deliveries rd ON r.id = rd.rider_id
            INNER JOIN orders o ON rd.order_id = o.id
            WHERE o.user_id = ? AND r.status = 'active'
            GROUP BY r.id
            ORDER BY r.rating DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $riders = [];
    while ($rider = $result->fetch_assoc()) {
        $riders[] = [
            'id' => $rider['id'],
            'name' => $rider['name'],
            'phone' => $rider['phone'],
            'profile_photo' => $rider['profile_photo'],
            'rating' => $rider['rating'],
            'total_deliveries' => $rider['total_deliveries'],
            'bike_number' => $rider['bike_number'],
            'last_delivery_date' => $rider['last_delivery_date']
        ];
    }

    echo json_encode([
        'success' => true,
        'riders' => $riders,
        'count' => count($riders)
    ]);
    exit();
}

// Update Location (for rider app)
if ($action == 'update_location' && isset($_POST['latitude']) && isset($_POST['longitude'])) {
    $rider_id = isset($_POST['rider_id']) ? intval($_POST['rider_id']) : 0;
    $latitude = floatval($_POST['latitude']);
    $longitude = floatval($_POST['longitude']);

    $sql = "UPDATE riders SET latitude = ?, longitude = ?, current_location = CONCAT('Lat: ', ?, ', Lng: ', ?) WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ddddi", $latitude, $latitude, $longitude, $longitude, $rider_id);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Location updated']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update location']);
    }
    exit();
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
?>
