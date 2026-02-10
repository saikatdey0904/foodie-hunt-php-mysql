/**
 * Address Management JavaScript - Profile Page
 * Handles address CRUD operations for user profile
 * Includes pincode auto-fetch functionality
 */

let currentEditingId = null;
let allAddresses = [];
let pincodeSearchTimeout = null;
let pincodeResults = [];

// Initialize address management when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    loadAllAddresses();
    setupEventListeners();
    setupPincodeListener();
});

/**
 * Setup pincode input listener
 */
function setupPincodeListener() {
    const pincodeInput = document.getElementById('formAddressPostalCode');
    if (!pincodeInput) return;
    
    // Only allow numeric input
    pincodeInput.addEventListener('input', function(e) {
        this.value = this.value.replace(/[^0-9]/g, '');
    });
    
    pincodeInput.addEventListener('change', function(e) {
        const pincode = this.value.trim();
        
        // Clear validation state
        removeAreaDropdown();
        document.getElementById('pincodeValidationIcon').style.display = 'none';
        document.getElementById('pincodeHelp').textContent = '6-digit postal code for auto-fill';
        
        // Check if pincode is valid
        if (pincode.length === 6 && /^\d{6}$/.test(pincode)) {
            fetchPincodeAreas(pincode);
        } else if (pincode.length > 0) {
            showFormWarning('Please enter a valid 6-digit pincode');
        } else {
            // Clear auto-filled fields if pincode is cleared
            document.getElementById('formAddressLine1').value = '';
        }
    });
}

/**
 * Fetch areas and cities for a pincode
 */
function fetchPincodeAreas(pincode) {
    const loader = document.getElementById('pincodeLoader');
    const line1Input = document.getElementById('formAddressLine1');
    const cityInput = document.getElementById('formAddressCity');
    
    // Show loader
    if (loader) {
        loader.style.display = 'block';
    }
    
    fetch('api_pincode.php?pincode=' + encodeURIComponent(pincode))
        .then(response => response.json())
        .then(data => {
            if (loader) loader.style.display = 'none';
            
            if (data.status === 'success' && data.postOffices && data.postOffices.length > 0) {
                pincodeResults = data.postOffices;
                const firstPO = data.postOffices[0];
                
                // Auto-fill Address Line 1 (City + State)
                const city = firstPO.district || '';
                const state = firstPO.state || '';
                const autoFilledAddress = city + (state ? ', ' + state : '');
                
                if (line1Input) {
                    line1Input.value = autoFilledAddress;
                }
                
                // Show validation icon
                document.getElementById('pincodeValidationIcon').style.display = 'inline-flex';
                document.getElementById('pincodeHelp').textContent = '✓ Valid pincode - Location auto-filled';
                
                // Show dropdown for selection
                showAreaDropdown(data.postOffices);
                
                clearFormError();
            } else {
                removeAreaDropdown();
                line1Input.value = '';
                showFormWarning('Pincode not found. Please check and try again.');
            }
        })
        .catch(error => {
            if (loader) loader.style.display = 'none';
            console.error('Error fetching pincode data:', error);
            removeAreaDropdown();
            line1Input.value = '';
            showFormWarning('Failed to fetch location data. Please try again.');
        });
}

/**
 * Show dropdown with areas/cities
 */
