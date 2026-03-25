/**
 * Module categories with labels and SVG icon paths.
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
    label: 'Trust & Objection Reduction',
    icon: 'shield',
    description: 'Reduce buyer hesitation and build confidence',
  },
  value: {
    id: 'value',
    label: 'Value & Savings',
    icon: 'tag',
    description: 'Highlight deals and savings opportunities',
  },
  engagement: {
    id: 'engagement',
    label: 'Engagement & Conversion',
    icon: 'zap',
    description: 'Drive direct conversion actions',
  },
  personalization: {
    id: 'personalization',
    label: 'Personalization',
    icon: 'user',
    description: 'Deliver tailored experiences per visitor',
  },
  shipping: {
    id: 'shipping',
    label: 'Shipping & Delivery',
    icon: 'truck',
    description: 'Shipping information and delivery estimates',
  },
  payments: {
    id: 'payments',
    label: 'Payments & Financing',
    icon: 'credit-card',
    description: 'Payment options and installment displays',
  },
  content: {
    id: 'content',
    label: 'A+ Rich Content',
    icon: 'layout',
    description: 'Enhanced product content and media',
  },
  reviews: {
    id: 'reviews',
    label: 'Reviews & Social Proof',
    icon: 'star',
    description: 'Advanced review features and summaries',
  },
  gamification: {
    id: 'gamification',
    label: 'Gamification',
    icon: 'gift',
    description: 'Coupons, points, and engagement mechanics',
  },
  friction: {
    id: 'friction',
    label: 'Friction Reduction',
    icon: 'minimize',
    description: 'Remove barriers to purchase',
  },
};

/**
 * All 47 modules with metadata.
 */
