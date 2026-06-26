DELETE FROM order_items;
DELETE FROM reviews;
DELETE FROM products;

UPDATE categories SET name='Vapes', slug='vapes', description='Premium vape devices and pods', sort_order=1, is_active=1 WHERE id=1;
UPDATE categories SET name='Electronics', slug='electronics', description='Phones, laptops and gadgets', sort_order=2, is_active=1 WHERE id=2;
UPDATE categories SET name='Fashion', slug='fashion', description='Clothing and style', sort_order=3, is_active=1 WHERE id=3;
INSERT INTO categories (name, slug, description, sort_order, is_active)
SELECT 'Books', 'books', 'Books and reading', 4, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug='books');

INSERT INTO products (category_id, name, slug, description, short_description, price, sale_price, stock_qty, is_featured, is_active, brand, image) VALUES
((SELECT id FROM categories WHERE slug='vapes' LIMIT 1), 'GeekVape Pro Box Mod', 'geekvape-pro-mod', 'Rugged professional box mod with premium tank.', 'Pro vape mod', 89.99, 74.99, 25, 1, 1, 'GeekVape', '/assets/images/products/vape.png'),
((SELECT id FROM categories WHERE slug='vapes' LIMIT 1), 'Rainbow Pod System', 'rainbow-pod-system', 'Slim portable pod vape with iridescent finish.', 'Pod system', 49.99, NULL, 40, 1, 1, 'Lambo', '/assets/images/products/phone.png'),
((SELECT id FROM categories WHERE slug='electronics' LIMIT 1), 'MacBook Pro 16"', 'macbook-pro-16', 'Powerful laptop for work and creativity.', 'Premium laptop', 1999.99, 1799.99, 10, 1, 1, 'Apple', '/assets/images/products/laptop.png'),
((SELECT id FROM categories WHERE slug='electronics' LIMIT 1), 'Flagship Smartphone', 'flagship-smartphone', 'Triple camera smartphone with vibrant display.', '5G smartphone', 799.99, 699.99, 30, 1, 1, 'Lambo', '/assets/images/products/smartphone.png'),
((SELECT id FROM categories WHERE slug='electronics' LIMIT 1), 'Surface Pro Tablet', 'surface-pro-tablet', '2-in-1 tablet with detachable keyboard.', '2-in-1 tablet', 999.99, NULL, 15, 0, 1, 'Microsoft', '/assets/images/products/surface.png'),
((SELECT id FROM categories WHERE slug='electronics' LIMIT 1), 'Electronics Bundle', 'electronics-bundle', 'Curated tech accessories bundle.', 'Tech bundle', 299.99, 249.99, 20, 0, 1, 'Lambo', '/assets/images/products/electronics.png'),
((SELECT id FROM categories WHERE slug='fashion' LIMIT 1), 'Premium Cyan T-Shirt', 'premium-cyan-tshirt', 'Soft cotton crew neck tee.', 'Cotton tee', 29.99, 24.99, 100, 1, 1, 'Lambo', '/assets/images/products/tshirt.png'),
((SELECT id FROM categories WHERE slug='fashion' LIMIT 1), 'Fashion Collection', 'fashion-collection', 'Curated wardrobe essentials.', 'Style pack', 149.99, NULL, 50, 0, 1, 'Lambo', '/assets/images/products/fashion.png'),
((SELECT id FROM categories WHERE slug='books' LIMIT 1), 'Classic Book Set', 'classic-book-set', 'Beautiful hardcover book collection.', 'Book set', 59.99, 49.99, 35, 1, 1, 'Lambo', '/assets/images/products/books.png'),
((SELECT id FROM categories WHERE slug='books' LIMIT 1), 'Study Book Stack', 'study-book-stack', 'Stack of premium reading books.', 'Reading bundle', 39.99, NULL, 45, 0, 1, 'Lambo', '/assets/images/products/books-stack.png'),
((SELECT id FROM categories WHERE slug='electronics' LIMIT 1), 'Home Appliances Pack', 'home-appliances-pack', 'Essential home appliances collection.', 'Appliance pack', 899.99, 799.99, 8, 0, 1, 'Lambo', '/assets/images/products/appliances.png');
