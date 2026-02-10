<?php
session_start();
header('Content-Type: application/json');

// Initialize cart in session if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

// Calculate total items count
$count = 0;
foreach ($_SESSION['cart'] as $item) {
    $count += $item['quantity'];
}

echo json_encode(['count' => $count]);
?>
