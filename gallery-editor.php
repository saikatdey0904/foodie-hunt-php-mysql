<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gallery Editor - Foodie Hunt Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/admin-ui.css">
    <link rel="stylesheet" href="assets/css/gallery-editor.css">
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
            <?php $page_title = 'Gallery Editor'; include 'admin-navbar.php'; ?>
            
            <div id="alertContainer" class="alert" style="display: none;"></div>

            <div class="editor-container">
                <div class="add-item-form">
                    <h3><i class="fas fa-cloud-upload-alt"></i> Add Gallery Image</h3>
                    <form id="galleryForm" action="process_gallery.php" method="POST" enctype="multipart/form-data">
                        <div class="form-group">
                            <label><i class="fas fa-image"></i> Upload Image</label>
                            <input type="file" name="image" accept="image/*" required onchange="previewImage(this)">
                            <div id="imagePreview" style="display: none;">
                                <img id="preview" alt="Preview">
                            </div>
                        </div>
                        <button type="submit"><i class="fas fa-plus-circle"></i> Add Image</button>
                    </form>
                </div>

                <div class="gallery-items-list">
                    <h3><i class="fas fa-th-large"></i> Gallery Images</h3>
                    <div class="gallery-grid">
                        <?php
                        include 'db_connect.php';
                        
                        $sql = "SELECT * FROM gallery_images ORDER BY id DESC";
                        $result = $conn->query($sql);
                        
                        if ($result->num_rows > 0) {
                            while($row = $result->fetch_assoc()) {
                                echo "<div class='gallery-item' data-gallery-id='" . $row['id'] . "'>";
                                echo "<img src='../uploads/gallery/" . $row['image_path'] . "' alt='Gallery Image'>";
                                echo "<div class='gallery-actions'>";
                                echo "<button type='button' class='edit-btn' onclick='editGalleryItem(" . $row['id'] . ")' title='Edit'><i class='fas fa-edit'></i></button>";
                                echo "<button type='button' class='delete-btn' onclick='deleteGalleryItem(" . $row['id'] . ")' title='Delete'><i class='fas fa-trash'></i></button>";
                                echo "</div>";
                                echo "</div>";
                            }
                        } else {
                            echo "<div class='gallery-empty-state' style='grid-column: 1 / -1;'>";
                            echo "<i class='fas fa-image'></i>";
                            echo "<p>No gallery images yet. Upload one to get started!</p>";
                            echo "</div>";
                        }
                        ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="delete-modal">
        <div class="delete-modal-content">
            <div class="delete-modal-icon">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <h2 class="delete-modal-title">Confirm Deletion</h2>
            <p class="delete-modal-message">Are you sure you want to delete this gallery image? This action cannot be undone.</p>
            <div class="delete-modal-buttons">
                <button type="button" class="delete-modal-btn delete-modal-btn-cancel" onclick="cancelDelete()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="button" class="delete-modal-btn delete-modal-btn-delete" onclick="confirmDelete()">
                    <i class="fas fa-trash-alt"></i> Delete
                </button>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2><i class="fas fa-edit"></i>Edit Gallery Image</h2>
            <form id="editForm">
                <input type="hidden" id="edit_id" name="id">
                <div class="form-group">
                    <label><i class="fas fa-image"></i> New Image (Optional)</label>
                    <input type="file" name="image" accept="image/*">
                </div>
                <button type="submit"><i class="fas fa-check"></i> Update Image</button>
            </form>
        </div>
    </div>

    <script>
    let deleteItemId = null;

    // Function to show alert messages
    function showAlert(message, type) {
        const alertContainer = document.getElementById('alertContainer');
        alertContainer.className = `alert alert-${type === 'success' ? 'success' : 'error'}`;
        alertContainer.innerHTML = `
            <div class="alert-content">
                <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
                <span>${message}</span>
            </div>
            <button class="close-btn" type="button" onclick="this.parentElement.style.display='none'">×</button>
        `;
        alertContainer.style.display = 'flex';
        // also show small transient toast for success
        if (type === 'success' && typeof showSmallToast === 'function') {
            showSmallToast(message, 3000, 'success');
        }
        setTimeout(() => {
            if (alertContainer.style.display !== 'none') {
                alertContainer.style.display = 'none';
            }
        }, 5000);
    }

    // Function to handle image preview
    function previewImage(input) {
        const preview = document.getElementById('preview');
        const previewContainer = document.getElementById('imagePreview');
        
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                previewContainer.style.display = 'block';
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    // Function to edit gallery item
    function editGalleryItem(id) {
        const modal = document.getElementById('editModal');
        const editForm = document.getElementById('editForm');
        document.getElementById('edit_id').value = id;
        modal.style.display = 'block';
    
        // Close modal when clicking the X
        document.querySelector('.close').onclick = function() {
            modal.style.display = 'none';
        }
    
        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    
        // Handle form submission
        editForm.onsubmit = function(e) {
            e.preventDefault();
            const formData = new FormData(editForm);
            formData.append('action', 'edit');
    
            fetch('process_gallery.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('Gallery image updated successfully!', 'success');
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                } else {
                    showAlert('Error updating gallery image: ' + data.message, 'error');
                }
                modal.style.display = 'none';
            })
            .catch(error => {
                showAlert('Error updating gallery image', 'error');
                modal.style.display = 'none';
            });
        };
    }

    // Function to show delete confirmation modal
    function deleteGalleryItem(id) {
        deleteItemId = id;
        document.getElementById('deleteModal').classList.add('show');
    }

    // Function to cancel delete
    function cancelDelete() {
        deleteItemId = null;
        document.getElementById('deleteModal').classList.remove('show');
    }

    // Function to confirm delete
    function confirmDelete() {
        if (deleteItemId === null) return;

        const formData = new FormData();
        formData.append('id', deleteItemId);
        formData.append('action', 'delete');

        document.getElementById('deleteModal').classList.remove('show');

        fetch('process_gallery.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Gallery image deleted successfully!', 'success');
                const galleryItem = document.querySelector(`.gallery-item[data-gallery-id="${deleteItemId}"]`);
                if (galleryItem) {
                    galleryItem.style.animation = 'slideOut 0.3s ease forwards';
                    setTimeout(() => galleryItem.remove(), 300);
                }
            } else {
                showAlert('Error deleting gallery image: ' + data.message, 'error');
            }
            deleteItemId = null;
        })
        .catch(error => {
            showAlert('Error deleting gallery image', 'error');
            deleteItemId = null;
        });
    }

    document.getElementById('deleteModal').onclick = function(event) {
        if (event.target === this) {
            cancelDelete();
        }
    }

    // Handle the main gallery form submission
    document.getElementById('galleryForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        formData.append('action', 'add');
    
        fetch('process_gallery.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Gallery image added successfully!', 'success');
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                showAlert('Error adding gallery image: ' + data.message, 'error');
            }
        })
        .catch(error => {
            showAlert('Error adding gallery image', 'error');
        });
    });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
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