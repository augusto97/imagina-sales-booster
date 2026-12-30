# CLAUDE.md — WooCommerce Sales Booster Pro

## Project Overview

**Plugin Name:** WooCommerce Sales Booster Pro
**Slug:** `wc-sales-booster-pro`
**Text Domain:** `wsb-pro`
**Prefix:** `wsb_`
**Minimum PHP:** 7.4 (recommend 8.1+)
**Minimum WordPress:** 6.0
**Minimum WooCommerce:** 8.0 (HPOS compatible)
**License:** GPLv2+
**JavaScript:** Vanilla ES6+ and Alpine.js. ZERO jQuery dependency.
**CSS:** Custom properties (CSS variables), BEM naming, mobile-first.

This is a WooCommerce extension that adds 47 conversion-optimized modules (blocks) to product pages. Each module is controlled by a powerful conditional rule engine. The plugin has a custom React-based admin panel (NOT the default WordPress admin UI), ultra-lightweight frontend assets, and is designed for zero performance impact.

---

## Architecture Principles

### Performance Contract
- Maximum 50ms added to any page load
- Maximum 3 additional database queries per frontend page load
- NEVER write to the database during a visitor page load (read-only frontend)
- NEVER load CSS/JS for modules that are not active on the current page
- ZERO jQuery dependency — vanilla JS or Alpine.js only
- All calculated data must be cached (transients or object cache)
- Single consolidated AJAX endpoint for all dynamic data
- All frontend JS loaded with `defer` attribute
- All CSS critical path inlined, non-critical loaded async

### Database Rules
- Maximum 5 post meta keys per product (consolidate into JSON)
- Maximum ~50 rows in wp_options (only 2 autoloaded)
- Only 3 custom tables, all with auto-purge cron jobs
- NEVER use wp_options for transactional/visitor data
- All custom table queries must use indexed columns
- All queries must have LIMIT clauses
- Batch-load all module configs in 1 query, cache in PHP memory for the request

### Admin UI Rules
- Custom React-based admin interface, NOT default WordPress admin styles
- Modern, clean design similar to Shopify admin or WooCommerce Analytics
- Left sidebar navigation within the plugin
- All module configuration on dedicated pages with live preview
- Drag-and-drop for rule builder, FAQ ordering, guarantee items, etc.
- Toast notifications instead of WordPress admin notices
- Consistent color palette, typography, spacing system
- Responsive admin layout (works on tablets)
- Dark/light mode support via CSS variables

---

## Directory Structure

```
wc-sales-booster-pro/
├── wc-sales-booster-pro.php              # Main plugin file, bootstrap
├── uninstall.php                          # Clean uninstall (remove all data)
├── readme.txt                             # WordPress.org readme
├── CLAUDE.md                              # This file
│
├── includes/
│   ├── class-wsb-loader.php              # Plugin loader, hooks registration
│   ├── class-wsb-activator.php           # Activation: create tables, defaults
│   ├── class-wsb-deactivator.php         # Deactivation cleanup
│   │
│   ├── core/
│   │   ├── class-wsb-rule-engine.php     # Rule evaluation engine
│   │   ├── class-wsb-module-manager.php  # Module registry and lifecycle
│   │   ├── class-wsb-asset-manager.php   # Conditional CSS/JS loading
│   │   ├── class-wsb-cache-manager.php   # Transient/object cache wrapper
│   │   ├── class-wsb-ajax-handler.php    # Single consolidated AJAX endpoint
│   │   ├── class-wsb-cron-manager.php    # Background tasks scheduler
│   │   └── class-wsb-db.php             # Database helper (custom tables)
│   │
│   ├── modules/                          # Each module in its own directory
│   │   ├── countdown-timer/
│   │   │   ├── class-module.php          # Module logic (PHP)
│   │   │   ├── frontend.js              # Frontend JS (vanilla)
│   │   │   ├── frontend.css             # Frontend styles
│   │   │   ├── class-gutenberg-block.php # Gutenberg block registration
│   │   │   └── class-elementor-widget.php# Elementor widget
│   │   ├── stock-indicator/
│   │   ├── savings-calculator/
│   │   ├── recent-purchases/
│   │   ├── best-seller-badge/
│   │   ├── guarantee-box/
│   │   ├── trust-badges/
│   │   ├── sticky-add-to-cart/
│   │   ├── free-shipping-bar/
│   │   ├── usp-bar/
│   │   ├── delivery-estimator/
│   │   ├── installments-display/
│   │   ├── return-policy/
│   │   ├── visitors-counter/
│   │   ├── satisfaction-rate/
│   │   ├── policy-express/
│   │   ├── price-comparison/
│   │   ├── added-to-cart-popup/
│   │   ├── offer-bar/
│   │   ├── product-faq/
│   │   ├── payment-methods/
│   │   ├── shipping-options/
│   │   ├── chat-button/
│   │   ├── bought-together/
│   │   ├── flash-sale-scheduler/
│   │   ├── urgency-escalator/
│   │   ├── back-in-stock/
│   │   ├── quantity-discounts/
│   │   ├── aplus-content/
│   │   ├── comparison-table/
│   │   ├── product-video/
│   │   ├── size-guide/
│   │   ├── ai-review-summary/
│   │   ├── review-filters/
│   │   ├── clip-coupon/
│   │   ├── points-display/
│   │   ├── cart-reservation/
│   │   ├── geolocation/
│   │   ├── role-based-content/
│   │   ├── personalized-recommendations/
│   │   ├── sales-counter/
│   │   ├── verified-badge/
│   │   ├── shipping-origin/
│   │   └── multi-currency/
│   │
│   ├── admin/
│   │   ├── class-wsb-admin.php           # Admin pages registration
│   │   ├── class-wsb-rest-api.php        # REST API for React admin
│   │   └── views/                         # Fallback PHP views (if needed)
│   │
│   └── integrations/
│       ├── class-wsb-gutenberg.php       # Gutenberg blocks registry
│       ├── class-wsb-elementor.php       # Elementor widgets registry
│       └── class-wsb-shortcodes.php      # Shortcode registry
│
├── admin-ui/                              # React admin app (built separately)
│   ├── src/
│   │   ├── App.jsx
│   │   ├── index.js
│   │   ├── styles/
│   │   │   ├── variables.css             # Design tokens
│   │   │   ├── base.css                  # Reset and base styles
│   │   │   └── components.css            # Shared component styles
│   │   ├── components/
│   │   │   ├── Layout/
│   │   │   │   ├── Sidebar.jsx           # Left sidebar navigation
│   │   │   │   ├── TopBar.jsx            # Top bar with search, help
│   │   │   │   ├── PageHeader.jsx        # Page title + actions
│   │   │   │   └── ContentArea.jsx       # Main content wrapper
│   │   │   ├── RuleBuilder/
│   │   │   │   ├── RuleBuilder.jsx       # Main rule builder component
│   │   │   │   ├── ConditionGroup.jsx    # AND group of conditions
│   │   │   │   ├── ConditionRow.jsx      # Single condition row
│   │   │   │   ├── ExclusionList.jsx     # Exclusion rules
│   │   │   │   └── SchedulePicker.jsx    # Date/time scheduling
│   │   │   ├── ModuleCard.jsx            # Module toggle card for dashboard
│   │   │   ├── ModuleConfig.jsx          # Module configuration form
│   │   │   ├── DesignEditor.jsx          # Visual design customizer
│   │   │   ├── ProductSearch.jsx         # WooCommerce product search
│   │   │   ├── CategoryPicker.jsx        # Category tree picker
│   │   │   ├── ColorPicker.jsx           # Color picker component
│   │   │   ├── IconPicker.jsx            # Icon library picker
│   │   │   ├── Toggle.jsx               # On/off toggle switch
│   │   │   ├── Toast.jsx                # Toast notification
│   │   │   ├── Modal.jsx                # Modal dialog
│   │   │   ├── DataTable.jsx            # Data table with sorting
│   │   │   ├── Tabs.jsx                 # Tab navigation
│   │   │   ├── Badge.jsx                # Status badge
│   │   │   └── EmptyState.jsx           # Empty state illustration
│   │   ├── pages/
│   │   │   ├── Dashboard.jsx             # Main dashboard with all modules
│   │   │   ├── ModulePage.jsx            # Individual module config page
│   │   │   ├── RulesPage.jsx             # Global rules management
│   │   │   ├── SizeGuidesPage.jsx        # Size guides manager
│   │   │   ├── FAQManagerPage.jsx        # FAQ sets manager
│   │   │   ├── APlusPage.jsx             # A+ content templates manager
│   │   │   ├── AnalyticsPage.jsx         # Analytics dashboard
│   │   │   ├── SettingsPage.jsx          # Global settings
│   │   │   └── HealthPage.jsx            # Performance health monitor
│   │   ├── hooks/
│   │   │   ├── useApi.js                 # REST API wrapper hook
│   │   │   ├── useModules.js             # Modules state hook
│   │   │   └── useToast.js               # Toast notification hook
│   │   └── utils/
│   │       ├── api.js                    # Fetch wrapper for WP REST API
│   │       └── constants.js              # Module IDs, condition types
│   ├── package.json
│   ├── vite.config.js                    # Build with Vite
│   └── build/                            # Compiled React app output
│       ├── admin.js
│       └── admin.css
│
├── assets/
│   ├── frontend/
│   │   ├── css/                          # Compiled per-module CSS
│   │   └── js/                           # Compiled per-module JS
│   ├── icons/                            # SVG icon library
│   ├── badges/                           # Badge/trust seal images
│   └── images/                           # Plugin images
│
└── languages/
    ├── wsb-pro.pot                        # Translation template
    └── wsb-pro-es_ES.po                  # Spanish translation
```

