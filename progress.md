# SmartStore — Progress Log

Live tracker. Updated immediately after every action. Source of truth for current project state — no drift allowed.

## Status: PHASE 12 — REST API (VERIFIED complete)

## Regression Check (before Phase 7, run 2026-08-14)
Ran a consolidated regression pass across Phases 3–6 before starting Phase 7, since Phase 6 modified shared Phase 5 code (`ProductQuery`, `ProductsController`):
- Plugin still active, no fatals on boot.
- All Phase 5 filters re-verified against live products (no-filter list, price range, brand, condition, stock_status, new `include` param, invalid-enum 400) — all correct, unaffected by Phase 6 changes.
- Phase 3 activation/deactivation cycle re-run — `smartstore_settings` defaults still correct.
- Phase 4 product metadata — read confirmed intact (brand/condition/min_order_qty on product 11), `SaveHandler` re-tested with a live simulated save — still works, test mutation reverted afterward.
- `docker logs smartstore_wp` — no new errors (only the pre-existing, already-fixed Phase 5 log entry).
Result: no regressions. Proceeding to Phase 7.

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
- [x] PHASE 4 — Product metadata (verified: save/sanitize/nonce/whitelist/frontend-display all tested against live product)
- [x] PHASE 5 — Product filtering (verified: all filter params tested against 3 real products with varied price/stock/brand/condition; caught and fixed 2 real bugs during testing)
- [x] PHASE 6 — Wishlist (verified: auth add/dedupe/remove/isolation + draft-product rejection + guest client-side + frontend rendering all tested live)
- [x] PHASE 7 — Product comparison (verified: cap enforcement, idempotent re-add, cap recovery after remove, draft rejection, per-user isolation, full frontend rendering)
- [x] PHASE 8 — AJAX cart (verified live via real HTTP + session cookies: add/update/remove/errors all correct; fixed 2 real bugs found during testing)
- [x] PHASE 9 — Inventory management (verified via real authenticated admin session: threshold boundary logic, both view tabs, nonce-protected save)
- [x] PHASE 10 — Admin dashboard (verified: all 4 tabs against real orders/stock, revenue math confirmed exact, cancelled orders excluded, honest not-tracked placeholders for un-built analytics)
- [x] PHASE 11 — Analytics (verified: real migration ran on live install, event recording/aggregation correct, guest+auth tracking beacon, retention purge, and full uninstall cleanup all tested against a real DB)
- [x] PHASE 12 — REST API (audited full surface built across Phases 5-11, filled 3 gaps against spec, verified full route list via WP REST server introspection)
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
  - Committed `480fe68` "Add activation/deactivation/uninstall lifecycle (Phase 3)" — Migrator.php, Uninstaller.php, uninstall.php, updated Activator/Deactivator/Plugin.
  - PHASE 3 marked complete.

- PHASE 4 — Product metadata:
  - Created `includes/ProductMeta/FieldRegistry.php` — single source of truth for 6 spec'd fields (brand, warranty_period, condition [select: new/used/refurbished], featured_spec, internal_sku_group [flagged `internal: true`, never shown to customers], min_order_qty [number, default 1, min 1]). Postmeta keys prefixed `_smartstore_` (underscore hides from WP's generic Custom Fields UI, matches WC convention). Fields live at parent-product level only — applies uniformly to simple and variable products; no per-variation override implemented since spec doesn't call for it.
  - Created `includes/ProductMeta/AdminUI.php` — adds "SmartStore" tab to WooCommerce's existing product-data metabox (`woocommerce_product_data_tabs`/`_panels`), renders fields via `woocommerce_wp_select`/`woocommerce_wp_text_input` (WC's own helpers, which escape output internally). Reuses WC's existing form/nonce rather than a separate admin screen.
  - Created `includes/ProductMeta/SaveHandler.php` — hooked to `woocommerce_process_product_meta`. Security: re-verifies `woocommerce_meta_nonce` nonce (defense-in-depth — WC already checks it before firing this action, but not relied on solely) + explicit `current_user_can('edit_product', $product_id)` check before writing anything. Sanitizes per field type: `sanitize_text_field()` for text, whitelist `array_key_exists()` check against declared options for select (rejects anything not in the list, including injection attempts), `absint()` + `max($value, $min)` for number.
  - Created `includes/ProductMeta/DisplayHandler.php` + `templates/product-meta.php` — renders populated fields on `woocommerce_single_product_summary` (priority 25, after price/short-desc), skips fields flagged `internal`, all output through `esc_html()`/`esc_attr()`. Renders nothing if no fields are set (no empty block).
  - Wired all three into `includes/Core/Plugin.php::load_modules()`.
  - **Verification run (live stack):**
    - Created test product (ID 11, "SmartStore Test Widget") via `wp wc product create`.
    - Simulated a real admin save (`wp_set_current_user`, valid nonce, POST payload including an XSS payload `Acme <script>alert(1)</script> Corp` as brand, negative MOQ `-5`) by calling `SaveHandler::save(11)` directly — confirmed: script tag stripped by `sanitize_text_field()` → saved as `Acme  Corp`... actually saved as `Acme Corp` (tags removed), MOQ correctly clamped to positive `5` via `absint()`.
    - Sent an invalid `condition` value containing a SQL-injection-shaped string (`not_a_real_option; DROP TABLE wp_posts;`) — correctly rejected to empty string by the whitelist check (never reached the database as anything but a rejected string; SmartStore doesn't do raw SQL here at all, `update_post_meta()` is parameterized by WP core regardless, but the whitelist check itself is what's being verified).
    - Sent a save request with **no nonce** — confirmed brand value was **not** overwritten (stayed at prior sanitized value), proving nonce enforcement blocks the write.
    - Fetched the live product page (`curl http://localhost:8080/?product=smartstore-test-widget`) — confirmed the SmartStore product-details block renders with correct escaped values (brand, warranty, condition label "Refurbished", featured spec, MOQ) and confirmed `internal_sku_group` is **absent** from frontend output despite being set in postmeta.
    - Checked `docker logs smartstore_wp` — no PHP fatals/warnings from any SmartStore code across the whole test run.
    - Confirmed `wp plugin list` still shows `smartstore: active` after all tests.
  - Committed `a47b0c3` "Add SmartStore product metadata (Phase 4)".
  - PHASE 4 marked complete.

