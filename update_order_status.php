<?php
// admin/update_order_status.php
// Include session initialization and validation
include 'session_init.php';

// Include database connection if not already included
if (!isset($conn)) {
    include_once __DIR__ . '/db_connect.php'; // loads admin/config.php via db_connect
}

// Admin only
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}
}

// Accept POST params
$order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
$new_status = isset($_POST['status']) ? trim($_POST['status']) : '';
// canonical status keys used by the 1-hour tracker
$allowed = ['order_placed','preparing_food','picked_up','out_for_delivery','delivered','cancelled'];
if ($order_id <= 0 || $new_status === '' || !in_array(strtolower($new_status), $allowed)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
} 

// Always use delivery_status column (synced with admin and customer pages)
$status_col = 'delivery_status';

// Verify column exists, create if needed
$checkCol = $conn->prepare("SELECT COUNT(*) AS cnt FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = ?");
if ($checkCol) {
    $checkCol->bind_param('s', $status_col);
    $checkCol->execute();
    $res = $checkCol->get_result();
    $r = $res->fetch_assoc();
    if (!isset($r['cnt']) || intval($r['cnt']) === 0) {
        $conn->query("ALTER TABLE orders ADD COLUMN delivery_status VARCHAR(100) DEFAULT 'Order Placed'");
    }
    $checkCol->close();
}

// Update local orders table - use delivery_status column
$upd = $conn->prepare("UPDATE orders SET $status_col = ? WHERE id = ?");
if (!$upd) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB error']);
    exit;
}
$upd->bind_param('si', $new_status, $order_id);
if (!$upd->execute()) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to update order status locally']);
    exit;
}
$upd->close();

// Fetch tracking_id and order_code (if any) to sync
$tracking_id = null;
$order_code = null;
$stmt = $conn->prepare("SELECT tracking_id, order_code FROM orders WHERE id = ? LIMIT 1");
$stmt->bind_param('i', $order_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res && $row = $res->fetch_assoc()) {
    $tracking_id = $row['tracking_id'];
    $order_code = $row['order_code'] ?? null;
}
$stmt->close();

// Use sync helper: add a sync log (update) and attempt an immediate sync. If it fails it will be retried by cron.
include_once __DIR__ . '/deliverx_sync_helper.php';
$payload = ['status' => $new_status, 'order_code' => $order_code];
$log_id = deliverx_add_sync_log($conn, $order_id, $tracking_id, 'update', $payload);
$synced = false;
if ($log_id) {
    $res_sync = deliverx_attempt_sync($conn, $log_id);
    $synced = !empty($res_sync['success']) && $res_sync['success'] === true;
}

echo json_encode(['success' => true, 'synced' => $synced]);
exit;
?>