<?php
/**
 * Admin Users Database Setup & Verification Script
 * 
 * This script checks if the admin_users table exists and creates it if needed.
 * Run this ONCE to set up the admin user system.
 * 
 * Access: http://localhost/VS\ CODE\ AI/Foodie_Hunt/admin/setup_admin_db.php
 */

ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database connection
$conn = mysqli_connect("localhost", "root", "", "foodie_hunt");

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($conn, "utf8mb4");

$status = [];
$errors = [];

// Check if admin_users table exists
$table_check = $conn->query("SHOW TABLES LIKE 'admin_users'");

if ($table_check && $table_check->num_rows > 0) {
    $status[] = "✓ admin_users table already exists";
} else {
    // Create table
    $create_table_sql = "CREATE TABLE admin_users (
        id INT PRIMARY KEY AUTO_INCREMENT,
        username VARCHAR(255) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        profile_image VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($create_table_sql) === TRUE) {
        $status[] = "✓ admin_users table created successfully";
    } else {
        $errors[] = "Error creating admin_users table: " . $conn->error;
    }
}

// Check if uploads/admin_profiles directory exists
$admin_profiles_path = "../uploads/admin_profiles/";
if (!is_dir($admin_profiles_path)) {
    if (@mkdir($admin_profiles_path, 0777, true)) {
        $status[] = "✓ uploads/admin_profiles directory created";
    } else {
        $errors[] = "Failed to create uploads/admin_profiles directory";
    }
} else {
    $status[] = "✓ uploads/admin_profiles directory exists";
}

// Get admin_users count
$count_result = $conn->query("SELECT COUNT(*) as count FROM admin_users");
if ($count_result) {
    $count_row = $count_result->fetch_assoc();
    $admin_count = $count_row['count'];
    $status[] = "✓ Total admin users: " . $admin_count;
} else {
    $errors[] = "Error counting admin users: " . $conn->error;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Database Setup</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 800px;
            margin: 50px auto;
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
            color: #e40754;
            text-align: center;
        }
        .status-list {
            list-style: none;
            padding: 0;
        }
        .status-list li {
            padding: 10px;
            margin: 5px 0;
            border-left: 4px solid #269900;
            background: #f0fdf4;
        }
        .error-list li {
            border-left: 4px solid #ff0000;
            background: #fdf0f0;
            color: #cc0000;
        }
        .section {
            margin: 20px 0;
        }
        .next-steps {
            background: #e3f2fd;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
            border-left: 4px solid #2196f3;
        }
        .next-steps h3 {
            color: #1976d2;
            margin-top: 0;
        }
        .next-steps ol {
            margin: 10px 0;
        }
        .next-steps li {
            margin: 5px 0;
        }
        a {
            color: #e40754;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Admin Database Setup</h1>
        
        <div class="section">
            <h2>Status:</h2>
            <?php if (!empty($status)): ?>
                <ul class="status-list">
                    <?php foreach ($status as $msg): ?>
                        <li><?php echo htmlspecialchars($msg); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            
            <?php if (!empty($errors)): ?>
                <ul class="status-list error-list">
                    <?php foreach ($errors as $msg): ?>
                        <li><?php echo htmlspecialchars($msg); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="next-steps">
            <h3>📋 Next Steps:</h3>
            <ol>
                <li>Go to <a href="register.php">Admin Registration Page</a> and create your admin account</li>
                <li>Enter a username and secure password</li>
                <li>Optionally upload a profile image</li>
                <li>Submit the form to create your admin account</li>
                <li>Return to <a href="login.php">Login Page</a> and login with your credentials</li>
                <li>You should now see the Admin Dashboard</li>
            </ol>
        </div>

        <div class="section" style="background: #fff3cd; padding: 10px; border-radius: 5px; margin-top: 20px;">
            <strong>⚠️ Important:</strong> This setup page can be deleted after initial setup for security reasons.
            You can delete this file (setup_admin_db.php) once you've verified everything is working.
        </div>
    </div>
</body>
</html>
<?php mysqli_close($conn); ?>