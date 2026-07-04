-- ============================================================
-- OnlineLambo — P3 Schema Verification
-- Run AFTER schema-reconcile.sql. Each query confirms the columns
-- the code depends on actually exist. Expected result noted above each.
-- ============================================================

-- ---- 1. Quick column inventory for every table ----
-- Eyeball this against the audit report.
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN
    ('users','admins','products','categories','reviews','orders','order_items','coupons','settings')
ORDER BY TABLE_NAME, ORDINAL_POSITION;

-- ---- 2. Targeted existence checks (each should return the listed count) ----

-- users: expect 6 (first_name,last_name,phone,is_active,reset_token,age_verified)
SELECT COUNT(*) AS users_ok FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users'
  AND COLUMN_NAME IN ('first_name','last_name','phone','is_active','reset_token','age_verified');  -- expect 6

-- admins: expect 2 (reset_token, reset_expires) — password reset silently
-- fails without these; this is the exact gap that broke a fresh install.
SELECT COUNT(*) AS admins_reset_ok FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='admins'
  AND COLUMN_NAME IN ('reset_token','reset_expires');  -- expect 2

-- product_subcategories: expect 1 (table must exist for sub-category tagging)
SELECT COUNT(*) AS product_subcategories_table_ok FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='product_subcategories';  -- expect 1

-- wishlist: expect 1 (table must exist for the wishlist heart-icon feature)
SELECT COUNT(*) AS wishlist_table_ok FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='wishlist';  -- expect 1

-- categories: expect 3 (sort_order, icon, is_active)
SELECT COUNT(*) AS categories_ok FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='categories'
  AND COLUMN_NAME IN ('sort_order','icon','is_active');  -- expect 3

-- products: expect 6 key columns
SELECT COUNT(*) AS products_ok FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products'
  AND COLUMN_NAME IN ('sale_price','stock_qty','is_featured','is_active','views','short_description');  -- expect 6

-- reviews: expect 5 (user_id,rating,title,body,is_approved)
SELECT COUNT(*) AS reviews_ok FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='reviews'
  AND COLUMN_NAME IN ('user_id','rating','title','body','is_approved');  -- expect 5

-- orders: expect 7 financial/shipping columns
SELECT COUNT(*) AS orders_ok FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders'
  AND COLUMN_NAME IN ('guest_email','discount','shipping','tax','coupon_code','payment_status','ip_address');  -- expect 7

-- coupons: expect 5 (type,min_order,max_uses,used_count,expires_at)
SELECT COUNT(*) AS coupons_ok FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='coupons'
  AND COLUMN_NAME IN ('type','min_order','max_uses','used_count','expires_at');  -- expect 5

-- ---- 3. Enum / data-value sanity ----

-- admins.role enum should be the no-underscore set, and no legacy rows remain:
SELECT COLUMN_TYPE AS admins_role_enum FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='admins' AND COLUMN_NAME='role';
-- expect: enum('superadmin','admin','manager')
SELECT COUNT(*) AS legacy_super_admin_rows FROM admins WHERE role='super_admin';  -- expect 0

-- coupons.type should have no legacy 'percentage' values:
SELECT COUNT(*) AS legacy_percentage_rows FROM coupons WHERE type='percentage';  -- expect 0

-- ---- 4. Smoke-test the exact homepage queries (should run with no error) ----
SELECT * FROM products WHERE is_featured=1 AND is_active=1 ORDER BY id DESC LIMIT 6;
SELECT * FROM products WHERE is_active=1 ORDER BY id DESC LIMIT 3;
SELECT * FROM categories WHERE is_active=1 ORDER BY sort_order ASC, id ASC;
