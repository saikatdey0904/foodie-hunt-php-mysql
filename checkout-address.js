/**
 * Checkout Address Selection JavaScript
 * Handles address selection with confirmation modal for checkout
 */

let selectedAddressId = null;
let allCheckoutAddresses = [];

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    loadCheckoutAddresses();
    setupCheckoutAddressListeners();
});

/**
 * Load all addresses for checkout from database
 */
function loadCheckoutAddresses() {
    const savedAddressesList = document.getElementById('savedAddressesList');
    if (!savedAddressesList) return;
    
    // Show loading state
    savedAddressesList.innerHTML = `
        <div style="text-align: center; padding: 30px 20px; color: #999;">
            <i class="fas fa-spinner fa-spin" style="font-size: 24px; color: #e40754; margin-bottom: 10px; display: block;"></i>
            <p style="margin: 0; font-size: 13px;">Loading your saved addresses...</p>
        </div>
    `;
    
    const formData = new FormData();
    formData.append('action', 'get_all');
    
    fetch('api_address.php', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        if (data.success && data.addresses) {
            allCheckoutAddresses = data.addresses;
            renderCheckoutAddresses(data.addresses);
        } else if (data.addresses && data.addresses.length === 0) {
            // No addresses saved yet
            renderCheckoutAddresses([]);
        } else {
            // Error response
            showAddressLoadError('Could not load addresses. Please refresh the page.');
            console.error('API Error:', data.message || 'Unknown error');
        }
    })
    .catch(error => {
        console.error('Error loading addresses:', error);
        showAddressLoadError('Unable to load addresses. Please refresh the page.');
        
        // Try to load addresses one more time after 2 seconds
        setTimeout(() => {
            if (allCheckoutAddresses.length === 0) {
                console.log('Retrying address load...');
                loadCheckoutAddresses();
            }
        }, 2000);
    });
}

/**
 * Render addresses for checkout
 */
function renderCheckoutAddresses(addresses) {
    const savedAddressesList = document.getElementById('savedAddressesList');
    if (!savedAddressesList) return;
    
    if (addresses.length === 0) {
        savedAddressesList.innerHTML = `
            <div style="text-align: center; padding: 30px 20px; background: #f8f9fa; border-radius: 8px; border: 1px dashed #e0e0e0;">
                <i class="fas fa-map-marker-alt" style="font-size: 32px; color: #ddd; margin-bottom: 15px; display: block;"></i>
                <p style="margin: 0 0 15px 0; font-size: 14px; color: #666; font-weight: 500;">No Saved Addresses Yet</p>
                <p style="margin: 0 0 15px 0; font-size: 13px; color: #999;">Please add a delivery address in your profile to proceed with checkout.</p>
                <a href="profile.php?section=address" style="display: inline-block; background: linear-gradient(135deg, #e40754, #ff6b9d); color: white; padding: 10px 20px; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 600; transition: all 0.3s ease;" 
                   onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 16px rgba(228,7,84,0.35)'"
                   onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none'">
                    <i class="fas fa-plus-circle"></i> Add Address Now
                </a>
            </div>
        `;
        return;
    }
    
    let html = '';
    addresses.forEach(address => {
        html += `
            <div class="saved-address-item checkout-address-card" 
                 data-address-id="${address.id}" 
                 data-address="${address.address_line1}" 
                 data-landmark="${address.landmark || ''}"
                 data-city="${address.city}" 
                 data-pincode="${address.postal_code}"
                 data-contact="${address.contact_number || ''}"
                 onclick="selectCheckoutAddress(${address.id})"
                 style="display: flex; justify-content: space-between; align-items: center; padding: 12px; background: #f5f5f5; border-radius: 8px; border: 2px solid #e0e0e0; transition: all 0.3s ease; cursor: pointer; margin-bottom: 8px;" 
                 onmouseover="
                    this.style.background='#f0f0f0'; 
                    this.style.borderColor='#e40754'; 
                    this.style.boxShadow='0 4px 12px rgba(228, 7, 84, 0.15)';" 
                 onmouseout="
                    this.style.background='#f5f5f5'; 
                    this.style.borderColor='#e0e0e0'; 
                    this.style.boxShadow='none';">
                
                <div style="flex: 1; min-width: 0;">
                    <div style="font-weight: 600; color: #2c3e50; font-size: 13px; margin-bottom: 3px; word-wrap: break-word;">
                        ${address.address_line1}
                    </div>
                    <div style="color: #666; font-size: 11px; word-wrap: break-word;">
                        ${address.city} - ${address.postal_code}
                        ${address.contact_number ? '<span style="color: #999;"> | ' + address.contact_number + '</span>' : ''}
                    </div>
                </div>
                
                <button type="button" class="delivery-here-btn" data-address-id="${address.id}" 
                        onclick="selectCheckoutAddress(${address.id}); event.stopPropagation();"
                        style="background: linear-gradient(135deg, #e40754, #ff6b9d); color: white; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 12px; transition: all 0.3s ease; white-space: nowrap; margin-left: 8px; flex-shrink: 0;">
                    <i class="fas fa-check-circle"></i> Select
                </button>
            </div>
        `;
    });
    
    savedAddressesList.innerHTML = html;
}

