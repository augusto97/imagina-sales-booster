/**
 * Module categories and module list.
 * Reorganized into 5 balanced categories (5-6 modules each).
 */

export const MODULE_CATEGORIES = {
  urgency: {
    id: 'urgency',
    label: 'Urgency & Scarcity',
    icon: 'clock',
    description: 'Create urgency to drive faster purchase decisions',
  },
  social: {
    id: 'social',
    label: 'Social Proof',
    icon: 'users',
    description: 'Build trust through social validation',
  },
  trust: {
    id: 'trust',
    label: 'Trust & Policies',
    icon: 'shield',
    description: 'Build confidence, reduce objections, and communicate policies',
  },
  value: {
    id: 'value',
    label: 'Value & Shipping',
    icon: 'tag',
    description: 'Highlight savings, shipping info, and product benefits',
  },
  conversion: {
    id: 'conversion',
    label: 'Conversion & Content',
    icon: 'zap',
    description: 'Drive purchase actions and enrich product pages',
  },
};

/**
 * All 31 modules organized in 5 categories.
 */
export const MODULES = [
  // ── Urgency & Scarcity (5) ──
  { id: 'countdown_timer', name: 'Countdown Timer', category: 'urgency', description: 'Show countdown to sale end with multiple timer types.' },
  { id: 'stock_indicator', name: 'Smart Stock Indicator', category: 'urgency', description: 'Visual progress bar showing remaining stock.' },
  { id: 'offer_bar', name: 'Sticky Offer Bar', category: 'urgency', description: 'Fixed bar promoting an offer at top or bottom.' },
  { id: 'flash_sale_scheduler', name: 'Flash Sale Scheduler', category: 'urgency', description: 'Schedule automatic sale price changes.' },
  { id: 'urgency_escalator', name: 'Urgency Escalator', category: 'urgency', description: 'Messages that intensify as time runs out.' },

  // ── Social Proof (6) ──
  { id: 'recent_purchases', name: 'Recent Purchases', category: 'social', description: 'Popup notifications of real recent purchases.' },
  { id: 'visitors_counter', name: 'Visitors Counter', category: 'social', description: 'Real-time visitors viewing this product.' },
  { id: 'sales_counter', name: 'Sales Counter', category: 'social', description: 'Total number of purchases display.' },
  { id: 'best_seller_badge', name: 'Best Seller Badge', category: 'social', description: 'Auto-badge on top selling products.' },
  { id: 'satisfaction_rate', name: 'Satisfaction Rate', category: 'social', description: 'Transform star ratings into satisfaction percentage.' },
  { id: 'bought_together', name: 'Bought Together', category: 'social', description: 'Frequently bought together product suggestions.' },
  { id: 'review_filters', name: 'Review Filters', category: 'social', description: 'Star breakdown, search and filters above the reviews.' },

  // ── Trust & Policies (5) ──
  { id: 'guarantee_box', name: 'Guarantee Box', category: 'trust', description: 'Visual block with icons showing store guarantees.' },
  { id: 'trust_badges', name: 'Trust Badges', category: 'trust', description: 'Payment trust badges and security seals.' },
  { id: 'return_policy', name: 'Return Policy', category: 'trust', description: 'Express return policy display with expandable detail.' },
  { id: 'chat_button', name: 'Chat / Contact Button', category: 'trust', description: 'WhatsApp, email, or live chat button with pre-filled message.' },
  { id: 'clip_coupon', name: 'Clip Coupon', category: 'trust', description: 'Coupon the shopper applies with one click on the product page.' },

  // ── Value & Shipping (5) ──
  { id: 'savings_calculator', name: 'Savings Calculator', category: 'value', description: 'Show savings amount and percentage on sale items.' },
  { id: 'free_shipping_bar', name: 'Free Shipping Bar', category: 'value', description: 'Progress bar toward free shipping, on the product, the cart and the checkout.' },
  { id: 'quantity_discounts', name: 'Quantity Discounts', category: 'value', description: 'Buy more, pay less per unit: "3 or more, save 15%".' },
  { id: 'delivery_estimator', name: 'Delivery Estimator', category: 'value', description: 'Estimated delivery date with live countdown.' },
  { id: 'usp_bar', name: 'USP Bar', category: 'value', description: 'Horizontal strip of product benefits with icons.' },
  { id: 'size_guide', name: 'Size Guide', category: 'value', description: 'Size guide and measurement tables (simple or advanced).' },

  // ── Conversion & Content (6) ──
  { id: 'sticky_add_to_cart', name: 'Sticky Add to Cart', category: 'conversion', description: 'Fixed bar with add to cart on scroll.' },
  { id: 'added_to_cart_popup', name: 'Added to Cart Popup', category: 'conversion', description: 'Modal/drawer after adding product to cart.' },
  { id: 'back_in_stock', name: 'Back in Stock', category: 'conversion', description: 'Email notification form for out-of-stock products.' },
  { id: 'cart_addons', name: 'Cart Suggestions', category: 'conversion', description: 'Products to add with one click on the cart page.' },
  { id: 'variation_swatches', name: 'Colour and Size Buttons', category: 'conversion', description: 'Colours, photos and sizes as buttons instead of menus.' },
  { id: 'personalized_recommendations', name: 'Recommendations', category: 'conversion', description: 'Personalized product recommendations with load more.' },
  { id: 'comparison_table', name: 'Comparison Table', category: 'conversion', description: 'Compare products side by side in a table.' },
  { id: 'product_video', name: 'Product Video', category: 'conversion', description: 'Embed YouTube, Vimeo, or MP4 video.' },
];

