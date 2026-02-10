<?php
session_start();
date_default_timezone_set('Asia/Kolkata');

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit();
}

// Include database connections
include_once './db_connect.php';
include_once './infinity_db_connect.php';

// Fetch orders from both databases for comparison
$local_orders = [];
$infinity_orders = [];

// Get orders from local database
$local_query = "SELECT id, order_id, user_id, status, created_at FROM orders ORDER BY created_at DESC LIMIT 50";
$local_result = $conn->query($local_query);
if ($local_result) {
    while ($row = $local_result->fetch_assoc()) {
        $local_orders[] = $row;
    }
}

// Get orders from Infinity database
try {
    $infinity_query = "SELECT id, order_id, user_id, status, created_at FROM orders ORDER BY created_at DESC LIMIT 50";
    $infinity_result = $infinity_conn->query($infinity_query);
    if ($infinity_result) {
        while ($row = $infinity_result->fetch_assoc()) {
            $infinity_orders[] = $row;
        }
    }
} catch (Exception $e) {
    $infinity_error = $e->getMessage();
}

// SMS and Email logs
$sms_logs = file_exists('../logs/sms_log.txt') ? array_reverse(file('../logs/sms_log.txt')) : [];
$email_logs = file_exists('../logs/email_log.txt') ? array_reverse(file('../logs/email_log.txt')) : [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Automatic Response Manager - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .sidebar {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 20px;
            min-height: 100vh;
            position: sticky;
            top: 0;
        }

        .sidebar h3 {
            margin-bottom: 30px;
            font-weight: 900;
            font-size: 22px;
        }

        .sidebar a {
            color: white;
            text-decoration: none;
            display: block;
            padding: 12px 15px;
            margin-bottom: 8px;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .sidebar a:hover {
            background: rgba(255, 255, 255, 0.2);
            padding-left: 20px;
        }

        .sidebar a.active {
            background: rgba(255, 255, 255, 0.3);
            border-left: 4px solid white;
        }

        .main-content {
            padding: 30px;
        }

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .card-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-radius: 12px 12px 0 0;
            border: none;
            padding: 20px;
            font-weight: 700;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-pending { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #d1ecf1; color: #0c5460; }
        .status-preparing { background: #cfe2ff; color: #084298; }
        .status-on_the_way { background: #e2e3e5; color: #383d41; }
        .status-delivered { background: #d1e7dd; color: #0f5132; }
        .status-cancelled { background: #f8d7da; color: #842029; }

        .table-responsive {
            border-radius: 8px;
        }

        table {
            margin-bottom: 0;
        }

        .log-entry {
            background: #f8f9fa;
            padding: 12px;
            margin-bottom: 8px;
            border-left: 4px solid #667eea;
            border-radius: 4px;
            font-size: 13px;
            color: #333;
            font-family: 'Courier New', monospace;
        }

        .btn-send-response {
            padding: 6px 12px;
            font-size: 12px;
            border-radius: 6px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-send-response:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .connection-status {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            background: #f8f9fa;
        }

        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
        }

        .status-indicator.online {
            background: #27ae60;
        }

        .status-indicator.offline {
            background: #e74c3c;
        }

        .tabs {
            margin-bottom: 20px;
        }

        .tab-pane {
            display: none;
        }

        .tab-pane.active {
            display: block;
        }

        .tab-button {
            padding: 12px 20px;
            background: #ecf0f1;
            border: none;
            cursor: pointer;
            border-radius: 6px 6px 0 0;
            font-weight: 600;
            margin-right: 5px;
            transition: all 0.3s ease;
        }

        .tab-button.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .stats-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            margin-bottom: 15px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .stats-card h3 {
            color: #667eea;
            font-size: 28px;
            font-weight: 900;
            margin-bottom: 5px;
        }

        .stats-card p {
            color: #7f8c8d;
            font-size: 13px;
            margin: 0;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 sidebar">
                <h3><i class="fas fa-cog"></i> Admin Panel</h3>
                <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
                <a href="auto_response_manager.php" class="active"><i class="fas fa-robot"></i> Auto Responses</a>
                <a href="menu-editor.php"><i class="fas fa-cutlery"></i> Menu</a>
                <a href="gallery-editor.php"><i class="fas fa-images"></i> Gallery</a>
                <a href="hero-editor.php"><i class="fas fa-image"></i> Hero</a>
                <a href="messages.php"><i class="fas fa-envelope"></i> Messages</a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>

            <!-- Main Content -->
            <div class="col-md-9 main-content">
                <h2><i class="fas fa-robot"></i> Automatic Response Manager</h2>
                <p class="text-muted">Manage automatic SMS and Email responses for order status updates</p>

                <!-- Connection Status -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="connection-status">
                            <span class="status-indicator online"></span>
                            <div>
                                <strong>Local Database</strong><br>
                                <small>Connected to localhost</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="connection-status">
                            <span class="status-indicator <?php echo isset($infinity_error) ? 'offline' : 'online'; ?>"></span>
                            <div>
                                <strong>Infinity SQL Database</strong><br>
                                <small><?php echo isset($infinity_error) ? 'Connection Error: ' . $infinity_error : 'Connected to sql103.infinityfree.com'; ?></small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="row">
                    <div class="col-md-3">
                        <div class="stats-card">
                            <h3><?php echo count($local_orders); ?></h3>
                            <p>Local Orders</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <h3><?php echo count($sms_logs); ?></h3>
                            <p>SMS Sent</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <h3><?php echo count($email_logs); ?></h3>
                            <p>Emails Sent</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <h3><?php echo count($infinity_orders); ?></h3>
                            <p>Infinity Orders</p>
                        </div>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="tabs">
                    <button class="tab-button active" onclick="switchTab('orders')"><i class="fas fa-list"></i> Orders</button>
                    <button class="tab-button" onclick="switchTab('sms')"><i class="fas fa-sms"></i> SMS Logs</button>
                    <button class="tab-button" onclick="switchTab('email')"><i class="fas fa-envelope"></i> Email Logs</button>
                </div>

                <!-- Orders Tab -->
                <div id="orders" class="tab-pane active">
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-list"></i> Recent Orders
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Order ID</th>
                                            <th>User ID</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (array_slice($local_orders, 0, 10) as $order): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($order['order_id']); ?></strong></td>
                                            <td><?php echo $order['user_id']; ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $order['status']; ?>">
                                                    <?php echo ucfirst($order['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?></td>
                                            <td>
                                                <button class="btn-send-response" onclick="sendResponse(<?php echo $order['id']; ?>, '<?php echo $order['order_id']; ?>')">
                                                    <i class="fas fa-paper-plane"></i> Send Response
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SMS Logs Tab -->
                <div id="sms" class="tab-pane">
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-sms"></i> SMS Messages Log
                        </div>
                        <div class="card-body">
                            <?php if (count($sms_logs) > 0): ?>
                                <?php foreach (array_slice($sms_logs, 0, 20) as $log): ?>
                                    <div class="log-entry">
                                        <i class="fas fa-sms"></i> <?php echo htmlspecialchars(trim($log)); ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted"><i class="fas fa-info-circle"></i> No SMS logs yet</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Email Logs Tab -->
                <div id="email" class="tab-pane">
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-envelope"></i> Email Messages Log
                        </div>
                        <div class="card-body">
                            <?php if (count($email_logs) > 0): ?>
                                <?php foreach (array_slice($email_logs, 0, 20) as $log): ?>
                                    <div class="log-entry">
                                        <i class="fas fa-envelope"></i> <?php echo htmlspecialchars(trim($log)); ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted"><i class="fas fa-info-circle"></i> No email logs yet</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function switchTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-pane').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab-button').forEach(btn => {
                btn.classList.remove('active');
            });

            // Show selected tab
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }

        function sendResponse(orderId, orderNumber) {
            if (confirm('Send automatic response for order #' + orderNumber + '?')) {
                // Call API to send response
                fetch('api_order_sync.php?action=update_status', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        order_id: orderId,
                        status: 'confirmed'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Response sent successfully!\nSMS: ' + (data.notifications_sent.sms ? 'Yes' : 'No') + '\nEmail: ' + (data.notifications_sent.email ? 'Yes' : 'No'));
                        location.reload();
                    } else {
                        alert('Error: ' + data.error);
                    }
                });
            }
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
