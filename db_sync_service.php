<?php
/**
 * Database Sync Service
 * Automatically syncs orders between local database and Infinity SQL database
 * Can be run via cron job or called from admin panel
 */

session_start();
date_default_timezone_set('Asia/Kolkata');

// Include both database connections
include_once './admin/db_connect.php';
include_once './admin/infinity_db_connect.php';

header('Content-Type: application/json');

class DatabaseSyncService {
    private $local_conn;
    private $infinity_conn;
    private $sync_log = [];
    
    public function __construct($local_conn, $infinity_conn) {
        $this->local_conn = $local_conn;
        $this->infinity_conn = $infinity_conn;
    }
    
    /**
     * Sync orders from local database to Infinity database
     */
    public function syncLocalToInfinity() {
        try {
            // Get all orders from local database
            $query = "SELECT * FROM orders WHERE updated_at > DATE_SUB(NOW(), INTERVAL 1 DAY)";
            $result = $this->local_conn->query($query);
            
            $synced_count = 0;
            
            while ($order = $result->fetch_assoc()) {
                // Check if order exists in Infinity DB
                $check_query = "SELECT id FROM orders WHERE id = ?";
                $check_stmt = $this->infinity_conn->prepare($check_query);
                $check_stmt->bind_param("i", $order['id']);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                
                if ($check_result->num_rows > 0) {
                    // Update existing order
                    $update_query = "UPDATE orders SET 
                        order_id = ?, user_id = ?, delivery_address = ?, 
                        order_time = ?, delivery_status = ?, 
                        payment_method = ?, payment_id = ?, 
                        total_amount = ?, status = ?, updated_at = NOW()
                        WHERE id = ?";
                    
                    $update_stmt = $this->infinity_conn->prepare($update_query);
                    $update_stmt->bind_param(
                        "sisissssi",
                        $order['order_id'],
                        $order['user_id'],
                        $order['delivery_address'],
                        $order['order_time'],
                        $order['delivery_status'],
                        $order['payment_method'],
                        $order['payment_id'],
                        $order['total_amount'],
                        $order['status'],
                        $order['id']
                    );
                    $update_stmt->execute();
                } else {
                    // Insert new order
                    $insert_query = "INSERT INTO orders 
                        (id, order_id, user_id, delivery_address, order_time, 
                         delivery_status, payment_method, payment_id, total_amount, status, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    
                    $insert_stmt = $this->infinity_conn->prepare($insert_query);
                    $insert_stmt->bind_param(
                        "isisisssss",
                        $order['id'],
                        $order['order_id'],
                        $order['user_id'],
                        $order['delivery_address'],
                        $order['order_time'],
                        $order['delivery_status'],
                        $order['payment_method'],
                        $order['payment_id'],
                        $order['total_amount'],
                        $order['status'],
                        $order['created_at']
                    );
                    $insert_stmt->execute();
                }
                
                $synced_count++;
            }
            
            $this->log("Synced $synced_count orders from Local to Infinity DB", "success");
            return true;
            
        } catch (Exception $e) {
            $this->log("Sync error: " . $e->getMessage(), "error");
            return false;
        }
    }
    
    /**
     * Sync order items from local to Infinity
     */
    public function syncOrderItems() {
        try {
            $query = "SELECT * FROM order_items WHERE created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)";
            $result = $this->local_conn->query($query);
            
            $synced_count = 0;
            
            while ($item = $result->fetch_assoc()) {
                $check_query = "SELECT id FROM order_items WHERE id = ?";
                $check_stmt = $this->infinity_conn->prepare($check_query);
                $check_stmt->bind_param("i", $item['id']);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                
                if ($check_result->num_rows === 0) {
                    $insert_query = "INSERT INTO order_items 
                        (id, order_id, menu_item_id, quantity, price, created_at)
                        VALUES (?, ?, ?, ?, ?, ?)";
                    
                    $insert_stmt = $this->infinity_conn->prepare($insert_query);
                    $insert_stmt->bind_param(
                        "iiiids",
                        $item['id'],
                        $item['order_id'],
                        $item['menu_item_id'],
                        $item['quantity'],
                        $item['price'],
                        $item['created_at']
                    );
                    $insert_stmt->execute();
                    $synced_count++;
                }
            }
            
            $this->log("Synced $synced_count order items from Local to Infinity DB", "success");
            return true;
            
        } catch (Exception $e) {
            $this->log("Order items sync error: " . $e->getMessage(), "error");
            return false;
        }
    }
    
    /**
     * Log sync activity
     */
    private function log($message, $type = 'info') {
        $timestamp = date('Y-m-d H:i:s');
        $log_entry = [
            'timestamp' => $timestamp,
            'type' => $type,
            'message' => $message
        ];
        $this->sync_log[] = $log_entry;
        
        // Also log to file
        $log_message = "[$timestamp] [$type] $message\n";
        file_put_contents('./logs/sync_log.txt', $log_message, FILE_APPEND);
    }
    
    /**
     * Get sync logs
     */
    public function getSyncLogs() {
        return $this->sync_log;
    }
}

// Handle request
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    
    if ($_GET['action'] === 'sync_now') {
        // Verify admin authentication
        if (!isset($_SESSION['admin_logged_in'])) {
            echo json_encode(['success' => false, 'error' => 'Unauthorized']);
            exit;
        }
        
        $sync = new DatabaseSyncService($conn, $infinity_conn);
        $sync->syncLocalToInfinity();
        $sync->syncOrderItems();
        
        echo json_encode([
            'success' => true,
            'message' => 'Database sync completed',
            'logs' => $sync->getSyncLogs()
        ]);
        exit;
    }
    
    if ($_GET['action'] === 'check_status') {
        // Check sync status without database requirement
        echo json_encode([
            'success' => true,
            'status' => 'ready',
            'timestamp' => date('Y-m-d H:i:s'),
            'last_sync' => file_exists('./logs/sync_log.txt') ? filemtime('./logs/sync_log.txt') : null
        ]);
        exit;
    }
}

// Default response
echo json_encode(['success' => false, 'error' => 'Invalid action']);
?>
