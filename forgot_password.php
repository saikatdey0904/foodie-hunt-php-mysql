<?php
session_start();

// Initialize messages
$message = isset($_SESSION['forgot_message']) ? $_SESSION['forgot_message'] : '';
$message_status = isset($_SESSION['forgot_status']) ? $_SESSION['forgot_status'] : '';

// Clear session messages after displaying
if (isset($_SESSION['forgot_message'])) {
    unset($_SESSION['forgot_message']);
}
if (isset($_SESSION['forgot_status'])) {
    unset($_SESSION['forgot_status']);
}

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Foodie Hunt</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .auth-container {
            width: 100%;
            max-width: 450px;
            padding: 20px;
        }

        .forgot-password-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 50px 40px;
            animation: slideUp 0.5s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .form-header .icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 40px;
            color: white;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
        }

        .form-header h1 {
            font-size: 28px;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 10px;
        }

        .form-header p {
            color: #718096;
            font-size: 14px;
            margin: 0;
            line-height: 1.6;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-control {
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 14px;
            transition: all 0.3s ease;
            background-color: #f7fafc;
        }

        .form-control:focus {
            border-color: #667eea;
            background-color: white;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
            outline: none;
        }

        .form-control::placeholder {
            color: #a0aec0;
        }

        .btn-submit {
            width: 100%;
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 25px rgba(102, 126, 234, 0.6);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        .btn-submit:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        .back-to-login {
            text-align: center;
            margin-top: 20px;
        }

        .back-to-login a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .back-to-login a:hover {
            color: #764ba2;
            text-decoration: underline;
        }

        .alert {
            border: none;
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 20px;
            font-size: 14px;
            animation: slideDown 0.3s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-success {
            background-color: #c6f6d5;
            color: #22543d;
            border-left: 4px solid #48bb78;
        }

        .alert-danger {
            background-color: #fed7d7;
            color: #742a2a;
            border-left: 4px solid #f56565;
        }

        .alert-info {
            background-color: #bee3f8;
            color: #2c5282;
            border-left: 4px solid #4299e1;
        }

        .loading-spinner {
            display: none;
            margin-right: 8px;
        }

        .btn-submit.loading {
            opacity: 0.8;
            pointer-events: none;
        }

        .input-group-text {
            background-color: #f7fafc;
            border: 2px solid #e2e8f0;
            border-right: none;
            color: #667eea;
        }

        .form-control + .input-group-text {
            border-left: none;
        }

        .form-control:focus + .input-group-text {
            border-color: #667eea;
            background-color: white;
        }

        .password-help {
            font-size: 12px;
            color: #718096;
            margin-top: 6px;
        }

        @media (max-width: 480px) {
            .forgot-password-card {
                padding: 40px 25px;
            }

            .form-header h1 {
                font-size: 24px;
            }

            .form-header .icon {
                width: 70px;
                height: 70px;
                font-size: 35px;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="forgot-password-card">
            <!-- Header -->
            <div class="form-header">
                <div class="icon">
                    <i class="fas fa-lock-open"></i>
                </div>
                <h1>Reset Password</h1>
                <p>Enter your email address and we'll send you a link to reset your password</p>
            </div>

            <!-- Messages -->
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo htmlspecialchars($message_status); ?>" role="alert">
                    <i class="fas fa-<?php echo $message_status === 'success' ? 'check-circle' : ($message_status === 'danger' ? 'exclamation-circle' : 'info-circle'); ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- Form -->
            <form id="forgotPasswordForm" method="POST" action="process_forgot.php" novalidate>
                <div class="form-group">
                    <label for="email" class="form-label">Email Address</label>
                    <div class="input-group">
                        <input 
                            type="email" 
                            class="form-control" 
                            id="email" 
                            name="email" 
                            placeholder="Enter your email address"
                            required
                            autocomplete="email"
                        >
                        <span class="input-group-text">
                            <i class="fas fa-envelope"></i>
                        </span>
                    </div>
                    <div class="password-help">
                        We'll send a password reset link to this email
                    </div>
                </div>

                <button type="submit" class="btn-submit" id="submitBtn">
                    <span class="loading-spinner" id="spinner">
                        <i class="fas fa-spinner fa-spin"></i>
                    </span>
                    <span id="btnText">Send Reset Link</span>
                </button>
            </form>

            <!-- Back to Login -->
            <div class="back-to-login">
                <span>Remember your password? </span>
                <a href="auth-form.php">
                    <i class="fas fa-arrow-left"></i> Back to Login
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation and submission handling
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('forgotPasswordForm');
            const emailInput = document.getElementById('email');
            const submitBtn = document.getElementById('submitBtn');
            const spinner = document.getElementById('spinner');
            const btnText = document.getElementById('btnText');

            // Real-time email validation
            emailInput.addEventListener('blur', function() {
                validateEmail(this);
            });

            emailInput.addEventListener('input', function() {
                this.classList.remove('is-invalid');
            });

            // Form submission
            form.addEventListener('submit', function(e) {
                e.preventDefault();

                // Validate
                if (!validateEmail(emailInput)) {
                    return;
                }

                // Show loading state
                submitBtn.disabled = true;
                submitBtn.classList.add('loading');
                spinner.style.display = 'inline-block';
                btnText.textContent = 'Sending...';

                // Submit form
                setTimeout(() => {
                    form.submit();
                }, 300);
            });

            function validateEmail(input) {
                const email = input.value.trim();
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

                if (email === '') {
                    input.classList.add('is-invalid');
                    return false;
                }

                if (!emailRegex.test(email)) {
                    input.classList.add('is-invalid');
                    return false;
                }

                input.classList.remove('is-invalid');
                return true;
            }

            // Prevent multiple submissions
            let isSubmitting = false;
            form.addEventListener('submit', function(e) {
                if (isSubmitting) {
                    e.preventDefault();
                    return;
                }
                isSubmitting = true;
                setTimeout(() => {
                    isSubmitting = false;
                }, 3000);
            });
        });

        // Auto-hide alerts after 5 seconds (optional)
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert:not(.alert-danger)');
            alerts.forEach(alert => {
                if (alert.textContent.includes('sent')) {
                    setTimeout(() => {
                        const bsAlert = new bootstrap.Alert(alert);
                        bsAlert.close();
                    }, 5500);
                }
            });
        });
    </script>
</body>
</html>
