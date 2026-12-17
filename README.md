# BrightFly Travel — website + staff panel

Marketing site and private staff area for **brightflytravels.com**.
Plain PHP 8.2 + SQLite. No build step, no Composer, no framework — the repository
*is* the deployable site.

```
index.php        front controller (clean URLs)
views/           public pages
admin/           staff area (login, dashboard, leads, packages, offers, media, settings)
api/signup.php   JSON endpoint behind the signup and quote forms
inc/             bootstrap, db, auth, sheets, functions, seed
assets/          design system, behaviour, photos
uploads/         images added from the panel (writable, PHP disabled)
data/            SQLite database + secrets (writable, blocked from the web)
```

## Deployment

Hostinger Business hosting pulls this repository into `public_html` on every push
to `main`.

One-time setup in hPanel:

1. **Websites → Manage → Advanced → Git**
2. Connect GitHub, pick this repository, branch `main`
3. Installation path: `public_html`
4. Enable **Auto-deployment**

After that the release process is just `git push`. No SSH, no FTP, no manual upload.

Hosting requirements, already confirmed on the current account: PHP 8.2,
`pdo_sqlite`, `curl`, `mbstring`, `zip`, `gd`, `mod_rewrite` (LiteSpeed), SSL active
with HTTP→HTTPS redirect.

`data/` and `uploads/` are gitignored, so deployed code never overwrites the live
database or uploaded photos. They must exist and be writable (775); the deploy
creates them from the tracked `.htaccess` + `index.html` placeholders.

## First sign-in

On the first request the app seeds itself and creates the admin account with a
random password, written to `data/first-login.txt`:

```
username: admin
password: <random 16 characters>
```

Sign in at `/admin/`, change the password when prompted, then delete
`data/first-login.txt` (File Manager). No password ever lives in the repository.

## Staff panel

| Page | What it does |
| --- | --- |
| Dashboard | Signups this week, live packages, sheet status, recent activity |
| Signups & leads | Search/filter every signup and quote, status changes, download |
| Packages & prices | Add/edit holiday, cruise and flight fares, prices, badges, photos |
| Offers | Discount cards with badge text and valid-until date |
| Photos & logo | Replace logo, browser icon, hero photo, gallery images |
| Settings | Business details, Google Sheet sync, password |

Downloads: **Excel** (`.xlsx`, formatted header, frozen top row) and **CSV**.

## Signups → Google Sheet

Every signup is stored in SQLite first, so nothing is lost while the sheet is
disconnected. Two ways to sync, both under *Settings → Google Sheets sync*:

1. **Apps Script webhook** — paste the script the panel shows into the sheet's
   *Extensions → Apps Script*, deploy as a web app (*execute as me*, *access:
   anyone*), paste the `/exec` URL back. Rows append instantly.
2. **Service account** — upload a Google Cloud JSON key, share the sheet with the
   service-account email as Editor, enter the spreadsheet ID.

`Sync all leads now` backfills anything captured while disconnected.

## Local preview

```bash
php -S 127.0.0.1:8080 ../.deploy/router.php
```

The router mirrors the production `.htaccess` rewrites, including `/admin/leads`
→ `/admin/leads.php`.

## Notes

* Deleting `data/brightfly.sqlite` re-seeds demo packages, offers and gallery on the
  next request.
* Gallery and hero photos are CC0 placeholders — replace them with the agency's own
  shots from *Photos & logo*.
* Never commit `data/`, `uploads/`, `inc/config.local.php` or anything in `.deploy/`.
