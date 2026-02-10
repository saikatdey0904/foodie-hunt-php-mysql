// navbar.js - Navbar JavaScript Functionality

document.addEventListener('DOMContentLoaded', function() {
    // ==================== HAMBURGER MENU ==================== //
    const hamburgerBtn = document.getElementById('hamburgerBtn');
    const navbarCenter = document.querySelector('.navbar-center');

    if (hamburgerBtn) {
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
    }

    // ==================== ACTIVE NAV LINK ==================== //
    function setActiveNavLink() {
        const currentHash = window.location.hash || '';
        const path = window.location.pathname.split('/').pop();
        document.querySelectorAll('.nav-link').forEach(link => {
            link.classList.remove('active');
            const href = link.getAttribute('href');
            // Match hash links (single-page) or full page links like my_orders.php
            if (href === currentHash || href === path || (href === '' && path === 'index.php')) {
                link.classList.add('active');
            }
        });
    }

    window.addEventListener('hashchange', setActiveNavLink);
    setActiveNavLink();

    // Prepare navMenu reference (underline disabled)
    const navMenu = document.querySelector('.nav-menu');

    // If on index page, enable section scroll spy using IntersectionObserver
    const sectionLinks = Array.from(document.querySelectorAll('.nav-menu .nav-link')).filter(l => l.getAttribute('href') && l.getAttribute('href').startsWith('#'));
    const sections = sectionLinks.map(l => document.querySelector(l.getAttribute('href'))).filter(Boolean);
    if (sections.length > 0) {
        // Use several thresholds to get better intersection updates, and a looser rootMargin
        const observerOptions = { root: null, rootMargin: '-20% 0px -40% 0px', threshold: [0, 0.25, 0.5, 0.75] };
        const io = new IntersectionObserver((entries) => {
            // Prefer an intersecting entry with highest intersectionRatio
            let visible = entries.filter(e => e.isIntersecting).sort((a,b) => b.intersectionRatio - a.intersectionRatio)[0];
            // If none intersecting, pick the entry whose top is closest to viewport top
            if (!visible) {
                visible = entries.sort((a,b) => Math.abs(a.boundingClientRect.top) - Math.abs(b.boundingClientRect.top))[0];
            }
            if (visible) {
                const id = visible.target.id ? `#${visible.target.id}` : null;
                document.querySelectorAll('.nav-link').forEach(link => link.classList.remove('active'));
                if (id) {
                    const activeLink = document.querySelector(`.nav-link[href="${id}"]`);
                    if (activeLink) {
                        activeLink.classList.add('active');
                    }
                }
            }
        }, observerOptions);

        sections.forEach(s => io.observe(s));

        // Fallback on scroll using requestAnimationFrame to pick the nearest section center
        let ticking = false;
        function onScrollSpy() {
            if (ticking) return;
            ticking = true;
            window.requestAnimationFrame(() => {
                const viewportCenter = window.innerHeight / 2;
                let closest = null;
                let closestDist = Infinity;
                sections.forEach(sec => {
                    const rect = sec.getBoundingClientRect();
                    const secCenter = rect.top + rect.height / 2;
                    const dist = Math.abs(secCenter - viewportCenter);
                    if (dist < closestDist) {
                        closestDist = dist;
                        closest = sec;
                    }
                });
                if (closest) {
                    const id = `#${closest.id}`;
                    document.querySelectorAll('.nav-link').forEach(link => link.classList.remove('active'));
                    const activeLink = document.querySelector(`.nav-link[href="${id}"]`);
                    if (activeLink) {
                        activeLink.classList.add('active');
                    }
                }
                ticking = false;
            });
        }

        window.addEventListener('scroll', onScrollSpy, { passive: true });

        // set initial underline position
        const initialActive = document.querySelector('.nav-link.active') || document.querySelector('.nav-link[href="#home"]');
        if (initialActive) moveUnderlineTo(initialActive);

        // reposition on resize
        window.addEventListener('resize', () => {
            const active = document.querySelector('.nav-link.active');
            if (active) moveUnderlineTo(active);
        });
    } else {
        // No sections (site pages) — position underline under active link if present
        const activeLink = document.querySelector('.nav-link.active');
        if (activeLink) moveUnderlineTo(activeLink);
        window.addEventListener('resize', () => moveUnderlineTo(document.querySelector('.nav-link.active')));
    }

    // ==================== NAVBAR SCROLL EFFECT ==================== //
    const mainHeader = document.querySelector('.main-header');
    if (mainHeader) {
        window.addEventListener('scroll', () => {
            if (window.scrollY > 10) {
                mainHeader.classList.add('scrolled');
            } else {
                mainHeader.classList.remove('scrolled');
            }
        });
    }

    // ==================== CART BADGE UPDATE ==================== //
    let lastCartCount = 0;
    
    function updateCartBadge() {
        // Fetch cart count from server
        fetch('get_cart_count.php')
            .then(response => response.json())
            .then(data => {
                const cartBadge = document.getElementById('cartBadge');
                if (cartBadge) {
                    const newCount = data.count || 0;
                    const oldCount = parseInt(cartBadge.textContent) || 0;
                    
                    // Update badge text
                    cartBadge.textContent = newCount;
                    
                    // Trigger animation if count changed
                    if (newCount !== oldCount && newCount > 0) {
                        // Remove and re-add class to trigger animation
                        cartBadge.style.animation = 'none';
                        setTimeout(() => {
                            cartBadge.style.animation = '';
                        }, 10);
                    }
                    
                    // Update badge visibility
                    if (newCount > 0) {
                        cartBadge.style.display = 'flex';
                        cartBadge.style.visibility = 'visible';
                        cartBadge.style.opacity = '1';
                    } else {
                        cartBadge.style.display = 'flex';
                        cartBadge.style.visibility = 'visible';
                        cartBadge.style.opacity = '0.6';
                    }
                    
                    lastCartCount = newCount;
                }
            })
            .catch(error => {
                console.error('Error updating cart badge:', error);
            });
    }

    // Update cart badge on page load immediately
    updateCartBadge();
    
    // Update cart badge periodically (every 500ms for faster response)
    const badgeUpdateInterval = setInterval(updateCartBadge, 500);
    
    // Update badge when visibility changes (tab comes to focus)
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            updateCartBadge();
        }
    });
    
    // Add hover tooltip to cart button
    const cartBtn = document.querySelector('.cart-btn');
    if (cartBtn) {
        cartBtn.addEventListener('mouseenter', function() {
            const badge = document.getElementById('cartBadge');
            const count = parseInt(badge.textContent) || 0;
            if (count > 0) {
                // Remove existing tooltip
                const existingTooltip = this.querySelector('.cart-tooltip');
                if (existingTooltip) {
                    existingTooltip.remove();
                }
                
                const tooltip = document.createElement('div');
                tooltip.className = 'cart-tooltip';
                tooltip.textContent = `${count} item${count !== 1 ? 's' : ''} in cart`;
                tooltip.style.cssText = `
                    position: absolute;
                    bottom: -38px;
                    right: 0;
                    background: linear-gradient(135deg, #e40754, #ff5580);
                    color: white;
                    padding: 8px 14px;
                    border-radius: 6px;
                    font-size: 12px;
                    font-weight: 600;
                    white-space: nowrap;
                    z-index: 1000;
                    pointer-events: none;
                    animation: tooltipFadeIn 0.3s ease-out;
                    box-shadow: 0 4px 12px rgba(228, 7, 84, 0.3);
                `;
                
                // Create style for animation if not exists
                if (!document.getElementById('tooltipStyle')) {
                    const style = document.createElement('style');
                    style.id = 'tooltipStyle';
                    style.textContent = `
                        @keyframes tooltipFadeIn {
                            from {
                                opacity: 0;
                                transform: translateY(-8px);
                            }
                            to {
                                opacity: 1;
                                transform: translateY(0);
                            }
                        }
                    `;
                    document.head.appendChild(style);
                }
                
                this.style.position = 'relative';
                this.appendChild(tooltip);
            }
        });
        
        cartBtn.addEventListener('mouseleave', function() {
            const tooltip = this.querySelector('.cart-tooltip');
            if (tooltip) {
                tooltip.remove();
            }
        });
    }
    
    window.addEventListener('storage', updateCartBadge);

    // ==================== PROFILE DROPDOWN ==================== //
    const profileBtn = document.getElementById('profileBtn');
    const profileDropdown = document.getElementById('profileDropdown');

    if (profileBtn && profileDropdown) {
        profileBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            profileDropdown.style.display = 
                profileDropdown.style.display === 'block' ? 'none' : 'block';
        });

        document.addEventListener('click', () => {
            profileDropdown.style.display = 'none';
        });

        profileDropdown.addEventListener('click', (e) => {
            e.stopPropagation();
        });
    }

    // ==================== SEARCH FUNCTIONALITY ==================== //
    const menuSearch = document.getElementById('menuSearch');
    const searchSuggestions = document.getElementById('searchSuggestions');

    if (menuSearch) {
        menuSearch.addEventListener('input', async function() {
            const query = this.value.toLowerCase();

            if (query.length < 2) {
                searchSuggestions.style.display = 'none';
                return;
            }

            try {
                const response = await fetch(`api_pincode.php?search=${encodeURIComponent(query)}`);
                const data = await response.json();

                if (data.length > 0) {
                    searchSuggestions.innerHTML = data.map(item => `
                        <div class="search-suggestion-item" style="padding: 10px 15px; border-bottom: 1px solid #f0f0f0; cursor: pointer; transition: background 0.2s ease;">
                            <div style="font-weight: 500; color: #333;">${item.name}</div>
                            <div style="font-size: 12px; color: #999;">₹${item.price}</div>
                        </div>
                    `).join('');
                    searchSuggestions.style.display = 'block';

                    document.querySelectorAll('.search-suggestion-item').forEach(item => {
                        item.addEventListener('click', function() {
                            const name = this.querySelector('div').textContent;
                            menuSearch.value = name;
                            searchSuggestions.style.display = 'none';
                        });
                    });
                } else {
                    searchSuggestions.innerHTML = '<div style="padding: 15px; text-align: center; color: #999;">No items found</div>';
                    searchSuggestions.style.display = 'block';
                }
            } catch (error) {
                console.error('Search error:', error);
            }
        });

        document.addEventListener('click', (e) => {
            if (e.target !== menuSearch && !searchSuggestions.contains(e.target)) {
                searchSuggestions.style.display = 'none';
            }
        });
    }
});
