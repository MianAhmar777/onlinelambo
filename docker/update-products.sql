DELETE FROM order_items;
DELETE FROM reviews;
DELETE FROM products;
DELETE FROM categories;

-- Top-level menu types
INSERT INTO categories (parent_id, name, slug, description, icon, sort_order) VALUES
(NULL, 'Vapes',      'vapes',      'Premium vape devices and disposables',         '💨', 1),
(NULL, 'Hydrotaz',   'hydrotaz',   'Hydrotaz products',                            '💧', 2),
(NULL, 'Chocolates', 'chocolates', 'Infused chocolates and edibles',               '🍫', 3),
(NULL, 'Kratom',     'kratom',     'Premium kratom powders, capsules and extracts', '🌿', 4),
(NULL, 'Juices',     'juices',     'E-liquids and vape juices',                    '🧃', 5),
(NULL, 'Prerolls',   'prerolls',   'Pre-rolled products',                          '🚬', 6),
(NULL, 'Gummies',    'gummies',    'Delta gummies and edibles',                    '🍬', 7),
(NULL, 'Flower',     'flower',     'Premium flower products',                      '🌸', 8),
(NULL, 'Hardware',   'hardware',   'Vape hardware, mods and accessories',          '🔧', 9),
(NULL, 'Glasses',    'glasses',    'Smoking glasses and accessories',              '🥃', 10),
(NULL, 'Novelties',  'novelties',  'Novelty items and accessories',                '✨', 11);

INSERT INTO products (category_id, name, slug, description, short_description, price, sale_price, stock_qty, is_featured, is_active, brand, image) VALUES
((SELECT id FROM categories WHERE slug='vapes'    LIMIT 1), 'GeekVape Pro Box Mod',  'geekvape-pro-mod',    'Rugged professional box mod with premium tank.',   'Pro vape mod',  89.99, 74.99, 25, 1, 1, 'GeekVape', '/assets/images/products/vape.png'),
((SELECT id FROM categories WHERE slug='vapes'    LIMIT 1), 'Rainbow Pod System',    'rainbow-pod-system',  'Slim portable pod vape with iridescent finish.',   'Pod system',    49.99, NULL,  40, 1, 1, 'Lambo',    '/assets/images/products/vape.png'),
((SELECT id FROM categories WHERE slug='gummies'  LIMIT 1), 'Delta Gummies 10pk',   'delta-gummies-10pk',  'Fruit-flavored premium gummies. Lab tested.',      '10 count pack', 19.99, NULL, 100, 1, 1, 'Lambo',    '/assets/images/products/tshirt.png'),
((SELECT id FROM categories WHERE slug='kratom'   LIMIT 1), 'Green Kratom Powder',  'green-kratom-powder', 'Premium green vein kratom powder for purity.',     '100g bag',      34.99, 29.99, 30, 0, 1, 'Lambo',    '/assets/images/products/books-stack.png'),
((SELECT id FROM categories WHERE slug='juices'   LIMIT 1), 'Blue Razz E-Liquid',   'blue-razz-e-liquid',  '60ml blue raspberry flavored vape juice.',         '60ml bottle',   14.99, 12.99, 60, 1, 1, 'Lambo',    '/assets/images/products/electronics.png'),
((SELECT id FROM categories WHERE slug='prerolls' LIMIT 1), 'Classic Preroll 5pk',  'classic-preroll-5pk', 'Premium hand-rolled prerolls, 5-pack.',            '5-pack',        24.99, NULL,  50, 0, 1, 'Lambo',    '/assets/images/products/books.png'),
((SELECT id FROM categories WHERE slug='flower'   LIMIT 1), 'Premium Flower 3.5g',  'premium-flower-35g',  'Top-shelf premium flower, 3.5g.',                  '3.5g bag',      39.99, 34.99, 40, 1, 1, 'Lambo',    '/assets/images/products/fashion.png'),
((SELECT id FROM categories WHERE slug='hardware' LIMIT 1), 'Pro Grinder Kit',      'pro-grinder-kit',     'Heavy-duty 4-piece herb grinder.',                 'Grinder kit',   29.99, 24.99, 35, 0, 1, 'Lambo',    '/assets/images/products/laptop.png');
