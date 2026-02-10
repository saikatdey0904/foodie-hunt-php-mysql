<?php
/**
 * Fix Duplicate Entry Error for Default Address Constraint
 * Drops the problematic unique_default_address constraint and cleans up data
 * Access: /admin/fix_default_address_constraint.php
 */

session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check if user is admin
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    die('Admin access required');
}

include 'db_connect.php';

// Start processing if form submitted
$result_message = '';
$result_status = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'fix_now') {
    try {
        echo '<div style="background: #f0f0f0; padding: 20px; border-radius: 8px; margin: 20px 0; font-family: monospace; white-space: pre-wrap; line-height: 1.6;">';
        
        // Step 1: Drop the problematic unique constraint
        echo "Step 1: Dropping problematic unique constraint...\n";
        $drop_result = $conn->query("ALTER TABLE customer_addresses DROP INDEX IF EXISTS `unique_default_address`");
        
        if ($drop_result || $conn->error === '') {
            echo "✓ Successfully dropped unique_default_address constraint\n\n";
        } else {
            echo "Note: Constraint might not exist or already dropped\n";
            echo "Error (if any): " . $conn->error . "\n\n";
        }
        
        // Step 2: Check for duplicate defaults
        echo "Step 2: Checking for duplicate default addresses...\n";
        $dup_check = $conn->query("SELECT user_id, COUNT(*) as cnt FROM customer_addresses 
            WHERE is_default = 1 GROUP BY user_id HAVING cnt > 1");
        
        $found_duplicates = false;
        if ($dup_check && $dup_check->num_rows > 0) {
            $found_duplicates = true;
            echo "Found " . $dup_check->num_rows . " users with multiple default addresses. Fixing...\n";
            
            while ($row = $dup_check->fetch_assoc()) {
                $user_id = $row['user_id'];
                $count = $row['cnt'];
                
                // Keep the most recent as default, set others to 0
                $cleanup = $conn->query("SELECT id FROM customer_addresses 
                    WHERE user_id = $user_id AND is_default = 1 
                    ORDER BY updated_at DESC LIMIT 1");
                
                if ($cleanup && $cleanup->num_rows > 0) {
                    $keep = $cleanup->fetch_assoc();
                    $keep_id = $keep['id'];
                    
                    // Update all others for this user to non-default
                    $fix = $conn->query("UPDATE customer_addresses SET is_default = 0 
                        WHERE user_id = $user_id AND is_default = 1 AND id != $keep_id");
                    
                    if ($fix) {
                        echo "  ✓ Fixed user $user_id (kept address $keep_id, reset " . ($count - 1) . " others)\n";
                    } else {
                        echo "  ✗ Error fixing user $user_id: " . $conn->error . "\n";
                    }
                }
            }
            echo "\n";
        } else {
            echo "✓ No duplicate default addresses found\n\n";
        }
        
        // Step 3: Verify table structure
        echo "Step 3: Current table structure:\n";
        $show = $conn->query("SHOW CREATE TABLE customer_addresses");
        if ($show) {
            $row = $show->fetch_assoc();
            echo substr($row['Create Table'], 0, 500) . "...\n\n";
        }
        
        // Step 4: Add performance index if not exists
        echo "Step 4: Ensuring performance indexes...\n";
        $check_idx = $conn->query("SHOW INDEX FROM customer_addresses WHERE Key_name = 'idx_user_default'");
        if ($check_idx && $check_idx->num_rows === 0) {
            $add_idx = $conn->query("ALTER TABLE customer_addresses ADD INDEX idx_user_default (user_id, is_default)");
            if ($add_idx) {
                echo "✓ Added performance index idx_user_default\n\n";
            } else {
                echo "✗ Could not add index: " . $conn->error . "\n\n";
            }
        } else {
            echo "✓ Performance index already exists\n\n";
        }
        
        echo "✓ All fixes completed successfully!\n";
        echo '</div>';
        
        $result_status = 'success';
        $result_message = 'Database constraint issue has been fixed!';
        
    } catch (Exception $e) {
        $result_status = 'error';
        $result_message = 'Error: ' . $e->getMessage();
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Fix Default Address Constraint</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 40px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            border-bottom: 3px solid #e40754;
            padding-bottom: 10px;
        }
        .info-box {
            background: #e8f4fd;
            border-left: 4px solid #0066cc;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .error-box {
            background: #fee;
            border-left: 4px solid #c33;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
            color: #c33;
        }
        .success-box {
            background: #efe;
            border-left: 4px solid #3c3;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
            color: #3c3;
        }
        button {
            background: #e40754;
            color: white;
            border: none;
            padding: 12px 30px;
            font-size: 16px;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 20px;
        }
        button:hover {
            background: #b00540;
        }
        .code-box {
            background: #f0f0f0;
            border: 1px solid #ddd;
            padding: 15px;
            border-radius: 4px;
            font-family: monospace;
            font-size: 12px;
            overflow-x: auto;
            margin: 15px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Fix Default Address Constraint Error</h1>
        
        <div class="info-box">
            <strong>Error:</strong> "Duplicate entry '5-0' for key 'unique_default_address'"<br>
            This occurs when there's a problematic unique constraint on default addresses.
        </div>
        
        <?php if ($result_status === 'success'): ?>
            <div class="success-box">
                ✓ <strong><?php echo $result_message; ?></strong>
            </div>
        <?php elseif ($result_status === 'error'): ?>
            <div class="error-box">
                ✗ <strong><?php echo $result_message; ?></strong>
            </div>
        <?php endif; ?>
        
        <h2>What This Fix Does:</h2>
        <ol>
            <li>Drops the problematic <code>unique_default_address</code> constraint</li>
            <li>Cleans up any duplicate default addresses for users</li>
            <li>Adds performance indexes for better query speed</li>
            <li>Ensures data consistency</li>
        </ol>
        
        <h2>Manual SQL (if needed):</h2>
        <div class="code-box">
-- Drop the problematic constraint
ALTER TABLE customer_addresses DROP INDEX IF EXISTS `unique_default_address`;

-- Check for duplicate defaults
SELECT user_id, COUNT(*) as cnt FROM customer_addresses 
WHERE is_default = 1 GROUP BY user_id HAVING cnt > 1;

-- Add performance index
ALTER TABLE customer_addresses ADD INDEX idx_user_default (user_id, is_default);
        </div>
        
        <form method="POST" onsubmit="return confirm('Apply database fixes? This will modify the customer_addresses table.');">
            <input type="hidden" name="action" value="fix_now">
            <button type="submit">🔨 Apply Fix Now</button>
        </form>
        
        <p style="color: #999; font-size: 12px; margin-top: 20px;">
            This script is safe and idempotent - it won't cause errors if run multiple times.
        </p>
    </div>
</body>
</html>