/**
 * Condition types for the Rule Engine.
 */
export const CONDITION_CATEGORIES = {
  product: 'Product Conditions',
  user: 'User Conditions',
  time: 'Time Conditions',
  cart: 'Cart Conditions',
  page: 'Page Conditions',
};

export const CONDITION_TYPES = [
  { id: 'product_specific', label: 'Specific Product', category: 'product', operators: ['is', 'is_not'], valueType: 'product_search' },
  { id: 'category', label: 'Category', category: 'product', operators: ['is', 'is_not', 'contains'], valueType: 'category_picker' },
  { id: 'tag', label: 'Tag', category: 'product', operators: ['is', 'is_not', 'contains'], valueType: 'tag_select' },
  { id: 'product_type', label: 'Product Type', category: 'product', operators: ['is', 'is_not'], valueType: 'select', options: ['simple', 'variable', 'grouped', 'external', 'subscription'] },
  { id: 'stock_status', label: 'Stock Status', category: 'product', operators: ['is'], valueType: 'select', options: ['instock', 'outofstock', 'onbackorder'] },
  { id: 'stock_quantity', label: 'Stock Quantity', category: 'product', operators: ['gt', 'lt', 'between', 'eq'], valueType: 'number' },
  { id: 'price', label: 'Price', category: 'product', operators: ['gt', 'lt', 'between', 'eq'], valueType: 'number' },
  { id: 'on_sale', label: 'On Sale', category: 'product', operators: ['is'], valueType: 'boolean' },
  { id: 'is_featured', label: 'Featured', category: 'product', operators: ['is'], valueType: 'boolean' },
  { id: 'sku', label: 'SKU', category: 'product', operators: ['is', 'contains', 'starts_with'], valueType: 'text' },
  { id: 'user_logged_in', label: 'User Logged In', category: 'user', operators: ['is'], valueType: 'boolean' },
  { id: 'user_role', label: 'User Role', category: 'user', operators: ['is', 'is_not'], valueType: 'role_select' },
  { id: 'is_returning_customer', label: 'Has Bought Before', category: 'user', operators: ['is'], valueType: 'boolean', hint: 'Known only when the shopper has signed in.' },
  { id: 'order_count', label: 'Orders Placed', category: 'user', operators: ['gt', 'lt', 'between', 'eq'], valueType: 'number', hint: 'Known only when the shopper has signed in.' },
  { id: 'total_spent', label: 'Total Spent', category: 'user', operators: ['gt', 'lt', 'between'], valueType: 'number', hint: 'Known only when the shopper has signed in.' },
  { id: 'device_type', label: 'Device Type', category: 'user', operators: ['is'], valueType: 'select', options: ['desktop', 'tablet', 'mobile'] },
  { id: 'visitor_country', label: 'Visitor Country', category: 'user', operators: ['is', 'is_not'], valueType: 'country_select' },
  { id: 'date_range', label: 'Date & Time Range', category: 'time', operators: ['between'], valueType: 'date_range' },
  { id: 'day_of_week', label: 'Day of Week', category: 'time', operators: ['is', 'is_not'], valueType: 'day_select' },
  { id: 'time_of_day', label: 'Time of Day', category: 'time', operators: ['between'], valueType: 'time_range' },
  { id: 'cart_total', label: 'Cart Total', category: 'cart', operators: ['gt', 'lt', 'between'], valueType: 'number' },
  { id: 'cart_item_count', label: 'Cart Item Count', category: 'cart', operators: ['gt', 'lt'], valueType: 'number' },
];