---

## Database Schema

### Custom Tables (created on activation)

```sql
-- Analytics: aggregated by day, NOT per-visitor
CREATE TABLE {prefix}wsb_analytics (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    module VARCHAR(50) NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    event_type ENUM('impression','click','conversion') NOT NULL,
    event_date DATE NOT NULL,
    count INT UNSIGNED DEFAULT 1,
    UNIQUE KEY uq_module_product_event_date (module, product_id, event_type, event_date),
    KEY idx_event_date (event_date),
    KEY idx_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Waitlist for back-in-stock notifications
CREATE TABLE {prefix}wsb_waitlist (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id BIGINT UNSIGNED NOT NULL,
    email VARCHAR(200) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    notified_at DATETIME DEFAULT NULL,
    status ENUM('waiting','notified','purchased') DEFAULT 'waiting',
    UNIQUE KEY uq_product_email (product_id, email),
    KEY idx_product_status (product_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Coupon clip tracking
CREATE TABLE {prefix}wsb_coupon_clips (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    coupon_id BIGINT UNSIGNED NOT NULL,
    session_id VARCHAR(100) NOT NULL,
    user_id BIGINT UNSIGNED DEFAULT 0,
    clipped_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    used TINYINT(1) DEFAULT 0,
    KEY idx_session (session_id),
    KEY idx_coupon (coupon_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### Post Meta Keys (maximum 5 per product)

| Meta Key | Content | Used By |
|---|---|---|
| `_wsb_overrides` | JSON object with per-product module overrides | All modules |
| `_wsb_hotspots` | JSON array of image hotspot definitions | I3 Hotspots |
| `_wsb_video` | JSON with video URL, type, options | I4 Video |
| `_wsb_size_guide_id` | Integer ID referencing wsb_size_guide CPT | J2 Size Guide |
| `_wsb_aplus_id` | Integer ID referencing wsb_aplus CPT | I1 A+ Content |

### Custom Post Types

| Post Type | Slug | Purpose |
|---|---|---|
| Size Guide | `wsb_size_guide` | Stores size/measurement tables and images |
| FAQ Set | `wsb_faq_set` | Stores grouped FAQ questions and answers |
| A+ Template | `wsb_aplus_template` | Stores A+ content section layouts |
| Flash Sale | `wsb_flash_sale` | Stores flash sale campaign configurations |

### wp_options Keys

| Option Name | Autoload | Content |
|---|---|---|
| `wsb_version` | yes | Plugin version string |
| `wsb_global_settings` | yes | Global settings JSON |
| `wsb_module_{module_id}` | no | Per-module config JSON (47 keys) |

---

## Rule Engine Specification

### Condition Types Registry

Each condition type has: `id`, `label`, `category`, `operators[]`, `valueType`, `valueOptions` (if select), and an `evaluate(product, user, cart, context)` method.

#### Product Conditions

```
product_specific      → operators: [is, is_not] → value: product IDs (multi-select search)
category              → operators: [is, is_not, contains] → value: category IDs (tree picker)
tag                   → operators: [is, is_not, contains] → value: tag IDs (multi-select)
product_type          → operators: [is, is_not] → value: [simple, variable, grouped, external, subscription]
brand                 → operators: [is, is_not] → value: brand term IDs (taxonomy or attribute)
attribute_exists      → operators: [has, has_not] → value: attribute slug (e.g., 'pa_size')
attribute_value       → operators: [is, is_not, contains] → value: attribute slug + term
shipping_class        → operators: [is, is_not] → value: shipping class IDs
stock_status          → operators: [is] → value: [instock, outofstock, onbackorder]
stock_quantity        → operators: [gt, lt, between, eq] → value: number(s)
price                 → operators: [gt, lt, between, eq] → value: number(s)
on_sale               → operators: [is] → value: [true, false]
total_sales           → operators: [gt, lt] → value: number
review_average        → operators: [gt, lt, between] → value: number (1-5)
review_count          → operators: [gt, lt] → value: number
is_featured           → operators: [is] → value: [true, false]
sku                   → operators: [is, contains, starts_with] → value: text
weight                → operators: [gt, lt] → value: number
is_virtual            → operators: [is] → value: [true, false]
is_downloadable       → operators: [is] → value: [true, false]
custom_field          → operators: [exists, not_exists, value_is] → value: key + optional value
```

#### User Conditions

```
user_logged_in        → operators: [is] → value: [true, false]
user_role             → operators: [is, is_not] → value: WP roles (multi-select)
is_returning_customer → operators: [is] → value: [true, false]
has_purchased_product → operators: [is] → value: [true, false] (current product)
total_spent           → operators: [gt, lt] → value: number
order_count           → operators: [gt, lt] → value: number
visitor_country       → operators: [is, is_not] → value: country codes (multi-select)
visitor_state         → operators: [is, is_not] → value: text
visitor_city          → operators: [is, is_not] → value: text
browser_language      → operators: [is, is_not] → value: language codes
device_type           → operators: [is] → value: [desktop, tablet, mobile]
```

#### Time Conditions

```
date_range            → operators: [between] → value: start_date, end_date
day_of_week           → operators: [is, is_not] → value: [mon,tue,wed,thu,fri,sat,sun] (multi)
time_of_day           → operators: [between] → value: start_time, end_time
```

#### Cart Conditions

```
cart_total             → operators: [gt, lt, between] → value: number(s)
cart_item_count        → operators: [gt, lt] → value: number
cart_has_product       → operators: [is] → value: product IDs
cart_has_category      → operators: [is] → value: category IDs
cart_has_coupon        → operators: [has, has_not] → value: coupon code (optional)
```

#### Page Conditions

```
page_type              → operators: [is] → value: [product, archive, cart, checkout, category]
url_contains           → operators: [contains, not_contains] → value: text
referrer               → operators: [contains] → value: text
utm_parameter          → operators: [is, contains] → value: param_name + value
```

### Rule JSON Schema

```json
{
  "module": "countdown_timer",
  "status": "active",
  "logic": "show_when",
  "conditions": {
    "relation": "OR",
    "groups": [
      {
        "relation": "AND",
        "rules": [
          { "type": "on_sale", "operator": "is", "value": true },
          { "type": "category", "operator": "is", "value": [12, 45] }
        ]
      }
    ]
  },
  "exclusions": {
    "relation": "OR",
    "rules": [
      { "type": "product_specific", "operator": "is", "value": [501] }
    ]
  },
  "schedule": {
    "start": "2026-03-25T00:00:00",
    "end": "2026-04-15T23:59:59",
    "days": [1,2,3,4,5],
    "hours": { "from": "08:00", "to": "23:00" }
  },
  "priority": 10
}
```

### Inheritance System (4 levels, most specific wins)

```
Level 1 (highest priority): Product-specific override (_wsb_overrides post meta)
Level 2:                     Brand/Attribute-based rules
Level 3:                     Category/Tag-based rules  
Level 4 (lowest priority):   Global module configuration
```

Evaluation: Check Level 1 first. If product has override for this module, use it. Otherwise check Level 2, then 3, then 4. Always use the most specific match.

---

## Complete Module Catalog (47 Modules)

### Module A: Urgency & Scarcity (5)

**A1 — countdown_timer** Countdown Timer
Shows countdown to sale end. Types: one-time (fixed date, syncs with WooCommerce sale schedule), evergreen (per-visitor, tracked via cookie/IP), recurring (auto-restart by pattern). Actions on expiry: hide, show message, redirect, change stock status, deactivate coupon. Designs: flip clock, progress bar, minimal text, circular. Merge tags: {days}, {hours}, {minutes}, {seconds}. Position: below price or above add-to-cart button. Hook: `woocommerce_single_product_summary` priority 25.

**A2 — stock_indicator** Smart Stock Indicator
Visual progress bar showing remaining stock when below threshold. Admin configures: activation threshold (e.g., show when <15 units), message template with {stock} merge tag, color levels (green >10, yellow 5-10, red <5), option to show sold count ("87% sold — 4 left"). For variable products: dynamically updates stock of selected variation via JS. Auto-hides when stock is above threshold. Position: below quantity selector. Hook: `woocommerce_before_add_to_cart_button` priority 15.

**A3 — offer_bar** Sticky Offer Bar (Top/Bottom)
Fixed bar at top or bottom of viewport promoting an offer. Content: text + merge tags + inline countdown. CTA button with custom URL. Animations: slide-in, shake, pulse. Dismissible with X (cookie to not show again for N hours). Position: fixed viewport. Hook: `wp_footer`.

**A4 — flash_sale_scheduler** Flash Sale Scheduler
Backend module: schedules automatic sale price changes with start/end times. Auto-creates countdown timer (A1). Supports recurring campaigns (e.g., every Friday 6pm-midnight). Restores original price when campaign ends. Position: no frontend position (backend only, activates other modules).

**A5 — urgency_escalator** Dynamic "Last Hours" Urgency
Message that automatically intensifies based on remaining time. Configurable thresholds: >3 days (normal), 1-3 days (orange), last day (red), last hours (red + animation), last minutes (red + pulse). Each level has custom text, color, icon. Position: near price or below countdown. Hook: `woocommerce_single_product_summary` priority 26.

### Module B: Social Proof (6)

**B1 — recent_purchases** Recent Purchase Activity
Popup notifications or inline block showing real recent purchases. Format: "{name} from {city} bought {product} {time_ago}". Privacy: anonymize option ("Someone from Madrid..."). Data source: real WooCommerce orders (completed/processing status). Admin configures: time window (24h/7d/30d), rotation frequency, max per session, product filter (current product, same category, all store), design, optional sound. Position: floating popup (fixed bottom-left/right) or inline below button.

**B2 — visitors_counter** Real-Time Visitors Count
Shows "🔥 47 people viewing this product now". Data: active sessions on current product page (transient-based, updated via AJAX polling every 60s). Admin configures: update interval, display format (exact, rounded, range), minimum threshold to show, time window (last 5min/15min/1h). Position: below title or below button. Hook: `woocommerce_single_product_summary` priority 8.

**B3 — sales_counter** Total Sales Counter
Shows "✅ 1,247 people already bought this". Data: WooCommerce `total_sales` field. Admin configures: format (exact, rounded "1.2K"), base number offset (for new stores), text, icon. Position: below title or near reviews. Hook: `woocommerce_single_product_summary` priority 7.

**B4 — best_seller_badge** Dynamic Best Seller Badge
Auto-badge on top N products by sales in configurable period (week/month/quarter/year). Admin configures: top N count, calculation period, badge text, design (ribbon/circle/pill/banner), position on image (corners), colors, manual override option. Shows on: single product image, catalog/shop image, search results. Hook: `woocommerce_before_shop_loop_item_title` and `woocommerce_product_thumbnails`.

**B5 — satisfaction_rate** Reformulated Reviews (Satisfaction Rate)
Transforms "4.5 stars (12 reviews)" into "95% buyer satisfaction". Admin configures: formula (% of 4+★ reviews, or average converted to %), message format, minimum reviews threshold to display, visual bar colors. Auto-hides with insufficient reviews. Position: near star rating. Hook: `woocommerce_single_product_summary` priority 11.

**B6 — bought_together** Frequently Bought Together
Shows products co-purchased with current product (real order data). Amazon-style horizontal layout with checkboxes: [✓ Current] + [✓ Product B] + [☐ Product C] = Total with "Add selected to cart" button. Optional bundle discount. Admin configures: number of suggestions (2-4), analysis period, discount %, manual product override as fallback, layout. Position: below short description or after tabs. Hook: `woocommerce_after_single_product_summary` priority 15.

### Module C: Trust & Objection Reduction (5)

**C1 — guarantee_box** Guarantee Box
Visual block with icons + text communicating store guarantees. Each item: icon (50+ icon library or custom upload), title, optional expandable description, optional link. Layouts: horizontal row, vertical list, 2x2 grid, 3x1 grid. Admin configures: items (drag-and-drop reorder), layout, colors, icon size. Position: below add-to-cart or as separate section. Hook: `woocommerce_after_add_to_cart_form` priority 20.

**C2 — trust_badges** Payment Trust Badges
Logos of accepted payment methods + security seals. Auto-detects active WooCommerce payment gateways. Library: 100+ pre-designed badges (Visa, MC, AMEX, PayPal, Apple Pay, Google Pay, MercadoPago, SSL, etc.) + custom upload. Admin configures: badge selection, order, size, alignment. Position: below add-to-cart. Hook: `woocommerce_after_add_to_cart_form` priority 25.

**C3 — policy_express** Policy Express Icons
Compact icon strip summarizing key policies: 🚚 Free shipping | 🔄 30-day returns | 🏆 1-year warranty | 📞 24/7 support. Each icon has: icon, short text, expandable tooltip on hover/tap, optional link. Admin configures: items, layout, colors. Position: above or below image gallery, or below button. Hook: `woocommerce_before_single_product_summary` priority 30 or `woocommerce_after_add_to_cart_form` priority 30.

**C4 — product_faq** Product FAQ Accordion
FAQ section with 3-level merge: Product-specific FAQ + Category FAQ + Global FAQ (no duplicates). Generates FAQPage schema markup for SEO. Admin creates FAQ sets assigned to products/categories/global. Drag-and-drop ordering. Configurable: max visible (show N, "View more"), accordion style, colors, +/- icons. Position: as additional tab in product tabs or standalone section. Hook: `woocommerce_product_tabs` filter or `woocommerce_after_single_product_summary` priority 25.

**C5 — verified_badge** Verified / Official Store Badge
Prominent badge: "Verified Seller", "Official Store", "Original Product", "Authorized Importer". Admin configures: badge text, icon/image, position (on image or next to title), tooltip, optional link. Position: on product image or next to title. Hook: `woocommerce_single_product_summary` priority 4.

### Module D: Value & Savings (4)

**D1 — savings_calculator** Savings Calculator
Shows savings in absolute amount AND percentage when product is on sale. For variable products: shows range ("Save between $10 and $45"). Merge tags: {savings_amount}, {savings_percent}, {regular_price}, {sale_price}. Admin configures: message format, show amount/percentage/both, colors, icon. Position: below price. Hook: `woocommerce_single_product_summary` priority 15.

**D2 — free_shipping_bar** Free Shipping Progress Bar
Visual bar: "Only $15 left for FREE shipping!" Updates dynamically via AJAX on cart changes. Celebration animation when threshold reached. Admin configures: threshold (or auto-detect from WooCommerce free shipping method), colors, messages before/after threshold, icon. Position: below add-to-cart or above button. Hook: `woocommerce_after_add_to_cart_form` priority 10.

**D3 — quantity_discounts** Quantity Discount Table
Table showing price tiers by quantity: Qty | Unit Price | Discount | Total Savings. Current quantity highlighted. Admin configures: price levels, table format, colors, motivational message. Compatible with popular dynamic pricing plugins. Position: below quantity selector. Hook: `woocommerce_before_add_to_cart_button` priority 20.

**D4 — price_comparison** Before/After Price Comparator
Enhanced price display: strikethrough with arrow, price per unit (e.g., "$2.50/100g"), lowest price in last 30 days (EU Omnibus Directive requirement), installment calculation link to H1. Admin configures: display format, show price history, history period, show per-unit, unit of measure. Position: replaces default WooCommerce price display. Hook: `woocommerce_single_product_summary` priority 10 (replaces default at priority 10).

### Module E: Engagement & Direct Conversion (5)

**E1 — sticky_add_to_cart** Sticky Add to Cart Bar
Fixed bar appearing on scroll past original button. Shows: thumbnail, name (truncated), price, quantity selector, simplified variation selector, "Add to Cart" button. Smooth slide animation. Compact mobile version. Admin configures: position (top/bottom), elements to show (toggles), colors, button text, device visibility (desktop/tablet/mobile toggles). Position: fixed viewport. Hook: `wp_footer`.

**E2 — added_to_cart_popup** Added to Cart Popup
Modal after adding to cart: product image + name + price + cart subtotal + "Continue Shopping" / "Checkout" buttons + optional cross-sell (1-3 products). Styles: centered modal, right slide-in, top notification. Auto-close timer. Admin configures: style, cross-sell products (auto or manual), timer, colors, button texts. Position: modal overlay. Triggered via JS on `added_to_cart` event.

**E3 — back_in_stock** "Notify Me" Back in Stock
Email form for out-of-stock products. Replaces/complements add-to-cart when stock=0. Auto-email when stock returns. Admin dashboard: subscribers per product, notified vs purchased stats. Admin configures: button text, form design, email template. Position: replaces add-to-cart. Hook: `woocommerce_single_product_summary` priority 30 (conditional on stock=0).

**E4 — usp_bar** Product Benefits Bar (USP Bar)
Horizontal strip of 3-4 key benefits with icons. Example: 🚚 24h Shipping | 🔄 Free Returns | ⭐ 4.8/5 Stars | 🔒 Secure Payment. Uses dynamic merge tags: {rating}, {stock}, {sold_count}. Admin configures: items (icon + text with merge tags), layout, colors, separator style. Position: above short description or below gallery. Hook: `woocommerce_before_single_product_summary` priority 25 or `woocommerce_single_product_summary` priority 6.

**E5 — cart_reservation** Cart Reservation Timer
After adding to cart: "This item is reserved for 15:00 minutes". Countdown visible on product page and cart page. On expiry: optionally remove from cart (real stock release) or just hide timer (visual only). Admin configures: reservation duration, expiry action, message, colors, position. Position: below add-to-cart (appears after adding). Hook: `woocommerce_after_add_to_cart_form` priority 5.

### Module F: Personalization & Dynamic Content (3)

**F1 — geolocation** Visitor Geolocation
Detects visitor location (IP → country/state/city). Feeds data to all other modules via the Rule Engine (enables country-based rules). Shows personalized messages: "Shipping to Venezuela available 🇻🇪". Data sources: WooCommerce GeoIP (MaxMind), external API, or manual. Caches result in cookie (24h). Position: no own position; provides data to Rule Engine and other modules.

**F2 — role_based_content** Role-Based Conditional Content
Shows different content blocks per user role. Admin creates content blocks with visual editor, assigns to specific roles. Examples: guest → "Register for 10% off", customer → "Welcome back", wholesale → "Wholesale price: $X". Position: configurable (any WooCommerce hook position).

**F3 — personalized_recommendations** "For You" Recommendations
Product recommendations based on browsing history (categories and products viewed in session/cookies). Admin configures: product count (2-6), section title, source (browsing history, same category, similar tags), fallback (popular or recent products). Position: below product tabs. Hook: `woocommerce_after_single_product_summary` priority 30.

### Module G: Shipping & Delivery (3)

**G1 — delivery_estimator** Delivery Date Estimator
Shows "Receive it on Tuesday, March 28" on product page. Calculates: visitor location (F1) + shipping zone + fastest method + cutoff time. Dynamic message: "Order within 2h 34m to receive it tomorrow". Admin configures: daily cutoff time, shipping times per zone, non-business days, exclude weekends, date format, fallback message. Position: below add-to-cart. Hook: `woocommerce_after_add_to_cart_form` priority 15.

**G2 — shipping_options** Shipping Options Selector
Mini-table showing 2-3 shipping options with name, price, estimated date. Free option highlighted in green. Admin configures: which methods to show, format, colors. Position: below G1 or expandable. Hook: `woocommerce_after_add_to_cart_form` priority 16.

**G3 — shipping_origin** Local/International Shipping Badge
Auto-badge: "Ships from local warehouse 🇻🇪" or "International shipping ✈️". Based on shipping class, zones, or custom field. Admin configures: warehouses + countries, assignment by product/category, message per type, tariff info. Position: near G1/G2. Hook: `woocommerce_after_add_to_cart_form` priority 17.

### Module H: Payments & Financing (3)

**H1 — installments_display** Installments / BNPL Display
Shows "4 interest-free payments of $24.99" below price. Auto-calculates from product price. Integrations: MercadoPago, PayPal Pay in 4, Klarna, Afterpay. Shows gateway logo. Admin configures: gateway, installment count, message template with merge tags ({installment_price}, {installments_count}), logo, minimum price threshold. Position: below price. Hook: `woocommerce_single_product_summary` priority 12.

**H2 — payment_methods** Visual Payment Methods
Strip of logos for active payment gateways. Auto-detects active WooCommerce gateways. Admin can override (add/remove logos, reorder). Position: below add-to-cart. Hook: `woocommerce_after_add_to_cart_form` priority 26.

**H3 — multi_currency** Multi-Currency Price Display
Shows price in visitor's currency alongside store currency: "$89.99 USD (≈ Bs. 3,560.00)". Integrates with multi-currency plugins (WOOCS, Aelia, etc.) or manual exchange rate. Admin configures: currencies, source, format, update frequency. Position: below main price. Hook: `woocommerce_single_product_summary` priority 13.

### Module I: A+ Rich Content (4)

**I1 — aplus_content** A+ Content Sections (Landing Page in Product)
Visual section builder (like Amazon A+ Content) displayed below standard description. Pre-designed templates: Hero + text, Image left + text right, 3-column icon grid, full-width banner + CTA, visual spec table, brand story section. Each template has multiple sections (CPT `wsb_aplus_template`). Assigned per product, category, or brand (with inheritance). Admin uses a visual builder with drag-and-drop sections. Position: below long description or as additional tab. Hook: `woocommerce_after_single_product_summary` priority 20.

**I2 — comparison_table** Product Comparison Table
Amazon-style table comparing 3-5 products. Columns: image, name, selected attributes (WooCommerce product attributes), price, rating, add-to-cart button. Current product column highlighted. Admin configures: products (manual or auto by category), attributes as rows, design. Generates Product schema. Position: within A+ content or standalone. Hook: `woocommerce_after_single_product_summary` priority 22.

**I3 — product_hotspots** Interactive Image Hotspots
Clickable points on product image revealing info on hover/tap. Each hotspot: position (X,Y %), title, description, icon, optional link. Admin visual editor: drag-and-drop positioning on product image. Frontend: animated pulse dots, tooltip on hover/tap. Position: on product image. Hook: custom JS overlay on `.woocommerce-product-gallery`.

**I4 — product_video** Inline Product Video
Embeds video in product page. Sources: YouTube, Vimeo, self-hosted MP4, WP media library. Options: autoplay (muted), loop, custom thumbnail, controls. Position: in image gallery (as additional slide), below description, as tab, or within A+ content. Admin assigns per product. Hook: `woocommerce_product_thumbnails` or configurable.

### Module J: Reviews & Advanced Social Proof (3)

**J1 — ai_review_summary** AI Review Summary
Auto-generated summary of product reviews highlighting pros, cons, general opinion. Sources: AI API (Anthropic Claude integration), manual admin text, or keyword extraction from reviews (no AI). Display: highlighted box with summary paragraph + pros list (✅) + cons list (⚠️). Admin configures: mode (AI/manual/keyword), update frequency, minimum review count, editable text, design. Position: above individual reviews. Hook: `woocommerce_after_single_product_summary` or custom position before reviews.

**J2 — size_guide** Size Guide & Measurements
"📏 Size Guide" link next to variation selector opening measurement table. Multi-level guides with full inheritance: Global → Category → Brand → Product. Each guide: name, measurement table (configurable columns), units toggle (cm/inches), reference image (how to measure), fit notes ("This model runs large"), international conversion table (EU/US/UK). Optional size calculator: user inputs measurements → recommendation. Admin creates guides via dedicated manager, assigns via rules. Frontend: modal popup, expandable section, or additional tab. Position: next to variation/size selector. Hook: custom JS near `.variations_form` or `woocommerce_before_add_to_cart_form`.

**J3 — review_filters** Review Filters by Characteristics
Filter bar above reviews: star distribution visual bar (like Amazon), clickable star filters, "Verified purchase" filter, variation filter ("Reviews for Size M"), topic tags (auto or admin-defined: "Quality", "Shipping", "Size"), text search within reviews. Compatible with: WooCommerce native reviews, YITH Advanced Reviews, Judge.me. Position: above reviews list.

### Module K: Gamification & Engagement (2)

**K1 — clip_coupon** Clip Coupon on Product Page (Amazon-style)
Checkbox coupon block below price. Uses native WooCommerce coupons with new option "Show as Clip Coupon". Frontend: green box "☐ Coupon available: Save $5.00" → click → "✅ Coupon applied!". Applied via AJAX (no reload). Shows unmet requirements: "Add $15 more to activate". Shows exhausted state: "Coupon exhausted" (disabled). Optional badge on catalog images: "Coupon available". Admin configures via WooCommerce coupon edit screen + Rule Engine. Dashboard: clipped vs used vs conversion rate. Position: below price. Hook: `woocommerce_single_product_summary` priority 14.

**K2 — points_display** Loyalty Points Display
Shows points earned with purchase: "Earn 250 points ($2.50 value)". If user has points: "You have 1,200 points. Redeem up to $12.00". Optional progress bar to next reward level. Integrates with: WooCommerce Points & Rewards, YITH Points, WooRewards, myCred. Admin configures: plugin integration, message format, show money equivalent, progress bar, colors. Position: below price or below add-to-cart. Hook: `woocommerce_single_product_summary` priority 16.

### Module L: Friction Reduction (2)

**L1 — return_policy** Express Return Policy
Prominent visual block: "🔄 Free returns within 30 days — no questions asked. [Details]". Multi-level: Global → Category → Product override (e.g., electronics=15 days, clothing=45 days, clearance=final sale). Admin configures: main text, expandable detail, icon, color, link to full policy page, assignment. Position: below add-to-cart with C1 and C2. Hook: `woocommerce_after_add_to_cart_form` priority 22.

**L2 — chat_button** Chat / Ask Seller Button
Contact button with pre-filled message. Destinations: WhatsApp (API link), inline form, live chat widget (Tidio/Crisp/LiveChat/Tawk.to), mailto, contact page. Pre-filled: "Hi, I have a question about {product_name} ({product_url})". Response time indicator. Availability schedule. Admin configures: channel, WhatsApp number, button text, message template, availability hours, icon. Position: below guarantees or floating button. Hook: `woocommerce_after_add_to_cart_form` priority 35.

---

## Admin UI Design Specification

### Design System

**Color Palette:**
```css
:root {
  /* Primary - Used for active states, CTAs, selected items */
  --wsb-primary-50: #EEF2FF;
  --wsb-primary-100: #E0E7FF;
  --wsb-primary-500: #6366F1;  /* Main brand color (indigo) */
  --wsb-primary-600: #4F46E5;
  --wsb-primary-700: #4338CA;

  /* Neutral - Backgrounds, borders, text */
  --wsb-gray-50: #F9FAFB;
  --wsb-gray-100: #F3F4F6;
  --wsb-gray-200: #E5E7EB;
  --wsb-gray-300: #D1D5DB;
  --wsb-gray-500: #6B7280;
  --wsb-gray-700: #374151;
  --wsb-gray-900: #111827;

  /* Semantic */
  --wsb-success: #10B981;
  --wsb-warning: #F59E0B;
  --wsb-danger: #EF4444;
  --wsb-info: #3B82F6;

  /* Surfaces */
  --wsb-bg-page: #F9FAFB;        /* Page background */
  --wsb-bg-card: #FFFFFF;         /* Card/panel background */
  --wsb-bg-sidebar: #1F2937;     /* Dark sidebar */
  --wsb-text-sidebar: #E5E7EB;   /* Sidebar text */

  /* Spacing scale */
  --wsb-space-1: 4px;
  --wsb-space-2: 8px;
  --wsb-space-3: 12px;
  --wsb-space-4: 16px;
  --wsb-space-5: 20px;
  --wsb-space-6: 24px;
  --wsb-space-8: 32px;

  /* Border radius */
  --wsb-radius-sm: 6px;
  --wsb-radius-md: 8px;
  --wsb-radius-lg: 12px;
  --wsb-radius-xl: 16px;

  /* Shadows */
  --wsb-shadow-sm: 0 1px 2px rgba(0,0,0,0.05);
  --wsb-shadow-md: 0 4px 6px -1px rgba(0,0,0,0.1);
  --wsb-shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.1);

  /* Typography */
  --wsb-font: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  --wsb-text-xs: 12px;
  --wsb-text-sm: 13px;
  --wsb-text-base: 14px;
  --wsb-text-lg: 16px;
  --wsb-text-xl: 18px;
  --wsb-text-2xl: 24px;
}
```

### Layout Structure

```
┌──────────────────────────────────────────────────────────────────┐
│ WordPress Admin Bar (hidden when WSB admin is active)            │
├────────────┬─────────────────────────────────────────────────────┤
│            │  TOP BAR                                            │
│            │  ┌──────────────────────────────────────────────┐   │
│  SIDEBAR   │  │ 🔍 Search modules...    [?Help] [⚙Settings] │   │
│  (dark)    │  └──────────────────────────────────────────────┘   │
│            │                                                     │
│  Logo      │  PAGE HEADER                                        │
│            │  ┌──────────────────────────────────────────────┐   │
│  Dashboard │  │ Module Name              [Save] [Preview]    │   │
│  ──────    │  │ Short description of the module              │   │
│  Urgency   │  └──────────────────────────────────────────────┘   │
│   ├ Timer  │                                                     │
│   ├ Stock  │  CONTENT AREA (scrollable)                          │
│   └ Bar    │  ┌──────────────────────────────────────────────┐   │
│  Social    │  │                                              │   │
│   ├ Recent │  │  Tab: General | Tab: Design | Tab: Rules     │   │
│   ├ Visits │  │  ──────────────────────────────────────────  │   │
│   └ Sales  │  │                                              │   │
│  Trust     │  │  [Module configuration content]              │   │
│  Value     │  │                                              │   │
│  Engage    │  │                                              │   │
│  Personal  │  │                                              │   │
│  Shipping  │  │                                              │   │
│  Payments  │  │                                              │   │
│  Content   │  │                                              │   │
│  Reviews   │  │                                              │   │
│  Gamific.  │  │                                              │   │
│  Friction  │  └──────────────────────────────────────────────┘   │
│  ──────    │                                                     │
│  Analytics │                                                     │
│  Settings  │                                                     │
│  Health    │                                                     │
├────────────┴─────────────────────────────────────────────────────┤
│ Toast notifications appear bottom-right                          │
└──────────────────────────────────────────────────────────────────┘
```

### Key Admin Pages

**Dashboard:** Grid of all 47 modules as cards. Each card shows: icon, name, short description, ON/OFF toggle, status badge (active/inactive/scheduled), quick stats (impressions today). Cards grouped by category with collapsible sections. Search/filter bar at top.

**Module Config Page:** 3-tab layout (General, Design, Rules). General tab: module-specific settings with live preview panel on the right side. Design tab: color pickers, typography, spacing, layout options with instant visual preview. Rules tab: full Rule Builder component with condition groups, exclusions, and scheduling.

**Size Guides Manager:** List view of all guides with: name, assigned to (categories/brands/products), last modified. Create/edit form: table editor (add/remove columns and rows), image upload area, notes textarea, conversion table, assignment rules.

**FAQ Manager:** List of FAQ sets. Create/edit: drag-and-drop question/answer pairs, assignment to products/categories/global, preview.

**Analytics:** Date range picker, module-by-module metrics cards (impressions, clicks, conversions, conversion rate), charts (line chart for trend, bar chart for comparison), export CSV button.

**Health Monitor:** System status dashboard showing: rule evaluation time, queries per page load, table sizes, transient count, object cache status, asset sizes, AJAX request count, warnings/recommendations.

### Admin UI Technical Implementation

The admin panel is a **React SPA** (Single Page Application) that:
- Renders inside a single WordPress admin page (`admin.php?page=wsb-pro`)
- Communicates with WordPress via WP REST API (`/wp-json/wsb/v1/`)
- Built with **Vite** for fast development and optimized production builds
- Uses **React Router** for client-side navigation within the admin
- Does NOT use any WordPress admin CSS (completely custom styled)
- The WordPress admin bar and sidebar are hidden when WSB admin is active (full-screen takeover)
- All data operations go through REST API endpoints (GET, POST, PUT, DELETE)
- Uses WordPress nonce for authentication via `wp_rest` nonce
- Optimistic updates with error rollback for fast-feeling UI

### REST API Endpoints

```
GET    /wp-json/wsb/v1/modules                  → List all modules with status
PUT    /wp-json/wsb/v1/modules/{id}              → Update module config
GET    /wp-json/wsb/v1/modules/{id}/rules        → Get rules for module
PUT    /wp-json/wsb/v1/modules/{id}/rules        → Save rules for module
GET    /wp-json/wsb/v1/size-guides               → List size guides
POST   /wp-json/wsb/v1/size-guides               → Create size guide
PUT    /wp-json/wsb/v1/size-guides/{id}          → Update size guide
DELETE /wp-json/wsb/v1/size-guides/{id}          → Delete size guide
GET    /wp-json/wsb/v1/faq-sets                  → List FAQ sets
POST   /wp-json/wsb/v1/faq-sets                  → Create FAQ set
PUT    /wp-json/wsb/v1/faq-sets/{id}             → Update FAQ set
DELETE /wp-json/wsb/v1/faq-sets/{id}             → Delete FAQ set
GET    /wp-json/wsb/v1/aplus-templates           → List A+ templates
POST   /wp-json/wsb/v1/aplus-templates           → Create template
PUT    /wp-json/wsb/v1/aplus-templates/{id}      → Update template
DELETE /wp-json/wsb/v1/aplus-templates/{id}      → Delete template
GET    /wp-json/wsb/v1/analytics                 → Get analytics data
GET    /wp-json/wsb/v1/analytics/export          → Export CSV
GET    /wp-json/wsb/v1/health                    → Get health status
GET    /wp-json/wsb/v1/settings                  → Get global settings
PUT    /wp-json/wsb/v1/settings                  → Save global settings
POST   /wp-json/wsb/v1/settings/import           → Import configuration JSON
GET    /wp-json/wsb/v1/settings/export           → Export configuration JSON
GET    /wp-json/wsb/v1/products/search?q=        → Search products (for rule builder)
GET    /wp-json/wsb/v1/categories                → Get category tree (for rule builder)
GET    /wp-json/wsb/v1/coupons                   → List coupons (for clip coupon)
```

---

## Frontend AJAX Endpoint

Single consolidated endpoint for all dynamic frontend data:

```
POST /wp-admin/admin-ajax.php
action: wsb_dynamic_data
nonce: {wsb_nonce}
data: {
  product_id: 123,
  modules: ["visitors_counter", "coupon_status", "shipping_bar_update"]
}

