// ===== AVIWAY — Kai Collective inspired interactions =====

const API_BASE = 'api.php';

// Footer year
const yearEl = document.getElementById('year');
if (yearEl) yearEl.textContent = new Date().getFullYear();

// Loader: heartbeat then morph to aircraft, then fade
window.addEventListener('load', () => {
  const loader = document.getElementById('loader');
  const heart = document.getElementById('loaderHeart');
  if (!loader || !heart) return;
  const svg = heart.querySelector('svg');
  if (!svg) return;

  // Build an aircraft path on top of the heart
  const plane = document.createElementNS('http://www.w3.org/2000/svg', 'path');
  plane.setAttribute('class', 'plane-path');
  plane.setAttribute('d', 'M10 50 L90 50 M55 30 L90 50 L55 70 M40 50 L30 35 M40 50 L30 65');
  plane.setAttribute('fill', 'none');
  plane.setAttribute('stroke', '#c8102e');
  plane.setAttribute('stroke-width', '3');
  plane.setAttribute('stroke-linecap', 'round');
  plane.setAttribute('stroke-linejoin', 'round');
  plane.style.opacity = '0';
  svg.appendChild(plane);

  setTimeout(() => { loader.classList.add('to-plane'); }, 2600);
  setTimeout(() => { loader.classList.add('done'); }, 3400);
});

// ===== 1. Scroll Reveal Animations =====
const revealElements = document.querySelectorAll('.reveal, .reveal-left, .reveal-right, .reveal-scale, .reveal-stagger');
const revealObserver = new IntersectionObserver((entries) => {
  entries.forEach(entry => {
    if (entry.isIntersecting) {
      entry.target.classList.add('visible');
    }
  });
}, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });
revealElements.forEach(el => revealObserver.observe(el));

// Also observe product and journal elements for backwards compatibility
document.querySelectorAll('.product, .journal-card, .category-tile').forEach(el => {
  if (!el.classList.contains('reveal') && !el.classList.contains('reveal-stagger')) {
    el.classList.add('reveal');
    revealObserver.observe(el);
  }
});

// ===== 2. Mobile Menu =====
const hamburger = document.getElementById('navToggle');
const mobileMenu = document.getElementById('mobileMenu');
const menuOverlay = document.getElementById('menuOverlay');
const closeMenu = document.getElementById('closeMenu');
const mobileLinks = mobileMenu ? mobileMenu.querySelectorAll('a') : [];

function toggleMenu(open) {
  if (mobileMenu) mobileMenu.classList.toggle('open', open);
  if (menuOverlay) menuOverlay.classList.toggle('show', open);
  if (hamburger) hamburger.classList.toggle('active', open);
  document.body.style.overflow = open ? 'hidden' : '';
}

if (hamburger) hamburger.addEventListener('click', () => toggleMenu(true));
if (closeMenu) closeMenu.addEventListener('click', () => toggleMenu(false));
if (menuOverlay) menuOverlay.addEventListener('click', () => toggleMenu(false));

// Close mobile menu when a link is clicked
mobileLinks.forEach(link => {
  link.addEventListener('click', () => toggleMenu(false));
});

// ===== 3. Header scroll effect =====
const header = document.querySelector('.nav');
if (header) {
  window.addEventListener('scroll', () => {
    if (window.scrollY > 40) {
      header.classList.add('scrolled');
    } else {
      header.classList.remove('scrolled');
    }
  });
}

// ===== 4. Cart with badge animation =====
let cartCount = 0;
const cartBadge = document.getElementById('cartBadge');
const cartCountEl = document.querySelector('.cart-count');

document.querySelectorAll('.quick-add').forEach((btn) => {
  btn.addEventListener('click', (e) => {
    e.preventDefault();
    e.stopPropagation();
    cartCount += 1;
    if (cartBadge) {
      cartBadge.textContent = cartCount;
      cartBadge.classList.add('show');
    }
    if (cartCountEl) cartCountEl.textContent = cartCount;

    // Animate button feedback
    const originalText = btn.textContent;
    btn.textContent = 'Added ✓';
    btn.style.background = '#c8102e';
    btn.style.color = '#fff';
    setTimeout(() => {
      btn.textContent = originalText;
      btn.style.background = '';
      btn.style.color = '';
    }, 1200);

    // Show toast
    showToast(`${btn.dataset.product || 'Item'} added to bag`);
  });
});

