# SmartStore — Progress Log

Live tracker. Updated immediately after every action. Source of truth for current project state — no drift allowed.

## Status: PHASE 1 — Docker environment (VERIFIED complete)

## Target versions
- WordPress: latest stable (unpinned, confirmed by user)
- WooCommerce: latest stable (unpinned, confirmed by user)
- PHP: 8.2+
- MySQL: 8+

## Phase Checklist

- [x] PHASE 0 — Requirements & architecture (spec approved by user)
- [x] PHASE 1 — Docker environment (containers up + verified reachable; WP install wizard + WC plugin install still pending, deferred to when needed for testing)
- [ ] PHASE 2 — Plugin bootstrap
- [ ] PHASE 3 — Activation/deactivation/uninstall
- [ ] PHASE 4 — Product metadata
- [ ] PHASE 5 — Product filtering
- [ ] PHASE 6 — Wishlist
- [ ] PHASE 7 — Product comparison
- [ ] PHASE 8 — AJAX cart
- [ ] PHASE 9 — Inventory management
- [ ] PHASE 10 — Admin dashboard
- [ ] PHASE 11 — Analytics
- [ ] PHASE 12 — REST API
- [ ] PHASE 13 — Security hardening
- [ ] PHASE 14 — Testing
- [ ] PHASE 15 — Performance optimization
- [ ] PHASE 16 — Documentation
- [ ] PHASE 17 — Final code review
- [ ] PHASE 18 — Deployment prep

## Action Log

### 2026-08-14
- Approved PHASE 0 spec (requirements, architecture, directory structure, data model, REST design, security model, testing strategy, docker architecture, risks, DoD).
- Created `progress.md` tracker (this file) — updated after every action per user instruction, no drift allowed.
- `git init` — local repo initialized, no commits yet.
- PHASE 1 — Docker environment:
  - Created `docker-compose.yml`: services `db` (mysql:8.0, healthcheck), `wordpress` (wordpress:latest, plugin dir bind-mounted to `wp-content/plugins/smartstore`), `phpmyadmin` (profile `tools`, optional per Module 26), `wpcli` (profile `tools`, for activation/seed commands later phases).
  - Created `.env.example` (DB creds, ports, WP_DEBUG — placeholders only, no real secrets).
  - Created `.gitignore` (excludes `.env`, vendor/node_modules, build artifacts, test cache).
  - Created `README.md` stub (quick-start Docker instructions; full docs deferred to Phase 16).
  - Created plugin skeleton directories under `smartstore/`: `includes/{Core,ProductMeta,Filtering,Wishlist,Compare,Cart,Inventory,Analytics,RestApi,Admin,Security,Logging}`, `assets/{js,css}`, `templates/`, `languages/`, `tests/{php,js}`. Created top-level `docs/` (empty, populated Phase 16+).
  - Attempted `docker compose up -d` — FAILED: Docker Desktop daemon not running (`dockerDesktopLinuxEngine` pipe not found). BLOCKED on user starting Docker Desktop.
  - User started Docker Desktop, resumed.
  - Second failure: `error getting credentials - err: exec: "docker-credential-desktop": executable file not found in %PATH%`. Root cause: docker CLI is a native Windows binary and resolves the credential helper via Windows PATH, not the bash shell's PATH — `export PATH=...` in bash had no effect. Fix: removed `"credsStore": "desktop"` key from `~/.docker/config.json` (backed up to `config.json.bak` first) — safe because pulling public images (`mysql`, `wordpress`) needs no registry auth.
  - Image pulls (`mysql:8.0` ~1.1GB, `wordpress:latest`) ran in background across two long-running Bash calls (first-time pulls, exceeded default 2min tool timeout, not an actual failure — resumed and completed).
  - `docker compose up -d` succeeded: `smartstore_db` (mysql:8.0) → healthy, `smartstore_wp` (wordpress:latest) → up.
  - Verified `curl http://localhost:8080` → HTTP 302 (expected: WP redirects to install wizard on first boot). Docker environment confirmed working end-to-end.
  - Not yet done: interactive WP install wizard (5-minute install — needs no automation, will run when demo/testing requires a live site), WooCommerce plugin install/activation, initial git commit.

## Files Created So Far
- `progress.md`
- `.env.example`
- `docker-compose.yml`
- `.gitignore`
- `README.md`
- `smartstore/` directory skeleton (no files yet — empty dirs, not tracked by git until populated)
- `docs/` (empty)

## Decisions Log
- No custom tables for wishlist/compare/product-meta/inventory — WP/WC APIs sufficient.
- One custom table justified: `wp_smartstore_analytics_events` (product view/wishlist/compare event tracking — no WC/WP native equivalent).
- Sales/order analytics sourced live from WC order data (HPOS-aware), not duplicated.
- Guest wishlist/compare: client-side (cookie/localStorage), no server state — privacy + avoids unnecessary writes.

## Known Risks (carried from Phase 0)
- HPOS vs legacy order tables: must detect via `Automattic\WooCommerce\Utilities\OrderUtil` before Phase 11 analytics queries.
- Guest client-side persistence lost on browser data clear — accepted trade-off, documented.
