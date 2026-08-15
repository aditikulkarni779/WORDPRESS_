# SmartStore — Security Review

Phase 13 security hardening pass. Performed as a manual, systematic audit of every file across the plugin (not a review of a diff — the whole codebase, since this was the first dedicated security pass after 12 phases of incremental feature work). Methodology: targeted greps for each risk category below across `smartstore/`, followed by manual read-through of every match, followed by live re-testing of anything touched.

## Scope

Everything built through Phase 12: product metadata, filtering, wishlist, compare, AJAX cart, inventory monitoring, admin dashboard, analytics event tracking, and the full REST API surface (16 routes).

## Findings

### 1. `POST /cart/add`'s `variation` parameter had no `sanitize_callback` — FIXED

**File:** `includes/RestApi/CartController.php`

The `variation` REST arg (variation attribute values for variable-product add-to-cart) had a `default` but no `sanitize_callback`, so raw client-supplied JSON flowed unmodified into `WC()->cart->add_to_cart()`. WooCommerce's own internal validation rejects attribute *values* that don't match a real product variation (surfaced back to the client via `CartService`'s existing `wc_get_notices()` fallback, already tested in Phase 8) — so this was not an exploitable vulnerability on its own. But it left the door open for malformed input (nested arrays, non-string values, arbitrary keys) to reach WooCommerce core code unsanitized, which is unnecessary attack surface for a REST parameter under this plugin's control.

**Mitigation:** added `CartController::sanitize_variation()` — flattens the input to a `string => string` map, silently dropping non-string keys and nested/array values, with `sanitize_key()`/`sanitize_text_field()` applied to what remains.

**Verified:** POST'd a payload with a nested array (`attribute_color: ["nested","array","attack"]`) and an HTML-tag key (`"<script>": "xss"`) — request succeeded cleanly with the malicious structure silently stripped before reaching WooCommerce, rather than being passed through.

### 2. Duplicated nonce-verification logic across controllers — FIXED (consistency hardening)

**Files:** `includes/RestApi/CartController.php`, `includes/RestApi/AnalyticsController.php`

Both controllers independently implemented an identical manual `wp_rest` nonce check (needed because their write routes must accept unauthenticated/guest requests — WordPress core's automatic cookie-auth nonce check only runs for logged-in requests, which would leave these endpoints without CSRF protection for guests). Two independent copies of the same security-relevant logic is a latent risk: a future edit to one could silently diverge from the other.

**Mitigation:** extracted `includes/RestApi/NonceGuardTrait.php`, used by both controllers via `use NonceGuardTrait;`. `WishlistController`/`CompareController`'s equivalent one-line `is_user_logged_in()` capability checks were left as-is — trivial single-function-call wrappers, not worth the same treatment, and their correctness is directly visible at the call site.

**Verified:** re-tested cart add (with and without nonce) and the analytics beacon after the refactor — identical behavior to before.

## Verified clean (no action needed)

Each category below was actively checked, not assumed:

- **Nonce verification** — every state-changing action (product-meta save, inventory threshold form, all REST POST/PUT/DELETE routes) is nonce-protected. Guest-accessible write routes (cart, analytics beacon) use the shared `NonceGuardTrait`; authenticated-only write routes (wishlist, compare) rely on WordPress core's automatic cookie-auth nonce enforcement, which is sufficient there since every route requiring it also requires login.
- **Capability checks** — every admin-only action requires `manage_woocommerce` (dashboard, inventory page and its threshold form, inventory/analytics REST endpoints, admin menu registration itself). Product metadata saves require `edit_product` scoped to the specific product ID, not a blanket `edit_posts`.
- **REST permission callbacks** — grepped every `register_rest_route()` call; all 16 routes declare an explicit `permission_callback` (`__return_true` for genuinely public catalog data, a logged-in check, an admin check, or the nonce trait — never silently defaulted).
- **SQL injection** — every direct `$wpdb` query uses `->prepare()` for values. Table names are interpolated directly, but only ever from `$wpdb`'s own properties (`$wpdb->postmeta`, `$wpdb->usermeta`) or this plugin's own constant-derived table name (`SchemaManager::table_name()`) — never from user input.
- **XSS** — every dynamic PHP output is escaped (`esc_html`, `esc_attr`, `esc_url`, or `wp_kses_post` for the one field — product description — that intentionally allows a safe HTML subset). Every JS `innerHTML` assignment with dynamic content routes through the shared `SmartStoreUtils.escapeHtml()`, except `price_html`, which is trusted because it's WooCommerce's own server-generated markup (`wc_price()`/`get_price_html()`), not user input.
- **CSRF** — covered under nonce verification above; every mutating action, admin or REST, requires a valid nonce.
- **Sensitive information exposure** — the `internal_sku_group` product field is confirmed (via full-codebase grep) to never appear in any REST response or template — it's excluded at the transformer level, not filtered after the fact. No debug functions (`var_dump`, `print_r`, `var_export`) or raw exception messages (`->getMessage()`) exist anywhere in the plugin; all error responses use hand-written, user-safe messages.
- **Unsafe file operations** — no `fopen`/`file_get_contents`/`file_put_contents`/dynamic `include`/`require` anywhere. Every template is included via a hardcoded `SMARTSTORE_PLUGIN_DIR . 'templates/...'` string literal.
- **Direct file access** — every PHP file has an `ABSPATH` guard, except `uninstall.php`, which correctly uses `WP_UNINSTALL_PLUGIN` instead (the WordPress-documented guard for that specific file, since it's invoked outside the normal bootstrap).
- **Dangerous PHP functions** — no `eval()`, `extract()`, `unserialize()`, or `create_function()` anywhere.
- **Open redirects** — no `wp_redirect()`/`wp_safe_redirect()`/`header('Location: ...')` calls exist anywhere in the plugin.
- **Hardcoded credentials** — none in the plugin source (grepped for `password`/`secret`/`api_key`/`apikey`). Dev-only credentials used for local testing live only in `progress.md` (a project tracking doc, not shipped code) and `.env` (gitignored).
- **IDOR (insecure direct object reference)** — wishlist/compare mutations always operate on `get_current_user_id()` resolved server-side; no endpoint accepts a client-supplied user ID. Cart mutations are scoped to the current WooCommerce session automatically via `WC()->cart`.
- **REST args validation** — parameters with a fixed set of valid values (`stock_status`, `condition`, `view`, `event_type`) use `validate_callback` whitelists that reject anything outside the set with a `400`, rather than attempting to sanitize-and-hope.

## Known accepted limitations (not fixed, documented as a conscious trade-off)

- **No rate limiting** on any endpoint, including the public analytics beacon and product listing. WordPress core provides no built-in primitive for this, and implementing one (e.g. a transient-based per-IP counter) is a meaningful scope expansion beyond what a typical plugin ships — the realistic abuse case (spamming fake analytics events or filter requests) produces noisy data or minor load, not a security compromise, and is deferred rather than built ad hoc into this phase.
- **Guest analytics/wishlist/compare state is client-controlled** (localStorage) — a guest can forge arbitrary product IDs into their own guest wishlist/compare list or send fabricated analytics-track events for real, published products. This was an explicit design trade-off from Phase 0/6/7 (no server-side state for guests, to avoid unnecessary writes and PII), and the worst case is noisy-but-harmless data (inflated counts for a real product), not unauthorized access to anything.
