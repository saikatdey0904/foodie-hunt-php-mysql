<?php
/**
 * Session Management System - Test & Verification Page
 * 
 * This page helps verify that the session management system is working correctly.
 * 
 * Access: http://localhost/VS\ CODE\ AI/Foodie_Hunt/admin/test_session.php
 * 
 * Note: You must be logged in as admin to view this page
 */

// Include session init
include 'session_init.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Include database connection
if (!isset($conn)) {
    include 'db_connect.php';
}

// Get admin user info from database
$admin_id = $_SESSION['admin_id'];
$sql = "SELECT * FROM admin_users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $admin_id);
$stmt->execute();
$result = $stmt->get_result();
$admin_info = $result->fetch_assoc();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Session Management Test</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
        }
        .header {
            background: white;
            padding: 30px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .header h1 {
            color: #e40754;
            margin-bottom: 10px;
        }
        .header p {
            color: #666;
        }
        .test-section {
            background: white;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .test-section h2 {
            color: #333;
            font-size: 20px;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e40754;
        }
        .test-item {
            padding: 15px;
            margin: 10px 0;
            border-left: 4px solid #269900;
            background: #f0fdf4;
            border-radius: 4px;
        }
        .test-item.error {
            border-left-color: #ff0000;
            background: #fdf0f0;
            color: #cc0000;
        }
        .test-item.warning {
            border-left-color: #ff9800;
            background: #fff3e0;
            color: #f57c00;
        }
        .test-item.info {
            border-left-color: #2196f3;
            background: #e3f2fd;
            color: #1565c0;
        }
        .label {
            font-weight: 600;
            color: #333;
        }
        .value {
            color: #666;
            margin: 5px 0;
            font-family: 'Courier New', monospace;
            word-break: break-all;
        }
        .icon {
            margin-right: 8px;
        }
        .button-group {
            margin-top: 15px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        .btn-primary {
            background: #e40754;
            color: white;
        }
        .btn-primary:hover {
            background: #c1053f;
            transform: translateY(-2px);
        }
        .btn-secondary {
            background: #269900;
            color: white;
        }
        .btn-secondary:hover {
            background: #1e7a00;
            transform: translateY(-2px);
        }
        .btn-danger {
            background: #ff0000;
            color: white;
        }
        .btn-danger:hover {
            background: #cc0000;
            transform: translateY(-2px);
        }
        .test-result {
            margin-top: 20px;
            padding: 15px;
            border-radius: 5px;
            display: none;
        }
        .test-result.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            display: block;
        }
        .test-result.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            display: block;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #f5f5f5;
            font-weight: 600;
        }
        tr:hover {
            background: #f9f9f9;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-shield-alt" style="color: #e40754;"></i> Session Management Test</h1>
            <p>Verify that your admin session management is working correctly</p>
        </div>

        <!-- Session Information -->
        <div class="test-section">
            <h2><i class="fas fa-id-card icon"></i> Current Session Information</h2>
            
            <?php if ($admin_info): ?>
                <div class="test-item">
                    <div class="label">Admin ID:</div>
                    <div class="value"><?php echo htmlspecialchars($admin_info['id']); ?></div>
                </div>
                
                <div class="test-item">
                    <div class="label">Username:</div>
                    <div class="value"><?php echo htmlspecialchars($admin_info['username']); ?></div>
                </div>
                
                <div class="test-item">
                    <div class="label">Registered Date:</div>
                    <div class="value"><?php echo htmlspecialchars($admin_info['created_at']); ?></div>
                </div>
                
                <div class="test-item">
                    <div class="label">Last Updated:</div>
                    <div class="value"><?php echo htmlspecialchars($admin_info['updated_at']); ?></div>
                </div>
                
                <?php if ($admin_info['profile_image']): ?>
                    <div class="test-item">
                        <div class="label">Profile Image:</div>
                        <div class="value"><?php echo htmlspecialchars($admin_info['profile_image']); ?></div>
                        <img src="../uploads/<?php echo htmlspecialchars($admin_info['profile_image']); ?>" 
                             style="max-width: 100px; margin-top: 10px; border-radius: 50%;" alt="Profile">
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="test-item error">
                    <i class="fas fa-exclamation-triangle icon"></i>
                    <strong>Error:</strong> Admin user not found in database!
                </div>
            <?php endif; ?>
        </div>

        <!-- Session Variables -->
        <div class="test-section">
            <h2><i class="fas fa-server icon"></i> Session Variables</h2>
            
            <table>
                <thead>
                    <tr>
                        <th>Variable Name</th>
                        <th>Value</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>$_SESSION['admin_id']</td>
                        <td><code><?php echo isset($_SESSION['admin_id']) ? htmlspecialchars($_SESSION['admin_id']) : 'NOT SET'; ?></code></td>
                        <td><?php echo isset($_SESSION['admin_id']) ? '<span style="color: #269900;">✓ SET</span>' : '<span style="color: #ff0000;">✗ NOT SET</span>'; ?></td>
                    </tr>
                    <tr>
                        <td>$_SESSION['admin_username']</td>
                        <td><code><?php echo isset($_SESSION['admin_username']) ? htmlspecialchars($_SESSION['admin_username']) : 'NOT SET'; ?></code></td>
                        <td><?php echo isset($_SESSION['admin_username']) ? '<span style="color: #269900;">✓ SET</span>' : '<span style="color: #ff0000;">✗ NOT SET</span>'; ?></td>
                    </tr>
                    <tr>
                        <td>$_SESSION['admin_profile']</td>
                        <td><code><?php echo isset($_SESSION['admin_profile']) ? htmlspecialchars(substr($_SESSION['admin_profile'], 0, 50)) . '...' : 'NOT SET'; ?></code></td>
                        <td><?php echo isset($_SESSION['admin_profile']) ? '<span style="color: #269900;">✓ SET</span>' : '<span style="color: #ff0000;">✗ NOT SET</span>'; ?></td>
                    </tr>
                    <tr>
                        <td>$_SESSION['admin_login_time']</td>
                        <td><code><?php echo isset($_SESSION['admin_login_time']) ? htmlspecialchars($_SESSION['admin_login_time']) : 'NOT SET'; ?></code></td>
                        <td><?php echo isset($_SESSION['admin_login_time']) ? '<span style="color: #269900;">✓ SET</span>' : '<span style="color: #808080;">OPTIONAL</span>'; ?></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- System Tests -->
        <div class="test-section">
            <h2><i class="fas fa-flask icon"></i> System Tests</h2>
            
            <div class="test-item">
                <div class="label"><i class="fas fa-check-circle icon" style="color: #269900;"></i> Session Validation</div>
                <div class="value">✓ Your session is currently valid</div>
            </div>

            <?php
            $uploads_path = "../uploads/admin_profiles/";
            if (is_dir($uploads_path)) {
                echo '<div class="test-item">';
                echo '<div class="label"><i class="fas fa-check-circle icon" style="color: #269900;"></i> Admin Profiles Directory</div>';
                echo '<div class="value">✓ Directory exists and is accessible</div>';
                echo '<div class="value" style="font-size: 12px;">Path: ' . htmlspecialchars(realpath($uploads_path)) . '</div>';
                echo '</div>';
            } else {
                echo '<div class="test-item error">';
                echo '<div class="label"><i class="fas fa-times-circle icon" style="color: #ff0000;"></i> Admin Profiles Directory</div>';
                echo '<div class="value">✗ Directory does not exist</div>';
                echo '</div>';
            }
            ?>

            <?php
            // Test database connection
            if ($conn && !$conn->connect_error) {
                echo '<div class="test-item">';
                echo '<div class="label"><i class="fas fa-check-circle icon" style="color: #269900;"></i> Database Connection</div>';
                echo '<div class="value">✓ Connected to database: ' . htmlspecialchars($conn->select_db("foodie_hunt") ? "foodie_hunt" : "ERROR") . '</div>';
                echo '</div>';
            }
            ?>
        </div>

        <!-- Test Actions -->
        <div class="test-section">
            <h2><i class="fas fa-tasks icon"></i> Test Actions</h2>
            
            <div class="button-group">
                <a href="dashboard.php" class="btn btn-primary">
                    <i class="fas fa-arrow-right"></i> Go to Dashboard
                </a>
                <a href="javascript:location.reload()" class="btn btn-secondary">
                    <i class="fas fa-sync"></i> Refresh Page (Test Session Persistence)
                </a>
                <a href="logout.php" class="btn btn-danger">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>

            <p style="margin-top: 15px; font-size: 12px; color: #999;">
                Tip: Click "Refresh Page" to verify that your session persists after refresh.
                If you're redirected to login, it means the session validation is not working correctly.
            </p>
        </div>

        <!-- Documentation -->
        <div class="test-section">
            <h2><i class="fas fa-book icon"></i> Documentation</h2>
            <a href="SESSION_MANAGEMENT_README.php" class="btn btn-primary">
                <i class="fas fa-book"></i> View Documentation
            </a>
            <p style="margin-top: 10px; font-size: 12px; color: #666;">
                Read the comprehensive guide on how the session management system works.
            </p>
        </div>
    </div>
</body>
</html>