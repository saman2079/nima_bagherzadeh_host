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
  `src/` (functions), `views/` (templates).
- `.github/workflows/deploy.yml` -> syntax check on PHP 8.0, then FTPS upload with `lftp`.

## Decisions

- App outside the web root: Nginx may serve files without reading `.htaccess`.
- The deploy never deletes files on the host (protects `config.php`, uploads, SSL files).
  Consequence: a file removed from the repo must be removed on the host by hand.
- TLS is required and the certificate is verified. Do not disable verification to get a green run.
- Secrets `FTP_HOST`, `FTP_USER`, `FTP_PASSWORD`; variables `FTP_APP_DIR`, `FTP_PUBLIC_DIR`.
- The health page is temporary and must be removed before the final switch.

## Open

PHP minor version, domain name, whether the host accepts FTP from GitHub, where videos live in the end.
