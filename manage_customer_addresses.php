<?php
/**
 * Manage Customer Addresses
 * Delete or set default address
 */

session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

include 'admin/db_connect.php';

$user_id = $_SESSION['user_id'];
$action = isset($_POST['action']) ? trim($_POST['action']) : '';
$address_id = isset($_POST['address_id']) ? intval($_POST['address_id']) : 0;

try {
    // Check if customer_addresses table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'customer_addresses'");
    if (!$table_check || $table_check->num_rows == 0) {
        throw new Exception('Address management not yet configured');
    }

    if ($action === 'delete') {
        // Delete address
        $stmt = $conn->prepare('DELETE FROM customer_addresses WHERE id = ? AND user_id = ?');
        if ($stmt === false) {
            throw new Exception('Prepare failed: ' . $conn->error);
        }
        $stmt->bind_param('ii', $address_id, $user_id);
        if (!$stmt->execute()) {
            throw new Exception('Error deleting address: ' . $stmt->error);
        }
        
        if ($stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'Address deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Address not found']);
        }
        $stmt->close();
        
    } else if ($action === 'set_default') {
        // Set as default address
        $conn->begin_transaction();
        
        // Atomically update all addresses using CASE statement
        // This prevents unique constraint violations by doing it in a single atomic operation
        $stmt = $conn->prepare('UPDATE customer_addresses SET is_default = CASE WHEN id = ? THEN 1 ELSE 0 END WHERE user_id = ?');
        if ($stmt === false) {
            throw new Exception('Prepare failed: ' . $conn->error);
        }
        $stmt->bind_param('ii', $address_id, $user_id);
        if (!$stmt->execute()) {
            throw new Exception('Error updating address defaults: ' . $stmt->error);
        }
        $stmt->close();
        
        // Get the address details to update users table
        $select_stmt = $conn->prepare('SELECT address_line1, city, postal_code FROM customer_addresses WHERE id = ?');
        if ($select_stmt === false) {
            throw new Exception('Prepare failed: ' . $conn->error);
        }
        $select_stmt->bind_param('i', $address_id);
        $select_stmt->execute();
        $result = $select_stmt->get_result();
        $address_data = $result->fetch_assoc();
        $select_stmt->close();
        
        if (!$address_data) {
            throw new Exception('Address not found');
        }
        
        // Update users table primary address
        $update_stmt = $conn->prepare('UPDATE users SET address = ?, city = ?, postal_code = ? WHERE id = ?');
        if ($update_stmt === false) {
            throw new Exception('Prepare failed: ' . $conn->error);
        }
        $update_stmt->bind_param('sssi', $address_data['address_line1'], $address_data['city'], $address_data['postal_code'], $user_id);
        if (!$update_stmt->execute()) {
            throw new Exception('Error updating users table: ' . $update_stmt->error);
        }
        $update_stmt->close();
        
        $conn->commit();
        
        echo json_encode(['success' => true, 'message' => 'Default address updated successfully']);
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    
} catch (Exception $e) {
    if (isset($conn)) {
        $conn->rollback();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>
