# Rob Tech World — Laravel Blog Management System (CMS)
## Installation, MySQL Setup, Migration, Cron & Production Deployment Guide

This repository (`/home/user/robtechworld-cms`) integrates a production-ready **Laravel + PHP 8.2+ + MySQL Blog Management System** directly into the existing **Rob Tech World** static HTML/CSS/JavaScript website without redesigning or converting non-blog pages.

---

## 1. Architecture & Coexistence Strategy (How Static HTML & Laravel Work Together)

All existing static website files (`index.html`, `about.html`, `about-team.html`, `services.html`, `services/*`, `case-studies.html`, `case-studies/*`, `portfolio.html`, `success-stories.html`, `success-stories/*`, `faqs.html`, `contact.html`, `styles.css`, `css/*`, `script.js`, and `images/*`) reside inside Laravel's **`public/`** document root.

Because `public/.htaccess` includes:
```apache
RewriteCond %{REQUEST_FILENAME} !-d
RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^ index.php [L]
```
1. **Every existing static HTML page, CSS stylesheet, JS file, and image** is served directly at native web server speed with zero URL changes.
2. **Application secrets and source code** (`.env`, `app/`, `config/`, `database/`, `storage/`, `vendor/`) live **one directory above `public/`** and are **never publicly accessible**.
3. **Original Static Blog Backups** are preserved untouched inside:
   - `storage/app/backups/static_blogs/*.html` (all 59 original individual HTML blog articles)
   - `storage/app/backups/original_pages/blogs.html` & `index.html`
4. **Dynamic Blog Routes Handled by Laravel (`routes/web.php`):**
   - `GET /blogs.html` and `GET /blogs` → Dynamic Blog Listing Page preserving the exact hero, typography, colors, featured blog card, dynamic category tabs, responsive grid, AJAX Load More, and numbered pagination.
   - `GET /blogs/{slug}` → Dynamic Individual Blog Detail Page with full SEO metadata, Open Graph, Twitter Cards, JSON-LD `BlogPosting` + `BreadcrumbList` Schema, reading time, social share bar, and related articles.
   - `GET /blogs/{slug}.html` → **301 Permanent Redirect** to `/blogs/{slug}` (preserving 100% of existing Google search rankings, backlinks, and internal links from `index.html` or external sites).
   - `GET /sitemap-blogs.xml` & `GET /sitemap.xml` → Dynamic XML Sitemap with `<lastmod>` timestamps for all indexable published blogs.
   - `GET /admin` & `GET /admin/login` → Secure WordPress-style Blog Administration Panel.

---

## 2. Server Requirements

- **PHP:** 8.2 or higher (8.3 recommended) with extensions: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `bcmath`, `dom`
- **Database:** MySQL 8.0+ or MariaDB 10.6+
- **Composer:** 2.x
- **Web Server:** Apache (with `mod_rewrite` enabled) or Nginx / LiteSpeed (cPanel / Hostinger / VPS)

---

## 3. Step-by-Step Production Installation (MySQL)

### Step 1: Upload Project Files & Set Document Root
Upload the contents of `robtechworld-cms` to your server.

- **Recommended Dedicated / VPS / Cloud / Sub-root Hosting:**
  Place the project at `/var/www/robtechworld-cms` (or `/home/username/robtechworld-cms`) and point your domain (`robtechworld.com`) Document Root to:
  ```
  /var/www/robtechworld-cms/public
  ```
- **Shared cPanel / Hostinger (`public_html` fixed root):**
  1. Upload the entire Laravel folder outside `public_html` at `/home/username/robtechworld_app/`.
  2. Copy everything inside `public/` into `/home/username/public_html/` (or symlink `public_html -> robtechworld_app/public`).
  3. If copied rather than symlinked, update the two paths in `public_html/index.php` to point to `../robtechworld_app/vendor/autoload.php` and `../robtechworld_app/bootstrap/app.php`. *(Never put `.env` inside `public_html`!)*

### Step 2: Install PHP Dependencies
```bash
cd /var/www/robtechworld-cms
composer install --no-dev --optimize-autoloader
```

