-- Clothes Store Database
-- Run this SQL file in your MySQL database to set up the store

CREATE DATABASE IF NOT EXISTS clothes_store;
USE clothes_store;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    is_admin TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    sale_price DECIMAL(10, 2) DEFAULT NULL,
    category_id INT,
    image VARCHAR(255),
    size VARCHAR(50),
    color VARCHAR(50),
    stock INT DEFAULT 0,
    is_featured TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Orders table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    total_amount DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    shipping_address TEXT NOT NULL,
    shipping_city VARCHAR(100) NOT NULL,
    shipping_zip VARCHAR(20) NOT NULL,
    payment_method VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Order items table
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    product_id INT,
    quantity INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Cart table (for session-based cart stored in DB)
CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(255) NOT NULL,
    product_id INT,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Insert default admin user (password: admin123)
INSERT INTO users (username, email, password, full_name, is_admin) VALUES
('admin', 'admin@clothesstore.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uOEKPFM.Ke', 'Admin User', 1);

-- Insert categories
INSERT INTO categories (name, description) VALUES
('Men', 'Men\'s clothing collection'),
('Women', 'Women\'s clothing collection'),
('Kids', 'Kids clothing collection'),
('Accessories', 'Fashion accessories'),
('Shoes', 'Footwear collection');

-- Insert sample products
INSERT INTO products (name, description, price, sale_price, category_id, image, size, color, stock, is_featured) VALUES
('Classic White Shirt', 'Premium cotton white shirt, perfect for any occasion. Comfortable fit with modern styling.', 49.99, 39.99, 1, 'shirt-white.jpg', 'S,M,L,XL', 'White', 50, 1),
('Slim Fit Jeans', 'Modern slim fit jeans made from premium denim. Comfortable stretch fabric.', 79.99, NULL, 1, 'jeans-slim.jpg', '30,32,34,36', 'Blue', 35, 1),
('Summer Floral Dress', 'Beautiful floral print summer dress. Light and breathable fabric perfect for warm days.', 69.99, 54.99, 2, 'dress-floral.jpg', 'XS,S,M,L', 'Multi', 40, 1),
('Leather Jacket', 'Genuine leather jacket with modern design. Warm and stylish for any season.', 199.99, 159.99, 1, 'jacket-leather.jpg', 'S,M,L,XL', 'Black', 20, 1),
('Running Sneakers', 'Lightweight running sneakers with cushioned sole. Perfect for daily exercise.', 89.99, NULL, 5, 'sneakers-run.jpg', '7,8,9,10,11', 'White/Blue', 60, 0),
('Wool Sweater', 'Soft merino wool sweater. Warm and cozy for cold weather.', 59.99, 44.99, 2, 'sweater-wool.jpg', 'S,M,L,XL', 'Gray', 30, 0),
('Kids T-Shirt Pack', 'Pack of 3 colorful t-shirts for kids. 100% organic cotton.', 29.99, NULL, 3, 'kids-tshirt.jpg', '4-5Y,6-7Y,8-9Y', 'Multi', 100, 0),
('Designer Sunglasses', 'UV protection designer sunglasses. Lightweight frame with polarized lenses.', 129.99, 99.99, 4, 'sunglasses.jpg', 'One Size', 'Black', 25, 1),
('Formal Blazer', 'Tailored formal blazer for professional settings. Premium fabric with satin lining.', 149.99, NULL, 1, 'blazer-formal.jpg', 'S,M,L,XL,XXL', 'Navy', 15, 0),
('Yoga Pants', 'High-waist yoga pants with moisture-wicking fabric. Perfect for workouts.', 44.99, 34.99, 2, 'yoga-pants.jpg', 'XS,S,M,L,XL', 'Black', 75, 0),
('Canvas Backpack', 'Durable canvas backpack with laptop compartment. Multiple pockets for organization.', 54.99, NULL, 4, 'backpack.jpg', 'One Size', 'Olive', 45, 0),
('Kids Sneakers', 'Comfortable and durable sneakers for active kids. Velcro closure for easy wear.', 39.99, 29.99, 3, 'kids-sneakers.jpg', '1,2,3,4,5', 'Pink/Blue', 55, 0);

-- Insert sample reviews/wishlist table (optional)
CREATE TABLE IF NOT EXISTS wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    product_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_wishlist (user_id, product_id)
);
