# StyleHub - Clothes Selling Website

A complete PHP/MySQL e-commerce website for selling clothes.

## Features

- 🛍️ Product catalog with categories
- 🔍 Search functionality
- 🛒 Shopping cart (session-based)
- 💳 Checkout system
- 👤 User registration & login
- ⚙️ Admin panel (add/edit/delete products)
- 📱 Fully responsive design
- 💰 Sale prices & featured products
- 📦 Stock management
- 📊 Order tracking

## Tech Stack

- **Backend:** PHP 7.4+
- **Database:** MySQL / MariaDB
- **Frontend:** HTML5, CSS3
- **Server:** Apache / Nginx (with PHP)

## Setup Instructions

### 1. Requirements
- PHP 7.4 or higher
- MySQL 5.7+ or MariaDB 10.3+
- Apache/Nginx web server with PHP support
- (Or use XAMPP/WAMP/MAMP for local development)

### 2. Database Setup

1. Open phpMyAdmin or your MySQL client
2. Import the `database.sql` file:
   ```sql
   source database.sql;
   ```
   Or run the SQL commands manually.

### 3. Configuration

Edit `config.php` and update database credentials:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'clothes_store');
```

### 4. File Permissions

Create the uploads directory and set permissions:
```bash
mkdir uploads
chmod 755 uploads
```

### 5. Access the Site

- **Store:** `http://localhost/index.php`
- **Admin:** `http://localhost/admin.php`
- **Admin Login:** username: `admin` / password: `admin123`

## File Structure

```
├── config.php          # Database configuration & helpers
├── database.sql        # Database schema & sample data
├── index.php           # Homepage / Product listing
├── product.php         # Single product page
├── cart.php            # Shopping cart
├── checkout.php        # Checkout page
├── login.php           # User login
├── register.php        # User registration
├── logout.php          # Logout handler
├── admin.php           # Admin dashboard
├── css/
│   └── style.css       # Main stylesheet
├── includes/
│   ├── header.php      # Site header
│   └── footer.php      # Site footer
└── uploads/            # Product images directory
```

## Default Login

- **Admin:** admin / admin123
- Or register a new account from the registration page

## Database Tables

| Table | Description |
|-------|-------------|
| users | Customer & admin accounts |
| categories | Product categories |
| products | Clothing products |
| orders | Customer orders |
| order_items | Items in each order |
| cart | Shopping cart items |
| wishlist | User wishlists |

## Customization

- Change site name in `config.php` (`SITE_NAME`)
- Modify colors in `css/style.css` (CSS variables at top)
- Add categories through admin panel
- Upload product images through admin panel
