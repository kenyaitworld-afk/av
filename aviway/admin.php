<?php
require_once 'config.php';
$db = getDB();
$message = '';
$error = '';

// Handle category actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle category image upload
    $uploadedImage = '';
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['image_file']['tmp_name'];
        $origName = basename($_FILES['image_file']['name']);
        $dest = __DIR__ . '/' . $origName;
        if (move_uploaded_file($tmp, $dest)) {
            $uploadedImage = $origName;
        }
    }
    if (isset($_POST['action'])) {
        // Determine image filename: uploaded takes precedence over manual entry
        $image = $uploadedImage ?: sanitize($_POST['image'] ?? '');
        switch ($_POST['action']) {
            case 'add_category':
                $name = sanitize($_POST['name']);
                $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
                $description = sanitize($_POST['description'] ?? '');
                
                $sql = "INSERT INTO categories (name, slug, description, image) VALUES (?, ?, ?, ?)";
                $stmt = $db->prepare($sql);
                $stmt->bind_param("ssss", $name, $slug, $description, $image);
                
                if ($stmt->execute()) {
                    $message = 'Category added successfully!';
                } else {
                    $error = 'Failed to add category. Slug may already exist.';
                }
                break;
                
            case 'update_category':
                $id = intval($_POST['category_id']);
                $name = sanitize($_POST['name']);
                $description = sanitize($_POST['description'] ?? '');
                $image = sanitize($_POST['image'] ?? '');
                
                $sql = "UPDATE categories SET name = ?, description = ?, image = ? WHERE id = ?";
                $stmt = $db->prepare($sql);
                $stmt->bind_param("sssi", $name, $description, $image, $id);
                
                if ($stmt->execute()) {
                    $message = 'Category updated successfully!';
                } else {
                    $error = 'Failed to update category.';
                }
                break;
                
            case 'delete_category':
                $id = intval($_POST['category_id']);
                $stmt = $db->prepare("UPDATE products SET category_id = NULL WHERE category_id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $message = 'Category deleted successfully!';
                break;
                
            case 'add_product':
                $name = sanitize($_POST['name']);
                $price = !empty($_POST['price']) ? floatval($_POST['price']) : null;
                $categoryId = intval($_POST['category']);
                $description = sanitize($_POST['description']);
                $image = sanitize($_POST['image'] ?? '');
                $featured = isset($_POST['featured']) ? 1 : 0;
                $hasVariants = isset($_POST['has_variants']) ? 1 : 0;
                
                // Handle product image upload
                $productImage = '';
                if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
                    $tmp = $_FILES['product_image']['tmp_name'];
                    $origName = basename($_FILES['product_image']['name']);
                    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                    $newName = uniqid('prod_') . '.' . $ext;
                    $dest = __DIR__ . '/uploads/' . $newName;
                    
                    // Create uploads directory if it doesn't exist
                    if (!file_exists(__DIR__ . '/uploads')) {
                        mkdir(__DIR__ . '/uploads', 0755, true);
                    }
                    
                    if (move_uploaded_file($tmp, $dest)) {
                        $productImage = 'uploads/' . $newName;
                    }
                }
                
                // Use uploaded image if available, otherwise use manual entry
                $image = $productImage ?: $image;
                
                $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
                
                $sql = "INSERT INTO products (name, slug, description, price, image, category_id, featured, has_variants)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $db->prepare($sql);
                if (!$stmt) {
                    $error = 'Database error: ' . $db->error;
                } else {
                    $stmt->bind_param("sssdssii", $name, $slug, $description, $price, $image, $categoryId, $featured, $hasVariants);
                    if ($stmt->execute()) {
                        $productId = $db->insert_id;
                        
                        // Handle variants if present
                        if ($hasVariants && !empty($_POST['variant_names'])) {
                            foreach ($_POST['variant_names'] as $index => $variantName) {
                                $vName = sanitize($variantName);
                                $vPrice = floatval($_POST['variant_prices'][$index]);
                                $vStock = intval($_POST['variant_stocks'][$index]);
                                $vImage = sanitize($_POST['variant_images'][$index] ?? '');
                                
                                // Handle variant image upload
                                if (isset($_FILES['variant_images_upload']['name'][$index]) && $_FILES['variant_images_upload']['error'][$index] === UPLOAD_ERR_OK) {
                                    $vTmp = $_FILES['variant_images_upload']['tmp_name'][$index];
                                    $vOrigName = basename($_FILES['variant_images_upload']['name'][$index]);
                                    $vExt = strtolower(pathinfo($vOrigName, PATHINFO_EXTENSION));
                                    $vNewName = uniqid('var_') . '.' . $vExt;
                                    $vDest = __DIR__ . '/uploads/' . $vNewName;
                                    
                                    if (move_uploaded_file($vTmp, $vDest)) {
                                        $vImage = 'uploads/' . $vNewName;
                                    }
                                }
                                
                                $vSql = "INSERT INTO product_variants (product_id, name, price, image, stock) VALUES (?, ?, ?, ?, ?)";
                                $vStmt = $db->prepare($vSql);
                                $vStmt->bind_param("issds", $productId, $vName, $vPrice, $vImage, $vStock);
                                $vStmt->execute();
                            }
                        }
                        
                        $message = 'Product added successfully!';
                    } else {
                        $error = 'Failed to add product: ' . $stmt->error;
                    }
                }
                break;
        }
    }
}

