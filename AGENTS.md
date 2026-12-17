# AGENTS.md — BrightFly Travel

## What this is
Marketing site + private staff area for **brightflytravels.com** (Australian travel
agency). Plain PHP 8.2 + SQLite. No build step, no Composer, no framework.
This repository root is the web root — it deploys straight into `public_html`.

## Layout
- `index.php` — front controller; allowed slugs in `$allowed`
- `views/` — public pages; `admin/` — staff area
- `inc/` — bootstrap, db (SQLite via PDO), auth, sheets, functions, setup (seed)
- `data/` — SQLite DB + secrets (blocked by `.htaccess`, must stay writable)
- `uploads/` — admin uploads (PHP execution disabled)
- `../.deploy/router.php` — local server router mirroring `.htaccess` rewrites
- Deployment: Hostinger Git deploy, branch `main` → `public_html`, auto on push

## Commands
```bash
php -S 127.0.0.1:8080 ../.deploy/router.php   # local preview
php -l views/home.php                          # lint one file
rm data/brightfly.sqlite                       # wipe + reseed on next request
```

## Conventions
- Settings live in `settings(skey, svalue)`; read with `bf_setting()`, write with `bf_set_setting()`.
- Every admin POST needs the CSRF field (`csrf`) — reuse `bf_csrf_field()`.
- Templates escape output with `e()`; URLs via `bf_url()`; images via `bf_image()`.
- Admin pages start with `$admin = bf_require_admin();`.
- Design tokens: cream `--cream-50/100/200`, gold `--gold-400/500/600`, sky `--sky-200/500`,
  navy text `--navy-900`. Fonts: Fraunces (display) + Inter (body).

## Gotchas
- The front controller strips a path prefix only when `SCRIPT_NAME` ends in `index.php`,
  otherwise the PHP dev server's fallback mis-routes `/admin/<page>` to public pages.
- Lead columns are fixed (13) and shared by `export.php`, the xlsx writer and the
  Google Sheet webhook payload — change them together.
- Seed content only runs when `settings` is empty; reseeding needs the DB deleted.
- First run generates a random admin password into `data/first-login.txt`
  (gitignored). Never hardcode an admin password in `inc/config.php`.
- `data/` and `uploads/` are gitignored except their `.htaccess`/`index.html`
  placeholders — keep it that way so deploys never clobber live data.
- `.htaccess` denies `inc/`, `data/`, `partials/`, `views/`, `.git`, `.github` and
  any `*.md|json|sqlite|log` file.
