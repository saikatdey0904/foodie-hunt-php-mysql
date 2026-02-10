<?php
// Include session initialization and validation
include 'session_init.php';

if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

// Include database connection if not already included
if (!isset($conn)) {
    include 'db_connect.php';
}

$slug = trim($_POST['slug'] ?? '');

if ($slug === '') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid category']);
    exit;
}

// Optional: Check if category is used in menu_items before deleting
$stmt = $conn->prepare("SELECT COUNT(*) FROM menu_items WHERE category = ?");
$stmt->bind_param("s", $slug);
$stmt->execute();
$stmt->bind_result($count);
$stmt->fetch();
$stmt->close();

if ($count > 0) {
    echo json_encode(['status' => 'error', 'message' => 'Cannot delete category in use']);
    exit;
}

// Delete category
$stmt = $conn->prepare("DELETE FROM categories WHERE slug = ?");
$stmt->bind_param("s", $slug);
if ($stmt->execute()) {
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database error']);
}
$stmt->close();
$conn->close();
?>