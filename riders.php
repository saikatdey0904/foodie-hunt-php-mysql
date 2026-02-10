<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

include 'db_connect.php';

// Ensure riders table exists
$checkTableSql = "SHOW TABLES LIKE 'riders'";
$tableResult = $conn->query($checkTableSql);
if (!$tableResult || $tableResult->num_rows === 0) {
    // Create riders table if it doesn't exist
    $createTableSql = "CREATE TABLE IF NOT EXISTS riders (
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
    
    $conn->query($createTableSql);
}

// Initialize variables to prevent undefined variable warnings
$message = '';
$message_type = '';
$total_riders = 0;
$active_riders = 0;
$total_deliveries = 0;
$riders_result = null;

// Fetch total riders
$sql_total = "SELECT COUNT(*) as count FROM riders";
$result = $conn->query($sql_total);
if ($result) {
    $row = $result->fetch_assoc();
    $total_riders = $row['count'] ?? 0;
}

// Fetch active riders
$sql_active = "SELECT COUNT(*) as count FROM riders WHERE status = 'active'";
$result = $conn->query($sql_active);
if ($result) {
    $row = $result->fetch_assoc();
    $active_riders = $row['count'] ?? 0;
}

// Fetch total deliveries
$sql_deliveries = "SELECT COALESCE(SUM(total_deliveries), 0) as total FROM riders";
$result = $conn->query($sql_deliveries);
if ($result) {
    $row = $result->fetch_assoc();
    $total_deliveries = $row['total'] ?? 0;
}

// Fetch all riders
$sql_riders = "SELECT * FROM riders ORDER BY created_at DESC";
$riders_result = $conn->query($sql_riders);