function showAreaDropdown(postOffices) {
    removeAreaDropdown(); // Remove existing dropdown
    
    const pincodeInput = document.getElementById('formAddressPostalCode');
    if (!pincodeInput) return;
    
    const pincodeGroup = pincodeInput.closest('.col-12');
    if (!pincodeGroup) return;
    
    // Create dropdown container
    const dropdown = document.createElement('div');
    dropdown.id = 'pincodeDropdown';
    dropdown.className = 'pincode-dropdown-list mt-2';
    
    if (postOffices.length === 0) {
        dropdown.innerHTML = '<div class="pincode-dropdown-item">No areas found for this pincode</div>';
    } else {
        let html = '<div class="dropdown-label">Select your area:</div>';
        postOffices.forEach((po, index) => {
            const area = po.name || '';
            const city = po.district || '';
            const state = po.state || '';
            const displayText = area + (city ? ', ' + city : '') + (state ? ', ' + state : '');
            
            html += `
                <div class="pincode-dropdown-item" onclick="selectArea(${index}, '${area.replace(/'/g, "\\'")}', '${city.replace(/'/g, "\\'")}', '${state.replace(/'/g, "\\'")}')">
                    <div class="dropdown-area"><strong>${area}</strong></div>
                    <small class="dropdown-location">${city}${state ? ', ' + state : ''}</small>
                </div>
            `;
        });
        dropdown.innerHTML = html;
    }
    
    pincodeGroup.appendChild(dropdown);
}

/**
 * Remove area dropdown
 */
function removeAreaDropdown() {
    const dropdown = document.getElementById('pincodeDropdown');
    if (dropdown) {
        dropdown.remove();
    }
}

/**
 * Select area from dropdown
 */
function selectArea(index, area, city, state) {
    const line1Input = document.getElementById('formAddressLine1');
    if (line1Input) {
        const autoFilledAddress = city + (state ? ', ' + state : '');
        line1Input.value = autoFilledAddress;
    }
    
    removeAreaDropdown();
}

/**
 * Show form warning message
 */
function showFormWarning(message) {
    const errorEl = document.getElementById('formErrorMessage');
    if (errorEl) {
        errorEl.textContent = message;
        errorEl.style.display = 'block';
        errorEl.className = 'address-warning';
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            if (errorEl.style.display !== 'none') {
                errorEl.style.display = 'none';
            }
        }, 5000);
    }
}

/**
 * Load all addresses for the user
 */
function loadAllAddresses() {
    const container = document.getElementById('addressesContainer');
    
    if (!container) return;
    
    showLoading(container);
    
    const formData = new FormData();
    formData.append('action', 'get_all');
    
    fetch('api_address.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            allAddresses = data.addresses;
            renderAddressesList(data.addresses);
        } else {
            showError(container, data.message || 'Failed to load addresses');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showError(container, 'Failed to load addresses');
    });
}

/**
 * Render addresses list
 */
function renderAddressesList(addresses) {
    const container = document.getElementById('addressesContainer');
    if (!container) return;
    
    if (addresses.length === 0) {
        container.innerHTML = `
            <div class="address-empty">
                <div class="empty-icon">
                    <i class="fas fa-map-marker-alt"></i>
                </div>
                <h3 class="empty-text">No Addresses Added Yet</h3>
                <p style="color: #999; margin-bottom: 20px;">Add your first delivery address to get started</p>
                <button class="empty-button" onclick="openAddAddressModal()">
                    <i class="fas fa-plus"></i> Add New Address
                </button>
            </div>
        `;
        return;
    }
    
    let html = '<div class="address-list">';
    
    addresses.forEach(address => {
        const isDefault = address.is_default == 1 || address.is_default === true;
        html += `
            <div class="address-card ${isDefault ? 'default' : ''}">
                <div class="address-card-header">
                    <div class="address-card-title">
                        <i class="fas fa-map-pin"></i>
                        ${address.address_line1}
                    </div>
                    ${isDefault ? '<span class="address-badge"><i class="fas fa-star"></i> Default</span>' : ''}
                </div>
                
                <div class="address-details">
                    <div class="address-line">
                        <i class="fas fa-home"></i>
                        <div>
                            <strong>Address:</strong> ${address.address_line1}
                            ${address.landmark ? '<br>' + address.landmark : ''}
                        </div>
                    </div>
                    
                    <div class="address-line">
                        <i class="fas fa-city"></i>
                        <div>
                            <strong>City:</strong> ${address.city}
                        </div>
                    </div>
                    
                    <div class="address-line">
                        <i class="fas fa-envelope"></i>
                        <div>
                            <strong>Postal Code:</strong> ${address.postal_code}
                        </div>
                    </div>
                    
                    ${address.contact_number ? `
                    <div class="address-line">
                        <i class="fas fa-phone"></i>
                        <div>
                            <strong>Contact:</strong> ${address.contact_number}
                        </div>
                    </div>
                    ` : ''}
                </div>
                
                <div class="address-actions-group">
                    <button class="address-btn address-btn-edit" onclick="openEditAddressModal(${address.id})">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                    <button class="address-btn address-btn-delete" onclick="deleteAddress(${address.id})">
                        <i class="fas fa-trash"></i> Delete
                    </button>
                    ${!isDefault ? `
                    <button class="address-btn address-btn-default" onclick="setDefaultAddress(${address.id})">
                        <i class="fas fa-check-circle"></i> Set Default
                    </button>
                    ` : ''}
                </div>
            </div>
        `;
    });
    
    html += '</div>';
    html += `
        <div style="margin-top: 30px; text-align: center;">
            <button class="empty-button" onclick="openAddAddressModal()">
                <i class="fas fa-plus"></i> Add New Address
            </button>
        </div>
    `;
    
    container.innerHTML = html;
}

