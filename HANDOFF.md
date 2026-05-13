# Custom Cigar Auction — Developer Handoff

A developer reference for the **Custom Cigar Auction Product Creator** WordPress plugin (a.k.a. CCA) that powers the Club Habano marketplace. Read top-to-bottom on day one, then keep around as a reference.

---

## 1. What this is

A WordPress plugin (`custom-cigar-auction.php`) that turns a stock WooCommerce + Dokan multi-vendor install into a Cuban-cigar auction marketplace. It does **not** stand alone — it depends on, and integrates tightly with:

- **WooCommerce** — products, orders, accounts.
- **Dokan** — multi-vendor (seller) dashboard.
- **Ultimate WooCommerce Auction Pro (UWA)** — bid placement, auction lifecycle, watchlists, bid log.
- **WoodMart** theme — site chrome (header, footer, account dropdown).
- **MD_Permission_Manager** — seller-tier permissions (custom plugin, not in this repo).
- **YITH WooCommerce Wishlist** — wishlist (distinct from the UWA watchlist).

CCA mostly *wraps* and *replaces* default WooCommerce/Dokan/UWA UI with a designer-specified look-and-feel, with some original features layered on (cigar-spec database, geo-filtering, vendor-tier permissions, custom My Account dashboard).

**Headline features**
- Custom multi-step forms for vendors to create auction products, accessories, and buy-now cigars.
- Cigar-specs reference data (~thousands of brand/vitola/ring-gauge/length rows) imported from CSV and stored in a custom DB table.
- Shop, archive, carousel, and Quick View shortcodes for the public auction catalog.
- Geo-filter that prevents bids/purchases from countries a vendor doesn't ship to.
- Custom Dokan dashboard (Cigar Auctions / Accessories / Buy-Now) replacing Dokan's default products UI.
- Custom WooCommerce **My Account** with a sidebar nav, dashboard cards, and per-endpoint templates (orders, watchlist, active bids, items sold).

---

## 2. Tech stack

