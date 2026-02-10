<?php
session_start();

// Database connection
$conn = mysqli_connect("localhost", "root", "", "foodie_hunt");
if (!$conn) {
    die("Database Connection Failed: " . mysqli_connect_error());
}

$action = isset($_POST['action']) ? $_POST['action'] : '';

// ================================
// LOGIN HANDLER
// ================================

if ($action === 'login') {
    $email = trim(mysqli_real_escape_string($conn, $_POST['email']));
    $password = trim($_POST['password']);
    $remember = isset($_POST['remember']) ? 1 : 0;

    // Validation
    if (empty($email) || empty($password)) {
        $_SESSION['auth_error'] = 'Please fill in all fields';
        header('Location: auth-form.php');
        exit();
    }

    // Query user from database - Try multiple possible column names for 'name'
    $query = "SELECT id, name, email, password, profile_image FROM users WHERE email = '$email' LIMIT 1";
    $result = $conn->query($query);
    
    // If query fails, it might be because 'name' column doesn't exist, try 'fullname'
    if (!$result) {
        $query = "SELECT id, fullname as name, email, password, profile_image FROM users WHERE email = '$email' LIMIT 1";
        $result = $conn->query($query);
        
        // If still fails, try without profile_image
        if (!$result) {
            $query = "SELECT id, name, email, password FROM users WHERE email = '$email' LIMIT 1";
            $result = $conn->query($query);
            
            // If still fails, try fullname without profile_image
            if (!$result) {
                $query = "SELECT id, fullname as name, email, password FROM users WHERE email = '$email' LIMIT 1";
                $result = $conn->query($query);
            }
        }
    }

    if ($result && $result->num_rows === 1) {
        $user = $result->fetch_assoc();

        // Verify password
        if (password_verify($password, $user['password'])) {
            // Password correct - Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_profile'] = isset($user['profile_image']) ? $user['profile_image'] : '';

            // Remember me - Set cookie for 30 days
            if ($remember) {
                setcookie('user_email', $user['email'], time() + (30 * 24 * 60 * 60), '/');
            }

            $_SESSION['auth_success'] = 'Login successful! Welcome back, ' . $user['name'];
            header('Location: index.php');
            exit();
        } else {
            $_SESSION['auth_error'] = 'Invalid email or password';
            header('Location: auth-form.php');
            exit();
        }
    } else {
        $_SESSION['auth_error'] = 'User not found. Please <a href="auth-form.php">register first</a>';
        header('Location: auth-form.php');
        exit();
    }
}

// ================================
// REGISTER HANDLER
// ================================

else if ($action === 'register') {
    $name = trim(mysqli_real_escape_string($conn, $_POST['name']));
    $email = trim(mysqli_real_escape_string($conn, $_POST['email']));
    $phone = trim(mysqli_real_escape_string($conn, $_POST['phone']));
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $terms = isset($_POST['terms']) ? 1 : 0;

    // Validation
    if (empty($name) || empty($email) || empty($phone) || empty($password) || empty($confirm_password)) {
        $_SESSION['auth_error'] = 'Please fill in all required fields';
        header('Location: auth-form.php');
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['auth_error'] = 'Invalid email format';
        header('Location: auth-form.php');
        exit();
    }

    if (strlen($password) < 6) {
        $_SESSION['auth_error'] = 'Password must be at least 6 characters';
        header('Location: auth-form.php');
        exit();
    }

    if ($password !== $confirm_password) {
        $_SESSION['auth_error'] = 'Passwords do not match';
        header('Location: auth-form.php');
        exit();
    }

    if (!$terms) {
        $_SESSION['auth_error'] = 'You must accept Terms & Conditions';
        header('Location: auth-form.php');
        exit();
    }

    // Check if email already exists
    $check_query = "SELECT id FROM users WHERE email = '$email' LIMIT 1";
    $check_result = $conn->query($check_query);

    if ($check_result && $check_result->num_rows > 0) {
        $_SESSION['auth_error'] = 'Email already registered. Please login';
        header('Location: auth-form.php');
        exit();
    }

    // Hash password
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

    // Handle profile image upload
    $profile_image = '';
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['size'] > 0) {
        $file = $_FILES['profile_image'];
        $filename = basename($file['name']);
        $filesize = $file['size'];
        $filetype = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        // Allowed image types
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $max_size = 5 * 1024 * 1024; // 5MB

        if (!in_array($filetype, $allowed)) {
            $_SESSION['auth_error'] = 'Invalid file type. Only JPG, PNG, GIF allowed';
            header('Location: auth-form.php');
            exit();
        }

        if ($filesize > $max_size) {
            $_SESSION['auth_error'] = 'File size too large. Maximum 5MB allowed';
            header('Location: auth-form.php');
            exit();
        }

        // Create unique filename
        $new_filename = 'profile_' . time() . '_' . uniqid() . '.' . $filetype;
        $upload_path = 'uploads/admin_profiles/' . $new_filename;

        // Create directory if doesn't exist
        if (!is_dir('uploads/admin_profiles')) {
            mkdir('uploads/admin_profiles', 0755, true);
        }

        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $upload_path)) {
            $profile_image = $new_filename;
        } else {
            $_SESSION['auth_error'] = 'Failed to upload profile image';
            header('Location: auth-form.php');
            exit();
        }
    }

    // Insert user into database - Try with 'name' column first
    // First try with profile_image column
    $insert_query = "INSERT INTO users (name, email, phone, password, profile_image, created_at) 
                     VALUES ('$name', '$email', '$phone', '$hashed_password', '$profile_image', NOW())";

    if (!$conn->query($insert_query)) {
        // If profile_image column doesn't exist, try without it
        $insert_query = "INSERT INTO users (name, email, phone, password, created_at) 
                         VALUES ('$name', '$email', '$phone', '$hashed_password', NOW())";
        
        if (!$conn->query($insert_query)) {
            // If 'name' column doesn't exist, try 'fullname'
            $insert_query = "INSERT INTO users (fullname, email, phone, password, profile_image, created_at) 
                             VALUES ('$name', '$email', '$phone', '$hashed_password', '$profile_image', NOW())";
            
            if (!$conn->query($insert_query)) {
                // Try fullname without profile_image
                $insert_query = "INSERT INTO users (fullname, email, phone, password, created_at) 
                                 VALUES ('$name', '$email', '$phone', '$hashed_password', NOW())";
                
                if (!$conn->query($insert_query)) {
                    // All attempts failed
                    $_SESSION['auth_error'] = 'Database Error: ' . $conn->error;
                    error_log('Registration Query Error: ' . $conn->error);
                    error_log('Insert Query: ' . $insert_query);
                    header('Location: auth-form.php');
                    exit();
                }
            }
        }
    }

    $user_id = $conn->insert_id;

    // Update profile image if it exists and column exists
    if (!empty($profile_image)) {
        $update_query = "UPDATE users SET profile_image = '$profile_image' WHERE id = $user_id";
        $conn->query($update_query); // Silently fail if column doesn't exist
    }

    // Set session
    $_SESSION['user_id'] = $user_id;
    $_SESSION['user_name'] = $name;
    $_SESSION['user_email'] = $email;
    $_SESSION['user_profile'] = $profile_image;

    $_SESSION['auth_success'] = 'Registration successful! Welcome to Foodie Hunt, ' . $name . '. You can now login with your credentials.';
    header('Location: auth-form.php?show=login');
    exit();
}

else {
    header('Location: auth-form.php');
    exit();
}

$conn->close();
?>