/**
 * Open add address modal
 */
function openAddAddressModal() {
    currentEditingId = null;
    populateAddressForm(null);
    showModal('addressModal');
    updateModalTitle('Add New Address', 'Add a new delivery address to your account');
}

/**
 * Open edit address modal
 */
function openEditAddressModal(addressId) {
    const address = allAddresses.find(a => a.id == addressId);
    if (!address) return;
    
    currentEditingId = addressId;
    populateAddressForm(address);
    showModal('addressModal');
    updateModalTitle('Edit Address', 'Update your delivery address information');
}

/**
 * Populate address form
 */
function populateAddressForm(address) {
    const form = document.getElementById('addressForm');
    if (!form) return;
    
    if (address) {
        // Parse address_line1 (contains city + state for display)
        document.getElementById('formAddressPostalCode').value = address.postal_code || '';
        document.getElementById('formAddressLine1').value = address.city || '';
        document.getElementById('formAddressLine2').value = address.address_line1 || ''; // Stored house/street details
        document.getElementById('formAddressLandmark').value = address.landmark || '';
        document.getElementById('formAddressContact').value = address.contact_number || '';
        document.getElementById('formIsDefault').checked = address.is_default == 1 || address.is_default === true;
    } else {
        form.reset();
        document.getElementById('formIsDefault').checked = false;
        document.getElementById('formAddressLine1').value = ''; // Clear auto-fill field
        document.getElementById('pincodeValidationIcon').style.display = 'none';
    }
}

/**
 * Save address (add or update)
 */
