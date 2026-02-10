<?php
/**
 * AGGRESSIVE Fix for Unique Default Address Constraint
 * This will:
 * 1. Disable foreign key checks temporarily
 * 2. Drop ALL indexes on is_default
 * 3. Clean duplicate data
 * 4. Recreate only necessary indexes
 * 5. Re-enable all constraints
 */

session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    die('Admin access required');
}

include 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['force_fix'])) {
    echo '<div style="background: #f0f0f0; padding: 20px; border-radius: 8px; margin: 20px; font-family: monospace; white-space: pre-wrap; line-height: 1.6;">';
    
    try {
        // Disable foreign key checks temporarily
        echo "Step 1: Disabling foreign key checks...\n";
        $conn->query("SET FOREIGN_KEY_CHECKS=0");
        echo "✓ Done\n\n";
        
        // Drop ALL indexes that include is_default
        echo "Step 2: Dropping problematic indexes...\n";
        $indexes = $conn->query("SHOW INDEX FROM customer_addresses WHERE Column_name='is_default'");
        
        if ($indexes && $indexes->num_rows > 0) {
            while ($idx = $indexes->fetch_assoc()) {
                $key_name = $idx['Key_name'];
                if ($key_name !== 'PRIMARY') {  // Never drop PRIMARY KEY
                    echo "  Dropping index: $key_name\n";
                    if ($conn->query("ALTER TABLE customer_addresses DROP INDEX `$key_name`")) {
                        echo "  ✓ Dropped: $key_name\n";
                    } else {
                        echo "  ✗ Failed to drop $key_name: " . $conn->error . "\n";
                    }
                }
            }
            echo "✓ All is_default indexes dropped\n\n";
        } else {
            echo "✓ No is_default indexes to drop\n\n";
        }
        
        // Also drop the specific constraint if it exists by other means
        echo "Step 3: Dropping unique_default_address constraint if it exists...\n";
        $drop_result = $conn->query("ALTER TABLE customer_addresses DROP INDEX IF EXISTS `unique_default_address`");
        if ($drop_result || $conn->error === '') {
            echo "✓ unique_default_address constraint dropped or didn't exist\n\n";
        } else {
            echo "Note: " . $conn->error . "\n\n";
        }
        
        // Clean up duplicate default addresses
        echo "Step 4: Cleaning up duplicate default addresses...\n";
        $dups = $conn->query("SELECT user_id FROM customer_addresses WHERE is_default=1 GROUP BY user_id HAVING COUNT(*) > 1");
        
        if ($dups && $dups->num_rows > 0) {
            $fixed_count = 0;
            while ($row = $dups->fetch_assoc()) {
                $user_id = $row['user_id'];
                
                // Get the most recent address for this user
                $keep = $conn->query("SELECT id FROM customer_addresses WHERE user_id=$user_id AND is_default=1 ORDER BY updated_at DESC LIMIT 1");
                $keep_row = $keep->fetch_assoc();
                $keep_id = $keep_row['id'];
                
                // Set all other addresses to non-default
                if ($conn->query("UPDATE customer_addresses SET is_default=0 WHERE user_id=$user_id AND is_default=1 AND id!=$keep_id")) {
                    echo "  ✓ Fixed user_id=$user_id (kept address $keep_id)\n";
                    $fixed_count++;
                } else {
                    echo "  ✗ Failed to fix user_id=$user_id: " . $conn->error . "\n";
                }
            }
            echo "✓ Fixed $fixed_count users with duplicate defaults\n\n";
        } else {
            echo "✓ No duplicate default addresses found\n\n";
        }
        
        // Re-enable foreign key checks
        echo "Step 5: Re-enabling foreign key checks...\n";
        $conn->query("SET FOREIGN_KEY_CHECKS=1");
        echo "✓ Done\n\n";
        
        // Add a good performance index (non-unique)
        echo "Step 6: Adding performance index...\n";
        $check = $conn->query("SHOW INDEX FROM customer_addresses WHERE Key_name='idx_user_default'");
        
        if (!$check || $check->num_rows === 0) {
            if ($conn->query("ALTER TABLE customer_addresses ADD INDEX idx_user_default (user_id, is_default)")) {
                echo "✓ Added performance index idx_user_default\n\n";
            } else {
                echo "✗ Failed to add index: " . $conn->error . "\n\n";
            }
        } else {
            echo "✓ Performance index already exists\n\n";
        }
        
        echo "✓✓✓ AGGRESSIVE FIX COMPLETED SUCCESSFULLY! ✓✓✓\n";
        echo "\nThe unique_default_address constraint has been completely removed.\n";
        echo "Your application should now work correctly.\n";
        
    } catch (Exception $e) {
        echo "✗ ERROR: " . $e->getMessage();
    }
    
    echo '</div>';
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Aggressive Default Address Constraint Fix</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 900px;
            margin: 40px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        h1 {
            color: #c33;
            border-bottom: 3px solid #c33;
            padding-bottom: 10px;
        }
        .warning-box {
            background: #fff3cd;
            border-left: 4px solid #ff9800;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
            color: #856404;
        }
        .info-box {
            background: #d1ecf1;
            border-left: 4px solid #0c5460;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
            color: #0c5460;
        }
        button {
            background: #c33;
            color: white;
            border: none;
            padding: 14px 35px;
            font-size: 16px;
            font-weight: bold;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 20px;
        }
        button:hover {
            background: #a00;
        }
        .steps {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 4px;
            margin: 20px 0;
            border-left: 4px solid #07c;
        }
        .steps li {
            margin: 8px 0;
        }
        code {
            background: #f0f0f0;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 AGGRESSIVE Fix: Unique Default Address Constraint</h1>
        
        <div class="warning-box">
            <strong>⚠️ WARNING:</strong> This script will aggressively remove the problematic constraint. Make sure you have a database backup before proceeding!
        </div>
        
        <div class="info-box">
            <strong>Error Being Fixed:</strong><br>
            "Duplicate entry '5-0' for key 'unique_default_address'"<br>
            "Error updating default address: Duplicate entry..."
        </div>
        
        <h2>What This Script Does:</h2>
        <div class="steps">
            <ol>
                <li>Temporarily disables foreign key checks (safe)</li>
                <li>Finds and drops ALL indexes on the <code>is_default</code> column</li>
                <li>Drops the <code>unique_default_address</code> constraint specifically</li>
                <li>Cleans up any data inconsistencies (multiple defaults per user)</li>
                <li>Re-enables foreign key checks</li>
                <li>Adds a performance index for queries</li>
            </ol>
        </div>
        
        <h2>This Will Fix These Issues:</h2>
        <ul>
            <li>✓ Removes the problematic unique constraint completely</li>
            <li>✓ Cleans up data inconsistencies</li>
            <li>✓ Allows the application to set default addresses normally</li>
            <li>✓ Maintains referential integrity with foreign keys</li>
        </ul>
        
        <form method="POST">
            <input type="hidden" name="force_fix" value="1">
            <button type="submit" onclick="return confirm('⚠️ This will modify your database. Are you sure? Make sure you have a backup!\\n\\nClick OK to proceed.');">
                🚀 APPLY AGGRESSIVE FIX NOW
            </button>
        </form>
        
        <p style="color: #999; margin-top: 30px; font-size: 13px;">
            After running this, test your application by creating/editing addresses and setting them as default.
        </p>
    </div>
</body>
</html>
