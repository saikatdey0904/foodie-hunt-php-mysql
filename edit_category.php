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

$old_slug = trim($_POST['old_slug'] ?? '');
$new_name = trim($_POST['new_name'] ?? '');
$new_slug = trim($_POST['new_slug'] ?? '');

if ($old_slug === '' || $new_name === '' || $new_slug === '') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid input']);
    exit;
}

// Check if new slug already exists and is different from old slug
$stmt = $conn->prepare("SELECT id FROM categories WHERE slug = ? AND slug != ?");
$stmt->bind_param("ss", $new_slug, $old_slug);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
    echo json_encode(['status' => 'error', 'message' => 'Category slug already exists']);
    exit;
}
$stmt->close();

// Update category
$stmt = $conn->prepare("UPDATE categories SET name = ?, slug = ? WHERE slug = ?");
$stmt->bind_param("sss", $new_name, $new_slug, $old_slug);
if ($stmt->execute()) {
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database error']);
}
$stmt->close();
$conn->close();
?>
