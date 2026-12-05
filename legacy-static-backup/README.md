# Legacy static blog backup (preserved, untouched)

This folder contains the original pre-Laravel blog files, moved here **without
modifying their contents**:

- `blogs.html` — the original static blog listing page
- `blogs/*.html` — all 59 original single-post pages

They are **not served** by the web server anymore (the listing and posts are
now dynamic, at `/blogs` and `/blogs/{slug}`), but they are kept for two reasons:

1. **Migration source** — `php artisan blogs:import-static` (or `migrate --seed`)
   imports every post from `blogs/` into the database: title, content, featured
   image, slug, date, category and SEO metadata. Existing URLs are preserved
   (`/blogs/<slug>.html` 301-redirects to `/blogs/<slug>`).
2. **Rollback** — if the Laravel integration is ever reverted (git revert),
   move these files back to the site root / `blogs/` folder and the static
   blog works exactly as before. Nothing here should be deleted until the
   dynamic pages have been verified in production.