### Step 3: Configure `.env` for Production MySQL
Copy `.env.example` to `.env` and set your MySQL database credentials and SMTP settings:
```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env`:
```dotenv
APP_NAME="Rob Tech World"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://robtechworld.com
APP_TIMEZONE=Asia/Kolkata

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=robtechworld_cms
DB_USERNAME=robtechworld_dbuser
DB_PASSWORD="YOUR_STRONG_MYSQL_PASSWORD"

FILESYSTEM_DISK=public
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database

MAIL_MAILER=smtp
MAIL_HOST=smtp.yourmailprovider.com
MAIL_PORT=465
MAIL_SCHEME=smtps
MAIL_USERNAME=robin@robtechworld.com
MAIL_PASSWORD="YOUR_SMTP_PASSWORD"
MAIL_FROM_ADDRESS="robin@robtechworld.com"
MAIL_FROM_NAME="Rob Tech World"
```

### Step 4: Run Database Migrations & Link Public Storage
```bash
php artisan migrate --force
php artisan storage:link
```
This creates:
- `users`, `password_reset_tokens`, `sessions`
- `categories`, `tags`, `blogs`, `blog_tag`
- `media`, `slug_redirects`, `site_settings`
- Symlinks `public/storage` → `storage/app/public` so all uploaded Featured Images, Open Graph images, and TinyMCE inline images resolve cleanly at `https://robtechworld.com/storage/blogs/...`.

Set writable permissions on `storage/` and `bootstrap/cache/`:
```bash
chmod -R 775 storage bootstrap/cache
```

### Step 5: Migrate All 59 Existing Static HTML Blogs into MySQL
Run the built-in non-destructive migration command:
```bash
php artisan blogs:migrate-static
```
This parses all 59 static HTML blog files from `storage/app/backups/static_blogs/`, preserves every original slug, title, category (`SEO`, `Latest Updates`, `Development`), publication date, excerpt, meta title, meta description, featured image, alt text, and body content, and registers existing blog images in the Media Library.

---

## 4. Creating Your Administrator Account Securely

No passwords are hardcoded anywhere in source code. Create or update an administrator account at any time via Artisan CLI:

```bash
php artisan cms:create-admin
```
You will be prompted interactively for:
- **Admin Full Name** (e.g., `Robin Singh`)
- **Admin Username** (e.g., `admin`)
- **Admin Email Address** (e.g., `robin@robtechworld.com`)
- **Admin Password** (hidden input, hashed with Bcrypt 12 rounds)

You can also pass flags non-interactively over SSH:
```bash
php artisan cms:create-admin \
  --name="Robin Singh" \
  --username="admin" \
  --email="robin@robtechworld.com" \
  --password="YourStrongProductionPassword!"
```

Once created, sign in at:
- **Login URL:** `https://robtechworld.com/admin/login`
- **Dashboard URL:** `https://robtechworld.com/admin`

---

## 5. Cron Configuration for Scheduled Blog Publishing

When you schedule a blog for a future date/time, Laravel's scheduler (`routes/console.php`) runs `php artisan blogs:publish-scheduled` every minute to transition due posts to `published`. *(In addition, public routes also check `published_at <= now()` dynamically so scheduled posts go live on the exact second even if cron is delayed.)*

Add this single cron entry in cPanel (**Cron Jobs**) or Linux `crontab -e`:
```cron
* * * * * cd /var/www/robtechworld-cms && php artisan schedule:run >> /dev/null 2>&1
```

---

## 6. Production Optimization Commands

After deploying or updating `.env` in production, cache configuration, routes, and Blade views for maximum speed:
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
```

To clear caches during maintenance:
```bash
php artisan optimize:clear
```

---

## 7. Nginx Configuration Reference (If Using Nginx Instead of Apache)

```nginx
server {
    listen 80;
    server_name robtechworld.com www.robtechworld.com;
    root /var/www/robtechworld-cms/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.html index.php;
    charset utf-8;

    # Serve static files directly; route dynamic paths (/admin, /blogs, /blogs.html, /sitemap-blogs.xml) to Laravel
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ ^/(blogs\.html|blogs|admin|sitemap\.xml|sitemap-blogs\.xml) {
        try_files /__force_laravel__ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```
