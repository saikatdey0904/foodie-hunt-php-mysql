<?php
// Database diagnostic tool
$conn = mysqli_connect("localhost", "root", "", "foodie_hunt");

if (!$conn) {
    echo "<h2 style='color: red;'>❌ Database Connection Failed</h2>";
    echo "<p>" . mysqli_connect_error() . "</p>";
    exit();
}

echo "<h2 style='color: green;'>✅ Database Connected</h2>";

// Check if users table exists
$result = $conn->query("SHOW TABLES LIKE 'users'");
if ($result->num_rows === 0) {
    echo "<h3 style='color: red;'>❌ Users table does NOT exist!</h3>";
    echo "<p>Please run SQL_UPDATES.sql in phpMyAdmin</p>";
    echo "<p>Steps:</p>";
    echo "<ol>";
    echo "<li>Open phpMyAdmin: http://localhost/phpmyadmin/</li>";
    echo "<li>Select 'foodie_hunt' database</li>";
    echo "<li>Click SQL tab</li>";
    echo "<li>Open SQL_UPDATES.sql file and copy ALL content</li>";
    echo "<li>Paste into phpMyAdmin SQL editor</li>";
    echo "<li>Click Execute</li>";
    echo "</ol>";
} else {
    echo "<h3 style='color: green;'>✅ Users table EXISTS</h3>";
    
    // Show table structure
    echo "<h4>Table Structure:</h4>";
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th></tr>";
    $columns = $conn->query("DESCRIBE users");
    $has_profile_image = false;
    $has_password = false;
    $has_name = false;
    $has_fullname = false;
    
    while($col = $columns->fetch_assoc()) {
        $null_status = ($col['Null'] === 'NO' ? 'NOT NULL' : 'NULL');
        echo "<tr>";
        echo "<td style='color: #333; font-weight: bold;'>" . $col['Field'] . "</td>";
        echo "<td>" . $col['Type'] . "</td>";
        echo "<td>" . $null_status . "</td>";
        echo "</tr>";
        
        if ($col['Field'] === 'profile_image') $has_profile_image = true;
        if ($col['Field'] === 'password') $has_password = true;
        if ($col['Field'] === 'name') $has_name = true;
        if ($col['Field'] === 'fullname') $has_fullname = true;
    }
    echo "</table>";
    
    echo "<h4>Column Check:</h4>";
    echo "<ul>";
    echo $has_profile_image ? "<li style='color: green;'>✅ profile_image column EXISTS</li>" : "<li style='color: red;'>❌ profile_image column MISSING - Need to add!</li>";
    echo $has_password ? "<li style='color: green;'>✅ password column EXISTS</li>" : "<li style='color: red;'>❌ password column MISSING</li>";
    echo ($has_name || $has_fullname) ? "<li style='color: green;'>✅ name/fullname column EXISTS</li>" : "<li style='color: red;'>❌ name/fullname column MISSING</li>";
    echo "</ul>";
    
    if (!$has_profile_image) {
        echo "<h4 style='color: red;'>⚠️ SOLUTION: Add profile_image column</h4>";
        echo "<p>Run this SQL in phpMyAdmin:</p>";
        echo "<pre style='background: #f0f0f0; padding: 10px;'>";
        echo "ALTER TABLE `users` ADD COLUMN `profile_image` varchar(255) AFTER `password`;";
        echo "</pre>";
    }
    
    // Count records
    $count = $conn->query("SELECT COUNT(*) as total FROM users")->fetch_assoc();
    echo "<p><strong>Total users:</strong> " . $count['total'] . "</p>";
}

// Check uploads folder
echo "<h3>Uploads Folder Status:</h3>";
$upload_dir = 'uploads/admin_profiles/';
if (is_dir($upload_dir)) {
    echo "<p style='color: green;'>✅ " . $upload_dir . " exists</p>";
    $files = count(glob($upload_dir . '*'));
    echo "<p>Files in folder: " . $files . "</p>";
} else {
    echo "<p style='color: red;'>❌ " . $upload_dir . " does NOT exist</p>";
    echo "<p>Creating folder...</p>";
    if (mkdir($upload_dir, 0755, true)) {
        echo "<p style='color: green;'>✅ Folder created successfully</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to create folder</p>";
    }
}

$conn->close();
?>
<hr>
<a href="auth-form.php">Back to Login/Register</a>
