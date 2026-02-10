<?php
session_start();

// Database connection
$conn = mysqli_connect("localhost", "root", "", "foodie_hunt");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// Check for success message
$success_msg = '';
if (isset($_SESSION['auth_success'])) {
    $success_msg = $_SESSION['auth_success'];
    unset($_SESSION['auth_success']);
}

// Check for error message
$error_msg = '';
if (isset($_SESSION['auth_error'])) {
    $error_msg = $_SESSION['auth_error'];
    unset($_SESSION['auth_error']);
}

// Check if should show login form (after registration)
$show_login = isset($_GET['show']) && $_GET['show'] === 'login' ? true : false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login & Register - Foodie Hunt</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="auth-form.css">
        <style>
        /* Auth success toast */
        .auth-success-toast {
            position: fixed;
            top: 20px;
            right: 20px;
            background: rgba(0,0,0,0.85);
            color: #fff;
            padding: 12px 18px;
            border-radius: 8px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.3);
            z-index: 99999;
            opacity: 0;
            transform: translateY(-8px);
            transition: opacity .25s ease, transform .25s ease;
            font-weight: 600;
        }
        .auth-success-toast.show {
            opacity: 1;
            transform: translateY(0);
        }
        </style>
</head>
<body>
    <!-- Background Blur Effect -->
    <div class="auth-background"></div>

    <!-- Auth Container -->
    <div class="auth-container">
        <div class="auth-wrapper">
            <!-- Login Form -->
            <div class="auth-form login-form active">
                <div class="form-header">
                    <h2><i class="fas fa-sign-in-alt"></i> Login</h2>
                    <p>Welcome back to Foodie Hunt</p>
                </div>

                <?php if ($success_msg): ?>
                    <div id="authSuccessToast" class="auth-success-toast"><?php echo htmlspecialchars($success_msg); ?></div>
                    <script>
                    (function(){
                        const t = document.getElementById('authSuccessToast');
                        setTimeout(() => t.classList.add('show'), 50);
                        setTimeout(() => {
                            t.classList.remove('show');
                            setTimeout(() => t.remove(), 300);
                        }, 2050);
                    })();
                    </script>
                <?php endif; ?>

                <?php if ($error_msg): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_msg); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form id="loginForm" method="POST" action="auth-process.php" autocomplete="off">
                    <input type="hidden" name="action" value="login">

                    <div class="form-group">
                        <label for="login_email">
                            <i class="fas fa-envelope"></i> Email Address
                        </label>
                        <input 
                            type="email" 
                            id="login_email" 
                            name="email" 
                            class="form-input" 
                            placeholder="Enter your email"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="login_password">
                            <i class="fas fa-lock"></i> Password
                        </label>
                        <div class="password-input-wrapper">
                            <input 
                                type="password" 
                                id="login_password" 
                                name="password" 
                                class="form-input" 
                                placeholder="Enter your password"
                                required>
                            <button type="button" class="toggle-password" onclick="toggleLoginPassword()">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-group form-check">
                        <input type="checkbox" id="remember" name="remember" class="form-check-input">
                        <label class="form-check-label" for="remember">Remember me</label>
                    </div>

                    <button type="submit" class="btn-primary">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </form>

                <div class="form-footer">
                    <a href="process_forgot.php" class="forgot-link">
                        <i class="fas fa-question-circle"></i> Forgot Password?
                    </a>
                </div>

                <div class="auth-switch">
                    <p>Don't have an account? 
                        <button type="button" class="switch-btn" onclick="switchForm('register')">
                            Register Here
                        </button>
                    </p>
                </div>
            </div>

            <!-- Register Form -->
            <div class="auth-form register-form">
                <div class="form-header">
                    <h2><i class="fas fa-user-plus"></i> Register</h2>
                    <p>Create your Foodie Hunt account</p>
                </div>

                <form id="registerForm" method="POST" action="auth-process.php" enctype="multipart/form-data" autocomplete="off">
                    <input type="hidden" name="action" value="register">

                    <div class="form-group">
                        <label for="register_name">
                            <i class="fas fa-user"></i> Full Name
                        </label>
                        <input 
                            type="text" 
                            id="register_name" 
                            name="name" 
                            class="form-input" 
                            placeholder="Enter your full name"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="register_email">
                            <i class="fas fa-envelope"></i> Email Address
                        </label>
                        <input 
                            type="email" 
                            id="register_email" 
                            name="email" 
                            class="form-input" 
                            placeholder="Enter your email"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="register_phone">
                            <i class="fas fa-phone"></i> Phone Number
                        </label>
                        <input 
                            type="tel" 
                            id="register_phone" 
                            name="phone" 
                            class="form-input" 
                            placeholder="Enter your phone number"
                            required>
                    </div>

                    <div class="form-group">
                        <label for="register_password">
                            <i class="fas fa-lock"></i> Password
                        </label>
                        <div class="password-input-wrapper">
                            <input 
                                type="password" 
                                id="register_password" 
                                name="password" 
                                class="form-input" 
                                placeholder="Create a strong password"
                                required>
                            <button type="button" class="toggle-password" onclick="toggleRegisterPassword()">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">
                            <i class="fas fa-lock"></i> Confirm Password
                        </label>
                        <div class="password-input-wrapper">
                            <input 
                                type="password" 
                                id="confirm_password" 
                                name="confirm_password" 
                                class="form-input" 
                                placeholder="Confirm your password"
                                required>
                            <button type="button" class="toggle-password" onclick="toggleConfirmPassword()">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Profile Image Upload -->
                    <div class="form-group">
                        <label for="profile_image">
                            <i class="fas fa-image"></i> Profile Picture (Optional)
                        </label>
                        <div class="file-upload-area">
                            <input 
                                type="file" 
                                id="profile_image" 
                                name="profile_image" 
                                class="file-input" 
                                accept="image/*">
                            <div class="upload-placeholder" id="uploadPlaceholder">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Click to upload your profile picture</p>
                                <small>JPG, PNG, GIF (Max 5MB)</small>
                            </div>
                            <img id="imagePreview" class="image-preview" src="" alt="Preview" style="display: none;">
                        </div>
                    </div>

                    <div class="form-group form-check">
                        <input type="checkbox" id="terms" name="terms" class="form-check-input" required>
                        <label class="form-check-label" for="terms">
                            I agree to the <a href="#">Terms & Conditions</a>
                        </label>
                    </div>

                    <button type="submit" class="btn-primary">
                        <i class="fas fa-user-plus"></i> Register
                    </button>
                </form>

                <div class="auth-switch">
                    <p>Already have an account? 
                        <button type="button" class="switch-btn" onclick="switchForm('login')">
                            Login Here
                        </button>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Auto-switch to login form if registration was successful
        document.addEventListener('DOMContentLoaded', function() {
            const showLogin = <?php echo $show_login ? 'true' : 'false'; ?>;
            if (showLogin) {
                setTimeout(function() {
                    switchForm('login');
                }, 500);
            }
        });

        // Switch between login and register forms
        function switchForm(formType) {
            const loginForm = document.querySelector('.login-form');
            const registerForm = document.querySelector('.register-form');
            const wrapper = document.querySelector('.auth-wrapper');

            if (formType === 'register') {
                loginForm.classList.remove('active');
                registerForm.classList.add('active');
                wrapper.classList.add('flip');
            } else {
                registerForm.classList.remove('active');
                loginForm.classList.add('active');
                wrapper.classList.remove('flip');
            }
        }

        // Toggle login password visibility
        function toggleLoginPassword() {
            const input = document.getElementById('login_password');
            const button = event.target.closest('.toggle-password');
            if (input.type === 'password') {
                input.type = 'text';
                button.innerHTML = '<i class="fas fa-eye-slash"></i>';
            } else {
                input.type = 'password';
                button.innerHTML = '<i class="fas fa-eye"></i>';
            }
        }

        // Toggle register password visibility
        function toggleRegisterPassword() {
            const input = document.getElementById('register_password');
            const button = event.target.closest('.toggle-password');
            if (input.type === 'password') {
                input.type = 'text';
                button.innerHTML = '<i class="fas fa-eye-slash"></i>';
            } else {
                input.type = 'password';
                button.innerHTML = '<i class="fas fa-eye"></i>';
            }
        }

        // Toggle confirm password visibility
        function toggleConfirmPassword() {
            const input = document.getElementById('confirm_password');
            const button = event.target.closest('.toggle-password');
            if (input.type === 'password') {
                input.type = 'text';
                button.innerHTML = '<i class="fas fa-eye-slash"></i>';
            } else {
                input.type = 'password';
                button.innerHTML = '<i class="fas fa-eye"></i>';
            }
        }

        // Profile image preview
        const profileImageInput = document.getElementById('profile_image');
        const fileUploadArea = document.querySelector('.file-upload-area');

        // Make file upload area clickable
        fileUploadArea.addEventListener('click', function() {
            profileImageInput.click();
        });

        profileImageInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    const preview = document.getElementById('imagePreview');
                    const placeholder = document.getElementById('uploadPlaceholder');
                    preview.src = event.target.result;
                    preview.style.display = 'block';
                    placeholder.style.display = 'none';
                };
                reader.readAsDataURL(file);
            }
        });

        // Re-show placeholder if file is removed
        profileImageInput.addEventListener('click', function() {
            if (this.files.length === 0) {
                document.getElementById('imagePreview').style.display = 'none';
                document.getElementById('uploadPlaceholder').style.display = 'flex';
            }
        });

        // Form validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('register_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;

            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }

            if (password.length < 6) {
                e.preventDefault();
                alert('Password must be at least 6 characters!');
                return false;
            }
        });
    </script>

</body>
</html>
