<?php
// =====================================
// Foodie_Hunt - XAMPP CONFIG (ADMIN)
// =====================================

// Database connection (XAMPP)
$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "foodie_hunt";

// Create connection
$conn = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

// Check connection
if (!$conn) {
    die("Database Connection Failed: " . mysqli_connect_error());
}

// =====================================
// SETTINGS
// =====================================

// Delivery duration (1 hour system)
define("DELIVERY_TIME_MINUTES", 60);

// Order ID prefix
define("ORDER_PREFIX", "DEL1H-");

// =====================================
// FUNCTIONS
// =====================================

// � Database Configuration Function
function getDbConfig() {
    return array(
        'host'     => 'localhost',
        'username' => 'root',
        'password' => '',
        'database' => 'foodie_hunt',
        'port'     => 3306
    );
}

// �🔢 Generate Public Order ID (DEL1H-1001)
function generateOrderCode($order_id) {
    return ORDER_PREFIX . (1000 + $order_id);
}

// Backwards-compatible wrapper used throughout application
function getOrderCode($order_id) {
    // Prefer existing generator if present
    if (function_exists('generateOrderCode')) return generateOrderCode($order_id);
    // Fallback formatting
    return ORDER_PREFIX . (1000 + intval($order_id));
}

// 🕒 Auto calculate expected delivery time
function expectedDeliveryTime($order_time) {
    return date("Y-m-d H:i:s", strtotime($order_time . " + " . DELIVERY_TIME_MINUTES . " minutes"));
}

// 🚚 Auto delivery status by time
function autoDeliveryStatus($order_time) {
    $now = time();
    $orderTime = strtotime($order_time);
    $diff = ($now - $orderTime) / 60;

    if ($diff < 10) return "Order Placed";
    if ($diff < 25) return "Preparing Food";
    if ($diff < 40) return "Picked Up";
    if ($diff < 60) return "Out for Delivery";
    return "Delivered";
}

// 🧠 Remaining time (for tracking page)
function remainingTime($order_time) {
    $end = strtotime($order_time . " + " . DELIVERY_TIME_MINUTES . " minutes");
    $remain = $end - time();

    if ($remain <= 0) return "Delivered";

    $min = floor($remain / 60);
    $sec = $remain % 60;

    return $min . " min " . $sec . " sec";
}

// 🚚 AUTO DELIVERY STATUS (1 HOUR SYSTEM)
function getAutoDeliveryStatus($order_time) {
    $now = time();
    $orderTs = strtotime($order_time);
    $diff = ($now - $orderTs) / 60;

    if ($diff < 10) return "Order Placed";
    if ($diff < 25) return "Preparing Food";
    if ($diff < 40) return "Picked Up";
    if ($diff < 60) return "Out for Delivery";
    return "Delivered";
}
?>
