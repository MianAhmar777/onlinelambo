-- ============================================================
-- OnlineLambo — P3 Schema Reconciliation Migration
-- ============================================================
-- SAFE TO RE-RUN. Every statement uses IF NOT EXISTS / IF EXISTS
-- (MySQL 8.0+ / MariaDB 10.5+ support these on ALTER TABLE).
--
-- WHY THIS EXISTS:
-- The shipped database.sql already matches the code. Mismatch errors
-- ("sort_order missing", etc.) happen when the LIVE database was built
-- from an older dump. This migration adds anything an older DB might be
-- missing and aligns enums — without disturbing data or correct columns.
--
-- HOW TO RUN:
--   phpMyAdmin → your DB → SQL tab → paste → Go
--   (or: mysql -u USER -p DBNAME < schema-reconcile.sql)
-- ============================================================

-- ---------- categories ----------
ALTER TABLE `categories` ADD COLUMN IF NOT EXISTS `parent_id` INT NULL DEFAULT NULL AFTER `id`;
ALTER TABLE `categories` ADD COLUMN IF NOT EXISTS `level` TINYINT NOT NULL DEFAULT 0 AFTER `parent_id`;
ALTER TABLE `categories` ADD COLUMN IF NOT EXISTS `description` TEXT NULL AFTER `slug`;
ALTER TABLE `categories` ADD COLUMN IF NOT EXISTS `image` VARCHAR(255) NULL AFTER `description`;
ALTER TABLE `categories` ADD COLUMN IF NOT EXISTS `icon` VARCHAR(100) DEFAULT '🛒' AFTER `image`;
ALTER TABLE `categories` ADD COLUMN IF NOT EXISTS `sort_order` INT DEFAULT 0 AFTER `icon`;
ALTER TABLE `categories` ADD COLUMN IF NOT EXISTS `is_active` TINYINT(1) DEFAULT 1 AFTER `sort_order`;
ALTER TABLE `categories` ADD COLUMN IF NOT EXISTS `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP;
-- Existing rows with no parent are already top-level (level 0) by default.
-- Backfill `level` for any pre-existing sub-categories based on their parent's level:
UPDATE `categories` child
JOIN `categories` parent ON child.parent_id = parent.id
SET child.level = parent.level + 1
WHERE child.parent_id IS NOT NULL;

-- ---------- products ----------
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `short_description` VARCHAR(500) NULL AFTER `description`;
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `sale_price` DECIMAL(10,2) DEFAULT NULL AFTER `price`;
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `stock_qty` INT DEFAULT 0 AFTER `sale_price`;
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `sku` VARCHAR(100) NULL AFTER `stock_qty`;
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `image` VARCHAR(255) DEFAULT 'default-product.jpg' AFTER `sku`;
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `gallery` JSON NULL AFTER `image`;
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `brand` VARCHAR(100) NULL AFTER `gallery`;
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `weight` VARCHAR(50) NULL AFTER `brand`;
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `flavor` VARCHAR(100) NULL AFTER `weight`;
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `strength` VARCHAR(100) NULL AFTER `flavor`;
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `nicotine_level` VARCHAR(50) NULL AFTER `strength`;
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `is_featured` TINYINT(1) DEFAULT 0 AFTER `nicotine_level`;
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `is_active` TINYINT(1) DEFAULT 1 AFTER `is_featured`;
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `age_restricted` TINYINT(1) DEFAULT 1 AFTER `is_active`;
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `views` INT DEFAULT 0 AFTER `age_restricted`;
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE `products` ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- ---------- users ----------
-- (first_name/last_name already corrected in P1; these guard older DBs)
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `first_name` VARCHAR(100) NOT NULL DEFAULT '' AFTER `id`;
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `last_name` VARCHAR(100) NOT NULL DEFAULT '' AFTER `first_name`;
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `phone` VARCHAR(20) NULL AFTER `password`;
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `is_active` TINYINT(1) DEFAULT 1;
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `age_verified` TINYINT(1) DEFAULT 0;
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP;
-- Password-reset columns (added for forgot-password flow):
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `reset_token` VARCHAR(64) NULL;
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `reset_expires` DATETIME NULL;
-- If an OLD DB still has a single `name` column, split it once, then drop it:
-- (uncomment only if your users table actually has a `name` column)
-- UPDATE `users` SET
--   first_name = SUBSTRING_INDEX(`name`,' ',1),
--   last_name  = TRIM(SUBSTRING(`name`, LENGTH(SUBSTRING_INDEX(`name`,' ',1))+1))
--   WHERE first_name = '' AND `name` IS NOT NULL;
-- ALTER TABLE `users` DROP COLUMN IF EXISTS `name`;

-- ---------- admins ----------
ALTER TABLE `admins` ADD COLUMN IF NOT EXISTS `is_active` TINYINT(1) DEFAULT 1;
ALTER TABLE `admins` ADD COLUMN IF NOT EXISTS `last_login` TIMESTAMP NULL;
ALTER TABLE `admins` ADD COLUMN IF NOT EXISTS `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP;
-- Password-reset columns (added for forgot-password flow):
ALTER TABLE `admins` ADD COLUMN IF NOT EXISTS `reset_token` VARCHAR(64) NULL AFTER `last_login`;
ALTER TABLE `admins` ADD COLUMN IF NOT EXISTS `reset_expires` DATETIME NULL AFTER `reset_token`;
-- Ensure the role enum matches the code ('superadmin', no underscore):
ALTER TABLE `admins` MODIFY COLUMN `role` ENUM('superadmin','admin','manager') DEFAULT 'admin';
-- Repair any legacy 'super_admin' rows to the canonical spelling:
UPDATE `admins` SET `role` = 'superadmin' WHERE `role` = 'super_admin';

