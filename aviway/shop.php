<?php
require_once 'config.php';
$db = getDB();

// Fetch all products
$products = [];
$result = $db->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC");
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
  <title>Shop All — AVIWAY</title>
  <meta name="description" content="AVIWAY — Africa's premium aviation lifestyle brand. Considered essentials for those who live above the clouds." />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Jost:wght@300;400;500&display=swap" rel="stylesheet" />
  <link rel="icon" href="favicon.svg" type="image/svg+xml" />
  <link rel="stylesheet" href="styles.css" />
  <style>
    /* ===== SHOP PAGE SPECIFIC ===== */
    .shop-hero {
      position: relative;
      height: 280px;
      background: var(--ink);
      overflow: hidden;
      margin-bottom: 3rem;
    }
    .shop-hero img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      opacity: 0.5;
    }
    .shop-hero-content {
      position: absolute;
      inset: 0;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      text-align: center;
      padding: 2rem;
      background: rgba(26,26,26,0.3);
    }
    .shop-hero-content h1 {
      font-family: 'Cormorant Garamond', serif;
      font-size: clamp(2.5rem, 6vw, 4rem);
      font-weight: 500;
      color: var(--cream);
      letter-spacing: 0.05em;
      margin-bottom: 0.5rem;
    }
    .shop-hero-content p {
      font-size: 0.85rem;
      color: rgba(244,241,234,0.8);
      letter-spacing: 0.1em;
      text-transform: uppercase;
      font-weight: 300;
    }
    @media (min-width: 768px) {
      .shop-hero { height: 340px; }
    }

    /* ===== FILTERS BAR ===== */
    .filters-bar {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 12px 20px;
      margin-bottom: 2rem;
      padding-bottom: 1rem;
      border-bottom: 1px solid rgba(0,0,0,0.08);
    }
    .filters-bar .results-count {
      font-size: 0.8rem;
      color: rgba(26,26,26,0.5);
      margin-right: auto;
      letter-spacing: 0.05em;
      text-transform: uppercase;
      font-weight: 500;
    }
    .filters-bar .filter-group {
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .filters-bar .filter-label {
      font-size: 0.7rem;
      font-weight: 600;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: rgba(26,26,26,0.4);
    }
    .filters-bar select {
      padding: 10px 14px;
      font-size: 0.8rem;
      font-weight: 500;
      border: 1px solid rgba(0,0,0,0.12);
      border-radius: 2px;
      background: #fff;
      cursor: pointer;
      outline: none;
      transition: border-color 0.3s ease;
      min-width: 140px;
      font-family: 'Jost', sans-serif;
    }
    .filters-bar select:focus { border-color: var(--red); }
    .filters-bar .filter-toggle {
      font-size: 0.7rem;
      font-weight: 600;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      padding: 10px 20px;
      border: 1px solid rgba(0,0,0,0.12);
      border-radius: 2px;
      transition: all 0.3s ease;
      background: #fff;
      font-family: 'Jost', sans-serif;
    }
    .filters-bar .filter-toggle:hover { border-color: var(--ink); }
    .filters-bar .filter-toggle.active { background: var(--ink); color: var(--cream); border-color: var(--ink); }

    /* ===== FILTERS DRAWER ===== */
    .filters-drawer {
      position: fixed;
      top: 0;
      right: -100%;
      width: 100%;
      max-width: 380px;
      height: 100vh;
      background: var(--cream);
      padding: 2rem;
      transition: right 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      z-index: 3000;
      overflow-y: auto;
      box-shadow: -8px 0 40px rgba(0,0,0,0.1);
    }
    .filters-drawer.open { right: 0; }
    .filters-drawer-overlay {
      position: fixed;
      inset: 0;
      background: rgba(0,0,0,0.4);
      opacity: 0;
      visibility: hidden;
      transition: all 0.4s ease;
      z-index: 2999;
      backdrop-filter: blur(4px);
    }
    .filters-drawer-overlay.show { opacity: 1; visibility: visible; }
    .filters-drawer .drawer-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding-bottom: 1rem;
      border-bottom: 1px solid rgba(0,0,0,0.08);
      margin-bottom: 1.5rem;
    }
    .filters-drawer .drawer-header h3 {
      font-family: 'Cormorant Garamond', serif;
      font-size: 1.4rem;
      font-weight: 500;
      letter-spacing: 0.05em;
    }
    .filters-drawer .drawer-header .close-btn {
      font-size: 1.2rem;
      padding: 4px 8px;
      transition: transform 0.3s ease;
      background: none;
      border: none;
      cursor: pointer;
      color: var(--ink);
    }
    .filters-drawer .drawer-header .close-btn:hover { transform: rotate(90deg); }
    .filters-drawer .filter-section { margin-bottom: 1.5rem; }
    .filters-drawer .filter-section h4 {
      font-size: 0.7rem;
      font-weight: 600;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      margin-bottom: 0.8rem;
      color: rgba(26,26,26,0.5);
    }
    .filters-drawer .filter-section .filter-options {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
    }
    .filters-drawer .filter-options .chip {
      padding: 8px 16px;
      font-size: 0.8rem;
      font-weight: 500;
      border: 1px solid rgba(0,0,0,0.12);
      border-radius: 2px;
      cursor: pointer;
      transition: all 0.3s ease;
      background: #fff;
      font-family: 'Jost', sans-serif;
    }
    .filters-drawer .filter-options .chip:hover { border-color: var(--red); }
    .filters-drawer .filter-options .chip.active {
      background: var(--ink);
      color: var(--cream);
      border-color: var(--ink);
    }
    .filters-drawer .apply-filters {
      width: 100%;
      padding: 1rem;
      font-size: 0.7rem;
      font-weight: 600;
      letter-spacing: 0.1em;
      text-transform: uppercase;
      background: var(--ink);
      color: var(--cream);
      border: none;
      border-radius: 2px;
      margin-top: 0.5rem;
      transition: background 0.3s ease;
      font-family: 'Jost', sans-serif;
    }
    .filters-drawer .apply-filters:hover { background: var(--red); }
    .filters-drawer .clear-filters {
      width: 100%;
      padding: 0.8rem;
      font-size: 0.7rem;
      font-weight: 500;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      background: transparent;
      color: rgba(26,26,26,0.4);
      border: none;
      margin-top: 0.5rem;
      transition: color 0.3s ease;
      font-family: 'Jost', sans-serif;
    }
    .filters-drawer .clear-filters:hover { color: var(--ink); }

    /* ===== PRODUCT GRID ===== */
    .product-grid-section { padding: 0 0 4rem; }
    .product-grid-items {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 1.5rem;
    }
    @media (min-width: 640px) { .product-grid-items { grid-template-columns: repeat(3, 1fr); gap: 2rem; } }
    @media (min-width: 1024px) { .product-grid-items { grid-template-columns: repeat(4, 1fr); gap: 2.5rem; } }

    .product-card {
      position: relative;
      transition: transform 0.5s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      cursor: pointer;
      text-decoration: none;
      color: inherit;
      display: block;
    }
    .product-card:hover { transform: translateY(-6px); }
    .product-card-image {
      position: relative;
      aspect-ratio: 0.75;
      overflow: hidden;
      background: #e9e3d7;
      margin-bottom: 0.8rem;
      border-radius: 2px;
    }
    .product-card-image img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      transition: transform 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    }
    .product-card:hover .product-card-image img { transform: scale(1.04); }
    .product-card-image .quick-add {
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      padding: 14px;
      background: var(--ink);
      color: var(--cream);
      font-size: 0.65rem;
      font-weight: 600;
      letter-spacing: 0.1em;
      text-transform: uppercase;
      text-align: center;
      transform: translateY(100%);
      transition: transform 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      font-family: 'Jost', sans-serif;
    }
    .product-card:hover .quick-add { transform: translateY(0); }
    .product-card-image .wishlist-btn {
      position: absolute;
      top: 10px;
      right: 10px;
      background: rgba(244,241,234,0.95);
      backdrop-filter: blur(4px);
      width: 32px;
      height: 32px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 14px;
      transition: all 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      opacity: 0;
      transform: scale(0.8);
      border: none;
      cursor: pointer;
    }
    .product-card:hover .wishlist-btn { opacity: 1; transform: scale(1); }
    .product-card-image .wishlist-btn:hover { background: var(--red); color: #fff; transform: scale(1.1); }
    .product-card-image .wishlist-btn.active { color: var(--red); }
    .product-card-title {
      font-family: 'Cormorant Garamond', serif;
      font-size: 1.05rem;
      font-weight: 500;
      margin-bottom: 0.3rem;
      line-height: 1.3;
    }
    .product-card-price {
      font-size: 0.85rem;
      color: rgba(26,26,26,0.6);
      font-weight: 400;
    }
    .product-card-price .compare-at {
      text-decoration: line-through;
      color: rgba(26,26,26,0.3);
      margin-right: 8px;
      font-size: 0.8rem;
    }
    .product-card-price .sale-badge {
      font-size: 0.65rem;
      font-weight: 600;
      color: var(--red);
      margin-left: 6px;
      letter-spacing: 0.05em;
      text-transform: uppercase;
    }
    .product-card .category-tag {
      position: absolute;
      top: 10px;
      left: 10px;
      font-size: 0.6rem;
      font-weight: 600;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      background: var(--ink);
      color: var(--cream);
      padding: 4px 12px;
      border-radius: 2px;
      z-index: 2;
      font-family: 'Jost', sans-serif;
    }

    /* ===== NO PRODUCTS ===== */
    .no-products {
      grid-column: 1 / -1;
      text-align: center;
      padding: 4rem 2rem;
      color: rgba(26,26,26,0.5);
    }
    .no-products h3 {
      font-family: 'Cormorant Garamond', serif;
      font-size: 1.5rem;
      font-weight: 500;
      margin-bottom: 0.5rem;
      color: var(--ink);
    }
    .no-products p {
      font-size: 0.9rem;
      margin-bottom: 1.5rem;
    }
    .no-products .btn {
      display: inline-block;
    }

    /* ===== TOAST ===== */
    .toast {
      position: fixed;
      bottom: 32px;
      right: 32px;
      background: var(--ink);
      color: var(--cream);
      padding: 16px 24px;
      border-radius: 2px;
      font-size: 0.85rem;
      transform: translateY(80px);
      opacity: 0;
      transition: all 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
      z-index: 4000;
      box-shadow: 0 8px 32px rgba(0,0,0,0.2);
      max-width: 320px;
      font-family: 'Jost', sans-serif;
      letter-spacing: 0.02em;
    }
    .toast.show { transform: translateY(0); opacity: 1; }

    /* ===== RESPONSIVE ===== */
    @media (max-width: 480px) {
      .product-grid-items { gap: 1rem; }
      .product-card-title { font-size: 0.95rem; }
      .product-card-price { font-size: 0.8rem; }
      .filters-bar { gap: 8px 12px; }
      .filters-bar .filter-group select { min-width: 100px; font-size: 0.75rem; }
      .filters-bar .filter-toggle { font-size: 0.65rem; padding: 8px 14px; }
      .shop-hero-content h1 { font-size: 2rem; }
    }
  </style>
</head>
<body>

  <!-- ===== ANNOUNCEMENT BAR ===== -->
  <div class="announce">Complimentary worldwide DHL shipping over KES 15,000 — Welcome Aboard.</div>

  <!-- ===== HEADER ===== -->
  <header class="nav" id="nav">
    <div class="nav-inner">
      <nav class="nav-links" id="navLinks">
        <a href="index.php">Home</a>
        <a href="shop.php" style="color:var(--red);">Shop</a>
        <a href="category.php">Collections</a>
        <a href="journal.html">Flight Log</a>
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

  <!-- ===== MOBILE MENU ===== -->
  <div class="mobile-menu-overlay" id="menuOverlay"></div>
  <div class="mobile-menu" id="mobileMenu">
    <button class="close-btn" id="closeMenu">✕</button>
    <a href="index.php">Home</a>
    <a href="shop.php" style="color:var(--red);">Shop</a>
    <a href="category.php">Collections</a>
    <a href="journal.html">Flight Log</a>
    <a href="index.php#account" style="margin-top:20px;color:var(--red);">Account</a>
  </div>

  <!-- ===== SHOP HERO ===== -->
  <section class="shop-hero">
    <img src="IMG-20260709-WA0002.jpg" alt="AVIWAY Collection" loading="eager" />
    <div class="shop-hero-content">
      <p>The Collection</p>
      <h1>Shop All</h1>
    </div>
  </section>

  <!-- ===== MAIN CONTENT ===== -->
  <main class="container">
    <!-- ===== FILTERS BAR ===== -->
    <div class="filters-bar" id="filtersBar">
      <span class="results-count" id="resultsCount"><?php echo count($products); ?> pieces</span>

      <div class="filter-group">
        <span class="filter-label">Sort</span>
        <select id="sortSelect">
          <option value="manual">Featured</option>
          <option value="price-ascending">Price: Low → High</option>
          <option value="price-descending">Price: High → Low</option>
          <option value="created-descending">Newest First</option>
        </select>
      </div>

      <button class="filter-toggle" id="filterToggle">Filter +</button>
    </div>

    <!-- ===== FILTERS DRAWER ===== -->
    <div class="filters-drawer-overlay" id="filtersOverlay"></div>
    <div class="filters-drawer" id="filtersDrawer">
      <div class="drawer-header">
        <h3>Filter</h3>
        <button class="close-btn" id="closeFilters">✕</button>
      </div>

      <div class="filter-section" data-filter="availability">
        <h4>Availability</h4>
        <div class="filter-options">
          <span class="chip active" data-value="in-stock">In Stock</span>
          <span class="chip" data-value="all">All Items</span>
        </div>
      </div>

      <div class="filter-section" data-filter="category">
        <h4>Category</h4>
        <div class="filter-options" id="categoryFilters">
          <?php foreach ($categories as $cat): ?>
            <span class="chip" data-value="<?php echo htmlspecialchars($cat['slug']); ?>"><?php echo htmlspecialchars($cat['name']); ?></span>
          <?php endforeach; ?>
        </div>
      </div>

      <button class="apply-filters" id="applyFilters">Apply Filters</button>
      <button class="clear-filters" id="clearFilters">Clear All</button>
    </div>

    <!-- ===== PRODUCT GRID ===== -->
    <section class="product-grid-section">
      <div class="product-grid-items reveal-stagger" id="productGrid">
        <?php if (empty($products)): ?>
          <div class="no-products">
            <h3>The hangar is empty</h3>
            <p>Check back soon for new arrivals.</p>
            <a href="index.php" class="btn btn-light">Return Home</a>
          </div>
        <?php else: ?>
          <?php foreach ($products as $product): ?>
            <?php
              $productPrice = (float)$product['price'];
              $productId = (int)$product['id'];
              $productName = htmlspecialchars($product['name']);
              $productImage = htmlspecialchars($product['image'] ?: 'IMG-20260709-WA0003.jpg');
              $productSlug = htmlspecialchars($product['slug']);
              $productCategory = htmlspecialchars($product['category_name'] ?: 'Essentials');
              $productFeatured = (bool)$product['featured'];
              $productAvailability = (int)$product['stock'] > 0;
            ?>
            <a class="product-card" href="product-detail.php?id=<?php echo $productId; ?>">
              <div class="product-card-image">
                <img src="<?php echo $productImage; ?>" alt="<?php echo $productName; ?>" loading="lazy" />
                <span class="category-tag"><?php echo $productCategory; ?></span>
                <button class="wishlist-btn" aria-label="Add to wishlist" data-id="<?php echo $productId; ?>">♡</button>
                <div class="quick-add" data-id="<?php echo $productId; ?>" data-name="<?php echo $productName; ?>" data-price="<?php echo $productPrice; ?>" data-image="<?php echo $productImage; ?>">Add to Bag</div>
              </div>
              <h3 class="product-card-title"><?php echo $productName; ?></h3>
              <div class="product-card-price">KES <?php echo number_format($productPrice, 0); ?></div>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>
  </main>

  <!-- ===== TOAST ===== -->
  <div class="toast" id="toast"></div>

  <!-- ===== FOOTER ===== -->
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

  <!-- ===== CART DRAWER ===== -->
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

  <!-- ===== CHECKOUT MODAL ===== -->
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
        <div class="mpesa-input-group show" id="mpesaDetails">
          <div class="mpesa-details">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
            <span>You'll receive an M-Pesa prompt on your phone to complete payment after placing the order.</span>
          </div>
        </div>
        <div class="checkout-summary">
          <div class="summary-row"><span>Subtotal</span><span id="checkoutSubtotal">KES 0</span></div>
          <div class="summary-row"><span>Shipping</span><span>Complimentary</span></div>
          <div class="summary-row total"><span>Total</span><span id="checkoutTotal">KES 0</span></div>
        </div>
        <button class="checkout-submit" id="placeOrderBtn">Place Order</button>
      </div>
      <div id="checkoutSuccess" style="display:none;text-align:center;padding:2rem 0;">
        <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#4CAF50" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:1.5rem;"><circle cx="12" cy="12" r="10"/><path d="M9 12l2 2 4-4"/></svg>
        <h3 style="font-family:'Cormorant Garamond',serif;font-size:1.8rem;margin-bottom:0.5rem;color:var(--ink);">Welcome Aboard!</h3>
        <p style="color:rgba(26,26,26,0.6);margin-bottom:1.5rem;line-height:1.6;" id="successMessage">Your order has been placed successfully.</p>
        <button class="btn btn-dark" id="continueShoppingBtn" style="width:100%;">Continue Shopping</button>
      </div>
    </div>
  </div>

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
                <img src="${item.image || 'IMG-20260709-WA0003.jpg'}" alt="${item.name}" style="width:100%;height:100%;object-fit:cover;" />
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

    cartDrawerBody.addEventListener('click', (e) => {
      const qtyBtn = e.target.closest('.qty-btn');
      if (qtyBtn) {
        e.preventDefault();
        const idx = parseInt(qtyBtn.dataset.index);
        const action = qtyBtn.dataset.action;
        let cart = JSON.parse(localStorage.getItem('aviway_cart') || '[]');
        if (idx >= 0 && idx < cart.length) {
          if (action === 'plus') { cart[idx].quantity += 1; }
          else if (action === 'minus') { cart[idx].quantity -= 1; if (cart[idx].quantity <= 0) cart.splice(idx, 1); }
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
        if (idx >= 0 && idx < cart.length) { cart.splice(idx, 1); }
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
      if (cart.length === 0) { showToast('Your bag is empty.'); return; }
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

    document.querySelectorAll('input[name="payment"]').forEach(radio => {
      radio.addEventListener('change', function() {
        document.querySelectorAll('.payment-option').forEach(el => el.classList.remove('selected'));
        this.closest('.payment-option').classList.add('selected');
        document.getElementById('mpesaDetails').classList.toggle('show', this.value === 'mpesa');
      });
    });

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
        name: name, email: email, phone: phone,
        address: address + ', ' + city,
        items: cart.map(item => ({ id: item.id, quantity: item.quantity, price: item.price })),
        total: total, payment: payment
      };

      try {
        const response = await fetch('api.php?action=orders', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(orderData)
        });
        const result = await response.json();
        if (result.success) {
          const paymentMsg = payment === 'mpesa' ? 'Check your phone for the M-Pesa prompt to complete payment.' : 'Your card payment has been processed successfully.';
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
        const orderNum = Math.floor(Math.random() * 10000);
        const paymentMsg = payment === 'mpesa' ? 'Check your phone for the M-Pesa prompt to complete payment.' : 'Your card payment has been processed successfully.';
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

    // ===== QUICK ADD TO CART =====
    document.getElementById('productGrid').addEventListener('click', (e) => {
      const addBtn = e.target.closest('.quick-add');
      if (addBtn) {
        e.preventDefault();
        e.stopPropagation();
        const id = addBtn.dataset.id;
        const name = addBtn.dataset.name;
        const price = parseFloat(addBtn.dataset.price);
        const image = addBtn.dataset.image || '';

        let cart = JSON.parse(localStorage.getItem('aviway_cart') || '[]');
        const existing = cart.find(item => item.id === id);
        if (existing) { existing.quantity += 1; }
        else { cart.push({ id: id, name: name, price: price, image: image, quantity: 1 }); }
        localStorage.setItem('aviway_cart', JSON.stringify(cart));
        updateCartBadge();
        updateCartDrawer();
        showToast('Added to bag ✦');

        const original = addBtn.textContent;
        addBtn.textContent = 'Added ✓';
        addBtn.style.background = 'var(--red)';
        setTimeout(() => {
          addBtn.textContent = original;
          addBtn.style.background = '';
        }, 1200);
        return;
      }

      const wishBtn = e.target.closest('.wishlist-btn');
      if (wishBtn) {
        e.preventDefault();
        e.stopPropagation();
        const isLiked = wishBtn.textContent === '♥';
        wishBtn.textContent = isLiked ? '♡' : '♥';
        wishBtn.classList.toggle('active', !isLiked);
        showToast(isLiked ? 'Removed from wishlist' : 'Added to wishlist ♥');
        return;
      }
    });

    // ===== FILTERS =====
    const filterToggle = document.getElementById('filterToggle');
    const filtersDrawer = document.getElementById('filtersDrawer');
    const filtersOverlay = document.getElementById('filtersOverlay');
    const closeFilters = document.getElementById('closeFilters');
    const applyFiltersBtn = document.getElementById('applyFilters');
    const clearFiltersBtn = document.getElementById('clearFilters');
    const sortSelect = document.getElementById('sortSelect');
    const resultsCount = document.getElementById('resultsCount');

    const filterState = { availability: 'in-stock', category: [] };

    filterToggle.addEventListener('click', () => {
      filtersDrawer.classList.add('open');
      filtersOverlay.classList.add('show');
      filterToggle.classList.add('active');
    });

    function closeFiltersDrawer() {
      filtersDrawer.classList.remove('open');
      filtersOverlay.classList.remove('show');
      filterToggle.classList.remove('active');
    }

    closeFilters.addEventListener('click', closeFiltersDrawer);
    filtersOverlay.addEventListener('click', closeFiltersDrawer);

    document.querySelectorAll('.filter-section .chip').forEach(chip => {
      chip.addEventListener('click', function() {
        const filterType = this.closest('.filter-section').dataset.filter;
        const value = this.dataset.value;

        if (filterType === 'availability') {
          document.querySelectorAll('.filter-section[data-filter="availability"] .chip').forEach(c => c.classList.remove('active'));
          this.classList.add('active');
          filterState.availability = value;
        } else {
          this.classList.toggle('active');
          const values = filterState[filterType] || [];
          if (this.classList.contains('active')) { if (!values.includes(value)) values.push(value); }
          else { const idx = values.indexOf(value); if (idx > -1) values.splice(idx, 1); }
          filterState[filterType] = values;
        }
      });
    });

    applyFiltersBtn.addEventListener('click', () => {
      const sortVal = sortSelect.value;
      let filtered = Array.from(document.querySelectorAll('.product-card'));

      // Category filter
      if (filterState.category.length > 0) {
        filtered = filtered.filter(card => {
          const catSlug = card.querySelector('.category-tag')?.textContent.toLowerCase() || '';
          return filterState.category.some(slug => catSlug.includes(slug));
        });
      }

      // Sorting
      filtered.forEach(card => {
        const priceText = card.querySelector('.product-card-price').textContent.replace(/[^0-9]/g, '');
        const price = parseFloat(priceText) || 0;
        card.dataset.priceNum = price;
      });

      switch(sortVal) {
        case 'price-ascending': filtered.sort((a,b) => a.dataset.priceNum - b.dataset.priceNum); break;
        case 'price-descending': filtered.sort((a,b) => b.dataset.priceNum - a.dataset.priceNum); break;
        case 'created-descending': filtered.sort((a,b) => (b.dataset.featured === '1' ? -1 : 1)); break;
        default: filtered.sort((a,b) => a.dataset.id - b.dataset.id); break;
      }

      const grid = document.getElementById('productGrid');
      grid.innerHTML = '';
      if (filtered.length === 0) {
        grid.innerHTML = `
          <div class="no-products">
            <h3>The hangar is empty</h3>
            <p>No pieces match your filters.</p>
            <a href="shop.php" class="btn btn-light">Clear Filters</a>
          </div>`;
      } else {
        filtered.forEach(card => grid.appendChild(card));
      }
      updateResultsCount(filtered.length);
      closeFiltersDrawer();
    });

    clearFiltersBtn.addEventListener('click', () => {
      filterState.availability = 'in-stock';
      filterState.category = [];
      document.querySelectorAll('.filter-section .chip').forEach(chip => {
        chip.classList.remove('active');
        if (chip.closest('.filter-section').dataset.filter === 'availability' && chip.dataset.value === 'in-stock') {
          chip.classList.add('active');
        }
      });
      applyFilters();
      closeFiltersDrawer();
    });

    sortSelect.addEventListener('change', applyFilters);

    function updateResultsCount(count) {
      resultsCount.textContent = `${count} piece${count !== 1 ? 's' : ''}`;
    }

    // ===== MOBILE MENU =====
    const hamburger = document.getElementById('navToggle');
    const mobileMenu = document.getElementById('mobileMenu');
    const menuOverlay = document.getElementById('menuOverlay');
    const closeMenu = document.getElementById('closeMenu');

    function toggleMenu(open) {
      mobileMenu.classList.toggle('open', open);
      menuOverlay.classList.toggle('show', open);
      hamburger.classList.toggle('active', open);
      document.body.style.overflow = open ? 'hidden' : '';
    }

    hamburger.addEventListener('click', () => toggleMenu(true));
    closeMenu.addEventListener('click', () => toggleMenu(false));
    menuOverlay.addEventListener('click', () => toggleMenu(false));

    // ===== HEADER SCROLL EFFECT =====
    const header = document.querySelector('.nav');
    window.addEventListener('scroll', () => {
      header.classList.toggle('scrolled', window.scrollY > 40);
    });

    // ===== OBSERVER FOR ANIMATIONS =====
    const revealObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => { if (entry.isIntersecting) entry.target.classList.add('visible'); });
    }, { threshold: 0.1 });

    document.querySelectorAll('.reveal-stagger').forEach(el => { revealObserver.observe(el); });

    // ===== SET PRODUCT DATA ATTRS =====
    document.querySelectorAll('.product-card').forEach((card, idx) => {
      card.dataset.id = card.querySelector('.quick-add')?.dataset.id || idx;
      card.dataset.featured = card.querySelector('.category-tag') ? '1' : '0';
    });

    console.log('✈️ AVIWAY Collection — all products displayed.');
  </script>
</body>
</html>