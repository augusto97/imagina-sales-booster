=== WooCommerce Sales Booster Pro ===
Contributors: imagina
Tags: woocommerce, conversion, sales, urgency, social proof, trust badges
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 5.0.0
WC requires at least: 8.0
WC tested up to: 9.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

47 conversion-optimized modules for WooCommerce product pages with a powerful conditional rule engine.

== Description ==

WooCommerce Sales Booster Pro adds 31 conversion-optimized modules to your product pages, cart and checkout, each controlled by a powerful conditional rule engine. Increase sales with urgency timers, social proof, trust badges, savings calculators, and much more.

= Key Features =

* **31 Conversion Modules** — Countdown timers, stock indicators, trust badges, savings calculators, and more
* **Powerful Rule Engine** — Show/hide modules based on product, user, cart, time, and page conditions
* **Zero Performance Impact** — Maximum 50ms added to page load, conditional asset loading
* **Modern Admin Panel** — Beautiful React-based interface with drag-and-drop rule builder
* **HPOS Compatible** — Full compatibility with WooCommerce High-Performance Order Storage
* **No jQuery** — Vanilla JavaScript and Alpine.js for ultra-lightweight frontend

= Module Categories =

* **Urgency & Scarcity** — Countdown timers, stock indicators, offer bars
* **Social Proof** — Recent purchases, visitor counters, best seller badges
* **Trust & Objection Reduction** — Guarantee boxes, trust badges, FAQ accordions
* **Value & Savings** — Savings calculators, free shipping bars, quantity discounts
* **Engagement** — Sticky add to cart, USP bars, cart reservations
* **Shipping & Delivery** — Delivery estimators, shipping options
* **Payments** — Installment displays, payment method badges
* **Rich Content** — A+ content, comparison tables, product videos
* **Reviews and options** — Review filters, size guides, colour and size buttons

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/wc-sales-booster-pro/`
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Navigate to **Sales Booster** in the WordPress admin menu
4. Enable and configure your desired modules

== Frequently Asked Questions ==

= Does this plugin slow down my site? =

No. The plugin is designed with a strict performance contract: maximum 50ms added to page load, maximum 3 additional database queries, and CSS/JS only loads for active modules.

= Is it compatible with my theme? =

Yes. The plugin uses standard WooCommerce hooks and is tested with popular themes including Storefront, Astra, OceanWP, and Flatsome.

= Does it work with page builders? =

Yes. Modules are available as Gutenberg blocks, Elementor widgets, and shortcodes.

== Changelog ==

= 5.0.0 =
* New look for all 31 modules: same typography, icons, spacing and corners everywhere
* Options are always chosen with colour and size buttons: bought together, cart suggestions, sticky bar, popup, recommendations and comparison
* New: quick window to choose colour and size without leaving the page
* New: Store Style, one main colour and corner shape for every module
* New: visual icon picker, quick store colours and media library in the panel
* The preview shows each module at its real width and can be enlarged
* New: recently viewed products, colours of each product, international sizes table, coupon conditions, rotating messages and many more settings
* Fixed: the popup "Product pages only" setting had no effect
* Faster: the floating blocks no longer make the browser restyle the page

= 4.8.0 =
* New: Quantity Discounts, applied for real in the cart and counting all variations together
* New: Cart Suggestions, on the classic cart and the block cart
* New: Colour and Size Buttons instead of drop-down menus
* New: Review Filters: star breakdown, search, topics and sorting
* Free shipping bar also in the cart, the checkout and the added to cart popup
* Added to cart popup and floating cart on the whole store, with quantity and remove buttons
* Exceptions: hide, always show or change a module for some products or categories
* Analytics shows the sales of each module, and A/B tests tell if a module sells more
* Guided setup with a selection of modules per type of store

= 4.7.0 =
* Frequently Bought Together works with variable products: the shopper picks the option in the block
* One stylesheet and one script per page instead of two files per block (Settings > Combine Files)
* Far fewer database queries on product and shop pages
* Offer bar on every page except checkout, with a "Show On" setting
* Product video visible below the gallery (it was hidden inside the photo carousel)
* Same image size in every column of the comparison table; no sideways scrolling on phones
* Discount badges for variable products in recommendations and the sticky bar
* Visitors counter tells shoppers apart behind Cloudflare
* Impressions count only blocks that were really on screen
* Accessibility: names, contrast, keyboard use and reduced motion, in the shop and in the panel

= 1.0.0 =
* Initial release with Phase 1 modules
* Core infrastructure: Rule Engine, Module Manager, Asset Manager
* 13 conversion modules
* React admin panel with rule builder
* Gutenberg, Elementor, and shortcode support