// Fetch stats
$totalProducts = $db->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
$totalOrders = $db->query("SELECT COUNT(*) as count FROM orders")->fetch_assoc()['count'];
$totalRevenue = $db->query("SELECT SUM(total) as total FROM orders WHERE status != 'cancelled'")->fetch_assoc()['total'] ?? 0;
$totalSubscribers = $db->query("SELECT COUNT(*) as count FROM subscribers")->fetch_assoc()['count'];

// Fetch orders
$orders = [];
$result = $db->query("SELECT * FROM orders ORDER BY created_at DESC");
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}

// Fetch products
$products = [];
$result = $db->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.created_at DESC");
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}

// Fetch categories
$categories = [];
$result = $db->query("SELECT * FROM categories ORDER BY name");
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}

// Load settings
$settings = json_decode(file_get_contents('settings.json'), true) ?? [
    'announcement' => 'Complimentary worldwide DHL shipping over KES 15,000 — Welcome Aboard.',
    'currency' => 'KES'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Admin — AVIWAY Dashboard</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Jost:wght@300;400;500&display=swap" rel="stylesheet" />
  <link rel="icon" href="favicon.svg" type="image/svg+xml" />
  <style>
    *,*::before,*::after{margin:0;padding:0;box-sizing:border-box}
    body{font-family:'Jost',sans-serif;background:#f4f1ea;color:#1a1a1a;line-height:1.5;-webkit-font-smoothing:antialiased}
    .admin-header{background:#1a1a1a;color:#f4f1ea;padding:1rem 2rem;display:flex;align-items:center;justify-content:space-between;}
    .admin-header h1{font-family:'Cormorant Garamond',serif;font-size:1.4rem;letter-spacing:0.15em;}
    .admin-header nav a{color:rgba(244,241,234,.7);margin-left:1.5rem;font-size:.75rem;letter-spacing:.1em;text-transform:uppercase;text-decoration:none;transition:color .3s;}
    .admin-header nav a:hover{color:#fff;}
    .admin-layout{display:grid;grid-template-columns:220px 1fr;min-height:calc(100vh - 56px);}
    .admin-sidebar{background:#fff;border-right:1px solid rgba(0,0,0,.06);padding:1.5rem 0;}
    .admin-sidebar a{display:block;padding:.75rem 1.5rem;font-size:.8rem;letter-spacing:.05em;color:rgba(26,26,26,.6);text-decoration:none;transition:all .3s;border-left:2px solid transparent;}
    .admin-sidebar a:hover{color:#1a1a1a;background:rgba(200,16,46,.04);}
    .admin-sidebar a.active{color:#c8102e;border-left-color:#c8102e;background:rgba(200,16,46,.06);font-weight:500;}
    .admin-sidebar .section-label{font-size:.65rem;letter-spacing:.12em;text-transform:uppercase;color:rgba(26,26,26,.35);padding:.75rem 1.5rem .3rem;font-weight:500;}
    .admin-main{padding:2rem;}
    .admin-main h2{font-family:'Cormorant Garamond',serif;font-size:1.8rem;margin-bottom:.3rem;}
    .admin-main .subtitle{color:rgba(26,26,26,.5);font-size:.9rem;margin-bottom:2rem;}
    .card{background:#fff;border-radius:4px;padding:1.5rem;margin-bottom:1.5rem;border:1px solid rgba(0,0,0,.06);}
    .card h3{font-size:.85rem;letter-spacing:.08em;text-transform:uppercase;margin-bottom:1rem;font-weight:600;}
    .card p{font-size:.85rem;color:rgba(26,26,26,.6);margin-bottom:1rem;}
    .upload-area{border:2px dashed rgba(0,0,0,.12);border-radius:4px;padding:2.5rem;text-align:center;cursor:pointer;transition:all .3s;position:relative;}
    .upload-area:hover{border-color:#c8102e;background:rgba(200,16,46,.03);}
    .upload-area.dragover{border-color:#c8102e;background:rgba(200,16,46,.08);}
    .upload-area .icon{font-size:2.5rem;margin-bottom:.5rem;}
    .upload-area p{font-size:.85rem;color:rgba(26,26,26,.5);margin-bottom:0;}
    .upload-area input[type=file]{position:absolute;inset:0;opacity:0;cursor:pointer;}
    .upload-preview{display:grid;grid-template-columns:repeat(auto-fill,minmax(100px,1fr));gap:12px;margin-top:1rem;}
    .upload-preview .preview-item{aspect-ratio:1;overflow:hidden;border-radius:2px;background:var(--sand);position:relative;}
    .upload-preview .preview-item img{width:100%;height:100%;object-fit:cover;}
    .btn{display:inline-block;padding:.75rem 2rem;font-size:.72rem;letter-spacing:.15em;text-transform:uppercase;border:1px solid #1a1a1a;cursor:pointer;transition:all .3s;text-decoration:none;background:transparent;color:#1a1a1a;font-family:inherit;}
    .btn-primary{background:#1a1a1a;color:#fff;border-color:#1a1a1a;}
    .btn-primary:hover{background:#c8102e;border-color:#c8102e;}
    .btn-danger{background:transparent;color:#c8102e;border-color:#c8102e;}
    .btn-danger:hover{background:#c8102e;color:#fff;}
    .btn-sm{padding:.5rem 1.2rem;font-size:.65rem;}
    .stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:1rem;margin-bottom:2rem;}
    .stat-card{background:#fff;border:1px solid rgba(0,0,0,.06);border-radius:4px;padding:1.2rem;text-align:center;}
    .stat-card .number{font-family:'Cormorant Garamond',serif;font-size:2rem;color:#1a1a1a;}
    .stat-card .label{font-size:.7rem;letter-spacing:.08em;text-transform:uppercase;color:rgba(26,26,26,.5);margin-top:.2rem;}
    .form-group{margin-bottom:1rem;}
    .form-group label{display:block;font-size:.72rem;letter-spacing:.08em;text-transform:uppercase;color:rgba(26,26,26,.6);margin-bottom:.4rem;font-weight:500;}
    .form-group input,.form-group textarea,.form-group select{width:100%;padding:.7rem .9rem;font-size:.9rem;border:1px solid rgba(0,0,0,.1);border-radius:2px;background:#fff;font-family:inherit;transition:border .3s;}
    .form-group input:focus,.form-group textarea:focus,.form-group select:focus{outline:none;border-color:#1a1a1a;}
    .form-group textarea{min-height:100px;resize:vertical;}
    .form-row{display:grid;grid-template-columns:1fr 1fr;gap:1rem;}
    .table{width:100%;border-collapse:collapse;font-size:.85rem;}
    .table th{text-align:left;font-size:.7rem;letter-spacing:.08em;text-transform:uppercase;color:rgba(26,26,26,.5);padding:.6rem .8rem;border-bottom:1px solid rgba(0,0,0,.06);font-weight:500;}
    .table td{padding:.6rem .8rem;border-bottom:1px solid rgba(0,0,0,.04);}
    .table tr:hover td{background:rgba(0,0,0,.02);}
    .badge{display:inline-block;padding:.15rem .5rem;font-size:.65rem;border-radius:10px;background:rgba(0,0,0,.05);color:rgba(26,26,26,.6);letter-spacing:.03em;}
    .badge-success{background:rgba(0,180,80,.1);color:#00b450;}
    .badge-warning{background:rgba(255,160,0,.1);color:#ffa000;}
    .badge-info{background:rgba(0,120,255,.1);color:#0078ff;}
    .toast{position:fixed;bottom:32px;right:32px;background:#1a1a1a;color:#f4f1ea;padding:16px 24px;border-radius:4px;font-size:13px;transform:translateY(80px);opacity:0;transition:all .5s cubic-bezier(.34,1.56,.64,1);z-index:9999;box-shadow:0 8px 32px rgba(0,0,0,.2);}
    .toast.show{transform:translateY(0);opacity:1;}
    .tabs{display:flex;gap:0;border-bottom:1px solid rgba(0,0,0,.06);margin-bottom:2rem;}
    .tabs .tab{padding:.7rem 1.5rem;font-size:.75rem;letter-spacing:.08em;text-transform:uppercase;cursor:pointer;border-bottom:2px solid transparent;transition:all .3s;color:rgba(26,26,26,.5);}
    .tabs .tab:hover{color:#1a1a1a;}
    .tabs .tab.active{color:#c8102e;border-color:#c8102e;}
    .tab-content{display:none;}
    .tab-content.active{display:block;}
    .two-col{display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;}
    .alert{padding:1rem;border-radius:4px;margin-bottom:1.5rem;font-size:.9rem;}
    .alert-success{background:#d4edda;color:#155724;border:1px solid #c3e6cb;}
    .alert-error{background:#f8d7da;color:#721c24;border:1px solid #f5c6cb;}
    .category-thumb{width:50px;height:50px;object-fit:cover;border-radius:2px;border:1px solid rgba(0,0,0,.1);}
    .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;display:none;align-items:center;justify-content:center;}
    .modal-overlay.show{display:flex;}
    .modal{background:#fff;border-radius:4px;padding:2rem;max-width:500px;width:90%;max-height:90vh;overflow-y:auto;}
    .modal-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:1.5rem;}
    .modal-header h3{font-size:1.2rem;font-family:'Cormorant Garamond',serif;}
    .modal-close{background:none;border:none;font-size:1.5rem;cursor:pointer;color:rgba(26,26,26,.5);}
    .modal-close:hover{color:#1a1a1a;}
    .image-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:1rem;margin-top:1rem;}
    .image-item{border:1px solid rgba(0,0,0,.1);border-radius:4px;padding:.5rem;cursor:pointer;transition:all .3s;}
    .image-item:hover{border-color:#c8102e;}
    .image-item.selected{border-color:#c8102e;background:rgba(200,16,46,.05);}
    .image-item img{width:100%;aspect-ratio:16/9;object-fit:cover;border-radius:2px;display:block;}
    .image-item p{font-size:.7rem;color:rgba(26,26,26,.6);margin-top:.3rem;word-break:break-word;}
    @media(max-width:768px){.admin-layout{grid-template-columns:1fr;}.admin-sidebar{display:none;}.form-row,.two-col{grid-template-columns:1fr;}}
  </style>
</head>
<body>
  <div class="admin-header">
    <h1>AVIWAY</h1>
    <nav>
      <a href="index.php" target="_blank">View Site</a>
      <a href="#" id="logoutBtn" style="color:#c8102e;">Logout</a>
    </nav>
  </div>
  <div class="admin-layout">
    <div class="admin-sidebar">
      <div class="section-label">Content</div>
      <a href="#" class="active" data-tab="dashboard">Dashboard</a>
      <a href="#" data-tab="products">Products</a>
      <a href="#" data-tab="categories" id="categoriesNav">Categories</a>
      <a href="#" data-tab="orders">Orders</a>
      <a href="#" data-tab="subscribers">Subscribers</a>
      <div class="section-label">Settings</div>
      <a href="#" data-tab="general">General</a>
      <a href="#" data-tab="analytics">Analytics</a>
    </div>
    <div class="admin-main">
      <?php if ($message): ?>
      <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
      <?php endif; ?>
      <?php if ($error): ?>
      <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <!-- Dashboard Tab -->
      <div class="tab-content active" id="tab-dashboard">
        <h2>Dashboard</h2>
        <p class="subtitle">Overview of your AVIWAY store.</p>
        <div class="stats-grid">
          <div class="stat-card"><div class="number"><?php echo $totalProducts; ?></div><div class="label">Products</div></div>
          <div class="stat-card"><div class="number"><?php echo $totalOrders; ?></div><div class="label">Orders</div></div>
          <div class="stat-card"><div class="number">KES <?php echo number_format($totalRevenue, 0); ?></div><div class="label">Revenue</div></div>
          <div class="stat-card"><div class="number"><?php echo $totalSubscribers; ?></div><div class="label">Subscribers</div></div>
        </div>
        <div class="card">
          <h3>Recent Orders</h3>
          <?php if (empty($orders)): ?>
          <p style="color:rgba(26,26,26,.5);font-size:.85rem;">No orders yet.</p>
          <?php else: ?>
          <table class="table">
            <thead><tr><th>Order ID</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
              <?php foreach ($orders as $order): ?>
              <tr>
                <td>#<?php echo $order['id']; ?></td>
                <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                <td>KES <?php echo number_format($order['total'], 0); ?></td>
                <td><span class="badge badge-<?php echo $order['status'] == 'completed' ? 'success' : ($order['status'] == 'pending' ? 'warning' : 'info'); ?>"><?php echo ucfirst($order['status']); ?></span></td>
                <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php endif; ?>
        </div>
      </div>

      <!-- Categories Tab -->
      <div class="tab-content" id="tab-categories">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem;margin-bottom:1.5rem;">
          <div>
            <h2>Categories</h2>
            <p class="subtitle" style="margin-bottom:0;">Manage product categories and images.</p>
          </div>
          <button class="btn btn-primary btn-sm" onclick="openCategoryModal()">+ Add Category</button>
        </div>

        <div class="card" style="padding:0;overflow-x:auto;">
          <table class="table">
            <thead>
              <tr><th>Image</th><th>Name</th><th>Slug</th><th>Products</th><th></th></tr>
            </thead>
            <tbody>
              <?php foreach ($categories as $cat): 
                $catProductCount = $db->query("SELECT COUNT(*) as count FROM products WHERE category_id = " . $cat['id'])->fetch_assoc()['count'];
              ?>
              <tr>
                <td>
                  <?php if ($cat['image']): ?>
                    <img src="<?php echo htmlspecialchars($cat['image']); ?>" class="category-thumb" alt="<?php echo htmlspecialchars($cat['name']); ?>" />
                  <?php else: ?>
                    <div class="category-thumb" style="background:#e9e3d7;display:flex;align-items:center;justify-content:center;font-size:.6rem;color:rgba(26,26,26,.4);">No IMG</div>
                  <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($cat['name']); ?></td>
                <td><?php echo htmlspecialchars($cat['slug']); ?></td>
                <td><?php echo $catProductCount; ?></td>
                <td>
                  <button class="btn btn-sm" onclick="editCategory(<?php echo $cat['id']; ?>, '<?php echo htmlspecialchars($cat['name']); ?>', '<?php echo htmlspecialchars($cat['description']); ?>', '<?php echo htmlspecialchars($cat['image']); ?>')">Edit</button>
                  <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this category? Products will be unlinked.')">
                    <input type="hidden" name="action" value="delete_category" />
                    <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>" />
                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Products Tab -->
      <div class="tab-content" id="tab-products">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:1rem;margin-bottom:1.5rem;">
          <div>
            <h2>Products</h2>
            <p class="subtitle" style="margin-bottom:0;">Manage your product catalog.</p>
          </div>
          <button class="btn btn-primary btn-sm" onclick="toggleProductForm()">+ Add Product</button>
        </div>

        <!-- Add Product Form -->
        <div class="card" id="addProductForm" style="display:none;">
          <h3>New Product</h3>
          <form method="POST" action="" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add_product" />
            <div class="form-row">
              <div class="form-group">
                <label>Product Name</label>
                <input type="text" name="name" required placeholder="e.g. The Cabin Tote" />
              </div>
              <div class="form-group">
                <label>Price (KES)</label>
                <input type="number" step="0.01" name="price" placeholder="12500" />
                <p style="font-size:.75rem;color:rgba(26,26,26,.5);margin-top:.3rem;">Leave empty if using variants</p>
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label>Category</label>
                <select name="category" required>
                  <option value="">Select category</option>
                  <?php foreach ($categories as $cat): ?>
                  <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label>Product Image</label>
                <input type="file" name="product_image" accept="image/*" />
                <p style="font-size:.75rem;color:rgba(26,26,26,.5);margin-top:.3rem;">Or enter filename: <input type="text" name="image" placeholder="image.jpg" style="margin-top:.3rem;padding:.5rem;" /></p>
              </div>
            </div>
            <div class="form-group">
              <label>Description</label>
              <textarea name="description" placeholder="Product description..."></textarea>
            </div>
            <div class="form-group">
              <label>
                <input type="checkbox" name="featured" value="1" /> Featured Product
              </label>
            </div>
            <div class="form-group">
              <label>
                <input type="checkbox" name="has_variants" value="1" id="hasVariantsCheckbox" onchange="toggleVariants()" /> This product has variants/sub-products
              </label>
            </div>

            <div id="variantsSection" style="display:none;margin-top:1.5rem;padding-top:1.5rem;border-top:1px solid rgba(0,0,0,.1);">
              <h4 style="font-size:.85rem;letter-spacing:.08em;text-transform:uppercase;margin-bottom:1rem;font-weight:600;">Variants</h4>
              <div id="variantsContainer">
                <div class="variant-row" style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr auto;gap:1rem;margin-bottom:1rem;align-items:start;">
                  <input type="text" name="variant_names[]" placeholder="Variant name (e.g. Small, Medium, Large)" style="padding:.7rem .9rem;border:1px solid rgba(0,0,0,.1);border-radius:2px;font-family:inherit;font-size:.9rem;" />
                  <input type="number" step="0.01" name="variant_prices[]" placeholder="Price" style="padding:.7rem .9rem;border:1px solid rgba(0,0,0,.1);border-radius:2px;font-family:inherit;font-size:.9rem;" />
                  <input type="number" name="variant_stocks[]" placeholder="Stock" style="padding:.7rem .9rem;border:1px solid rgba(0,0,0,.1);border-radius:2px;font-family:inherit;font-size:.9rem;" />
                  <input type="file" name="variant_images_upload[]" accept="image/*" style="padding:.3rem;font-size:.8rem;" />
                  <input type="text" name="variant_images[]" placeholder="or filename" style="padding:.7rem .9rem;border:1px solid rgba(0,0,0,.1);border-radius:2px;font-family:inherit;font-size:.85rem;" />
                  <button type="button" class="btn btn-danger btn-sm" onclick="removeVariant(this)" style="padding:.5rem 1rem;">✕</button>
                </div>
              </div>
              <button type="button" class="btn btn-sm" onclick="addVariant()" style="margin-top:.5rem;">+ Add Another Variant</button>
            </div>

            <button type="submit" class="btn btn-primary" style="margin-top:1.5rem;">Save Product</button>
          </form>
        </div>

        <!-- Product Table -->
        <div class="card" style="padding:0;overflow-x:auto;">
          <table class="table">
            <thead>
              <tr><th>Product</th><th>Price</th><th>Category</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
              <?php foreach ($products as $product): ?>
              <tr>
                <td><?php echo htmlspecialchars($product['name']); ?></td>
                <td>KES <?php echo number_format($product['price'], 0); ?></td>
                <td><?php echo htmlspecialchars($product['category_name'] ?? 'N/A'); ?></td>
                <td><span class="badge badge-<?php echo $product['featured'] ? 'success' : 'warning'; ?>"><?php echo $product['featured'] ? 'Featured' : 'Active'; ?></span></td>
                <td>
                  <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this product?')">
                    <input type="hidden" name="action" value="delete_product" />
                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>" />
                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Orders Tab -->
      <div class="tab-content" id="tab-orders">
        <h2>Orders</h2>
        <p class="subtitle">Manage customer orders.</p>
        <div class="card" style="padding:0;overflow-x:auto;">
          <table class="table">
            <thead><tr><th>Order ID</th><th>Customer</th><th>Email</th><th>Total</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
              <?php foreach ($orders as $order): ?>
              <tr>
                <td>#<?php echo $order['id']; ?></td>
                <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                <td><?php echo htmlspecialchars($order['email']); ?></td>
                <td>KES <?php echo number_format($order['total'], 0); ?></td>
                <td><span class="badge badge-<?php echo $order['status'] == 'completed' ? 'success' : ($order['status'] == 'pending' ? 'warning' : 'info'); ?>"><?php echo ucfirst($order['status']); ?></span></td>
                <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Subscribers Tab -->
      <div class="tab-content" id="tab-subscribers">
        <h2>Newsletter Subscribers</h2>
        <p class="subtitle">Manage your email list.</p>
        <div class="card" style="padding:0;overflow-x:auto;">
          <table class="table">
            <thead><tr><th>Email</th><th>Subscribed Date</th></tr></thead>
            <tbody>
              <?php
              $subs = $db->query("SELECT * FROM subscribers ORDER BY created_at DESC");
              while ($sub = $subs->fetch_assoc()):
              ?>
              <tr>
                <td><?php echo htmlspecialchars($sub['email']); ?></td>
                <td><?php echo date('M d, Y', strtotime($sub['created_at'])); ?></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- General Settings Tab -->
      <div class="tab-content" id="tab-general">
        <h2>General Settings</h2>
        <p class="subtitle">Configure your store information.</p>
        <div class="card">
          <form method="POST" action="">
            <input type="hidden" name="action" value="update_settings" />
            <div class="form-group">
              <label>Announcement Bar Text</label>
              <input type="text" name="announcement" value="<?php echo htmlspecialchars($settings['announcement']); ?>" />
            </div>
            <div class="form-group">
              <label>Currency</label>
              <select name="currency">
                <option value="KES" <?php echo $settings['currency'] == 'KES' ? 'selected' : ''; ?>>KES (Kenyan Shilling)</option>
                <option value="USD" <?php echo $settings['currency'] == 'USD' ? 'selected' : ''; ?>>USD (US Dollar)</option>
                <option value="GBP" <?php echo $settings['currency'] == 'GBP' ? 'selected' : ''; ?>>GBP (British Pound)</option>
              </select>
            </div>
            <button type="submit" class="btn btn-primary">Save Settings</button>
          </form>
        </div>

        <div class="card">
          <h3>Database</h3>
          <p>Database size and health information.</p>
          <p style="font-size:.85rem;"><strong>Database:</strong> aviway</p>
          <p style="font-size:.85rem;"><strong>Tables:</strong> products, orders, order_items, categories, subscribers</p>
          <p style="color:rgba(26,26,26,.5);font-size:.8rem;margin-top:.5rem;">To import database, run: mysql -u root aviway < database.sql</p>
        </div>
      </div>

      <!-- Analytics Tab -->
      <div class="tab-content" id="tab-analytics">
        <h2>Analytics</h2>
        <p class="subtitle">Track your store performance.</p>
        <div class="stats-grid">
          <div class="stat-card"><div class="number">0</div><div class="label">Today's Visits</div></div>
          <div class="stat-card"><div class="number"><?php echo $totalOrders; ?></div><div class="label">Total Orders</div></div>
          <div class="stat-card"><div class="number">KES <?php echo number_format($totalRevenue, 0); ?></div><div class="label">Revenue</div></div>
          <div class="stat-card"><div class="number"><?php echo $totalProducts; ?></div><div class="label">Products</div></div>
        </div>
        <div class="card">
          <h3>Analytics Setup</h3>
          <p>Connect Google Analytics or other tracking tools to monitor your store's performance.</p>
          <div class="form-group">
            <label>Google Analytics ID</label>
            <input type="text" placeholder="G-XXXXXXXXXX" />
          </div>
          <button class="btn btn-primary" onclick="showToast('Analytics settings saved!')">Save</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Category Modal -->
  <div class="modal-overlay" id="categoryModal">
    <div class="modal">
      <div class="modal-header">
        <h3 id="categoryModalTitle">Add Category</h3>
        <button class="modal-close" onclick="closeCategoryModal()">✕</button>
      </div>
      <form method="POST" action="" enctype="multipart/form-data">
        <input type="hidden" name="action" id="categoryAction" value="add_category" />
        <input type="hidden" name="category_id" id="editCategoryId" />
        <div class="form-group">
          <label>Category Name</label>
          <input type="text" name="name" id="categoryName" required placeholder="e.g. Travel Essentials" />
        </div>
        <div class="form-group">
          <label>Description</label>
          <textarea name="description" id="categoryDescription" placeholder="Category description..."></textarea>
        </div>
        <div class="form-group">
          <label>Category Image</label>
          <input type="text" name="image" id="categoryImage" placeholder="e.g. IMG-20260709-WA0002.jpg" />
          <p style="font-size:.75rem;color:rgba(26,26,26,.5);margin-top:.3rem;">Enter image filename or use image picker below</p>
          <input type="file" name="image_file" accept="image/*" />
        </div>
        
        <div class="form-group">
          <label>Available Images</label>
          <div class="image-grid" id="imageGrid">
            <?php
            $uploadDir = __DIR__ . '/';
            $images = glob($uploadDir . '*.{jpg,jpeg,png,gif,webp,tiff,bmp}', GLOB_BRACE);
            $images = array_map('basename', $images);
            foreach ($images as $img):
            ?>
            <div class="image-item" onclick="selectImage('<?php echo basename($img); ?>')">
              <img src="<?php echo basename($img); ?>" alt="<?php echo basename($img); ?>" loading="lazy" />
              <p><?php echo basename($img); ?></p>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        
        <button type="submit" class="btn btn-primary">Save Category</button>
      </form>
    </div>
  </div>

  <!-- Toast -->
  <div class="toast" id="adminToast"></div>

  <script>
    function toggleProductForm() {
      const form = document.getElementById('addProductForm');
      if (form) {
        form.style.display = form.style.display === 'none' ? 'block' : 'none';
      }
    }

    function toggleVariants() {
      const checkbox = document.getElementById('hasVariantsCheckbox');
      const section = document.getElementById('variantsSection');
      if (checkbox && section) {
        section.style.display = checkbox.checked ? 'block' : 'none';
        const priceInput = document.querySelector('input[name="price"]');
        if (priceInput) {
          priceInput.required = !checkbox.checked;
        }
      }
    }

    function addVariant() {
      const container = document.getElementById('variantsContainer');
      if (!container) return;
      const row = document.createElement('div');
      row.className = 'variant-row';
      row.style.cssText = 'display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr auto;gap:1rem;margin-bottom:1rem;align-items:start;';
      row.innerHTML = `
        <input type="text" name="variant_names[]" placeholder="Variant name (e.g. Small, Medium, Large)" style="padding:.7rem .9rem;border:1px solid rgba(0,0,0,.1);border-radius:2px;font-family:inherit;font-size:.9rem;" />
        <input type="number" step="0.01" name="variant_prices[]" placeholder="Price" style="padding:.7rem .9rem;border:1px solid rgba(0,0,0,.1);border-radius:2px;font-family:inherit;font-size:.9rem;" />
        <input type="number" name="variant_stocks[]" placeholder="Stock" style="padding:.7rem .9rem;border:1px solid rgba(0,0,0,.1);border-radius:2px;font-family:inherit;font-size:.9rem;" />
        <input type="file" name="variant_images_upload[]" accept="image/*" style="padding:.3rem;font-size:.8rem;" />
        <input type="text" name="variant_images[]" placeholder="or filename" style="padding:.7rem .9rem;border:1px solid rgba(0,0,0,.1);border-radius:2px;font-family:inherit;font-size:.85rem;" />
        <button type="button" class="btn btn-danger btn-sm" onclick="removeVariant(this)" style="padding:.5rem 1rem;">✕</button>
      `;
      container.appendChild(row);
    }

    function removeVariant(button) {
      const row = button.closest('.variant-row');
      if (row) {
        row.remove();
      }
    }

    // ===== IMAGE SELECTION =====
    function selectImage(filename) {
      document.getElementById('categoryImage').value = filename;
      document.querySelectorAll('.image-item').forEach(item => item.classList.remove('selected'));
      event.target.closest('.image-item').classList.add('selected');
    }

    // ===== CATEGORY MODAL =====
    function openCategoryModal() {
      document.getElementById('categoryModalTitle').textContent = 'Add Category';
      document.getElementById('categoryAction').value = 'add_category';
      document.getElementById('categoryName').value = '';
      document.getElementById('categoryDescription').value = '';
      document.getElementById('categoryImage').value = '';
      document.getElementById('editCategoryId').value = '';
      document.getElementById('categoryModal').classList.add('show');
    }

    function editCategory(id, name, description, image) {
      document.getElementById('categoryModalTitle').textContent = 'Edit Category';
      document.getElementById('categoryAction').value = 'update_category';
      document.getElementById('editCategoryId').value = id;
      document.getElementById('categoryName').value = name;
      document.getElementById('categoryDescription').value = description;
      document.getElementById('categoryImage').value = image || '';
      document.getElementById('categoryModal').classList.add('show');
    }

    function closeCategoryModal() {
      document.getElementById('categoryModal').classList.remove('show');
    }

    document.getElementById('categoryModal')?.addEventListener('click', function(e) {
      if (e.target === this) closeCategoryModal();
    });

    // ===== TAB NAVIGATION =====
    function showTab(tabName) {
      document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
      document.querySelectorAll('.admin-sidebar a').forEach(el => el.classList.remove('active'));
      const tabEl = document.getElementById('tab-' + tabName);
      if (tabEl) tabEl.classList.add('active');
      const sidebarLink = document.querySelector(`.admin-sidebar a[data-tab="${tabName}"]`);
      if (sidebarLink) sidebarLink.classList.add('active');
    }

    document.querySelectorAll('.admin-sidebar a[data-tab]').forEach(link => {
      link.addEventListener('click', (e) => {
        e.preventDefault();
        showTab(link.dataset.tab);
      });
    });

    // ===== TOAST =====
    const adminToast = document.getElementById('adminToast');
    let toastTimeout;

    function showToast(message) {
      if (!adminToast) return;
      adminToast.textContent = message;
      adminToast.classList.add('show');
      clearTimeout(toastTimeout);
      toastTimeout = setTimeout(() => adminToast.classList.remove('show'), 2500);
    }

    // ===== LOGOUT =====
    document.getElementById('logoutBtn')?.addEventListener('click', (e) => {
      e.preventDefault();
      showToast('Logged out successfully');
      setTimeout(() => window.location.href = 'index.php', 800);
    });

    console.log('✈️ AVIWAY Admin Dashboard loaded.');
  </script>
</body>
</html>