// Cart Popup Notification JavaScript

/**
 * Show cart notification popup when item is added
 * @param {Object} item - The item object containing id, name, price, image
 */
function showCartPopup(item) {
    // Remove existing popup if any
    const existingPopup = document.querySelector('.cart-popup');
    if (existingPopup) {
        existingPopup.remove();
    }

    // Create popup element
    const popup = document.createElement('div');
    popup.className = 'cart-popup';
    
    const itemImage = item.image ? `uploads/${item.image}` : 'uploads/default-item.png';
    
    popup.innerHTML = `
        <div class="cart-popup-header">
            <div class="cart-popup-icon">
                <i class="fas fa-check"></i>
            </div>
            <div class="cart-popup-title">Added to Cart</div>
        </div>
        
        <div class="cart-popup-content">
            <img src="${itemImage}" alt="${item.name}" class="cart-popup-image" onerror="this.src='uploads/default-item.png'">
            <div class="cart-popup-details">
                <div class="cart-popup-item-name">${item.name}</div>
                <div class="cart-popup-item-price">₹${parseFloat(item.price).toFixed(2)}</div>
            </div>
        </div>
        
        <div class="cart-popup-message">
            <i class="fas fa-check-circle"></i> Item added successfully!
        </div>

        <div class="cart-popup-actions" style="display: flex; gap: 10px; margin-top: 15px; justify-content: center;">
            <button id="checkoutBtn" style="background-color: #e40754; color: white; border: none; padding: 8px 16px; border-radius: 5px; cursor: pointer; font-weight: 600; display: flex; align-items: center; gap: 6px;">
                <i class="fas fa-arrow-right"></i> Go to Checkout
            </button>
        </div>
        
        <div class="cart-popup-progress">
            <div class="cart-popup-progress-bar"></div>
        </div>
    `;
    
    document.body.appendChild(popup);

    // Add click handler for checkout button
    const checkoutBtn = popup.querySelector('#checkoutBtn');
    if (checkoutBtn) {
        checkoutBtn.addEventListener('click', function(e) {
            e.preventDefault();
            window.location.href = 'checkout.php';
        });
    }
    
    // Remove popup after 4 seconds (increased from 2 to give time for checkout button)
    setTimeout(() => {
        if (popup && popup.parentNode) {
            popup.classList.add('removing');
            setTimeout(() => {
                if (popup && popup.parentNode) {
                    popup.remove();
                }
            }, 400);
        }
    }, 4000);
}

/**
 * Add item to cart via AJAX
 * @param {number} itemId - The menu item ID
 * @param {string} itemName - The menu item name
 * @param {number} itemPrice - The menu item price
 * @param {string} itemImage - The menu item image filename
 */
function addToCartAJAX(itemId, itemName, itemPrice, itemImage) {
    fetch('add_to_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            item_id: itemId,
            name: itemName,
            price: itemPrice,
            image: itemImage
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show the popup
            showCartPopup({
                name: itemName,
                price: itemPrice,
                image: itemImage
            });
            
            // Update cart badge
            updateCartBadge();
        } else {
            console.error('Error adding to cart:', data.message);
        }
    })
    .catch(error => {
        console.error('AJAX Error:', error);
    });
}

/**
 * Update the cart badge count in navbar
 */
function updateCartBadge() {
    fetch('get_cart_count.php')
        .then(response => response.json())
        .then(data => {
            const cartBadge = document.getElementById('cartBadge');
            if (cartBadge) {
                const oldCount = parseInt(cartBadge.textContent) || 0;
                const newCount = data.count || 0;
                
                cartBadge.textContent = newCount;
                
                // Trigger animation when count changes
                if (newCount > oldCount && newCount > 0) {
                    // Reset animation
                    cartBadge.style.animation = 'none';
                    setTimeout(() => {
                        cartBadge.style.animation = '';
                    }, 10);
                }
                
                // Ensure badge is visible
                if (newCount > 0) {
                    cartBadge.style.display = 'flex';
                    cartBadge.style.visibility = 'visible';
                } else {
                    cartBadge.style.display = 'flex';
                    cartBadge.style.visibility = 'visible';
                    cartBadge.style.opacity = '0.6';
                }
            }
        })
        .catch(error => console.error('Error updating cart badge:', error));
}

// Initialize cart badge on page load
document.addEventListener('DOMContentLoaded', function() {
    updateCartBadge();
    
    // Also update badge periodically as fallback
    setInterval(updateCartBadge, 1000);
});