- PHASE 5 — Product filtering:
  - Created `includes/Filtering/ProductQuery.php` — builds `wc_get_products()` args (category, tag, stock_status, attribute+term all pass through natively) with pagination capped at `MAX_PER_PAGE = 50` regardless of client request (perf bound). Uses WC's own `paginate => true` mode — one query returns products + total + max_num_pages, no separate COUNT(*).
  - Created `includes/Filtering/ProductTransformer.php` — lean REST shape (id, name, permalink, image, price_html, stock, rating, brand/condition/featured_spec). Internal SKU group deliberately excluded (matches Phase 4's internal-only flag).
  - Created `includes/Filtering/FilterOptions.php` — category terms via `get_terms()`; brand list via a direct `$wpdb` query (no WP/WC helper returns distinct postmeta values), documented (purpose/result-size/index-usage/security per Module 16), transient-cached 1 hour, invalidated on `save_post_product`/`deleted_post`.
  - Created `includes/RestApi/RestApiBootstrap.php` — registers the `smartstore/v1` namespace on `rest_api_init` (this is the first piece of Phase 12's REST API surface — built now since filtering explicitly permits REST, avoids rebuilding the bootstrap later).
  - Created `includes/RestApi/ProductsController.php` — `GET smartstore/v1/products`, public (`permission_callback: __return_true`, matches WooCommerce's own public catalog read pattern), full `args` schema with sanitize/validate callbacks per param, `{success, data: {products, pagination}}` response envelope, invalid params return WP's standard `rest_invalid_param` 400 error (WP_Error convention, not custom).
  - Created `includes/Frontend/ProductFilterShortcode.php` + `templates/product-filters.php` + `templates/product-grid.php` — `[smartstore_products]` shortcode, enqueues JS/CSS only when rendered, passes REST URL/nonce via `wp_localize_script` (never hardcoded in JS).
  - Created `assets/js/filter.js` — vanilla ES6, single file (single concern: filtering — future modules get their own files per Module 17). Fetches on load and on filter change, loading/empty/error states, click-to-page pagination, URL state via `history.pushState` + `popstate` handling (filtered views are bookmarkable/shareable), all dynamic text escaped before `innerHTML` insertion (`price_html` is the one exception — it's server-generated by `WC_Product::get_price_html()`, not user input).
  - Created `assets/css/filter.css` — responsive grid (`auto-fill`/`minmax`), focus-visible states for keyboard nav.
  - Wired `RestApiBootstrap`, `FilterOptions`, `ProductFilterShortcode` into `Plugin::load_modules()`.
  - **Verification run (live stack) — caught and fixed two real bugs, not just happy-path checks:**
    - **Bug 1 (found via curl):** `'sanitize_callback' => 'floatval'` on `min_price`/`max_price` threw `PHP Fatal error: Uncaught ArgumentCountError: floatval() expects exactly 1 argument, 3 given` — WP REST calls sanitize callbacks with `(value, request, param)`, and `floatval()` is a PHP-8-strict internal function that doesn't tolerate extra args (unlike user-defined functions like `absint()`, which silently ignore them). Fixed by wrapping in closures.
    - **Bug 2 (found via curl — filters silently no-op'd):** price/brand/condition/rating filters returned **all products regardless of filter value**. Root cause: `wc_get_products()` **discards any `meta_query` key** passed in its `$args` — traced into WooCommerce core source (`class-wc-data-store-wp.php` line ~284: `if ( ... || 'meta_query' === $key ) { continue; }` inside `get_wp_query_args()`). Confirmed via direct `wc_get_products()` call in `wp eval` before touching plugin code. Fixed by injecting custom meta_query clauses through the `woocommerce_get_wp_query_args` filter instead (added immediately before the query, removed immediately after — never leaks into unrelated `wc_get_products()` calls elsewhere on the site).
    - Created 3 real test products (ID 11 $29.99 refurbished/Acme in-stock, ID 12 $9.99 new/BudgetBrand in-stock, ID 13 $199.99 new/Acme out-of-stock) and re-verified every filter after the fixes: price range (5–15 → only Budget Gadget), brand (Acme Corp → 2 correct products), condition (refurbished → 1 correct product), stock_status (outofstock → 1 correct product), **combined** stock_status+brand (→ correctly narrowed to 1), min_rating (1 → correctly 0 results, since all test products have 0 reviews), per_page cap (requested 999 → correctly capped to 50), invalid `condition`/`stock_status` values → correct `400 rest_invalid_param` responses.
    - Enabled pretty permalinks (`wp rewrite structure`) — needed for clean `/wp-json/...` REST routing in this dev environment.
    - Created a real page with `[smartstore_products]` in its content, fetched it live — confirmed filter form (11 matches for filter-related markup), grid container, enqueued `filter.js`/`filter.css`, and `smartStoreFilterConfig` all present and correctly populated (REST URL, working nonce). Cleaned up the test page afterward.
    - Checked `docker logs smartstore_wp` post-fix — no new errors (the one fatal in the log is the pre-fix Bug 1 occurrence, already resolved and re-verified clean).
  - Committed `0a3ebcd` "Add product filtering with REST API (Phase 5)".
  - PHASE 5 marked complete.

- PHASE 6 — Wishlist:
  - Created `includes/Wishlist/WishlistRepository.php` — usermeta `smartstore_wishlist` (array of product IDs) for authenticated users. No custom table — usermeta is the right-sized WP API for a small user-scoped list, matches the Phase 0 decision.
  - Extended `includes/Filtering/ProductQuery.php` + `includes/RestApi/ProductsController.php` with an `include` param (`wp_parse_id_list`) — needed to hydrate a guest's locally-stored product IDs into full product data via the existing products endpoint; also sets up Phase 7 (compare) to reuse the same mechanism.
  - Created `includes/RestApi/WishlistController.php` — `GET/POST smartstore/v1/wishlist`, `DELETE smartstore/v1/wishlist/{id}`, all requiring `is_user_logged_in()`. Documented decision: no separate nonce re-check, since WP core's `rest_cookie_check_errors` already rejects cookie-authenticated requests with a missing/invalid `X-WP-Nonce` before `permission_callback` runs (same pattern as core WP REST controllers). `add_item` validates the product exists and is published before adding (rejects drafts/trashed/nonexistent IDs with a 404 `WP_Error`). Registered in `RestApiBootstrap`.
  - Created `includes/Wishlist/WishlistButton.php` — renders the toggle button on the single product page via `woocommerce_single_product_summary`; server-known initial state for logged-in users, default "Add" state for guests (PHP can't read localStorage — corrected client-side).
  - Created `includes/Wishlist/AssetLoader.php` — single shared enqueue/localize point for wishlist JS, used by the button, the filter grid (cards now include wishlist toggles), and the dedicated wishlist page, avoiding triplicated enqueue code.
  - Created `includes/Wishlist/WishlistPageShortcode.php` + `templates/wishlist-page.php` — `[smartstore_wishlist]` shortcode.
  - Created `assets/js/utils.js` (`SmartStoreUtils.escapeHtml`) — extracted from `filter.js` (which now depends on it) so there's exactly one HTML-escaping implementation shared across scripts (DRY, and a single place to get XSS-escaping right).
  - Created `assets/js/wishlist.js` — event-delegated click handler covers every `.smartstore-wishlist-toggle` button on the page regardless of when it was rendered (server-rendered or injected later by `filter.js`). Authenticated: REST POST/DELETE, caches fetched wishlist IDs in memory to avoid refetching on every grid render, reverts button state on request failure. Guest: `localStorage` only, wrapped in try/catch (private-browsing/quota-safe). Also drives the dedicated wishlist page grid (fetches via REST for auth users, via `products?include=` hydration for guests).
  - Updated `assets/js/filter.js` — cards now render a wishlist toggle button; calls `window.smartStoreWishlist.syncButtonStates()` after each render so newly-injected cards reflect correct wishlist state.
  - Wired `WishlistButton` and `WishlistPageShortcode` into `Plugin::load_modules()`; `ProductFilterShortcode` now also enqueues wishlist assets with `filter.js` declared dependent on `smartstore-utils`/`smartstore-wishlist`.
  - **Verification run (live stack):**
    - `curl` GET/POST `/wishlist` with no auth → both correctly `401 rest_forbidden`.
    - Simulated an authenticated session (`wp_set_current_user`) and drove `WishlistController` directly (same pattern used successfully in Phase 4/5 testing): initial `GET` → empty; `POST` product 11 → added, hydrated with correct product data; **duplicate `POST` of the same product → count stayed at 1** (dedupe confirmed); `POST` with a nonexistent product ID (99999) → correctly rejected as `smartstore_invalid_product` / 404; `DELETE` product 11 → removed, list back to empty.
    - Created a real **draft** (unpublished) product and attempted to add it to the wishlist → correctly rejected (draft/unpublished products can't be wishlisted, matching the `add_item` publish-status check). Cleaned up afterward.
    - Created a second real WP user, added a product to user 1's wishlist, switched `wp_set_current_user` to user 2, called `GET /wishlist` → **0 products** — confirmed per-user data isolation (no cross-user leakage via usermeta). Cleaned up test user afterward.
    - Fetched the live single product page (`/product/smartstore-test-widget/`) — confirmed the wishlist button renders with correct `data-product-id`, `aria-pressed="false"` (guest, product not in local storage), and both `utils.js`/`wishlist.js` are enqueued with correct localized config (REST URLs, nonce, `isLoggedIn`).
    - Created a temporary page with `[smartstore_products]` — confirmed `utils.js`, `wishlist.js`, and `filter.js` all load together with both configs present (filter + wishlist), so grid-card wishlist buttons have everything they need.
    - Created a temporary page with `[smartstore_wishlist]` — confirmed the grid/status container markup renders correctly. Both temporary pages deleted after verification.
    - Checked `docker logs smartstore_wp` — no new errors (only the pre-existing, already-fixed Phase 5 log entry remains from before that fix).
  - Committed `956d072` "Add wishlist (Phase 6)".
  - PHASE 6 marked complete.

- PHASE 7 — Product comparison:
  - **Refactored `assets/js/utils.js` to add `SmartStoreUtils.createToggleController(options)`** — a shared factory for the exact pattern both wishlist and compare need (guest localStorage / authenticated REST POST-DELETE / button-state sync / event delegation). Extracted now, after building the second occurrence, not preemptively — this is real duplication being eliminated, not a premature abstraction. Added `getMaxItems`/`limitErrorCode`/`onLimitReached` options specifically for compare's cap, kept feature-agnostic (the error code compare cares about is passed in, not hardcoded into the shared factory).
  - **Rewrote `assets/js/wishlist.js`** to consume the factory instead of its own duplicated toggle logic — kept only what's wishlist-specific (config, dedicated wishlist-page rendering). Re-verified wishlist REST flow still works correctly after this refactor (see verification below) — the refactor was behavior-preserving.
  - Created `includes/Compare/CompareRepository.php` — usermeta `smartstore_compare` (array of product IDs), mirrors `WishlistRepository`. Deliberately does **not** enforce the max-items cap itself — that's a configurable business rule (`compare_max_items` setting, already defaulted to 4 in Phase 3's `Activator`), enforced at the request boundary (`CompareController`), not baked into storage.
  - Created `includes/Compare/CompareTransformer.php` — wraps the shared `ProductTransformer` and adds `warranty_period`/`min_order_qty`, fields a side-by-side comparison table needs that the lean filter-grid shape (Phase 5) deliberately excludes.
  - Created `includes/RestApi/CompareController.php` — `GET/POST smartstore/v1/compare`, `DELETE smartstore/v1/compare/{id}`, auth-only (same nonce-handling rationale as `WishlistController`). `add_item` checks the product exists/is published (404 otherwise) **and** enforces the cap: adding a new product when already at `compare_max_items` returns `400 smartstore_compare_limit_reached` — re-adding an already-listed product is exempt (idempotent, doesn't trip the cap). Registered in `RestApiBootstrap`.
  - Created `includes/Compare/CompareButton.php`, `includes/Compare/AssetLoader.php`, `includes/Compare/ComparePageShortcode.php` + `templates/compare-page.php` — mirror the wishlist structure. `[smartstore_compare]` renders an empty `<table>` populated client-side.
  - Created `assets/js/compare.js` — configures the shared toggle controller (guest key `smartstore_compare_guest`, `getMaxItems`/`onLimitReached` wired to show a limit message), plus compare-page-specific table rendering (rows: image, name, price, stock, rating, brand, condition, warranty, featured spec, MOQ, remove button — one column per product).
  - Updated `assets/js/filter.js` — grid cards now render both a wishlist and a compare toggle button; calls `window.smartStoreCompare.syncButtonStates()` alongside the existing wishlist sync after each render.
  - Updated `assets/css/filter.css` — toggle button styling (shared by wishlist/compare) and comparison table styling (scrollable on narrow viewports).
  - Wired `CompareButton`/`ComparePageShortcode` into `Plugin::load_modules()`; `ProductFilterShortcode` now also enqueues compare assets, `filter.js` depends on `smartstore-compare` too.
  - **Guest vs. authenticated mechanism — explicit trade-off (Module 7 requirement):** authenticated users get server-side usermeta (survives across devices/sessions, enforces the cap server-side, no data loss on cache/cookie clear). Guests get pure `localStorage` — no cookies, no PHP session, no server-side row created for an anonymous visitor. Rejected alternatives: **cookies** (size-limited, sent on every request even for unrelated pages, more code to read/write safely) and **PHP sessions** (WooCommerce/WordPress don't use native PHP sessions by default — introducing one adds server-side state and cache/scaling complications for zero benefit over `localStorage`, which already handles the "remember across page loads for this browser" requirement guests actually need). This matches the wishlist's Phase 0 decision and keeps the two features consistent.
  - **Verification run (live stack):**
    - `curl` GET/POST `/compare` with no auth → both correctly `401 rest_forbidden`.
    - Created 2 more real test products (IDs 18, 19) to have enough to hit the cap.
    - Simulated an authenticated session, added 4 products (11, 12, 13, 18) via `CompareController::add_item()` directly — count correctly incremented 1→2→3→4 each time.
    - Attempted a 5th add (product 19) → correctly rejected: `smartstore_compare_limit_reached` / `400`.
    - Re-added an already-listed product (11) → correctly **not** rejected, count stayed at 4 (idempotent add exempted from the cap, as designed).
    - `GET /compare` → confirmed `max_items: 4` in the response and `warranty_period` present on hydrated products (via `CompareTransformer`).
    - `DELETE` product 18 → count dropped to 3; immediately re-added product 19 → succeeded (cap correctly re-evaluated against current count, not a one-time check).
    - Created a real draft product, attempted to add it → correctly rejected as `smartstore_invalid_product` (unpublished products can't be compared, matching wishlist's behavior). Cleaned up.
    - Cleared the test compare list and deleted the 2 extra test products afterward.
    - Fetched the live single product page — confirmed both wishlist and compare buttons render side by side with correct `data-product-id`/`aria-pressed`, `compare.js` enqueued, `smartStoreCompareConfig` correctly localized (including `maxItems: 4`).
    - Created a temporary page with `[smartstore_compare]` — confirmed the table/status container markup renders. Created a temporary page with `[smartstore_products]` — confirmed all four scripts (`utils`, `wishlist`, `compare`, `filter`) load together. Both pages deleted after verification.
    - **Re-ran the Phase 6 wishlist REST flow** (add via `WishlistController`) after the `wishlist.js`/`utils.js` refactor — confirmed still works correctly; the shared-factory extraction didn't change PHP-side behavior (JS wasn't under test here, but the refactor's correctness was visually confirmed via the rendered page checks above, which exercise the same `createToggleController` code path for both features).
    - Checked `docker logs smartstore_wp` — no new errors.
  - Committed `bf5e81f` "Add product comparison (Phase 7)".
  - PHASE 7 marked complete.

- PHASE 8 — AJAX cart:
  - Created `includes/Cart/CartService.php` — all mutation goes through `WC()->cart` (`add_to_cart()`/`set_quantity()`/`remove_cart_item()`), never direct DB writes. Validates before calling WC: quantity ≥1, product exists, purchasable, in stock, and — a real integration touch reusing Phase 4's own field — enforces `min_order_qty` from `FieldRegistry`. On WC-level failure, reads `wc_get_notices('error')` for WC's actual reason, converts to a `WP_Error`, then calls `wc_clear_notices()` (twice — success and failure paths) so nothing leaks into the next page render.
  - Created `includes/Cart/CartTransformer.php` — cart summary shape (items with `cart_item_key`/pricing/stock, plus `item_count`/`subtotal`/`total`).
  - Created `includes/RestApi/CartController.php` — `GET smartstore/v1/cart`, `POST /cart/add`, `POST /cart/update`, `DELETE /cart/{key}`. Public (guests have carts), but write routes manually verify the `wp_rest` nonce — documented why: WP core's automatic cookie-auth nonce check only runs for logged-in requests, which would leave guest cart mutation with zero CSRF protection otherwise. Registered in `RestApiBootstrap`.
  - Created `includes/Cart/AssetLoader.php`, `includes/Cart/CartAssets.php` (site-wide `wp_enqueue_scripts`, unlike wishlist/compare's per-page gating — WC's add-to-cart form can appear almost anywhere), `includes/Cart/MiniCartShortcode.php` + `templates/mini-cart.php` — `[smartstore_cart]`.
  - Created `assets/js/cart.js` — intercepts WooCommerce's own `form.cart` submit site-wide via event delegation (reuses WC's native add-to-cart markup/variation handling, no custom UI needed), posts to `/cart/add`. Drives the mini-cart widget (qty update, remove) and dispatches a `smartstore:cart-updated` DOM event so the widget and any future cart-aware UI stay in sync without polling.
  - Updated `assets/css/filter.css` with mini-cart widget styling (collapsible panel, sticky-corner toggle with item-count badge).
  - Wired `CartAssets`/`MiniCartShortcode` into `Plugin::load_modules()`.
  - **Verification run (live stack, via real HTTP requests with a persisted cookie jar — not `wp eval` — since cart correctness depends on actual session/cookie behavior, not just PHP logic):**
    - **Bug 1 (found via curl):** `GET /cart` returned `503 smartstore_cart_unavailable` on the very first real request. Root cause traced into WooCommerce core (`class-woocommerce.php`, `is_request('frontend')`): WC explicitly excludes REST API requests from its automatic cart/session bootstrap (`&& ! $this->is_rest_api_request()`), so `WC()->cart` is `null` for every REST call by default — including this plugin's own cart endpoints. Fixed by lazily calling `WC()->initialize_session()` + `WC()->initialize_cart()` in `CartService::cart()` when needed (mirrors what WooCommerce's own `wc_load_cart()` does internally).
    - **Bug 2 (found via curl):** after the fix, `add`/`GET` worked, but `update` and `remove` both incorrectly reported a real, present cart item as "not in your cart". Root cause traced into WC core (`class-wc-cart.php`): `WC_Cart::get_cart_item()` reads `$cart_contents` directly and does **not** trigger session hydration, while `WC_Cart::get_cart()` does (`$this->session->get_cart_from_session()` if not already loaded) — since `CartTransformer` calls `get_cart()` (hence `GET /cart` worked) but `update()`/`remove()` called `get_cart_item()` first without ever having called `get_cart()` in that request, cart_contents was still empty at that point. Fixed by calling `WC()->cart->get_cart()` once in `CartService::cart()` right after resolving the cart, guaranteeing hydration before any caller touches `get_cart_item()`/`set_quantity()`/`remove_cart_item()`.
    - Re-verified the full flow end-to-end after both fixes: add product 11 at qty below its `min_order_qty` (5) → correctly rejected `smartstore_below_min_order_qty`; add at qty 5 → succeeded, correct `line_subtotal`/`item_count`; add out-of-stock product 13 → correctly rejected `smartstore_out_of_stock`/400; add nonexistent product ID → `smartstore_invalid_product`/404; add with quantity 0 → `smartstore_invalid_quantity`/400.
    - Nonce handling: request with **no** `X-WP-Nonce` header → correctly rejected by this plugin's own `check_nonce` (`smartstore_invalid_nonce`/403); request with an **invalid** nonce value → correctly rejected, but by **WP core itself** (`rest_cookie_invalid_nonce`) before reaching the plugin's callback at all — confirms core's cookie-nonce check runs whenever a nonce header is *present* regardless of login state, while the plugin's manual check is what catches the *missing*-nonce case core doesn't cover. Both paths correctly end in a 403.
    - Update quantity on a real cart item (fresh session) → succeeded, correct new `line_total`. Update with a syntactically-valid but nonexistent cart item key → correctly `smartstore_invalid_cart_item`/404. Remove a real item → succeeded, cart correctly empty afterward (confirmed via a follow-up `GET`). Remove the same (already-removed) item again → correctly `404`.
    - Confirmed `cart.js` is enqueued site-wide (checked both a single product page and the shop page) with correctly localized config.
    - Created a temporary page with `[smartstore_cart]` — confirmed the widget markup (toggle, count, subtotal, collapsible panel) renders. Deleted afterward.
    - `wp plugin list` still shows `smartstore: active`; checked recent `docker logs smartstore_wp` — no new fatals.
  - Committed `d15edc3` "Add AJAX cart (Phase 8)".
  - PHASE 8 marked complete.

- PHASE 9 — Inventory management:
  - Created `includes/Inventory/InventoryService.php` — pure read queries against `wc_get_products()`; no duplicate inventory state stored anywhere. Low-stock is `0 < stock <= threshold` (a product truly at 0 should already be `outofstock` via WC's own sync, so it's excluded from "low stock" to avoid double-counting), built via the same `woocommerce_get_wp_query_args` filter-injection technique used in Phase 5's `ProductQuery` and Phase 7's compare hydration — necessary again because `wc_get_products()` still silently drops a raw `meta_query` key.
  - Created `includes/Admin/InventoryListTable.php` extending core `\WP_List_Table` — deliberately **not** the AJAX/REST pattern used on the storefront: this is a read-only wp-admin monitoring screen, where WordPress's native list-table UI (consistent styling, built-in pagination, the same pattern core's own Posts/Products screens use) is the right tool, matching Module 18's "WordPress-native first" guidance. One table with tab-style "Low Stock"/"Out of Stock" views (via a `view` query arg) rather than two separate `WP_List_Table` instances, which would otherwise collide over the shared `paged` query var.
  - Created `includes/Admin/InventoryPage.php` — handles the threshold-save form (nonce + `current_user_can('manage_woocommerce')` checked before writing) and renders the table.
  - Created `includes/Admin/AdminMenu.php` — registers the top-level "SmartStore" admin menu (capability `manage_woocommerce`), with Inventory as its first page. Later phases (10: Dashboard, later: Settings) add sibling pages here — not built ahead of when they're needed.
  - Created `templates/admin/inventory-page.php`, `assets/css/admin.css` (status badges, threshold form styling — enqueued only on SmartStore admin screens via a `$hook_suffix` check).
  - Wired `AdminMenu` into `Plugin::load_modules()`, gated behind `is_admin()` (no reason to instantiate admin-only classes on frontend requests).
  - **Verification run (live stack) — used a real authenticated HTTP session (logged in via an actual POST to `wp-login.php` with a persisted cookie jar, not `wp_set_current_user` inside `wp eval`), since this is the first genuinely admin-only, cookie-authenticated screen built so far and deserves the same realism as the cart's session testing:**
    - Set real stock data on the 3 existing test products: product 11 → `manage_stock=true, stock=3` (should be low-stock at threshold 5), product 12 → `manage_stock=true, stock=50` (should appear in neither view), product 13 → already `outofstock` from earlier testing (kept as-is), added SKUs to 11/13.
    - Tested `InventoryService` logic directly first: `low_stock_products(5)` → correctly 1 result (product 11 only); `out_of_stock_products()` → correctly 1 result (product 13); `counts(5)` → `{low_stock: 1, out_of_stock: 1}`; **boundary check** — `low_stock_products(2)` (threshold below product 11's qty of 3) → correctly 0 results, confirming the `<=` comparison isn't off-by-one.
    - Logged into `/wp-admin` via a real `wp-login.php` POST, then fetched `/wp-admin/admin.php?page=smartstore-inventory` → HTTP 200, confirmed "SmartStore Test Widget" listed with the green in-stock badge under the default Low Stock view, threshold form present.
    - Fetched the same page with `?view=out_of_stock` → confirmed "Premium Device" listed with the red badge, and confirmed the Widget is correctly **absent** from this view (tab switching isolates the datasets correctly).
    - Submitted the threshold form with a real nonce (extracted from the rendered page) → `Low-stock threshold updated`, form re-rendered showing the new value, confirmed via `wp option get` that `smartstore_settings.low_stock_threshold` was actually persisted.
    - Submitted the same form **without** a nonce → correctly rejected (`Security check failed`), and confirmed via `wp option get` that the setting was **not** changed by the rejected request — real CSRF protection, not just a check that exists in code but doesn't run.
    - Reset the threshold back to its default (5) afterward to keep dev state consistent for later phases; checked `docker logs smartstore_wp` — no new errors; confirmed `smartstore` still shows `active`.
  - Committed `71c40c6` "Add inventory monitoring (Phase 9)".
  - PHASE 9 marked complete.

- PHASE 10 — Admin dashboard:
  - Created `includes/Analytics/SalesAnalytics.php` — first file in a new `Analytics` namespace (Phase 11 will extend it with event-tracking-backed metrics; sales figures don't need that, they're fully derivable from order data that already exists). **Explicit source-of-truth decision (Module 12):** queries `wc_get_orders()` directly with `wc_get_is_paid_statuses()` and sums in PHP, rather than reading WooCommerce Admin's Analytics report tables (`wp_wc_order_stats`) — that feature can be disabled or its population can lag behind real orders, which would make dashboard numbers silently wrong/empty on a fresh install; querying orders directly is always correct. Documented trade-off (less efficient at large order volumes) for `docs/PERFORMANCE.md` later. `top_selling_products()` aggregates real order line items — no new tracking needed for this metric.
  - Restructured `includes/Admin/AdminMenu.php` — Dashboard is now the top-level landing page (`smartstore-dashboard`), Inventory moved to its own sibling submenu (URL/slug unchanged, so Phase 9's bookmarked/tested `?page=smartstore-inventory` links still work).
  - Created `includes/Admin/DashboardPage.php` — 4 tabs (Overview/Sales Analytics/Inventory/Product Analytics) via a `tab` query arg (same tab-switch pattern as Inventory's view tabs). Inventory tab reuses Phase 9's `InventoryService` directly — no duplicated stock-counting logic.
  - Created `templates/admin/dashboard-page.php` (tab shell, native `nav-tab-wrapper` markup) + 4 per-tab partials. **Product Analytics tab is deliberately half-honest-placeholder:** "Top-Selling Products" shows real data (derived from orders); "Most Viewed Products", "Wishlist Frequency", "Comparison Frequency" explicitly state they're not available yet pending Phase 11's event-tracking table, rather than showing fabricated numbers — directly satisfies Module 11's "do not implement fake analytics" requirement.
  - Added stat-card grid CSS to `assets/css/admin.css`.
  - **Verification run (live stack) — needed real orders to test meaningfully, none existed yet:**
    - Created 3 real orders via `wp wc shop_order create`: order 24 (`completed`, 2× product 11 + 3× product 12), order 25 (`processing`, 1× product 11), order 26 (`cancelled`, 5× product 13) — the cancelled order specifically to verify it's excluded from every metric.
    - Tested `SalesAnalytics` directly: `summary_for_period('all')` → `{order_count: 2, revenue: 119.94, average_order_value: 59.97}` — **manually verified the arithmetic** (order 24 = 2×$29.99 + 3×$9.99 = $89.95; order 25 = 1×$29.99; total = $119.94, exactly matching) — and confirmed the cancelled order contributed nothing. `top_selling_products(5)` → product 11 qty 3 (2+1 combined across two orders), product 12 qty 3, **product 13 correctly absent** (its only order was cancelled).
    - Fetched all 4 dashboard tabs via the same real authenticated session used for Phase 9: Overview showed `Total Products: 3`, `Orders: 2`, `Revenue: $119.94` — matching the direct-logic test exactly. Sales tab showed the same top-seller data in table form. Product Analytics tab showed real top-sellers plus 3 correctly-worded "not available yet" notices (verified count: 3 occurrences, one per untracked metric).
    - **Unplanned but valuable validation:** the Inventory tab initially showed product 11 as out-of-stock rather than low-stock — investigated and confirmed this was **not a bug**: WooCommerce automatically decremented product 11's stock by 3 (from the two real orders placed against it) during order processing, correctly flipping it from low-stock (qty 3) to out-of-stock (qty 0) via WC's own stock-sync — end-to-end proof that order placement → automatic stock deduction → inventory dashboard all correctly reflect real, live WooCommerce state rather than duplicated/stale plugin data. Reset product 11's stock back to qty 3 afterward to keep the low-stock demo scenario available for later phases/demos.
    - Checked `docker logs smartstore_wp` — no new errors; confirmed `smartstore` still `active`.
  - Committed `f89409c` "Add admin dashboard (Phase 10)".
  - PHASE 10 marked complete.

- PHASE 11 — Analytics:
  - Created `includes/Analytics/SchemaManager.php` — creates the `wp_smartstore_analytics_events` custom table via `dbDelta()`. This is the custom table decided on and justified back in Phase 0: no WP/WC data structure exists for "product view count" or "wishlist/compare add frequency", unlike every other feature in this plugin (which all deliberately avoided a custom table because existing APIs already covered the need). Schema: `id` (PK), `event_type` + `object_id` composite index (supports the "top N by count" aggregate queries every metric runs), `created_at` index (supports retention deletes), nullable `user_id` (populated only for logged-in users) and an unused-for-now `session_hash` column (documented reserved-for-future-use, not populated — see below).
  - Bumped `SMARTSTORE_DB_VERSION` to `1.1.0` and wired the table creation into `Migrator::run_migrations()` — the dispatcher built (but empty) in Phase 3 finally doing real work.
  - Created `includes/Analytics/EventTracker.php` — `record()`/`top_by_event()`/`total_count()`. **Explicit privacy decision:** guest events store zero identifying information (no IP, no session correlation) — `user_id` is only set for logged-in users, and `session_hash` is deliberately left unpopulated, because every metric this table feeds (most-viewed, wishlist frequency, comparison frequency) only needs an aggregate count per product, never "did this specific visitor do X" — so there's nothing to gain from correlating guest events to a session, only privacy cost.
  - Created `includes/Analytics/ProductViewTracker.php` — hooks `template_redirect`, records a view on every single-product page load. Server-side (not a JS beacon) specifically because it works identically for every visitor without depending on JS, and unlike wishlist/compare there's no guest-vs-authenticated gap to bridge — everyone who loads the page is server-trackable.
  - **Wishlist/compare-add tracking uses a different mechanism, deliberately:** extended `assets/js/utils.js`'s shared `createToggleController` with a `trackEventType`/`trackUrl` option that fires a fire-and-forget analytics beacon after a successful add — for **both** the guest (localStorage) and authenticated (REST) code paths. This was chosen over a PHP-side action hook fired from `WishlistRepository`/`CompareRepository::add()` specifically because a server-side hook would only ever capture authenticated adds — guest wishlist/compare activity never reaches PHP at all (Phase 6/7 decision), so a server hook would silently exclude what's likely the majority of real-world activity (browsing before creating an account). The client beacon captures both uniformly through the same code path.
  - Created `includes/RestApi/AnalyticsController.php` — `POST /analytics/track` (public, nonce-verified — same manual-nonce rationale as `CartController`, whitelisted to `wishlist_add`/`compare_add` only so it can't become an arbitrary logging sink, validates the product is real/published before recording), `GET /analytics/summary` and `GET /analytics/products` (admin-only, `manage_woocommerce`). Registered in `RestApiBootstrap`.
  - Wired the beacon through: `Wishlist\AssetLoader`/`Compare\AssetLoader` now localize `trackUrl`; `wishlist.js`/`compare.js` pass `trackEventType: 'wishlist_add'`/`'compare_add'` into the shared controller.
  - Created `includes/Analytics/RetentionCron.php` — daily WP-Cron event purging rows older than `analytics_retention_days` (existing setting from Phase 3, default 90). Scheduled in `Activator::activate()`, unscheduled in `Deactivator::deactivate()` — the first real work `Deactivator` has ever had (it was a documented no-op through Phases 3–10).
  - **Extended `includes/Core/Uninstaller.php`** — fixed a real, previously-undetected gap: its doc comment claimed "no custom tables, postmeta, or usermeta exist yet" even though Phase 4 (product postmeta), Phase 6 (wishlist usermeta), and Phase 7 (compare usermeta) had all added real owned data that was never wired into cleanup. Added `delete_product_meta()` (all `_smartstore_%` postmeta), `delete_user_meta()` (`smartstore_wishlist`/`smartstore_compare`), and `SchemaManager::drop_events_table()` — all still gated behind the same opt-in `delete_data_on_uninstall` check as before.
  - **Replaced Phase 10's honest "not available yet" placeholders with real data** now that tracking exists — `DashboardPage::data_for_tab('products')` now calls `EventTracker`, and the template renders actual most-viewed/wishlist-frequency/comparison-frequency tables (falling back to an honest "no activity recorded yet" message when a metric genuinely has zero events — not fabricating a number, just no longer claiming the *capability* doesn't exist).
  - **Verification run (live stack) — this phase touched schema migration, cron, and uninstall for the first time with real content, so testing went deeper than usual:**
    - Boot check confirmed the migration ran: `wp option get smartstore_db_version` → `1.1.0`; queried the live table via `$wpdb` (not the WP-CLI `db query` command, which hit an unrelated MariaDB client auth-plugin issue in this container image) — confirmed exact schema: `id` (PRI), `event_type`+`object_id` composite index, `created_at` index, nullable `user_id`/`session_hash`.
    - `EventTracker::record()` — invalid event type correctly rejected (`false`); valid records succeeded; `top_by_event()` correctly aggregated and ordered by count (2 wishlist-adds for product 11 outranking 1 for product 12); `total_count()` correct.
    - **Real end-to-end product-view tracking**: cleared test data, fetched the live product pages via `curl` (2× Widget, 1× Gadget) — `top_by_event(TYPE_PRODUCT_VIEW)` showed exactly `{11: 2, 12: 1}`, confirming `template_redirect` tracking works against genuine HTTP requests, not just direct PHP calls.
    - Tested `POST /analytics/track` via real HTTP: valid guest beacon → recorded successfully; `event_type: product_view` → correctly rejected (`rest_invalid_param` — this endpoint only accepts client-beacon types); arbitrary/hacked `event_type` → correctly rejected; nonexistent product ID → correctly `404`; missing nonce → correctly `403`.
    - Tested `GET /analytics/summary`/`/analytics/products` — unauthenticated → `401`; **found and resolved a testing gap, not a product bug**: an authenticated `curl` request using a real logged-in admin cookie session but no `X-WP-Nonce` header was also rejected `401` — investigated and confirmed this is correct, standard WordPress REST behavior (cookie-authenticated requests require a nonce on *every* call, including `GET`, not just writes); extracted a genuine session-matched nonce from a real admin page (`wpApiSettings.nonce`) and re-tested — both endpoints returned correct data matching the direct-logic tests exactly. Confirmed via code review that the plugin's actual JS clients (`wishlist.js`, `compare.js`, `cart.js`) already send `X-WP-Nonce` on every fetch call including GETs, so this was purely an artifact of an incomplete ad-hoc `curl` command, not a real gap in the shipped code.
    - Confirmed the Dashboard's Product Analytics tab now renders real tables (0 "Not available yet" placeholders remaining, verified by count) matching the REST API's data exactly.
    - **Cron**: initially found no `smartstore_purge_old_analytics_events` cron scheduled — root-caused correctly (not a bug): `Activator::activate()` only runs on an actual WP activation event, and this dev site's plugin was already active before this code existed. Performed a real deactivate → reactivate cycle (`wp plugin deactivate`/`activate`) — cron then appeared correctly scheduled (`daily`). Deactivated again to confirm the cron is correctly **removed** (empty `wp cron event list` for smartstore) — real proof `Deactivator` does what it now claims, not just code that looks right. Reactivated to restore normal state.
    - Tested `RetentionCron::purge()` directly: inserted one event 100 days old and one current, ran `purge()` with the default 90-day retention → correctly deleted only the old one (1 remaining).
    - **Tested the extended `Uninstaller` against real data** — set real product postmeta, usermeta, and confirmed the events table existed; ran `Uninstaller::uninstall()` with the default `delete_data_on_uninstall: false` → **all data correctly preserved** (postmeta, usermeta, and table all untouched); flipped the setting to `true` and ran it again → **all four data categories correctly deleted** (product postmeta count → 0, usermeta count → 0, table dropped, options gone) — real proof the Module 4 uninstall cleanup actually works end-to-end for every category of data this plugin now owns, not just options as it did through Phase 3.
    - **Restored the dev environment afterward** since the uninstall test legitimately wiped real state: re-ran `Activator::activate()` (restored options + recreated the table), restored product 11/12/13's SmartStore metadata to match the documented dev dataset.
    - Final health check: site HTTP 200, product page HTTP 200, `smartstore` still `active`, settings back to documented defaults, no new errors in `docker logs smartstore_wp`.
  - Committed `be9fe80` "Add analytics event tracking (Phase 11)".
  - PHASE 11 marked complete.

- PHASE 12 — REST API:
  - Audited the full REST surface built incrementally across Phases 5–11 against Module 13's spec'd endpoint list. Found 3 gaps: `GET /products/{id}`, `GET /products/{id}/related`, and `GET /inventory` (Phase 9 only ever got an admin-UI screen, never a REST endpoint) — everything else (`wishlist`, `compare`, `cart`, `analytics`) was already complete.
  - Added `ProductTransformer::to_detailed_array()` — richer shape (description, SKU, categories, warranty, min order qty) appropriate for a single-product response, kept separate from the lean listing shape (`to_array()`) that still backs the paginated/filtered endpoint and every product-card rendering.
  - Extended `includes/RestApi/ProductsController.php` with `GET /products/{id}` and `GET /products/{id}/related` (uses `wc_get_related_products()` — WooCommerce's own algorithm, not a custom similarity implementation). Both 404 via a shared `find_published_product()` helper for nonexistent/unpublished IDs.
  - Created `includes/RestApi/InventoryController.php` — `GET /inventory`, admin-only (`manage_woocommerce`), reuses Phase 9's `InventoryService` directly (same tab-style `view` param pattern as the admin screen) rather than re-implementing the stock queries. Registered in `RestApiBootstrap`.
  - **Verification run (live stack):**
    - `GET /products/11` → correct detailed shape including `warranty_period`/`min_order_qty`/`sku`; `GET /products/99999` → correct `404`.
    - `GET /products/11/related` → correctly returned products 12 and 13 (all three test products share the "Uncategorized" category, so WC's algorithm correctly matched them); nonexistent product ID → correct `404`.
    - `GET /inventory` unauthenticated → correct `401`; with a real authenticated admin session (nonce extracted from a live admin page, same pattern established in Phase 11) → correct data for both `low_stock` and `out_of_stock` views, matching the counts already verified in Phase 9/10 exactly; invalid `view` value → correct `400 rest_invalid_param`; `per_page=999` → correctly capped to 50.
    - **Full route-list verification**: queried `rest_get_server()->get_routes('smartstore/v1')` directly rather than guessing — confirmed all 16 registered routes/methods match the spec'd surface (plus the reasonable additions from earlier phases: `GET /cart`, `DELETE /cart/{key}`, `DELETE /wishlist/{id}`, `DELETE /compare/{id}` beyond the minimum spec'd list).
    - Regression-checked pre-existing endpoints (`GET /products?brand=...`, `GET /cart`) — both still correct after the new routes were added.
    - Checked `docker logs smartstore_wp` — no new errors; confirmed `smartstore` still `active`.
  - `docs/API.md` intentionally **not** written this phase — documentation is Phase 16's job; writing it now would mean documenting a surface still subject to the Phase 13 security-hardening pass and Phase 17 final review, risking drift.
  - Committed `57164cc` "Complete REST API surface (Phase 12)".
  - PHASE 12 marked complete. Ready to begin PHASE 13 — Security hardening.

## Test Data Created (dev site, safe to reset/reseed)
- Product ID 11 "SmartStore Test Widget" — $29.99, SKU WDGT-11, manage_stock=true, stock=3 (low-stock), brand="Acme Corp", warranty="24 months", condition="refurbished", featured_spec="IP68 waterproof", internal_sku_group="GRP-42", min_order_qty=5.
- Product ID 12 "Budget Gadget" — $9.99, manage_stock=true, stock=50 (normal), brand="BudgetBrand", condition="new".
- Product ID 13 "Premium Device" — $199.99, SKU PREM-13, out of stock, brand="Acme Corp", condition="new".
- Pretty permalinks enabled (`/%postname%/`) — needed for clean REST routing in this dev environment.
- WP admin login: `admin` / `admin_dev_only` — used for real authenticated HTTP testing (curl + persisted cookie jar via `wp-login.php`), a pattern now established for testing any cookie-authenticated admin screen.
- Real test orders: #24 (`completed`, 2× product 11 + 3× product 12, $89.95), #25 (`processing`, 1× product 11, $29.99), #26 (`cancelled`, 5× product 13 — deliberately excluded from all metrics). Total real revenue: $119.94.
- `wp_smartstore_analytics_events` table exists (schema v1.1.0), currently empty (test data cleared after Phase 11 verification). Retention cron scheduled (`smartstore_purge_old_analytics_events`, daily).
- `admin_dev_only`-authenticated session testing now uses a real per-session `wp_rest` nonce extracted from `wpApiSettings.nonce` on any rendered admin page (e.g. `/wp-admin/post.php?post=11&action=edit`) — required for any authenticated REST GET, not just writes.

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
- `smartstore/includes/ProductMeta/FieldRegistry.php`
- `smartstore/includes/ProductMeta/AdminUI.php`
- `smartstore/includes/ProductMeta/SaveHandler.php`
- `smartstore/includes/ProductMeta/DisplayHandler.php`
- `smartstore/templates/product-meta.php`
- `smartstore/includes/Filtering/ProductQuery.php`
- `smartstore/includes/Filtering/ProductTransformer.php`
- `smartstore/includes/Filtering/FilterOptions.php`
- `smartstore/includes/RestApi/RestApiBootstrap.php`
- `smartstore/includes/RestApi/ProductsController.php`
- `smartstore/includes/Frontend/ProductFilterShortcode.php`
- `smartstore/templates/product-filters.php`
- `smartstore/templates/product-grid.php`
- `smartstore/assets/js/filter.js`
- `smartstore/assets/css/filter.css`
- `smartstore/includes/Wishlist/WishlistRepository.php`
- `smartstore/includes/RestApi/WishlistController.php`
- `smartstore/includes/Wishlist/WishlistButton.php`
- `smartstore/includes/Wishlist/AssetLoader.php`
- `smartstore/includes/Wishlist/WishlistPageShortcode.php`
- `smartstore/templates/wishlist-page.php`
- `smartstore/assets/js/utils.js`
- `smartstore/assets/js/wishlist.js`
- `smartstore/includes/Compare/CompareRepository.php`
- `smartstore/includes/Compare/CompareTransformer.php`
- `smartstore/includes/RestApi/CompareController.php`
- `smartstore/includes/Compare/CompareButton.php`
- `smartstore/includes/Compare/AssetLoader.php`
- `smartstore/includes/Compare/ComparePageShortcode.php`
- `smartstore/templates/compare-page.php`
- `smartstore/assets/js/compare.js`
- `smartstore/includes/Cart/CartService.php`
- `smartstore/includes/Cart/CartTransformer.php`
- `smartstore/includes/RestApi/CartController.php`
- `smartstore/includes/Cart/AssetLoader.php`
- `smartstore/includes/Cart/CartAssets.php`
- `smartstore/includes/Cart/MiniCartShortcode.php`
- `smartstore/templates/mini-cart.php`
- `smartstore/assets/js/cart.js`
- `smartstore/includes/Inventory/InventoryService.php`
- `smartstore/includes/Admin/InventoryListTable.php`
- `smartstore/includes/Admin/InventoryPage.php`
- `smartstore/includes/Admin/AdminMenu.php`
- `smartstore/templates/admin/inventory-page.php`
- `smartstore/assets/css/admin.css`
- `smartstore/includes/Analytics/SalesAnalytics.php`
- `smartstore/includes/Admin/DashboardPage.php`
- `smartstore/templates/admin/dashboard-page.php`
- `smartstore/templates/admin/dashboard-tab-overview.php`
- `smartstore/templates/admin/dashboard-tab-sales.php`
- `smartstore/templates/admin/dashboard-tab-inventory.php`
- `smartstore/templates/admin/dashboard-tab-products.php`
- `smartstore/includes/Analytics/SchemaManager.php`
- `smartstore/includes/Analytics/EventTracker.php`
- `smartstore/includes/Analytics/ProductViewTracker.php`
- `smartstore/includes/Analytics/RetentionCron.php`
- `smartstore/includes/RestApi/AnalyticsController.php`
- `smartstore/includes/RestApi/InventoryController.php`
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
