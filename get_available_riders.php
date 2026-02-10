<?php
/**
 * Get Available Riders API
 * Returns list of active riders for assignment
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

// Get all active riders with their delivery stats
$sql = "SELECT 
    id,
    name,
    phone,
    bike_number,
    bike_type,
    profile_photo,
    total_deliveries,
    rating,
    availability_status,
    status
    FROM riders
    WHERE status = 'active'
    ORDER BY rating DESC, total_deliveries DESC";

$result = $conn->query($sql);
$riders = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $riders[] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'phone' => $row['phone'],
            'bike_number' => $row['bike_number'],
            'bike_type' => $row['bike_type'],
            'profile_photo' => $row['profile_photo'],
            'total_deliveries' => $row['total_deliveries'],
            'rating' => $row['rating'],
            'availability_status' => $row['availability_status'],
            'status' => $row['status']
        ];
    }
}

echo json_encode([
    'success' => true,
    'riders' => $riders,
    'count' => count($riders)
]);
?>
