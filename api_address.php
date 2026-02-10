<?php
/**
 * Address Management API
 * Handles all CRUD operations for customer addresses
 */

session_start();
header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

include 'admin/db_connect.php';

$user_id = $_SESSION['user_id'];
$action = isset($_POST['action']) ? trim($_POST['action']) : '';

// Ensure customer_addresses table exists
$create_table_sql = "CREATE TABLE IF NOT EXISTS customer_addresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    address_line1 VARCHAR(255) NOT NULL,
    landmark VARCHAR(255),
    city VARCHAR(255) NOT NULL,
    postal_code VARCHAR(10) NOT NULL,
    contact_number VARCHAR(15),
    is_default BOOLEAN DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX (user_id, is_default)
)";

if (!$conn->query($create_table_sql)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
    exit;
}

try {
    switch ($action) {
        case 'get_all':
            getAll();
            break;
        case 'get_single':
            getSingle();
            break;
        case 'add':
            addAddress();
            break;
        case 'update':
            updateAddress();
            break;
        case 'delete':
            deleteAddress();
            break;
        case 'set_default':
            setDefault();
            break;
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

// Get all addresses for user
function getAll() {
    global $conn, $user_id;
    
    $stmt = $conn->prepare('
        SELECT id, address_line1, landmark, city, postal_code, contact_number, is_default, created_at, updated_at 
        FROM customer_addresses 
        WHERE user_id = ? 
        ORDER BY is_default DESC, created_at DESC
    ');
    
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }
    
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $addresses = [];
    
    while ($row = $result->fetch_assoc()) {
        $addresses[] = $row;
    }
    
    $stmt->close();
    
    echo json_encode([
        'success' => true,
        'addresses' => $addresses,
        'total' => count($addresses)
    ]);
}

// Get single address
function getSingle() {
    global $conn, $user_id;
    
    $address_id = isset($_POST['address_id']) ? intval($_POST['address_id']) : 0;
    
    if (!$address_id) {
        throw new Exception('Address ID is required');
    }
    
    $stmt = $conn->prepare('
        SELECT id, address_line1, landmark, city, postal_code, contact_number, is_default, created_at, updated_at 
        FROM customer_addresses 
        WHERE id = ? AND user_id = ?
    ');
    
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }
    
    $stmt->bind_param('ii', $address_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $address = $result->fetch_assoc();
    $stmt->close();
    
    if (!$address) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Address not found']);
        exit;
    }
    
    echo json_encode([
        'success' => true,
        'address' => $address
    ]);
}

// Add new address
function addAddress() {
    global $conn, $user_id;
    
    $address_line1 = isset($_POST['address_line1']) ? trim($_POST['address_line1']) : '';
    $landmark = isset($_POST['landmark']) ? trim($_POST['landmark']) : '';
    $city = isset($_POST['city']) ? trim($_POST['city']) : '';
    $postal_code = isset($_POST['postal_code']) ? trim($_POST['postal_code']) : '';
    $contact_number = isset($_POST['contact_number']) ? trim($_POST['contact_number']) : '';
    $is_default = isset($_POST['is_default']) ? (int)$_POST['is_default'] : 0;
    
    // Validate required fields
    if (!$address_line1 || !$city || !$postal_code) {
        throw new Exception('Address line, city, and postal code are required');
    }
    
    // Validate postal code format
    if (!preg_match('/^[0-9]{5,10}$/', $postal_code)) {
        throw new Exception('Invalid postal code format');
    }
    
    // Validate contact number if provided
    if ($contact_number && !preg_match('/^[0-9]{10}$/', $contact_number)) {
        throw new Exception('Contact number must be 10 digits');
    }
    
    $conn->begin_transaction();
    
    try {
        // If this is set as default, unset other defaults first
        if ($is_default) {
            $reset_stmt = $conn->prepare('UPDATE customer_addresses SET is_default = 0 WHERE user_id = ?');
            if (!$reset_stmt) throw new Exception('Prepare failed: ' . $conn->error);
            $reset_stmt->bind_param('i', $user_id);
            if (!$reset_stmt->execute()) throw new Exception('Error resetting defaults: ' . $reset_stmt->error);
            $reset_stmt->close();
        }
        
        // Insert new address
        $stmt = $conn->prepare('
            INSERT INTO customer_addresses (user_id, address_line1, landmark, city, postal_code, contact_number, is_default)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ');
        
        if (!$stmt) throw new Exception('Prepare failed: ' . $conn->error);
        
        $stmt->bind_param(
            'isssssi',
            $user_id,
            $address_line1,
            $landmark,
            $city,
            $postal_code,
            $contact_number,
            $is_default
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Error adding address: ' . $stmt->error);
        }
        
        $new_id = $conn->insert_id;
        $stmt->close();
        
        // If set as default, also update users table
        if ($is_default) {
            $update_user = $conn->prepare('UPDATE users SET address = ?, city = ?, postal_code = ? WHERE id = ?');
            if (!$update_user) throw new Exception('Prepare failed: ' . $conn->error);
            $update_user->bind_param('sssi', $address_line1, $city, $postal_code, $user_id);
            if (!$update_user->execute()) throw new Exception('Error updating users table: ' . $update_user->error);
            $update_user->close();
        }
        
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Address added successfully',
            'address_id' => $new_id
        ]);
        
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

// Update address
function updateAddress() {
    global $conn, $user_id;
    
    $address_id = isset($_POST['address_id']) ? intval($_POST['address_id']) : 0;
    $address_line1 = isset($_POST['address_line1']) ? trim($_POST['address_line1']) : '';
    $landmark = isset($_POST['landmark']) ? trim($_POST['landmark']) : '';
    $city = isset($_POST['city']) ? trim($_POST['city']) : '';
    $postal_code = isset($_POST['postal_code']) ? trim($_POST['postal_code']) : '';
    $contact_number = isset($_POST['contact_number']) ? trim($_POST['contact_number']) : '';
    $is_default = isset($_POST['is_default']) ? (int)$_POST['is_default'] : 0;
    
    // Validate
    if (!$address_id) throw new Exception('Address ID is required');
    if (!$address_line1 || !$city || !$postal_code) {
        throw new Exception('Address line, city, and postal code are required');
    }
    if (!preg_match('/^[0-9]{5,10}$/', $postal_code)) {
        throw new Exception('Invalid postal code format');
    }
    if ($contact_number && !preg_match('/^[0-9]{10}$/', $contact_number)) {
        throw new Exception('Contact number must be 10 digits');
    }
    
    // Verify address belongs to user
    $verify = $conn->prepare('SELECT id FROM customer_addresses WHERE id = ? AND user_id = ?');
    if (!$verify) throw new Exception('Prepare failed: ' . $conn->error);
    $verify->bind_param('ii', $address_id, $user_id);
    $verify->execute();
    if ($verify->get_result()->num_rows === 0) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    $verify->close();
    
    $conn->begin_transaction();
    
    try {
        // If setting as default, handle it safely to avoid constraint conflicts
        if ($is_default) {
            // Step 1: Clear all defaults for this user first
            $clear_stmt = $conn->prepare('UPDATE customer_addresses SET is_default = 0 WHERE user_id = ?');
            if (!$clear_stmt) throw new Exception('Prepare failed: ' . $conn->error);
            $clear_stmt->bind_param('i', $user_id);
            if (!$clear_stmt->execute()) throw new Exception('Error clearing defaults: ' . $clear_stmt->error);
            $clear_stmt->close();
        }
        
        // Update address
        $stmt = $conn->prepare('
            UPDATE customer_addresses 
            SET address_line1 = ?, landmark = ?, city = ?, postal_code = ?, contact_number = ?, is_default = ?
            WHERE id = ? AND user_id = ?
        ');
        
        if (!$stmt) throw new Exception('Prepare failed: ' . $conn->error);
        
        $stmt->bind_param(
            'sssssiii',
            $address_line1,
            $landmark,
            $city,
            $postal_code,
            $contact_number,
            $is_default,
            $address_id,
            $user_id
        );
        
        if (!$stmt->execute()) {
            throw new Exception('Error updating address: ' . $stmt->error);
        }
        $stmt->close();
        
        // If set as default, also update users table
        if ($is_default) {
            $update_user = $conn->prepare('UPDATE users SET address = ?, city = ?, postal_code = ? WHERE id = ?');
            if (!$update_user) throw new Exception('Prepare failed: ' . $conn->error);
            $update_user->bind_param('sssi', $address_line1, $city, $postal_code, $user_id);
            if (!$update_user->execute()) throw new Exception('Error updating users table: ' . $update_user->error);
            $update_user->close();
        }
        
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Address updated successfully'
        ]);
        
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

// Delete address
function deleteAddress() {
    global $conn, $user_id;
    
    $address_id = isset($_POST['address_id']) ? intval($_POST['address_id']) : 0;
    
    if (!$address_id) throw new Exception('Address ID is required');
    
    // Verify address belongs to user
    $verify = $conn->prepare('SELECT is_default FROM customer_addresses WHERE id = ? AND user_id = ?');
    if (!$verify) throw new Exception('Prepare failed: ' . $conn->error);
    $verify->bind_param('ii', $address_id, $user_id);
    $verify->execute();
    $result = $verify->get_result();
    
    if ($result->num_rows === 0) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    $address_data = $result->fetch_assoc();
    $verify->close();
    
    $conn->begin_transaction();
    
    try {
        // Delete address
        $stmt = $conn->prepare('DELETE FROM customer_addresses WHERE id = ? AND user_id = ?');
        if (!$stmt) throw new Exception('Prepare failed: ' . $conn->error);
        $stmt->bind_param('ii', $address_id, $user_id);
        if (!$stmt->execute()) throw new Exception('Error deleting address: ' . $stmt->error);
        $stmt->close();
        
        // If deleted address was default, set first address as default
        if ($address_data['is_default']) {
            $first = $conn->prepare('
                SELECT id FROM customer_addresses 
                WHERE user_id = ? 
                ORDER BY created_at ASC 
                LIMIT 1
            ');
            if (!$first) throw new Exception('Prepare failed: ' . $conn->error);
            $first->bind_param('i', $user_id);
            $first->execute();
            $first_result = $first->get_result();
            
            if ($first_result->num_rows > 0) {
                $first_addr = $first_result->fetch_assoc();
                $set_default = $conn->prepare('UPDATE customer_addresses SET is_default = 1 WHERE id = ?');
                if (!$set_default) throw new Exception('Prepare failed: ' . $conn->error);
                $set_default->bind_param('i', $first_addr['id']);
                if (!$set_default->execute()) throw new Exception('Error setting new default: ' . $set_default->error);
                $set_default->close();
            }
            $first->close();
        }
        
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Address deleted successfully'
        ]);
        
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

// Set default address
function setDefault() {
    global $conn, $user_id;
    
    $address_id = isset($_POST['address_id']) ? intval($_POST['address_id']) : 0;
    
    if (!$address_id) throw new Exception('Address ID is required');
    
    $conn->begin_transaction();
    
    try {
        // Verify address belongs to user
        $verify = $conn->prepare('SELECT address_line1, city, postal_code FROM customer_addresses WHERE id = ? AND user_id = ?');
        if (!$verify) throw new Exception('Prepare failed: ' . $conn->error);
        $verify->bind_param('ii', $address_id, $user_id);
        $verify->execute();
        $result = $verify->get_result();
        
        if ($result->num_rows === 0) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        
        $address = $result->fetch_assoc();
        $verify->close();
        
        // Two-step update to avoid unique constraint conflicts:
        // Step 1: Set all to non-default first
        $unset_stmt = $conn->prepare('UPDATE customer_addresses SET is_default = 0 WHERE user_id = ?');
        if (!$unset_stmt) throw new Exception('Prepare failed: ' . $conn->error);
        $unset_stmt->bind_param('i', $user_id);
        if (!$unset_stmt->execute()) throw new Exception('Error clearing defaults: ' . $unset_stmt->error);
        $unset_stmt->close();
        
        // Step 2: Set only the target to default
        $set_stmt = $conn->prepare('UPDATE customer_addresses SET is_default = 1 WHERE id = ? AND user_id = ?');
        if (!$set_stmt) throw new Exception('Prepare failed: ' . $conn->error);
        $set_stmt->bind_param('ii', $address_id, $user_id);
        if (!$set_stmt->execute()) throw new Exception('Error setting new default: ' . $set_stmt->error);
        $set_stmt->close();
        
        // Update users table
        $update_user = $conn->prepare('UPDATE users SET address = ?, city = ?, postal_code = ? WHERE id = ?');
        if (!$update_user) throw new Exception('Prepare failed: ' . $conn->error);
        $update_user->bind_param('sssi', $address['address_line1'], $address['city'], $address['postal_code'], $user_id);
        if (!$update_user->execute()) throw new Exception('Error updating users table: ' . $update_user->error);
        $update_user->close();
        
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Default address set successfully'
        ]);
        
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

?>
