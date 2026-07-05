CREATE DATABASE IF NOT EXISTS onlinelambo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE onlinelambo;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parent_id INT NULL DEFAULT NULL,
    level TINYINT NOT NULL DEFAULT 0,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL,
    image VARCHAR(255) NULL,
    icon VARCHAR(100) DEFAULT '🛒',
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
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

-- A product's single primary category is still `products.category_id` above.
-- This table lets a product ALSO be tagged under any number of sub-categories
-- (categories with parent_id set) so it can appear under multiple sub-category
-- filters at once, e.g. a vape juice tagged under both "Fruity" and "Menthol".
CREATE TABLE IF NOT EXISTS product_subcategories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    subcategory_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_product_subcategory (product_id, subcategory_id),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (subcategory_id) REFERENCES categories(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL DEFAULT '',
    last_name VARCHAR(100) NOT NULL DEFAULT '',
    email VARCHAR(255) NOT NULL UNIQUE,
    phone VARCHAR(20) NULL,
    password VARCHAR(255) NOT NULL,
    reset_token VARCHAR(64) NULL,
    reset_expires DATETIME NULL,
    age_verified TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- A logged-in customer's saved products. One row per (user, product); the
-- unique key makes "toggle" idempotent (re-adding an already-saved product
-- is a no-op instead of a duplicate row).
CREATE TABLE IF NOT EXISTS wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_user_product (user_id, product_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('superadmin','admin','manager') DEFAULT 'admin',
    reset_token VARCHAR(64) NULL,
    reset_expires DATETIME NULL,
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

-- Top-level menu types (parent_id = NULL)
INSERT INTO categories (parent_id, name, slug, description, icon, sort_order) VALUES
(NULL, 'Vapes',      'vapes',      'Premium vape devices and disposables',        '💨', 1),
(NULL, 'Hydrotaz',   'hydrotaz',   'Hydrotaz products',                           '💧', 2),
(NULL, 'Chocolates', 'chocolates', 'Infused chocolates and edibles',              '🍫', 3),
(NULL, 'Kratom',     'kratom',     'Premium kratom powders, capsules and extracts','🌿', 4),
(NULL, 'Juices',     'juices',     'E-liquids and vape juices',                   '🧃', 5),
(NULL, 'Prerolls',   'prerolls',   'Pre-rolled products',                         '🚬', 6),
(NULL, 'Gummies',    'gummies',    'Delta gummies and edibles',                   '🍬', 7),
(NULL, 'Flower',     'flower',     'Premium flower products',                     '🌸', 8),
(NULL, 'Hardware',   'hardware',   'Vape hardware, mods and accessories',         '🔧', 9),
(NULL, 'Glasses',    'glasses',    'Smoking glasses and accessories',             '🥃', 10),
(NULL, 'Novelties',  'novelties',  'Novelty items and accessories',               '✨', 11);

-- Sub-categories (children of the top-level types above) so nav dropdowns,
-- the shop sidebar sub-category filter, and multi-tagging via
-- product_subcategories all have real data to show in local dev.
-- MySQL won't allow a subquery on `categories` while inserting into
-- `categories` in the same statement ("target table for update in FROM
-- clause"), so parent ids are the literal auto-increment ids from the
-- top-level insert above (Vapes=1, Kratom=4, Juices=5, Gummies=7 in
-- insertion order on this fresh seed).
INSERT INTO categories (parent_id, name, slug, description, icon, sort_order) VALUES
(1, 'Disposables',  'vapes-disposables',  'Single-use disposable vapes',        '💨', 1),
(1, 'Pod Systems',  'vapes-pod-systems',  'Refillable pod vape kits',            '💨', 2),
(5, 'Fruity',       'juices-fruity',      'Fruit-flavored e-liquids',            '🧃', 1),
(5, 'Menthol',      'juices-menthol',     'Menthol and ice e-liquids',           '🧃', 2),
(4, 'Powder',       'kratom-powder',      'Loose kratom powders',                '🌿', 1),
(4, 'Capsules',     'kratom-capsules',    'Pre-measured kratom capsules',        '🌿', 2),
(7, 'Delta-8',      'gummies-delta8',     'Delta-8 THC gummies',                 '🍬', 1),
(7, 'Delta-9',      'gummies-delta9',     'Delta-9 THC gummies',                 '🍬', 2),
-- Hydrotaz=2, Chocolates=3, Prerolls=6, Flower=8, Hardware=9, Glasses=10
(2, 'Original',     'hydrotaz-original',  'Original flavor Hydrotaz',            '💧', 1),
(2, 'Ice',          'hydrotaz-ice',       'Iced/cooled Hydrotaz flavor',         '💧', 2),
(3, 'Bars',         'chocolates-bars',    'Infused chocolate bars',              '🍫', 1),
(3, 'Truffles',     'chocolates-truffles','Infused chocolate truffles',          '🍫', 2),
(6, 'Indica',       'prerolls-indica',    'Indica pre-rolls',                    '🚬', 1),
(6, 'Sativa',       'prerolls-sativa',    'Sativa pre-rolls',                    '🚬', 2),
(8, 'Indica',       'flower-indica',      'Indica flower',                       '🌸', 1),
(8, 'Sativa',       'flower-sativa',      'Sativa flower',                       '🌸', 2),
(9, 'Mods',         'hardware-mods',      'Vape mods and boxes',                 '🔧', 1),
(9, 'Batteries',    'hardware-batteries', 'Replacement batteries',               '🔧', 2),
(10,'Bongs',        'glasses-bongs',      'Glass water pipes',                   '🥃', 1),
(10,'Pipes',        'glasses-pipes',      'Glass hand pipes',                    '🥃', 2);

-- The `level` column defaults to 0 and isn't set above; the admin UI computes
-- it automatically (parent's level + 1) when categories are created through
-- categories.php, but that logic doesn't run for this raw seed insert. Without
-- this, every sub-category here would show as an unindented "level 0" entry
-- in the admin category tree and filter dropdowns, indistinguishable from a
-- top-level type.
UPDATE categories SET level = 1 WHERE parent_id IS NOT NULL;

INSERT INTO products (category_id, name, slug, description, short_description, price, sale_price, stock_qty, is_featured, is_active, brand, image) VALUES
((SELECT id FROM categories WHERE slug='vapes'   LIMIT 1), 'Lambo Vape Pro',      'lambo-vape-pro',      'Premium rechargeable vape device with smooth draw and long battery life.', 'Top-shelf vape device', 29.99, 24.99, 50,  1, 1, 'Lambo', 'https://images.unsplash.com/photo-1607619056574-7b8d3ee536b2?w=600&h=600&fit=crop'),
((SELECT id FROM categories WHERE slug='gummies' LIMIT 1), 'Delta Gummies 10pk',  'delta-gummies-10pk',  'Fruit-flavored premium gummies. Lab tested for quality.',                 '10 count pack',         19.99, NULL,  100, 1, 1, 'Lambo', 'https://images.unsplash.com/photo-1582058094225-26032a5d3850?w=600&h=600&fit=crop'),
((SELECT id FROM categories WHERE slug='kratom'  LIMIT 1), 'Green Kratom Powder', 'green-kratom-powder', 'Premium green vein kratom powder sourced for purity.',                    '100g bag',              34.99, 29.99, 30,  0, 1, 'Lambo', 'https://images.unsplash.com/photo-1615485925510-7e6b4e4e2f2e?w=600&h=600&fit=crop'),
-- Sub-category products
((SELECT id FROM categories WHERE slug='vapes-disposables' LIMIT 1), 'Puff Bar Disposable 5000',      'puff-bar-disposable-5000',   'Single-use disposable vape with 5000 puffs.',            'Disposable, 5000 puffs', 14.99, NULL,  80, 0, 1, 'Lambo', '/assets/images/products/vape.png'),
((SELECT id FROM categories WHERE slug='vapes-pod-systems' LIMIT 1), 'Lambo Pod System Kit',          'lambo-pod-system-kit',       'Refillable pod vape kit with adjustable airflow.',       'Pod kit + 2 pods',       22.99, 19.99, 40, 1, 1, 'Lambo', '/assets/images/products/vape.png'),
((SELECT id FROM categories WHERE slug='juices-fruity'     LIMIT 1), 'Mango Ice E-Liquid 30ml',       'mango-ice-e-liquid-30ml',    'Ripe mango e-liquid with a cool finish.',                '30ml bottle',            16.99, NULL,  60, 0, 1, 'Lambo', '/assets/images/products/vape.png'),
((SELECT id FROM categories WHERE slug='juices-fruity'     LIMIT 1), 'Frost Mango Ice E-Liquid 30ml', 'frost-mango-ice-e-liquid-30ml','Mango e-liquid with an extra-cold menthol finish.',    '30ml bottle',            17.99, NULL,  55, 0, 1, 'Lambo', '/assets/images/products/vape.png'),
((SELECT id FROM categories WHERE slug='juices-menthol'    LIMIT 1), 'Arctic Menthol E-Liquid 30ml',  'arctic-menthol-e-liquid-30ml','Ice-cold menthol e-liquid.',                            '30ml bottle',            16.99, 13.99, 45, 0, 1, 'Lambo', '/assets/images/products/vape.png'),
((SELECT id FROM categories WHERE slug='kratom-powder'     LIMIT 1), 'Red Bali Kratom Powder',        'red-bali-kratom-powder',     'Premium red vein Bali kratom powder.',                   '100g bag',               27.99, NULL,  35, 0, 1, 'Lambo', '/assets/images/products/books-stack.png'),
((SELECT id FROM categories WHERE slug='kratom-capsules'   LIMIT 1), 'Kratom Capsules 60ct',          'kratom-capsules-60ct',       'Pre-measured kratom capsules for consistent dosing.',    '60 count bottle',        24.99, NULL,  50, 0, 1, 'Lambo', '/assets/images/products/books-stack.png'),
((SELECT id FROM categories WHERE slug='gummies-delta8'    LIMIT 1), 'Delta-8 Watermelon Gummies',    'delta-8-watermelon-gummies', 'Watermelon-flavored Delta-8 THC gummies.',              '10 count pack',          21.99, NULL,  40, 1, 1, 'Lambo', '/assets/images/products/tshirt.png'),
((SELECT id FROM categories WHERE slug='gummies-delta9'    LIMIT 1), 'Delta-9 Mixed Berry Gummies',   'delta-9-mixed-berry-gummies','Mixed berry Delta-9 THC gummies.',                      '10 count pack',          23.99, 19.99, 40, 0, 1, 'Lambo', '/assets/images/products/tshirt.png'),
((SELECT id FROM categories WHERE slug='hydrotaz-original'  LIMIT 1), 'Hydrotaz Original 10ml',        'hydrotaz-original-10ml',     'Original flavor Hydrotaz e-liquid.',                    '10ml bottle',            12.99, NULL,  50, 0, 1, 'Lambo', '/assets/images/products/vape.png'),
((SELECT id FROM categories WHERE slug='hydrotaz-ice'       LIMIT 1), 'Hydrotaz Ice 10ml',             'hydrotaz-ice-10ml',          'Iced Hydrotaz flavor with a cool finish.',              '10ml bottle',            12.99, 10.99, 50, 0, 1, 'Lambo', '/assets/images/products/vape.png'),
((SELECT id FROM categories WHERE slug='chocolates-bars'    LIMIT 1), 'Milk Chocolate Bar 100mg',      'milk-chocolate-bar-100mg',   'Infused milk chocolate bar, 100mg total.',              '1 bar',                  18.99, NULL,  30, 0, 1, 'Lambo', '/assets/images/products/tshirt.png'),
((SELECT id FROM categories WHERE slug='chocolates-truffles' LIMIT 1), 'Assorted Truffles 6pk',        'assorted-truffles-6pk',      'Assorted infused chocolate truffles.',                  '6 count box',            22.99, 19.99, 25, 1, 1, 'Lambo', '/assets/images/products/tshirt.png'),
((SELECT id FROM categories WHERE slug='prerolls-indica'    LIMIT 1), 'Indica Preroll 1g',             'indica-preroll-1g',          'Single indica pre-roll, 1 gram.',                       '1g preroll',             9.99,  NULL,  60, 0, 1, 'Lambo', '/assets/images/products/books.png'),
((SELECT id FROM categories WHERE slug='prerolls-sativa'    LIMIT 1), 'Sativa Preroll 1g',             'sativa-preroll-1g',          'Single sativa pre-roll, 1 gram.',                       '1g preroll',             9.99,  NULL,  60, 0, 1, 'Lambo', '/assets/images/products/books.png'),
((SELECT id FROM categories WHERE slug='flower-indica'      LIMIT 1), 'Indica Flower 3.5g',            'indica-flower-3-5g',         'Premium indica flower, 3.5 gram eighth.',               '3.5g (eighth)',          39.99, NULL,  20, 0, 1, 'Lambo', '/assets/images/products/fashion.png'),
((SELECT id FROM categories WHERE slug='flower-sativa'      LIMIT 1), 'Sativa Flower 3.5g',            'sativa-flower-3-5g',         'Premium sativa flower, 3.5 gram eighth.',               '3.5g (eighth)',          39.99, 34.99, 20, 0, 1, 'Lambo', '/assets/images/products/fashion.png'),
((SELECT id FROM categories WHERE slug='hardware-mods'      LIMIT 1), 'Lambo Box Mod',                 'lambo-box-mod',              'Adjustable-wattage box mod.',                           'Mod only',               44.99, NULL,  25, 1, 1, 'Lambo', '/assets/images/products/laptop.png'),
((SELECT id FROM categories WHERE slug='hardware-batteries' LIMIT 1), '18650 Battery 2-Pack',          '18650-battery-2-pack',       'Rechargeable 18650 batteries, pack of 2.',              '2 pack',                 14.99, NULL,  60, 0, 1, 'Lambo', '/assets/images/products/laptop.png'),
((SELECT id FROM categories WHERE slug='glasses-bongs'      LIMIT 1), '9-Inch Beaker Bong',            '9-inch-beaker-bong',         'Classic 9-inch glass beaker water pipe.',               '9-inch bong',            49.99, 39.99, 15, 0, 1, 'Lambo', '/assets/images/products/appliances.png'),
((SELECT id FROM categories WHERE slug='glasses-pipes'      LIMIT 1), 'Glass Hand Pipe',               'glass-hand-pipe',            'Compact glass hand pipe.',                              '1 pipe',                 19.99, NULL,  40, 0, 1, 'Lambo', '/assets/images/products/appliances.png');

-- Demonstrates a product tagged under multiple sub-categories at once
-- (see the product_subcategories table comment above).
INSERT INTO product_subcategories (product_id, subcategory_id) VALUES
((SELECT id FROM products WHERE slug='frost-mango-ice-e-liquid-30ml' LIMIT 1), (SELECT id FROM categories WHERE slug='juices-menthol' LIMIT 1));

-- password: admin123
INSERT INTO admins (name, email, password, role) VALUES
('Admin', 'admin@onlinelambo.com', '$2y$10$y4GUrHjmHdJb.cdnGN0Q1OQH/Q2/KQPFCSWyHjyJoBFmxRhFbzI0O', 'superadmin');

INSERT INTO settings (setting_key, setting_value, label) VALUES
('site_name', 'OnlineLambo', 'Site Name'),
('site_email', 'support@onlinelambo.com', 'Site Email'),
('tax_rate', '8.25', 'Tax Rate'),
('shipping_flat_rate', '7.99', 'Flat Shipping Rate'),
('shipping_free_threshold', '50', 'Free Shipping Threshold'),
('contact_email', 'admin@onlinelambo.com', 'Contact Email');

INSERT INTO coupons (code, type, value, min_order, max_uses, is_active) VALUES
('WELCOME15', 'percent', 15, 0, 1000, 1);
