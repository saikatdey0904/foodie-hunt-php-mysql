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

$name = trim($_POST['name'] ?? '');
$slug = trim($_POST['slug'] ?? '');

if ($name === '' || $slug === '') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid input']);
    exit;
}

// Check if category already exists
$stmt = $conn->prepare("SELECT id FROM categories WHERE slug = ?");
$stmt->bind_param("s", $slug);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    echo json_encode(['status' => 'error', 'message' => 'Category already exists']);
    exit;
}
$stmt->close();

// Insert new category
$stmt = $conn->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
$stmt->bind_param("ss", $name, $slug);
if ($stmt->execute()) {
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database error']);
}
$stmt->close();
$conn->close();
?>
