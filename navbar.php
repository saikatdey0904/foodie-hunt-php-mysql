<?php
// navbar.php - Navbar Component
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Show navbar only on allowed pages
$allowed_pages = ['index.php', 'checkout.php', 'profile.php', 'proceed_order.php'];
$current_page = basename($_SERVER['SCRIPT_NAME']);
if (!in_array($current_page, $allowed_pages)) {
    return; // included but do not render navbar on other pages
}
?>

<!-- Header Section -->
<?php
// Allow pages to set an extra class before including this file, e.g. $navbar_extra_class = 'black-bg';
$extraClass = isset($navbar_extra_class) ? ' ' . htmlspecialchars($navbar_extra_class) : '';
?>
<header class="main-header<?php echo $extraClass; ?>">
    <nav class="navbar-wrapper">
        <!-- Left Section: Logo -->
        <div class="navbar-left">
            <div class="navbar-logo">
                <a href="index.php" class="logo-link">
                    <img src="uploads/IMG_20250425_112659.png-removebg-preview.png" 
                    alt="Foodie Hunt Logo" class="logo-img">
                </a>
            </div>
        </div>

        <!-- Middle Section: Navigation Tabs -->
        <div class="navbar-center">
            <ul class="nav-menu">
                <li><a href="#home" class="nav-link" data-page="home">Home</a></li>
                <li><a href="#menu" class="nav-link" data-page="menu">Menu</a></li>
                <li><a href="#gallery" class="nav-link" data-page="gallery">Gallery</a></li>
                <li><a href="#about" class="nav-link" data-page="about">About Us</a></li>
                <li><a href="#contact" class="nav-link" data-page="contact">Contact</a></li>
                <li><a href="profile.php" class="nav-link" data-page="dashboard">Dashboard</a></li>
            </ul>
        </div>

        <!-- Right Section: Search, Cart, Profile -->
        <div class="navbar-right">
            <!-- Search Bar -->
            <div class="search-wrapper">
                <input 
                    type="text" 
                    id="menuSearch" 
                    class="search-input" 
                    placeholder="Search menu..."
                    autocomplete="off">
                <i class="fas fa-search search-icon"></i>
                <div id="searchSuggestions" class="search-suggestions" style="display: none;"></div>
            </div>

            <!-- Cart Button -->
            <a href="<?php echo isset($_SESSION['user_id']) ? 'checkout.php' : 'auth-form.php'; ?>" class="navbar-icon-btn cart-btn" title="Shopping Cart">
                <i class="fas fa-shopping-cart"></i>
                <span class="cart-badge" id="cartBadge">0</span>
            </a>

            <!-- Profile Section -->
            <div class="profile-section">
                <?php if(isset($_SESSION['user_id'])): ?>
                    <!-- Logged In User -->
                    <div class="profile-menu">
                        <button class="profile-btn" id="profileBtn">
                            <?php 
                                // Fetch user profile image and name
                                include 'admin/db_connect.php';
                                $user_id = $_SESSION['user_id'];
                                $user_query = "SELECT profile_image, name FROM users WHERE id = $user_id";
                                $user_result = $conn->query($user_query);
                                if ($user_result && $user_result->num_rows > 0) {
                                    $user = $user_result->fetch_assoc();
                                    $profile_img = !empty($user['profile_image']) ? 'uploads/admin_profiles/' . $user['profile_image'] : 'uploads/default-avatar.png';
                                    echo '<img src="' . htmlspecialchars($profile_img) . '" alt="Profile" class="profile-pic" title="' . htmlspecialchars($user['name']) . '">';
                                } else {
                                    echo '<i class="fas fa-user-circle"></i>';
                                }
                            ?>
                        </button>
                        <div class="profile-dropdown" id="profileDropdown">
                            <a href="profile.php" class="dropdown-item">
                                <i class="fas fa-user"></i> My Profile
                            </a>
                            <a href="my_orders.php" class="dropdown-item">
                                <i class="fas fa-history"></i> Orders History
                            </a>
                            <hr class="dropdown-divider">
                            <a href="logout.php" class="dropdown-item logout-item">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Not Logged In -->
                    <div class="auth-buttons">
                        <a href="admin/dashboard.php" class="navbar-btn dashboard-nav-btn" title="Admin Dashboard">
                            <i class="fas fa-th-large"></i> Dashboard
                        </a>
                        <a href="auth-form.php" class="navbar-btn login-nav-btn">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Mobile Hamburger Menu -->
        <button class="hamburger" id="hamburgerBtn">
            <span></span>
            <span></span>
            <span></span>
        </button>
    </nav>
</header>
<?php 
// Load auth modal script if on index page
if (strpos($_SERVER['REQUEST_URI'], 'index.php') !== false || $_SERVER['REQUEST_URI'] === '/VS CODE AI/Foodie_Hunt/' || $_SERVER['SCRIPT_NAME'] === '/Foodie_Hunt/index.php') {
    echo '<script src="auth-modal.js"></script>';
}
?>