# Rob Tech World — Website + Laravel Blog Admin Panel

The existing static website (HTML/CSS/JavaScript) is preserved exactly as designed.
A Laravel 12 + PHP 8.2+ + MySQL backend powers **only the blog section and its
WordPress-like admin panel** — no redesign, no React/Vue, no dummy data.

## What you get

- **Admin panel at `/admin`** (login at `/admin/login`, email or username + password):
  Dashboard (total / published / draft / scheduled counts + recent posts), All Blogs
  (search, filters, pagination, bulk actions, duplicate), Add/Edit Blog, Categories,
  Media Library (upload, alt text, replace, delete; JPG/JPEG/PNG/WebP ≤ 5 MB),
  Settings, Logout.
- **Blog editor:** TinyMCE with H2–H4, lists, links, tables, blockquotes, inline
  image uploads, captions/alt text and YouTube embeds; paste from Google Docs/Word.
- **Publishing:** Draft / Publish / Schedule, featured toggle, preview, auto
  (editable) slugs, full SEO fields (meta title/description with character counters,
  focus keyword, canonical, robots, Open Graph, Twitter) stored per post.
- **Frontend:** the original `blogs.html` design is now the dynamic `/blogs` page
  (featured hero, category tabs, pagination) and each post lives at
  `/blogs/{slug}` in the original single-post design — title, featured image,
  author, date, category, reading time, related posts, share links, breadcrumbs.
  Drafts and future-scheduled posts are never publicly visible.
- **Technical SEO:** dynamic `/sitemap.xml` and `/robots.txt`, canonical URLs,
  Open Graph/Twitter Cards, Article + Breadcrumb JSON-LD, image alts, custom 404,
  301 redirects for old `.html` URLs and for renamed slugs.
- **Migration:** all 59 existing static posts were imported into MySQL with their
  original slugs, dates, images and metadata (`php artisan blogs:import-static`,
  idempotent). Originals are preserved in `legacy-static-backup/`.

## Quick start (local)

```bash
composer install
cp .env.example .env
php artisan key:generate
# Edit .env — MySQL for production; SQLite works for local dev (see DEPLOYMENT.md)
php artisan migrate --seed     # tables + categories + imports the 59 existing blogs
php artisan admin:create       # your admin login
php artisan storage:link
php artisan serve              # http://127.0.0.1:8000  (admin at /admin/login)
php artisan test               # feature test suite
```

## Production deployment

See **[DEPLOYMENT.md](DEPLOYMENT.md)** for the complete shared-hosting/VPS guide
(document root = `public/`, MySQL setup, permissions, verification checklist,
updates, rollback and troubleshooting).

## Project structure (high level)

```
public/                    Web root: original static site (unchanged) + Laravel front controller
app/Http/Controllers/      BlogController (public), Admin/* (panel)
app/Models/                Blog, Category, Tag, Media, User, Setting, BlogSlugRedirect
app/Services/StaticBlogImporter.php   One-time (re-runnable) static -> MySQL migration
app/Support/               HtmlSanitizer (stored-XSS protection), ContentNormalizer (legacy URLs)
database/migrations/       users(+username), categories, tags, blogs, blog_tag, media, redirects, settings
resources/views/           layouts (site header/footer from the original design), blogs/, admin/
legacy-static-backup/      Original blogs.html + 59 posts, preserved untouched
```

> The sandbox database used during development was SQLite; production uses MySQL
> via `.env` (`DB_CONNECTION=mysql`). Migrations and the seeder were additionally
> verified against MariaDB 11.8 (`migrate:fresh --seed` → 59 published posts).
