-- ============================================================
-- OnlineLambo — Hostinger Database Import
-- Import this via hPanel → phpMyAdmin → Import tab
-- (Do NOT include the CREATE DATABASE line — Hostinger
--  creates the DB for you; just select it before importing)
-- ============================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL,
    image VARCHAR(255) NULL,
    icon VARCHAR(100) DEFAULT '🛒',
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    description TEXT NULL,
    short_description VARCHAR(500) NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0,
    sale_price DECIMAL(10,2) NULL,
    stock_qty INT DEFAULT 0,
    sku VARCHAR(100) NULL,
    image VARCHAR(255) DEFAULT 'default-product.jpg',
    gallery JSON NULL,
    brand VARCHAR(100) NULL,
    weight VARCHAR(50) NULL,
    flavor VARCHAR(100) NULL,
    strength VARCHAR(100) NULL,
    nicotine_level VARCHAR(50) NULL,
    is_featured TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    age_restricted TINYINT(1) DEFAULT 1,
    views INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL DEFAULT '',
    last_name VARCHAR(100) NOT NULL DEFAULT '',
    email VARCHAR(255) NOT NULL UNIQUE,
    phone VARCHAR(20) NULL,
    password VARCHAR(255) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('superadmin','admin','manager') DEFAULT 'admin',
    is_active TINYINT(1) DEFAULT 1,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NULL,
    reviewer_name VARCHAR(100) NULL,
    rating TINYINT NOT NULL DEFAULT 5,
    title VARCHAR(255) NULL,
    body TEXT NULL,
    is_approved TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) NOT NULL UNIQUE,
    user_id INT NULL,
    guest_email VARCHAR(255) NULL,
    status ENUM('pending','processing','shipped','delivered','cancelled','refunded') DEFAULT 'pending',
    subtotal DECIMAL(10,2) DEFAULT 0,
    discount DECIMAL(10,2) DEFAULT 0,
    shipping DECIMAL(10,2) DEFAULT 0,
    tax DECIMAL(10,2) DEFAULT 0,
    total DECIMAL(10,2) DEFAULT 0,
    coupon_code VARCHAR(50) NULL,
    shipping_name VARCHAR(200) NULL,
    shipping_address1 VARCHAR(255) NULL,
    shipping_address2 VARCHAR(255) NULL,
    shipping_city VARCHAR(100) NULL,
    shipping_state VARCHAR(100) NULL,
    shipping_zip VARCHAR(20) NULL,
    payment_method VARCHAR(50) NULL,
    payment_status ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
    notes TEXT NULL,
    ip_address VARCHAR(50) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NULL,
    product_name VARCHAR(255) NOT NULL DEFAULT '',
    product_sku VARCHAR(100) NULL,
    quantity INT NOT NULL DEFAULT 1,
    price DECIMAL(10,2) NOT NULL DEFAULT 0,
    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    type ENUM('percent','fixed') DEFAULT 'percent',
    value DECIMAL(10,2) NOT NULL DEFAULT 0,
    min_order DECIMAL(10,2) DEFAULT 0,
    max_uses INT DEFAULT 100,
    used_count INT DEFAULT 0,
    expires_at DATE NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT NULL,
    label VARCHAR(255) NULL
);

CREATE TABLE IF NOT EXISTS newsletter (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default categories
INSERT IGNORE INTO categories (name, slug, description, icon, sort_order) VALUES
('Vapes',   'vapes',   'Premium vape devices', '💨', 1),
('Gummies', 'gummies', 'THC gummies',           '🍬', 2),
('Kratom',  'kratom',  'Kratom products',        '🌿', 3);

-- Starter products
INSERT IGNORE INTO products (category_id, name, slug, description, short_description, price, sale_price, stock_qty, is_featured, is_active, brand, image) VALUES
(1, 'Lambo Vape Pro',     'lambo-vape-pro',     'Premium rechargeable vape device with smooth draw and long battery life.', 'Top-shelf vape device', 29.99, 24.99, 50, 1, 1, 'Lambo', 'https://images.unsplash.com/photo-1607619056574-7b8d3ee536b2?w=600&h=600&fit=crop'),
(2, 'Delta Gummies 10pk', 'delta-gummies-10pk', 'Fruit-flavored premium gummies. Lab tested for quality.',                 '10 count pack',         19.99, NULL,  100, 1, 1, 'Lambo', 'https://images.unsplash.com/photo-1582058094225-26032a5d3850?w=600&h=600&fit=crop'),
(3, 'Green Kratom Powder','green-kratom-powder','Premium green vein kratom powder sourced for purity.',                   '100g bag',              34.99, 29.99, 30,  0, 1, 'Lambo', 'https://images.unsplash.com/photo-1615485925510-7e6b4e4e2f2e?w=600&h=600&fit=crop');

-- Admin account  (password: admin123  — CHANGE THIS after first login!)
INSERT IGNORE INTO admins (name, email, password, role) VALUES
('Admin', 'admin@onlinelambo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin');

-- Site settings
INSERT IGNORE INTO settings (setting_key, setting_value, label) VALUES
('site_name',               'OnlineLambo',              'Site Name'),
('site_email',              'support@onlinelambo.com',  'Site Email'),
('tax_rate',                '8.25',                     'Tax Rate'),
('shipping_flat_rate',      '7.99',                     'Flat Shipping Rate'),
('shipping_free_threshold', '50',                       'Free Shipping Threshold'),
('contact_email',           'admin@onlinelambo.com',    'Contact Email');

-- Welcome coupon
INSERT IGNORE INTO coupons (code, type, value, min_order, max_uses, is_active) VALUES
('WELCOME15', 'percent', 15, 0, 1000, 1);
