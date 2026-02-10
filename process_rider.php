<?php
/**
 * Rider CRUD Operations
 * Handles Add, Edit, Get, and Delete operations for riders
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json; charset=utf-8');

include 'db_connect.php';

// Ensure riders table exists
$checkTableSql = "SHOW TABLES LIKE 'riders'";
$tableResult = $conn->query($checkTableSql);
if (!$tableResult || $tableResult->num_rows === 0) {
    // Create riders table if it doesn't exist
    $createTableSql = "CREATE TABLE riders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE,
        phone VARCHAR(15) NOT NULL UNIQUE,
        address TEXT,
        bike_number VARCHAR(20) UNIQUE,
        bike_type VARCHAR(50),
        bike_model VARCHAR(100),
        bike_image VARCHAR(255),
        profile_photo VARCHAR(255),
        license_number VARCHAR(50) UNIQUE,
        license_expiry DATE,
        aadhar_number VARCHAR(12),
        status ENUM('active', 'inactive', 'on-leave') DEFAULT 'active',
        rating DECIMAL(3,2) DEFAULT 0.00,
        total_deliveries INT DEFAULT 0,
        current_location VARCHAR(255),
        latitude DECIMAL(10,8),
        longitude DECIMAL(11,8),
        is_available BOOLEAN DEFAULT 1,
        availability_status ENUM('available', 'busy', 'offline') DEFAULT 'offline',
        emergency_contact VARCHAR(15),
        bank_name VARCHAR(100),
        account_number VARCHAR(20),
        ifsc_code VARCHAR(11),
        joining_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if (!$conn->query($createTableSql)) {
        echo json_encode(['success' => false, 'message' => 'Error creating riders table: ' . $conn->error]);
        exit();
    }
}

// Validate action
$action = isset($_GET['action']) ? $_GET['action'] : (isset($_POST['action']) ? $_POST['action'] : '');

if (!$action) {
    die(json_encode(['success' => false, 'message' => 'No action specified']));
}

// Get Rider Data (for editing)
if ($action == 'get' && isset($_GET['id'])) {
    $riderId = intval($_GET['id']);
    $sql = "SELECT * FROM riders WHERE id = ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        exit();
    }
    $stmt->bind_param("i", $riderId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $rider = $result->fetch_assoc();
        echo json_encode(['success' => true, 'rider' => $rider]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Rider not found']);
    }
    exit();
}

// Add/Update Rider
if ($action == 'add' || $action == 'update') {
    $riderId = isset($_POST['rider_id']) && $_POST['rider_id'] ? intval($_POST['rider_id']) : null;
    $name = htmlspecialchars($_POST['name'] ?? '', ENT_QUOTES);
    $email = htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES);
    $phone = htmlspecialchars($_POST['phone'] ?? '', ENT_QUOTES);
    $address = htmlspecialchars($_POST['address'] ?? '', ENT_QUOTES);
    $bikeNumber = htmlspecialchars($_POST['bike_number'] ?? '', ENT_QUOTES);
    $bikeType = htmlspecialchars($_POST['bike_type'] ?? '', ENT_QUOTES);
    $bikeModel = htmlspecialchars($_POST['bike_model'] ?? '', ENT_QUOTES);
    $licenseNumber = htmlspecialchars($_POST['license_number'] ?? '', ENT_QUOTES);
    $licenseExpiry = htmlspecialchars($_POST['license_expiry'] ?? '', ENT_QUOTES);
    $aadharNumber = htmlspecialchars($_POST['aadhar_number'] ?? '', ENT_QUOTES);
    $status = htmlspecialchars($_POST['status'] ?? 'active', ENT_QUOTES);
    $emergencyContact = htmlspecialchars($_POST['emergency_contact'] ?? '', ENT_QUOTES);
    $bankName = htmlspecialchars($_POST['bank_name'] ?? '', ENT_QUOTES);
    $accountNumber = htmlspecialchars($_POST['account_number'] ?? '', ENT_QUOTES);
    $ifscCode = htmlspecialchars($_POST['ifsc_code'] ?? '', ENT_QUOTES);

    // Validate required fields
    if (empty($name) || empty($phone) || empty($bikeNumber)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
        exit();
    }

    // Handle file uploads
    $profilePhoto = null;
    $bikeImage = null;

    // Create uploads directory if it doesn't exist
    if (!is_dir('../uploads')) {
        mkdir('../uploads', 0755, true);
    }

    // Handle profile photo upload
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['size'] > 0) {
        $file = $_FILES['profile_photo'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

        if (!in_array($file['type'], $allowedTypes)) {
            echo json_encode(['success' => false, 'message' => 'Invalid profile photo format']);
            exit();
        }

        if ($file['size'] > 5 * 1024 * 1024) { // 5MB limit
            echo json_encode(['success' => false, 'message' => 'Profile photo is too large (max 5MB)']);
            exit();
        }

        $fileName = 'profile_' . time() . '_' . basename($file['name']);
        $filePath = '../uploads/' . $fileName;

        if (move_uploaded_file($file['tmp_name'], $filePath)) {
            $profilePhoto = $fileName;
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to upload profile photo']);
            exit();
        }
    }

    // Handle bike image upload
    if (isset($_FILES['bike_image']) && $_FILES['bike_image']['size'] > 0) {
        $file = $_FILES['bike_image'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

        if (!in_array($file['type'], $allowedTypes)) {
            echo json_encode(['success' => false, 'message' => 'Invalid bike image format']);
            exit();
        }

        if ($file['size'] > 5 * 1024 * 1024) { // 5MB limit
            echo json_encode(['success' => false, 'message' => 'Bike image is too large (max 5MB)']);
            exit();
        }

        $fileName = 'bike_' . time() . '_' . basename($file['name']);
        $filePath = '../uploads/' . $fileName;

        if (move_uploaded_file($file['tmp_name'], $filePath)) {
            $bikeImage = $fileName;
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to upload bike image']);
            exit();
        }
    }

    try {
        if ($action == 'add') {
            // Add new rider
            $sql = "INSERT INTO riders (name, email, phone, address, bike_number, bike_type, bike_model, profile_photo, bike_image, license_number, license_expiry, aadhar_number, status, emergency_contact, bank_name, account_number, ifsc_code) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                echo json_encode(['success' => false, 'message' => 'Database prepare error: ' . $conn->error]);
                exit();
            }

            if (!$stmt->bind_param(
                "sssssssssssssssss",
                $name,
                $email,
                $phone,
                $address,
                $bikeNumber,
                $bikeType,
                $bikeModel,
                $profilePhoto,
                $bikeImage,
                $licenseNumber,
                $licenseExpiry,
                $aadharNumber,
                $status,
                $emergencyContact,
                $bankName,
                $accountNumber,
                $ifscCode
            )) {
                echo json_encode(['success' => false, 'message' => 'Database bind error: ' . $stmt->error]);
                exit();
            }

            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Rider added successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error adding rider: ' . $stmt->error]);
            }
        } else {
            // Update existing rider
            // Get current rider data first
            $getSql = "SELECT profile_photo, bike_image FROM riders WHERE id = ?";
            $getStmt = $conn->prepare($getSql);
            if (!$getStmt) {
                echo json_encode(['success' => false, 'message' => 'Database prepare error: ' . $conn->error]);
                exit();
            }
            $getStmt->bind_param("i", $riderId);
            $getStmt->execute();
            $currentRider = $getStmt->get_result()->fetch_assoc();

            // Use new files if uploaded, otherwise keep old ones
            $finalProfilePhoto = $profilePhoto ?? $currentRider['profile_photo'];
            $finalBikeImage = $bikeImage ?? $currentRider['bike_image'];

            $sql = "UPDATE riders SET name = ?, email = ?, phone = ?, address = ?, bike_number = ?, bike_type = ?, bike_model = ?, profile_photo = ?, bike_image = ?, license_number = ?, license_expiry = ?, aadhar_number = ?, status = ?, emergency_contact = ?, bank_name = ?, account_number = ?, ifsc_code = ? WHERE id = ?";

            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                echo json_encode(['success' => false, 'message' => 'Database prepare error: ' . $conn->error]);
                exit();
            }

            if (!$stmt->bind_param(
                "sssssssssssssssssi",
                $name,
                $email,
                $phone,
                $address,
                $bikeNumber,
                $bikeType,
                $bikeModel,
                $finalProfilePhoto,
                $finalBikeImage,
                $licenseNumber,
                $licenseExpiry,
                $aadharNumber,
                $status,
                $emergencyContact,
                $bankName,
                $accountNumber,
                $ifscCode,
                $riderId
            )) {
                echo json_encode(['success' => false, 'message' => 'Database bind error: ' . $stmt->error]);
                exit();
            }

            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Rider updated successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error updating rider: ' . $stmt->error]);
            }
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Exception: ' . $e->getMessage()]);
    }
    exit();
}

// Delete Rider
if ($action == 'delete' && isset($_GET['id'])) {
    $riderId = intval($_GET['id']);

    try {
        // Get rider data to delete associated images
        $getSql = "SELECT profile_photo, bike_image FROM riders WHERE id = ?";
        $getStmt = $conn->prepare($getSql);
        if (!$getStmt) {
            echo json_encode(['success' => false, 'message' => 'Database prepare error: ' . $conn->error]);
            exit();
        }
        $getStmt->bind_param("i", $riderId);
        $getStmt->execute();
        $rider = $getStmt->get_result()->fetch_assoc();

        // Delete files
        if ($rider['profile_photo']) {
            $file = '../uploads/' . $rider['profile_photo'];
            if (file_exists($file)) {
                unlink($file);
            }
        }
        if ($rider['bike_image']) {
            $file = '../uploads/' . $rider['bike_image'];
            if (file_exists($file)) {
                unlink($file);
            }
        }

        // Delete rider from database
        $sql = "DELETE FROM riders WHERE id = ?";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            echo json_encode(['success' => false, 'message' => 'Database prepare error: ' . $conn->error]);
            exit();
        }
        $stmt->bind_param("i", $riderId);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Rider deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error deleting rider: ' . $stmt->error]);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Exception: ' . $e->getMessage()]);
    }
    exit();
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
?>
