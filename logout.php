<?php
session_start();

// Log logout activity before destroying session
if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $conn = mysqli_connect("localhost", "root", "", "foodie_hunt");
    if ($conn) {
        // Helper function to log user activity
        function logUserActivity($conn, $user_id, $action, $details = '', $old_data = null, $new_data = null) {
            $ip_address = isset($_SERVER['REMOTE_ADDR']) ? mysqli_real_escape_string($conn, $_SERVER['REMOTE_ADDR']) : 'Unknown';
            $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? mysqli_real_escape_string($conn, substr($_SERVER['HTTP_USER_AGENT'], 0, 255)) : 'Unknown';
            $details = mysqli_real_escape_string($conn, $details);
            $old_json = $old_data ? mysqli_real_escape_string($conn, json_encode($old_data)) : 'NULL';
            $new_json = $new_data ? mysqli_real_escape_string($conn, json_encode($new_data)) : 'NULL';
            
            $log_query = "INSERT INTO user_activity_log (user_id, action, details, old_data, new_data, ip_address, user_agent) 
                          VALUES ($user_id, '$action', '$details', "
                          . ($old_data ? "'$old_json'" : "NULL") . ", "
                          . ($new_data ? "'$new_json'" : "NULL") . ", '$ip_address', '$user_agent')";
            return $conn->query($log_query);
        }
        
        // Log logout activity
        logUserActivity($conn, $user_id, 'LOGOUT', 'User logged out');
        $conn->close();
    }
}

// Destroy session
session_destroy();

// Clear cookies
if (isset($_COOKIE['user_email'])) {
    setcookie('user_email', '', time() - 3600, '/');
}

// Clear all cookies
foreach ($_COOKIE as $name => $value) {
    setcookie($name, '', time() - 3600, '/');
}

// Redirect to home
header('Location: index.php');
exit();
?>
