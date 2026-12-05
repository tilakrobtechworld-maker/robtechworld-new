# Deployment Guide — Rob Tech World Laravel Blog Admin

The existing static website is preserved exactly as it was. Laravel (PHP 8.2+, tested on PHP 8.4 / Laravel 12) powers **only** the blog section and the admin panel, using MySQL/MariaDB. No Node/Vite build step is required.

## How the project is laid out

| Path | What it is |
|---|---|
| `public/` | **Web root (document root).** Contains the original static pages (`index.html`, `about.html`, `services.html`, …), `styles.css`, `script.js`, `css/`, `images/`, plus Laravel's `index.php`. Files are byte-identical to the original site — only their location changed. |
| `app/`, `routes/`, `resources/views/`, `database/` | Laravel application (admin panel + dynamic blog pages). |
| `legacy-static-backup/` | The original `blogs.html` + all 59 `blogs/*.html` posts, preserved untouched. The importer reads from here. Nothing was deleted. |
| `resources/views/layouts/partials/` | Header / contact / footer extracted verbatim from the original blog-post template, reused by every dynamic blog page. |

> **Editing the site navigation later:** static pages are still standalone HTML files in `public/`. Blog pages share `resources/views/layouts/partials/site-header.blade.php` / `site-footer.blade.php`. If you change the menu, update both places.

## Requirements

- PHP 8.2+ with extensions: `mbstring`, `xml` (DOM), `curl`, `zip`, `fileinfo`, and the MySQL driver (`pdo_mysql`) — or `pdo_sqlite` for local dev only.
- MySQL 8.x or MariaDB 10.6+ (tested against MariaDB 11.8).
- Composer 2.
- Apache with `mod_rewrite` (shared hosting) or Nginx configured to the Laravel standard.

## First-time production setup

### 1. Get the code onto the server

```bash
git clone https://github.com/tilakrobtechworld-maker/robtechworld-new.git robtechworld
cd robtechworld
```

(Commit and push the Laravel changes from your working copy first — see README.)

### 2. Point the document root at `public/`

- **Preferred:** set the vhost/domain document root to the `public/` folder.
- **Shared hosting where the document root must stay at the repo root:** leave it — the repo-root `.htaccess` forwards requests into `public/` and blocks access to `.env`, `app/`, `config/`, `vendor/`, etc. Both setups were accounted for (`public/index.php` normalizes URLs in the second case).

### 3. Install PHP dependencies

```bash
composer install --no-dev --optimize-autoloader
```

### 4. Create the MySQL database and configure `.env`

Create a database and a dedicated user in your hosting panel, then:

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` with the real values (never commit this file):

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://robtechworld.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database_name
DB_USERNAME=your_database_user
DB_PASSWORD=your_strong_password
```

### 5. Migrate, seed and import the existing 59 blogs

```bash
php artisan migrate --seed
```

This creates all tables, the 3 original categories (SEO / Latest Updates / Development), default settings, and imports every preserved static post with its original slug, date, featured image and SEO metadata. It is idempotent — safe to re-run (`php artisan blogs:import-static` re-imports/updates by slug any time).

Expected output: `Static blogs imported/updated: 59 (skipped 0).`

### 6. Create your admin account

```bash
php artisan admin:create
```

(Or set `ADMIN_NAME` / `ADMIN_EMAIL` / `ADMIN_PASSWORD` in `.env` *before* step 5 and the seeder creates it.) Log in at `https://robtechworld.com/admin/login` with the email **or** username + password. Use a strong, unique password.

### 7. Storage link and permissions

```bash
php artisan storage:link
chmod -R 775 storage bootstrap/cache
```

Uploaded images are stored in `storage/app/public/` and served at `/storage/...`. Make sure `storage/` and `bootstrap/cache/` are writable by the web server, and that your PHP upload limits allow 5 MB images (`upload_max_filesize`, `post_max_size` in php.ini / hosting panel).

### 8. Verify before announcing

Run through this checklist on the live URL:

- [ ] Homepage and all static pages unchanged (`/`, `/services.html`, `/contact.html`, …)
- [ ] `/blogs` shows the featured post + paginated grid; category tabs filter correctly
- [ ] A migrated post opens at `/blogs/<slug>` with correct title, image, author, date, reading time, related posts and share links
- [ ] Old URLs redirect: `/blogs.html` → `/blogs`, `/blogs/<slug>.html` → `/blogs/<slug>`
- [ ] `/sitemap.xml` lists the site + all published posts; `/robots.txt` references it
- [ ] `/admin` redirects to `/admin/login` when logged out; login/logout work
- [ ] Add New Blog → upload featured image → Publish → post appears on `/blogs` with no HTML file created
- [ ] Draft and future-scheduled posts return 404 publicly
- [ ] View page source on a post: canonical, Open Graph, Twitter Card, Article + Breadcrumb JSON-LD present
- [ ] Mobile view of `/blogs` and a single post

Then submit `https://robtechworld.com/sitemap.xml` in Google Search Console.

## Day-to-day use

1. Open `https://robtechworld.com/admin`, log in.
2. **Add New Blog** → title (slug auto-generates, editable) → write/paste content in the editor (Word/Google Docs paste is cleaned up; images can be uploaded inline; YouTube embeds supported) → featured image + alt text → category/tags → SEO fields (character counters guide meta length) → **Publish**, **Save Draft**, or set a date/time and **Schedule**.
3. The post immediately appears on the existing `/blogs` page and at `/blogs/<slug>`. Renaming a published post's slug automatically 301-redirects the old URL.

Scheduled posts go live automatically when their time arrives — no cron job required (visibility is time-based). Drafts are never publicly visible.

The editor (TinyMCE 7) loads from the jsDelivr CDN; if it ever fails to load, the plain textarea still works and posts save normally. To self-host later, download the `tinymce` npm package into `public/vendor/tinymce` and point the script URL in `resources/views/admin/blogs/_form.blade.php` at it.

## Updating the site later

```bash
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan view:clear
php artisan config:clear
```

Take a database + files backup before major updates.

## Rollback

Nothing original was deleted: `legacy-static-backup/` contains the untouched static blog pages, and all other original files moved into `public/` unchanged. To roll back the blog section, revert the git commit(s) that introduced Laravel and point the document root back at the repository root — the static site works exactly as before. (Database rows added by Laravel are inert once the code is reverted.)

## Troubleshooting

- **500 error after deploy:** check `storage/logs/laravel.log`; usually missing `.env`, `APP_KEY`, unwritable `storage/`/`bootstrap/cache/`, or the docroot not pointing at `public/` (and root `.htaccess` missing).
- **Images uploaded in admin show 404:** re-run `php artisan storage:link` and ensure `public/storage` exists.
- **Admin login page loops / sessions fail:** `SESSION_DRIVER=database` requires the `sessions` table (created by migrations) and a writable storage path.
- **Pretty URLs 404 on Apache:** enable `mod_rewrite` and confirm `AllowOverride` permits `.htaccess` in the web root.
- **Re-import static posts:** `php artisan blogs:import-static` (updates by slug; does not duplicate).

## Local development (optional)

```bash
composer install
cp .env.example .env   # then set DB_CONNECTION=sqlite and a DB_DATABASE path, or use MySQL
php artisan key:generate
touch database/database.sqlite   # SQLite only
php artisan migrate --seed
php artisan admin:create
php artisan storage:link
php artisan serve
```

Tests: `php artisan test` (feature tests cover login, publishing, drafts/scheduling visibility, slug redirects, category filtering and the dashboard).
