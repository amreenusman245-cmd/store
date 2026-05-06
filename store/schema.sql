-- ============================================================
-- ShopForge Online Store - Database Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS shopforge CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE shopforge;

-- Categories Table
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products Table
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    discount_percent DECIMAL(5,2) DEFAULT 0.00,
    stock INT DEFAULT 0,
    is_featured TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Product Images Table (One-to-Many)
CREATE TABLE product_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    image_path VARCHAR(500) NOT NULL,
    alt_text VARCHAR(255),
    is_primary TINYINT(1) DEFAULT 0,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Users Table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(191) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    role ENUM('customer','admin') DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Orders Table
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    order_number VARCHAR(50) NOT NULL UNIQUE,
    status ENUM('pending','processing','shipped','delivered','cancelled') DEFAULT 'pending',
    subtotal DECIMAL(10,2) NOT NULL,
    discount_total DECIMAL(10,2) DEFAULT 0.00,
    shipping_cost DECIMAL(10,2) DEFAULT 0.00,
    total DECIMAL(10,2) NOT NULL,
    shipping_name VARCHAR(150),
    shipping_email VARCHAR(191),
    shipping_phone VARCHAR(20),
    shipping_address TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Order Items Table
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT,
    product_name VARCHAR(255) NOT NULL,
    product_price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    line_total DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);

-- ============================================================
-- Seed Data
-- ============================================================

INSERT INTO categories (name, slug, description) VALUES
('Electronics', 'electronics', 'Cutting-edge gadgets and devices'),
('Clothing', 'clothing', 'Modern fashion and apparel'),
('Home & Living', 'home-living', 'Furniture, decor and essentials'),
('Sports & Outdoors', 'sports-outdoors', 'Gear for every adventure'),
('Books', 'books', 'Knowledge and entertainment');

INSERT INTO products (category_id, name, slug, description, price, discount_percent, stock, is_featured) VALUES
(1, 'Wireless Pro Headphones', 'wireless-pro-headphones', 'Premium noise-cancelling headphones with 40-hour battery life, immersive 3D audio, and foldable design for travel.', 299.99, 15, 45, 1),
(1, 'Ultra Slim Laptop 15"', 'ultra-slim-laptop-15', 'Powerful ultrabook with Intel Core i7, 16GB RAM, 512GB SSD. Perfect for professionals and creators.', 1299.99, 10, 20, 1),
(1, 'Smart Watch Series X', 'smart-watch-series-x', 'Advanced health tracking, GPS, always-on display and 7-day battery. Water resistant to 50m.', 399.99, 20, 60, 1),
(1, 'Mechanical Keyboard RGB', 'mechanical-keyboard-rgb', 'Tactile switches, per-key RGB lighting, aluminum frame. The ultimate typing experience.', 149.99, 0, 80, 0),
(2, 'Classic Oxford Shirt', 'classic-oxford-shirt', 'Premium 100% cotton oxford shirt. Timeless style meets modern comfort. Available in 8 colors.', 89.99, 25, 150, 1),
(2, 'Slim Fit Chinos', 'slim-fit-chinos', 'Stretch cotton chinos with a modern slim fit. Versatile enough for office or weekend wear.', 69.99, 0, 200, 0),
(3, 'Minimalist Desk Lamp', 'minimalist-desk-lamp', 'Adjustable LED desk lamp with wireless charging base, 5 brightness levels, and USB-A port.', 79.99, 15, 90, 1),
(3, 'Ceramic Coffee Mug Set', 'ceramic-coffee-mug-set', 'Set of 4 handcrafted ceramic mugs. Microwave and dishwasher safe. Artisan glazed finish.', 44.99, 10, 120, 0),
(4, 'Trail Running Shoes', 'trail-running-shoes', 'Aggressive grip sole, waterproof upper, responsive cushioning. Conquer any terrain.', 159.99, 0, 75, 1),
(5, 'The Art of Clean Code', 'the-art-of-clean-code', 'A comprehensive guide to writing maintainable, efficient and beautiful code. 450 pages.', 39.99, 5, 300, 0);

-- Admin user (password: Admin@123)
INSERT INTO users (name, email, password, role) VALUES
('Admin User', 'admin@shopforge.com', '$2y$10$t12KIspZrTlTXbxq1eaV7uyLV1BCZdi3PlL1BbgCzNYNkFolfOWhC', 'admin');

-- Demo customer (password: Demo@123)
INSERT INTO users (name, email, password, role) VALUES
('Demo Customer', 'demo@shopforge.com', '$2y$10$nyh7.0vESOyxQG07ut4chedFHDY9eJ45KdGPhpr5ompFf4EA77pyW', 'customer');