// ===== 5. Wishlist interaction =====
document.querySelectorAll('.wishlist-btn').forEach((btn) => {
  btn.addEventListener('click', (e) => {
    e.preventDefault();
    e.stopPropagation();
    const isLiked = btn.textContent === '♥';
    btn.textContent = isLiked ? '♡' : '♥';
    btn.style.color = isLiked ? '' : '#c8102e';
    showToast(isLiked ? 'Removed from wishlist' : 'Added to wishlist');
  });
});

// ===== 6. Toast notification system =====
const toast = document.getElementById('toast');
let toastTimeout;

function showToast(message) {
  if (!toast) return;
  toast.textContent = message;
  toast.classList.add('show');
  clearTimeout(toastTimeout);
  toastTimeout = setTimeout(() => {
    toast.classList.remove('show');
  }, 2500);
}

// ===== 7. Newsletter form =====
document.getElementById('newsletterForm')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const emailInput = document.getElementById('newsletterEmail');
  const email = emailInput?.value.trim();
  
  if (email && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    try {
      const response = await fetch(`${API_BASE}?action=newsletter`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email })
      });
      const data = await response.json();
      if (data.success) {
        showToast('Welcome aboard! Check your inbox.');
        if (emailInput) emailInput.value = '';
      } else {
        showToast(data.error || 'Subscription failed');
      }
    } catch (err) {
      showToast('Welcome aboard! Check your inbox.');
      if (emailInput) emailInput.value = '';
    }
  } else {
    showToast('Please enter a valid email address');
  }
});

// ===== 8. Smooth anchor scrolling =====
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
  anchor.addEventListener('click', function(e) {
    const target = document.querySelector(this.getAttribute('href'));
    if (target) {
      e.preventDefault();
      target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      // Close mobile menu if open
      toggleMenu(false);
    }
  });
});

// ===== 9. Add to Cart functionality =====
document.querySelectorAll('.add-to-cart').forEach(btn => {
  btn.addEventListener('click', async () => {
    const productId = btn.dataset.id;
    const productName = btn.dataset.name;
    const price = parseFloat(btn.dataset.price);
    const quantity = 1;

    // Add to local cart
    cartCount += quantity;
    if (cartBadge) {
      cartBadge.textContent = cartCount;
      cartBadge.classList.add('show');
    }
    if (cartCountEl) cartCountEl.textContent = cartCount;

    // Animate button
    const originalText = btn.textContent;
    btn.textContent = 'Added ✓';
    btn.style.background = '#c8102e';
    btn.style.color = '#fff';
    setTimeout(() => {
      btn.textContent = originalText;
      btn.style.background = '';
      btn.style.color = '';
    }, 1200);

    showToast(`${productName} added to bag`);

    // Store in localStorage for cart persistence
    const cart = JSON.parse(localStorage.getItem('aviway_cart') || '[]');
    const existing = cart.find(item => item.id === productId);
    if (existing) {
      existing.quantity += quantity;
    } else {
      cart.push({ id: productId, name: productName, price, quantity });
    }
    localStorage.setItem('aviway_cart', JSON.stringify(cart));
  });
});

// ===== 10. Load cart from localStorage =====
function loadCart() {
  const cart = JSON.parse(localStorage.getItem('aviway_cart') || '[]');
  cartCount = cart.reduce((sum, item) => sum + item.quantity, 0);
  if (cartBadge) {
    cartBadge.textContent = cartCount;
    if (cartCount > 0) cartBadge.classList.add('show');
  }
  if (cartCountEl) cartCountEl.textContent = cartCount;
}

loadCart();

// ===== 11. Fetch and display products dynamically (optional enhancement) =====
async function fetchProducts(category = null) {
  try {
    const url = category ? `${API_BASE}?action=products&category=${encodeURIComponent(category)}` : `${API_BASE}?action=products`;
    const response = await fetch(url);
    const products = await response.json();
    return products;
  } catch (err) {
    console.error('Failed to fetch products:', err);
    return [];
  }
}

// ===== 12. Fetch single product =====
async function fetchProduct(slug) {
  try {
    const response = await fetch(`${API_BASE}?action=product&slug=${encodeURIComponent(slug)}`);
    const product = await response.json();
    return product;
  } catch (err) {
    console.error('Failed to fetch product:', err);
    return null;
  }
}

// ===== 13. Place order =====
async function placeOrder(orderData) {
  try {
    const response = await fetch(`${API_BASE}?action=orders`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(orderData)
    });
    const result = await response.json();
    return result;
  } catch (err) {
    console.error('Failed to place order:', err);
    return { success: false, error: 'Network error' };
  }
}

console.log('AVIWAY — Kai-inspired interactions loaded.');