function saveAddress() {
    const postalCode = document.getElementById('formAddressPostalCode');
    const addressLine1 = document.getElementById('formAddressLine1'); // Auto-filled (city+state)
    const addressLine2 = document.getElementById('formAddressLine2'); // Manual (house/street)
    const landmark = document.getElementById('formAddressLandmark');
    const contact = document.getElementById('formAddressContact');
    const isDefault = document.getElementById('formIsDefault');
    
    // Validate pincode
    if (!postalCode.value.trim()) {
        showFormError('Please enter postal code');
        postalCode.focus();
        return;
    }
    if (!/^\d{6}$/.test(postalCode.value.trim())) {
        showFormError('Postal code must be exactly 6 digits');
        postalCode.focus();
        return;
    }
    
    // Validate auto-filled address line 1 (city+state)
    if (!addressLine1.value.trim()) {
        showFormError('Please enter pincode and select valid area first');
        postalCode.focus();
        return;
    }
    
    // Validate manual address line 2 (house/street)
    if (!addressLine2.value.trim()) {
        showFormError('Please enter your house/flat/street details');
        addressLine2.focus();
        return;
    }
    
    // Validate contact number
    if (contact.value.trim() && !/^\d{10}$/.test(contact.value.trim())) {
        showFormError('Contact number must be exactly 10 digits');
        contact.focus();
        return;
    }
    
    // Contact is required
    if (!contact.value.trim()) {
        showFormError('Contact number is required');
        contact.focus();
        return;
    }
    
    clearFormError();
    
    const submitBtn = document.querySelector('.address-form-buttons .btn-submit');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
    
    // Combine address line 2 and landmark
    const fullAddress = addressLine2.value.trim() + (landmark.value.trim() ? ', ' + landmark.value.trim() : '');
    
    const formData = new FormData();
    formData.append('action', currentEditingId ? 'update' : 'add');
    if (currentEditingId) {
        formData.append('address_id', currentEditingId);
    }
    formData.append('address_line1', fullAddress); // House/street + landmark
    formData.append('landmark', landmark.value.trim()); // Also keep landmark separate for future use
    formData.append('city', addressLine1.value.trim()); // City + state from API
    formData.append('postal_code', postalCode.value.trim());
    formData.append('contact_number', contact.value.trim());
    formData.append('is_default', isDefault.checked ? 1 : 0);
    
    fetch('api_address.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        // Check if response is ok
        if (!response.ok) {
            return response.text().then(text => {
                throw new Error(`HTTP ${response.status}: ${text}`);
            });
        }
        return response.text().then(text => {
            try {
                return JSON.parse(text);
            } catch (e) {
                console.error('Invalid JSON Response:', text);
                throw new Error('Invalid JSON response: ' + text);
            }
        });
    })
    .then(data => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
        
        if (data.success) {
            showSuccessMessage(currentEditingId ? 'Address updated successfully!' : 'Address added successfully!');
            loadAllAddresses();
            hideModal('addressModal');
        } else {
            showFormError(data.message || 'Failed to save address');
        }
    })
    .catch(error => {
        console.error('Error saving address:', error);
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
        showFormError('Error: ' + error.message);
    });
}

/**
 * Delete address
 */
function deleteAddress(addressId) {
    if (!confirm('Are you sure you want to delete this address?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('address_id', addressId);
    
    const card = document.querySelector(`[data-address-id="${addressId}"]`);
    if (card) {
        card.style.opacity = '0.5';
        card.style.pointerEvents = 'none';
    }
    
    fetch('api_address.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccessMessage('Address deleted successfully!');
            loadAllAddresses();
        } else {
            if (card) {
                card.style.opacity = '1';
                card.style.pointerEvents = 'auto';
            }
            showError(document.body, data.message || 'Failed to delete address');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        if (card) {
            card.style.opacity = '1';
            card.style.pointerEvents = 'auto';
        }
        showError(document.body, 'An error occurred while deleting');
    });
}

/**
 * Set default address
 */
function setDefaultAddress(addressId) {
    const formData = new FormData();
    formData.append('action', 'set_default');
    formData.append('address_id', addressId);
    
    const card = document.querySelector(`[data-address-id="${addressId}"]`);
    if (card) {
        card.style.opacity = '0.6';
    }
    
    fetch('api_address.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccessMessage('Default address updated!');
            loadAllAddresses();
        } else {
            if (card) {
                card.style.opacity = '1';
            }
            showError(document.body, data.message || 'Failed to set default address');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        if (card) {
            card.style.opacity = '1';
        }
        showError(document.body, 'An error occurred');
    });
}

/**
 * Setup event listeners
 */
