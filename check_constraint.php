<?php
/**
 * Check Actual Database Constraint
 * This shows exactly what constraint is causing the issue
 */

include 'db_connect.php';

echo '<pre style="font-family: monospace; background: #f0f0f0; padding: 20px; border-radius: 8px;">';

// Check 1: Show CREATE TABLE
echo "=== TABLE STRUCTURE ===\n";
$result = $conn->query("SHOW CREATE TABLE customer_addresses");
$row = $result->fetch_assoc();
echo $row['Create Table'];
echo "\n\n";

// Check 2: List all indexes
echo "=== ALL INDEXES ===\n";
$indexes = $conn->query("SHOW INDEX FROM customer_addresses");
while ($idx = $indexes->fetch_assoc()) {
    echo "Key: " . $idx['Key_name'] . " | Columns: " . $idx['Column_name'] . " | Unique: " . $idx['Non_unique'] . "\n";
}
echo "\n";

// Check 3: List all constraints
echo "=== CONSTRAINTS IN INFORMATION_SCHEMA ===\n";
$constraints = $conn->query("SELECT * FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE WHERE TABLE_NAME='customer_addresses' AND TABLE_SCHEMA=DATABASE()");
while ($c = $constraints->fetch_assoc()) {
    echo "Constraint: " . $c['CONSTRAINT_NAME'] . " | Column: " . $c['COLUMN_NAME'] . "\n";
}
echo "\n";

// Check 4: Check for duplicate data
echo "=== CHECK FOR DUPLICATE DEFAULT VALUES ===\n";
$dups = $conn->query("SELECT user_id, is_default, COUNT(*) as cnt FROM customer_addresses GROUP BY user_id, is_default HAVING cnt > 1");
if ($dups->num_rows > 0) {
    echo "DUPLICATES FOUND:\n";
    while ($d = $dups->fetch_assoc()) {
        echo "  user_id=" . $d['user_id'] . ", is_default=" . $d['is_default'] . ", count=" . $d['cnt'] . "\n";
    }
} else {
    echo "No duplicate combinations found.\n";
}
echo "\n";

// Check 5: Check for multiple defaults per user
echo "=== MULTIPLE DEFAULTS PER USER ===\n";
$multi = $conn->query("SELECT user_id, COUNT(*) as default_count FROM customer_addresses WHERE is_default=1 GROUP BY user_id HAVING default_count > 1");
if ($multi->num_rows > 0) {
    echo "USERS WITH MULTIPLE DEFAULTS:\n";
    while ($m = $multi->fetch_assoc()) {
        echo "  user_id=" . $m['user_id'] . ": " . $m['default_count'] . " defaults\n";
    }
} else {
    echo "No users with multiple defaults.\n";
}

echo '</pre>';
?>
