=== Imagina Sales Booster ===
Contributors: imagina
Tags: woocommerce, product page, urgency, social proof, trust badges
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 5.2.1
WC requires at least: 8.0
WC tested up to: 11.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

31 modules for WooCommerce product pages, cart and checkout, with rules to choose where and when each one appears.

== Description ==

Imagina Sales Booster adds 31 modules to your product pages, cart and checkout. They answer the shopper's questions before they leave: when it arrives, which size to choose, how much is saved, how to pay and what other buyers think.

WooCommerce is a trademark of its owner. This plugin is not made or endorsed by WooCommerce.

= The 31 modules =

* **Offers with a date** — Countdown Timer, Smart Stock Indicator, Sticky Offer Bar, Flash Sale Scheduler, Urgency Escalator
* **Social proof** — Recent Purchases, Visitors Counter, Sales Counter, Best Seller Badge, Satisfaction Rate, Bought Together, Review Filters
* **Trust and policies** — Guarantee Box, Trust Badges, Return Policy, Chat / Contact Button, Clip Coupon
* **Value and shipping** — Savings Calculator, Free Shipping Bar, Quantity Discounts, Delivery Estimator, USP Bar, Size Guide
* **Conversion and content** — Sticky Add to Cart, Added to Cart Popup, Back in Stock, Cart Suggestions, Colour and Size Buttons, Recommendations, Comparison Table, Product Video

= Key features =

* **Rules** — show each module by product, category, tag, price, stock, user role, device, country, date, day, time, cart total, previous purchases and more (22 conditions)
* **Exceptions** — hide, always show or change a module for some products or categories
* **Guided setup** — a selection of modules for six types of store
* **Store Style** — one main colour and corner shape for every module
* **Analytics** — impressions, clicks and sales of each module, and A/B tests
* **English and Spanish** — in the shop and in the admin panel
* **HPOS compatible** — works with WooCommerce High-Performance Order Storage
* **Blocks, Elementor widgets and shortcodes** for the modules that can be placed by hand

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/wc-sales-booster-pro/`
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Open **Imagina Sales Booster** in the WordPress admin menu
4. Follow the guided setup, or switch on the modules you want

== Frequently Asked Questions ==

= Does this plugin slow down my site? =

Every module adds some weight, so turn on the ones you need. We measured the same product page seven times in each state (median; WordPress 7.2, WooCommerce 11.4, Storefront, no page cache, no compression). With 8 modules on, the page loaded 31 KB more JavaScript and 39 KB more CSS (uncompressed), ran 22 more database queries and took 33 ms more on the server. With all 31 modules on, those figures were 86 KB, 102 KB, 29 queries and 56 ms. Only the code of the modules shown on a page is loaded; the plugin does not load jQuery itself.

= Is it compatible with my theme? =

The plugin uses the standard WooCommerce hooks, and it also works in block themes. It is tested with Storefront and with the block themes that come with WordPress. A theme or page builder that replaces the product page completely may need the modules to be placed by hand.

= Does it work with page builders? =

Most modules are available as blocks, Elementor widgets and shortcodes. The modules that place themselves (cart suggestions, review filters, colour and size buttons, flash sales) do not need one.

= Is the information shown real? =

Purchases, sales, visitors, best sellers, stock and ratings come from your store. If there is no data, the module does not appear. The return period, the delivery days, the guarantees and the discount levels are yours: those modules do not appear until you write or confirm them.

== Changelog ==

= 5.2.1 =
* A/B tests: figures follow the format of your country
* Long descriptions no longer touch the switches in the panel

= 5.2.0 =
* Removed the options that could show figures that are not real: simulated purchases, a number added to the sales, a countdown of its own for each visitor and a sold percentage written by hand
* Return Policy, Delivery Estimator, Guarantee Box, USP Bar and Quantity Discounts wait for your own details before they appear; the panel tells you what is missing. Modules that were already on do not change
* Rules: has bought before, orders placed, total spent and SKU. "Between" now asks for two numbers
* Delivery Estimator: national holidays of Colombia, Spain, Mexico and Peru
* Switching the plugin off during a flash sale puts the normal prices back; the sale starts again if the plugin is switched on before its end
* Analytics: choose any dates. Dates and percentages follow the format of your country
* Comparison Table: long words are no longer cut on phones

= 5.1.2 =
* Spanish panel: the stock of each variation in the preview picker is translated.

= 5.1.1 =
* Spanish panel: operators, conditions values and flash sale statuses are translated.
* The rule builder fits narrow screens.

= 5.1.0 =
* New name: Imagina Sales Booster. The folder, settings and saved data do not change
* Style names now describe the design ("Vertical list, green icons"). The styles already chosen stay the same
* Spanish texts for Latin America: "cuenta regresiva", "agregar al carrito", "calificaciones"
* This readme now lists the modules that exist and speed figures that were measured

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
