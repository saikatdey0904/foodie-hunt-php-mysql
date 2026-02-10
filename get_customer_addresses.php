<?php
/**
 * Get Customer Saved Addresses
 * This script retrieves all saved delivery addresses for the logged-in customer
 * Returns JSON via AJAX
 */

session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

include 'admin/db_connect.php';

$user_id = $_SESSION['user_id'];

try {
    // Check if customer_addresses table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'customer_addresses'");
    
    if (!$table_check || $table_check->num_rows == 0) {
        // Table doesn't exist, return primary address from users table
        $stmt = $conn->prepare('SELECT address, city, postal_code FROM users WHERE id = ?');
        if ($stmt === false) {
            throw new Exception('Prepare failed: ' . $conn->error);
        }
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_data = $result->fetch_assoc();
        $stmt->close();
        
        if ($user_data && $user_data['address']) {
            echo json_encode([
                'success' => true,
                'addresses' => [
                    [
                        'id' => 0,
                        'address_line1' => $user_data['address'],
                        'city' => $user_data['city'],
                        'postal_code' => $user_data['postal_code'],
                        'is_default' => true,
                        'source' => 'users_table'
                    ]
                ],
                'total' => 1
            ]);
        } else {
            echo json_encode([
                'success' => true,
                'addresses' => [],
                'total' => 0,
                'message' => 'No addresses found'
            ]);
        }
        exit;
    }
    
    // Get addresses from customer_addresses table
    $stmt = $conn->prepare('SELECT id, address_line1, address_line2, landmark, city, postal_code, contact_number, is_default, created_at FROM customer_addresses WHERE user_id = ? ORDER BY is_default DESC, updated_at DESC');
    if ($stmt === false) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }
    
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $addresses = [];
    while ($row = $result->fetch_assoc()) {
        $full_address = $row['address_line1'];
        if ($row['address_line2']) {
            $full_address .= ', ' . $row['address_line2'];
        }
        if ($row['landmark']) {
            $full_address .= ' (' . $row['landmark'] . ')';
        }
        
        $addresses[] = [
            'id' => $row['id'],
            'address_line1' => $row['address_line1'],
            'address_line2' => $row['address_line2'],
            'landmark' => $row['landmark'],
            'city' => $row['city'],
            'postal_code' => $row['postal_code'],
            'contact_number' => $row['contact_number'],
            'full_address' => $full_address,
            'is_default' => (bool)$row['is_default'],
            'created_at' => $row['created_at']
        ];
    }
    $stmt->close();
    
    echo json_encode([
        'success' => true,
        'addresses' => $addresses,
        'total' => count($addresses)
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>
