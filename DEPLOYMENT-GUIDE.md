# OnlineLambo — Deployment Guide (Full Fixed Build)

This package contains the complete project with all P0–P4 fixes applied.

## Package layout
```
onlinelambo/
├── public_html/                ← upload CONTENTS to Hostinger public_html
│   ├── .htaccess               (security rules)
│   ├── uploads/.htaccess       (blocks PHP execution in uploads)
│   ├── includes/config.php     (loads secrets externally, errors off)
│   ├── admin/ … (CSRF + secure auth/upload)
│   └── … all store pages
├── private/
│   └── onlinelambo-secrets.php (SAMPLE — move ABOVE public_html, fill in)
├── schema-reconcile.sql        (run in phpMyAdmin)
├── schema-verify.sql           (run after, to confirm)
└── DEPLOYMENT-GUIDE.md
```

## Step-by-step

### 1. Rotate DB password (if not already done)
hPanel → Databases → MySQL → change the password for your DB user.

### 2. Upload the store
Upload the **contents of `public_html/`** into your Hostinger `public_html/`.
Make sure hidden files upload too — you need `.htaccess` and `uploads/.htaccess`.
(If your uploader hides dotfiles, enable "show hidden files" in File Manager.)

### 3. Create the secrets file ABOVE the web root
- Take `private/onlinelambo-secrets.php` from this package.
- Place it ONE LEVEL ABOVE `public_html`, e.g. `/home/u740834180/onlinelambo-secrets.php`.
- Edit it: fill DB_HOST, DB_NAME, DB_USER, DB_PASS (the rotated password), DB_CHARSET.
- Set its permission to **600**.
The app reads it automatically; if missing, the site fails closed (no leak).

### 4. Import / reconcile the database
- New database: import your existing schema first, then run `schema-reconcile.sql`.
- Existing database: just run `schema-reconcile.sql` (it's idempotent/safe).
- Then run `schema-verify.sql` and confirm the expected counts.

### 5. Permissions
- `public_html/uploads/` → 755
- `public_html/uploads/products/` → 755
- `~/onlinelambo-secrets.php` → 600
- `public_html/includes/config.php` → 644

### 6. First-run checks
- Visit `/` — homepage loads (no login wall), products show.
- `/register.php` — create an account (writes first_name/last_name).
- `/admin/login.php` — log in (password_verify). If it rejects a known-good
  password, the stored hash is stale: use a one-time reset (see P1 notes) then delete it.
- Add a product with a JPG/PNG/WEBP image — saves with a random filename.

### 7. Verify security
In incognito, each should be blocked while the store still works:
- `/includes/config.php` → 403
- `/uploads/anything.php` → does not execute
- `/schema-reconcile.sql` → 403 (blocked by .htaccess .sql rule)
- `/` and `/shop.php` → load normally

## What's fixed in this build
- **P0:** secrets moved out of web root, display_errors off, root + uploads
  `.htaccess`, sensitive files removed.
- **P1:** admin login uses `password_verify` + CSRF; admin sessions standardized
  (admin_id/name/email/role); logout clears properly; registration/login/account
  use `first_name`/`last_name`.
- **P2:** CSRF on all admin state changes (delete/toggle/approve converted from
  GET to POST); MIME-validated image uploads with random names; upload helper.
- **P3:** `schema-reconcile.sql` (idempotent) + `schema-verify.sql`; enum/value
  repairs (admins role, coupon type).
- **P4:** stabilized public homepage (no login wall, defensive queries, empty
  states).

## Known issues NOT yet fixed (next pass)
- `review-submit.php` uses `$_SESSION['user']['id']` (should be `user_id`) —
  review submission fails.
- `includes/product-card.php` links `product.php?id=` but the page expects
  `?slug=` — homepage card clicks mis-route. Renders safely otherwise.
```
