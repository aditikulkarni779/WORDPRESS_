# SmartStore — Progress Log

Live tracker. Updated immediately after every action. Source of truth for current project state — no drift allowed.

## Status: PHASE 3 — Activation/deactivation/uninstall (VERIFIED complete)

## Target versions
- WordPress: latest stable (unpinned, confirmed by user)
- WooCommerce: latest stable (unpinned, confirmed by user)
- PHP: 8.2+
- MySQL: 8+

## Phase Checklist

- [x] PHASE 0 — Requirements & architecture (spec approved by user)
- [x] PHASE 1 — Docker environment (containers up + verified reachable; WP install wizard + WC plugin install still pending, deferred to when needed for testing)
- [x] PHASE 2 — Plugin bootstrap (verified: activates clean on live WP+WC stack, no fatals)
- [x] PHASE 3 — Activation/deactivation/uninstall (verified: defaults set, migration dispatcher wired, uninstall opt-in tested both ways)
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
  - Not yet done: interactive WP install wizard (5-minute install — needs no automation, will run when demo/testing requires a live site), WooCommerce plugin install/activation.
  - Committed `9846ab6` "Add Docker development environment" — `.env.example`, `.gitignore`, `README.md`, `docker-compose.yml`, `progress.md`. `.env` correctly excluded (verified via `git status` before commit).
  - PHASE 1 marked complete.

