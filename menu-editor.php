<!DOCTYPE html>
<?php
// Include session initialization and validation
include 'session_init.php';

// Validate admin session - redirects to login if invalid
checkAdminSession();

// Include database connection if not already included
if (!isset($conn)) {
    include 'db_connect.php';
}
?>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu Editor - Foodie Hunt Admin</title>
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
            <?php $page_title = 'Menu Editor'; include 'admin-navbar.php'; ?>
            <div id="alertContainer" class="alert" style="display: none;"></div>
            
            <div class="container-fluid py-4">
                <div class="row">
                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4 class="mb-0"><i class="fas fa-utensils text-primary me-2"></i> Menu Editor</h4>
                            <small class="text-muted">Manage items, images and categories</small>
                        </div>
                    </div>

                    <div class="col-lg-5 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white d-flex align-items-center justify-content-between">
                                <div>
                                    <h5 class="mb-0"><i class="fas fa-plus-circle text-danger me-2"></i> Add / Edit Item</h5>
                                    <small class="text-muted">Enter item details below</small>
                                </div>
                            </div>
                            <div class="card-body">
                                <div id="alert" class="alert d-none"></div>
                                <form id="menuForm" action="process_menu.php" method="POST" enctype="multipart/form-data" onsubmit="return submitForm(event)">
                                    <input type="hidden" id="itemId" name="id">

                                    <div class="mb-3">
                                        <label class="form-label">Item Name</label>
                                        <input type="text" name="name" class="form-control form-control-lg" placeholder="e.g. Margherita Pizza" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Category</label>
                                        <div class="d-flex gap-2">
                                            <select name="category" class="form-select" required>
                                                <?php
                                                include 'db_connect.php';
                                                $categories = [];
                                                $result = $conn->query("SELECT * FROM categories ORDER BY name ASC");
                                                if ($result) {
                                                    while ($row = $result->fetch_assoc()) {
                                                        $categories[$row['slug']] = $row['name'];
                                                    }
                                                }
                                                foreach ($categories as $value => $label) {
                                                    echo "<option value='" . htmlspecialchars($value) . "'>" . htmlspecialchars($label) . "</option>";
                                                }
                                                ?>
                                            </select>
                                            <button type="button" onclick="showAddCategoryModal()" class="btn btn-outline-secondary"> <i class="fas fa-plus"></i> Add</button>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Price</label>
                                        <div class="input-group">
                                            <span class="input-group-text">₹</span>
                                            <input type="number" name="price" class="form-control" step="0.01" placeholder="0.00" required>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Description</label>
                                        <textarea name="description" class="form-control" rows="3" placeholder="Short description" required></textarea>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Image</label>
                                        <input type="file" name="image" class="form-control" accept="image/*" required onchange="previewImage(this)">
                                        <div id="imagePreview" class="mt-3" style="display:none;">
                                            <img id="preview" class="img-fluid rounded" style="max-height:200px;">
                                        </div>
                                    </div>

                                    <button type="submit" class="btn btn-danger btn-lg w-100" style="background: linear-gradient(135deg, #e40754 0%, #c1053f 100%); border: none; font-weight: 700;">
                                        <i class="fas fa-save me-2"></i> Save Item
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-7 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white d-flex align-items-center justify-content-between">
                                <h5 class="mb-0"><i class="fas fa-list text-info me-2"></i> Current Menu Items</h5>
                                <div>
                                    <input class="form-control form-control-sm" id="searchItems" type="search" placeholder="Search items..." aria-label="Search">
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover align-middle mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th style="width:80px">Image</th>
                                                <th>Name</th>
                                                <th>Category</th>
                                                <th style="width:120px">Price</th>
                                                <th style="width:120px">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody id="menuItemsBody">
                                            <?php
                                            include 'db_connect.php';
                                            $sql = "SELECT * FROM menu_items";
                                            $result = $conn->query($sql);
                                            if ($result->num_rows > 0) {
                                                while($row = $result->fetch_assoc()) {
                                                    echo "<tr data-item-id='" . intval($row['id']) . "'>";
                                                    echo "<td><img src='../uploads/" . htmlspecialchars($row['image']) . "' width='60' alt='" . htmlspecialchars($row['name']) . "' class='rounded' style='object-fit:cover; height:50px; width:60px;'></td>";
                                                    echo "<td><strong>" . htmlspecialchars($row['name']) . "</strong><div class='text-muted small'>" . htmlspecialchars($row['description']) . "</div></td>";
                                                    echo "<td><span class='badge bg-secondary text-white'>" . htmlspecialchars($row['category']) . "</span></td>";
                                                    echo "<td><strong>₹" . htmlspecialchars($row['price']) . "</strong></td>";
                                                                                                        echo "<td>
                                                                                                                        <button class='btn btn-sm btn-outline-primary me-1' onclick='editItem(" . $row['id'] . ")' title='Edit'><i class='fas fa-edit'></i></button>
                                                                                                                        <button class='btn btn-sm btn-outline-danger' onclick='deleteItem(" . $row['id'] . ")' title='Delete'><i class='fas fa-trash'></i></button>
                                                                                                                    </td>";
                                                    echo "</tr>";
                                                }
                                            } else {
                                                echo "<tr><td colspan='5' class='text-center text-muted py-4'>No menu items yet. Add one to get started!</td></tr>";
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <!-- Add Category Modal -->
    <div id="addCategoryModal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.6); z-index: 1000; padding: 20px;">
        <div class="modal-content" style="background-color: white; margin: auto; padding: 30px; border-radius: 12px; width: 90%; max-width: 600px; position: relative; max-height: 90vh; overflow-y: auto; box-shadow: 0 10px 40px rgba(0,0,0,0.2);">
            <span class="close" onclick="closeAddCategoryModal()" style="position: absolute; right: 20px; top: 15px; font-size: 28px; cursor: pointer; color: #2c3e50; opacity: 0.7; transition: all 0.3s ease;">&times;</span>
            
            <h2 style="margin-bottom: 25px; color: #2c3e50; font-weight: 700; font-size: 24px;">
                <i class="fas fa-layer-group"></i> Manage Categories
            </h2>
            
            <form id="addCategoryForm" onsubmit="addNewCategory(event)" style="margin-bottom: 25px;">
                <div style="display: flex; gap: 10px; margin-bottom: 20px;">
                    <input type="text" id="newCategoryName" placeholder="Enter category name" required 
                           style="flex: 1; padding: 12px; border: 1px solid #e9ecef; border-radius: 6px; font-size: 14px; transition: all 0.3s ease; background-color: #fafafa;"
                           onfocus="this.style.borderColor='#e40754'; this.style.backgroundColor='white'; this.style.boxShadow='0 0 0 3px rgba(228, 7, 84, 0.1)'"
                           onblur="this.style.borderColor='#e9ecef'; this.style.backgroundColor='#fafafa'; this.style.boxShadow='none'">
                    <button type="submit" style="background: linear-gradient(135deg, #e40754 0%, #c1053f 100%); color: white; border: none; padding: 12px 25px; border-radius: 6px; cursor: pointer; font-weight: 600; transition: all 0.3s ease; box-shadow: 0 4px 12px rgba(228, 7, 84, 0.3);"
                            onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 16px rgba(228, 7, 84, 0.4)'"
                            onmouseout="this.style.transform='none'; this.style.boxShadow='0 4px 12px rgba(228, 7, 84, 0.3)'">
                        <i class="fas fa-plus"></i> Add
                    </button>
                </div>
            </form>
            
            <div id="categoriesList" style="max-height: 400px; overflow-y: auto; border: 1px solid #e9ecef; border-radius: 8px;">
                <!-- Categories will be populated here -->
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Optimized Core JavaScript -->
    <script>
        // Cache DOM references for performance
        const DOM = {
            alertContainer: document.getElementById('alertContainer'),
            menuForm: document.getElementById('menuForm'),
            itemId: document.getElementById('itemId'),
            imagePreview: document.getElementById('imagePreview'),
            preview: document.getElementById('preview'),
            addCategoryModal: document.getElementById('addCategoryModal'),
            categoriesList: document.getElementById('categoriesList'),
            newCategoryName: document.getElementById('newCategoryName'),
            categorySelect: () => document.querySelector('select[name="category"]'),
            submitBtn: () => document.querySelector('button[type="submit"]')
        };

        // Image Preview - Optimized
        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = e => {
                    DOM.preview.src = e.target.result;
                    DOM.imagePreview.style.display = 'block';
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Alert Management - Fast & Smooth
        function showAlert(message, type) {
            DOM.alertContainer.className = `alert alert-${type}`;
            DOM.alertContainer.innerHTML = `
                <div class="alert-content">
                    <i class="fas fa-${type === 'success' ? 'check' : 'exclamation'}-circle"></i>
                    <span>${message}</span>
                </div>
                <span class="close-btn" onclick="closeAlert()">&times;</span>
            `;
            DOM.alertContainer.style.display = 'flex';
            window.scrollTo({ top: 0, behavior: 'smooth' });
            // also show a small transient toast for success
            if (type === 'success' && typeof showSmallToast === 'function') {
                showSmallToast(message, 3000, 'success');
            }
        }

        function closeAlert() {
            DOM.alertContainer.style.display = 'none';
        }

        // Item Management - Optimized
        function editItem(id) {
            fetch('get_menu_item.php?id=' + id, { signal: AbortSignal.timeout(5000) })
                .then(response => response.json())
                .then(data => {
                    const nameInput = document.querySelector('input[name="name"]');
                    const priceInput = document.querySelector('input[name="price"]');
                    const descInput = document.querySelector('textarea[name="description"]');
                    
                    DOM.itemId.value = data.id;
                    nameInput.value = data.name;
                    DOM.categorySelect().value = data.category;
                    priceInput.value = data.price;
                    descInput.value = data.description;
                    
                    // Switch form to update mode
                    DOM.submitBtn().innerHTML = '<i class="fas fa-sync-alt"></i> Update Item';
                    const imgInput = document.querySelector('input[name="image"]');
                    if (imgInput) imgInput.removeAttribute('required');
                    // Scroll the form into view (center)
                    const formEl = document.getElementById('menuForm');
                    if (formEl) formEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    // focus name for quick edit
                    if (nameInput) nameInput.focus();
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('Error fetching item details', 'error');
                });
        }

        function deleteItem(id) {
            // Soft-delete locally and allow undo for 5 seconds before calling server

            const row = document.querySelector(`tr[data-item-id="${id}"]`);
            if (!row) return;

            // visually hide but keep in DOM so undo can restore
            row.classList.add('opacity-50');
            row.style.transition = 'opacity 200ms ease, transform 200ms ease';
            row.style.transform = 'scale(0.98)';

            // show undo toast
            const undoTimeout = 5000;
            const toastId = `undo-toast-${id}`;
            showSmallUndoToast('Item deleted', undoTimeout, id, toastId);

            // store timeout so it can be cleared if undo clicked
            if (!window._pendingDeletes) window._pendingDeletes = {};
            window._pendingDeletes[id] = setTimeout(() => {
                // actually call server delete
                fetch('delete_menu_item.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'id=' + encodeURIComponent(id),
                    signal: AbortSignal.timeout(10000)
                })
                .then(response => response.json())
                .then(data => {
                    // remove row from DOM on success
                    if (data && data.status === 'success') {
                        if (row && row.parentNode) row.parentNode.removeChild(row);
                        showSmallToast(data.message || 'Item deleted', 3000, 'success');
                    } else {
                        showSmallToast((data && data.message) || 'Failed to delete', 3000, 'error');
                        // restore row look
                        if (row) { row.classList.remove('opacity-50'); row.style.transform = ''; }
                    }
                    delete window._pendingDeletes[id];
                })
                .catch(error => {
                    console.error('Error:', error);
                    showSmallToast('An error occurred while deleting the item', 3000, 'error');
                    if (row) { row.classList.remove('opacity-50'); row.style.transform = ''; }
                    delete window._pendingDeletes[id];
                });
            }, undoTimeout + 200); // slight buffer
        }

        // Form Submission - Ultra Fast
        function submitForm(event) {
            event.preventDefault();
            const formData = new FormData(DOM.menuForm);
            const isUpdate = formData.get('id') !== '';
            
            fetch('process_menu.php', {
                method: 'POST',
                body: formData,
                signal: AbortSignal.timeout(10000)
            })
            .then(response => response.json())
            .then(data => {
                showAlert(data.message, data.status);
                if (data.status === 'success') {
                    if (!isUpdate) {
                        DOM.menuForm.reset();
                        DOM.imagePreview.style.display = 'none';
                        DOM.submitBtn().innerHTML = '<i class="fas fa-save"></i> Add Item';
                    }
                    setTimeout(() => location.reload(), 1500);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('An error occurred while processing the request', 'error');
            });
            return false;
        }

        // Category Modal - Fast Display
        function showAddCategoryModal() {
            DOM.addCategoryModal.style.display = 'flex';
            DOM.addCategoryModal.style.justifyContent = 'center';
            DOM.addCategoryModal.style.alignItems = 'center';
            updateCategoriesList();
            DOM.newCategoryName.focus();
        }

        function closeAddCategoryModal() {
            DOM.addCategoryModal.style.display = 'none';
        }

        function updateCategoriesList() {
            const select = DOM.categorySelect();
            DOM.categoriesList.innerHTML = '';
            
            const options = Array.from(select.options);
            const fragment = document.createDocumentFragment();
            
            options.forEach(option => {
                const categoryDiv = document.createElement('div');
                categoryDiv.style.cssText = 'display: flex; justify-content: space-between; align-items: center; padding: 15px; border-bottom: 1px solid #e9ecef; transition: background-color 0.2s ease;';
                categoryDiv.onmouseover = function() { this.style.backgroundColor = '#f8f9fa'; };
                categoryDiv.onmouseout = function() { this.style.backgroundColor = 'transparent'; };
                categoryDiv.innerHTML = `
                    <span class="category-label">${option.text}</span>
                    <div>
                        <button type="button" onclick="editCategory('${option.value}')" 
                                style="background: linear-gradient(135deg, #269900 0%, #1e7a00 100%); color: white; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; margin-right: 8px; transition: all 0.2s ease; font-weight: 600; font-size: 12px;"
                                onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 10px rgba(38, 153, 0, 0.3)'"
                                onmouseout="this.style.transform='none'; this.style.boxShadow='none'">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button type="button" onclick="deleteCategory('${option.value}')" 
                                style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; transition: all 0.2s ease; font-weight: 600; font-size: 12px;"
                                onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 10px rgba(220, 53, 69, 0.3)'"
                                onmouseout="this.style.transform='none'; this.style.boxShadow='none'">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </div>
                `;
                fragment.appendChild(categoryDiv);
            });
            
            DOM.categoriesList.appendChild(fragment);
        }

        function editCategory(categoryValue) {
            const select = DOM.categorySelect();
            const option = Array.from(select.options).find(opt => opt.value === categoryValue);
            if (!option) return;

            const newName = prompt("Edit category name:", option.text);
            if (newName === null) return;
            
            const trimmedName = newName.trim();
            if (trimmedName === '') {
                showAlert('Category name cannot be empty!', 'error');
                return;
            }

            const newSlug = trimmedName.toLowerCase().replace(/\s+/g, '_');

            if (Array.from(select.options).some(opt => opt.value === newSlug && opt.value !== categoryValue)) {
                showAlert('A category with this name already exists!', 'error');
                return;
            }

            fetch('edit_category.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `old_slug=${encodeURIComponent(categoryValue)}&new_name=${encodeURIComponent(trimmedName)}&new_slug=${encodeURIComponent(newSlug)}`,
                signal: AbortSignal.timeout(5000)
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    option.text = trimmedName;
                    option.value = newSlug;
                    updateCategoriesList();
                    showAlert('Category updated!', 'success');
                } else {
                    showAlert(data.message || 'Failed to update category', 'error');
                }
            })
            .catch(() => showAlert('An error occurred while updating category', 'error'));
        }

        function deleteCategory(categoryValue) {
            if (!confirm('Delete this category?')) return;

            fetch('delete_category.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'slug=' + encodeURIComponent(categoryValue),
                signal: AbortSignal.timeout(5000)
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    const select = DOM.categorySelect();
                    const optionToRemove = Array.from(select.options).find(opt => opt.value === categoryValue);
                    if (optionToRemove) select.removeChild(optionToRemove);
                    updateCategoriesList();
                    showAlert('Category deleted!', 'success');
                } else {
                    showAlert(data.message || 'Failed to delete category', 'error');
                }
            })
            .catch(() => showAlert('An error occurred while deleting category', 'error'));
        }

        function addNewCategory(event) {
            event.preventDefault();
            const categoryName = DOM.newCategoryName.value.trim();
            if (!categoryName) return;

            const categoryValue = categoryName.toLowerCase().replace(/\s+/g, '_');

            fetch('add_category.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'name=' + encodeURIComponent(categoryName) + '&slug=' + encodeURIComponent(categoryValue),
                signal: AbortSignal.timeout(5000)
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    const select = DOM.categorySelect();
                    const option = new Option(categoryName, categoryValue);
                    select.add(option);
                    DOM.newCategoryName.value = '';
                    updateCategoriesList();
                    showAlert('Category added!', 'success');
                } else {
                    showAlert(data.message || 'Failed to add category', 'error');
                }
            })
            .catch(() => showAlert('An error occurred while adding category', 'error'));
            return false;
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target === DOM.addCategoryModal) {
                DOM.addCategoryModal.style.display = 'none';
            }
        };

        // Performance optimization: Debounce window resize
        let resizeTimer;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => {
                // Handle resize if needed
            }, 250);
        });
    </script>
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
        <!-- Modal removed: delete operates immediately (soft-delete + undo) -->
    <script>
        // showSmallUndoToast creates a toast with an Undo button that calls undoDelete(id)
        function showSmallUndoToast(message, duration = 5000, id, toastId) {
            try {
                // remove existing same-id toast
                const existing = document.getElementById(toastId);
                if (existing) existing.remove();

                const toast = document.createElement('div');
                toast.id = toastId;
                toast.className = 'small-toast error';
                toast.style.display = 'flex';
                toast.style.alignItems = 'center';
                toast.innerHTML = `<span class="toast-icon">\u26A0</span><span class="toast-message me-2"></span>`;
                toast.querySelector('.toast-message').textContent = message;

                const btn = document.createElement('button');
                btn.className = 'btn btn-sm btn-light';
                btn.textContent = 'Undo';
                btn.onclick = function() {
                    undoDelete(id, toastId);
                };
                toast.appendChild(btn);

                document.body.appendChild(toast);
                void toast.offsetWidth;
                toast.classList.add('show');

                // auto-dismiss after duration
                const t = setTimeout(() => {
                    if (toast) { toast.classList.remove('show'); setTimeout(() => toast.remove(), 300); }
                }, duration);

                // also remove the pending delete timeout if toast is dismissed by timeout
                toast.dataset._autoTimeout = t;
            } catch (e) { console.error(e); }
        }

        function undoDelete(id, toastId) {
            // cancel pending delete
            if (window._pendingDeletes && window._pendingDeletes[id]) {
                clearTimeout(window._pendingDeletes[id]);
                delete window._pendingDeletes[id];
            }
            // restore row visual
            const row = document.querySelector(`tr[data-item-id="${id}"]`);
            if (row) { row.classList.remove('opacity-50'); row.style.transform = ''; }

            // remove toast if exists
            const toast = document.getElementById(toastId);
            if (toast) { toast.classList.remove('show'); setTimeout(() => toast.remove(), 250); }

            showSmallToast('Delete undone', 2500, 'success');
        }
    </script>
</body>
</html>
