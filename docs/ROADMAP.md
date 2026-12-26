# Roadmap

- [x] 0. Plan and data endpoint (in the Next.js repo).
- [ ] 1. Skeleton and FTP deploy to the test subdomain.
  - [x] Skeleton, health page, 404, deploy workflow, setup guide.
  - [ ] Owner: subdomain, FTP account, GitHub secrets and variables.
  - [ ] First green upload; record the PHP version and limits in `CONTEXT.md`.
- [ ] 2. MySQL schema + first data import.
  - [x] Schema, `/setup` installer and importer, database status on the health page (not run on MySQL yet).
  - [ ] Owner: create the database and `config.php`, run `/setup`.
- [ ] 3. Public pages in PHP with the same design.
  - [x] Home, work, articles, article, about, 2D cinema hall, 404, scripts, CSS build (not seen in a browser yet).
  - [ ] Owner: compare with the current site on the test subdomain (phone and desktop).
- [ ] 4. Admin panel (login, articles, videos, settings, uploads).
  - [x] Code written (never run on a host or seen in a browser).
  - [ ] Owner: run `/setup` with an admin e-mail and password, try saving and uploading.
- [ ] 5. Cinema hall + presence.
  - [x] 3D hall and live seats ported; checked on the stand-in host.
  - [ ] Owner: try it on a real phone and computer.
- [ ] 6. SEO files, media move, remove the health page, switch to the main domain.
