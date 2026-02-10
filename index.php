<?php
session_start();

// Capture any auth success message set by the login handler and clear it
$login_success_msg = '';
if (isset($_SESSION['auth_success'])) {
    $login_success_msg = $_SESSION['auth_success'];
    unset($_SESSION['auth_success']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Foodie Hunt - Restaurant</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="navbar-style.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="cart-popup.css">
    <link rel="stylesheet" href="auth-modal.css">
        <style>
        /* Login success toast */
        .login-success-toast {
            position: fixed;
            top: 20px;
            right: 20px;
            background: rgba(0,0,0,0.8);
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
        .login-success-toast.show {
            opacity: 1;
            transform: translateY(0);
        }

        /* Contact Map Styling */
        .contact-map-container {
            position: relative;
            width: 100%;
            height: 380px;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 12px 32px rgba(228, 7, 84, 0.15);
            border: 2px solid rgba(228, 7, 84, 0.1);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .contact-map-container:hover {
            box-shadow: 0 16px 48px rgba(228, 7, 84, 0.25);
            transform: translateY(-4px);
            border-color: rgba(228, 7, 84, 0.2);
        }

        .contact-map-container iframe {
            width: 100% !important;
            height: 100% !important;
            border: none !important;
            filter: brightness(1.05) contrast(1.1) saturate(1.1);
            transition: filter 0.3s ease;
        }

        .contact-map-container:hover iframe {
            filter: brightness(1.1) contrast(1.15) saturate(1.2);
        }

        @media (max-width: 768px) {
            .contact-map-container {
                height: 300px;
            }
        }

        @media (max-width: 576px) {
            .contact-map-container {
                height: 250px;
                border-radius: 12px;
            }
        }

        /* Search Suggestions Styling */
        #searchSuggestions {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ddd;
            border-top: none;
            border-radius: 0 0 8px 8px;
            max-height: 300px;
            overflow-y: auto;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            z-index: 1000;
        }

        .suggestion-item {
            padding: 12px 16px;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: all 0.2s ease;
            display: block;
            text-decoration: none;
            color: #333;
            font-size: 14px;
            line-height: 1.5;
        }

        .suggestion-item:last-child {
            border-bottom: none;
        }

        .suggestion-item:hover {
            background-color: #f9f9f9;
            color: #e40754;
            font-weight: 500;
            padding-left: 20px;
        }

        .suggestion-item.no-results {
            cursor: not-allowed;
            color: #999;
            text-align: center;
            font-style: italic;
        }

        .suggestion-item.no-results:hover {
            background-color: transparent;
            color: #999;
            padding-left: 16px;
        }
        </style>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="cart-popup.js"></script>
    <script src="auth-modal.js"></script>
</head>
<body>
    <!-- Include Navbar Component -->
    <?php include 'navbar.php'; ?>

    <?php if (!empty($login_success_msg)): ?>
        <div id="loginSuccessToast" class="login-success-toast"><?php echo htmlspecialchars($login_success_msg); ?></div>
        <script>
        (function(){
            const toast = document.getElementById('loginSuccessToast');
            // show
            setTimeout(() => toast.classList.add('show'), 50);
            // hide after 2s (2000ms) and remove from DOM
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            }, 2050);
        })();
        </script>
    <?php endif; ?>

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ✅ Add database connection
$conn = mysqli_connect("localhost", "root", "", "foodie_hunt");
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// ✅ Get hero section data
$sql = "SELECT * FROM hero_section WHERE id = 1";
$result = mysqli_query($conn, $sql);
$hero = mysqli_fetch_assoc($result);

// ✅ Fallback if not found
if (!$hero) {
    $hero = [
        'title' => 'Welcome to Foodie Hunt',
        'subtitle' => 'Delicious food delivered to your door',
        'background_image' => 'uploads/default-hero.jpg'
    ];
}
?>

<!-- Hero Section Start -->
<section id="home" class="hero" style="background-image: url('<?php echo htmlspecialchars($hero['background_image']); ?>'); min-height: 80vh; background-size: cover; background-position: center; margin-bottom: 80px;">
    <div class="hero-content">
        <h1><?php echo htmlspecialchars($hero['title']); ?></h1>
        <p><?php echo htmlspecialchars($hero['subtitle']); ?></p>
        <a href="Order.php" class="btn btn-lg" style="background-color: #e40754; color: white;">Order Now</a>
    </div>
</section>

<!-- Hero Section End -->

<!-- Menu Section -->
<section id="menu" class="menu" style="padding-top: 80px; padding-bottom: 80px;">
    <div class="container">
        <h2>Our Menu</h2>
        <div class="menu-tabs">
            <button class="tab-btn active" data-category="all">All</button>
            <?php
            include 'admin/db_connect.php';
            $sql = "SELECT DISTINCT category FROM menu_items ORDER BY category";
            $result = $conn->query($sql);
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $display_text = ucwords(str_replace('_', ' ', $row['category']));
                    echo '<button class="tab-btn" data-category="' . $row['category'] . '">' . $display_text . '</button>';
                }
            }
            ?>
        </div>

        <div class="menu-grid">
            <?php
            include 'admin/db_connect.php';
            $sql = "SELECT * FROM menu_items";
            $result = $conn->query($sql);
            $count = 0;
            $highlight_item = isset($_GET['highlight']) ? intval($_GET['highlight']) : null;

            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $hideClass = $count >= 8 ? 'menu-item-hidden' : '';
                    $highlightClass = ($highlight_item && $highlight_item === $row['id']) ? 'menu-item-highlighted' : '';
                    echo '<div class="menu-item ' . $hideClass . ' ' . $highlightClass . '" data-item-id="' . $row['id'] . '" data-category="' . $row['category'] . '" style="border: 1px solid #ddd; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1); transition: all 0.3s ease;">';
                    echo '<img src="uploads/' . $row['image'] . '" alt="' . $row['name'] . '" style="width: 100%; height: 250px; object-fit: cover;">';
                    echo '<h3>' . $row['name'] . '</h3>';
                    echo '<p>' . $row['description'] . '</p>';
                    echo '<div class="price-order-container" style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; gap:8px;">';
                    echo '<span class="price">₹' . number_format($row['price'], 2) . '</span>';
                    // Add to Cart button (AJAX with popup)
                    echo '<button class="order-btn cart-add-btn" onclick="addToCartAJAX(' . $row['id'] . ', \'' . addslashes($row['name']) . '\', ' . $row['price'] . ', \'' . $row['image'] . '\'); return false;" style="background-color: transparent; color: #e40754; padding: 8px 12px; border-radius: 5px; border:1px solid #e40754; display: inline-flex; align-items: center; gap: 6px; cursor: pointer;"><i class="fas fa-shopping-cart"></i> Cart</button>';
                    // Order Now button (adds item and opens checkout)
                    echo '<a href="checkout.php?add=' . $row['id'] . '" class="order-now-btn" style="background-color: #e40754; color: white; padding: 8px 12px; border-radius: 5px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;"><i class="fas fa-bolt"></i> Order Now</a>';
                    echo '</div>';
                    echo '</div>';
                    $count++;
                }
            }
            ?>
        </div>
        <?php if ($count > 8): ?>
        <div class="text-center mt-4">
            <button id="viewMoreBtn" class="btn" style="background-color: #e40754; color: white;" onclick="toggleMenuItems()">View More</button>
        </div>
        <?php endif; ?>
        <script>
        function toggleMenuItems() {
            const hiddenItems = document.querySelectorAll('.menu-item-hidden');
            const viewMoreBtn = document.getElementById('viewMoreBtn');
            
            hiddenItems.forEach(item => {
                if (item.style.display === 'none' || !item.style.display) {
                    item.style.display = 'block';
                    viewMoreBtn.textContent = 'Show Less';
                } else {
                    item.style.display = 'none';
                    viewMoreBtn.textContent = 'View More';
                }
            });
        }

        // Initially hide items
        document.addEventListener('DOMContentLoaded', function() {
            const hiddenItems = document.querySelectorAll('.menu-item-hidden');
            hiddenItems.forEach(item => {
                item.style.display = 'none';
            });

            // Handle highlighted item from checkout page
            const urlParams = new URLSearchParams(window.location.search);
            const highlightId = urlParams.get('highlight');
            
            if (highlightId) {
                const highlightedItem = document.querySelector(`[data-item-id="${highlightId}"]`);
                if (highlightedItem) {
                    // Show hidden items if the highlighted item is hidden
                    if (highlightedItem.classList.contains('menu-item-hidden')) {
                        highlightedItem.style.display = 'block';
                    }
                    
                    // Scroll to the item with a slight delay to ensure layout is ready
                    setTimeout(() => {
                        highlightedItem.scrollIntoView({ 
                            behavior: 'smooth', 
                            block: 'center' 
                        });
                        
                        // Add visual feedback
                        highlightedItem.style.outline = 'none';
                    }, 100);
                }
            }
        });
        </script>
