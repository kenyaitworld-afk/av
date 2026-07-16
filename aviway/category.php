<?php
require_once 'config.php';
$db = getDB();

// Fetch categories
$categories = [];
$result = $db->query("SELECT * FROM categories ORDER BY name ASC");
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}

// Determine if this is a standalone page request or being included
$standalone = !isset($included) || $included !== true;

if ($standalone):
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Collections – AVIWAY Premium Aviation Lifestyle</title>
  <meta name="description" content="Explore AVIWAY's curated collections — Travel Essentials, Everyday Essentials, and Limited Editions." />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Jost:wght@300;400;500&display=swap" rel="stylesheet" />
  <link rel="icon" href="favicon.svg" type="image/svg+xml" />
  <link rel="stylesheet" href="styles.css" />
  <style>
    /* ===== Collections Page Specific ===== */
    .collections-hero {
      position: relative;
      height: 40vh;
      min-height: 300px;
      display: flex;
      align-items: center;
      justify-content: center;
      text-align: center;
      overflow: hidden;
      background: var(--jet);
    }
    .collections-hero img {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      object-fit: cover;
      opacity: 0.5;
    }
    .collections-hero .hero-content {
      position: relative;
      z-index: 2;
      color: var(--white);
    }
    .collections-hero .hero-content .eyebrow {
      color: var(--red);
    }
    .collections-hero .hero-content h1 {
      font-size: clamp(2.5rem, 6vw, 4.5rem);
      font-family: 'Cormorant Garamond', serif;
      font-weight: 500;
      letter-spacing: -0.02em;
      line-height: 1.05;
      color: var(--white);
    }
    .collections-hero .hero-content p {
      color: rgba(244,241,234,0.75);
      max-width: 520px;
      margin: 1rem auto 0;
      font-size: 0.95rem;
      line-height: 1.7;
    }

    /* Category grid overrides for full page */
    .categories-page {
      padding: 5rem 0 7rem;
      background: var(--cream);
    }
    .categories-page .category-grid {
      max-width: var(--maxw);
      margin: 0 auto;
      padding: 0 5vw;
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 1.5rem;
    }
    .categories-page .category-tile {
      position: relative;
      overflow: hidden;
      aspect-ratio: 4/5;
      display: block;
      cursor: pointer;
      border-radius: 2px;
    }
    .categories-page .category-tile img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      transition: transform 0.9s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    }
    .categories-page .category-tile:hover img {
      transform: scale(1.06);
    }
    .categories-page .tile-label {
      position: absolute;
      left: 0;
      right: 0;
      bottom: 0;
      padding: 1.8rem;
      text-align: center;
      background: linear-gradient(to top, rgba(10,9,7,0.7), transparent);
      color: var(--white);
    }
    .categories-page .tile-label h3 {
      font-size: 1.8rem;
      color: var(--white);
      font-family: 'Cormorant Garamond', serif;
      font-weight: 500;
    }
    .categories-page .tile-label span {
      font-size: 0.7rem;
      letter-spacing: 0.2em;
      text-transform: uppercase;
      opacity: 0.85;
    }

    @media (max-width: 900px) {
      .categories-page .category-grid {
        grid-template-columns: 1fr 1fr;
      }
    }
    @media (max-width: 600px) {
      .categories-page .category-grid {
        grid-template-columns: 1fr;
      }
      .collections-hero {
        height: 35vh;
        min-height: 250px;
      }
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
        <a href="index.php">Home</a>
        <a href="shop.php">Shop</a>
        <a href="category.php" style="color:var(--red);">Collections</a>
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

  <!-- Hero Banner -->
  <section class="collections-hero">
    <img src="IMG-20260709-WA0004.jpg" alt="AVIWAY Collections" loading="lazy" />
    <div class="hero-content">
      <p class="eyebrow">Curated</p>
      <h1>Shop by Collection</h1>
      <p>Considered essentials for those who live above the clouds — each collection designed with purpose.</p>
    </div>
  </section>
<?php endif; // end standalone header ?>

  <!-- Shop by Category tiles -->
  <section class="<?php echo $standalone ? 'categories-page' : 'categories'; ?>" id="categories">
    <div class="section-head center reveal">
      <p class="eyebrow">Curated</p>
      <h2 class="section-title">Shop by Collection</h2>
    </div>
    <div class="category-grid reveal-stagger">
      <?php foreach ($categories as $cat): 
        $catImage = !empty($cat['image']) ? htmlspecialchars($cat['image']) : 'IMG-20260709-WA0003.jpg';
      ?>
      <a class="category-tile" href="shop.php?category=<?php echo urlencode($cat['slug']); ?>">
        <img src="<?php echo $catImage; ?>" alt="<?php echo htmlspecialchars($cat['name']); ?>" loading="lazy" />
        <div class="tile-label"><h3><?php echo htmlspecialchars($cat['name']); ?></h3><span>Shop Now</span></div>
      </a>
      <?php endforeach; ?>
    </div>
  </section>

<?php if ($standalone): ?>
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
    // Scroll-triggered reveal animations
    const revealObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) entry.target.classList.add('visible');
      });
    }, { threshold: 0.1 });

    document.querySelectorAll('.reveal, .reveal-stagger').forEach(el => revealObserver.observe(el));

    // Mobile menu
    const navToggle = document.getElementById('navToggle');
    const mobileMenu = document.getElementById('mobileMenu');
    const menuOverlay = document.getElementById('menuOverlay');
    const closeMenu = document.getElementById('closeMenu');

    function toggleMenu(open) {
      mobileMenu.classList.toggle('open', open);
      menuOverlay.classList.toggle('show', open);
      navToggle.classList.toggle('active', open);
      document.body.style.overflow = open ? 'hidden' : '';
    }

    if (navToggle) navToggle.addEventListener('click', () => toggleMenu(true));
    if (closeMenu) closeMenu.addEventListener('click', () => toggleMenu(false));
    if (menuOverlay) menuOverlay.addEventListener('click', () => toggleMenu(false));

    // Header scroll effect
    const header = document.querySelector('.nav');
    window.addEventListener('scroll', () => header.classList.toggle('scrolled', window.scrollY > 40));
  </script>
</body>
</html>
<?php endif; // end standalone footer ?>