// Handle success/error messages from URL
if (isset($_GET['msg'])) {
    switch ($_GET['msg']) {
        case 'added':
            $message = 'Rider added successfully!';
            $message_type = 'success';
            break;
        case 'updated':
            $message = 'Rider updated successfully!';
            $message_type = 'success';
            break;
        case 'deleted':
            $message = 'Rider deleted successfully!';
            $message_type = 'success';
            break;
        default:
            $message = '';
            break;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Rider List - Foodie Hunt Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/admin-ui.css">
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar Navigation -->
        <nav class="admin-sidebar">
            <div class="admin-logo">
                <img src="../uploads/IMG_20250425_112659.png-removebg-preview.png" alt="Foodie Hunt Logo" style="width: 150px; height: auto;">
                <h2>Foodie Hunt</h2>
            </div>
            <ul class="admin-menu">
                <li><a href="dashboard.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'dashboard.php') ? 'class="active"' : ''; ?>><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="all_orders.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'all_orders.php') ? 'class="active"' : ''; ?>><i class="fas fa-shopping-bag"></i> All Orders</a></li>
                <li><a href="riders.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'riders.php') ? 'class="active"' : ''; ?>><i class="fas fa-motorcycle"></i> Our Riders</a></li>
                <li><a href="hero-editor.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'hero-editor.php') ? 'class="active"' : ''; ?>><i class="fas fa-image"></i> Hero Editor</a></li>
                <li><a href="menu-editor.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'menu-editor.php') ? 'class="active"' : ''; ?>><i class="fas fa-utensils"></i> Menu Editor</a></li>
                <li><a href="gallery-editor.php" <?php echo (basename($_SERVER['PHP_SELF']) == 'gallery-editor.php') ? 'class="active"' : ''; ?>><i class="fas fa-images"></i> Gallery</a></li>
            </ul>
        </nav>

        <!-- Main Content -->
        <main class="admin-content">
            <!-- Header -->
            <?php $page_title = 'Our Rider List'; include 'admin-navbar.php'; ?>

            <!-- Content Area -->
            <div class="content">
                <!-- Success/Error Message -->
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <i class="fas fa-<?php echo ($message_type == 'success') ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                        <span><?php echo $message; ?></span>
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <i class="fas fa-users" style="font-size: 32px; color: #e40754;"></i>
                        <h3><?php echo $total_riders; ?></h3>
                        <p>Total Riders</p>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-check-circle" style="font-size: 32px; color: #269900;"></i>
                        <h3><?php echo $active_riders; ?></h3>
                        <p>Active Riders</p>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-box" style="font-size: 32px; color: #007bff;"></i>
                        <h3><?php echo $total_deliveries; ?></h3>
                        <p>Total Deliveries</p>
                    </div>
                    <div class="stat-card">
                        <i class="fas fa-motorcycle" style="font-size: 32px; color: #ff6b9d;"></i>
                        <h3><?php echo $total_riders > 0 ? round($total_deliveries / $total_riders) : 0; ?></h3>
                        <p>Avg Deliveries/Rider</p>
                    </div>
                </div>

                <!-- Header Section -->
                <div class="header-section">
                    <h2>Manage Your Delivery Riders</h2>
                    <button class="btn-add-rider" onclick="openAddRiderModal()">
                        <i class="fas fa-plus"></i> Add New Rider
                    </button>
                </div>

                <!-- Riders Display -->
                <?php if ($riders_result && $riders_result->num_rows > 0): ?>
                    <div class="riders-grid">
                        <?php while ($rider = $riders_result->fetch_assoc()): ?>
                            <div class="rider-card">
                                <div class="rider-card-header">
                                    <?php if ($rider['profile_photo']): ?>
                                        <img src="../uploads/<?php echo htmlspecialchars($rider['profile_photo']); ?>" alt="<?php echo htmlspecialchars($rider['name']); ?>" class="rider-profile-photo">
                                    <?php else: ?>
                                        <i class="fas fa-user-circle" style="font-size: 100px;"></i>
                                    <?php endif; ?>
                                    <h3><?php echo htmlspecialchars($rider['name']); ?></h3>
                                    <span class="rider-badge rider-status status-<?php echo str_replace('_', '-', $rider['status']); ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $rider['status'])); ?>
                                    </span>
                                </div>

                                <div class="rider-card-body">
                                    <!-- Bike Image -->
                                    <?php if ($rider['bike_image']): ?>
                                        <img src="../uploads/<?php echo htmlspecialchars($rider['bike_image']); ?>" alt="Bike" class="bike-image">
                                    <?php endif; ?>

                                    <!-- Rider Information -->
                                    <div class="rider-info">
                                        <i class="fas fa-phone"></i>
                                        <div class="rider-info-content">
                                            <div class="rider-info-label">Phone</div>
                                            <div class="rider-info-value"><?php echo htmlspecialchars($rider['phone']); ?></div>
                                        </div>
                                    </div>

                                    <div class="rider-info">
                                        <i class="fas fa-envelope"></i>
                                        <div class="rider-info-content">
                                            <div class="rider-info-label">Email</div>
                                            <div class="rider-info-value"><?php echo htmlspecialchars($rider['email'] ?? 'N/A'); ?></div>
                                        </div>
                                    </div>

                                    <div class="rider-info">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <div class="rider-info-content">
                                            <div class="rider-info-label">Address</div>
                                            <div class="rider-info-value"><?php echo htmlspecialchars(substr($rider['address'] ?? 'N/A', 0, 40) . (strlen($rider['address'] ?? '') > 40 ? '...' : '')); ?></div>
                                        </div>
                                    </div>

                                    <div class="rider-info">
                                        <i class="fas fa-motorcycle"></i>
                                        <div class="rider-info-content">
                                            <div class="rider-info-label">Bike Details</div>
                                            <div class="rider-info-value"><?php echo htmlspecialchars($rider['bike_number'] ?? 'N/A'); ?></div>
                                        </div>
                                    </div>

                                    <div class="rider-info">
                                        <i class="fas fa-box"></i>
                                        <div class="rider-info-content">
                                            <div class="rider-info-label">Deliveries</div>
                                            <div class="rider-info-value"><?php echo $rider['total_deliveries']; ?></div>
                                        </div>
                                    </div>

                                    <div class="rider-info">
                                        <i class="fas fa-star"></i>
                                        <div class="rider-info-content">
                                            <div class="rider-info-label">Rating</div>
                                            <div class="rider-info-value"><?php echo $rider['rating'] > 0 ? number_format($rider['rating'], 1) . ' ⭐' : 'No ratings'; ?></div>
                                        </div>
                                    </div>

                                    <!-- Action Buttons -->
                                    <div class="rider-card-actions">
                                        <button class="btn-small btn-edit" onclick="openEditRiderModal(<?php echo $rider['id']; ?>)">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button class="btn-small btn-delete" onclick="deleteRider(<?php echo $rider['id']; ?>,  '<?php echo htmlspecialchars($rider['name']); ?>')">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-motorcycle"></i>
                        <h3>No Riders Yet</h3>
                        <p>Start by adding your first delivery rider to begin managing deliveries!</p>
                                                <button id="firstAddRiderBtn" class="btn-add-rider" onclick="openAddRiderModal()" style="margin-top: 20px;">
                                                        <i class="fas fa-plus"></i> Add Your First Rider
                                                </button>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
                <!-- Add/Edit Rider Modal (Bootstrap centered small modal) -->
        <div class="modal fade" id="riderModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-md">
                <div class="modal-content bg-white rounded-4 shadow-lg border-0 overflow-hidden">
                    <div class="modal-header border-0">
                        <h5 class="modal-title" id="modalTitle">Add New Rider</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form id="riderForm" enctype="multipart/form-data">
                        <input type="hidden" id="riderId" name="rider_id" value="">
                        <div class="modal-body p-4">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="riderName" class="form-label">Full Name *</label>
                                    <input type="text" class="form-control form-control-lg rounded-3 shadow-sm" id="riderName" name="name" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="riderPhone" class="form-label">Phone Number *</label>
                                    <input type="tel" class="form-control form-control-lg rounded-3 shadow-sm" id="riderPhone" name="phone" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="riderEmail" class="form-label">Email</label>
                                    <input type="email" class="form-control form-control-lg rounded-3 shadow-sm" id="riderEmail" name="email">
                                </div>
                                <div class="col-md-6">
                                    <label for="riderStatus" class="form-label">Status</label>
                                    <select id="riderStatus" name="status" class="form-select form-select-lg rounded-3 shadow-sm">
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                        <option value="on-leave">On Leave</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label for="riderAddress" class="form-label">Address</label>
                                    <textarea id="riderAddress" name="address" class="form-control form-control-lg rounded-3 shadow-sm" placeholder="Enter complete address"></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label for="bikeNumber" class="form-label">Bike Registration Number *</label>
                                    <input type="text" class="form-control form-control-lg rounded-3 shadow-sm" id="bikeNumber" name="bike_number" required placeholder="e.g., DL-01-AB-1234">
                                </div>
                                <div class="col-md-6">
                                    <label for="bikeType" class="form-label">Bike Type</label>
                                    <input type="text" class="form-control form-control-lg rounded-3 shadow-sm" id="bikeType" name="bike_type" placeholder="e.g., Scooter, Bike">
                                </div>
                                <div class="col-12">
                                    <label for="bikeModel" class="form-label">Bike Model</label>
                                    <input type="text" class="form-control form-control-lg rounded-3 shadow-sm" id="bikeModel" name="bike_model" placeholder="e.g., Honda Activa, Hero Splendor">
                                </div>
                                <div class="col-md-6">
                                    <label for="profilePhoto" class="form-label">Profile Photo</label>
                                    <input type="file" class="form-control form-control-lg rounded-3 shadow-sm" id="profilePhoto" name="profile_photo" accept="image/*">
                                    <div id="profilePhotoPreview" class="image-preview mt-2"></div>
                                </div>
                                <div class="col-md-6">
                                    <label for="bikeImage" class="form-label">Bike Image</label>
                                    <input type="file" class="form-control form-control-lg rounded-3 shadow-sm" id="bikeImage" name="bike_image" accept="image/*">
                                    <div id="bikeImagePreview" class="image-preview mt-2"></div>
                                </div>
                                <div class="col-md-6">
                                    <label for="licenseNumber" class="form-label">License Number</label>
                                    <input type="text" class="form-control form-control-lg rounded-3 shadow-sm" id="licenseNumber" name="license_number">
                                </div>
                                <div class="col-md-6">
                                    <label for="licenseExpiry" class="form-label">License Expiry</label>
                                    <input type="date" class="form-control form-control-lg rounded-3 shadow-sm" id="licenseExpiry" name="license_expiry">
                                </div>
                                <div class="col-md-6">
                                    <label for="aadharNumber" class="form-label">Aadhar Number</label>
                                    <input type="text" class="form-control form-control-lg rounded-3 shadow-sm" id="aadharNumber" name="aadhar_number" maxlength="12">
                                </div>
                                <div class="col-md-6">
                                    <label for="emergencyContact" class="form-label">Emergency Contact</label>
                                    <input type="tel" class="form-control form-control-lg rounded-3 shadow-sm" id="emergencyContact" name="emergency_contact">
                                </div>
                                <div class="col-md-6">
                                    <label for="bankName" class="form-label">Bank Name</label>
                                    <input type="text" class="form-control form-control-lg rounded-3 shadow-sm" id="bankName" name="bank_name">
                                </div>
                                <div class="col-md-6">
                                    <label for="accountNumber" class="form-label">Account Number</label>
                                    <input type="text" class="form-control form-control-lg rounded-3 shadow-sm" id="accountNumber" name="account_number">
                                </div>
                                <div class="col-12">
                                    <label for="ifscCode" class="form-label">IFSC Code</label>
                                    <input type="text" class="form-control form-control-lg rounded-3 shadow-sm" id="ifscCode" name="ifsc_code" maxlength="11">
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-0 p-3">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save Rider</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize Bootstrap modal instance after DOM
        var riderBootstrapModal;
        document.addEventListener('DOMContentLoaded', function() {
            var el = document.getElementById('riderModal');
            if (el) riderBootstrapModal = new bootstrap.Modal(el);
            // autofocus when modal shown
            if (el) {
                el.addEventListener('shown.bs.modal', function () {
                    const nameInput = document.getElementById('riderName');
                    if (nameInput) {
                        nameInput.focus();
                        nameInput.select && nameInput.select();
                    }
                });
            }
        });
        // Modal Functions
        function openAddRiderModal() {
            document.getElementById('modalTitle').textContent = 'Add New Rider';
            document.getElementById('riderForm').reset();
            document.getElementById('riderId').value = '';
            document.getElementById('profilePhotoPreview').innerHTML = '';
            document.getElementById('bikeImagePreview').innerHTML = '';
            // remove the first-add button if present
            var firstBtn = document.getElementById('firstAddRiderBtn');
            if (firstBtn) firstBtn.remove();
            if (riderBootstrapModal) riderBootstrapModal.show();
        }

        function openEditRiderModal(riderId) {
            // Fetch rider data and populate form
            fetch('process_rider.php?action=get&id=' + riderId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const rider = data.rider;
                        document.getElementById('modalTitle').textContent = 'Edit Rider - ' + rider.name;
                        document.getElementById('riderId').value = rider.id;
                        document.getElementById('riderName').value = rider.name;
                        document.getElementById('riderPhone').value = rider.phone;
                        document.getElementById('riderEmail').value = rider.email || '';
                        document.getElementById('riderStatus').value = rider.status;
                        document.getElementById('riderAddress').value = rider.address || '';
                        document.getElementById('bikeNumber').value = rider.bike_number || '';
                        document.getElementById('bikeType').value = rider.bike_type || '';
                        document.getElementById('bikeModel').value = rider.bike_model || '';
                        document.getElementById('licenseNumber').value = rider.license_number || '';
                        document.getElementById('licenseExpiry').value = rider.license_expiry || '';
                        document.getElementById('aadharNumber').value = rider.aadhar_number || '';
                        document.getElementById('emergencyContact').value = rider.emergency_contact || '';
                        document.getElementById('bankName').value = rider.bank_name || '';
                        document.getElementById('accountNumber').value = rider.account_number || '';
                        document.getElementById('ifscCode').value = rider.ifsc_code || '';

                        // Show profile photo preview
                        if (rider.profile_photo) {
                            document.getElementById('profilePhotoPreview').innerHTML = '<img src="../uploads/' + rider.profile_photo + '" alt="Profile">';
                        }

                        // Show bike image preview
                        if (rider.bike_image) {
                            document.getElementById('bikeImagePreview').innerHTML = '<img src="../uploads/' + rider.bike_image + '" alt="Bike">';
                        }

                        // ensure first-add button removed (we are editing)
                        var firstBtn = document.getElementById('firstAddRiderBtn');
                        if (firstBtn) firstBtn.remove();
                        if (riderBootstrapModal) riderBootstrapModal.show();
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading rider data');
                });
        }

        function closeRiderModal() {
            if (riderBootstrapModal) riderBootstrapModal.hide();
        }

        function deleteRider(riderId, riderName) {
            if (confirm(`Are you sure you want to delete rider "${riderName}"? This action cannot be undone.`)) {
                fetch('process_rider.php?action=delete&id=' + riderId, { method: 'POST' })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            window.location.href = 'riders.php?msg=deleted';
                        } else {
                            alert('Error deleting rider: ' + (data.message || 'Unknown error'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error deleting rider');
                    });
            }
        }

        // Form Submission
        document.getElementById('riderForm').addEventListener('submit', function(e) {
            e.preventDefault();

            const formData = new FormData(this);
            const riderId = document.getElementById('riderId').value;

            formData.append('action', riderId ? 'update' : 'add');

            fetch('process_rider.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = 'riders.php?msg=' + (riderId ? 'updated' : 'added');
                } else {
                    alert('Error: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error saving rider');
            });
        });

        // Image Preview
        document.getElementById('profilePhoto').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    document.getElementById('profilePhotoPreview').innerHTML = '<img src="' + event.target.result + '" alt="Profile Preview">';
                };
                reader.readAsDataURL(file);
            }
        });

        document.getElementById('bikeImage').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    document.getElementById('bikeImagePreview').innerHTML = '<img src="' + event.target.result + '" alt="Bike Preview">';
                };
                reader.readAsDataURL(file);
            }
        });

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('riderModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        };
    </script>
</body>
</html>