/**
 * Select checkout address - opens confirmation modal
 */
function selectCheckoutAddress(addressId) {
    const address = allCheckoutAddresses.find(a => a.id == addressId);
    if (!address) return;
    
    selectedAddressId = addressId;
    
    // Update the confirmation modal with selected address
    updateAddressConfirmationModal(address);
    
    // Show confirmation modal
    showAddressConfirmationModal();
}

/**
 * Update address confirmation modal
 */
function updateAddressConfirmationModal(address) {
    const modal = document.getElementById('addressConfirmationModal');
    if (!modal) return;
    
    const addressDetails = modal.querySelector('.confirmation-address');
    if (addressDetails) {
        addressDetails.innerHTML = `
            <div style="display: flex; align-items: flex-start; gap: 12px;">
                <i class="fas fa-map-marker-alt" style="color: #e40754; font-size: 18px; margin-top: 2px; flex-shrink: 0;"></i>
                <div style="flex: 1;">
                    <div style="font-weight: 600; color: #2c3e50; margin-bottom: 5px;">
                        ${address.address_line1}
                        ${address.landmark ? '<br><span style="font-weight: 400; font-size: 13px; color: #666;">' + address.landmark + '</span>' : ''}
                    </div>
                    <div style="font-size: 13px; color: #666;">
                        📍 ${address.city} - ${address.postal_code}
                    </div>
                    ${address.contact_number ? `
                    <div style="font-size: 13px; color: #666; margin-top: 5px;">
                        📞 ${address.contact_number}
                    </div>
                    ` : ''}
                </div>
            </div>
        `;
    }
}

/**
 * Show address confirmation modal
 */