-- ---------- reviews ----------
ALTER TABLE `reviews` ADD COLUMN IF NOT EXISTS `user_id` INT NULL AFTER `product_id`;
ALTER TABLE `reviews` ADD COLUMN IF NOT EXISTS `reviewer_name` VARCHAR(100) NULL AFTER `user_id`;
ALTER TABLE `reviews` ADD COLUMN IF NOT EXISTS `title` VARCHAR(255) NULL AFTER `rating`;
ALTER TABLE `reviews` ADD COLUMN IF NOT EXISTS `body` TEXT NULL AFTER `title`;
ALTER TABLE `reviews` ADD COLUMN IF NOT EXISTS `is_approved` TINYINT(1) DEFAULT 0 AFTER `body`;
ALTER TABLE `reviews` ADD COLUMN IF NOT EXISTS `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

-- ---------- orders ----------
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `guest_email` VARCHAR(255) NULL AFTER `user_id`;
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `discount` DECIMAL(10,2) DEFAULT 0.00 AFTER `subtotal`;
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `shipping` DECIMAL(10,2) DEFAULT 0.00 AFTER `discount`;
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `tax` DECIMAL(10,2) DEFAULT 0.00 AFTER `shipping`;
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `coupon_code` VARCHAR(50) NULL AFTER `total`;
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `shipping_name` VARCHAR(200) NULL;
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `shipping_address1` VARCHAR(255) NULL;
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `shipping_address2` VARCHAR(255) NULL;
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `shipping_city` VARCHAR(100) NULL;
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `shipping_state` VARCHAR(100) NULL;
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `shipping_zip` VARCHAR(20) NULL;
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `payment_method` VARCHAR(50) NULL;
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `payment_status` ENUM('pending','paid','failed','refunded') DEFAULT 'pending';
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `notes` TEXT NULL;
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `ip_address` VARCHAR(50) NULL;
ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

-- ---------- order_items ----------
ALTER TABLE `order_items` ADD COLUMN IF NOT EXISTS `product_name` VARCHAR(255) NOT NULL DEFAULT '';
ALTER TABLE `order_items` ADD COLUMN IF NOT EXISTS `product_sku` VARCHAR(100) NULL;
ALTER TABLE `order_items` ADD COLUMN IF NOT EXISTS `quantity` INT NOT NULL DEFAULT 1;
ALTER TABLE `order_items` ADD COLUMN IF NOT EXISTS `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00;
ALTER TABLE `order_items` ADD COLUMN IF NOT EXISTS `total` DECIMAL(10,2) NOT NULL DEFAULT 0.00;

-- ---------- coupons ----------
ALTER TABLE `coupons` ADD COLUMN IF NOT EXISTS `type` ENUM('percent','fixed') DEFAULT 'percent' AFTER `code`;
ALTER TABLE `coupons` ADD COLUMN IF NOT EXISTS `min_order` DECIMAL(10,2) DEFAULT 0 AFTER `value`;
ALTER TABLE `coupons` ADD COLUMN IF NOT EXISTS `max_uses` INT DEFAULT 100 AFTER `min_order`;
ALTER TABLE `coupons` ADD COLUMN IF NOT EXISTS `used_count` INT DEFAULT 0 AFTER `max_uses`;
ALTER TABLE `coupons` ADD COLUMN IF NOT EXISTS `expires_at` DATE NULL AFTER `used_count`;
ALTER TABLE `coupons` ADD COLUMN IF NOT EXISTS `is_active` TINYINT(1) DEFAULT 1;
-- Repair any legacy 'percentage' type values to 'percent':
UPDATE `coupons` SET `type` = 'percent' WHERE `type` = 'percentage';

-- ---------- settings ----------
ALTER TABLE `settings` ADD COLUMN IF NOT EXISTS `setting_value` TEXT NULL;
ALTER TABLE `settings` ADD COLUMN IF NOT EXISTS `label` VARCHAR(255) NULL;

-- ---------- product_subcategories (new: many-to-many product tagging) ----------
-- A product's single primary category stays on `products.category_id`. This
-- table additionally lets a product be tagged under any number of
-- sub-categories (categories with parent_id set).
CREATE TABLE IF NOT EXISTS `product_subcategories` (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    subcategory_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_product_subcategory (product_id, subcategory_id),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (subcategory_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- ---------- wishlist (new: a logged-in customer's saved products) ----------
CREATE TABLE IF NOT EXISTS `wishlist` (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_user_product (user_id, product_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- ============================================================
-- DONE. Run schema-verify.sql next to confirm.
-- ============================================================