function setupEventListeners() {
    const form = document.getElementById('addressForm');
    if (form) {
        document.getElementById('cancelAddressBtn')?.addEventListener('click', () => {
            hideModal('addressModal');
        });
        
        document.getElementById('submitAddressBtn')?.addEventListener('click', saveAddress);
    }
    
    // Setup default address checkbox hover effect
    const defaultCheckbox = document.getElementById('formIsDefault');
    const defaultWrapper = document.getElementById('defaultAddressWrapper');
    if (defaultCheckbox && defaultWrapper) {
        defaultCheckbox.addEventListener('change', function() {
            if (this.checked) {
                defaultWrapper.style.background = 'linear-gradient(135deg, rgba(228, 7, 84, 0.15), rgba(255, 65, 129, 0.15))';
                defaultWrapper.style.borderColor = '#e40754';
            } else {
                defaultWrapper.style.background = 'linear-gradient(135deg, rgba(228, 7, 84, 0.05), rgba(255, 65, 129, 0.05))';
                defaultWrapper.style.borderColor = 'transparent';
            }
        });
    }
    
    // Close modal by clicking outside
    document.getElementById('addressModal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            hideModal('addressModal');
        }
    });
}

/**
 * Update modal title and subtitle
 */
function updateModalTitle(title, subtitle) {
    const titleEl = document.getElementById('modalAddressTitle');
    const subtitleEl = document.getElementById('modalAddressSubtitle');
    
    if (titleEl) titleEl.textContent = title;
    if (subtitleEl) subtitleEl.textContent = subtitle;
}

/**
 * Show modal
 */
function showModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
}

/**
 * Hide modal
 */
function hideModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

/**
 * Show success popup
 */
function showSuccessPopup(title, message) {
    let popup = document.getElementById('successPopup');
    
    // Create popup if it doesn't exist
    if (!popup) {
        popup = document.createElement('div');
        popup.id = 'successPopup';
        popup.className = 'success-popup';
        popup.innerHTML = `
            <div class="popup-content">
                <div class="popup-icon">
                    <i class="fas fa-check"></i>
                </div>
                <div class="popup-text">
                    <p class="popup-title"></p>
                    <p class="popup-message"></p>
                </div>
                <button class="popup-close" type="button">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        document.body.appendChild(popup);
        
        popup.querySelector('.popup-close').addEventListener('click', function() {
            closeSuccessPopup();
        });
    }
    
    // Update content
    popup.querySelector('.popup-title').textContent = title;
    popup.querySelector('.popup-message').textContent = message;
    
    // Show popup
    popup.classList.add('show');
    
    // Auto-hide after 4 seconds
    setTimeout(() => {
        closeSuccessPopup();
    }, 4000);
}

/**
 * Close success popup
 */
function closeSuccessPopup() {
    const popup = document.getElementById('successPopup');
    if (popup) {
        popup.classList.remove('show');
        setTimeout(() => {
            popup.style.display = 'none';
        }, 500);
    }
}

/**
 * Show success message (updated to use new popup)
 */
function showSuccessMessage(message) {
    showSuccessPopup('Success!', message);
}

/**
 * Show error message
 */
function showError(container, message) {
    const messageDiv = document.createElement('div');
    messageDiv.className = 'address-error';
    messageDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
    
    if (container === document.body) {
        container.insertBefore(messageDiv, container.firstChild);
    } else {
        container.insertBefore(messageDiv, container.firstChild);
    }
    
    setTimeout(() => {
        messageDiv.style.opacity = '0';
        setTimeout(() => messageDiv.remove(), 300);
    }, 5000);
}

/**
 * Show form error
 */
function showFormError(message) {
    const errorDiv = document.getElementById('formErrorMessage');
    if (errorDiv) {
        errorDiv.querySelector('span').textContent = message;
        errorDiv.style.display = 'flex';
        errorDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

/**
 * Clear form error
 */
function clearFormError() {
    const errorDiv = document.getElementById('formErrorMessage');
    if (errorDiv) {
        errorDiv.style.display = 'none';
        errorDiv.querySelector('span').textContent = '';
    }
}

/**
 * Show loading state
 */
function showLoading(container) {
    container.innerHTML = `
        <div class="address-loading">
            <div class="loading-spinner"></div>
            <p>Loading addresses...</p>
        </div>
    `;
}