function showAddressConfirmationModal() {
    const modal = document.getElementById('addressConfirmationModal');
    if (!modal) {
        // Create modal if it doesn't exist
        createAddressConfirmationModal();
        return;
    }
    
    modal.classList.add('active');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

/**
 * Create address confirmation modal
 */
function createAddressConfirmationModal() {
    const modal = document.createElement('div');
    modal.id = 'addressConfirmationModal';
    modal.className = 'address-modal active';
    modal.style.display = 'flex';
    
    modal.innerHTML = `
        <div class="address-modal-content">
            <div class="address-modal-header">
                <h2 class="address-modal-title">
                    <i class="fas fa-map-check" style="color: #e40754; margin-right: 8px;"></i>
                    Confirm Delivery Address
                </h2>
                <button type="button" class="address-modal-close" onclick="hideAddressConfirmationModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="address-modal-body">
                <div class="address-confirmation">
                    <div class="confirmation-title" style="text-align: left; margin-bottom: 15px;">
                        Is this the correct delivery address?
                    </div>
                    
                    <div class="confirmation-address" style="margin: 20px 0; padding: 15px; background: #f8f9fa; border-left: 4px solid #e40754; border-radius: 6px; text-align: left;">
                        <!-- Address will be inserted here -->
                    </div>
                    
                    <div style="background: #fef5f7; border: 1px solid #ffcccc; padding: 12px; border-radius: 6px; margin: 15px 0; font-size: 13px; color: #666; display: flex; gap: 8px; align-items: flex-start;">
                        <i class="fas fa-info-circle" style="color: #e40754; flex-shrink: 0; margin-top: 2px;"></i>
                        <span>We'll deliver your food to this address. Make sure it's correct before confirming.</span>
                    </div>
                    
                    <div style="display: flex; gap: 12px; margin-top: 25px;">
                        <button type="button" class="btn-back" onclick="hideAddressConfirmationModal()" style="flex: 1; padding: 12px; background: white; color: #666; border: 2px solid #e0e0e0; border-radius: 8px; font-weight: 600; font-size: 14px; cursor: pointer; transition: all 0.3s ease;">
                            <i class="fas fa-arrow-left"></i> Change Address
                        </button>
                        <button type="button" class="btn-confirm" onclick="confirmDeliveryAddress()" style="flex: 1; padding: 12px; background: linear-gradient(135deg, #e40754, #ff6b9d); color: white; border: none; border-radius: 8px; font-weight: 600; font-size: 14px; cursor: pointer; transition: all 0.3s ease;">
                            <i class="fas fa-check-circle"></i> Confirm & Continue
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    // Add click outside to close
    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            hideAddressConfirmationModal();
        }
    });
}

/**
 * Hide address confirmation modal
 */
function hideAddressConfirmationModal() {
    const modal = document.getElementById('addressConfirmationModal');
    if (modal) {
        modal.classList.remove('active');
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

/**
 * Confirm delivery address - update main display
 */
function confirmDeliveryAddress() {
    const address = allCheckoutAddresses.find(a => a.id == selectedAddressId);
    if (!address) return;
    
    // Update the main address display
    const addressDisplay = document.getElementById('addressDisplay');
    if (addressDisplay) {
        addressDisplay.innerHTML = '<i class="fas fa-map-pin" style="color: #e40754; margin-right: 8px;"></i><strong style="color: #2c3e50; font-size: 15px;">' + 
            address.address_line1 + 
            (address.landmark ? ', ' + address.landmark : '') +
            ', ' + address.city + ' - ' + address.postal_code + '</strong>';
    }
    
    // Show success message
    showCheckoutAddressSuccess(address.address_line1);
    
    // Close confirmation modal
    hideAddressConfirmationModal();
}

/**
 * Show checkout address success message
 */
function showCheckoutAddressSuccess(addressLine) {
    const messageDiv = document.createElement('div');
    messageDiv.className = 'address-success';
    messageDiv.style.marginBottom = '20px';
    messageDiv.innerHTML = `
        <i class="fas fa-check-circle"></i> 
        <span>Address selected: <strong>${addressLine}</strong></span>
    `;
    
    const addressSection = document.querySelector('.checkout-section');
    if (addressSection) {
        addressSection.insertBefore(messageDiv, addressSection.firstChild);
    }
    
    setTimeout(() => {
        messageDiv.style.opacity = '0';
        setTimeout(() => messageDiv.remove(), 300);
    }, 4000);
}

/**
 * Handle "Select" button clicks on addresses
 */
function setupCheckoutAddressListeners() {
    // Delegate event for dynamically added buttons
    document.addEventListener('click', function(e) {
        if (e.target.closest('.delivery-here-btn')) {
            const btn = e.target.closest('.delivery-here-btn');
            const addressId = parseInt(btn.dataset.addressId);
            selectCheckoutAddress(addressId);
        }
    });
}

/**
 * Show address loading error message
 */
function showAddressLoadError(message) {
    const savedAddressesList = document.getElementById('savedAddressesList');
    if (!savedAddressesList) return;
    
    savedAddressesList.innerHTML = `
        <div style="text-align: center; padding: 30px 20px; background: #fef2f2; border-radius: 8px; border: 1px solid #ffcccc;">
            <i class="fas fa-exclamation-triangle" style="font-size: 32px; color: #e40754; margin-bottom: 15px; display: block;"></i>
            <p style="margin: 0 0 15px 0; font-size: 14px; color: #c60541; font-weight: 500;">Unable to Load Addresses</p>
            <p style="margin: 0 0 15px 0; font-size: 13px; color: #e40754;">${message}</p>
            <button onclick="loadCheckoutAddresses()" style="background: linear-gradient(135deg, #e40754, #ff6b9d); color: white; padding: 10px 20px; border: none; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 600; transition: all 0.3s ease; cursor: pointer;"
               onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 16px rgba(228,7,84,0.35)'"
               onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none'">
                <i class="fas fa-redo"></i> Try Again
            </button>
        </div>
    `;
}