Response:
{
  success: true,
  data: {
    visitors_counter: { count: 47, html: "<span>...</span>" },
    coupon_status: { applied: true, savings: "$5.00" },
    shipping_bar_update: { remaining: 15.00, progress: 70 }
  }
}
```

---

## Cron Jobs

| Hook Name | Frequency | Task |
|---|---|---|
| `wsb_recalculate_best_sellers` | Every 6 hours | Recalculate top-selling products, store in transient |
| `wsb_recalculate_satisfaction` | Every 6 hours | Recalculate satisfaction rates, store in transients |
| `wsb_cleanup_analytics` | Weekly | DELETE from wsb_analytics WHERE event_date < 90 days ago |
| `wsb_cleanup_coupon_clips` | Daily | DELETE from wsb_coupon_clips WHERE clipped_at < 30 days ago |
| `wsb_cleanup_waitlist` | Monthly | DELETE from wsb_waitlist WHERE created_at < 6 months AND status != 'waiting' |
| `wsb_check_flash_sales` | Hourly | Check for expired flash sales, restore original prices |
| `wsb_send_stock_notifications` | On stock change | Email waitlist subscribers when product back in stock |

---

## Development Phases

### Phase 1 — MVP Core (build this first)

**Infrastructure:**
1. Main plugin file with activation/deactivation hooks
2. Database table creation on activation
3. Custom Post Type registration (size_guide, faq_set, aplus_template, flash_sale)
4. Rule Engine core (class-wsb-rule-engine.php) with all condition types
5. Module Manager (registry, lifecycle, evaluation)
6. Asset Manager (conditional CSS/JS loading)
7. Cache Manager (transient/object cache wrapper)
8. AJAX Handler (single consolidated endpoint)
9. Cron Manager (background tasks)
10. REST API for admin (all endpoints)
11. React admin app shell (layout, sidebar, router, dashboard)
12. React Rule Builder component
13. Gutenberg block registration system
14. Elementor widget registration system
15. Shortcode registration system

**13 Modules:**
A1 (Countdown Timer), A2 (Stock Indicator), D1 (Savings Calculator), B1 (Recent Purchases), B4 (Best Seller Badge), C1 (Guarantee Box), C2 (Trust Badges), E1 (Sticky Add to Cart), D2 (Free Shipping Bar), E4 (USP Bar), G1 (Delivery Estimator), H1 (Installments), L1 (Return Policy)

### Phase 2 — Social Expansion
B2 (Visitors Counter), B5 (Satisfaction Rate), C3 (Policy Express), D4 (Price Comparison), E2 (Added to Cart Popup), A3 (Offer Bar), C4 (Product FAQ), H2 (Payment Methods), G2 (Shipping Options), L2 (Chat Button)

### Phase 3 — Rich Content
B6 (Bought Together), A4 (Flash Sale Scheduler), A5 (Urgency Escalator), E3 (Back in Stock), D3 (Quantity Discounts), I1 (A+ Content), I2 (Comparison Table), I4 (Product Video), J2 (Size Guide)

### Phase 4 — Advanced & Premium
E5 (Cart Reservation), F1 (Geolocation), F2 (Role-Based Content), F3 (Recommendations), B3 (Sales Counter), C5 (Verified Badge), I3 (Hotspots), J1 (AI Review Summary), J3 (Review Filters), K1 (Clip Coupon), K2 (Points Display), G3 (Shipping Origin), H3 (Multi-Currency), Analytics dashboard, A/B Testing system

---

## Code Style & Conventions

### PHP
- PSR-4 autoloading with `WSB\` namespace
- All classes prefixed with `WSB_` for non-namespaced contexts
- WordPress coding standards (WPCS) compliance
- Strict type declarations where possible
- All user input sanitized, all output escaped
- All database queries prepared with `$wpdb->prepare()`
- Hooks follow pattern: `wsb/{module_id}/{action}` for filters, `wsb_{module_id}_{action}` for actions
- All translatable strings wrapped in `__()` or `esc_html__()` with `wsb-pro` text domain

### JavaScript (Frontend)
- ES6+ modules, bundled per module
- No jQuery — vanilla JS or Alpine.js
- All DOM manipulation via data attributes (`data-wsb-module`, `data-wsb-product`)
- Event delegation on document level
- `defer` attribute on all script tags
- `IntersectionObserver` for lazy initialization of below-fold modules

### JavaScript (Admin - React)
- Functional components with hooks
- React Router for navigation
- Custom hooks for API calls (useApi, useModules)
- Component composition over inheritance
- All API calls through centralized api.js utility

### CSS (Frontend)
- BEM naming: `.wsb-{module}__element--modifier`
- CSS custom properties for theming (inherit from theme where possible)
- Mobile-first responsive design
- Only `transform` and `opacity` for animations (GPU-accelerated)
- No `!important` unless overriding theme conflicts
- Each module's CSS is self-contained (no cross-module dependencies)

### CSS (Admin)
- Scoped to `.wsb-admin` wrapper (no leaking into WP admin)
- Uses design system CSS variables defined above
- Component-based styles co-located with React components

---

## Testing Checklist

Before shipping any module:
- [ ] Module renders correctly on product page with default WooCommerce theme (Storefront)
- [ ] Module renders correctly with 2-3 popular themes (Astra, OceanWP, Flatsome)
- [ ] Module works with Gutenberg block editor
- [ ] Module works with Elementor
- [ ] Module works as shortcode
- [ ] Rule Engine conditions correctly show/hide the module
- [ ] Inheritance system works (Global → Category → Brand → Product)
- [ ] No additional queries beyond budget (verify with Query Monitor)
- [ ] CSS/JS only loaded when module is active on the page
- [ ] Mobile responsive (test at 375px, 768px, 1024px, 1440px)
- [ ] Compatible with WP Rocket page cache
- [ ] No console errors
- [ ] Admin UI loads and saves configuration correctly
- [ ] Translation strings are all wrapped properly
- [ ] HPOS compatible (uses WooCommerce CRUD, not direct DB for orders)

---

## Important Notes

1. **Start with the infrastructure and Rule Engine before any individual module.** The Rule Engine and Module Manager are the foundation. Every module depends on them.

2. **Build the React admin shell early.** The dashboard with module cards and the Rule Builder component should be functional before building individual module config pages.

3. **Each module must be completely self-contained.** A module's PHP class, JS, CSS, Gutenberg block, and Elementor widget should all live in the module's directory. Disabling a module should have zero side effects on other modules.

4. **The frontend must work without JavaScript for static modules.** Countdown timer, stock bar, savings, badges, guarantees, FAQ, etc. should render in PHP. JavaScript should only enhance (animations, interactions, AJAX updates).

5. **Never store visitor/session data in the database.** Use cookies, transients with short TTL, or in-memory PHP variables. The database is for admin-created content and aggregated analytics only.

6. **The admin REST API must validate all inputs server-side.** Never trust data from the React app. Every endpoint must check nonce, capabilities (`manage_woocommerce`), and sanitize all inputs.

7. **All module positions (WooCommerce hooks) must be configurable by the admin.** Provide sensible defaults but allow the admin to change the hook and priority for any module from the admin UI.

---

## Implementation Notes (v5.2.0)

- **Trade name:** the visible name is "Imagina Sales Booster" by Imagina WP. The folder, prefixes, text domain and saved values keep the old names on purpose. Never name a style after another company (saved values such as `amazon` stay).

- **Look:** start every block from `WSB_UI` (icons, `brand()`, contrast, tokens in `ui.css`). Colours and corners default to the Store Style (Settings); in the schema use `BRAND`, `BRAND_TEXT`, `BRAND_RADIUS`. Never emoji, never coloured side borders.
- **Options of a variable product:** always `WSB_Picker` (buttons), never a `<select>`. `[data-wsb-quick]` opens the quick-choice window.
- **Schema types:** `icon` (with `iconsFor(...)`), `color` (default `transparent` adds "no colour"), `text` + `media: true` (media library).
- **CSS:** no `html:has()` / `body:has()`: every change restyles the whole page. Floating blocks are arranged by `dockFloats()` in `core.js`.

- **Registry:** 31 modules in `class-wsb-module-manager.php`. `CART_HOOK` modules render only on the cart/checkout (classic hooks, or around the blocks through `render_cart_surface()`); `INLINE_HOOK` modules place themselves (`register_hooks` / `register_frontend`) and have no shortcode, block or widget.
- **Only real data:** no option may show a figure the store did not produce. Texts that promise something for the store stay hidden until it fills them in: check it in PHP (`has_content()` and `render()`) and in `utils/needs.js`. Sample values live only in `class-wsb-preview.php`.
- **Settings changes:** renamed or removed settings go in `WSB_Activator::upgrade_config()`; stores that already had the module on must keep what they were showing.
- **Numbers and dates in the panel:** `utils/format.js`, never `toFixed()` or raw ISO dates.
- **Exceptions:** always read a module's settings with `config_for( $id, $product )`, never `get_config()`, when there is a product. `WSB_Overrides` resolves product > subcategory > category > global (`_wsb_overrides` meta, `wsb_module_category_overrides` option).
- **Prices:** Quantity Discounts change the cart price in `woocommerce_before_calculate_totals` (90) and skip `wsb_bundle` items, so discounts never stack.
- **Sales per module:** `conversion` revenue = sales influenced (counts in every module seen); `direct` revenue = added with the module's own button (`_wsb_source` item meta, one module per sale).
- **A/B tests:** the half is drawn in the browser (inline script, cookie `wsb_ab`), so full-page caches keep working.
- **New module checklist:** registry, `constants.js`, `moduleSchemas.js`, icon in `ModuleCard.jsx`, demo in `class-wsb-preview.php`, `es.json`, `.pot/.po/.mo`, `npm run build`.

---

## Release Workflow

**Every push to the working branch must also update the `release` branch.** This
is not optional and does not wait to be asked — the `release` branch is how the
plugin is actually distributed, so leaving it behind means the work is not
delivered.

### Branch roles

| Branch | Contents |
|---|---|
| `claude/…` (working branch) | Source only. Day-to-day commits. |
| `release` | Same source **plus** `wc-sales-booster-pro.zip` at the repository root. |
| `main` | Untouched unless explicitly requested. |

### Steps, after every push to the working branch

```bash
# 1. Bump the version in BOTH places in wc-sales-booster-pro.php
#    (the `Version:` header and the WSB_VERSION constant), then rebuild
#    the admin bundle so build/ matches src/. `npm run build` also minifies
#    every module's frontend.css/js and core.js into the .min files that
#    visitors download: run it after touching ANY of those files (or set
#    SCRIPT_DEBUG to load the sources).
cd wc-sales-booster-pro/admin-ui && npm run build

# 2. Merge the work into release.
git checkout -B release origin/release
git merge <working-branch>

# 3. Rebuild the zip FROM THE RELEASE BRANCH so the package matches
#    exactly what is published there.
#    Include: wc-sales-booster-pro.php, uninstall.php, readme.txt,
#             includes/, assets/, languages/, admin-ui/build/
#    Exclude: admin-ui/src/, node_modules/, package.json, vite.config.js,
#             *.map, .DS_Store, CLAUDE.md
#    The zip must contain a single top-level folder: wc-sales-booster-pro/

# 4. Commit as "Release vX.Y.Z" and push.
git add -A && git commit -m "Release vX.Y.Z"
git push origin release
```

### Rules

- The zip filename is always `wc-sales-booster-pro.zip` — no version suffix.
- The zip is **rebuilt from the release branch**, never copied from a build made
  elsewhere, so the package always corresponds to the published tree.
- Commit subject on `release` is always `Release vX.Y.Z`.
- Verify the zip before pushing: install it into a clean WordPress and confirm
  the tables are created, the cron jobs are scheduled, and the modules render.
  A zip that has not been installed has not been tested.
