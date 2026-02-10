<?php
// Reusable admin header/navbar include
// Expects optional $page_title string set by caller
?>
<header class="admin-header admin-navbar">
    <div class="nav-left">
        <?php
        $profile_src = isset($_SESSION['admin_profile']) && $_SESSION['admin_profile'] ? htmlspecialchars($_SESSION['admin_profile']) : '';
        if (!$profile_src) {
            $profile_src = 'assets/img/admin-default-avatar.svg';
        }
        ?>
        <img src="<?php echo $profile_src; ?>" alt="Admin" class="profile-image profile-left" id="admin-profile-image">
        <div class="admin-username"><?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?></div>
    </div>

    <div class="nav-center">
        <h1><?php echo htmlspecialchars($page_title ?? ''); ?></h1>
    </div>

    <div class="nav-right">
        <div id="admin-time" class="admin-time">--</div>
        <div id="admin-weather" class="admin-weather">Weather: --</div>
        <a href="../index.php" class="back-home-btn"><i class="fas fa-home"></i></a>
        <a href="logout.php" class="logout-btn" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
    </div>
</header>

<script src="assets/js/admin-navbar.js"></script>
