<?php
/**
 * Session Initialization & Validation
 * Checks if admin user still exists in database on every page load
 * Clears session if user is deleted
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
if (!isset($conn)) {
    include 'db_connect.php';
}

/**
 * Validate Admin Session
 * Returns true if session is valid, false otherwise
 */
function validateAdminSession() {
    global $conn;
    
    // Check if admin_id is set in session
    if (!isset($_SESSION['admin_id'])) {
        return false;
    }
    
    $admin_id = $_SESSION['admin_id'];
    
    // Query database to verify admin user still exists
    $sql = "SELECT id, username, profile_image FROM admin_users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        return false;
    }
    
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // If user not found in database, return false
    if ($result->num_rows === 0) {
        return false;
    }
    
    // User exists, update session info (in case it changed)
    $user = $result->fetch_assoc();
    $_SESSION['admin_username'] = $user['username'];
    $_SESSION['admin_profile'] = $user['profile_image'] ? '../uploads/' . $user['profile_image'] : '../uploads/admin_profiles/default-profile.png';
    
    return true;
}

/**
 * Destroy Admin Session
 * Clears all session data and redirects to login
 */
function destroyAdminSession($redirect = true) {
    // Unset all session variables
    $_SESSION = array();
    
    // Destroy the session
    session_destroy();
    
    // Redirect to login page if requested
    if ($redirect) {
        header("Location: login.php");
        exit();
    }
}

/**
 * Check Admin Session - Redirect to login if invalid
 * Call this at the beginning of every admin page
 */
function checkAdminSession() {
    if (!validateAdminSession()) {
        destroyAdminSession(true);
    }
}

// Automatically validate on page load
if (isset($_SESSION['admin_id'])) {
    if (!validateAdminSession()) {
        destroyAdminSession(true);
    }
}
?>
