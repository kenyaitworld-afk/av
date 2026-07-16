# AVIWAY — Premium Aviation Lifestyle E-commerce

A complete PHP/MySQL e-commerce website for AVIWAY, Africa's premium aviation lifestyle brand.

## System Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- Composer (optional, for dependencies)

## Installation

### 1. Import Database

```bash
mysql -u root -p < database.sql
```

If you need to create the database first:
```bash
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS aviway CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p aviway < database.sql
```

### 2. Configure Database Connection

Edit `config.php` and update the database credentials:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Your MySQL username
define('DB_PASS', '');            // Your MySQL password
define('DB_NAME', 'aviway');
```

### 3. Set Permissions

Ensure the web server has write access to `settings.json`:

```bash
chmod 666 settings.json
# or
chown www-data:www-data settings.json
```

### 4. Deploy to Web Server

**Apache:**
```bash
# Copy all files to your web directory
cp -r * /var/www/html/aviway/

# Set permissions
chown -R www-data:www-data /var/www/html/aviway/
chmod -R 755 /var/www/html/aviway/
```

**Nginx:**
```bash
cp -r * /usr/share/nginx/html/aviway/
chown -R nginx:nginx /usr/share/nginx/html/aviway/
```

### 5. Access the Website

- **Storefront:** http://localhost/aviway/index.php
- **Admin Panel:** http://localhost/aviway/admin.php
- **API Endpoint:** http://localhost/aviway/api.php

## Project Structure

```
aviway/
├── database.sql          # MySQL database schema
├── config.php            # Database configuration & helpers
├── api.php               # RESTful API endpoints
├── index.php             # Homepage
├── shop.php        # Shop/collection page
├── product-detail.php    # Single product page
├── admin.php             # Admin dashboard
├── settings.json         # Store settings
├── script.js             # Frontend JavaScript
├── styles.css            # Stylesheet
├── favicon.svg           # Site favicon
├── IMG-*.jpg             # Product images
└── README.md             # This file
```

## Database Schema

### Tables

1. **categories** — Product categories
   - id, name, slug, image, description, created_at

2. **products** — Product catalog
   - id, name, slug, description, price, image, category_id, featured, created_at

3. **orders** — Customer orders
   - id, customer_name, email, phone, shipping_address, total, status, payment_method, mpesa_receipt, notes, created_at

4. **order_items** — Individual items in orders
   - id, order_id, product_id, quantity, price

5. **subscribers** — Newsletter subscribers
   - id, email, created_at

## API Endpoints

### GET /api.php?action=products
Returns all products (optionally filter by category)

**Parameters:**
- `category` (optional) — Category slug to filter

**Example:**
```
GET /api.php?action=products
GET /api.php?action=products&category=travel-essentials
```

### GET /api.php?action=product&slug=cabin-tote
Returns a single product by slug

### GET /api.php?action=categories
Returns all categories

### POST /api.php?action=orders
Creates a new order

**Request Body:**
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "phone": "+254712345678",
  "address": "123 Mombasa Road, Nairobi",
  "items": [
    {"id": 1, "quantity": 2, "price": 12500}
  ],
  "total": 25000,
  "payment": "mpesa"
}
```

### POST /api.php?action=newsletter
Subscribes an email to the newsletter

**Request Body:**
```json
{
  "email": "user@example.com"
}
```

## Features

### Customer Features
- Responsive product catalog
- Category filtering
- Product detail pages with related products
- Shopping cart (localStorage persistence)
- Wishlist functionality
- Newsletter subscription
- Mobile-responsive design

### Admin Features
- Dashboard with stats (products, orders, revenue, subscribers)
- Product management (add/delete)
- Order management
- Newsletter subscriber list
- Settings management (announcement bar, currency)
- Recent orders view

## Default Products

The database comes pre-loaded with sample products:
- The Cabin Tote — KES 12,500
- Passport Folio — KES 6,200
- Sleep Hood Mask — KES 4,800
- Everyday Pouch — KES 5,400

## Customization

### Update Site Settings

Edit `settings.json`:
```json
{
    "announcement": "Your announcement text here",
    "currency": "KES"
}
```

### Add New Products

Via Admin Panel:
1. Go to http://localhost/aviway/admin.php
2. Click "Products" in sidebar
3. Click "+ Add Product"
4. Fill in the form and save

### Add New Categories

Directly in MySQL:
```sql
INSERT INTO categories (name, slug, description) 
VALUES ('New Category', 'new-category', 'Category description');
```

## Security Considerations

For production deployment:

1. **Move config.php outside web root**
2. **Enable HTTPS**
3. **Add admin authentication** (currently no login)
4. **Enable CSRF protection** for forms
5. **Validate and sanitize all inputs** (partially implemented)
6. **Use prepared statements** (already implemented)
7. **Restrict file uploads** if adding upload functionality
8. **Set proper file permissions**
9. **Enable error logging** instead of displaying errors

## Troubleshooting

### "Connection failed" Error
- Check MySQL is running: `systemctl status mysql`
- Verify credentials in `config.php`
- Ensure database exists: `mysql -u root -p -e "SHOW DATABASES;"`

### Products not showing
- Check database has products: `mysql -u root -p aviway -e "SELECT * FROM products;"`
- Verify file permissions
- Check PHP error logs: `/var/log/apache2/error.log`

### Images not loading
- Ensure image files (IMG-*.jpg) are in the project root
- Check file permissions: `chmod 644 IMG-*.jpg`

## Support

For issues or questions about this implementation, refer to the inline code comments or contact your development team.

## License

Proprietary — AVIWAY Premium Aviation Lifestyle Brand# av
# av