- PHASE 2 — Plugin bootstrap:
  - Created `smartstore/composer.json` — PSR-4 autoload (`SmartStore\` → `includes/`), PHP 8.2+ requirement, dev tooling declared for later phases (PHPUnit, PHPCS + WPCS, PHPStan) — not installed with `--no-dev` yet, will pull when Phase 14/25 needs them.
  - Created `smartstore/smartstore.php` — plugin header (`Requires Plugins: woocommerce` — WP 6.5+ header that blocks activation without WooCommerce present, `Requires PHP: 8.2`), `ABSPATH` guard, constants (`SMARTSTORE_VERSION`, `SMARTSTORE_DB_VERSION`, `SMARTSTORE_PLUGIN_DIR/URL/FILE/BASENAME`), autoloader existence check w/ admin notice fallback (fails soft if `composer install` wasn't run — no fatal), activation/deactivation hook registration, `plugins_loaded` → `Plugin::instance()`.
  - Created `includes/Core/Dependencies.php` — runtime WooCommerce active check (defense-in-depth: the header blocks *activation* but WC can be deactivated afterward, so this check runs on every load) + admin notice renderer.
  - Created `includes/Core/Plugin.php` — singleton bootstrap. `init()` verifies dependencies, loads textdomain, calls `load_modules()` (currently empty — feature modules get registered here starting Phase 4+). Deliberately thin: no feature logic lives in this class.
  - Created `includes/Core/Activator.php` — activation hook target. Minimal for this phase: records `smartstore_version` and `smartstore_db_version` options via `add_option()`. No rewrite flush (nothing registers rewrite rules yet — flushing now would be wasted work). No default settings yet — added Phase 3 alongside full activation lifecycle.
  - Created `includes/Core/Deactivator.php` — deactivation hook target, currently a documented no-op (no data deleted, no scheduled events exist yet to clear).
  - Ran `composer install --no-dev` via official `composer:2` Docker image (no local composer binary) — generated `vendor/autoload.php`. `vendor/` is git-ignored per `.gitignore` from Phase 1; documented as a required setup step.
  - **Verification run (live stack):**
    - `wp core install` — WordPress installed (title "SmartStore Dev", admin user `admin`, dev-only password, skip-email).
    - `wp plugin install woocommerce --activate` — WooCommerce 11.0.1 installed + activated.
    - `wp plugin activate smartstore` — activated with **zero fatals/warnings**.
    - `wp option get smartstore_version` → `1.0.0`; `wp option get smartstore_db_version` → `1.0.0` — Activator confirmed running correctly.
    - `wp plugin list` → both `woocommerce` and `smartstore` show `status: active`.
    - `curl http://localhost:8080` → HTTP 200 (was 302 pre-install) — site fully live.
  - Committed `a36fe83` "Add plugin bootstrap (Phase 2)" — composer.json, composer.lock, smartstore.php, Core/{Dependencies,Plugin,Activator,Deactivator}.php. `vendor/` correctly excluded (verified via `git status` before commit).
  - PHASE 2 marked complete.

- PHASE 3 — Activation/deactivation/uninstall:
  - Created `includes/Core/Migrator.php` — version-gated migration dispatcher (`maybe_migrate()` compares `smartstore_db_version` option to `SMARTSTORE_DB_VERSION` constant, short-circuits if current). No migration steps exist yet (first release, nothing to upgrade from) — the dispatcher itself is real and wired in for Phase 12's analytics table, not a placeholder.
  - Expanded `includes/Core/Activator.php` — now sets `smartstore_settings` option with real spec'd defaults: `low_stock_threshold: 5` (Inventory/Phase 9), `compare_max_items: 4` (Compare/Phase 7), `analytics_retention_days: 90` (Analytics/Phase 11-12), `delete_data_on_uninstall: false` (Uninstaller — opt-in only, per Module 4 "do not delete data" default). Calls `Migrator::maybe_migrate()` at end of activation.
  - Updated `includes/Core/Plugin.php` — `init()` now also calls `Migrator::maybe_migrate()` on every `plugins_loaded`, since WP auto-updates replace plugin files without re-firing the activation hook; version check must run on normal page loads too, not just activation. Cheap: one cached `get_option()` read when already current.
  - Updated `includes/Core/Deactivator.php` doc comment — clarified settings/version options survive deactivation, still no scheduled events/transients to clear.
  - Created `includes/Core/Uninstaller.php` — deletes SmartStore's own options (`smartstore_version`, `smartstore_db_version`, `smartstore_settings`) **only if** `delete_data_on_uninstall` setting is `true` (default `false` — safe by default, per Module 4: "do not delete data unless configurable/opted in"). Explicitly does not touch WP users, WC orders/products, WP posts, or other plugins' data. Documented as extended in later phases (postmeta cleanup at Phase 4, usermeta at Phase 6, custom analytics table at Phase 12) — currently only options exist as real owned data, no fake placeholder cleanup for data that doesn't exist yet.
  - Created `smartstore/uninstall.php` — WP-required file/location, guards on `WP_UNINSTALL_PLUGIN` constant, loads autoloader, delegates to `Uninstaller::uninstall()`.
  - **Verification run (live stack, careful to avoid destructive `wp plugin uninstall`** — that command deletes plugin files from disk, which would nuke the bind-mounted source directory, so tested `Uninstaller::uninstall()` logic directly via `wp eval` instead):
    - `wp plugin deactivate smartstore` → `wp plugin activate smartstore` — clean cycle, no fatals.
    - `wp option get smartstore_settings` → confirmed all 4 default keys present with correct values after reactivation.
    - `wp eval 'Uninstaller::uninstall()'` with default `delete_data_on_uninstall: false` → `smartstore_settings` option **preserved** (confirmed via `var_export`).
    - Flipped `delete_data_on_uninstall` to `true`, re-ran `Uninstaller::uninstall()` → `smartstore_settings` and `smartstore_version` options **deleted** (confirmed `MISSING` via `get_option()` fallback).
    - Restored dev environment by calling `Activator::activate()` directly — defaults repopulated, site rechecked at HTTP 200.
  - PHASE 3 marked complete. Ready to begin PHASE 4 — Product metadata.

## WordPress Dev Site Credentials (LOCAL DOCKER ONLY — not for production)
- URL: http://localhost:8080
- Admin user: `admin`
- Admin password: `admin_dev_only`
- Admin email: aditikulkarni779@gmail.com
- These are throwaway dev-only credentials for the local container; never reused elsewhere, never committed as real secrets (only referenced here in the progress log for demo continuity).

## Files Created So Far
- `progress.md`
- `.env.example`
- `docker-compose.yml`
- `.gitignore`
- `README.md`
- `smartstore/composer.json`
- `smartstore/smartstore.php`
- `smartstore/includes/Core/Dependencies.php`
- `smartstore/includes/Core/Plugin.php`
- `smartstore/includes/Core/Activator.php`
- `smartstore/includes/Core/Deactivator.php`
- `smartstore/includes/Core/Migrator.php`
- `smartstore/includes/Core/Uninstaller.php`
- `smartstore/uninstall.php`
- `smartstore/vendor/` (generated by composer, git-ignored)
- `docs/` (empty)

## Decisions Log
- No custom tables for wishlist/compare/product-meta/inventory — WP/WC APIs sufficient.
- One custom table justified: `wp_smartstore_analytics_events` (product view/wishlist/compare event tracking — no WC/WP native equivalent).
- Sales/order analytics sourced live from WC order data (HPOS-aware), not duplicated.
- Guest wishlist/compare: client-side (cookie/localStorage), no server state — privacy + avoids unnecessary writes.

## Known Risks (carried from Phase 0)
- HPOS vs legacy order tables: must detect via `Automattic\WooCommerce\Utilities\OrderUtil` before Phase 11 analytics queries.
- Guest client-side persistence lost on browser data clear — accepted trade-off, documented.
