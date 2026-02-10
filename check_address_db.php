<?php
/**
 * Quick Database Check & Fix for Address Defaults
 * Visit: /admin/check_address_db.php
 */

session_start();

// Check authentication
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check if admin
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    echo "Admin access required";
    exit;
}

include 'db_connect.php';

$message = '';
$status = '';

// If form submitted, fix the issues
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    if ($_POST['action'] === 'fix_constraints') {
        try {
            // Get all tables with their constraints
            $result = $conn->query("SELECT CONSTRAINT_NAME, TABLE_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customer_addresses'");
            
            // Drop problematic unique constraints
            while ($row = $result->fetch_assoc()) {
                $constraint = $row['CONSTRAINT_NAME'];
                
                // Skip primary and foreign keys
                if ($constraint !== 'PRIMARY' && strpos($constraint, 'FOREIGN') === 0) {
                    continue;
                }
                
                // Drop index/constraint
                $drop_result = $conn->query("ALTER TABLE customer_addresses DROP INDEX IF EXISTS `$constraint`");
                
                if ($drop_result) {
                    $message .= "✓ Dropped constraint: $constraint<br>";
                } else {
                    $message .= "✗ Could not drop: $constraint - " . $conn->error . "<br>";
                }
            }
            
            // Verify no duplicate defaults exist
            $dup_check = $conn->query("SELECT user_id, COUNT(*) as cnt FROM customer_addresses 
                WHERE is_default = 1 GROUP BY user_id HAVING cnt > 1");
            
            if ($dup_check && $dup_check->num_rows > 0) {
                $message .= "<br>⚠ Found users with multiple defaults, fixing...<br>";
                
                while ($row = $dup_check->fetch_assoc()) {
                    $user_id = $row['user_id'];
                    // Keep most recent as default, set others to 0
                    $conn->query("UPDATE customer_addresses SET is_default = 0 
                        WHERE user_id = $user_id AND is_default = 1 
                        ORDER BY updated_at ASC LIMIT -1 OFFSET 1");
                    $message .= "✓ Fixed user $user_id<br>";
                }
            }
            
            $status = 'success';
            $message = "<strong>✓ Database constraints fixed!</strong><br>" . $message;
            
        } catch (Exception $e) {
            $status = 'error';
            $message = "Error: " . $e->getMessage();
        }
    }
    
    if ($_POST['action'] === 'verify_data') {
        try {
            // Check table structure
            $show = $conn->query("SHOW CREATE TABLE customer_addresses");
            $row = $show->fetch_assoc();
            $message = "<pre>" . htmlspecialchars($row['Create Table']) . "</pre>";
            
            // Check index info
            $indexes = $conn->query("SHOW INDEX FROM customer_addresses");
            $message .= "<h4>Indexes:</h4><table border='1'><tr><th>Key_name</th><th>Column_name</th><th>Unique</th></tr>";
            while ($idx = $indexes->fetch_assoc()) {
                $message .= "<tr><td>" . $idx['Key_name'] . "</td><td>" . $idx['Column_name'] . "</td><td>" . ($idx['Non_unique'] ? 'No' : 'Yes') . "</td></tr>";
            }
            $message .= "</table>";
            
            $status = 'info';
            
        } catch (Exception $e) {
            $status = 'error';
            $message = "Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Fix Address Database</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .container { max-width: 800px; margin: 0 auto; }
        .success { background: #d4edda; padding: 15px; border: 1px solid #c3e6cb; border-radius: 5px; color: #155724; margin: 20px 0; }
        .error { background: #f8d7da; padding: 15px; border: 1px solid #f5c6cb; border-radius: 5px; color: #721c24; margin: 20px 0; }
        .info { background: #d1ecf1; padding: 15px; border: 1px solid #bee5eb; border-radius: 5px; color: #0c5460; margin: 20px 0; }
        button { padding: 10px 20px; background: #e40754; color: white; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #c20641; }
        pre { background: #f5f5f5; padding: 10px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Address Database Diagnostics & Fix</h1>
        
        <?php if ($status === 'success'): ?>
            <div class="success"><?php echo $message; ?></div>
        <?php elseif ($status === 'error'): ?>
            <div class="error"><?php echo $message; ?></div>
        <?php elseif ($status === 'info'): ?>
            <div class="info"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <h3>Actions:</h3>
        <form method="POST">
            <button type="submit" name="action" value="verify_data">1. Check Current Database</button>
        </form>
        
        <form method="POST" onsubmit="return confirm('This will remove problematic constraints. Continue?');">
            <button type="submit" name="action" value="fix_constraints">2. Fix Constraints & Data</button>
        </form>
        
        <h3>Manual SQL Commands:</h3>
        <p>If you want to manually fix, run these commands:</p>
        <pre>-- Check constraints
SHOW INDEX FROM customer_addresses;

-- Drop problematic constraint if it exists
ALTER TABLE customer_addresses DROP INDEX IF EXISTS unique_default_address;

-- Verify data integrity
SELECT user_id, COUNT(*) as default_count FROM customer_addresses 
WHERE is_default = 1 GROUP BY user_id;

-- Add performance index
ALTER TABLE customer_addresses ADD INDEX idx_user_default (user_id, is_default);
        </pre>
    </div>
</body>
</html>
