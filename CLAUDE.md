# Project context (read first)

PHP + MySQL edition of Nima Bagherzadeh's site, for a DirectAdmin host without Node.js.

- `docs/CONTEXT.md` — what we are building, host facts, structure, decisions
- `docs/ROADMAP.md` — stages and current status
- `docs/DESIGN.md` — design source and rules

## Working rules (owner's instructions, follow strictly)

1. **Git**: push directly to `main` (the default branch) with plain git. Commits are authored as `SAMAN <samanellahi79@gmail.com>`.
2. The Next.js repo `saman2079/nima_bagherzadeh` is **read-only** from here. Read it and port from it; never change it.
3. **No tests, no builds, no lint runs** in the session until the owner asks. The owner asked (2026-12-26) for testing without the host: the `e2e.yml` workflow runs it on every push.
4. **Context sync**: after every change update this file and `docs/` in the same commit.
5. The npm sandbox MCP is never used to write or push code.
6. The owner does not know PHP: keep the code simple, explain in plain casual Persian.
7. Site copy is Persian (RTL); code, comments and docs in English (README is Persian, for the owner).

## Code rules

- Plain PHP, no framework, no Composer, nothing that needs a build on the host (CSS is built in GitHub Actions). Minimum PHP 8.0 until the host version is known.
- Only `public/index.php` is web-reachable PHP; everything else lives in `app/`.
- Every admin POST checks the CSRF token; every `/admin` route requires `is_admin()`.
- Every printed dynamic value goes through `e()`. Every query uses PDO prepared statements.
- Secrets live in `app/config.php` on the host only (git-ignored), or in GitHub Actions secrets.
