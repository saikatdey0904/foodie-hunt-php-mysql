<?php
/**
 * Footer Component - Reusable across all pages
 * Features: Responsive layout, logo fallback, premium styling, smooth animations
 */

// Check if logo file exists, use fallback if not
// Try multiple logo file paths
$logo_paths = [
  'uploads/IMG_20250425_112659.png-removebg-preview.png',
  'uploads/logo.png',
  'uploads/logo-removebg-preview.png'
];

$logo_path = null;
foreach ($logo_paths as $path) {
  if (file_exists($path)) {
    $logo_path = $path;
    break;
  }
}
$logo_exists = !is_null($logo_path);
?>
<link rel="stylesheet" href="footer.css">
<footer class="site-footer">
  <!-- Main Footer Content -->
  <div class="container-fluid">
    <div class="container py-5">
      <div class="row gy-5 gx-4">
        
        <!-- Brand Section -->
        <div class="col-lg-4 col-md-6">
          <a href="index.php" class="footer-brand-link">
            <div class="footer-brand d-flex align-items-start gap-3 mb-3">
              <?php if ($logo_exists): ?>
                <img src="<?php echo htmlspecialchars($logo_path); ?>" alt="Foodie_Hunt Logo" class="footer-logo" loading="lazy">
              <?php else: ?>
                <div class="footer-logo-fallback">
                  <i class="fas fa-utensils"></i>
                </div>
              <?php endif; ?>
              <div class="footer-brand-text">
                <h6 class="brand-name mb-1">Foodie Hunt</h6>
                <p class="brand-tagline mb-0">Fast · Fresh · Delivered</p>
              </div>
            </div>
          </a>
          <p class="footer-description text-muted small lh-lg">
            Delivering delicious meals from your favourite restaurants straight to your door — quickly, reliably, and at your convenience.
          </p>
          <!-- Social Icons -->
          <div class="social-icons mt-4">
            <a href="#" class="social-link" aria-label="Facebook" title="Follow on Facebook">
              <i class="fab fa-facebook-f"></i>
            </a>
            <a href="#" class="social-link" aria-label="Instagram" title="Follow on Instagram">
              <i class="fab fa-instagram"></i>
            </a>
            <a href="#" class="social-link" aria-label="Twitter" title="Follow on Twitter">
              <i class="fab fa-twitter"></i>
            </a>
          </div>
        </div>

        <!-- Navigation Links -->
        <div class="col-lg-2 col-md-6">
          <h6 class="footer-section-title mb-4">Quick Links</h6>
          <ul class="list-unstyled footer-nav-links">
            <li><a href="index.php" class="footer-link"><span>Home</span></a></li>
            <li><a href="my_orders.php" class="footer-link"><span>My Orders</span></a></li>
            <li><a href="profile.php" class="footer-link"><span>Profile</span></a></li>
            <li><a href="checkout.php" class="footer-link"><span>Checkout</span></a></li>
            <li><a href="#contact" class="footer-link"><span>Contact</span></a></li>
          </ul>
        </div>

        <!-- Contact Information -->
        <div class="col-lg-3 col-md-6">
          <h6 class="footer-section-title mb-4">Get In Touch</h6>
          <ul class="list-unstyled footer-contact-list">
            <li class="footer-contact-item mb-3">
              <i class="fas fa-phone-alt footer-contact-icon"></i>
              <div class="footer-contact-text">
                <small class="text-muted d-block">Phone</small>
                <a href="tel:+911234567890" class="footer-link">+91 12345 67890</a>
              </div>
            </li>
            <li class="footer-contact-item mb-3">
              <i class="fas fa-envelope footer-contact-icon"></i>
              <div class="footer-contact-text">
                <small class="text-muted d-block">Email</small>
                <a href="mailto:hello@foodie_hunt.com" class="footer-link">hello@foodie_hunt.com</a>
              </div>
            </li>
            <li class="footer-contact-item">
              <i class="fas fa-map-marker-alt footer-contact-icon"></i>
              <div class="footer-contact-text">
                <small class="text-muted d-block">Address</small>
                <span class="text-secondary-footer">12/A Food Lane<br>Kolkata, India</span>
              </div>
            </li>
          </ul>
        </div>

        <!-- Map Section -->
        <div class="col-lg-3 col-md-6">
          <h6 class="footer-section-title mb-4">Our Location</h6>
          <div class="footer-map-wrapper">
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
    </div>
  </div>

  <!-- Footer Divider -->
  <div class="footer-divider"></div>

  <!-- Footer Bottom Bar -->
  <div class="footer-bottom">
    <div class="container">
      <div class="row align-items-center py-4">
        <div class="col-md-6">
          <p class="footer-copyright small text-muted mb-2 mb-md-0">
            &copy; <span id="year"><?php echo date('Y'); ?></span> Foodie Hunt. All rights reserved.
          </p>
        </div>
        <div class="col-md-6 text-md-end">
          <ul class="list-unstyled d-flex gap-3 justify-content-md-end mb-0 footer-legal-links">
            <li><a href="#" class="footer-link small">Privacy Policy</a></li>
            <li><a href="#" class="footer-link small">Terms of Service</a></li>
            <li><a href="#" class="footer-link small">Cookies</a></li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</footer>

