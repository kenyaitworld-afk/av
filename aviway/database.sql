-- AVIWAY Premium Aviation Lifestyle E-commerce Database

CREATE DATABASE IF NOT EXISTS aviway;
USE aviway;

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    image VARCHAR(255),
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Product variants table
CREATE TABLE IF NOT EXISTS product_variants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    name VARCHAR(200) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255),
    stock INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Products table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    description TEXT,
    price DECIMAL(10,2),
    image VARCHAR(255),
    category_id INT,
    featured BOOLEAN DEFAULT FALSE,
    has_variants BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Orders table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(200) NOT NULL,
    email VARCHAR(200) NOT NULL,
    phone VARCHAR(50),
    shipping_address TEXT NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'processing', 'shipped', 'completed', 'cancelled') DEFAULT 'pending',
    payment_method VARCHAR(50) DEFAULT 'mpesa',
    mpesa_receipt VARCHAR(100),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Order items
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Newsletter subscribers
CREATE TABLE IF NOT EXISTS subscribers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(200) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default categories
INSERT IGNORE INTO categories (name, slug, description, image) VALUES
('Travel Essentials', 'travel-essentials', 'Premium bags, passport folios, and travel accessories.', 'IMG-20260709-WA0003.jpg'),
('Everyday Essentials', 'everyday-essentials', 'Versatile pieces for daily life.', 'IMG-20260709-WA0004.jpg'),
('Limited Editions', 'limited-editions', 'Exclusive drops for collectors.', 'IMG-20260709-WA0002.jpg');

-- Insert sample products
INSERT IGNORE INTO products (name, slug, description, price, image, category_id, featured) VALUES
('The Cabin Tote', 'cabin-tote', 'Heavyweight cotton tote with YKK zippers and padded laptop sleeve.', 12500.00, 'IMG-20260709-WA0003.jpg', 1, TRUE),
('Passport Folio', 'passport-folio', 'Premium passport holder with multiple card slots.', 6200.00, 'IMG-20260709-WA0004.jpg', 1, TRUE),
('Sleep Hood Mask', 'sleep-hood-mask', 'Crew-tested sleep mask with built-in hood.', 4800.00, 'IMG-20260709-WA0002.jpg', 1, FALSE),
('Everyday Pouch', 'everyday-pouch', 'Crossbody pouch for daily essentials.', 5400.00, 'IMG-20260709-WA0003.jpg', 2, TRUE);