</section>

     <!-- Menu Section End-->

<!-- Gallery Section -->
<section class="gallery" id="gallery" style="padding-top: 80px; padding-bottom: 80px; background-color:rgb(255, 255, 255);">
    <div class="container">
        <h2>Our Gallery</h2>
        <div class="row row-cols-1 row-cols-md-3 row-cols-lg-4 g-4">
            <?php
include 'admin/db_connect.php';

$sql = "SELECT * FROM gallery_images ORDER BY id DESC"; 
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $altText = isset($row['title']) ? htmlspecialchars($row['title']) : 'Gallery Image';
        echo '<div class="gallery-item" style="border: 1px solid #ddd; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">';
        echo '<img src="uploads/gallery/' . htmlspecialchars($row['image_path']) . '" alt="' . $altText . '" style="width: 100%; height: 250px; object-fit: cover;">';
        echo '</div>';
    }
}
?>

        </div>
</section>



    <!-- About Section -->
    <section id="about" class="about-section" style="padding: 80px 0; background-color: #f9f9f9;">
        <div class="container">
            <h2 class="text-center mb-5">About Us</h2>
            <div class="row">
                <div class="col-lg-6 mb-4">
                    <div class="about-content">
                        <h3 style="color: #e40754; margin-bottom: 20px;">Welcome to Foodie Hunt</h3>
                        <p style="font-size: 16px; line-height: 1.8; margin-bottom: 20px;">
                            At Foodie Hunt, we believe in creating memorable dining experiences that tantalize your taste buds and warm your soul. Our passion for food drives us to craft dishes that combine traditional flavors with modern culinary innovation.
                        </p>
                        <div class="about-features">
                            <div class="feature-item" style="margin-bottom: 15px;">
                                <i class="fas fa-check-circle" style="color: #e40754; margin-right: 10px;"></i>
                                <span>Fresh, locally-sourced ingredients</span>
                            </div>
                            <div class="feature-item" style="margin-bottom: 15px;">
                                <i class="fas fa-check-circle" style="color: #e40754; margin-right: 10px;"></i>
                                <span>Expert chefs with international experience</span>
                            </div>
                            <div class="feature-item" style="margin-bottom: 15px;">
                                <i class="fas fa-check-circle" style="color: #e40754; margin-right: 10px;"></i>
                                <span>Cozy and welcoming atmosphere</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="about-images">
                        <div class="row g-3">
                            <div class="col-6">
                                <img src="uploads/about/clem-onojeghuo-zlABb6Gke24-unsplash.jpg" alt="Chef Cooking" class="img-fluid rounded shadow" style="height: 200px; width: 100%; object-fit: cover;">
                            </div>
                            <div class="col-6">
                                <img src="uploads/about/cory-bjork--V0YGn1pjzE-unsplash.jpg" alt="Restaurant Interior" class="img-fluid rounded shadow" style="height: 200px; width: 100%; object-fit: cover;">
                            </div>
                            <div class="col-6">
                                <img src="uploads/about/daan-evers-tKN1WXrzQ3s-unsplash.jpg" alt="Food Preparation" class="img-fluid rounded shadow" style="height: 200px; width: 100%; object-fit: cover;">
                            </div>
                            <div class="col-6">
                                <img src="uploads/about/prithiviraj-a-vDlt9BQND-o-unsplash.jpg" alt="Dining Experience" class="img-fluid rounded shadow" style="height: 200px; width: 100%; object-fit: cover;">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="contact" style="padding-top: 80px; padding-bottom: 80px;">
        <div class="container">
            <h2 class="text-center mb-5">Get in Touch</h2>
            <?php if(isset($_SESSION['contact_message'])): ?>
                <div class="alert alert-<?php echo $_SESSION['contact_status']; ?> alert-dismissible fade show" role="alert">
                    <?php 
                        echo $_SESSION['contact_message'];
                        unset($_SESSION['contact_message']);
                        unset($_SESSION['contact_status']);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <div class="row">
                <div class="col-md-6 mb-4">
                    <div class="contact-info">
                        <h3 class="text-center mb-4" style="color: #e40754;">Contact Us</h3>
                        <div class="info-item mb-3">
                            <p style="font-size: 18px; font-weight: bold; font-family: 'Arial', sans-serif;">
                                <i class="fas fa-phone" style="color: #e40754;"></i> 
                                Call us at: +91 8597565181
                            </p>
                            <p style="font-size: 18px; font-weight: bold; font-family: 'Arial', sans-serif;">
                                <i class="fas fa-map-marker-alt" style="color: #e40754;"></i> 
                                Visit us at: 85 Restaurant Street, Foodie City, Kolkata 700154
                            </p>
                        </div>
                        <div class="contact-map-container">
                            <iframe 
                                src="https://www.google.com/maps/embed?pb=!1m14!1m12!1m3!1d8762.52478106557!2d88.36548734944414!3d22.572076910697586!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!5e0!3m2!1sen!2sin!4v1746820387986!5m2!1sen!2sin" 
                                width="100%" 
                                height="100%" 
                                frameborder="0"
                                style="border: 0;"
                                allowfullscreen="" 
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                                title="Foodie Hunt Restaurant Location">
                            </iframe>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="contact-form">
                        <form class="p-4 rounded bg-light shadow-sm" action="process_contact.php" method="POST">
                            <div class="mb-3">
                                <label for="name" class="form-label">Name</label>
                                <input type="text" class="form-control" id="name" name="name" placeholder="Your Name" required>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email" placeholder="Your Email" required>
                            </div>
                            <div class="mb-3">
                                <label for="subject" class="form-label">Subject</label>
                                <input type="text" class="form-control" id="subject" name="subject" placeholder="Subject" required>
                            </div>
                            <div class="mb-3">
                                <label for="message" class="form-label">Message</label>
                                <textarea class="form-control" id="message" name="message" rows="4" placeholder="Your Message" required></textarea>
                            </div>
                            <button type="submit" class="btn w-100 py-2" style="background-color: #e40754; color: white;">Send Message</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- Contact Section End -->

    <!-- Footer Component -->
    <?php include 'footer.php'; ?>

    <!-- Fast Scroll & Reload Buttons -->
    <button id="scrollToTop" style="position: fixed; bottom: 40px; right: 40px; display: none; z-index: 9999; background: #e40754; color: #fff; border: none; border-radius: 50%; width: 50px; height: 50px; font-size: 24px; box-shadow: 0 2px 8px rgba(0,0,0,0.2); cursor: pointer;">
        ↑
    </button>
    <button id="reloadPage" style="position: fixed; bottom: 100px; right: 40px; z-index: 9999; background: #222; color: #fff; border: none; border-radius: 50%; width: 50px; height: 50px; font-size: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.2); cursor: pointer;">
        ⟳
    </button>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="navbar.js"></script>

    <!-- Page Functionality Script -->
    <script>
        // ==================== HAMBURGER MENU ==================== //
        const hamburgerBtn = document.getElementById('hamburgerBtn');
        const navbarCenter = document.querySelector('.navbar-center');

        hamburgerBtn.addEventListener('click', () => {
            hamburgerBtn.classList.toggle('active');
            navbarCenter.classList.toggle('mobile-open');
        });

        // Close menu when clicking on a link
        document.querySelectorAll('.navbar-center .nav-link').forEach(link => {
            link.addEventListener('click', () => {
                hamburgerBtn.classList.remove('active');
                navbarCenter.classList.remove('mobile-open');
            });
        });

        // Active nav handling is provided by navbar.js (scrollspy + underline)

        // ==================== PROFILE DROPDOWN ==================== //
        const profileBtn = document.getElementById('profileBtn');
        const profileDropdown = document.getElementById('profileDropdown');

        if (profileBtn) {
            profileBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                profileDropdown.classList.toggle('active');
            });

            document.addEventListener('click', () => {
                profileDropdown.classList.remove('active');
            });

            profileDropdown.addEventListener('click', (e) => {
                e.stopPropagation();
            });
        }

        // ==================== SEARCH FUNCTIONALITY ==================== //
        const searchInput = document.getElementById('menuSearch');
        const searchSuggestions = document.getElementById('searchSuggestions');
        let currentHighlightIndex = -1;

        if (searchInput) {
            searchInput.addEventListener('input', (e) => {
                const query = e.target.value.toLowerCase().trim();
                currentHighlightIndex = -1;

                if (query.length === 0) {
                    searchSuggestions.style.display = 'none';
                    return;
                }

                // Fetch menu items from the page
                const menuItems = document.querySelectorAll('.menu-item h3');
                const suggestions = [];
                const suggestionIds = [];

                menuItems.forEach(item => {
                    const name = item.textContent.trim();
                    const itemId = item.closest('.menu-item')?.getAttribute('data-item-id');
                    if (name.toLowerCase().includes(query) && !suggestions.includes(name)) {
                        suggestions.push(name);
                        suggestionIds.push(itemId);
                    }
                });

                if (suggestions.length > 0) {
                    searchSuggestions.innerHTML = suggestions.map((suggestion, index) => `
                        <div class="suggestion-item" data-index="${index}" data-item-id="${suggestionIds[index]}" onclick="filterBySearch('${suggestion.replace(/'/g, "\\'")}')"><strong>${suggestion}</strong></div>
                    `).join('');
                    searchSuggestions.style.display = 'block';
                    
                    // Add click + keyboard event listeners to suggestion items
                    document.querySelectorAll('.suggestion-item').forEach(item => {
                        item.addEventListener('click', () => {
                            filterBySearch(item.textContent.trim());
                        });
                        item.addEventListener('mouseenter', () => {
                            item.style.fontWeight = '500';
                        });
                        item.addEventListener('mouseleave', () => {
                            item.style.fontWeight = 'normal';
                        });
                    });
                } else {
                    searchSuggestions.innerHTML = '<div class="suggestion-item no-results">No results found</div>';
                    searchSuggestions.style.display = 'block';
                }
            });

            // Keyboard navigation for suggestions
            searchInput.addEventListener('keydown', (e) => {
                const items = document.querySelectorAll('.suggestion-item:not(.no-results)');
                if (items.length === 0) return;

                switch(e.key) {
                    case 'ArrowDown':
                        e.preventDefault();
                        currentHighlightIndex = Math.min(currentHighlightIndex + 1, items.length - 1);
                        updateHighlight(items);
                        break;
                    case 'ArrowUp':
                        e.preventDefault();
                        currentHighlightIndex = Math.max(currentHighlightIndex - 1, -1);
                        updateHighlight(items);
                        break;
                    case 'Enter':
                        e.preventDefault();
                        if (currentHighlightIndex >= 0) {
                            items[currentHighlightIndex].click();
                        }
                        break;
                    case 'Escape':
                        searchSuggestions.style.display = 'none';
                        currentHighlightIndex = -1;
                        break;
                }
            });

            document.addEventListener('click', (e) => {
                if (!e.target.closest('.search-wrapper')) {
                    searchSuggestions.style.display = 'none';
                    currentHighlightIndex = -1;
                }
            });
        }

        function updateHighlight(items) {
            items.forEach((item, index) => {
                if (index === currentHighlightIndex) {
                    item.style.backgroundColor = '#f0f0f0';
                    item.style.color = '#e40754';
                    item.scrollIntoView({ block: 'nearest' });
                } else {
                    item.style.backgroundColor = '';
                    item.style.color = '#333';
                }
            });
        }

        function filterBySearch(itemName) {
            const menuItems = document.querySelectorAll('.menu-item');
            let found = false;

            menuItems.forEach(item => {
                const itemTitle = item.querySelector('h3')?.textContent.trim();
                if (itemTitle.toLowerCase() === itemName.toLowerCase()) {
                    item.style.display = 'block';
                    item.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    found = true;
                    // Slight highlight effect
                    item.style.boxShadow = '0 0 0 3px rgba(228, 7, 84, 0.2)';
                    setTimeout(() => { item.style.boxShadow = '0 2px 4px rgba(0,0,0,0.1)'; }, 600);
                } else {
                    item.style.display = 'none';
                }
            });

            // Clear search
            document.getElementById('menuSearch').value = itemName;
            document.getElementById('searchSuggestions').style.display = 'none';
            currentHighlightIndex = -1;
        }
        // Cart badge is handled by navbar.js

        // ==================== SMOOTH SCROLL & PAGE NAVIGATION ==================== //
        document.querySelectorAll('.nav-link[href^="#"]').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const targetId = link.getAttribute('href');
                const targetSection = document.querySelector(targetId);

                if (targetSection) {
                    // Close mobile menu
                    hamburgerBtn.classList.remove('active');
                    navbarCenter.classList.remove('mobile-open');

                    // Scroll to section
                    targetSection.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });

                    // Update active link
                    document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
                    link.classList.add('active');
                    // underline effect removed
                }
            });
        });
    </script>

    <!-- Fast Scroll & Reload Buttons -->
    <script>
        // Fast Scroll to Top Button functionality
        const scrollToTopBtn = document.getElementById('scrollToTop');
        window.addEventListener('scroll', () => {
            if (window.pageYOffset > 300) {
                scrollToTopBtn.style.display = 'block';
            } else {
                scrollToTopBtn.style.display = 'none';
            }
        });
        scrollToTopBtn.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'auto' });
        });

        // Fast Reload Button functionality
        const reloadBtn = document.getElementById('reloadPage');
        reloadBtn.addEventListener('click', () => {
            window.location.reload(true);
        });

        // Menu tab filtering
        document.addEventListener('DOMContentLoaded', function() {
            const tabButtons = document.querySelectorAll('.tab-btn');
            const menuItems = document.querySelectorAll('.menu-item');

            tabButtons.forEach(button => {
                button.addEventListener('click', () => {
                    tabButtons.forEach(btn => btn.classList.remove('active'));
                    button.classList.add('active');

                    const category = button.getAttribute('data-category');

                    menuItems.forEach(item => {
                        if (category === 'all' || item.getAttribute('data-category') === category) {
                            item.style.display = 'block';
                        } else {
                            item.style.display = 'none';
                        }
                    });
                });
            });
        });
    </script>

    <!-- Auth Modal Overlay -->
    <div id="authModalOverlay" class="auth-modal-overlay" onclick="if(event.target === this) closeAuthModal()"></div>

    <!-- Login modal removed per request -->

    <!-- Register Modal -->
    <div id="registerModal" class="auth-modal" style="display: none;">
        <button class="modal-close" onclick="closeAuthModal()"><i class="fas fa-times"></i></button>
        <button class="modal-toggle" onclick="switchToLogin()">Already have account? Login</button>
        
        <div class="modal-content modal-content-register">
            <div class="modal-header-auth">
                <h2><i class="fas fa-user-plus"></i> Register</h2>
            </div>
            
            <form id="registerForm" method="POST" action="register_modal_process.php" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="register_name">Full Name</label>
                    <input type="text" id="register_name" name="fullname" required class="form-input">
                </div>
                
                <div class="form-group">
                    <label for="register_email">Email Address</label>
                    <input type="email" id="register_email" name="email" required class="form-input">
                </div>
                
                <div class="form-group">
                    <label for="register_password">Password</label>
                    <input type="password" id="register_password" name="password" required class="form-input">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required class="form-input">
                </div>
                
                <div class="form-group">
                    <label for="profile_photo">Profile Photo</label>
                    <div class="photo-upload-area">
                        <input type="file" id="profile_photo" name="profile_photo" accept="image/*" class="form-input-file">
                        <div class="photo-preview-area">
                            <img id="photoPreview" src="" alt="Preview" style="display: none;">
                            <div class="upload-placeholder" id="uploadPlaceholder">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Click to upload profile photo</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="form-group form-check">
                    <input type="checkbox" id="terms" name="terms" required class="form-check-input">
                    <label class="form-check-label" for="terms">I agree to the Terms & Conditions</label>
                </div>
                
                <button type="submit" class="btn-modal-primary">Register</button>
            </form>
        </div>
    </div>

    <!-- Success Popup -->
    <div id="successPopup" class="success-popup" style="display: none;">
        <div class="success-popup-content">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h3 id="successTitle">Success!</h3>
            <p id="successMessage">Operation completed successfully</p>
            <button onclick="closeSuccessPopup()" class="btn-modal-primary">Continue</button>
        </div>
    </div>

</body>
</html>