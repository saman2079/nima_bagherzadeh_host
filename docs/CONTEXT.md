# Context

## Goal

Same look and behaviour as the Next.js site and its admin panel, rewritten in PHP + MySQL because the
client's host has no Node.js. No deadline; built stage by stage.

## Host

- DirectAdmin, Linux, Nginx + Apache. PHP 8 (minor version: read it from the health page) and MySQL.
- 8 GB disk, 250 GB traffic per month, largest database 500 MB, free SSL, daily database backup.

## Structure

- `public/` -> web root. `index.php` (front controller) finds the app folder, `.htaccess` rewrites to it.
- `app/` -> uploaded as `nima_app/`, outside the web root. `bootstrap.php` (errors, headers, routes),
  `src/` (functions), `views/` (templates), `schema.sql`, `config.example.php`
  (copied by hand to `config.php` on the host: database and `setup_key`).
- `styles/app.css` -> Tailwind source (ported `globals.css`); `public/assets/js/` -> `site.js`, `cinematic.js`,
  `theater.js` (plain JS, no build).
- `.github/workflows/deploy.yml` -> PHP 8.0 and JS syntax checks, builds the CSS with the pinned Tailwind
  standalone CLI, fetches the fonts from the Next.js repo, then FTPS upload with `lftp`.

## Testing without the host

`.github/workflows/e2e.yml` builds the assets (`.github/actions/build-assets`, shared with the deploy), lays
the files out like DirectAdmin and serves them with Apache + PHP (`tests/start-host.sh`): PHP 8.0 with
MariaDB and PHP 8.3 with MySQL. `tests/smoke.py` checks the site and panel over HTTP, `tests/browser.py`
takes desktop and phone screenshots (artifact and
the force-replaced `screenshots` branch), and any PHP warning in the log fails the run.
It does not cover the real host: FTP, Nginx in front, host limits.

`node tools/local.mjs` is the same on the owner's computer (builds, creates and fills the database, starts
`php -S`); the `local` job checks it on Windows. Its SOURCE_REF and TAILWIND pins must match `build-assets`.

## Pages

`/`, `/work`, `/articles`, `/articles/<slug>`, `/watch/<id>` (cinema hall), `/about`, 404.
`/health` is a temporary tool. `/setup` also resets the admin password. Routes: `app/src/pages.php`.

## Cinema hall

`views/watch.php` holds the 2D hall (`theater.js`). For file and sample videos, `theater.js` switches to the 3D
hall when WebGL works and motion is not reduced: `views/partials/hall3d.php` (controls) and
`js-src/cinema3d.ts` (port of `Cinema3D.tsx` + `usePresence.ts`; scene code kept as in the original, state is
plain DOM). If it cannot start, the 2D hall takes over. `hall.glb` is copied from the Next.js repo at build
time (not committed). `POST /presence` (`app/src/presence.php`) hands out the 42 seats; a seat expires after
25 s. On iPhone/iPad the Web Audio hall effect is off (it silenced the film); if sound
autoplay is refused, a button asks for a tap. `?demo=1` fills sample seats, `?from=<slug>` links back to the article.

## SEO

`app/src/seo.php`: `/robots.txt` (a `test.` host is closed to search engines), `/sitemap.xml`, `/feed.xml`;
canonical and OpenGraph tags in the layout. `site_url` in config.php is optional.

## Admin panel

`/admin` (routes and saving in `app/src/admin.php`, login in `auth.php`, views in `views/admin/`).
PHP sessions in `app/storage/sessions`, CSRF token on every POST, 8 failed logins per IP per 15 minutes.
The account lives in the `admins` table and is created on `/setup` (run it again on an existing database:
it only adds missing tables).

Uploads go in 900 KB chunks to `/admin/upload` (up to 500 MB, so host limits do not matter); the type is
read from the content; files land in `public/uploads/`, where nothing can execute. Deleting a post or
video leaves its files on disk.

The editor is Tiptap (`js-src/editor.js`), bundled in GitHub Actions with the dependencies of a pinned
commit of the Next.js repo. Toolbar icons are plain characters.

## Decisions

- Views keep the Tailwind classes of the React components, so the design can be compared class by class.
  Class names must appear complete in `app/views`, `app/src/view.php` or `public/assets/js`.
- Fonts (TRY Vesterbro, licensed) are not committed here: the workflow copies them from the Next.js repo.

- App outside the web root: Nginx may serve files without reading `.htaccess`.
- The deploy never deletes files on the host (protects `config.php`, uploads, SSL files).
  Consequence: a file removed from the repo must be removed on the host by hand.
- TLS is required and the certificate is verified. Do not disable verification to get a green run.
- Secrets `FTP_HOST`, `FTP_USER`, `FTP_PASSWORD`; variables `FTP_APP_DIR`, `FTP_PUBLIC_DIR`.
- The health page is temporary and must be removed before the final switch.

## Data

- Tables: `posts`, `videos`, `post_videos` (ordered), `settings` (same keys as the Next.js `Setting` table:
  profile, contact, hero, content, cinematic), `presence`. DATETIME is UTC, JSON is stored as text.
- Video ids are kept from the old site; new ones must be unique strings up to 40 ASCII characters.
- `/setup` creates the tables and imports an uploaded `content.json` (export version 1) into an empty
  database. It is a 404 unless `setup_key` has 16+ characters. The file is uploaded by hand because an
  Iranian host may not reach Vercel.
- Media URLs still point to Vercel Blob until stage 6.
- The export (checked 2026-12-26) still holds test/seed content, and one video has a Google redirect as its
  embed URL: clean up before the final import.

## Open

PHP minor version, domain name, whether the host accepts FTP from GitHub, where videos live in the end.
