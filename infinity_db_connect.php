<?php
// Infinity Free SQL Database Connection
// Database: if0_41032937_deliverx_db

$infinity_host = 'sql103.infinityfree.com';
$infinity_username = 'if0_41032937';
$infinity_password = 'Riku8597';
$infinity_database = 'if0_41032937_deliverx_db';
$infinity_port = 3306;

// Create connection to Infinity SQL
$infinity_conn = new mysqli($infinity_host, $infinity_username, $infinity_password, $infinity_database, $infinity_port);

// Check connection
if ($infinity_conn->connect_error) {
    die(json_encode(['success' => false, 'error' => 'Infinity DB Connection failed: ' . $infinity_conn->connect_error]));
}

// Set charset to utf8mb4
$infinity_conn->set_charset("utf8mb4");

// Enable error reporting for debugging (remove in production)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
