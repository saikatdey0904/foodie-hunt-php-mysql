<!DOCTYPE html>
<?php
// Include session initialization and validation
include 'session_init.php';

// Validate admin session - redirects to login if invalid
checkAdminSession();

// Add database connection and fetch hero data
if (!isset($conn)) {
    $conn = mysqli_connect("localhost", "root", "", "foodie_hunt");
}

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Initialize $hero with default values in case no data exists
$hero = [
    'title' => '',
    'subtitle' => '',
    'background_image' => '',
    'cta_text' => '',
    'cta_link' => ''
];

// Fetch hero data
$sql = "SELECT * FROM hero_section WHERE id = 1";
$result = mysqli_query($conn, $sql);

if ($result && mysqli_num_rows($result) > 0) {
    $hero = mysqli_fetch_assoc($result);
}
?>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hero Section Editor - Foodie Hunt Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/admin-ui.css">
</head>
<body>
    <div class="admin-container">
        <nav class="admin-sidebar">
            <div class="admin-logo">
                <img src="../uploads/IMG_20250425_112659.png-removebg-preview.png" alt="Foodie Hunt Logo" style="width: 150px; height: auto; margin-bottom: 10px;">
                <h2>Foodie Hunt Admin</h2>
            </div>
            <ul class="admin-menu">
                <li><a href="dashboard.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'class="active"' : ''; ?>><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="all_orders.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'all_orders.php') ? 'class="active"' : ''; ?>><i class="fas fa-shopping-bag"></i> All Orders</a></li>
                <li><a href="riders.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'riders.php') ? 'class="active"' : ''; ?>><i class="fas fa-motorcycle"></i> Our Riders</a></li>
                <li><a href="hero-editor.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'hero-editor.php') ? 'class="active"' : ''; ?>><i class="fas fa-image"></i> Hero Editor</a></li>
                <li><a href="menu-editor.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'menu-editor.php') ? 'class="active"' : ''; ?>><i class="fas fa-utensils"></i> Menu Editor</a></li>
                <li><a href="gallery-editor.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'gallery-editor.php') ? 'class="active"' : ''; ?>><i class="fas fa-images"></i> Gallery Editor</a></li>
                
            </ul>
        </nav>

        <main class="admin-content">
            <?php $page_title = 'Hero Section Editor'; include 'admin-navbar.php'; ?>

            <div class="editor-form">
                <form action="process-hero-editor.php" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="hero-title">Hero Title</label>
                        <input type="text" id="hero-title" name="hero-title" value="<?php echo htmlspecialchars($hero['title']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="hero-subtitle">Hero Subtitle</label>
                        <input type="text" id="hero-subtitle" name="hero-subtitle" value="<?php echo htmlspecialchars($hero['subtitle']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="hero-image">Hero Background Image</label>
                        <?php if($hero['background_image']): ?>
                            <div class="image-preview">
                                <img src="../<?php echo $hero['background_image']; ?>" alt="Current hero image" class="hero-preview-image">
                            </div>
                        <?php endif; ?>
                        <input type="file" id="hero-image" name="hero-image" accept="image/*">
                        </div>
                    <button type="submit" class="btn-submit">Update Hero Section</button>
                </form>
            </div>
        </main>
    </div>
    <style>
        .small-toast {
            position: fixed;
            right: 20px;
            bottom: 20px;
            background: #2c3e50;
            color: #fff;
            padding: 10px 14px;
            border-radius: 8px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.15);
            z-index: 99999;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            opacity: 0;
            transform: translateY(8px);
            transition: opacity 220ms ease, transform 220ms ease;
        }
        .small-toast.show { opacity: 1; transform: translateY(0); }
        .small-toast.success { background: linear-gradient(90deg,#28a745,#1e7a2b); }
        .small-toast.error { background: linear-gradient(90deg,#dc3545,#b21f2d); }
        .small-toast .toast-icon { font-size: 16px; }
    </style>

    <script>
        function showSmallToast(message, duration = 3000, type = 'success') {
            try {
                const toast = document.createElement('div');
                toast.className = 'small-toast ' + (type === 'success' ? 'success' : 'error');
                toast.innerHTML = `<span class="toast-icon">${type === 'success' ? '\u2713' : '\u26A0'}</span><span class="toast-message"></span>`;
                toast.querySelector('.toast-message').textContent = message;
                document.body.appendChild(toast);
                // force reflow
                void toast.offsetWidth;
                toast.classList.add('show');
                setTimeout(() => {
                    toast.classList.remove('show');
                    setTimeout(() => toast.remove(), 300);
                }, duration);
            } catch (e) { console.error(e); }
        }
    </script>
</body>
</html>

<?php
// Show session message as small toast if set
if (session_status() !== PHP_SESSION_ACTIVE) {
    @session_start();
}
if (!empty($_SESSION['message'])) {
    $msg = addslashes($_SESSION['message']);
    $type = !empty($_SESSION['message_type']) ? $_SESSION['message_type'] : 'success';
    // clear message
    unset($_SESSION['message'], $_SESSION['message_type']);
    echo "<script>document.addEventListener('DOMContentLoaded',function(){ if(typeof showSmallToast === 'function'){ showSmallToast('{$msg}', 3000, '{$type}'); } });</script>";
}
?>
