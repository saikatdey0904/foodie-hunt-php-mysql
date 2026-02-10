<?php
// admin/db_connect.php
// Use central config (getDbConfig) to support local and live DBs
include_once __DIR__ . '/config.php';
$cfg = getDbConfig();
$servername = $cfg['host'];
$username = $cfg['username'];
$password = $cfg['password'];
$dbname   = $cfg['database'];
$port     = isset($cfg['port']) ? intval($cfg['port']) : 3306;

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname, $port);

// Check connection
if ($conn->connect_error) {
    // Fail early on DB config issues in admin
    die("Connection failed: " . $conn->connect_error);
}
// Always use utf8mb4
$conn->set_charset('utf8mb4');

?>