<?php
require_once 'config.php';

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'products':
        getProducts();
        break;
    case 'product':
        getProduct();
        break;
    case 'categories':
        getCategories();
        break;
    case 'orders':
        handleOrders();
        break;
    case 'newsletter':
        handleNewsletter();
        break;
    default:
        jsonResponse(['error' => 'Invalid action'], 400);
}

function getProducts() {
    $db = getDB();
    $category = $_GET['category'] ?? null;
    
    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id";
    
    if ($category) {
        $sql .= " WHERE c.slug = ?";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("s", $category);
    } else {
        $stmt = $db->prepare($sql);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $products = [];
    
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    
    jsonResponse($products);
}

function getProduct() {
    $db = getDB();
    $slug = $_GET['slug'] ?? '';
    
    $sql = "SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.slug = ?";
    
    $stmt = $db->prepare($sql);
    $stmt->bind_param("s", $slug);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    
    if ($product) {
        jsonResponse($product);
    } else {
        jsonResponse(['error' => 'Product not found'], 404);
    }
}

function getCategories() {
    $db = getDB();
    $result = $db->query("SELECT * FROM categories ORDER BY name");
    $categories = [];
    
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
    
    jsonResponse($categories);
}

function handleOrders() {
    $db = getDB();
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        $name = sanitize($input['name'] ?? '');
        $email = sanitize($input['email'] ?? '');
        $phone = sanitize($input['phone'] ?? '');
        $address = sanitize($input['address'] ?? '');
        $items = $input['items'] ?? [];
        $total = floatval($input['total'] ?? 0);
        $payment = sanitize($input['payment'] ?? 'mpesa');
        
        if (!$name || !$email || !$address || empty($items)) {
            jsonResponse(['error' => 'Missing required fields'], 400);
        }
        
        $sql = "INSERT INTO orders (customer_name, email, phone, shipping_address, total, payment_method) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("ssssds", $name, $email, $phone, $address, $total, $payment);
        
        if ($stmt->execute()) {
            $orderId = $db->insert_id;
            
            // Insert order items
            $itemSql = "INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)";
            $itemStmt = $db->prepare($itemSql);
            
            foreach ($items as $item) {
                $productId = intval($item['id']);
                $quantity = intval($item['quantity']);
                $price = floatval($item['price']);
                $itemStmt->bind_param("iiid", $orderId, $productId, $quantity, $price);
                $itemStmt->execute();
            }
            
            jsonResponse([
                'success' => true,
                'order_id' => $orderId,
                'message' => 'Order placed successfully'
            ]);
        } else {
            jsonResponse(['error' => 'Failed to create order'], 500);
        }
    } else {
        // GET - fetch orders (admin)
        $orders = [];
        $result = $db->query("SELECT * FROM orders ORDER BY created_at DESC");
        while ($row = $result->fetch_assoc()) {
            $orders[] = $row;
        }
        jsonResponse($orders);
    }
}

function handleNewsletter() {
    $db = getDB();
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $email = sanitize($input['email'] ?? '');
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(['error' => 'Invalid email'], 400);
        }
        
        $sql = "INSERT IGNORE INTO subscribers (email) VALUES (?)";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("s", $email);
        
        if ($stmt->execute()) {
            jsonResponse(['success' => true, 'message' => 'Subscribed successfully']);
        } else {
            jsonResponse(['error' => 'Subscription failed'], 500);
        }
    }
}
?>