export const MODULES = [
  // Urgency & Scarcity
  { id: 'countdown_timer', name: 'Countdown Timer', category: 'urgency', description: 'Show countdown to sale end with multiple timer types.' },
  { id: 'stock_indicator', name: 'Smart Stock Indicator', category: 'urgency', description: 'Visual progress bar showing remaining stock.' },
  { id: 'offer_bar', name: 'Sticky Offer Bar', category: 'urgency', description: 'Fixed bar promoting an offer at top or bottom.' },
  { id: 'flash_sale_scheduler', name: 'Flash Sale Scheduler', category: 'urgency', description: 'Schedule automatic sale price changes.' },
  { id: 'urgency_escalator', name: 'Urgency Escalator', category: 'urgency', description: 'Messages that intensify as time runs out.' },

  // Social Proof
  { id: 'recent_purchases', name: 'Recent Purchases', category: 'social', description: 'Popup notifications of real recent purchases.' },
  { id: 'visitors_counter', name: 'Visitors Counter', category: 'social', description: 'Real-time visitors viewing this product.' },
  { id: 'sales_counter', name: 'Sales Counter', category: 'social', description: 'Total number of purchases display.' },
  { id: 'best_seller_badge', name: 'Best Seller Badge', category: 'social', description: 'Auto-badge on top selling products.' },
  { id: 'satisfaction_rate', name: 'Satisfaction Rate', category: 'social', description: 'Transform star ratings into satisfaction percentage.' },
  { id: 'bought_together', name: 'Bought Together', category: 'social', description: 'Frequently bought together product suggestions.' },

  // Trust & Objection Reduction
  { id: 'guarantee_box', name: 'Guarantee Box', category: 'trust', description: 'Visual block with icons showing store guarantees.' },
  { id: 'trust_badges', name: 'Trust Badges', category: 'trust', description: 'Payment trust badges and security seals.' },
  { id: 'policy_express', name: 'Policy Express', category: 'trust', description: 'Compact icon strip summarizing key policies.' },
  { id: 'product_faq', name: 'Product FAQ', category: 'trust', description: 'FAQ accordion with product, category, and global merge.' },
  { id: 'verified_badge', name: 'Verified Badge', category: 'trust', description: 'Verified seller or official store badge.' },

  // Value & Savings
  { id: 'savings_calculator', name: 'Savings Calculator', category: 'value', description: 'Show savings amount and percentage on sale items.' },
  { id: 'free_shipping_bar', name: 'Free Shipping Bar', category: 'value', description: 'Progress bar toward free shipping threshold.' },
  { id: 'quantity_discounts', name: 'Quantity Discounts', category: 'value', description: 'Table showing price tiers by quantity.' },
  { id: 'price_comparison', name: 'Price Comparison', category: 'value', description: 'Enhanced price display with history and per-unit.' },

  // Engagement & Conversion
  { id: 'sticky_add_to_cart', name: 'Sticky Add to Cart', category: 'engagement', description: 'Fixed bar with add to cart on scroll.' },
  { id: 'added_to_cart_popup', name: 'Added to Cart Popup', category: 'engagement', description: 'Modal after adding product to cart.' },
  { id: 'back_in_stock', name: 'Back in Stock', category: 'engagement', description: 'Email notification for out-of-stock products.' },
  { id: 'usp_bar', name: 'USP Bar', category: 'engagement', description: 'Horizontal strip of product benefits.' },
  { id: 'cart_reservation', name: 'Cart Reservation', category: 'engagement', description: 'Timer reserving item after adding to cart.' },

  // Personalization
  { id: 'geolocation', name: 'Geolocation', category: 'personalization', description: 'Detect visitor location for personalized content.' },
  { id: 'role_based_content', name: 'Role-Based Content', category: 'personalization', description: 'Different content blocks per user role.' },
  { id: 'personalized_recommendations', name: 'Recommendations', category: 'personalization', description: 'Personalized product recommendations.' },

  // Shipping & Delivery
  { id: 'delivery_estimator', name: 'Delivery Estimator', category: 'shipping', description: 'Show estimated delivery date on product page.' },
  { id: 'shipping_options', name: 'Shipping Options', category: 'shipping', description: 'Mini-table of available shipping methods.' },
  { id: 'shipping_origin', name: 'Shipping Origin', category: 'shipping', description: 'Local or international shipping badge.' },

  // Payments & Financing
  { id: 'installments_display', name: 'Installments Display', category: 'payments', description: 'Show installment payment options below price.' },
  { id: 'payment_methods', name: 'Payment Methods', category: 'payments', description: 'Visual strip of accepted payment logos.' },
  { id: 'multi_currency', name: 'Multi-Currency', category: 'payments', description: 'Show price in visitor currency.' },

  // A+ Rich Content
  { id: 'aplus_content', name: 'A+ Content', category: 'content', description: 'Visual section builder for rich product content.' },
  { id: 'comparison_table', name: 'Comparison Table', category: 'content', description: 'Compare products side by side.' },
  { id: 'product_hotspots', name: 'Image Hotspots', category: 'content', description: 'Clickable info points on product images.' },
  { id: 'product_video', name: 'Product Video', category: 'content', description: 'Embed video in product page.' },

  // Reviews
  { id: 'ai_review_summary', name: 'AI Review Summary', category: 'reviews', description: 'Auto-generated summary of product reviews.' },
  { id: 'size_guide', name: 'Size Guide', category: 'reviews', description: 'Size guide and measurement tables.' },
  { id: 'review_filters', name: 'Review Filters', category: 'reviews', description: 'Filter reviews by stars, topics, and more.' },

  // Gamification
  { id: 'clip_coupon', name: 'Clip Coupon', category: 'gamification', description: 'Amazon-style clip coupon on product page.' },
  { id: 'points_display', name: 'Points Display', category: 'gamification', description: 'Show loyalty points earned with purchase.' },

  // Friction Reduction
  { id: 'return_policy', name: 'Return Policy', category: 'friction', description: 'Express return policy display.' },
  { id: 'chat_button', name: 'Chat Button', category: 'friction', description: 'Contact or chat button with pre-filled message.' },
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
  { id: 'user_logged_in', label: 'User Logged In', category: 'user', operators: ['is'], valueType: 'boolean' },
  { id: 'user_role', label: 'User Role', category: 'user', operators: ['is', 'is_not'], valueType: 'role_select' },
  { id: 'device_type', label: 'Device Type', category: 'user', operators: ['is'], valueType: 'select', options: ['desktop', 'tablet', 'mobile'] },
  { id: 'visitor_country', label: 'Visitor Country', category: 'user', operators: ['is', 'is_not'], valueType: 'country_select' },
  { id: 'date_range', label: 'Date Range', category: 'time', operators: ['between'], valueType: 'date_range' },
  { id: 'day_of_week', label: 'Day of Week', category: 'time', operators: ['is', 'is_not'], valueType: 'day_select' },
  { id: 'time_of_day', label: 'Time of Day', category: 'time', operators: ['between'], valueType: 'time_range' },
  { id: 'cart_total', label: 'Cart Total', category: 'cart', operators: ['gt', 'lt', 'between'], valueType: 'number' },
  { id: 'cart_item_count', label: 'Cart Item Count', category: 'cart', operators: ['gt', 'lt'], valueType: 'number' },
];