| Layer | Tech |
|---|---|
| Language | PHP 7.4+ (verify 8.x compat before deploying) |
| WordPress | 5.8+ |
| WooCommerce | 5.0+, HPOS-declared compatible |
| Frontend | Vanilla JS + jQuery (enqueued by WP), no build step |
| CSS | Plain CSS (no preprocessor) |
| Data | MySQL — WP tables + 3 custom tables (1 ours, 2 UWA's) |
| Auth | WordPress user accounts |
| External plugins | Dokan, UWA Pro, MD_Permission_Manager, YITH WCWL |
| Theme | WoodMart (+ presumed `woodmart-child` for template overrides — not in this repo) |

There is **no `package.json`, no `composer.json`, no build pipeline**. CSS and JS files in `assets/` are shipped as-is.

---

## 3. Directory layout

```
custom-cigar-auction/
├── custom-cigar-auction.php          # Plugin entry / bootstrap
├── HANDOFF.md                        # This document
├── includes/                         # PHP classes (14 files, ~12k lines)
│   ├── class-cca-db.php              # Custom DB table (cigar specs) — loaded EARLIEST
│   ├── class-cca-migration.php       # CSV → DB migration
│   ├── class-cca-cigar-data.php      # Spec lookups (DB or CSV fallback)
│   ├── class-cca-admin.php           # WP-admin pages for specs + migration
│   ├── class-cca-dashboard.php       # Dokan dashboard customization
│   ├── class-cca-shortcode-handler.php  # 25+ shortcodes, AJAX endpoints
│   ├── class-cca-form-processor.php  # Product create/edit form submission
│   ├── class-cca-ajax-handler.php    # Brand/vitola/spec lookup AJAX
│   ├── class-cca-shop-display.php    # Shop loop auction-card override
│   ├── class-cca-image-resolver.php  # Instock product default-image override
│   ├── class-cca-geo-filter.php      # Country-based purchase restrictions
│   ├── class-cca-my-account.php      # WC My Account sidebar + content router
│   ├── class-cca-my-account-data.php # Data helpers (bids, watchlist, orders, sold)
│   └── cca-template-functions.php    # Reusable template helpers
├── templates/                        # PHP templates (uses include / load_template)
│   ├── admin/                        # WP-admin pages (specs list/edit, migration)
│   ├── dashboard/                    # Dokan dashboard pages (products, accessories…)
│   ├── my-account/                   # WC My Account views (dashboard, watchlist, …)
│   ├── partials/                     # Reusable toolbar fragments
│   ├── custom-auction-form.php       # Multi-step auction creation form (~53k LOC)
│   ├── accessories-form.php          # Accessory creation form
│   ├── buy-now-form.php              # Buy-now creation form
│   ├── auction-archive.php           # Filterable auction archive
│   ├── live-auctions-archive.php     # Live auctions grid
│   ├── instock-cigars.php            # Buy-now product table
│   └── …
├── assets/
│   ├── css/                          # Plain CSS, scoped per-feature
│   └── js/                           # Vanilla / jQuery
├── cigar-data/                       # Source CSV/XLSX of brand/vitola/spec data
└── ultimate-woocommerce-auction-pro/ # Vendor plugin (UWA Pro). DO NOT EDIT.
```

> The presence of the UWA plugin **inside** this repo is unusual — it's a vendor plugin pulled in for reference. In a clean deploy it lives in `wp-content/plugins/`. Treat it as read-only; if you edit, you'll lose changes on UWA upgrade.

---

## 4. Bootstrap sequence

When WordPress loads:

1. `custom-cigar-auction.php` declares constants (`CCA_VERSION`, `CCA_PLUGIN_DIR`, `CCA_PLUGIN_URL`, `CCA_PLUGIN_BASENAME`).
2. **`plugins_loaded` @ priority 5** — `CCA_DB::maybe_create_table()` ensures the `wp_cca_cigar_specs` table exists.
3. **`plugins_loaded` @ priority 999** — `Custom_Cigar_Auction::init()` runs:
    - Checks for WooCommerce, Dokan, UWA. Logs warnings (but does **not** abort) if missing.
    - `includes()` — `require_once` every class in `includes/` (order matters slightly; `class-cca-db.php` was already required at step 2).
    - `init_classes()` — instantiates each class's singleton (`::instance()`).
4. **`init`** — `register_taxonomies()` registers `pa_brand`, `pa_vitola`, `pa_ring-gauge`, `pa_length`, `pa_packaging` (all non-hierarchical, attached to `product`).
5. **`before_woocommerce_init`** — declares HPOS compatibility for WooCommerce ≥ 8.

Every CCA class follows the **singleton** pattern: `MyClass::instance()` returns a single static instance whose constructor wires up its hooks. There is no DI; classes look each other up directly.

> **Note on `error_log` calls** — the main file is currently noisy with `error_log( 'CCA: …' )` lines for debugging the load sequence. These can/should be removed before production hardening.

---

## 5. Core classes (includes/)

### `class-cca-db.php`
**Purpose.** Manages the `wp_cca_cigar_specs` custom DB table — schema, CRUD, caching.

**Schema** (`wp_cca_cigar_specs`):
```sql
id              BIGINT  PK
brand_term_id   BIGINT  FK → wp_terms(term_id) for pa_brand
vitola          VARCHAR(255)
ring_gauge      VARCHAR(50)
length          VARCHAR(50)
packaging       LONGTEXT  -- JSON array of packaging options
image_id        BIGINT NULL  -- attachment ID for default product image
created_at, updated_at  DATETIME
UNIQUE KEY (brand_term_id, vitola)
```

**Key methods**
- `maybe_create_table()` — schema-version-aware create/upgrade. Run on `plugins_loaded` and `register_activation_hook`.
- `insert_spec()`, `update_spec()`, `delete_spec()` — sanitized CRUD.
- `get_spec()`, `get_spec_by_id()` — single-row lookups.
- `get_brands_with_specs()`, `get_vitolas_by_brand_term_id()` — cached lookups (`wp_cache_get` group `cca_cigar_specs`).
- `get_all_specs()` — paginated + sortable + filterable listing for admin.
- `get_image_id_for_brand_vitola()` — used by `class-cca-image-resolver` to swap product images.

**Storage.** `wp_cca_cigar_specs` table + WP option `cca_cigar_specs_table_version` + object cache. ~439 LOC.

---

### `class-cca-migration.php`
**Purpose.** One-time import of `cigar-data/Cigar List-Medio Tempo.csv` into `wp_cca_cigar_specs`. Also creates `pa_brand` taxonomy terms for each brand.

**Key methods**
- `is_migrated()` — checks WP option `cca_migration_completed`.
- `get_preview()` — pre-import summary (row counts, deduplicated brand counts) without writing.
- `run_migration()` — parses CSV, dedupes brands, inserts taxonomy terms, then specs.
- `reset_migration()` — wipes the table and clears the option (re-runnable).
- `canonicalize_brand()` — normalizes inconsistent brand spellings.

The CSV in `cigar-data/` should be considered the source of truth pre-migration; post-migration the DB is authoritative.

---

### `class-cca-cigar-data.php`
**Purpose.** Abstraction layer over cigar reference data: callers don't know whether the data comes from CSV or DB.

- Pre-migration → parses CSV, caches in transients (1-day TTL).
- Post-migration → calls `CCA_DB`.

**Methods**: `get_brands()`, `get_vitolas( $brand )`, `get_cigar_specs( $brand, $vitola )`, `get_packaging_options()`, `get_cigar_data( $brand, $vitola )`, `clear_cache()`.

Used heavily by the auction creation forms (cascading brand → vitola → ring-gauge/length dropdowns).

---

### `class-cca-admin.php`
**Purpose.** WP-admin UI for cigar-specs management and migration.

Two menu items under `WooCommerce`:
- **Cigar Specs** — list/add/edit/delete rows (`templates/admin/cigar-specs-list.php`, `cigar-specs-edit.php`).
- **Cigar Data Migration** — preview + run/reset migration (`templates/admin/cigar-migration.php`).

**Hooks**: `admin_menu`, `admin_init` (form submissions), `admin_notices` (migration warning if not run), `admin_enqueue_scripts`, plus two `wp_ajax_*` endpoints.

---

### `class-cca-dashboard.php` (713 LOC)
**Purpose.** Replaces Dokan's default vendor dashboard nav and content with CCA's own.

- Hides Dokan's stock **Products** menu via `dokan_get_dashboard_nav` filter; replaces with a single CCA **Products** entry that lands on `templates/dashboard/products-landing.php`.
- Registers query vars: `cca-cigar-auctions`, `cca-accessories`, `cca-buy-now`, plus `action` (add/edit) and `product_id`.
- Routes the dashboard endpoints to the right template via `dokan_load_custom_template`.
- Renders the tile-nav bar (`render_tile_navigation`) and shows a "selling disabled" notice if `MD_Permission_Manager::can_user(…, 'md_can_sell')` is false.
- Enqueues `nav-tiles.css` and `products-landing.css`.

**Permission gates** — every "add new" route checks `md_can_list_auctions`, `md_can_sell_accessories`, or `md_can_buy_now` before rendering.

---

### `class-cca-shortcode-handler.php` (5,690 LOC — the giant)

The biggest class in the repo. Owns **every public-facing shortcode** plus their AJAX endpoints. Treat its `register_shortcodes()` and `register_ajax_handlers()` as the catalog.

**Major sections (by line range):**

| Range | Section |
|---|---|
| 116–193 | `[cca_add_auction_product]`, `[cca_edit_auction_product]` form shortcodes |
| 201–800 | `[cca_live_auctions]` paginated grid |
| 801–928 | `[cca_auction_carousel]` horizontal carousel + transient cache |
| 1017–1350 | `[cca_auction_archive]` filterable / searchable grid |
| 1439–1546 | Archive toolbar wiring |
| 1672–2460 | Buy-now ("instock") parallel: carousel, listing, archive |
| 2607–2695 | Utility shortcodes — `[cca_auction_timer]`, `[cca_auction_price]`, etc. (for Elementor) |
| 2738–3251 | `[cca_accessories]`, `[cca_accessories_archive]`, related accessories |
| 3468–3623 | Membership upsell button + modal + add-to-cart AJAX |
| 5208–5455 | Quick View drawer (AJAX content + bid placement) |

**AJAX endpoints** include `cca_load_more_auctions`, `cca_load_more_instock`, `cca_archive_query`, `cca_instock_query`, `cca_quickview`, `cca_quickview_place_bid`, `cca_membership_add_to_cart`. Each has both `wp_ajax_*` and `wp_ajax_nopriv_*` registrations.

**Caching.** Carousels store rendered HTML in transients (`cca_carousel_*`). Bust the cache on `woocommerce_update_product`, `woocommerce_new_product`, `trashed_post` (the class wires this).

**Permission gates.** Every action that touches a product checks `MD_Permission_Manager::can_user(...)` if that plugin is active. If not active, the gates default to "allow."

When you need to *find* something user-visible, start in `class-cca-shortcode-handler.php`.

---

### `class-cca-form-processor.php` (1,712 LOC)
**Purpose.** Processes submissions from the auction / accessory / buy-now creation+edit forms. Hooked on `template_redirect`; intercepts before render to do create/update + redirect.

**Flow** (auction):
1. Validate nonce + permissions + disclaimer acceptance.
2. Read/sanitize all form fields.
3. Create or update WC product (`post_type=product`, type `auction`, category `cigars`).
4. Set `post_author` and Dokan vendor ID.
5. Write metadata — extensive `_cca_*` and `woo_ua_*` post-meta (see §10).
6. Sideload images into the gallery (`_product_image_gallery`).
7. Store form data in a transient on error so the user doesn't re-type.

Has a separate path each for `auction`, `accessory`, `buy_now_cigar` items — driven by `_cca_item_type` meta.

**AJAX**: `wp_ajax_cca_delete_product` — vendor-scoped product deletion.

---

### `class-cca-ajax-handler.php`
**Purpose.** Small AJAX endpoints for the form cascading dropdowns (Brand → Vitola → specs):

- `cca_get_brands`, `cca_get_vitolas`, `cca_get_cigar_data`, `cca_clear_cache` (admin only).

Frontend JS in `assets/js/auction-form.js` (and accessories/buy-now equivalents) calls these.

---

### `class-cca-shop-display.php`
**Purpose.** Overrides the WooCommerce shop loop *only* for auction products. Removes default hooks (`woocommerce_template_loop_*`) and renders a custom auction card with countdown, current bid, bid count, seller, action buttons.

**Hooks**: `woocommerce_post_class`, `woocommerce_before_shop_loop_item`, `woocommerce_before_shop_loop_item_title`, `woocommerce_after_shop_loop_item`. Toggles itself on/off per product so non-auction products render normally.

Pairs with `assets/css/shop-auction.css`.

---

### `class-cca-image-resolver.php`
**Purpose.** Buy-now ("instock") cigars are listed by vendors *without* uploading their own images — the default image comes from `cca_cigar_specs.image_id` for that brand/vitola.

Filters `woocommerce_product_get_image_id`, `get_post_thumbnail_id`, and `get_post_metadata` (for `_thumbnail_id`) so any caller — WC, theme widget, Elementor — sees the right image. Memoizes per-request and invalidates on relevant meta updates.

Only kicks in when `_cca_item_type === 'buy_now_cigar'`.

---

### `class-cca-geo-filter.php`
**Purpose.** A vendor sets which countries they'll ship to (post-meta `_cca_delivery_preference` + `_cca_delivery_countries`). This class enforces it everywhere:

- **Cart**: `woocommerce_add_to_cart_validation`, `woocommerce_store_api_validate_add_to_cart`.
- **Bid**: blocks the UWA bid AJAX (`wp_ajax_uwa_auction_ajax_add_bid` and nopriv equivalent) before UWA's handler runs (priority 1).
- **Checkout**: `woocommerce_checkout_process` re-validates and removes restricted items.
- **UI**: hides the bid form (`ultimate_woocommerce_auction_before_bid_form`) and renders a "doesn't ship to your country" notice on single-product pages and an inline badge in archives.

Reads buyer's country from user-meta `billing_country`.

---

### `class-cca-my-account.php` (324 LOC)
**Purpose.** Replaces WooCommerce's default My Account sidebar+content with a custom left-rail nav and per-endpoint templates. Where most of the My-Account work has happened recently.

**Endpoints / routing.** Currently keeps WC's default endpoints (`uwa-auctions`, `orders`, `edit-account`, `subscriptions`) for back-compat and adds:
- `items-sold` — vendor view of items they've sold.

`render_account_content()` is the router:
- `/my-account/` (no endpoint) → `templates/my-account/dashboard.php`
- `/my-account/uwa-auctions/?display=watchlist` → `templates/my-account/watchlist.php` (overrides UWA's default)
- Other endpoints → fall through to their `woocommerce_account_<endpoint>_endpoint` action (UWA / WC default).

**Sidebar** (`render_sidebar`): avatar (uses `get_avatar_url()`), display name, handle, vertical nav, divider, log out. Sellers-only items (Listings) appear conditionally on `dokan_enable_selling` user-meta.

**Header dropdown.** `custom_header_dropdown()` filters Woodmart's account dropdown via `woodmart_account_element_dropdown` to substitute our own links.

---

### `class-cca-my-account-data.php` (424 LOC)
**Purpose.** Data helpers for the My-Account templates. The templates call these statics, get fully-formatted row arrays, render. Keeps templates dumb.

**Methods**
- `get_user_watchlist( $user_id, $limit = 0 )` — auctions the user is watching, via `WP_Query` with `meta_query` on `woo_ua_auction_watch`.
- `get_user_active_bids( $user_id, $limit = 0, $live_only = true )` — raw SQL on `wp_woo_ua_auction_log` (one row per auction with the user's MAX bid). Computes "Winning" vs "Out Bid" via `get_uwa_auction_max_current_bider`.
- `get_user_orders( $user_id )` — WC customer orders with line-item summaries.
- `get_user_sold_items( $user_id )` — vendor-side sold items (Dokan seller-orders API with WC fallback).

**Row shape** (used by both watchlist and bids templates):
```php
[
    'id'          => 123,
    'name'        => '2024 Ramón Allones …',
    'url'         => '/product/…',
    'thumb'       => 'https://…',
    'highest_bid' => '$565.00',   // plain-text via wp_strip_all_tags(wc_price(…))
    'lowest_bid'  => '$465.00',
    'current_bid' => '$565.00',
    'your_bid'    => '$465.00',   // only set on bids
    'status'      => [ 'label' => 'Live', 'class' => 'green' ],
    'time'        => '2D 4H',     // formatted time-remaining
]
```

---

### `cca-template-functions.php` (826 LOC)
**Purpose.** Globally-available template helpers. Use these from anywhere (themes, custom code, Elementor templates):

- `cca_get_auction_timer( $product_id )` — countdown HTML.
- `cca_get_auction_price( $product_id )` — current bid or starting price (WC-formatted).
- `cca_get_auction_bid_count( $product_id )`, `cca_get_auction_seller( $product_id )`, `cca_is_active_auction( $product_id )`.
- `cca_auction_info_card( $product_id, $opts )` — composite block with timer + price + bids + seller.
- `cca_render_auction_tile( $product, $context )` — single auction polaroid tile, used by carousels and archives.
- `cca_enqueue_timer_assets()`, `cca_enqueue_quickview_assets()` — idempotent enqueuers.

---

## 6. Templates

```
templates/
├── admin/
│   ├── cigar-specs-list.php       # Specs table with sort/filter/pagination
│   ├── cigar-specs-edit.php       # Add/edit single spec
│   └── cigar-migration.php        # Migration control panel
│
├── dashboard/                     # Dokan vendor dashboard pages
│   ├── products-landing.php       # Unified landing + action cards (~18k)
│   ├── product-listing.php        # Cigar auction listing (vendor's own)
│   ├── accessories-listing.php
│   ├── add-product.php            # Wraps custom-auction-form.php (add)
│   ├── edit-product.php           # Wraps custom-auction-form.php (edit)
│   ├── add-accessory.php          # Wraps accessories-form.php (add)
│   ├── edit-accessory.php
│   ├── add-buy-now.php            # Wraps buy-now-form.php (add)
│   └── edit-buy-now.php
│
├── my-account/                    # WC My Account (CCA-custom)
│   ├── dashboard.php              # Landing: stats + 4 section tables
│   ├── watchlist.php              # Watchlist table (Figma-matched)
│   ├── active-bids.php            # Active bids table
│   ├── orders.php                 # Orders table
│   └── items-sold.php             # Vendor-only sold-items table
│
├── partials/                      # Reusable fragments
│   ├── auction-archive-toolbar.php
│   ├── accessories-archive-toolbar.php
│   ├── accessories-archive-tabs.php
│   └── instock-cigars-toolbar.php
│
├── custom-auction-form.php        # Multi-step auction creation form (~53k)
├── accessories-form.php           # Accessory creation form (~40k)
├── buy-now-form.php               # Buy-now creation form (~27k)
├── custom-product-form-wrapper.php  # Shared wrapper for the three forms
│
├── auction-archive.php            # Filterable auction archive (~5k)
├── live-auctions-archive.php      # Live auctions grid
├── live-auctions-grid.php         # Compact grid variant (~25k)
├── instock-cigars.php             # Buy-now table
└── shortcode-wrapper.php          # Tiny generic wrapper
```

The three big forms (`custom-auction-form.php`, `accessories-form.php`, `buy-now-form.php`) are all multi-step (4–5 steps) with extensive JS state. Edit-mode is signaled by globals (`$cca_edit_mode`, `$cca_edit_data`). Form errors are bounced back via transients (`cca_form_data_<uid>`).

Inside the templates, **`_e()` / `esc_html_e()` are used heavily for i18n** — text domain `custom-cigar-auction`. Translation files would go in `/languages` (not present yet).

---

## 7. Assets

CSS and JS are organized by feature, no bundling. Total: **24 CSS files (~12,600 lines), 19 JS files (~5,400 lines)**.

### CSS bundles (largest first)

| File | LOC | Used by |
|---|---|---|
| `auction-archive/auction-archive.css` | 1,618 | Auction archive page (filters, grid, toolbar) |
| `auction-form.css` | 1,342 | Auction creation form (multi-step) |
| `accessories-archive/accessories-archive.css` | 1,060 | Accessories archive |
| `instock-cigars/instock-cigars.css` | 923 | Buy-now product table |
| `my-account/my-account.css` | 830 | **My Account dashboard, watchlist, orders…** |
| `accessories-form.css` | 788 | Accessory creation form |
| `live-auctions-grid.css` | 699 | Live auctions grid |
| `auction-carousel/auction-carousel.css` | 662 | Auction carousel |
| `auction-archive/auction-quickview.css` | 627 | Quick View drawer |
| `auction-carousel.css` | 608 | Legacy carousel (some overlap with the `/auction-carousel/` version) |
| `accessories-grid.css` | 602 | Accessory grid |
| `instock-cigars.css` | 528 | Legacy buy-now styles |
| `instock-carousel/instock-carousel.css` | 335 | Buy-now carousel |
| `live-auctions.css` | 325 | Live auctions (legacy) |
| `related-accessories.css` | 296 | Single-product related-accessories block |
| `brand-filter.css` | 286 | Brand filter dropdown |
| `shop-auction.css` | 257 | WC shop loop auction card override |
| `price-slider.css` | 203 | Price range slider in filters |
| `nav-tiles.css` | 158 | Dokan dashboard tile nav |
| `products-landing.css` | 149 | Dokan dashboard landing page |
| `admin-cigar-specs.css` | 130 | WP-admin specs UI |
| `geo-filter.css` | 66 | "Doesn't ship to your country" UI |
| `quick-bid.css` | 64 | One-click bid module |
| `auction-form-v2.css` | 46 | Auction form v2 tweaks |

**Duplicates worth knowing about.** Two paths each for `auction-carousel`, `instock-cigars`, and `live-auctions` — the path **without** a subdirectory is legacy / partial. Confirm which is enqueued before touching either. The shortcode handler is the place to grep for `wp_enqueue_style`.

### JS bundles (largest first)

| File | LOC | Used by |
|---|---|---|
| `auction-form.js` | 711 | Auction form multi-step logic, brand→vitola AJAX cascade |
| `auction-archive.js` | 641 | Archive filtering/sorting/AJAX |
| `accessories-archive.js` | 461 | Accessory archive |
| `instock-cigars/instock-cigars.js` | 453 | Buy-now table |
| `accessories-form.js` | 441 | Accessory form |
| `buy-now-form.js` | 394 | Buy-now form |
| `live-auctions-grid.js` | 369 | Live auctions grid |
| `auction-quickview.js` | 308 | Quick View drawer (AJAX, bid placement) |
| `instock-cigars.js` | 290 | (legacy) |
| `accessories-grid.js` | 205 | Accessory grid |
| `brand-filter.js` | 190 | Filter dropdown |
| `live-auctions.js` | 185 | (legacy) |
| `related-accessories.js` | 170 | Related accessories |
| `admin-cigar-specs.js` | 166 | Specs admin |
| `price-slider.js` | 144 | Price slider |
| `instock-carousel.js` | 122 | Buy-now carousel |
| `auction-carousel.js` | 73 | Auction carousel |
| `my-account.js` | 38 | **My Account** — currently small, room to grow |
| `quick-bid.js` | 30 | Quick-bid module |

**Conventions**
- No bundler — pure files in `assets/{css,js}`.
- Enqueued by feature (the class that owns the shortcode/page calls `wp_enqueue_*`).
- Cache-busted by `CCA_VERSION` constant from the main plugin file — **bump it when you ship CSS/JS changes**, otherwise users will get stale assets.
- Several CSS rules use `!important` aggressively to defeat theme overrides — see `my-account.css` for the pattern (`body.woocommerce-account button.cca-myaccount-action { … !important }`).

---

## 8. Custom database tables

### `wp_cca_cigar_specs` (ours)
See §5. Source-of-truth for brand+vitola+ring-gauge+length+default-image+packaging.

### `wp_woo_ua_auction_log` (UWA's)
One row **per bid event**. The most important table for any bid-related feature.

```sql
id          BIGINT  PK
userid      BIGINT  -- bidder
auction_id  BIGINT  -- product ID
bid         DECIMAL(32,4)
date        TIMESTAMP  -- auto-updated on update; functions as "last bid time"
proxy       TINYINT(1) -- 1 if from proxy/maxbid auto-bid
```

`class-cca-my-account-data::get_user_active_bids()` queries this with `GROUP BY auction_id` to find "auctions I've bid on" + my MAX bid per auction.

### `wp_auction_direct_payment` (UWA's)
Direct-payment ledger for auction wins. We don't currently read it.

---

## 9. Post-meta cheat-sheet

### Our keys (`_cca_*`)
| Key | Where set | Meaning |
|---|---|---|
| `_cca_item_type` | form-processor | `auction` \| `buy_now_cigar` \| `accessory` |
| `_cca_brand` | form-processor | term ID from `pa_brand` |
| `_cca_vitola` | form-processor | vitola string |
| `_cca_delivery_preference` | form-processor | `worldwide` \| `selected` \| `none` |
| `_cca_delivery_countries` | form-processor | array of ISO-2 codes |

### UWA keys we read (`woo_ua_*`)
| Key | Type | Used by |
|---|---|---|
| `woo_ua_auction_watch` | meta-row-per-user (one row per watcher; **not** a serialized array) | watchlist |
| `woo_ua_auction_current_bid` | scalar decimal | bids/cards |
| `woo_ua_auction_start_price` / `woo_ua_opening_price` | scalar decimal | starting price |
| `woo_ua_auction_end_dates` / `woo_ua_auction_end_date` | datetime | countdown |
| `woo_ua_auction_max_current_bider` | user_id | "Out Bid" / "Winning" logic |
| `woo_ua_auction_bid_count` | int | bid count |
| `woo_ua_auction_closed` | bool-ish | ended-state |

### User-meta we use
| Key | Source | Meaning |
|---|---|---|
| `billing_country` | WC | geo-filter target |
| `dokan_enable_selling` | Dokan | sidebar "Listings" gate |
| `cca_activation_notice_dismissed` | our own | one-time notice flag |

---

## 10. External plugin primers

### Ultimate WooCommerce Auction Pro (UWA)

The auction engine. Adds the `auction` product type and the bid lifecycle.

**Key classes** (under `ultimate-woocommerce-auction-pro/includes/`)
| File | Role |
|---|---|
| `class-uwa-product.php` (47 kB) | Augments `WC_Product` with `WC_Product_Auction`. Exposes `is_uwa_user_watching()`, `is_uwa_user_biding()`, `get_uwa_auction_current_bid()`, `get_uwa_auction_max_current_bider()`, `get_uwa_auction_start_price()`, `get_uwa_auction_end_dates()`, `is_uwa_live()`, `is_uwa_expired()`. These are the methods we call from CCA. |
| `class-uwa-bid.php` (52 kB) | Bid placement + history |
| `class-uwa-front.php` (66 kB) | Single-product UI, bid form, auction tabs |
| `class-uwa-shortcodes.php` | UWA's own shortcodes |
| `class-uwa-order.php` | Auction-end → checkout flow |
| `class-auto-cron.php` | Bid sweeps, auction-end processing |

**Database tables it creates**
- `wp_woo_ua_auction_log` — bid log (see §8).
- `wp_auction_direct_payment` — direct-payment table (we don't use).

**My Account endpoint it registers**: `uwa-auctions` (renders "Active Bids" + can be repurposed for watchlist via `?display=watchlist` — but in CCA we override that case in `CCA_My_Account::render_account_content()`).

**AJAX endpoints we intercept** (in `class-cca-geo-filter`):
- `wp_ajax_uwa_auction_ajax_add_bid`
- `wp_ajax_nopriv_uwa_auction_ajax_add_bid`
- `wp_ajax_uwa_ajax_placed_bid`

**DO NOT EDIT the plugin folder.** Override via filters / actions only.

### WoodMart theme

Premium theme (also not in this repo — installed separately as `woodmart` + `woodmart-child`). Touchpoints:

- **Account dropdown** — we filter via `woodmart_account_element_dropdown` (see `CCA_My_Account::custom_header_dropdown`).
- **Wishlist** — WoodMart exposes `woodmart_get_wishlist_page_url()` and integrates with YITH Wishlist for the heart icon. We call YITH directly in `class-cca-shortcode-handler.php`.
- **Buttons / forms** — WoodMart's CSS for buttons is aggressive (full-width, large min-height). Our My-Account CSS overrides with `body.woocommerce-account button.cca-myaccount-action { … !important }`. Same pattern needed in any new UI we drop into a Woodmart-styled page.
- **Page title / breadcrumb** — Woodmart's default page title appears above the WC My-Account; we currently hide it via CSS (`my-account.css` near the top: a multi-selector `display: none` rule). New WoodMart versions may rename the class — re-check on theme upgrade.

The intended child-theme override path (`woodmart-child/woocommerce/content-product.php`) is referenced by `init_classes()` but lives outside this repo.

### Dokan

Multi-vendor platform.

**What we use**
- `dokan_is_user_seller( $user_id )` — gate for vendor features.
- `dokan_get_dashboard_nav` filter — to remove default menu items.
- `dokan_load_custom_template` action — to render our own dashboard pages.
- `dokan_dashboard_content_inside_before` action — for the tile nav + notices.
- User meta `dokan_enable_selling` — whether a user is permitted to sell.

The dashboard URL pattern is `/dashboard/<endpoint>/`. We register `cca-cigar-auctions`, `cca-accessories`, `cca-buy-now` (with sub-actions `add` / `edit` and a `product_id` param).

### MD_Permission_Manager

An external custom plugin (not in this repo). Adds **seller tiers** with per-capability gates:
- `md_can_sell` — at all
- `md_can_list_auctions`
- `md_can_sell_accessories`
- `md_can_buy_now`
- `md_can_buy` — purchase as buyer

**Usage pattern.** Every gate is wrapped in `class_exists` so the codebase still works without it:
```php
if ( class_exists( 'MD_Permission_Manager' ) ) {
    $allowed = MD_Permission_Manager::can_user( $user_id, 'md_can_list_auctions' );
} else {
    $allowed = true;
}
```

### YITH WooCommerce Wishlist

Wishlist (distinct from UWA's watchlist). We integrate in the Quick View drawer:
```php
if ( function_exists( 'YITH_WCWL' ) && method_exists( YITH_WCWL(), 'is_product_in_wishlist' ) ) {
    $wishlist_added = YITH_WCWL()->is_product_in_wishlist( $product_id );
}
```
WoodMart's existing button DOM is reused; we set the toggled state.

---

## 11. Current state of the My Account dashboard

This was the most recent area of work and is partially complete. Snapshot as of this handoff:

**Done**
- Sidebar: avatar, name, handle, vertical nav, divider, log out.
- Dashboard landing (`dashboard.php`): four stat cards (Active Bids, Watchlist, Listings, Wallet — Wallet/Listings stubbed at 0), four section tables (Your Bids, Your Watchlist, Active Listings, Recent Orders).
- Watchlist page wired to real UWA data via `CCA_My_Account_Data::get_user_watchlist()`.
- Bids tables wired via `CCA_My_Account_Data::get_user_active_bids()` (computes Winning vs Out Bid from `get_uwa_auction_max_current_bider`).
- Empty-state row for each table (e.g. "Your watchlist is empty.").
- CSS aligned to Figma: page background `#f6f1ed`, Gros Ventre / Gros Venture font stack, `#BD5A0A` accent for stat icons, Filter/Sort pill controls in a toolbar above the table, time-remaining pill matching Figma spec.

**Open work**
- **Listings table & stat** — vendor auctions not yet queried.
- **Recent Orders table & Wallet stat** — not wired. Use `wc_get_orders( [ 'customer_id' => $uid ] )` for orders; Wallet currently has no source.
- **Items Sold endpoint** — template exists, data helper `get_user_sold_items()` exists (Dokan seller-orders), needs verification.
- **Avatar upload** — discussed but not built. Plan: add to WC `edit-account` page, store as attachment ID in user-meta `cca_avatar_id`, filter `get_avatar_url` / `get_avatar`.
- **Filter / Sort buttons on watchlist** — UI present, not functional (no click handler in `my-account.js`).
- **Live countdown** — time-remaining is rendered server-side as a static string. For a real countdown, wire `assets/js/auction-form.js`'s countdown helper or piggy-back on `cca-template-functions.php::cca_get_auction_timer()`.

---

## 12. Conventions, gotchas, and lessons learned

### Fonts
The site font is **Gros Ventre** (sometimes spelled "Gros Venture" — both names are referenced in the theme). Always use:
```css
font-family: 'Gros Ventre', 'Gros Venture', sans-serif;
```
**Don't** fall back to `Georgia, serif` — when Gros Venture isn't loaded the browser renders Georgia, which is *much* heavier than Gros Venture at the same weight (600), so every label looks "bold." This was the root cause of multiple early styling complaints.

### WoodMart button overrides
Woodmart's button CSS will force your buttons to `width: 100%`, `display: block`, `min-height: 50px`, etc. Required pattern when adding new buttons to any WoodMart-styled page:
```css
body.woocommerce-account .my-container button.my-button {
    flex: 0 0 auto !important;
    display: inline-flex !important;
    width: auto !important;
    max-width: max-content !important;
    min-height: 0 !important;
    /* …all the visual properties also !important */
}
```
The double-class specificity + body prefix + `!important` is what wins. See `my-account.css` for examples.

### Page title hiding
Woodmart emits a page title block (`.page-title`, `.wd-page-title`, `.entry-title`, …) before the WC content. We hide it on My Account via CSS:
```css
body.woocommerce-account .page-title,
body.woocommerce-account .wd-page-title,
body.woocommerce-account .entry-title,
body.woocommerce-account .woocommerce-account-title,
body.woocommerce-account .wd-page-title-default,
body.woocommerce-account .page-title-default {
    display: none !important;
}
```
On a theme upgrade re-verify the class name — Woodmart sometimes renames these between minor versions.

### `woo_ua_auction_watch` storage shape
**Not** a serialized array. UWA stores one `wp_postmeta` row per watcher (key = `woo_ua_auction_watch`, value = user ID). So you can `meta_query` directly with `'value' => $user_id, 'compare' => '='`. The first attempt to LIKE-match a serialized blob was wrong and is fixed in `class-cca-my-account-data.php`.

### `wc_price()` returns HTML
`wc_price( $amount )` wraps in `<span class="woocommerce-Price-amount"><bdi>…</bdi></span>`. If you pass that through `esc_html()`, the user sees the markup. Either:
- Use `wp_strip_all_tags( wc_price( $amount ) )` (what we do in `my-account-data`) — locale-aware text.
- Or echo without escaping if you trust the source.

### Cache-busting
`wp_enqueue_*` calls pass `CCA_VERSION` as the version. **Bump it on every CSS/JS change** or browsers/CDN will serve stale assets. The constant lives in the main plugin file.

### `error_log` noise
`Custom_Cigar_Auction::init()`, `check_dependencies()`, and `init_classes()` are sprinkled with `error_log('CCA: …')` debug lines. Before production hardening, strip or guard behind `WP_DEBUG`.

### Activation hook
`register_activation_hook( __FILE__, [ 'CCA_DB', 'maybe_create_table' ] );` is at the bottom of the main file. This runs once on plugin activation. Re-activation will re-run the table check (safe; `maybe_create_table` is idempotent via the table version option).

### `register_post_type` for `auction`
We don't register the `auction` product type — UWA does. We just consume it.

### Permission-manager pattern
Always wrap MD_Permission_Manager calls in `class_exists`. Don't hard-fail if it's missing (dev/staging may not have it):
```php
$can_sell = class_exists( 'MD_Permission_Manager' )
    ? MD_Permission_Manager::can_user( $uid, 'md_can_sell' )
    : true;
```

### Geo-filter priority
The geo-filter hooks into the UWA bid AJAX **at priority 1** so it runs before UWA's handler. Don't lower that priority — UWA would process the bid first.

### Two carousel/listing/grid paths
There are legacy CSS/JS files at `assets/{css,js}/auction-carousel.{css,js}` and "new" versions at `assets/{css,js}/auction-carousel/auction-carousel.{css,js}`. Same for `instock-cigars` and `live-auctions`. Before editing, grep the shortcode handler for `wp_enqueue_*` to see which one is actually used. The non-subfolder versions appear to be legacy.

---

## 13. Local development

Mostly trial-and-error: there's no test suite, no automated build, no CI.

**Setup**
1. WordPress install with: WooCommerce, Dokan, UWA Pro, WoodMart (theme), MD_Permission_Manager, YITH Wishlist.
2. Drop this plugin into `wp-content/plugins/custom-cigar-auction/` and activate.
3. The `wp_cca_cigar_specs` table is created automatically on `plugins_loaded`.
4. In WP-admin → WooCommerce → Cigar Data Migration, run the migration to populate brands and specs from `cigar-data/Cigar List-Medio Tempo.csv`.
5. Create a Dokan vendor user. Assign whatever MD_Permission_Manager capabilities they need (`md_can_sell`, `md_can_list_auctions`, etc.).
6. Visit `/dashboard/cca-cigar-auctions/?action=add` to test the auction form.

**Common gotchas**
- After editing `assets/`, bump `CCA_VERSION` in the main file.
- After changing query vars or endpoints, visit Settings → Permalinks (just resave) to flush rewrite rules. `class-cca-my-account` does this automatically once via a flag, but rewrite caching can still bite.
- HPOS: declared compatible. If you add raw `wpdb` order queries make sure they go through the WC abstraction so HPOS-on stores keep working.
- Object cache (Redis / Memcached) — `class-cca-db` uses `wp_cache_*` with group `cca_cigar_specs`. Flushing the plugin cache means flushing that group.

**Debugging**
- All major events log via `error_log()` with `CCA:` prefix. Watch `wp-content/debug.log` after enabling `WP_DEBUG_LOG`.
- Form errors are stored in transients `cca_form_errors_<uid>` and `cca_form_data_<uid>`; flush via `delete_transient` if a form is "remembering" bad state.

---

## 14. Where to look for X

| Need | Start here |
|---|---|
| New shortcode | `class-cca-shortcode-handler.php` — add to `register_shortcodes()` |
| New AJAX endpoint | `class-cca-shortcode-handler.php` for user-facing, `class-cca-ajax-handler.php` for cigar-data lookups |
| Change form field | `templates/custom-auction-form.php` (auction) / `accessories-form.php` / `buy-now-form.php` + `class-cca-form-processor.php` for processing |
| New My Account page | `templates/my-account/` + route in `class-cca-my-account::render_account_content()` |
| New cigar spec source data | `cigar-data/` CSV → `class-cca-migration` → `class-cca-db` |
| Add a permission gate | Wrap call site in `class_exists('MD_Permission_Manager')` + `::can_user(...)` |
| Geo-restrict a new flow | `class-cca-geo-filter` — add the hook + reuse `product_ships_to_user()` |
| Auction product API (UWA) | `ultimate-woocommerce-auction-pro/includes/class-uwa-product.php` — read-only |
| Bid queries | `wp_woo_ua_auction_log` table (`SELECT … WHERE userid = …`) |
| Dokan dashboard tweaks | `class-cca-dashboard.php` + `templates/dashboard/` |
| Theme overrides leaking in | scope your selector with `body.woocommerce-account` + `!important` |

---

## 15. Open questions / future work

- **Avatar upload** in My Account → Settings (see §11).
- **Listings + Wallet** stats and tables on the dashboard.
- **Live countdown** on time-remaining cells (currently server-rendered static text).
- **Filter/Sort functionality** on watchlist (UI exists, no behavior).
- **Strip `error_log` debug noise** from the main plugin file.
- **Reconcile legacy vs new CSS/JS pairs** for `auction-carousel`, `instock-cigars`, `live-auctions`.
- **Tests** — no test suite exists. Consider PHPUnit + WP_Mock for the data helpers (`class-cca-my-account-data`, `class-cca-db`) as the first targets.
- **Composer autoload** — currently all classes are `require_once`'d manually. Moving to PSR-4 + Composer would shrink the bootstrap.
- **i18n** — text domain exists, no `.po`/`.mo` files yet. Run WP-CLI's `wp i18n make-pot` to generate.

---

## 16. Quick contact map

- **UWA plugin questions** → vendor (their support; we shouldn't edit their files).
- **WoodMart questions** → theme support / theme docs.
- **Dokan dashboard quirks** → Dokan docs; we override via documented filters only.
- **MD_Permission_Manager** → custom plugin; whoever owns that codebase has its source.

---

*This handoff was written from the state of the repo at the time of writing. Class line counts and file sizes drift; cross-check before quoting them in a planning doc.*
