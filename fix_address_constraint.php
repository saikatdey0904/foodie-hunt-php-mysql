<?php
/**
 * Fix Database Constraint Issues
 * This script removes the problematic UNIQUE constraint and sets it up correctly
 */

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

// Only allow admin or the user themselves
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

header('Content-Type: application/json');

include 'admin/db_connect.php';

try {
    echo '<pre>';
    echo "Starting database constraint fix...\n\n";
    
    // Step 1: Check if the problematic constraint exists
    echo "Step 1: Checking for problematic constraints...\n";
    $check = $conn->query("SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
        WHERE TABLE_NAME='customer_addresses' AND COLUMN_NAME='is_default' AND TABLE_SCHEMA=DATABASE()");
    
    if ($check) {
        $constraints = [];
        while ($row = $check->fetch_assoc()) {
            $constraints[] = $row['CONSTRAINT_NAME'];
            echo "Found constraint: " . $row['CONSTRAINT_NAME'] . "\n";
        }
        
        // Step 2: Drop unique constraints if they exist (not PRIMARY or FOREIGN KEY)
        echo "\nStep 2: Removing problematic unique constraints...\n";
        foreach ($constraints as $constraint) {
            if ($constraint !== 'PRIMARY' && strpos($constraint, 'FOREIGN') === false) {
                echo "Attempting to drop constraint: $constraint\n";
                $drop = $conn->query("ALTER TABLE customer_addresses DROP INDEX IF EXISTS `$constraint`");
                if ($drop) {
                    echo "✓ Successfully dropped: $constraint\n";
                } else {
                    echo "✗ Failed to drop: " . $conn->error . "\n";
                }
            }
        }
    }
    
    // Step 3: Check table structure
    echo "\nStep 3: Current table structure:\n";
    $show = $conn->query("SHOW CREATE TABLE customer_addresses");
    if ($show) {
        $row = $show->fetch_assoc();
        echo $row['Create Table'] . "\n";
    }
    
    // Step 4: Add regular index for performance if it doesn't exist
    echo "\nStep 4: Ensuring performance indexes exist...\n";
    $check_index = $conn->query("SHOW INDEX FROM customer_addresses WHERE Key_name = 'idx_user_default'");
    if ($check_index && $check_index->num_rows === 0) {
        echo "Adding performance index...\n";
        if ($conn->query("ALTER TABLE customer_addresses ADD INDEX idx_user_default (user_id, is_default)")) {
            echo "✓ Successfully added index\n";
        } else {
            echo "✗ Failed to add index: " . $conn->error . "\n";
        }
    } else {
        echo "✓ Index already exists\n";
    }
    
    // Step 5: Fix any data inconsistencies
    echo "\nStep 5: Checking for data inconsistencies...\n";
    
    // Find users with multiple default addresses
    $result = $conn->query("SELECT user_id, COUNT(*) as default_count FROM customer_addresses 
        WHERE is_default = 1 GROUP BY user_id HAVING default_count > 1");
    
    if ($result && $result->num_rows > 0) {
        echo "Found users with multiple defaults. Fixing...\n";
        while ($row = $result->fetch_assoc()) {
            $user_id = $row['user_id'];
            echo "Fixing user_id: $user_id\n";
            
            // Keep only the most recent default
            $get_addresses = $conn->query("SELECT id FROM customer_addresses 
                WHERE user_id = $user_id AND is_default = 1 
                ORDER BY updated_at DESC LIMIT 1");
            
            if ($get_addresses && $get_addresses->num_rows > 0) {
                $addr = $get_addresses->fetch_assoc();
                $keep_id = $addr['id'];
                
                // Update all others to non-default
                if ($conn->query("UPDATE customer_addresses SET is_default = 0 
                    WHERE user_id = $user_id AND is_default = 1 AND id != $keep_id")) {
                    echo "✓ Fixed user_id $user_id - kept address id $keep_id as default\n";
                }
            }
        }
    } else {
        echo "✓ No data inconsistencies found\n";
    }
    
    echo "\n✓ Database constraint fix completed successfully!\n";
    echo '</pre>';
    
    http_response_code(200);
    echo "\n" . json_encode(['success' => true, 'message' => 'Database constraint fixed successfully']);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

$conn->close();
?>
