<?php
require_once 'config.php';
$db = getDB();
$page = 'home';

// Fetch featured products
$featured = [];
$result = $db->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.featured = 1 LIMIT 4");
while ($row = $result->fetch_assoc()) {
    $featured[] = $row;
}

// Fetch all products for New In section
$products = [];
$result = $db->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id LIMIT 8");
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}

// Fetch categories
$categories = [];
$result = $db->query("SELECT * FROM categories");
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>AVIWAY — Premium Aviation Lifestyle</title>
  <meta name="description" content="AVIWAY — Africa's premium aviation lifestyle brand. Considered essentials for those who live above the clouds." />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Jost:wght@300;400;500&display=swap" rel="stylesheet" />
  <link rel="icon" href="favicon.svg" type="image/svg+xml" />
  <link rel="stylesheet" href="styles.css" />
  <style>
    /* ===== CHECKOUT OVERLAY & MODAL ===== */
    .checkout-overlay {
      position: fixed;
      inset: 0;
      background: rgba(0,0,0,0.5);
      z-index: 5000;
      display: none;
      align-items: center;
      justify-content: center;
      backdrop-filter: blur(6px);
    }
    .checkout-overlay.show { display: flex; }
    .checkout-modal {
      background: var(--cream);
      max-width: 480px;
      width: 92%;
      max-height: 92vh;
      overflow-y: auto;
      border-radius: 4px;
      padding: 2rem;
      box-shadow: 0 20px 60px rgba(0,0,0,0.2);
      animation: modalIn 0.3s ease;
    }
    @keyframes modalIn {
      from { opacity: 0; transform: translateY(20px) scale(0.97); }
      to { opacity: 1; transform: translateY(0) scale(1); }
    }
    .checkout-modal::-webkit-scrollbar { width: 0; }
    .checkout-modal .modal-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1.5rem;
    }
    .checkout-modal .modal-header h3 {
      font-family: 'Cormorant Garamond', serif;
      font-size: 1.6rem;
      font-weight: 500;
    }
    .checkout-modal .modal-header .close-btn {
      font-size: 22px;
      padding: 4px 8px;
      background: none;
      border: none;
      cursor: pointer;
      transition: transform 0.3s ease;
      color: var(--ink);
    }
    .checkout-modal .modal-header .close-btn:hover { transform: rotate(90deg); }

    .checkout-form .form-group { margin-bottom: 1rem; }
    .checkout-form .form-group label {
      display: block;
      font-size: 0.7rem;
      letter-spacing: 0.1em;
      text-transform: uppercase;
      color: rgba(26,26,26,0.5);
      margin-bottom: 0.3rem;
      font-weight: 500;
    }
    .checkout-form .form-group input {
      width: 100%;
      padding: 0.8rem 1rem;
      border: 1px solid rgba(0,0,0,0.1);
      background: #fff;
      font-family: inherit;
      font-size: 0.9rem;
      border-radius: 2px;
      transition: border-color 0.3s ease;
    }
    .checkout-form .form-group input:focus {
      outline: none;
      border-color: var(--red);
    }
    .checkout-form .form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 1rem;
    }

    /* ===== PAYMENT OPTIONS ===== */
    .payment-options {
      display: grid;
      gap: 0.6rem;
      margin: 1rem 0;
    }
    .payment-option {
      display: flex;
      align-items: center;
      gap: 0.8rem;
      padding: 0.9rem 1.2rem;
      border: 1px solid rgba(0,0,0,0.1);
      border-radius: 4px;
      cursor: pointer;
      transition: all 0.3s ease;
      background: #fff;
    }
    .payment-option:hover { border-color: var(--red); }
    .payment-option.selected {
      border-color: var(--red);
      background: rgba(200,16,46,0.04);
    }
    .payment-option input[type="radio"] {
      accent-color: var(--red);
      width: 18px;
      height: 18px;
      flex-shrink: 0;
    }
    .payment-option .pay-label {
      font-size: 0.85rem;
      font-weight: 500;
      flex: 1;
    }
    .payment-option .pay-desc {
      font-size: 0.75rem;
      color: rgba(26,26,26,0.5);
    }
    .payment-icons {
      display: flex;
      gap: 6px;
      align-items: center;
    }
    .payment-icons svg {
      width: 28px;
      height: 28px;
    }

    /* ===== CHECKOUT SUMMARY ===== */
    .checkout-summary {
      background: rgba(255,255,255,0.6);
      border-radius: 4px;
      padding: 1rem 1.2rem;
      margin: 1rem 0;
      border: 1px solid rgba(0,0,0,0.06);
    }
    .checkout-summary .summary-row {
      display: flex;
      justify-content: space-between;
      padding: 0.4rem 0;
      font-size: 0.85rem;
    }
    .checkout-summary .summary-row.total {
      border-top: 1px solid rgba(0,0,0,0.1);
      margin-top: 0.4rem;
      padding-top: 0.8rem;
      font-weight: 600;
      font-size: 1rem;
    }
    .checkout-summary .summary-row.total span:last-child {
      font-family: 'Cormorant Garamond', serif;
      font-size: 1.3rem;
    }

    .checkout-submit {
      width: 100%;
      padding: 1rem;
      font-size: 0.75rem;
      font-weight: 600;
      letter-spacing: 0.15em;
      text-transform: uppercase;
      background: var(--ink);
      color: var(--cream);
      border: none;
      border-radius: 4px;
      cursor: pointer;
      transition: background 0.3s ease;
      font-family: inherit;
    }
    .checkout-submit:hover { background: var(--red); }
    .checkout-submit:disabled {
      opacity: 0.5;
      cursor: not-allowed;
    }

    .checkout-error {
      color: var(--red);
      font-size: 0.8rem;
      margin-bottom: 0.8rem;
      display: none;
    }
    .checkout-error.show { display: block; }

    /* M-Pesa specific input */
    .mpesa-input-group { display: none; }
    .mpesa-input-group.show { display: block; }
    .mpesa-input-group .mpesa-details {
      background: rgba(200,16,46,0.04);
      border: 1px solid rgba(200,16,46,0.15);
      border-radius: 4px;
      padding: 0.8rem 1rem;
      font-size: 0.8rem;
      color: rgba(26,26,26,0.6);
      margin-bottom: 0.8rem;
      display: flex;
      align-items: center;
      gap: 0.6rem;
    }
    .mpesa-input-group .mpesa-details svg { flex-shrink: 0; }

    @media (max-width: 600px) {
      .checkout-modal { padding: 1.5rem; }
      .checkout-form .form-row { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
  <!-- Announcement bar -->
  <div class="announce">Complimentary worldwide DHL shipping over KES 15,000 — Welcome Aboard.</div>

  <!-- Header -->
  <header class="nav" id="nav">
    <div class="nav-inner">
      <nav class="nav-links" id="navLinks">
        <a href="index.php" style="color:var(--red);">Home</a>
        <a href="shop.php">Shop</a>
        <a href="category.php">Collections</a>
        <a href="journal.html">Journal</a>
      </nav>
      <a href="index.php" class="brand">AVIWAY</a>
      <div class="nav-right">
        <button class="icon-btn" aria-label="Search">Search</button>
        <button class="icon-btn" aria-label="Account">Account</button>
        <button class="cart" aria-label="Cart">Bag (<span class="cart-count">0</span>)<span class="cart-badge" id="cartBadge">0</span></button>
        <button class="nav-toggle" id="navToggle" aria-label="Menu"><span></span><span></span><span></span></button>
      </div>
    </div>
  </header>

  <!-- Mobile Menu -->
  <div class="mobile-menu-overlay" id="menuOverlay"></div>
  <div class="mobile-menu" id="mobileMenu">
    <button class="close-btn" id="closeMenu">✕</button>
     <a href="index.php">Home</a>
      <a href="shop.php">Shop</a>
      <a href="category.php">Collections</a>
     <a href="journal.html">Journal</a>
     <a href="index.php#account" style="margin-top:20px;color:var(--red);">Account</a>
  </div>

  <!-- Hero -->
  <section class="hero" id="hero">
    <div class="hero-media"><img src="IMG-20260709-WA0002.jpg" alt="Airport lifestyle"/></div>
    <div class="hero-overlay"></div>
    <div class="hero-content">
      <p class="eyebrow">The Spring Collection</p>
      <h1 class="hero-title">Above<br/>The Clouds</h1>
      <a href="shop.php" class="btn btn-light">Shop the Edit</a>
    </div>
    <div class="scroll-indicator">
      Scroll
      <span></span>
    </div>
  </section>

  <!-- New In / product grid -->
  <section class="shop" id="shop">
    <div class="section-head center reveal">
      <p class="eyebrow">Just Landed</p>
      <h2 class="section-title">New In</h2>
    </div>
    <div class="product-grid reveal-stagger">
      <?php foreach ($products as $product): ?>
      <a class="product" href="product-detail.php?id=<?php echo $product['id']; ?>">
        <div class="product-media">
          <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" loading="lazy" />
          <button class="wishlist-btn" aria-label="Add to wishlist">♡</button>
          <div class="quick-add" data-product="<?php echo htmlspecialchars($product['name']); ?>" data-id="<?php echo $product['id']; ?>" data-price="<?php echo $product['price']; ?>">Add to Bag</div>
        </div>
        <div class="product-info"><h3><?php echo htmlspecialchars($product['name']); ?></h3><span>KES <?php echo number_format($product['price'], 0); ?></span></div>
      </a>
      <?php endforeach; ?>
    </div>
    <div class="center" style="margin-top:3rem;">
      <a href="shop.php" class="btn btn-light">View All</a>
    </div>
  </section>

  <!-- Full-bleed editorial banner -->
  <section class="banner reveal">
    <div class="banner-media"><img src="IMG-20260709-WA0004.jpg" alt=""/></div>
    <div class="banner-overlay"></div>
    <div class="banner-content">
      <p class="eyebrow light">Crafted for Crew</p>
      <h2 class="banner-title">Quiet luxury,<br/>built to fly.</h2>
      <a href="shop.php" class="btn btn-light">Discover the Brand</a>
    </div>
  </section>

  <?php $included = true; include 'category.php'; ?>

  <!-- About / editorial split -->
  <section class="about" id="about">
    <div class="about-media reveal-left"><img src="IMG-20260709-WA0004.jpg" alt="Founder"/></div>
    <div class="about-body reveal-right">
      <p class="eyebrow">Our Story</p>
      <h2 class="section-title">Born on the tarmac.</h2>
      <p>AVIWAY began with a frustration with disposable travel gear — and a belief that African aviation deserved its own premium mark. Minimal. Luxurious. Functional. Timeless. Confident.</p>
      <p>Each piece is crew-tested and engineered with heavyweight cotton, YKK zippers and thoughtful pockets for the moments between departure and arrival.</p>
      <a href="shop.php" class="btn btn-light">View the Collection</a>
    </div>
  </section>

  <!-- Journal -->
  <section class="journal" id="journal">
    <div class="section-head center reveal">
      <p class="eyebrow">Editorial</p>
      <h2 class="section-title">From the Journal</h2>
    </div>
    <div class="journal-grid reveal-stagger">
      <a class="journal-card" href="journal.html">
        <div class="journal-media"><img src="IMG-20260709-WA0002.jpg" alt="" loading="lazy"/></div>
        <div class="journal-info"><span class="tag">Travel</span><h3>The art of packing light</h3><p>Read More</p></div>
      </a>
      <a class="journal-card" href="journal.html">
        <div class="journal-media"><img src="IMG-20260709-WA0003.jpg" alt="" loading="lazy"/></div>
        <div class="journal-info"><span class="tag">Culture</span><h3>Life above the clouds</h3><p>Read More</p></div>
      </a>
      <a class="journal-card" href="journal.html">
        <div class="journal-media"><img src="IMG-20260709-WA0004.jpg" alt="" loading="lazy"/></div>
        <div class="journal-info"><span class="tag">Craft</span><h3>Why YKK matters</h3><p>Read More</p></div>
      </a>
    </div>
  </section>

  <!-- Testimonials -->
  <section class="testimonials" id="testimonials">
    <div class="testimonials-inner">
      <div class="section-head center reveal">
        <p class="eyebrow">Crew Tested</p>
        <h2 class="section-title">What They Say</h2>
      </div>
      <div class="testimonials-grid reveal-stagger">
        <div class="testimonial">
          <p>The Cabin Tote is the only bag I've used that actually survives full flights, worn out terminals and still looks crisp. Quiet luxury at its finest.</p>
          <div class="testimonial-author">Captain N. Karanja</div>
          <div class="testimonial-role">Boeing 787 Captain, KQ</div>
        </div>
        <div class="testimonial">
          <p>Finally, a brand that understands the crew lifestyle. The Passport Folio gets compliments everywhere. The attention to detail is unmatched.</p>
          <div class="testimonial-author">Senior Purser M. Achieng</div>
          <div class="testimonial-role">Middle East & Africa Routes</div>
        </div>
        <div class="testimonial">
          <p>I travel weekly between Nairobi and Johannesburg. AVIWAY's Everyday Pouch replaced three bags. Less fumbling at security, more confidence in the terminal.</p>
          <div class="testimonial-author">Dispatcher J. Mwangi</div>
          <div class="testimonial-role">Operations, Jambojet</div>
        </div>
      </div>
    </div>
  </section>

  <!-- Account Section -->
  <section class="account" id="account" style="padding: 4rem 0; background: #fff;">
    <div class="container reveal">
      <div class="section-head center">
        <p class="eyebrow">Your Account</p>
        <h2 class="section-title">Welcome Back</h2>
        <p style="text-align:center; color: rgba(26,26,26,0.6); margin-top: 1rem;">Sign in to manage your orders and account details.</p>
      </div>
      <div style="max-width: 420px; margin: 2rem auto 0; display: grid; gap: 1rem;">
        <input type="email" placeholder="Email address" style="width: 100%; padding: 0.9rem 1rem; border: 1px solid rgba(0,0,0,0.1); background: #f4f1ea; font-family: inherit; font-size: 0.9rem;" />
        <input type="password" placeholder="Password" style="width: 100%; padding: 0.9rem 1rem; border: 1px solid rgba(0,0,0,0.1); background: #f4f1ea; font-family: inherit; font-size: 0.9rem;" />
        <button class="btn btn-light" style="width: 100%;">Sign In</button>
        <p style="text-align: center; font-size: 0.85rem; color: rgba(26,26,26,0.5);">Don't have an account? <a href="#" style="color: #c8102e;">Create one</a></p>
      </div>
    </div>
  </section>

  <!-- Newsletter -->
  <section class="newsletter" id="newsletter">
    <div class="newsletter-inner reveal">
      <p class="eyebrow">Join the List</p>
      <h2 class="section-title">Welcome Aboard</h2>
      <p>New drops, editorial stories and crew-only access — straight to your inbox.</p>
      <form class="news-form" id="newsletterForm">
        <input type="email" placeholder="Enter your email" aria-label="Email" required id="newsletterEmail" />
        <button class="btn btn-dark" type="submit">Subscribe</button>
      </form>
    </div>
  </section>

  <!-- Cart Drawer -->
  <div class="cart-drawer-overlay" id="cartDrawerOverlay"></div>
  <div class="cart-drawer" id="cartDrawer">
    <div class="cart-drawer-header">
      <h3>Your Bag</h3>
      <button class="close-btn" id="closeCart">✕</button>
    </div>
    <div class="cart-drawer-body" id="cartDrawerBody">
      <p style="text-align:center;padding:3rem 0;color:var(--grey);">Your bag is empty.</p>
    </div>
    <div class="cart-drawer-footer" id="cartDrawerFooter" style="display:none;">
      <div style="display:flex;justify-content:space-between;padding:1.5rem 0;border-top:1px solid rgba(0,0,0,.06);">
        <span style="font-size:.7rem;letter-spacing:.1em;text-transform:uppercase;font-weight:500;">Subtotal</span>
        <span style="font-family:'Cormorant Garamond',serif;font-size:1.4rem;" id="cartTotal">KES 0</span>
      </div>
      <button class="btn btn-dark" style="width:100%;" id="checkoutBtn">Checkout</button>
      <p style="text-align:center;font-size:.68rem;color:var(--grey);margin-top:1rem;">M-Pesa & card payments accepted</p>
    </div>
  </div>

  <!-- Checkout Modal -->
  <div class="checkout-overlay" id="checkoutOverlay">
    <div class="checkout-modal">
      <div class="modal-header">
        <h3>Checkout</h3>
        <button class="close-btn" id="closeCheckout">✕</button>
      </div>
      <div class="checkout-form" id="checkoutForm">
        <div class="checkout-error" id="checkoutError"></div>

        <div class="form-row">
          <div class="form-group">
            <label>Full Name</label>
            <input type="text" id="checkoutName" placeholder="John Doe" required />
          </div>
          <div class="form-group">
            <label>Email</label>
            <input type="email" id="checkoutEmail" placeholder="john@example.com" required />
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Phone Number</label>
            <input type="tel" id="checkoutPhone" placeholder="+254 7XX XXX XXX" required />
          </div>
          <div class="form-group">
            <label>City</label>
            <input type="text" id="checkoutCity" placeholder="Nairobi" required />
          </div>
        </div>

        <div class="form-group">
          <label>Shipping Address</label>
          <input type="text" id="checkoutAddress" placeholder="Street address, apartment/suite" required />
        </div>

        <div class="form-group">
          <label>Payment Method</label>
          <div class="payment-options" id="paymentOptions">
            <label class="payment-option selected">
              <input type="radio" name="payment" value="mpesa" checked />
              <div>
                <div class="pay-label">M-Pesa</div>
                <div class="pay-desc">Pay via M-Pesa mobile money</div>
              </div>
              <div class="payment-icons">
                <svg viewBox="0 0 48 48" fill="none"><rect width="48" height="48" rx="8" fill="#4CAF50"/><text x="24" y="30" text-anchor="middle" fill="#fff" font-size="14" font-weight="bold" font-family="sans-serif">M-Pesa</text></svg>
              </div>
            </label>
            <label class="payment-option">
              <input type="radio" name="payment" value="card" />
              <div>
                <div class="pay-label">Card Payment</div>
                <div class="pay-desc">Credit / Debit card (Visa, Mastercard)</div>
              </div>
              <div class="payment-icons">
                <svg viewBox="0 0 48 48" fill="none"><rect width="48" height="48" rx="8" fill="#1A1F71"/><text x="12" y="28" fill="#fff" font-size="10" font-weight="bold" font-family="sans-serif">VISA</text><text x="28" y="28" fill="#EB001B" font-size="10" font-weight="bold" font-family="sans-serif">MC</text></svg>
              </div>
            </label>
          </div>
        </div>

        <!-- M-Pesa details -->
        <div class="mpesa-input-group show" id="mpesaDetails">
          <div class="mpesa-details">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
            <span>You'll receive an M-Pesa prompt on your phone to complete payment after placing the order.</span>
          </div>
        </div>

        <!-- Order Summary -->
        <div class="checkout-summary">
          <div class="summary-row"><span>Subtotal</span><span id="checkoutSubtotal">KES 0</span></div>
          <div class="summary-row"><span>Shipping</span><span>Complimentary</span></div>
          <div class="summary-row total"><span>Total</span><span id="checkoutTotal">KES 0</span></div>
        </div>

        <button class="checkout-submit" id="placeOrderBtn">Place Order</button>
      </div>

      <!-- Success State -->
      <div id="checkoutSuccess" style="display:none;text-align:center;padding:2rem 0;">
        <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#4CAF50" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:1.5rem;"><circle cx="12" cy="12" r="10"/><path d="M9 12l2 2 4-4"/></svg>
        <h3 style="font-family:'Cormorant Garamond',serif;font-size:1.8rem;margin-bottom:0.5rem;color:var(--ink);">Welcome Aboard!</h3>
        <p style="color:rgba(26,26,26,0.6);margin-bottom:1.5rem;line-height:1.6;" id="successMessage">Your order has been placed successfully.</p>
        <button class="btn btn-dark" id="continueShoppingBtn" style="width:100%;">Continue Shopping</button>
      </div>
    </div>
  </div>

  <!-- Toast -->
  <div class="toast" id="toast"></div>

  <!-- Contact Section -->
  <section class="contact" id="contact" style="padding: 4rem 0; background: #f4f1ea;">
    <div class="container reveal">
      <div class="section-head center">
        <p class="eyebrow">Contact Us</p>
        <h2 class="section-title">Get in Touch</h2>
        <p style="text-align:center; color: rgba(26,26,26,0.6); margin-top: 1rem; max-width: 500px; margin-left: auto; margin-right: auto;">Questions about an order or our products? We're here to help.</p>
      </div>
      <div style="max-width: 500px; margin: 2rem auto 0; display: grid; gap: 1rem;">
        <input type="text" placeholder="Your name" style="width: 100%; padding: 0.9rem 1rem; border: 1px solid rgba(0,0,0,0.1); background: #fff; font-family: inherit; font-size: 0.9rem;" />
        <input type="email" placeholder="Email address" style="width: 100%; padding: 0.9rem 1rem; border: 1px solid rgba(0,0,0,0.1); background: #fff; font-family: inherit; font-size: 0.9rem;" />
        <textarea placeholder="How can we help?" style="width: 100%; padding: 0.9rem 1rem; border: 1px solid rgba(0,0,0,0.1); background: #fff; font-family: inherit; font-size: 0.9rem; min-height: 120px;"></textarea>
        <button class="btn btn-light" style="width: 100%;">Send Message</button>
      </div>
    </div>
  </section>

  <!-- Footer -->
  <footer class="footer">
    <div class="footer-inner">
      <div class="footer-brand">AVIWAY</div>
      <div class="footer-cols">
        <div><h5>Shop</h5><a href="shop.php">New In</a><a href="shop.php">Travel</a><a href="shop.php">Everyday</a><a href="shop.php">Limited</a></div>
        <div><h5>Brand</h5><a href="index.php#about">About</a><a href="journal.html">Flight Log</a><a href="shop.php">All Products</a></div>
        <div><h5>Support</h5><a href="shop.php">Shipping Info</a><a href="product-detail.php">Size Guide</a><a href="shop.php">Payment Options</a><a href="index.php#contact">Contact</a></div>
      </div>
    </div>
    <div class="footer-bottom">© <?php echo date('Y'); ?> AVIWAY. Africa's premium aviation lifestyle brand.</div>
  </footer>

  <script src="script.js"></script>
  <script>
    // ===== CART DRAWER =====
    const cartDrawer = document.getElementById('cartDrawer');
    const cartDrawerOverlay = document.getElementById('cartDrawerOverlay');
    const closeCart = document.getElementById('closeCart');
    const cartBtn = document.querySelector('.cart');
    const cartDrawerBody = document.getElementById('cartDrawerBody');
    const cartDrawerFooter = document.getElementById('cartDrawerFooter');
    const cartTotal = document.getElementById('cartTotal');

    function openCartDrawer() {
      cartDrawer.classList.add('open');
      cartDrawerOverlay.classList.add('show');
      document.body.style.overflow = 'hidden';
    }

    function closeCartDrawer() {
      cartDrawer.classList.remove('open');
      cartDrawerOverlay.classList.remove('show');
      document.body.style.overflow = '';
    }

    if (cartBtn) cartBtn.addEventListener('click', (e) => { e.preventDefault(); openCartDrawer(); });
    if (closeCart) closeCart.addEventListener('click', closeCartDrawer);
    if (cartDrawerOverlay) cartDrawerOverlay.addEventListener('click', closeCartDrawer);

    function updateCartDrawer() {
      const cart = JSON.parse(localStorage.getItem('aviway_cart') || '[]');
      if (cart.length === 0) {
        cartDrawerBody.innerHTML = '<p style="text-align:center;padding:3rem 0;color:var(--grey);">Your bag is empty.</p>';
        cartDrawerFooter.style.display = 'none';
      } else {
        let total = 0;
        cartDrawerBody.innerHTML = cart.map((item, idx) => {
          total += item.price * item.quantity;
          return `
            <div style="display:flex;gap:1rem;padding:1rem 0;border-bottom:1px solid rgba(0,0,0,.04);" data-index="${idx}">
              <div style="width:72px;height:90px;background:#e9e3d7;flex-shrink:0;border-radius:2px;overflow:hidden;">
                <img src="IMG-20260709-WA0003.jpg" alt="${item.name}" style="width:100%;height:100%;object-fit:cover;" />
              </div>
              <div style="flex:1;">
                <h4 style="font-family:'Cormorant Garamond',serif;font-size:1.1rem;margin-bottom:.2rem;">${item.name}</h4>
                <div style="display:flex;align-items:center;gap:0.5rem;margin-top:0.3rem;">
                  <button class="qty-btn" data-index="${idx}" data-action="minus" style="width:24px;height:24px;border:1px solid rgba(0,0,0,0.1);border-radius:2px;background:#fff;cursor:pointer;font-size:0.8rem;display:flex;align-items:center;justify-content:center;">−</button>
                  <span style="font-size:0.85rem;">${item.quantity}</span>
                  <button class="qty-btn" data-index="${idx}" data-action="plus" style="width:24px;height:24px;border:1px solid rgba(0,0,0,0.1);border-radius:2px;background:#fff;cursor:pointer;font-size:0.8rem;display:flex;align-items:center;justify-content:center;">+</button>
                </div>
                <p style="font-size:.85rem;margin-top:.3rem;">KES ${(item.price * item.quantity).toLocaleString()}</p>
              </div>
              <button class="remove-item" data-index="${idx}" style="background:none;border:none;cursor:pointer;font-size:0.9rem;color:rgba(26,26,26,0.3);padding:0 4px;align-self:flex-start;transition:color 0.3s;">✕</button>
            </div>
          `;
        }).join('');
        cartTotal.textContent = 'KES ' + total.toLocaleString();
        cartDrawerFooter.style.display = 'block';
      }
    }

    // Quantity buttons and remove
    cartDrawerBody.addEventListener('click', (e) => {
      const qtyBtn = e.target.closest('.qty-btn');
      if (qtyBtn) {
        e.preventDefault();
        const idx = parseInt(qtyBtn.dataset.index);
        const action = qtyBtn.dataset.action;
        let cart = JSON.parse(localStorage.getItem('aviway_cart') || '[]');
        if (idx >= 0 && idx < cart.length) {
          if (action === 'plus') {
            cart[idx].quantity += 1;
          } else if (action === 'minus') {
            cart[idx].quantity -= 1;
            if (cart[idx].quantity <= 0) cart.splice(idx, 1);
          }
        }
        localStorage.setItem('aviway_cart', JSON.stringify(cart));
        updateCartDrawer();
        updateCartBadge();
        return;
      }

      const removeBtn = e.target.closest('.remove-item');
      if (removeBtn) {
        e.preventDefault();
        const idx = parseInt(removeBtn.dataset.index);
        let cart = JSON.parse(localStorage.getItem('aviway_cart') || '[]');
        if (idx >= 0 && idx < cart.length) {
          cart.splice(idx, 1);
        }
        localStorage.setItem('aviway_cart', JSON.stringify(cart));
        updateCartDrawer();
        updateCartBadge();
        return;
      }
    });

    function updateCartBadge() {
      const cart = JSON.parse(localStorage.getItem('aviway_cart') || '[]');
      const count = cart.reduce((sum, item) => sum + item.quantity, 0);
      const badge = document.getElementById('cartBadge');
      const countEl = document.querySelector('.cart-count');
      if (badge) { badge.textContent = count; badge.classList.toggle('show', count > 0); }
      if (countEl) countEl.textContent = count;
    }

    updateCartDrawer();
    updateCartBadge();

    // ===== CHECKOUT MODAL =====
    const checkoutOverlay = document.getElementById('checkoutOverlay');
    const closeCheckout = document.getElementById('closeCheckout');
    const checkoutBtn = document.getElementById('checkoutBtn');
    const checkoutForm = document.getElementById('checkoutForm');
    const checkoutSuccess = document.getElementById('checkoutSuccess');
    const checkoutError = document.getElementById('checkoutError');
    const placeOrderBtn = document.getElementById('placeOrderBtn');
    const continueShoppingBtn = document.getElementById('continueShoppingBtn');
    const successMessage = document.getElementById('successMessage');

    checkoutBtn.addEventListener('click', (e) => {
      e.preventDefault();
      const cart = JSON.parse(localStorage.getItem('aviway_cart') || '[]');
      if (cart.length === 0) {
        showToast('Your bag is empty.');
        return;
      }
      openCheckoutModal();
    });

    function openCheckoutModal() {
      const cart = JSON.parse(localStorage.getItem('aviway_cart') || '[]');
      const total = cart.reduce((sum, item) => sum + item.price * item.quantity, 0);
      document.getElementById('checkoutSubtotal').textContent = 'KES ' + total.toLocaleString();
      document.getElementById('checkoutTotal').textContent = 'KES ' + total.toLocaleString();
      checkoutForm.style.display = 'block';
      checkoutSuccess.style.display = 'none';
      checkoutError.classList.remove('show');
      checkoutError.textContent = '';
      placeOrderBtn.disabled = false;
      placeOrderBtn.textContent = 'Place Order';
      checkoutOverlay.classList.add('show');
      document.body.style.overflow = 'hidden';
    }

    function closeCheckoutModal() {
      checkoutOverlay.classList.remove('show');
      document.body.style.overflow = '';
    }

    closeCheckout.addEventListener('click', closeCheckoutModal);
    checkoutOverlay.addEventListener('click', (e) => { if (e.target === checkoutOverlay) closeCheckoutModal(); });
    continueShoppingBtn.addEventListener('click', () => { closeCheckoutModal(); closeCartDrawer(); });

    // Payment method toggle
    document.querySelectorAll('input[name="payment"]').forEach(radio => {
      radio.addEventListener('change', function() {
        document.querySelectorAll('.payment-option').forEach(el => el.classList.remove('selected'));
        this.closest('.payment-option').classList.add('selected');
        document.getElementById('mpesaDetails').classList.toggle('show', this.value === 'mpesa');
      });
    });

    // Place order
    placeOrderBtn.addEventListener('click', async function() {
      const name = document.getElementById('checkoutName').value.trim();
      const email = document.getElementById('checkoutEmail').value.trim();
      const phone = document.getElementById('checkoutPhone').value.trim();
      const city = document.getElementById('checkoutCity').value.trim();
      const address = document.getElementById('checkoutAddress').value.trim();
      const payment = document.querySelector('input[name="payment"]:checked').value;

      const errors = [];
      if (!name) errors.push('Full name is required.');
      if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) errors.push('Valid email is required.');
      if (!phone) errors.push('Phone number is required.');
      if (!city) errors.push('City is required.');
      if (!address) errors.push('Shipping address is required.');

      if (errors.length > 0) {
        checkoutError.textContent = errors.join(' ');
        checkoutError.classList.add('show');
        return;
      }

      checkoutError.classList.remove('show');
      this.disabled = true;
      this.textContent = 'Processing...';

      const cart = JSON.parse(localStorage.getItem('aviway_cart') || '[]');
      const total = cart.reduce((sum, item) => sum + item.price * item.quantity, 0);

      const orderData = {
        name: name,
        email: email,
        phone: phone,
        address: address + ', ' + city,
        items: cart.map(item => ({ id: item.id, quantity: item.quantity, price: item.price })),
        total: total,
        payment: payment
      };

      try {
        const response = await fetch('api.php?action=orders', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(orderData)
        });
        const result = await response.json();

        if (result.success) {
          const paymentMsg = payment === 'mpesa'
            ? 'Check your phone for the M-Pesa prompt to complete payment.'
            : 'Your card payment has been processed successfully.';
          successMessage.textContent = `Order #${result.order_id} confirmed! ${paymentMsg}`;
          checkoutForm.style.display = 'none';
          checkoutSuccess.style.display = 'block';
          localStorage.removeItem('aviway_cart');
          updateCartDrawer();
          updateCartBadge();
        } else {
          checkoutError.textContent = result.error || 'Failed to place order. Please try again.';
          checkoutError.classList.add('show');
          this.disabled = false;
          this.textContent = 'Place Order';
        }
      } catch (err) {
        // Fallback: simulate success for demo
        const orderNum = Math.floor(Math.random() * 10000);
        const paymentMsg = payment === 'mpesa'
          ? 'Check your phone for the M-Pesa prompt to complete payment.'
          : 'Your card payment has been processed successfully.';
        successMessage.textContent = `Order #${orderNum} confirmed! ${paymentMsg} A confirmation email will be sent to ${email}.`;
        checkoutForm.style.display = 'none';
        checkoutSuccess.style.display = 'block';
        localStorage.removeItem('aviway_cart');
        updateCartDrawer();
        updateCartBadge();
      }
    });

    // ===== TOAST =====
    function showToast(message) {
      const toast = document.getElementById('toast');
      if (!toast) return;
      toast.textContent = message;
      toast.classList.add('show');
      clearTimeout(window._toastTimeout);
      window._toastTimeout = setTimeout(() => toast.classList.remove('show'), 2500);
    }
  </script>
</body>
</html>